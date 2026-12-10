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

            $latestPrediction = AccreditationPrediction::active()
                ->submittedToAdmin()
                ->where('jenjang', $jenjang->value)
                ->whereNotNull('calculated_at')
                ->latest('calculated_at')
                ->first();

            $predictedGrade = 'Belum Simulasi';
            $gradeColor = 'text-slate-500 bg-slate-100 border-slate-200';
            $sawScore = null;
            $latestTotalDocs = $count;
            $latestValidDocs = $valid;

            if ($latestPrediction !== null && filled($latestPrediction->predicted_grade)) {
                $predictedGrade = (string) $latestPrediction->predicted_grade;
                $sawScore = $latestPrediction->final_score !== null ? round((float) $latestPrediction->final_score, 1) : null;
                $gradeColor = AssessmentRegulation::predictGrade((float) ($latestPrediction->final_score ?? 0), $activeReg)['badge']
                    ?? 'text-slate-500 bg-slate-100 border-slate-200';
                $latestTotalDocs = $latestPrediction->documents()->count();
                $latestValidDocs = $latestPrediction->documents()->where('status', DocumentStatus::Valid)->count();
            } elseif ($count > 0 && $roundedScore > 0) {
                $prediction = AssessmentRegulation::predictGrade($roundedScore, $activeReg);
                $predictedGrade = $prediction['label'];
                $gradeColor = $prediction['badge'];
                $sawScore = $roundedScore;
            }

            $unitRecord = $syncedUnits->get($jenjang->value);

            $jenjangSummaries[$jenjang->value] = [
                'key' => $jenjang->value,
                'label' => $unitRecord?->displayCode() ?: $jenjang->label(),
                'full_name' => $unitRecord?->displayName() ?: $jenjang->displayUnitName(),
                'npsn' => $unitRecord?->npsn ?: '-',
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
                'latest_completion_pct' => $latestTotalDocs > 0 ? (int) min(100, round(($latestValidDocs / max(1, $latestTotalDocs)) * 100)) : 0,
                'avg_score' => $sawScore ?? $roundedScore,
                'predicted_grade' => $predictedGrade,
                'grade_color' => $gradeColor,
                'has_simulation' => $predictedGrade !== 'Belum Simulasi',
                'active_regulation' => $activeReg?->regulation_number ?? $activeReg?->title,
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
        ]);
    }
}
