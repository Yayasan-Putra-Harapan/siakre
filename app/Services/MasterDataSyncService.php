<?php

namespace App\Services;

use App\Enums\Jenjang;
use App\Enums\UserRole;
use App\Models\OperatorAssignment;
use App\Models\OperatorInvitation;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MasterDataSyncService
{
    public function __construct(
        private readonly MasterDataClientService $client
    ) {}

    public function isMdmSuperadmin(array $mdmUser): bool
    {
        return strtolower(trim((string) ($mdmUser['role'] ?? ''))) === 'superadmin';
    }

    public function isStudentOrParent(array $mdmUser): bool
    {
        $role = strtolower(trim((string) ($mdmUser['role'] ?? '')));

        return ! empty($mdmUser['siswa_id'])
            || ! empty($mdmUser['orang_tua_id'])
            || in_array($role, ['siswa', 'orang_tua'], true);
    }

    public function isEligibleStaffForOperator(array $mdmUser): bool
    {
        if ($this->isMdmSuperadmin($mdmUser) || $this->isStudentOrParent($mdmUser)) {
            return false;
        }

        return (bool) ($mdmUser['is_aktif'] ?? true);
    }

    /**
     * Upsert a single MDM unit payload into SIAKRE's school_units table (skipping non-BAN-PDM units like BOARDING).
     *
     * @param  array<string, mixed>  $mdmUnit
     */
    public function syncUnitFromPayload(array $mdmUnit): ?SchoolUnit
    {
        $jenjang = Jenjang::fromMasterJenjang($mdmUnit['jenjang'] ?? ($mdmUnit['kode_unit'] ?? null));
        if ($jenjang === null) {
            return null;
        }

        $masterUnitId = isset($mdmUnit['id']) ? (int) $mdmUnit['id'] : null;
        $unit = null;

        if ($masterUnitId) {
            $unit = SchoolUnit::where('master_unit_id', $masterUnitId)->first();
        }
        if ($unit === null) {
            $unit = SchoolUnit::where('code', $jenjang->value)->first();
        }

        $theme = $jenjang->themeColors();
        $logoPath = match ($jenjang) {
            Jenjang::Tpa, Jenjang::Paud, Jenjang::Tk => 'images/logo-paud-putra-harapan.png',
            Jenjang::Sd => 'images/logo-sd-putra-harapan.jpg',
            Jenjang::Smp => 'images/logo-smp-putra-harapan.jpg',
            Jenjang::Sma => 'images/logo-sma-putra-harapan.jpg',
        };

        $attributes = [
            'master_unit_id' => $masterUnitId,
            'code' => $jenjang->value,
            'master_code' => isset($mdmUnit['kode_unit']) ? strtoupper(trim((string) $mdmUnit['kode_unit'])) : $jenjang->masterJenjangCode(),
            'jenjang' => $jenjang,
            'master_jenjang' => isset($mdmUnit['jenjang']) ? strtoupper(trim((string) $mdmUnit['jenjang'])) : $jenjang->masterJenjangCode(),
            'regulation_scope' => $jenjang->regulationScope(),
            'name' => trim((string) ($mdmUnit['nama_unit'] ?? '')) ?: ($jenjang->label().' Putra Harapan'),
            'headmaster_name' => $this->nullableString($mdmUnit['kepala_sekolah'] ?? null),
            'phone' => $this->nullableString($mdmUnit['telepon'] ?? null),
            'email' => $this->nullableString($mdmUnit['email'] ?? null),
            'address' => $this->nullableString($mdmUnit['alamat'] ?? null),
            'logo_path' => $logoPath,
            'theme_color' => $theme['primary'],
            'is_active' => array_key_exists('is_aktif', $mdmUnit) ? (bool) $mdmUnit['is_aktif'] : true,
            'master_synced_at' => now(),
        ];

        if (array_key_exists('total_siswa', $mdmUnit) && $mdmUnit['total_siswa'] !== null) {
            $attributes['student_count'] = (int) $mdmUnit['total_siswa'];
        }
        if (array_key_exists('total_karyawan', $mdmUnit) && $mdmUnit['total_karyawan'] !== null) {
            $attributes['staff_count'] = (int) $mdmUnit['total_karyawan'];
        }

        if ($unit === null) {
            $unit = SchoolUnit::create($attributes);
        } else {
            $unit->update($attributes);
        }

        // Keep cached school_name aligned on active assigned operators for this unit
        User::where('school_unit_id', $unit->id)->update([
            'school_name' => $unit->name,
        ]);

        return $unit;
    }

    /**
     * Sync all accredited school units (TPA, PG->paud, TK, SD, SMP, SMA) from Master Data.
     * Falls back seamlessly to local records when MDM is temporarily unreachable.
     *
     * @return Collection<int, SchoolUnit>
     */
    public function syncUnitsFromMdm(?string $token = null, bool $withCounts = false, bool $force = false): Collection
    {
        $resolvedToken = $this->client->resolveToken($token);
        if (! $this->client->isEnabled() || $resolvedToken === '') {
            return SchoolUnit::orderedByJenjang()->get();
        }

        $cacheKey = 'siakre_mdm_units_synced_'.($withCounts ? 'counts' : 'basic');
        if (! $force && Cache::has($cacheKey)) {
            return SchoolUnit::orderedByJenjang()->get();
        }

        $listResult = $this->client->fetchUnits($resolvedToken);
        if (! $listResult['ok'] || empty($listResult['items'])) {
            return SchoolUnit::orderedByJenjang()->get();
        }

        foreach ($listResult['items'] as $unitPayload) {
            $detailPayload = $unitPayload;
            if ($withCounts && ! empty($unitPayload['id']) && Jenjang::fromMasterJenjang($unitPayload['jenjang'] ?? null) !== null) {
                $detail = $this->client->fetchUnit($resolvedToken, (int) $unitPayload['id']);
                if ($detail['ok'] && ! empty($detail['item'])) {
                    $detailPayload = array_merge($unitPayload, $detail['item']);
                }
            }

            $this->syncUnitFromPayload($detailPayload);
        }

        Cache::put($cacheKey, now()->toIso8601String(), now()->addMinutes(5));

        return SchoolUnit::orderedByJenjang()->get();
    }

    /**
     * Sync an authenticated MDM user payload during Login or SSO callback.
     *
     * @param  array<string, mixed>  $mdmUser
     */
    public function syncAuthenticatedUser(array $mdmUser, ?string $token = null): User
    {
        $resolvedToken = $this->client->resolveToken($token);

        if ($resolvedToken !== '' && $this->isMdmSuperadmin($mdmUser)) {
            $this->syncUnitsFromMdm($resolvedToken, withCounts: false);
        }

        return DB::transaction(function () use ($mdmUser, $resolvedToken): User {
            $user = $this->upsertShadowUser($mdmUser);

            if ($this->isMdmSuperadmin($mdmUser)) {
                $user->update([
                    'role' => UserRole::Admin,
                    'school_unit_id' => null,
                    'jenjang' => null,
                    'school_name' => 'Yayasan Putra Harapan',
                ]);

                return $user->fresh();
            }

            // Sync user's MDM unit if mapped to one of the 6 accredited school levels
            $mappedUnit = null;
            if (! empty($mdmUser['unit']) && is_array($mdmUser['unit'])) {
                $mappedUnit = $this->syncUnitFromPayload($mdmUser['unit']);
            } elseif (! empty($mdmUser['unit_id']) && $resolvedToken !== '') {
                $fetchedUnit = $this->client->fetchUnit($resolvedToken, (int) $mdmUser['unit_id']);
                if ($fetchedUnit['ok']) {
                    $mappedUnit = $this->syncUnitFromPayload($fetchedUnit['item']);
                }
            }

            if ($mappedUnit === null && ! empty($mdmUser['unit_id'])) {
                $mappedUnit = SchoolUnit::where('master_unit_id', (int) $mdmUser['unit_id'])->first();
            }

            $activeAssignment = $user->operatorAssignments()
                ->where('is_active', true)
                ->with('schoolUnit')
                ->latest('id')
                ->first();

            if ($activeAssignment !== null && $activeAssignment->schoolUnit !== null) {
                $assignedUnit = $activeAssignment->schoolUnit;
                $user->update([
                    'role' => $user->is_active ? UserRole::Operator : UserRole::YayasanStaff,
                    'school_unit_id' => $assignedUnit->id,
                    'jenjang' => $assignedUnit->jenjang,
                    'school_name' => $assignedUnit->name,
                    'npsn' => $assignedUnit->npsn ?: $user->npsn,
                ]);

                return $user->fresh();
            }

            // Initial auto-binding ONLY when user has role 'operator' in MDM for an accredited unit (not BOARDING),
            // has never been revoked in SIAKRE, and the target unit does not already have a different active PIC.
            $mdmRole = strtolower(trim((string) ($mdmUser['role'] ?? '')));
            $wasRevoked = $user->operatorAssignments()->where('is_active', false)->exists();
            $autoAssignEnabled = (bool) config('services.mdm.auto_assign_mdm_operators', true);

            if (
                $autoAssignEnabled
                && $mdmRole === 'operator'
                && $mappedUnit !== null
                && $user->is_active
                && ! $wasRevoked
            ) {
                $unitAlreadyHeldBySomeoneElse = OperatorAssignment::where('school_unit_id', $mappedUnit->id)
                    ->where('is_active', true)
                    ->where('user_id', '!=', $user->id)
                    ->exists();

                if (! $unitAlreadyHeldBySomeoneElse) {
                    OperatorAssignment::create([
                        'user_id' => $user->id,
                        'school_unit_id' => $mappedUnit->id,
                        'sispena_account' => $mappedUnit->npsn ? 'SISPENA-'.$mappedUnit->npsn : null,
                        'is_active' => true,
                        'assigned_at' => now(),
                        'notes' => 'Sinkronisasi otomatis akun Operator unit dari Master Data',
                    ]);

                    $user->update([
                        'role' => UserRole::Operator,
                        'school_unit_id' => $mappedUnit->id,
                        'jenjang' => $mappedUnit->jenjang,
                        'school_name' => $mappedUnit->name,
                        'npsn' => $mappedUnit->npsn ?: $user->npsn,
                    ]);

                    return $user->fresh();
                }
            }

            $user->update([
                'role' => UserRole::YayasanStaff,
                'school_unit_id' => $mappedUnit?->id,
                'jenjang' => $mappedUnit?->jenjang,
                'school_name' => $mappedUnit?->name ?? ($mdmUser['unit']['nama_unit'] ?? null),
            ]);

            return $user->fresh();
        });
    }

    /**
     * Upsert an MDM employee/user payload cleanly without creating credentials or altering Admin assignments.
     *
     * @param  array<string, mixed>  $mdmUser
     */
    public function upsertShadowUser(array $mdmUser): User
    {
        $masterId = (int) ($mdmUser['id'] ?? 0);
        $ssoSub = $this->nullableString($mdmUser['sso_sub'] ?? null);
        $email = trim((string) ($mdmUser['email'] ?? ''));
        $username = $this->nullableString($mdmUser['username'] ?? null);
        $phone = $this->nullableString($mdmUser['karyawan']['telepon'] ?? ($mdmUser['karyawan']['no_hp'] ?? null));

        $user = $ssoSub !== null ? User::where('sso_sub', $ssoSub)->first() : null;
        if ($user === null && $masterId > 0) {
            $user = User::where('master_user_id', $masterId)->first();
        }
        if ($user === null && $email !== '') {
            $user = User::where('email', $email)->first();
        }

        // Prevent username collision against unrelated legacy rows
        if ($username !== null) {
            $usernameConflict = User::where('username', $username)
                ->when($user !== null, static fn ($q) => $q->where('id', '!=', $user->id))
                ->exists();
            if ($usernameConflict) {
                $username = null;
            }
        }

        $attributes = [
            'master_user_id' => $masterId > 0 ? $masterId : null,
            'name' => trim((string) ($mdmUser['name'] ?? ($email ?: 'Pengguna Yayasan'))),
            'username' => $username,
            'email' => $email,
            'master_role' => $this->nullableString($mdmUser['role'] ?? null),
            'master_unit_id' => isset($mdmUser['unit_id']) ? (int) $mdmUser['unit_id'] : null,
            'master_karyawan_id' => isset($mdmUser['karyawan_id']) ? (int) $mdmUser['karyawan_id'] : null,
            'is_active' => array_key_exists('is_aktif', $mdmUser) ? (bool) $mdmUser['is_aktif'] : true,
            'master_synced_at' => now(),
        ];

        if ($ssoSub !== null) {
            $attributes['sso_sub'] = $ssoSub;
        }

        if ($phone !== null) {
            $attributes['phone'] = $phone;
        }

        if ($user === null) {
            $attributes['password'] = null;
            $attributes['role'] = $this->isMdmSuperadmin($mdmUser) ? UserRole::Admin : UserRole::YayasanStaff;

            return User::create($attributes);
        }

        $user->update($attributes);

        return $user->fresh();
    }

    /**
     * Assign or transfer SISPENA Operator responsibility of a SchoolUnit to a synced MDM employee.
     */
    public function assignMdmEmployeeToUnit(
        User $employee,
        SchoolUnit $unit,
        int $assignedById,
        ?string $sispenaAccount = null,
        ?string $npsn = null,
        bool $isActive = true,
        ?string $notes = null,
        bool $revokePreviousUnitHolder = true
    ): OperatorAssignment {
        return DB::transaction(function () use (
            $employee,
            $unit,
            $assignedById,
            $sispenaAccount,
            $npsn,
            $isActive,
            $notes,
            $revokePreviousUnitHolder
        ): OperatorAssignment {
            if ($npsn !== null && trim($npsn) !== '') {
                $unit->update(['npsn' => trim($npsn)]);
            }

            if ($revokePreviousUnitHolder && $isActive) {
                $previousUserIds = OperatorAssignment::where('school_unit_id', $unit->id)
                    ->where('is_active', true)
                    ->where('user_id', '!=', $employee->id)
                    ->pluck('user_id')
                    ->all();

                OperatorAssignment::where('school_unit_id', $unit->id)
                    ->where('is_active', true)
                    ->where('user_id', '!=', $employee->id)
                    ->update([
                        'is_active' => false,
                        'revoked_at' => now(),
                    ]);

                if (! empty($previousUserIds)) {
                    User::whereIn('id', $previousUserIds)
                        ->where('role', UserRole::Operator->value)
                        ->update([
                            'role' => UserRole::YayasanStaff->value,
                            'school_unit_id' => null,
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

            // Revoke any old assignment held by this employee on other units
            OperatorAssignment::where('user_id', $employee->id)
                ->where('is_active', true)
                ->where('school_unit_id', '!=', $unit->id)
                ->update([
                    'is_active' => false,
                    'revoked_at' => now(),
                ]);

            $employee->update([
                'role' => $isActive ? UserRole::Operator : UserRole::YayasanStaff,
                'school_unit_id' => $unit->id,
                'jenjang' => $unit->jenjang,
                'school_name' => $unit->name,
                'npsn' => $unit->npsn,
                'is_active' => $isActive,
            ]);

            $existing = OperatorAssignment::where('user_id', $employee->id)
                ->where('school_unit_id', $unit->id)
                ->latest('id')
                ->first();

            $resolvedSispena = $this->nullableString($sispenaAccount)
                ?? $existing?->sispena_account
                ?? ($unit->npsn ? 'SISPENA-'.$unit->npsn : null);

            if ($existing !== null) {
                $existing->update([
                    'sispena_account' => $resolvedSispena,
                    'is_active' => $isActive,
                    'assigned_by' => $assignedById,
                    'assigned_at' => $existing->assigned_at ?? now(),
                    'revoked_at' => $isActive ? null : ($existing->revoked_at ?? now()),
                    'notes' => $notes ?: "Penugasan operator SISPENA unit {$unit->name} via Master Data",
                ]);

                return $existing->fresh();
            }

            return OperatorAssignment::create([
                'user_id' => $employee->id,
                'school_unit_id' => $unit->id,
                'sispena_account' => $resolvedSispena,
                'is_active' => $isActive,
                'assigned_by' => $assignedById,
                'assigned_at' => now(),
                'revoked_at' => $isActive ? null : now(),
                'notes' => $notes ?: "Penugasan operator SISPENA unit {$unit->name} via Master Data",
            ]);
        });
    }

    /**
     * Fetch active eligible employees from MDM (excluding superadmin, siswa, orang_tua) for Admin assignment dropdowns.
     *
     * @return list<array{
     *     master_user_id: int,
     *     name: string,
     *     username: ?string,
     *     email: string,
     *     role: string,
     *     unit_id: ?int,
     *     unit_label: string,
     *     unit_code: string,
     *     mapped_jenjang: ?string
     * }>
     */
    public function fetchAssignableMdmEmployees(?string $token = null, bool $force = false): array
    {
        $resolvedToken = $this->client->resolveToken($token);
        if (! $this->client->isEnabled() || $resolvedToken === '') {
            return [];
        }

        $cacheKey = 'siakre_mdm_assignable_employees_v3';
        if (! $force && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $unitsResult = $this->client->fetchUnits($resolvedToken);
        $unitMap = [];
        foreach ($unitsResult['items'] as $u) {
            if (! empty($u['id'])) {
                $unitMap[(int) $u['id']] = $u;
            }
        }

        $usersResult = $this->client->fetchUsers($resolvedToken, ['is_aktif' => 1], 100, 10);
        if (! $usersResult['ok']) {
            return [];
        }

        $employees = [];
        foreach ($usersResult['items'] as $rawUser) {
            if (! $this->isEligibleStaffForOperator($rawUser)) {
                continue;
            }

            $uId = isset($rawUser['unit_id']) ? (int) $rawUser['unit_id'] : null;
            $unitInfo = $rawUser['unit'] ?? ($uId !== null ? ($unitMap[$uId] ?? null) : null);
            $unitName = is_array($unitInfo) ? (string) ($unitInfo['nama_unit'] ?? '') : '';
            $rawUnitCode = is_array($unitInfo) ? strtoupper((string) ($unitInfo['kode_unit'] ?? ($unitInfo['jenjang'] ?? ''))) : '';
            $mappedEnum = is_array($unitInfo) ? Jenjang::fromMasterJenjang($unitInfo['jenjang'] ?? $rawUnitCode) : null;
            $mappedJenjang = $mappedEnum?->value;

            $displayCode = $mappedEnum !== null ? $mappedEnum->label() : $rawUnitCode;
            $displayLabel = $mappedEnum !== null
                ? ($mappedEnum === Jenjang::Tpa || $mappedEnum === Jenjang::Paud
                    ? $mappedEnum->displayUnitName()
                    : ($unitName !== '' ? "{$unitName} ({$displayCode})" : $mappedEnum->displayUnitName()))
                : ($unitName !== '' ? "{$unitName} ({$rawUnitCode})" : 'Lintas / Unit Yayasan');

            $employees[] = [
                'master_user_id' => (int) $rawUser['id'],
                'name' => trim((string) ($rawUser['name'] ?? '')),
                'username' => $this->nullableString($rawUser['username'] ?? null),
                'email' => trim((string) ($rawUser['email'] ?? '')),
                'role' => strtolower(trim((string) ($rawUser['role'] ?? 'staf'))),
                'unit_id' => $uId,
                'unit_label' => $displayLabel,
                'unit_code' => $displayCode,
                'mapped_jenjang' => $mappedJenjang,
            ];
        }

        usort($employees, static function (array $a, array $b): int {
            $weightCmp = Jenjang::sortWeightFromValue($a['mapped_jenjang'] ?? ($a['unit_code'] ?? null))
                <=> Jenjang::sortWeightFromValue($b['mapped_jenjang'] ?? ($b['unit_code'] ?? null));

            if ($weightCmp !== 0) {
                return $weightCmp;
            }

            return strcasecmp($a['name'], $b['name']);
        });

        Cache::put($cacheKey, $employees, now()->addMinutes(3));

        return $employees;
    }

    /**
     * Resolve active academic year string from Master Data (falling back cleanly when offline).
     */
    public function resolveActiveAcademicYear(?string $token = null): string
    {
        $resolvedToken = $this->client->resolveToken($token);
        if (! $this->client->isEnabled() || $resolvedToken === '') {
            return '2025/2026';
        }

        return (string) Cache::remember('siakre_mdm_active_academic_year', now()->addMinutes(10), function () use ($resolvedToken): string {
            $result = $this->client->fetchAcademicYears($resolvedToken);
            if (! $result['ok'] || empty($result['items'])) {
                return '2025/2026';
            }

            $active = collect($result['items'])->first(static function (array $row): bool {
                return (bool) ($row['is_aktif'] ?? false)
                    || strtolower((string) ($row['status'] ?? '')) === 'aktif';
            }) ?? $result['items'][0];

            $candidate = $active['nama'] ?? ($active['tahun_ajaran'] ?? ($active['tahun'] ?? null));
            if (! is_string($candidate) || trim($candidate) === '') {
                return '2025/2026';
            }

            if (preg_match('/(\d{4})\s*\/\s*(\d{4})/', $candidate, $match)) {
                return "{$match[1]}/{$match[2]}";
            }

            return mb_substr(trim($candidate), 0, 20);
        });
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
