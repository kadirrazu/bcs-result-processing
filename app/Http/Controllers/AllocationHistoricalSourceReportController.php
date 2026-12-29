<?php

namespace App\Http\Controllers;

use App\Enums\ResultVisibilityModule;
use App\Models\AllocationA5CandidateResult;
use App\Models\ChoiceOptimizationHistoricalSource;
use App\Models\Registration;
use App\Services\Allocation\AllocationA6ReadinessService;
use App\Services\Allocation\AllocationResultDispositionService;
use App\Services\NonCadre\Allocation\NonCadreAllocationService;
use App\Services\NonCadre\Reporting\NonCadreReportingService;
use App\Services\ResultVisibility\ResultMask;
use Illuminate\Http\Request;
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
        NonCadreAllocationService $ncAllocation,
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
        $ncSourceIds = $nonCadre ? $ncAllocation->historicalSourceIds($run) : null;
        $included = fn ($source): bool => $ncSourceIds === null
            ? $source->included_in_optimization
            : in_array((int) $source->id, $ncSourceIds, true);

        $exam = DB::connection('exam');
        $matches = $exam->table('choice_optimization_historical_matches as m')
            ->join('choice_optimization_historical_sources as s', 's.id', '=', 'm.historical_source_id')
            ->where('m.match_status', 'matched')->where('s.status', 'pulled')
            ->whereIn('m.registration_id', (clone $allocated)->select('registration_id'));
        $sourceCounts = (clone $matches)->groupBy('m.historical_source_id')
            ->selectRaw('m.historical_source_id, COUNT(DISTINCT m.registration_id) as matched_count')
            ->pluck('matched_count', 'historical_source_id');

        // Calculate one category per candidate in SQL. Fetch full evidence only for the current page.
        $matchedByCandidate = (clone $matches)->groupBy('m.registration_id')->select('m.registration_id');
        $qualifies = match (true) {
            $ncSourceIds === null => 's.included_in_optimization = 1',
            $ncSourceIds === [] => '1 = 0',
            default => 's.id IN ('.implode(', ', array_fill(0, count($ncSourceIds), '?')).')',
        };
        $bindings = $ncSourceIds ?? [];
        $matchedByCandidate
            ->selectRaw("MAX(CASE WHEN {$qualifies} THEN 1 ELSE 0 END) as max_included", $bindings)
            ->selectRaw("MIN(CASE WHEN {$qualifies} THEN 1 ELSE 0 END) as min_included", $bindings);
        $classified = $exam->query()->fromSub($matchedByCandidate, 'matched')
            ->select('registration_id')
            ->selectRaw("CASE WHEN min_included = 1 THEN 'included' WHEN max_included = 1 THEN 'both' ELSE 'not_included' END as category");

        $query = $exam->query()->fromSub($classified, 'candidates');
        $summary = array_replace(['included' => 0, 'not_included' => 0, 'both' => 0], (clone $query)->groupBy('category')
            ->selectRaw('category, COUNT(*) as candidate_count')->pluck('candidate_count', 'category')->all());
        $categoryFilter = (string) $request->query('category', '');
        $sourceFilter = $request->integer('source');

        $rows = $query->when($categoryFilter !== '', fn ($q) => $q->where('category', $categoryFilter))
            ->when($sourceFilter, fn ($q) => $q->whereIn('registration_id',
                (clone $matches)->where('m.historical_source_id', $sourceFilter)->select('m.registration_id')))
            ->orderBy('registration_id')->paginate(50)->withQueryString();
        $ids = $rows->getCollection()->pluck('registration_id')->all();
        $evidence = (clone $matches)->whereIn('m.registration_id', $ids)
            ->orderBy('s.previous_bcs_number')->get(['m.registration_id', 'm.historical_source_id'])->groupBy('registration_id');
        $registrations = Registration::query()->whereIn('id', $ids)->get(['id', 'reg', 'name'])->keyBy('id');
        $allocations = (clone $allocated)->whereIn('registration_id', $ids)->pluck('allocation', 'registration_id');
        $disposition = $nonCadre ? collect() : $dispositions->dispositionMap($run, collect($ids));
        $coded = $mask->coded(ResultVisibilityModule::CadreDisposition);
        $rows->through(function (object $candidate) use ($registrations, $allocations, $disposition, $evidence, $sources, $included, $nonCadre, $coded): array {
            $registrationId = $candidate->registration_id;
            $registration = $registrations->get($registrationId);

            return [
                'reg' => $coded ? '********' : $registration?->reg,
                'name' => $coded ? '********' : $registration?->name,
                'allocation' => $coded ? '********' : $allocations->get($registrationId),
                'status' => $nonCadre ? 'FINAL' : ($disposition->get($registrationId)?->status ?? 'ACTIVE'),
                'category' => $candidate->category,
                'evidence' => $evidence->get($registrationId, collect())->map(function ($match) use ($sources, $included): string {
                    $source = $sources->get($match->historical_source_id);
                    $status = $included($source) ? 'Included' : 'Not Included';

                    return 'BCS '.$source->previous_bcs_number.' · '.$status;
                })->unique()->values(),
            ];
        });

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
            'frozenNcSources' => $ncSourceIds !== null,
            'run' => $run,
        ]);
    }
}
