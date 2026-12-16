<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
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
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly MasterDataClientService $mdmClient,
        private readonly MasterDataSyncService $syncService
    ) {}

    /**
     * Display the main Admin dashboard with interactive jenjang telemetry.
     */
    public function index(Request $request): View
    {
        $mdmToken = $this->mdmClient->resolveToken($request->session()->get('mdm_token'));
        $syncedUnits = $mdmToken !== ''
            ? $this->syncService->syncUnitsFromMdm($mdmToken, withCounts: true)->keyBy(static fn (SchoolUnit $u): string => $u->jenjang->value)
            : SchoolUnit::all()->keyBy(static fn (SchoolUnit $u): string => $u->jenjang->value);

        $operatorsQuery = User::operators();
        $totalOperators = (clone $operatorsQuery)->count();
        $activeOperators = (clone $operatorsQuery)->where('is_active', true)->count();

        $operatorsByJenjang = [];
        foreach (Jenjang::cases() as $jenjang) {
            $operatorsByJenjang[$jenjang->value] = (clone $operatorsQuery)
                ->where('jenjang', $jenjang->value)
                ->count();
        }

        $docsPredictionQuery = AccreditationDocument::forPrediction();
        $totalPredictionDocs = (clone $docsPredictionQuery)->count();
        $validDocsCount = (clone $docsPredictionQuery)->where('status', DocumentStatus::Valid)->count();
        $pendingDocsCount = (clone $docsPredictionQuery)->where('status', DocumentStatus::Menunggu)->count();
        $revisionDocsCount = (clone $docsPredictionQuery)->where('status', DocumentStatus::Revisi)->count();

        $activeRegulationsCount = AssessmentRegulation::active()->count();
        $totalRegulationsCount = AssessmentRegulation::count();

        $jenjangSummaries = [];
        foreach (Jenjang::cases() as $jenjang) {
            $jenjangDocs = AccreditationDocument::forPrediction()
                ->where('jenjang', $jenjang->value);

            $count = (clone $jenjangDocs)->count();
            $valid = (clone $jenjangDocs)->where('status', DocumentStatus::Valid)->count();
            $pending = (clone $jenjangDocs)->where('status', DocumentStatus::Menunggu)->count();
            $revision = (clone $jenjangDocs)->where('status', DocumentStatus::Revisi)->count();
            $avgScore = (clone $jenjangDocs)->whereNotNull('self_score')->avg('self_score');
            $roundedScore = $avgScore ? round((float) $avgScore, 1) : 0;

            $activeReg = AssessmentRegulation::activeForJenjang($jenjang->value);

            $latestActiveRegPrediction = $activeReg !== null
                ? AccreditationPrediction::active()
                    ->submittedToAdmin()
                    ->where('jenjang', $jenjang->value)
                    ->where('regulation_id', $activeReg->id)
                    ->whereNotNull('calculated_at')
                    ->latest('calculated_at')
                    ->first()
                : null;

            $latestAnyPrediction = AccreditationPrediction::active()
                ->submittedToAdmin()
                ->where('jenjang', $jenjang->value)
                ->with('regulation')
                ->whereNotNull('calculated_at')
                ->latest('calculated_at')
                ->first();

            $predictedGrade = 'Belum Simulasi';
            $gradeColor = 'text-slate-500 bg-slate-100 border-slate-200';
            $hasValidActiveSimulation = false;
            $isOutdatedRegulation = false;
            $outdatedRegTitle = null;
            $outdatedScore = null;
            $sawScore = null;
            $sawScoreExact = 0.0;
            $latestTotalDocs = 0;
            $latestValidDocs = 0;
            $latestPendingDocs = 0;
            $latestRevisionDocs = 0;
            $referencePrediction = null;

            if ($latestActiveRegPrediction !== null && filled($latestActiveRegPrediction->predicted_grade)) {
                $hasValidActiveSimulation = true;
                $referencePrediction = $latestActiveRegPrediction;
                $predictedGrade = (string) $latestActiveRegPrediction->predicted_grade;
                $sawScore = $latestActiveRegPrediction->final_score !== null ? round((float) $latestActiveRegPrediction->final_score, 1) : null;
                $sawScoreExact = $latestActiveRegPrediction->final_score !== null ? round((float) $latestActiveRegPrediction->final_score, 3) : 0.0;
                $gradeColor = AssessmentRegulation::predictGrade((float) ($latestActiveRegPrediction->final_score ?? 0), $activeReg)['badge']
                    ?? 'text-slate-500 bg-slate-100 border-slate-200';
                $latestTotalDocs = $latestActiveRegPrediction->documents()->count();
                $latestValidDocs = $latestActiveRegPrediction->documents()->where('status', DocumentStatus::Valid)->count();
                $latestPendingDocs = $latestActiveRegPrediction->documents()->where('status', DocumentStatus::Menunggu)->count();
                $latestRevisionDocs = $latestActiveRegPrediction->documents()->where('status', DocumentStatus::Revisi)->count();
            } elseif ($latestAnyPrediction !== null && filled($latestAnyPrediction->predicted_grade)) {
                $isOutdatedRegulation = true;
                $referencePrediction = $latestAnyPrediction;
                $predictedGrade = 'Perlu Simulasi Ulang';
                $gradeColor = 'text-amber-700 bg-amber-50 border-amber-200';
                $outdatedRegTitle = $latestAnyPrediction->regulation_title_snapshot
                    ?: ($latestAnyPrediction->regulation?->title ?? 'Pedoman Sebelumnya');
                $outdatedScore = $latestAnyPrediction->final_score !== null
                    ? round((float) $latestAnyPrediction->final_score, 1)
                    : null;
            }

            $unitRecord = $syncedUnits->get($jenjang->value);

            $jenjangSummaries[$jenjang->value] = [
                'key' => $jenjang->value,
                'sort_order' => $jenjang->sortOrder(),
                'label' => $unitRecord?->displayCode() ?: $jenjang->label(),
                'full_name' => $unitRecord?->displayName() ?: $jenjang->displayUnitName(),
                'npsn' => $unitRecord?->npsn ?: '-',
                'scope_key' => $jenjang->regulationScope()->value,
                'scope_label' => $jenjang->regulationScope()->label(),
                'scope_badge' => $jenjang->regulationScope()->badgeClasses(),
                'enum' => $jenjang,
                'theme' => $jenjang->themeColors(),
                'operators_count' => $operatorsByJenjang[$jenjang->value] ?? 0,
                'total_docs' => $count,
                'valid_docs' => $valid,
                'pending_docs' => $pending,
                'revision_docs' => $revision,
                'latest_total_docs' => $latestTotalDocs,
                'latest_valid_docs' => $latestValidDocs,
                'latest_pending_docs' => $latestPendingDocs,
                'latest_revision_docs' => $latestRevisionDocs,
                'latest_completion_pct' => $latestTotalDocs > 0 ? (int) min(100, round(($latestValidDocs / max(1, $latestTotalDocs)) * 100)) : 0,
                'avg_score' => $sawScore ?? 0,
                'saw_score_exact' => $sawScoreExact,
                'predicted_grade' => $predictedGrade,
                'grade_color' => $gradeColor,
                'has_simulation' => $hasValidActiveSimulation,
                'is_outdated_regulation' => $isOutdatedRegulation,
                'outdated_regulation_title' => $outdatedRegTitle,
                'outdated_score' => $outdatedScore,
                'latest_calculated_human' => $referencePrediction?->calculated_at?->translatedFormat('d M Y'),
                'detail_url' => $referencePrediction !== null
                    ? route('admin.monitoring.prediction.show', $referencePrediction)
                    : route('admin.monitoring.index', ['jenjang' => $jenjang->value]),
                'active_regulation' => $activeReg?->title ?? $activeReg?->regulation_number,
                'completion_pct' => $count > 0 ? (int) min(100, round(($valid / max(1, $count)) * 100)) : 0,
            ];
        }

        $recentDocuments = AccreditationDocument::forPrediction()
            ->with(['operator', 'regulation'])
            ->latest()
            ->take(10)
            ->get();

        $activeRegulations = AssessmentRegulation::active()
            ->latest('year')
            ->take(4)
            ->get();

        $admin = $request->user();
        $workflowSteps = $admin?->adminWorkflowSteps() ?? [1 => false, 2 => false, 3 => false, 4 => false];

        return view('admin.dashboard', [
            'totalOperators' => $totalOperators,
            'activeOperators' => $activeOperators,
            'operatorsByJenjang' => $operatorsByJenjang,
            'totalPredictionDocs' => $totalPredictionDocs,
            'validDocsCount' => $validDocsCount,
            'pendingDocsCount' => $pendingDocsCount,
            'revisionDocsCount' => $revisionDocsCount,
            'activeRegulationsCount' => $activeRegulationsCount,
            'totalRegulationsCount' => $totalRegulationsCount,
            'jenjangSummaries' => $jenjangSummaries,
            'recentDocuments' => $recentDocuments,
            'activeRegulations' => $activeRegulations,
            'workflowSteps' => $workflowSteps,
        ]);
    }

    /**
     * Mark Step 4 of the Admin dashboard workflow completed when the Admin views the readiness summary.
     */
    public function completeWorkflowStep4(Request $request): JsonResponse
    {
        $completed = $request->user()?->markAdminWorkflowStep4IfReady() ?? false;

        return response()->json(['completed' => $completed]);
    }
}
