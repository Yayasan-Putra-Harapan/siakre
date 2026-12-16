<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Jenjang;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\OperatorAssignment;
use App\Models\OperatorInvitation;
use App\Models\SchoolUnit;
use App\Models\User;
use App\Services\MasterDataClientService;
use App\Services\MasterDataSyncService;
use App\Services\NotificationSyncService;
use App\Services\OperatorInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

class OperatorController extends Controller
{
    public function __construct(
        private readonly MasterDataClientService $mdmClient,
        private readonly MasterDataSyncService $syncService,
        private readonly OperatorInvitationService $invitationService
    ) {}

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

        $mdmEnabled = $this->mdmClient->isEnabled();
        $mdmToken = $this->mdmClient->resolveToken($request->session()->get('mdm_token'));
        $mdmEmployees = [];

        if ($mdmEnabled && $mdmToken !== '') {
            $this->syncService->syncUnitsFromMdm($mdmToken, withCounts: true);
            $mdmEmployees = $this->syncService->fetchAssignableMdmEmployees($mdmToken);
        }

        $schoolUnits = SchoolUnit::with([
            'activeAssignment.user',
            'activeAssignments.user.pendingInvitation.user',
            'activeAssignments.user.pendingInvitation.schoolUnit',
            'assignments' => static fn ($q) => $q->with('user')->latest('id')->limit(6),
        ])
            ->withCount([
                'archiveFiles',
                'predictions',
                'documents as prediction_docs_count' => static fn ($q) => $q->where('is_for_prediction', true),
            ])
            ->orderedByJenjang()
            ->get();

        $query = User::operators()
            ->with(['schoolUnit', 'activeOperatorAssignment', 'pendingInvitation.user', 'pendingInvitation.schoolUnit'])
            ->withCount([
                'accreditationDocuments as prediction_docs_count' => static function ($q): void {
                    $q->where('is_for_prediction', true);
                },
            ]);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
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

        $operators = $query
            ->orderedByJenjang()
            ->paginate(10)
            ->withQueryString();

        $yayasanUsers = User::where('role', '!=', UserRole::Admin->value)
            ->with('schoolUnit')
            ->get()
            ->sortBy(static function (User $u): array {
                $unitSource = $u->schoolUnit?->jenjang?->value
                    ?? $u->jenjang?->value
                    ?? (stripos((string) $u->school_name, 'boarding') !== false ? 'BOARDING' : null);

                return [
                    Jenjang::sortWeightFromValue($unitSource),
                    mb_strtolower($u->name),
                ];
            })
            ->values();

