<?php

namespace App\Http\Controllers;

use App\Enums\ResultVisibilityModule;
use App\Models\AllocationA5CandidateResult;
use App\Models\ChoiceOptimizationHistoricalMatch;
use App\Models\ChoiceOptimizationHistoricalSource;
use App\Models\Registration;
use App\Services\Allocation\AllocationA6ReadinessService;
use App\Services\Allocation\AllocationResultDispositionService;
use App\Services\NonCadre\Reporting\NonCadreReportingService;
use App\Services\ResultVisibility\ResultMask;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class AllocationHistoricalSourceReportController extends Controller
{
    public function __invoke(
        Request $request,
        AllocationA6ReadinessService $cadreReadiness,
        NonCadreReportingService $ncReporting,
        AllocationResultDispositionService $dispositions,
        ResultMask $mask,
    ): View {
        abort_unless($request->user()->is_active, 403);
        $nonCadre = $request->routeIs('non-cadre.*');
        $run = $nonCadre ? $ncReporting->requireReady() : $cadreReadiness->requireReady();
        $allocated = $nonCadre
            ? DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)
                ->whereNotNull('post_code')->selectRaw('registration_id, post_code as allocation')
            : AllocationA5CandidateResult::query()->where('allocation_a5_run_id', $run->id)
                ->where('overall_status', 'PASS')->selectRaw('registration_id, cadre_code as allocation')->toBase();
        $sources = ChoiceOptimizationHistoricalSource::query()->orderBy('previous_bcs_number')->get()->keyBy('id');

        // Group first so a candidate matched in multiple BCS sources contributes once to the summary.
        $matches = ChoiceOptimizationHistoricalMatch::query()
            ->where('match_status', 'matched')
            ->whereIn('historical_source_id', $sources->where('status', 'pulled')->keys())
            ->whereIn('registration_id', (clone $allocated)->select('registration_id'))
            ->orderBy('registration_id')->get([
                'registration_id', 'historical_source_id', 'previous_cadre',
            ])->groupBy('registration_id');
        $summary = ['included' => 0, 'not_included' => 0, 'both' => 0];
        $sourceCounts = [];
        $categoryFilter = (string) $request->query('category', '');
        $sourceFilter = (int) $request->query('source', 0);
        $filtered = [];
        foreach ($matches as $registrationId => $evidence) {
            foreach ($evidence->pluck('historical_source_id')->unique() as $sourceId) {
                $sourceCounts[$sourceId] = ($sourceCounts[$sourceId] ?? 0) + 1;
            }
            $status = $evidence->map(fn($row) => (bool) $sources->get($row->historical_source_id)->included_in_optimization)->unique();
            $category = $status->count() > 1 ? 'both' : ($status->first() ? 'included' : 'not_included');
            $summary[$category]++;
            if (($categoryFilter === '' || $categoryFilter === $category)
                && (! $sourceFilter || $evidence->contains('historical_source_id', $sourceFilter))) {
                $filtered[$registrationId] = $category;
            }
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $pageRows = array_slice($filtered, ($page - 1) * 50, 50, true);
        $ids = array_keys($pageRows);
        $registrations = Registration::query()->whereIn('id', $ids)->get(['id', 'reg', 'name'])->keyBy('id');
        $allocations = (clone $allocated)->whereIn('registration_id', $ids)->pluck('allocation', 'registration_id');
        $disposition = $nonCadre ? collect() : $dispositions->dispositionMap($run, collect($ids));
        $coded = $mask->coded(ResultVisibilityModule::CadreDisposition);
        $candidateRows = [];
        foreach ($pageRows as $registrationId => $category) {
            $registration = $registrations->get($registrationId);
            $candidateRows[] = [
                'reg' => $coded ? '********' : $registration?->reg,
                'name' => $coded ? '********' : $registration?->name,
                'allocation' => $coded ? '********' : $allocations->get($registrationId),
                'status' => $nonCadre ? 'FINAL' : ($disposition->get($registrationId)?->status ?? 'ACTIVE'),
                'category' => $category,
                'evidence' => $matches->get($registrationId)->map(function ($match) use ($sources): string {
                    $source = $sources->get($match->historical_source_id);
                    $status = $source->included_in_optimization ? 'Included' : 'Not Included';

                    return 'BCS '.$source->previous_bcs_number.' · '.$status;
                })->unique()->values(),
            ];
        }

        $rows = new LengthAwarePaginator($candidateRows, count($filtered), 50, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('reports.allocation-historical-sources', [
            'rows' => $rows,
            'sourceFilter' => $sourceFilter,
            'categoryFilter' => $categoryFilter,
            'allocatedCount' => (clone $allocated)->count(),
            'unpulledCount' => $sources->where('status', '!=', 'pulled')->count(),
            'sources' => $sources,
            'sourceCounts' => $sourceCounts,
            'summary' => $summary,
            'nonCadre' => $nonCadre,
            'run' => $run,
        ]);
    }
}
