<?php

namespace App\Http\Controllers\Operator;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Operator\Concerns\ResolvesOperatorViews;
use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Models\AssessmentRegulation;
use App\Services\NotificationSyncService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesOperatorViews;

    /**
     * Display the main Operator portal dashboard tailored to the unit's logo theme.
     */
    public function index(Request $request): View
    {
        $operator = $request->user();
        $unit = $operator->resolvedSchoolUnit();
        $unitId = $unit?->id;
        $jenjang = $unit?->jenjang ?? $operator->jenjang;

        $activeRegulation = $jenjang
            ? AssessmentRegulation::activeForJenjang($jenjang)
            : null;

        if ($activeRegulation) {
            $activeRegulation->loadCount('components');
            $activeRegulation->load([
                'components' => fn ($q) => $q->orderBy('sort_order'),
                'components.criteria' => fn ($q) => $q->orderBy('sort_order'),
                'components.criteria.questions',
            ]);
        }

        $foldersCount = ArchiveFolder::forSchoolUnit($unitId, $operator->id)->count();
        $filesCount = ArchiveFile::forSchoolUnit($unitId, $operator->id)->count();

        NotificationSyncService::syncForUser($operator);

        $predictions = AccreditationPrediction::forSchoolUnit($unitId, $operator->id)
            ->active()
            ->latest('updated_at')
            ->get();

        $latestCalculated = $predictions->firstWhere('status', 'calculated');
        $activeDraft = $predictions->firstWhere('status', 'draft');

        $predictionDocsQuery = AccreditationDocument::forSchoolUnit($unitId, $operator->id)
            ->forPrediction()
            ->where(function ($q): void {
                $q->whereNull('prediction_id')
                    ->orWhereHas('prediction', fn ($pq) => $pq->whereNull('archived_at'));
            });
        $docsStats = [
            'total' => (clone $predictionDocsQuery)->count(),
            'valid' => (clone $predictionDocsQuery)->where('status', DocumentStatus::Valid)->count(),
            'pending' => (clone $predictionDocsQuery)->where('status', DocumentStatus::Menunggu)->count(),
            'revisi' => (clone $predictionDocsQuery)->where('status', DocumentStatus::Revisi)->count(),
        ];

        $revisionDocs = (clone $predictionDocsQuery)
            ->where('status', DocumentStatus::Revisi)
            ->with('component')
            ->latest('reviewed_at')
            ->take(5)
            ->get();

        $recentDocs = (clone $predictionDocsQuery)
            ->with('component')
            ->latest('updated_at')
            ->take(8)
            ->get();

        $notifications = $operator->notifications()
            ->latest()
            ->take(6)
            ->get();

        $workflowSteps = $operator->operatorWorkflowSteps();

        return view($this->resolveOperatorView($operator, 'dashboard'), [
            'operator' => $operator,
            'activeRegulation' => $activeRegulation,
            'foldersCount' => $foldersCount,
            'filesCount' => $filesCount,
            'predictionsCount' => $predictions->where('status', 'calculated')->count(),
            'latestCalculated' => $latestCalculated,
            'activeDraft' => $activeDraft,
            'docsStats' => $docsStats,
            'revisionDocs' => $revisionDocs,
            'recentDocs' => $recentDocs,
            'notifications' => $notifications,
            'workflowSteps' => $workflowSteps,
        ]);
    }
}
