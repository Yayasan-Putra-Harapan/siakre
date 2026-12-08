<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Jenjang;
use App\Http\Controllers\Controller;
use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Models\SchoolUnit;
use App\Services\FilePreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SchoolDriveController extends Controller
{
    /**
     * Display read-only school archive drive strictly isolated per school unit (TPA -> SMA).
     */
    public function index(Request $request): View
    {
        if (SchoolUnit::count() < count(Jenjang::cases())) {
            foreach (Jenjang::cases() as $jenjang) {
                SchoolUnit::resolveForJenjang($jenjang);
            }
        }

        $schoolUnits = SchoolUnit::with(['activeAssignments.user'])
            ->orderedByJenjang()
            ->get();

        $unitMemberIds = [];
        $unitSummaries = [];

        foreach ($schoolUnits as $unit) {
            $memberIds = $unit->memberUserIds();
            $unitMemberIds[$unit->id] = $memberIds;

            $foldersQuery = ArchiveFolder::forSchoolUnit($unit->id, $memberIds);
            $filesQuery = ArchiveFile::forSchoolUnit($unit->id, $memberIds);

            $unitSummaries[$unit->id] = [
                'folders_count' => (clone $foldersQuery)->count(),
                'files_count' => (clone $filesQuery)->count(),
                'total_bytes' => (int) (clone $filesQuery)->sum('file_size'),
            ];
        }

        $requestedFolder = $request->filled('folder')
            ? ArchiveFolder::findOrFail($request->integer('folder'))
            : null;

        $selectedUnit = $this->resolveSelectedUnit($request, $schoolUnits, $requestedFolder, $unitMemberIds);
        $selectedMemberIds = $unitMemberIds[$selectedUnit->id] ?? [];

        $currentFolder = null;
        $breadcrumbs = [];

        if ($requestedFolder !== null) {
            abort_unless(
                $requestedFolder->belongsToUnit($selectedUnit, $selectedMemberIds),
                403,
                'Folder arsip tidak berada pada lembaga sekolah yang dipilih.'
            );

            $currentFolder = $requestedFolder;
            $breadcrumbs = $currentFolder->breadcrumbTrail();
        }

        $search = $request->string('search')->trim()->value();

        if ($search !== '') {
            $folders = ArchiveFolder::forSchoolUnit($selectedUnit->id, $selectedMemberIds)
                ->where('name', 'like', "%{$search}%")
                ->withCount(['children', 'files'])
                ->orderBy('name')
                ->get();

            $files = ArchiveFile::forSchoolUnit($selectedUnit->id, $selectedMemberIds)
                ->with(['folder', 'owner'])
                ->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('file_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                })
                ->latest()
                ->get();
        } else {
            $folders = ArchiveFolder::forSchoolUnit($selectedUnit->id, $selectedMemberIds)
                ->where('parent_id', $currentFolder?->id)
                ->withCount(['children', 'files'])
                ->orderBy('name')
                ->get();

            $files = ArchiveFile::forSchoolUnit($selectedUnit->id, $selectedMemberIds)
                ->with(['folder', 'owner'])
                ->where('archive_folder_id', $currentFolder?->id)
                ->latest()
                ->get();
        }

        return view('admin.drives.index', [
            'schoolUnits' => $schoolUnits,
            'unitSummaries' => $unitSummaries,
            'selectedUnit' => $selectedUnit,
            'selectedSummary' => $unitSummaries[$selectedUnit->id] ?? ['folders_count' => 0, 'files_count' => 0, 'total_bytes' => 0],
            'currentFolder' => $currentFolder,
            'breadcrumbs' => $breadcrumbs,
            'folders' => $folders,
            'files' => $files,
            'search' => $search,
        ]);
    }

    /**
     * Read-only inline preview of a file strictly scoped to its owning SchoolUnit.
     */
    public function previewFile(
        Request $request,
        SchoolUnit $unit,
        ArchiveFile $file,
        FilePreviewService $previewService
    ): BinaryFileResponse|JsonResponse {
        abort_unless(
            $file->belongsToUnit($unit, $unit->memberUserIds()),
            403,
            'Anda tidak memiliki izin melihat file dari lembaga sekolah lain melalui tautan unit ini.'
        );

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
     * Read-only download of a file strictly scoped to its owning SchoolUnit.
     */
    public function downloadFile(SchoolUnit $unit, ArchiveFile $file): StreamedResponse
    {
        abort_unless(
            $file->belongsToUnit($unit, $unit->memberUserIds()),
            403,
            'Anda tidak memiliki izin mengunduh file dari lembaga sekolah lain melalui tautan unit ini.'
        );

        if (! Storage::disk('local')->exists($file->file_path)) {
            abort(404, 'File arsip tidak ditemukan.');
        }

        return Storage::disk('local')->download($file->file_path, $file->file_name);
    }

    /**
     * Resolve the target SchoolUnit from explicit unit parameter or fallback to folder owner unit / first unit.
     *
     * @param  \Illuminate\Support\Collection<int, SchoolUnit>  $schoolUnits
     * @param  array<int, list<int>>  $unitMemberIds
     */
    private function resolveSelectedUnit(
        Request $request,
        \Illuminate\Support\Collection $schoolUnits,
        ?ArchiveFolder $requestedFolder,
        array $unitMemberIds
    ): SchoolUnit {
        if ($request->filled('unit')) {
            $unit = $schoolUnits->firstWhere('id', $request->integer('unit'));
            if ($unit === null) {
                abort(404, 'Lembaga sekolah tidak ditemukan.');
            }

            return $unit;
        }

        if ($requestedFolder !== null) {
            foreach ($schoolUnits as $unit) {
                if ($requestedFolder->belongsToUnit($unit, $unitMemberIds[$unit->id] ?? [])) {
                    return $unit;
                }
            }
        }

        return $schoolUnits->firstOrFail();
    }
}
