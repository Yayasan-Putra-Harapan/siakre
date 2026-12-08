<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\AssessmentRegulation;
use App\Models\SchoolUnit;
use App\Models\User;
use App\Services\MasterDataClientService;
use App\Services\MasterDataSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntegrationController extends Controller
{
    public function __construct(
        private readonly MasterDataClientService $mdmClient,
        private readonly MasterDataSyncService $syncService
    ) {}

    /**
     * Basic system health endpoint for Portal & Yayasan monitoring.
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'siakre',
            'mdm_enabled' => $this->mdmClient->isEnabled(),
            'mdm_base_url' => $this->mdmClient->baseUrl(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Check whether a Master Data user holds Admin or active Operator SISPENA access inside SIAKRE.
     */
    public function accessCheck(Request $request): JsonResponse
    {
        $masterUserId = $request->integer('master_user_id');
        $email = trim((string) $request->query('email', ''));

        if ($masterUserId <= 0 && $email === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Parameter master_user_id atau email wajib disertakan.',
            ], 422);
        }

        $user = $masterUserId > 0
            ? User::where('master_user_id', $masterUserId)->first()
            : null;
        if ($user === null && $email !== '') {
            $user = User::where('email', $email)->first();
        }

        if ($user === null) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'has_access' => false,
                    'siakre_role' => 'none',
                    'school_unit' => null,
                    'sispena_account' => null,
                ],
            ]);
        }

        if ($user->isAdmin() && $user->is_active) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'has_access' => true,
                    'siakre_role' => 'admin',
                    'master_user_id' => $user->master_user_id,
                    'email' => $user->email,
                    'name' => $user->name,
                    'school_unit' => null,
                    'sispena_account' => null,
                ],
            ]);
        }

        $assignment = $user->hasActiveOperatorAccess()
            ? $user->activeOperatorAssignment()->with('schoolUnit')->first()
            : null;
        $unit = $user->resolvedSchoolUnit();

        if (! $user->hasActiveOperatorAccess() || $unit === null) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'has_access' => false,
                    'siakre_role' => 'none',
                    'master_user_id' => $user->master_user_id,
                    'email' => $user->email,
                    'name' => $user->name,
                    'school_unit' => null,
                    'sispena_account' => null,
                ],
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'has_access' => true,
                'siakre_role' => 'operator',
                'master_user_id' => $user->master_user_id,
                'email' => $user->email,
                'name' => $user->name,
                'sispena_account' => $assignment?->sispena_account,
                'school_unit' => [
                    'id' => $unit->id,
                    'master_unit_id' => $unit->master_unit_id,
                    'kode_unit' => $unit->masterCode(),
                    'jenjang' => $unit->jenjang->value,
                    'nama_unit' => $unit->name,
                    'regulation_scope' => $unit->jenjang->regulationScope()->value,
                ],
            ],
        ]);
    }

    /**
     * Expose per-unit accreditation readiness, document progress, and SAW predictions to Portal Yayasan / BI.
     */
    public function readinessSummary(Request $request): JsonResponse
    {
        if (SchoolUnit::count() < count(Jenjang::cases())) {
            foreach (Jenjang::cases() as $jenjang) {
                SchoolUnit::resolveForJenjang($jenjang);
            }
        }

        $query = SchoolUnit::with(['activeAssignment.user', 'activeAssignments.user'])->orderedByJenjang();

        if ($request->filled('master_unit_id')) {
            $query->where('master_unit_id', $request->integer('master_unit_id'));
        }

        if ($request->filled('jenjang')) {
            $mapped = Jenjang::fromMasterJenjang($request->string('jenjang')->value());
            if ($mapped !== null) {
                $query->where('jenjang', $mapped->value);
            }
        }

        $units = $query->get()->map(function (SchoolUnit $unit): array {
            $activeReg = AssessmentRegulation::activeForJenjang($unit->jenjang->value);

            $docsQuery = AccreditationDocument::forPrediction()
                ->where(function ($q) use ($unit): void {
                    $q->where('school_unit_id', $unit->id)
                        ->orWhere(function ($sub) use ($unit): void {
                            $sub->whereNull('school_unit_id')->where('jenjang', $unit->jenjang->value);
                        });
                });

            $totalDocs = (clone $docsQuery)->count();
            $validDocs = (clone $docsQuery)->where('status', DocumentStatus::Valid)->count();
            $pendingDocs = (clone $docsQuery)->where('status', DocumentStatus::Menunggu)->count();
            $revisionDocs = (clone $docsQuery)->where('status', DocumentStatus::Revisi)->count();

            $latestPrediction = AccreditationPrediction::forSchoolUnit($unit->id)
                ->active()
                ->where('status', 'calculated')
                ->latest('calculated_at')
                ->first();

            $activeHolder = $unit->activeAssignment?->user;
            $activeOperatorsList = $unit->activeAssignments
                ->map(static function ($assign): ?array {
                    $u = $assign->user;
                    if (! $u) {
                        return null;
                    }

                    return [
                        'master_user_id' => $u->master_user_id,
                        'name' => $u->name,
                        'email' => $u->email,
                        'sispena_account' => $assign->sispena_account,
                        'invite_claimed' => $u->hasClaimedInvitePassword(),
                    ];
                })
                ->filter()
                ->values()
                ->all();

            return [
                'unit_id' => $unit->id,
                'master_unit_id' => $unit->master_unit_id,
                'kode_unit' => $unit->masterCode(),
                'jenjang' => $unit->jenjang->value,
                'nama_unit' => $unit->name,
                'npsn' => $unit->npsn,
                'regulation_scope' => $unit->jenjang->regulationScope()->value,
                'active_regulation' => $activeReg ? [
                    'id' => $activeReg->id,
                    'title' => $activeReg->title,
                    'regulation_number' => $activeReg->regulation_number,
                    'year' => $activeReg->year,
                ] : null,
                'documents' => [
                    'total' => $totalDocs,
                    'valid' => $validDocs,
                    'pending' => $pendingDocs,
                    'revision' => $revisionDocs,
                    'completion_percentage' => $totalDocs > 0 ? round(($validDocs / $totalDocs) * 100, 1) : 0.0,
                ],
                'latest_prediction' => $latestPrediction ? [
                    'id' => $latestPrediction->id,
                    'title' => $latestPrediction->title,
                    'academic_year' => $latestPrediction->academic_year,
                    'final_score' => (float) $latestPrediction->final_score,
                    'predicted_grade' => $latestPrediction->predicted_grade,
                    'calculated_at' => $latestPrediction->calculated_at?->toIso8601String(),
                ] : null,
                'active_operator' => $activeHolder ? [
                    'master_user_id' => $activeHolder->master_user_id,
                    'name' => $activeHolder->name,
                    'email' => $activeHolder->email,
                    'sispena_account' => $unit->activeAssignment?->sispena_account,
                ] : null,
                'active_operators' => $activeOperatorsList,
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => $units,
        ]);
    }

    /**
     * Receive user status/profile synchronization webhook from Master Data Yayasan.
     */
    public function syncUserWebhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'master_user_id' => ['nullable', 'integer', 'min:1'],
            'id' => ['nullable', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'string', 'max:50'],
            'unit_id' => ['nullable', 'integer'],
            'is_aktif' => ['required', 'boolean'],
            'karyawan_id' => ['nullable', 'integer'],
            'siswa_id' => ['nullable', 'integer'],
            'orang_tua_id' => ['nullable', 'integer'],
        ]);

        $masterId = (int) ($validated['master_user_id'] ?? $validated['id'] ?? 0);
        if ($masterId <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Field id atau master_user_id wajib diisi.',
            ], 422);
        }

        $payload = array_merge($validated, ['id' => $masterId]);
        if ($this->syncService->isStudentOrParent($payload)) {
            return response()->json([
                'status' => 'ignored',
                'message' => 'Akun Siswa/Orang Tua tidak dikelola dalam SIAKRE.',
            ]);
        }

        $user = $this->syncService->syncAuthenticatedUser($payload);

        if (! (bool) $validated['is_aktif']) {
            $user->operatorAssignments()
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'revoked_at' => now(),
                ]);

            if (! $user->isAdmin()) {
                $user->update([
                    'role' => UserRole::YayasanStaff,
                    'school_unit_id' => null,
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $user->id,
                'master_user_id' => $user->master_user_id,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role' => $user->role->value,
            ],
        ]);
    }
}