        return view('admin.operators.index', [
            'operators' => $operators,
            'schoolUnits' => $schoolUnits,
            'yayasanUsers' => $yayasanUsers,
            'jenjangOptions' => Jenjang::cases(),
            'mdmEnabled' => $mdmEnabled,
            'mdmEmployees' => $mdmEmployees,
            'mdmBaseUrl' => $this->mdmClient->baseUrl(),
        ]);
    }

    /**
     * Force-refresh units and assignable employee directory from Master Data API.
     */
    public function syncMdm(Request $request): RedirectResponse
    {
        if (! $this->mdmClient->isEnabled()) {
            return back()->with('info', 'Integrasi Master Data belum diaktifkan di konfigurasi sistem.');
        }

        $token = $this->mdmClient->resolveToken($request->session()->get('mdm_token'));
        if ($token === '') {
            return back()->with('error', 'Token Master Data belum tersedia. Konfigurasikan MDM_API_TOKEN atau masuk kembali menggunakan akun Master Data.');
        }

        $units = $this->syncService->syncUnitsFromMdm($token, withCounts: true, force: true);
        $employees = $this->syncService->fetchAssignableMdmEmployees($token, force: true);

        return redirect()
            ->route('admin.operators.index')
            ->with('success', 'Sinkronisasi Master Data berhasil! '.$units->count().' satuan pendidikan dan '.count($employees).' kandidat pegawai aktif diperbarui.');
    }

    /**
     * Show the form for creating or assigning an operator account.
     */
    public function create(Request $request): View
    {
        $mdmEnabled = $this->mdmClient->isEnabled();
        $mdmToken = $this->mdmClient->resolveToken($request->session()->get('mdm_token'));
        $mdmEmployees = [];

        if ($mdmEnabled && $mdmToken !== '') {
            $this->syncService->syncUnitsFromMdm($mdmToken, withCounts: false);
            $mdmEmployees = $this->syncService->fetchAssignableMdmEmployees($mdmToken);
        }

        return view('admin.operators.create', [
            'jenjangOptions' => Jenjang::cases(),
            'schoolUnits' => SchoolUnit::orderedByJenjang()->get(),
            'mdmEnabled' => $mdmEnabled,
            'mdmEmployees' => $mdmEmployees,
            'mdmBaseUrl' => $this->mdmClient->baseUrl(),
        ]);
    }

    /**
     * Store a newly assigned MDM operator (when MDM enabled) or local operator (offline/test fallback).
     */
    public function store(Request $request): RedirectResponse
    {
        if ($this->mdmClient->isEnabled()) {
            return $this->storeFromMasterData($request);
        }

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
     * Show the form for editing the specified operator assignment/account.
     */
    public function edit(User $operator): View
    {
        abort_unless($operator->isOperator(), 404);
        $operator->load(['activeOperatorAssignment', 'schoolUnit']);

        return view('admin.operators.edit', [
            'operator' => $operator,
            'jenjangOptions' => Jenjang::cases(),
            'mdmEnabled' => $this->mdmClient->isEnabled(),
            'mdmBaseUrl' => $this->mdmClient->baseUrl(),
        ]);
    }

    /**
     * Update the specified operator account (identity locked when managed by Master Data).
     */
    public function update(Request $request, User $operator): RedirectResponse
    {
        abort_unless($operator->isOperator(), 404);

        if ($operator->isMasterManaged() || $this->mdmClient->isEnabled()) {
            $validated = $request->validate([
                'jenjang' => ['required', new Enum(Jenjang::class)],
                'npsn' => ['nullable', 'string', 'max:30'],
                'phone' => ['nullable', 'string', 'max:30'],
                'sispena_account' => ['nullable', 'string', 'max:120'],
                'is_active' => ['nullable', 'boolean'],
            ], [
                'jenjang.required' => 'Jenjang pendidikan wajib dipilih.',
            ]);

            $jenjang = Jenjang::from($validated['jenjang']);
            $unit = SchoolUnit::resolveForJenjang($jenjang);
            $isActive = $request->boolean('is_active');

            if (array_key_exists('phone', $validated)) {
                $operator->update(['phone' => $validated['phone'] ?: $operator->phone]);
            }

            $this->syncService->assignMdmEmployeeToUnit(
                $operator,
                $unit,
                $request->user()->id,
                $validated['sispena_account'] ?? null,
                $validated['npsn'] ?? null,
                $isActive,
                'Pembaruan penugasan unit SISPENA oleh Administrator Yayasan',
                revokePreviousUnitHolder: false
            );

            return redirect()
                ->route('admin.operators.index')
                ->with('success', 'Penugasan unit & akun SISPENA untuk '.$operator->name.' berhasil diperbarui.');
        }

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
     * Assign or rotate SISPENA Operator team members for a SchoolUnit (supports adding >1 active operator
     * per unit via assignment_action='add', or full PIC handover via assignment_action='replace').
     */
    public function handover(Request $request): RedirectResponse
    {
        $mdmEnabled = $this->mdmClient->isEnabled();
        $allowedModes = $mdmEnabled ? ['mdm', 'existing'] : ['existing', 'new'];

        $validated = $request->validate([
            'school_unit_id' => ['required', 'integer', 'exists:school_units,id'],
            'assignment_action' => ['nullable', 'string', Rule::in(['add', 'replace'])],
            'handover_mode' => ['required', 'string', Rule::in($allowedModes)],
            'master_user_id' => ['required_if:handover_mode,mdm', 'nullable', 'integer', 'min:1'],
            'existing_user_id' => ['required_if:handover_mode,existing', 'nullable', 'integer', 'exists:users,id'],
            'name' => ['required_if:handover_mode,new', 'nullable', 'string', 'max:255'],
            'email' => ['required_if:handover_mode,new', 'nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required_if:handover_mode,new', 'nullable', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'sispena_account' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'school_unit_id.required' => 'Pilih satuan pendidikan / unit sekolah tujuan.',
            'handover_mode.in' => 'Saat terhubung ke Master Data, penambahan akun baru wajib dilakukan melalui Master Data Yayasan.',
            'master_user_id.required_if' => 'Pilih guru / staf aktif dari daftar Master Data Yayasan.',
            'existing_user_id.required_if' => 'Pilih guru / staf dari akun pusat Yayasan.',
            'name.required_if' => 'Nama guru pengganti wajib diisi.',
            'email.required_if' => 'Email guru pengganti wajib diisi.',
            'email.unique' => 'Email tersebut sudah ada di database — gunakan pilihan akun yang sudah ada.',
            'password.required_if' => 'Kata sandi awal wajib diisi untuk akun baru.',
        ]);

        $unit = SchoolUnit::findOrFail((int) $validated['school_unit_id']);
        $assignmentAction = (string) ($validated['assignment_action'] ?? 'replace');
        $revokePrevious = $assignmentAction === 'replace';

        if ($validated['handover_mode'] === 'mdm') {
            $mdmToken = $this->mdmClient->resolveToken($request->session()->get('mdm_token'));
            $resolvedUser = $this->resolveMdmEmployeeForAssignment((int) $validated['master_user_id'], $mdmToken);
            if ($resolvedUser instanceof RedirectResponse) {
                return $resolvedUser;
            }

            $defaultNote = $revokePrevious
                ? "Serah terima penanggung jawab SISPENA unit {$unit->name}"
                : "Penambahan anggota tim operator SISPENA unit {$unit->name}";

            $assignment = $this->syncService->assignMdmEmployeeToUnit(
                $resolvedUser,
                $unit,
                $request->user()->id,
                $validated['sispena_account'] ?? null,
                null,
                true,
                trim((string) ($validated['notes'] ?? '')) ?: $defaultNote,
                revokePreviousUnitHolder: $revokePrevious
            );

            $inviteFlash = $this->issueInviteIfPendingClaim($resolvedUser, $unit, $assignment, $request->user());
            $unitDisplayName = $unit->displayName();
            $successMsg = $revokePrevious
                ? "Serah terima Operator SISPENA untuk {$unitDisplayName} ke {$resolvedUser->name} berhasil! Drive Arsip dan Riwayat Prediksi unit tetap terjaga utuh."
                : "{$resolvedUser->name} berhasil ditambahkan ke tim Operator {$unitDisplayName}! Drive Arsip dan Riwayat Prediksi unit kini dapat dikelola bersama.";

            $redirect = redirect()->route('admin.operators.index')->with('success', $successMsg);
            if ($inviteFlash !== null) {
                $redirect->with('generated_invite', $inviteFlash);
            }

            return $redirect;
        }

        if ($validated['handover_mode'] === 'existing') {
            $newHolder = User::findOrFail((int) $validated['existing_user_id']);
            if ($newHolder->isAdmin()) {
                return back()->with('error', 'Akun Administrator Yayasan tidak dapat ditugaskan sebagai Operator unit.');
            }
        } else {
            $newHolder = null;
        }

        ['user' => $resolvedHolder, 'assignment' => $createdAssignment] = DB::transaction(
            function () use ($request, $validated, $unit, $newHolder, $revokePrevious): array {
                if ($revokePrevious) {
                    $previousUserIds = OperatorAssignment::where('school_unit_id', $unit->id)
                        ->where('is_active', true)
                        ->when($newHolder !== null, static fn ($q) => $q->where('user_id', '!=', $newHolder->id))
                        ->pluck('user_id')
                        ->all();

                    OperatorAssignment::where('school_unit_id', $unit->id)
                        ->where('is_active', true)
                        ->when($newHolder !== null, static fn ($q) => $q->where('user_id', '!=', $newHolder->id))
                        ->update([
                            'is_active' => false,
                            'revoked_at' => now(),
                        ]);

                    if (! empty($previousUserIds)) {
                        User::whereIn('id', $previousUserIds)
                            ->where('school_unit_id', $unit->id)
                            ->update([
                                'school_unit_id' => null,
                                'invite_claimed_at' => null,
                                'workflow_state' => json_encode(['reset_at' => now()->toIso8601String()]),
                            ]);

                        OperatorInvitation::whereIn('user_id', $previousUserIds)
                            ->whereNull('claimed_at')
                            ->whereNull('revoked_at')
                            ->update([
                                'revoked_at' => now(),
                                'encrypted_token' => null,
                            ]);
                    }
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
                    OperatorAssignment::where('user_id', $newHolder->id)
                        ->where('is_active', true)
                        ->where('school_unit_id', '!=', $unit->id)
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

                $existingAssignment = OperatorAssignment::where('user_id', $newHolder->id)
                    ->where('school_unit_id', $unit->id)
                    ->where('is_active', true)
                    ->latest('id')
                    ->first();

                $notes = trim((string) ($validated['notes'] ?? '')) ?: ($revokePrevious
                    ? "Serah terima penanggung jawab SISPENA unit {$unit->name}"
                    : "Penambahan anggota tim operator SISPENA unit {$unit->name}");

                $sispena = $validated['sispena_account'] ?: ($existingAssignment?->sispena_account ?? ($unit->npsn ? 'SISPENA-'.$unit->npsn : null));

                if ($existingAssignment !== null) {
                    $existingAssignment->update([
                        'sispena_account' => $sispena,
                        'assigned_by' => $request->user()->id,
                        'notes' => $notes,
                    ]);
                    $assignment = $existingAssignment->fresh();
                } else {
                    $assignment = OperatorAssignment::create([
                        'user_id' => $newHolder->id,
                        'school_unit_id' => $unit->id,
                        'sispena_account' => $sispena,
                        'is_active' => true,
                        'assigned_by' => $request->user()->id,
                        'assigned_at' => now(),
                        'notes' => $notes,
                    ]);
                }

                return ['user' => $newHolder->fresh(), 'assignment' => $assignment];
            }
        );

        $inviteFlash = $validated['handover_mode'] === 'existing'
            ? $this->issueInviteIfPendingClaim($resolvedHolder, $unit, $createdAssignment, $request->user())
            : null;

        $unitDisplayName = $unit->displayName();
        $successMsg = $revokePrevious
            ? "Serah terima Operator SISPENA untuk {$unitDisplayName} ke {$resolvedHolder->name} berhasil! Drive Arsip dan Riwayat Prediksi unit tetap terjaga utuh."
            : "{$resolvedHolder->name} berhasil ditambahkan ke tim Operator {$unitDisplayName}!";

        $redirect = redirect()->route('admin.operators.index')->with('success', $successMsg);
        if ($inviteFlash !== null) {
            $redirect->with('generated_invite', $inviteFlash);
        }

        return $redirect;
    }

    /**
     * Issue or regenerate a fresh single-use invite link for an active unit operator.
     */
    public function regenerateInvite(Request $request, User $operator): RedirectResponse
    {
        abort_unless($operator->isOperator(), 404);

        $unit = $operator->resolvedSchoolUnit();
        if ($unit === null || ! $operator->hasActiveOperatorAccess()) {
            return back()->with('error', "Operator {$operator->name} tidak memiliki penugasan unit aktif. Aktifkan penugasannya terlebih dahulu sebelum menerbitkan link undangan.");
        }

        $inviteFlash = $this->issueInviteIfPendingClaim(
            $operator,
            $unit,
            $operator->activeOperatorAssignment,
            $request->user(),
            force: true
        );

        return redirect()
            ->route('admin.operators.index')
            ->with('success', "Link undangan aktivasi baru untuk {$operator->name} ({$unit->displayName()}) berhasil dibuat.")
            ->with('generated_invite', $inviteFlash);
    }

    /**
     * Toggle active status of the specified operator's SIAKRE assignment.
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

                $this->invitationService->revokeActiveForUser($operator);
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
     * Revoke SIAKRE access cleanly (preserving master Yayasan account) or delete local operator record.
     */
    public function destroy(Request $request, User $operator): RedirectResponse
    {
        abort_unless($operator->isOperator(), 404);
        $name = $operator->name;

        if ($request->boolean('revoke_only') || $operator->isMasterManaged()) {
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
                    'invite_claimed_at' => null,
                ]);
                $operator->resetWorkflowProgress();

                $this->invitationService->revokeActiveForUser($operator);
            });

            return redirect()
                ->route('admin.operators.index')
                ->with('success', "Akses SISPENA/SIAKRE untuk {$name} dicabut. Akun Master Data Yayasan serta seluruh berkas unit sekolah tetap aman.");
        }

        $operatorId = $operator->id;
        $operator->delete();
        NotificationSyncService::deleteForOperator($operatorId);

        return redirect()
            ->route('admin.operators.index')
            ->with('success', "Akun operator {$name} berhasil dihapus.");
    }

    /**
     * Assign an MDM employee into a SIAKRE SchoolUnit (supporting multiple operators per unit) and generate
     * a copyable invite link if the operator has not claimed their password yet.
     */
    private function storeFromMasterData(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'master_user_id' => ['required', 'integer', 'min:1'],
            'jenjang' => ['required', new Enum(Jenjang::class)],
            'assignment_action' => ['nullable', 'string', Rule::in(['add', 'replace'])],
            'npsn' => ['nullable', 'string', 'max:30'],
            'sispena_account' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'master_user_id.required' => 'Pilih pegawai/guru dari Master Data Yayasan terlebih dahulu.',
            'jenjang.required' => 'Unit sekolah / jenjang akreditasi wajib dipilih.',
        ]);

        $mdmToken = $this->mdmClient->resolveToken($request->session()->get('mdm_token'));
        $employee = $this->resolveMdmEmployeeForAssignment((int) $validated['master_user_id'], $mdmToken);
        if ($employee instanceof RedirectResponse) {
            return $employee;
        }

        $jenjang = Jenjang::from($validated['jenjang']);
        $unit = SchoolUnit::resolveForJenjang($jenjang, null, $validated['npsn'] ?? null);
        $isActive = $request->boolean('is_active', true);
        $revokePrevious = ($validated['assignment_action'] ?? 'add') === 'replace';
        $wasInactiveOperator = ! $employee->isOperator() || ! $employee->hasActiveOperatorAccess();

        if ($wasInactiveOperator) {
            if ($employee->invite_claimed_at !== null) {
                $employee->forceFill(['invite_claimed_at' => null])->save();
            }
            $employee->resetWorkflowProgress();
        }

        $assignment = $this->syncService->assignMdmEmployeeToUnit(
            $employee,
            $unit,
            $request->user()->id,
            $validated['sispena_account'] ?? null,
            $validated['npsn'] ?? null,
            $isActive,
            $revokePrevious
                ? "Serah terima penanggung jawab SISPENA unit {$unit->name} dari Master Data"
                : "Penugasan tim operator SISPENA unit {$unit->name} dari Master Data",
            revokePreviousUnitHolder: $revokePrevious
        );

        $inviteFlash = $this->issueInviteIfPendingClaim($employee, $unit, $assignment, $request->user());

        $redirect = redirect()
            ->route('admin.operators.index')
            ->with('success', "{$employee->name} (Master Data) berhasil ditugaskan sebagai Operator {$unit->displayName()}.");

        if ($inviteFlash !== null) {
            $redirect->with('generated_invite', $inviteFlash);
        }

        return $redirect;
    }

    /**
     * Issue a fresh invitation link if the operator has not claimed their password yet (or forced),
     * returning flash data for the Admin copy-link banner.
     *
     * @return array<string, string>|null
     */
    private function issueInviteIfPendingClaim(
        User $operator,
        SchoolUnit $unit,
        ?OperatorAssignment $assignment,
        User $admin,
        bool $force = false
    ): ?array {
        if (! $operator->is_active || ! $operator->isOperator()) {
            return null;
        }

        if (! $force && $operator->hasClaimedInvitePassword()) {
            return null;
        }

        $issued = $this->invitationService->issueForOperator($operator, $unit, $assignment, $admin);

        return $this->invitationService->buildFlashPayload($operator, $unit, $issued);
    }

    /**
     * Resolve and validate an MDM user ID against live MDM API (or already synced shadow user).
     */
    private function resolveMdmEmployeeForAssignment(int $masterUserId, string $token): User|RedirectResponse
    {
        $mdmUser = null;

        if ($token !== '' && $this->mdmClient->isEnabled()) {
            $fetched = $this->mdmClient->fetchUser($token, $masterUserId);
            if ($fetched['ok']) {
                $mdmUser = $fetched['item'];
            }
        }

        if ($mdmUser !== null) {
            if ($this->syncService->isMdmSuperadmin($mdmUser)) {
                return back()->withInput()->withErrors([
                    'master_user_id' => 'Akun Superadmin Yayasan tidak dapat ditugaskan sebagai Operator unit.',
                ]);
            }

            if ($this->syncService->isStudentOrParent($mdmUser)) {
                return back()->withInput()->withErrors([
                    'master_user_id' => 'Akun Siswa atau Orang Tua tidak dapat ditugaskan sebagai Operator SISPENA.',
                ]);
            }

            if (! (bool) ($mdmUser['is_aktif'] ?? true)) {
                return back()->withInput()->withErrors([
                    'master_user_id' => 'Akun pengguna tersebut berstatus non-aktif di Master Data Yayasan.',
                ]);
            }

            return $this->syncService->upsertShadowUser($mdmUser);
        }

        $existing = User::where('master_user_id', $masterUserId)->first();
        if ($existing !== null && ! $existing->isAdmin()) {
            return $existing;
        }

        return back()->withInput()->withErrors([
            'master_user_id' => 'Data pengguna Master Data tidak ditemukan atau sesi token MDM telah berakhir. Silakan sinkronkan ulang atau masuk kembali.',
        ]);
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
