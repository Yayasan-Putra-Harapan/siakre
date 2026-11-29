<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Jenjang;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\OperatorAssignment;
use App\Models\SchoolUnit;
use App\Models\User;
use App\Services\NotificationSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

class OperatorController extends Controller
{
    /**
     * Display School Units, current SISPENA PIC assignments, handover tools, and operator accounts.
     */
    public function index(Request $request): View
    {
        if (SchoolUnit::count() < count(Jenjang::cases())) {
            foreach (Jenjang::cases() as $jenjang) {
                SchoolUnit::resolveForJenjang($jenjang);
            }
        }

        $schoolUnits = SchoolUnit::with([
            'activeAssignment.user',
            'assignments' => static fn ($q) => $q->with('user')->latest('id')->limit(4),
        ])
            ->withCount([
                'archiveFiles',
                'predictions',
                'documents as prediction_docs_count' => static fn ($q) => $q->where('is_for_prediction', true),
            ])
            ->orderBy('id')
            ->get();

        $query = User::operators()
            ->with(['schoolUnit', 'activeOperatorAssignment'])
            ->withCount([
                'accreditationDocuments as prediction_docs_count' => static function ($q): void {
                    $q->where('is_for_prediction', true);
                },
            ]);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('school_name', 'like', "%{$search}%")
                    ->orWhere('npsn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('jenjang') && $request->string('jenjang')->value() !== 'semua') {
            $query->where('jenjang', $request->string('jenjang')->value());
        }

        if ($request->filled('status')) {
            $status = $request->string('status')->value();
            if ($status === 'aktif') {
                $query->where('is_active', true);
            } elseif ($status === 'nonaktif') {
                $query->where('is_active', false);
            }
        }

        $operators = $query->latest()->paginate(10)->withQueryString();
        $yayasanUsers = User::where('role', '!=', UserRole::Admin->value)
            ->orderBy('name')
            ->get();

        return view('admin.operators.index', [
            'operators' => $operators,
            'schoolUnits' => $schoolUnits,
            'yayasanUsers' => $yayasanUsers,
            'jenjangOptions' => Jenjang::cases(),
        ]);
    }

    /**
     * Show the form for creating a new operator account.
     */
    public function create(): View
    {
        return view('admin.operators.create', [
            'jenjangOptions' => Jenjang::cases(),
        ]);
    }

    /**
     * Store a newly created operator account and bind its SISPENA assignment to the corresponding SchoolUnit.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'jenjang' => ['required', new Enum(Jenjang::class)],
            'school_name' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'sispena_account' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap operator wajib diisi.',
            'email.required' => 'Email login wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar di sistem.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'jenjang.required' => 'Jenjang pendidikan wajib dipilih.',
            'school_name.required' => 'Nama satuan pendidikan / sekolah wajib diisi.',
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $jenjang = Jenjang::from($validated['jenjang']);
            $unit = SchoolUnit::resolveForJenjang($jenjang, $validated['school_name'], $validated['npsn'] ?? null);
            $isActive = $request->boolean('is_active', true);

            $operator = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => UserRole::Operator,
                'school_unit_id' => $unit->id,
                'jenjang' => $jenjang,
                'school_name' => $unit->name,
                'npsn' => $validated['npsn'] ?? $unit->npsn,
                'phone' => $validated['phone'] ?? null,
                'is_active' => $isActive,
            ]);

            $this->assignOperatorToUnit(
                $operator,
                $unit,
                $isActive,
                $request->user()->id,
                $validated['sispena_account'] ?? ($unit->npsn ? 'SISPENA-'.$unit->npsn : null),
                'Penugasan akun operator SISPENA baru'
            );
        });

        return redirect()
            ->route('admin.operators.index')
            ->with('success', 'Akun operator baru untuk '.$validated['school_name'].' berhasil dibuat dan ditugaskan.');
    }

    /**
     * Show the form for editing the specified operator account.
     */
    public function edit(User $operator): View
    {
        abort_unless($operator->isOperator(), 404);
        $operator->load('activeOperatorAssignment');

        return view('admin.operators.edit', [
            'operator' => $operator,
            'jenjangOptions' => Jenjang::cases(),
        ]);
    }

