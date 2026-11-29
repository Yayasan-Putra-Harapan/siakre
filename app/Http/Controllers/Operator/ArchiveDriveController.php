<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Models\User;
use App\Services\FilePreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveDriveController extends Controller
{
    /**
     * Display operator's strictly private Yayasan archive drive (folders & files).
     */
    public function index(Request $request): View
    {
        $operator = $request->user();
        $unitId = $operator->activeUnitId();
        $currentFolder = null;
        $breadcrumbs = [];

        if ($request->filled('folder')) {
            $currentFolder = ArchiveFolder::findOrFail($request->integer('folder'));
            $this->ensureFolderOwner($currentFolder, $operator);
            $breadcrumbs = $this->buildBreadcrumbs($currentFolder);
        }

        $search = $request->string('search')->trim()->value();

        if ($search !== '') {
            $folders = ArchiveFolder::forSchoolUnit($unitId, $operator->id)
                ->where('name', 'like', "%{$search}%")
                ->withCount(['children', 'files'])
                ->orderBy('name')
                ->get();

            $files = ArchiveFile::forSchoolUnit($unitId, $operator->id)
                ->with(['folder', 'owner'])
                ->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('file_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                })
                ->latest()
                ->get();
        } else {
            $folders = ArchiveFolder::forSchoolUnit($unitId, $operator->id)
                ->where('parent_id', $currentFolder?->id)
                ->withCount(['children', 'files'])
                ->orderBy('name')
                ->get();

            $files = ArchiveFile::forSchoolUnit($unitId, $operator->id)
                ->with('owner')
                ->where('archive_folder_id', $currentFolder?->id)
                ->latest()
                ->get();
        }

        $totalFiles = ArchiveFile::forSchoolUnit($unitId, $operator->id)->count();
        $totalFolders = ArchiveFolder::forSchoolUnit($unitId, $operator->id)->count();
        $totalBytes = (int) ArchiveFile::forSchoolUnit($unitId, $operator->id)->sum('file_size');

        return view('operator.drive.index', [
            'operator' => $operator,
            'currentFolder' => $currentFolder,
            'breadcrumbs' => $breadcrumbs,
            'folders' => $folders,
            'files' => $files,
            'search' => $search,
            'totalFiles' => $totalFiles,
            'totalFolders' => $totalFolders,
            'totalBytes' => $totalBytes,
        ]);
    }

    /**
     * Create a new private folder inside the unit's private drive.
     */
    public function storeFolder(Request $request): RedirectResponse
    {
        $operator = $request->user();
        $unitId = $operator->activeUnitId();

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'in:primary,amber,emerald,sky,indigo'],
        ], [
            'name.required' => 'Nama folder arsip wajib diisi.',
        ]);

        $parentId = $validated['parent_id'] ?? null;
        if ($parentId !== null) {
            $parent = ArchiveFolder::findOrFail((int) $parentId);
            $this->ensureFolderOwner($parent, $operator);
        }

        ArchiveFolder::create([
            'user_id' => $operator->id,
            'school_unit_id' => $unitId,
            'parent_id' => $parentId,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? 'primary',
        ]);

        return redirect()
            ->route('operator.drive.index', $parentId ? ['folder' => $parentId] : [])
            ->with('success', "Folder arsip \"{$validated['name']}\" berhasil dibuat.");
    }

    /**
     * Rename or update description of school unit's folder.
     */
    public function updateFolder(Request $request, ArchiveFolder $folder): RedirectResponse
    {
        $this->ensureFolderOwner($folder, $request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama folder wajib diisi.',
        ]);

        $folder->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', "Folder \"{$folder->name}\" berhasil diperbarui.");
    }

    /**
     * Delete unit's folder along with its nested subfolders and private stored files.
     */
    public function destroyFolder(Request $request, ArchiveFolder $folder): RedirectResponse
    {
        $this->ensureFolderOwner($folder, $request->user());
        $parentId = $folder->parent_id;
        $folderName = $folder->name;

        DB::transaction(function () use ($folder): void {
            $this->deleteFolderFilesRecursively($folder);
            $folder->delete();
        });

        return redirect()
            ->route('operator.drive.index', $parentId ? ['folder' => $parentId] : [])
            ->with('success', "Folder \"{$folderName}\" beserta isinya berhasil dihapus dari arsip.");
    }

    /**
     * Upload a private archive file directly into the school unit's drive (preserving uploader audit trail).
     */
    public function uploadFile(Request $request): RedirectResponse
    {
        $operator = $request->user();
        $unit = $operator->resolvedSchoolUnit();
        $unitId = $unit?->id;

        $validated = $request->validate([
            'archive_folder_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,txt', 'max:20480'],
        ], [
            'file.required' => 'Pilih file arsip yang ingin diunggah.',
            'file.mimes' => 'Format file harus PDF, Office (DOC/DOCX/XLS/XLSX/PPT/PPTX), Gambar (JPG/PNG), atau TXT.',
            'file.max' => 'Ukuran file arsip maksimal 20 MB.',
        ]);

        $folderId = $validated['archive_folder_id'] ?? null;
        if ($folderId !== null) {
            $folder = ArchiveFolder::findOrFail((int) $folderId);
            $this->ensureFolderOwner($folder, $operator);
        }

        $uploadedFile = $request->file('file');
        $storageFolder = $unit ? "drive/unit-{$unit->code}" : "drive/{$operator->id}";
        $storedPath = $uploadedFile->store($storageFolder, 'local');
        $originalName = $uploadedFile->getClientOriginalName();
        $friendlyTitle = trim((string) ($validated['title'] ?? ''));

        ArchiveFile::create([
            'user_id' => $operator->id,
            'school_unit_id' => $unitId,
            'archive_folder_id' => $folderId,
            'title' => $friendlyTitle !== '' ? $friendlyTitle : pathinfo($originalName, PATHINFO_FILENAME),
            'description' => $validated['description'] ?? null,
            'file_path' => $storedPath,
            'file_name' => $originalName,
            'file_extension' => strtolower($uploadedFile->getClientOriginalExtension()),
            'file_size' => $uploadedFile->getSize(),
            'mime_type' => $uploadedFile->getMimeType(),
        ]);

        return redirect()
            ->route('operator.drive.index', $folderId ? ['folder' => $folderId] : [])
            ->with('success', "File arsip \"{$originalName}\" berhasil disimpan di Drive internal unit Anda.");
    }

    /**
     * Preview unit's private archive file inline in browser or return structured preview JSON.
     */
    public function previewFile(Request $request, ArchiveFile $file, FilePreviewService $previewService): BinaryFileResponse|JsonResponse
    {
        $this->ensureFileOwner($file, $request->user());

        if (! Storage::disk('local')->exists($file->file_path)) {
            abort(404, 'File arsip tidak ditemukan.');
        }

        return $previewService->buildResponse(
            $request,
            Storage::disk('local')->path($file->file_path),
            $file->file_name,
            $file->file_extension
        );
    }

    /**
     * Download unit's private archive file.
     */
    public function downloadFile(Request $request, ArchiveFile $file): StreamedResponse
    {
        $this->ensureFileOwner($file, $request->user());

        if (! Storage::disk('local')->exists($file->file_path)) {
            abort(404, 'File arsip tidak ditemukan.');
        }

        return Storage::disk('local')->download($file->file_path, $file->file_name);
    }

    /**
     * Delete unit's private archive file.
     */
    public function destroyFile(Request $request, ArchiveFile $file): RedirectResponse
    {
        $this->ensureFileOwner($file, $request->user());

        $title = $file->title;
        if (Storage::disk('local')->exists($file->file_path)) {
            Storage::disk('local')->delete($file->file_path);
        }

        $file->delete();

        return back()->with('success', "File arsip \"{$title}\" berhasil dihapus.");
    }

    private function ensureFolderOwner(ArchiveFolder $folder, User $operator): void
    {
        if (! $folder->isAccessibleBy($operator)) {
            abort(403, 'Anda tidak memiliki izin mengakses folder arsip milik sekolah lain.');
        }
    }

    private function ensureFileOwner(ArchiveFile $file, User $operator): void
    {
        if (! $file->isAccessibleBy($operator)) {
            abort(403, 'Anda tidak memiliki izin mengakses file arsip milik sekolah lain.');
        }
    }

    /**
     * @return list<ArchiveFolder>
     */
    private function buildBreadcrumbs(ArchiveFolder $folder): array
    {
        $trail = [];
        $cursor = $folder;

        while ($cursor !== null) {
            array_unshift($trail, $cursor);
            $cursor = $cursor->parent_id ? ArchiveFolder::find($cursor->parent_id) : null;
        }

        return $trail;
    }

    private function deleteFolderFilesRecursively(ArchiveFolder $folder): void
    {
        $folder->load(['files', 'children']);

        foreach ($folder->files as $file) {
            if (Storage::disk('local')->exists($file->file_path)) {
                Storage::disk('local')->delete($file->file_path);
            }
        }

        foreach ($folder->children as $child) {
            $this->deleteFolderFilesRecursively($child);
        }
    }
}