    /**
     * Update the specified operator account and sync its SchoolUnit assignment.
     */
    public function update(Request $request, User $operator): RedirectResponse
    {
        abort_unless($operator->isOperator(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($operator->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'jenjang' => ['required', new Enum(Jenjang::class)],
            'school_name' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'sispena_account' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap operator wajib diisi.',
            'email.required' => 'Email login wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'jenjang.required' => 'Jenjang pendidikan wajib dipilih.',
            'school_name.required' => 'Nama satuan pendidikan / sekolah wajib diisi.',
        ]);

        DB::transaction(function () use ($request, $operator, $validated): void {
            $jenjang = Jenjang::from($validated['jenjang']);
            $unit = SchoolUnit::resolveForJenjang($jenjang, $validated['school_name'], $validated['npsn'] ?? null);
            $isActive = $request->boolean('is_active');

            $updateData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'school_unit_id' => $unit->id,
                'jenjang' => $jenjang,
                'school_name' => $unit->name,
                'npsn' => $validated['npsn'] ?? $unit->npsn,
                'phone' => $validated['phone'] ?? null,
                'is_active' => $isActive,
            ];

            if (! empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            $operator->update($updateData);

            $this->assignOperatorToUnit(
                $operator,
                $unit,
                $isActive,
                $request->user()->id,
                $validated['sispena_account'] ?? $operator->activeOperatorAssignment?->sispena_account,
                'Pembaruan profil & penugasan unit'
            );
        });

        return redirect()
            ->route('admin.operators.index')
            ->with('success', 'Data akun operator '.$operator->name.' berhasil diperbarui.');
    }

    /**
     * Transfer / Hand over SISPENA Operator responsibility for a SchoolUnit to another Yayasan user
     * without deleting the previous teacher's master Yayasan account or losing unit data.
     */
    public function handover(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_unit_id' => ['required', 'integer', 'exists:school_units,id'],
            'handover_mode' => ['required', 'string', Rule::in(['existing', 'new'])],
            'existing_user_id' => ['required_if:handover_mode,existing', 'nullable', 'integer', 'exists:users,id'],
            'name' => ['required_if:handover_mode,new', 'nullable', 'string', 'max:255'],
            'email' => ['required_if:handover_mode,new', 'nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required_if:handover_mode,new', 'nullable', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'sispena_account' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'school_unit_id.required' => 'Pilih satuan pendidikan / unit sekolah tujuan serah terima.',
            'existing_user_id.required_if' => 'Pilih guru / staf dari akun pusat Yayasan.',
            'name.required_if' => 'Nama guru pengganti wajib diisi.',
            'email.required_if' => 'Email guru pengganti wajib diisi.',
            'email.unique' => 'Email tersebut sudah ada di database Yayasan — gunakan pilihan "Akun Pusat Yayasan yang Sudah Ada".',
            'password.required_if' => 'Kata sandi awal wajib diisi untuk akun baru.',
        ]);

        $unit = SchoolUnit::findOrFail((int) $validated['school_unit_id']);

        if ($validated['handover_mode'] === 'existing') {
            $newHolder = User::findOrFail((int) $validated['existing_user_id']);
            if ($newHolder->isAdmin()) {
                return back()->with('error', 'Akun Administrator Yayasan tidak dapat ditugaskan sebagai Operator unit.');
            }
        } else {
            $newHolder = null;
        }

        $resolvedHolder = DB::transaction(function () use ($request, $validated, $unit, $newHolder): User {
            // Revoke currently active assignment(s) on this SchoolUnit while preserving old users in master table
            $previousUserIds = OperatorAssignment::where('school_unit_id', $unit->id)
                ->where('is_active', true)
                ->pluck('user_id')
                ->all();

            OperatorAssignment::where('school_unit_id', $unit->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'revoked_at' => now(),
                ]);

            if (! empty($previousUserIds)) {
                User::whereIn('id', $previousUserIds)
                    ->where('school_unit_id', $unit->id)
                    ->update(['school_unit_id' => null]);
            }

            if ($newHolder === null) {
                $newHolder = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make((string) $validated['password']),
                    'role' => UserRole::Operator,
                    'school_unit_id' => $unit->id,
                    'jenjang' => $unit->jenjang,
                    'school_name' => $unit->name,
                    'npsn' => $unit->npsn,
                    'phone' => $validated['phone'] ?? null,
                    'is_active' => true,
                ]);
            } else {
                // Also revoke any old unit assignment held by the incoming user before moving to the new unit
                OperatorAssignment::where('user_id', $newHolder->id)
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'revoked_at' => now(),
                    ]);

                $newHolder->update([
                    'role' => UserRole::Operator,
                    'school_unit_id' => $unit->id,
                    'jenjang' => $unit->jenjang,
                    'school_name' => $unit->name,
                    'npsn' => $unit->npsn,
                    'is_active' => true,
                ]);
            }

            OperatorAssignment::create([
                'user_id' => $newHolder->id,
                'school_unit_id' => $unit->id,
                'sispena_account' => $validated['sispena_account'] ?: ($unit->npsn ? 'SISPENA-'.$unit->npsn : null),
                'is_active' => true,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: "Serah terima penanggung jawab SISPENA unit {$unit->name}",
            ]);

            return $newHolder;
        });

        return redirect()
            ->route('admin.operators.index')
            ->with('success', "Serah terima Operator SISPENA untuk {$unit->name} ke {$resolvedHolder->name} berhasil! Drive Arsip dan Riwayat Prediksi unit tetap terjaga utuh.");
    }

    /**
     * Toggle active status of the specified operator account and its SISPENA assignment.
     */
    public function toggleStatus(User $operator): RedirectResponse
    {
        abort_unless($operator->isOperator(), 404);

        $newState = ! $operator->is_active;

        DB::transaction(function () use ($operator, $newState): void {
            $operator->update(['is_active' => $newState]);

            if (! $newState) {
                $operator->operatorAssignments()
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'revoked_at' => now(),
                    ]);
            } elseif ($operator->school_unit_id) {
                OperatorAssignment::create([
                    'user_id' => $operator->id,
                    'school_unit_id' => $operator->school_unit_id,
                    'is_active' => true,
                    'assigned_at' => now(),
                    'notes' => 'Pengaktifan kembali akses operator SISPENA',
                ]);
            }
        });

        $statusLabel = $newState ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun operator {$operator->name} berhasil {$statusLabel}.");
    }

    /**
     * Revoke SIAKRE access cleanly (preserving master Yayasan account) or delete operator account when requested.
     */
    public function destroy(Request $request, User $operator): RedirectResponse
    {
        abort_unless($operator->isOperator(), 404);
        $name = $operator->name;

        if ($request->boolean('revoke_only')) {
            DB::transaction(function () use ($operator): void {
                $operator->operatorAssignments()
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'revoked_at' => now(),
                    ]);

                $operator->update([
                    'role' => UserRole::YayasanStaff,
                    'school_unit_id' => null,
                ]);
            });

            return redirect()
                ->route('admin.operators.index')
                ->with('success', "Akses SISPENA/SIAKRE untuk {$name} dicabut. Akun pusat Yayasan dan seluruh berkas unit sekolah tetap aman.");
        }

        $operatorId = $operator->id;
        $operator->delete();
        NotificationSyncService::deleteForOperator($operatorId);

        return redirect()
            ->route('admin.operators.index')
            ->with('success', "Akun operator {$name} berhasil dihapus.");
    }

    private function assignOperatorToUnit(User $operator, SchoolUnit $unit, bool $isActive, int $assignedById, ?string $sispenaAccount, string $notes): void
    {
        $operator->operatorAssignments()
            ->where('is_active', true)
            ->where('school_unit_id', '!=', $unit->id)
            ->update([
                'is_active' => false,
                'revoked_at' => now(),
            ]);

        $current = $operator->operatorAssignments()
            ->where('school_unit_id', $unit->id)
            ->latest('id')
            ->first();

        if ($current) {
            $current->update([
                'sispena_account' => $sispenaAccount,
                'is_active' => $isActive,
                'assigned_by' => $assignedById,
                'revoked_at' => $isActive ? null : ($current->revoked_at ?? now()),
                'notes' => $notes,
            ]);

            return;
        }

        OperatorAssignment::create([
            'user_id' => $operator->id,
            'school_unit_id' => $unit->id,
            'sispena_account' => $sispenaAccount,
            'is_active' => $isActive,
            'assigned_by' => $assignedById,
            'assigned_at' => now(),
            'revoked_at' => $isActive ? null : now(),
            'notes' => $notes,
        ]);
    }
}
