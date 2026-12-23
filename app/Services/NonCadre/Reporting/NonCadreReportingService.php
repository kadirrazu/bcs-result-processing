<?php

namespace App\Services\NonCadre\Reporting;

use App\Models\TabulationResult;
use App\Services\NonCadre\Allocation\NonCadreAllocationService;
use App\Services\NonCadre\Merit\NonCadreMeritService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class NonCadreReportingService
{
    public function __construct(private readonly NonCadreAllocationService $allocation)
    {
    }

    public function gate(): array
    {
        $run = DB::connection('exam')->table('non_cadre_allocation_runs')
            ->where('status', 'finalized')->where('phase', 'FINALIZED')->where('is_stale', false)
            ->orderByDesc('version')->first();
        if (! $run) {
            return ['ready' => false, 'reason' => 'Finalize a current NC4 — Non-Cadre Allocation run before opening NC5 Reporting.', 'run' => null];
        }
        if (! filled($run->result_hash)) {
            return ['ready' => false, 'reason' => 'The finalized NC4 run has no result integrity hash.', 'run' => $run];
        }
        $hash = $this->resultHash((int) $run->id);
        if (! hash_equals((string) $run->result_hash, $hash)) {
            return ['ready' => false, 'reason' => 'NC4 finalized result evidence changed. Reporting is blocked until Allocation is revalidated/finalized.', 'run' => $run];
        }
        if ($this->allocation->hasExcludedFinalAllocation($run)) {
            return ['ready' => false, 'reason' => 'NC4 contains an allocation for a candidate excluded by current Cadre or Previous BCS evidence. Start a new NC4 Input Freeze before reporting.', 'run' => $run];
        }

        return ['ready' => true, 'reason' => null, 'run' => $run];
    }

    public function requireReady(): object
    {
        $gate = $this->gate();
        if (! ($gate['ready'] ?? false)) {
            throw ValidationException::withMessages(['reporting' => $gate['reason']]);
        }

        return $gate['run'];
    }

    public function commonMerit(bool $identity, int $perPage = 100): LengthAwarePaginator
    {
        $run = $this->requireReady();

        return DB::connection('exam')->table('non_cadre_allocation_input_candidates as i')
            ->leftJoin('non_cadre_allocation_results as a', function ($j) use ($run) {
                $j->on('a.registration_id', '=', 'i.registration_id')->where('a.allocation_run_id', '=', $run->id);
            })
            ->leftJoin('registrations as r', 'r.id', '=', 'i.registration_id')
            ->leftJoin('non_cadre_circular_posts as p', 'p.id', '=', 'a.circular_post_id')
            ->where('i.allocation_run_id', $run->id)
            ->select(['i.registration_id', 'i.reg', 'i.common_merit_position', 'i.has_cff', 'i.has_em', 'i.has_phc', 'i.allocation_ready_choices', 'i.historical_excluded', 'i.historical_exclusion_reason', 'a.post_code', 'a.choice_position', 'a.allocation_basis', 'a.decision_status', 'a.decision_reason', 'p.post_title',
                ...($identity ? ['r.user_id', 'r.name', 'r.birth_date'] : [])])
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id')->paginate($perPage)->withQueryString();
    }

    public function posts(): Collection
    {
        $run = $this->requireReady();
        $allocated = DB::connection('exam')->table('non_cadre_allocation_results')
            ->selectRaw('post_code, COUNT(*) as allocated_post')
            ->where('allocation_run_id', $run->id)
            ->whereNotNull('post_code')
            ->groupBy('post_code');

        return DB::connection('exam')->table('non_cadre_circular_posts as p')
            ->leftJoinSub($allocated, 'a', fn($join) => $join->on('a.post_code', '=', 'p.post_code'))
            ->where('p.circular_version_id', $run->circular_version_id)
            ->where('p.status', 'ACTIVE')
            ->select('p.*')
            ->selectRaw('COALESCE(a.allocated_post, 0) as allocated_post')
            ->orderByRaw('CAST(p.post_grade AS UNSIGNED)')
            ->orderByRaw('CAST(p.post_serial AS UNSIGNED)')
            ->orderByRaw('CAST(COALESCE(p.post_sub_serial,0) AS UNSIGNED)')
            ->get();
    }

    public function postReport(string $postCode, bool $identity, int $perPage = 100): array
    {
        $run = $this->requireReady();
        $post = DB::connection('exam')->table('non_cadre_circular_posts')->where('circular_version_id', $run->circular_version_id)->where('post_code', $postCode)->where('status', 'ACTIVE')->first();
        abort_if(! $post, 404);
        $rows = DB::connection('exam')->table('non_cadre_allocation_input_candidates as i')
            ->leftJoin('non_cadre_allocation_results as a', function ($j) use ($run) {
                $j->on('a.registration_id', '=', 'i.registration_id')->where('a.allocation_run_id', '=', $run->id);
            })
            ->leftJoin('registrations as r', 'r.id', '=', 'i.registration_id')
            ->where('i.allocation_run_id', $run->id)
            ->whereJsonContains('i.allocation_ready_choices', $postCode)
            ->select(['i.registration_id', 'i.reg', 'i.common_merit_position', 'i.has_cff', 'i.has_em', 'i.has_phc', 'i.allocation_ready_choices', 'i.historical_excluded', 'i.historical_exclusion_reason', 'a.post_code as allocated_post_code', 'a.choice_position as allocated_choice_position', 'a.allocation_basis', 'a.decision_status',
                ...($identity ? ['r.user_id', 'r.name', 'r.birth_date'] : [])])
            ->orderBy('i.common_merit_position')->paginate($perPage)->withQueryString();
        $rows->getCollection()->transform(function ($row) use ($postCode) {
            $choices = json_decode((string) $row->allocation_ready_choices, true) ?: [];
            $pos = array_search($postCode, $choices, true);
            $row->report_choice_position = $pos === false ? null : $pos + 1;

            return$row;
        });
        $post->allocated_post = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)->where('post_code', $postCode)->count();

        return compact('run', 'post', 'rows');
    }

    public function postAllocatedReport(string $postCode, bool $identity, int $perPage = 100): array
    {
        $run = $this->requireReady();
        $post = DB::connection('exam')->table('non_cadre_circular_posts')->where('circular_version_id', $run->circular_version_id)->where('post_code', $postCode)->where('status', 'ACTIVE')->first();
        abort_if(! $post, 404);
        $rows = DB::connection('exam')->table('non_cadre_allocation_results as a')
            ->join('non_cadre_allocation_input_candidates as i', function ($j) {
                $j->on('i.registration_id', '=', 'a.registration_id')->on('i.allocation_run_id', '=', 'a.allocation_run_id');
            })
            ->leftJoin('registrations as r', 'r.id', '=', 'a.registration_id')
            ->where('a.allocation_run_id', $run->id)->where('a.post_code', $postCode)
            ->select(['i.registration_id', 'i.reg', 'i.common_merit_position', 'i.has_cff', 'i.has_em', 'i.has_phc', 'i.allocation_ready_choices', 'i.historical_excluded', 'i.historical_exclusion_reason', 'a.post_code as allocated_post_code', 'a.choice_position as allocated_choice_position', 'a.allocation_basis', 'a.decision_status',
                ...($identity ? ['r.user_id', 'r.name', 'r.birth_date'] : [])])
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id')->paginate($perPage)->withQueryString();
        $rows->getCollection()->transform(function ($row) use ($postCode) {
            $choices = json_decode((string) $row->allocation_ready_choices, true) ?: [];
            $pos = array_search($postCode, $choices, true);
            $row->report_choice_position = $pos === false ? null : $pos + 1;

            return$row;
        });
        $post->allocated_post = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)->where('post_code', $postCode)->count();

        return compact('run', 'post', 'rows');
    }

    public function commonMeritAll(bool $identity): Collection
    {
        $run = $this->requireReady();

        return DB::connection('exam')->table('non_cadre_allocation_input_candidates as i')
            ->leftJoin('non_cadre_allocation_results as a', function ($j) use ($run) {
                $j->on('a.registration_id', '=', 'i.registration_id')->where('a.allocation_run_id', '=', $run->id);
            })
            ->leftJoin('registrations as r', 'r.id', '=', 'i.registration_id')
            ->leftJoin('non_cadre_circular_posts as p', 'p.id', '=', 'a.circular_post_id')
            ->where('i.allocation_run_id', $run->id)
            ->select(['i.registration_id', 'i.reg', 'i.common_merit_position', 'i.has_cff', 'i.has_em', 'i.has_phc', 'i.allocation_ready_choices', 'i.historical_excluded', 'i.historical_exclusion_reason', 'a.post_code', 'a.choice_position', 'a.allocation_basis', 'a.decision_status', 'a.decision_reason', 'p.post_title', ...($identity ? ['r.name', 'r.birth_date'] : [])])
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id')->get();
    }

    public function postReportAll(string $postCode, bool $identity, bool $allocatedOnly = false): array
    {
        $run = $this->requireReady();
        $post = DB::connection('exam')->table('non_cadre_circular_posts')->where('circular_version_id', $run->circular_version_id)->where('post_code', $postCode)->where('status', 'ACTIVE')->first();
        abort_if(! $post, 404);
        $q = DB::connection('exam')->table('non_cadre_allocation_input_candidates as i')
            ->leftJoin('non_cadre_allocation_results as a', function ($j) use ($run) {
                $j->on('a.registration_id', '=', 'i.registration_id')->where('a.allocation_run_id', '=', $run->id);
            })
            ->leftJoin('registrations as r', 'r.id', '=', 'i.registration_id')
            ->where('i.allocation_run_id', $run->id);
        if ($allocatedOnly) {
            $q->where('a.post_code', $postCode);
        } else {
            $q->whereJsonContains('i.allocation_ready_choices', $postCode);
        }
        $rows = $q->select(['i.registration_id', 'i.reg', 'i.common_merit_position', 'i.has_cff', 'i.has_em', 'i.has_phc', 'i.allocation_ready_choices', 'i.historical_excluded', 'i.historical_exclusion_reason', 'a.post_code as allocated_post_code', 'a.choice_position as allocated_choice_position', 'a.allocation_basis', 'a.decision_status', ...($identity ? ['r.name', 'r.birth_date'] : [])])
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id')->get();
        $rows->transform(function ($row) use ($postCode) {
            $choices = json_decode((string) $row->allocation_ready_choices, true) ?: [];
            $pos = array_search($postCode, $choices, true);
            $row->report_choice_position = $pos === false ? null : $pos + 1;

            return$row;
        });
        $post->allocated_post = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)->where('post_code', $postCode)->count();

        return compact('run', 'post', 'rows');
    }

    /** @return array{run:object,results:\Illuminate\Contracts\Pagination\LengthAwarePaginator,totalCandidates:int} */
    public function candidateSearch(string $search = '', int $perPage = 100): array
    {
        $run = $this->requireReady();
        $base = DB::connection('exam')->table('non_cadre_allocation_input_candidates as i')
            ->where('i.allocation_run_id', $run->id);
        $totalCandidates = (clone $base)->count();

        $query = $base
            ->join('registrations as r', 'r.id', '=', 'i.registration_id')
            ->leftJoin('non_cadre_allocation_results as a', function ($join) use ($run): void {
                $join->on('a.registration_id', '=', 'i.registration_id')
                    ->where('a.allocation_run_id', '=', $run->id);
            })
            ->leftJoin('non_cadre_circular_posts as p', 'p.id', '=', 'a.circular_post_id')
            ->select([
                'i.registration_id', 'i.reg', 'i.common_merit_position', 'i.historical_excluded', 'i.historical_exclusion_reason',
                'r.user_id', 'r.name', 'a.post_code', 'a.allocation_basis', 'a.decision_status', 'p.post_title',
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('r.reg', 'like', '%'.$search.'%')
                    ->orWhere('r.user_id', 'like', '%'.$search.'%')
                    ->orWhere('r.name', 'like', '%'.$search.'%');
            });
        }

        $results = $query->orderBy('i.common_merit_position')->orderBy('i.registration_id')
            ->paginate($perPage)->withQueryString();

        return compact('run', 'results', 'totalCandidates');
    }

    /** @return array<string,mixed> */
    public function candidateDetail(string $reg): array
    {
        $run = $this->requireReady();
        $input = DB::connection('exam')->table('non_cadre_allocation_input_candidates as i')
            ->join('registrations as r', 'r.id', '=', 'i.registration_id')
            ->where('i.allocation_run_id', $run->id)->where('i.reg', $reg)
            ->select(
                'i.*',
                'r.user_id',
                'r.name',
                'r.birth_date',
                'r.sex_code',
                'r.district_code',
                'r.bachelor_subject_code',
                'r.post_related_subject_code'
            )
            ->first();
        abort_if(! $input, 404);

        $choice = DB::connection('exam')->table('non_cadre_choice_items')
            ->where('choice_import_id', $run->choice_import_id)
            ->where('validation_status', 'valid')
            ->where('registration_id', $input->registration_id)->first();
        $allocation = DB::connection('exam')->table('non_cadre_allocation_results as a')
            ->leftJoin('non_cadre_circular_posts as p', 'p.id', '=', 'a.circular_post_id')
            ->where('a.allocation_run_id', $run->id)->where('a.registration_id', $input->registration_id)
            ->select('a.*', 'p.post_title', 'p.entity', 'p.ministry', 'p.entity_bn', 'p.ministry_bn')->first();
        $meritState = DB::connection('exam')->table('merit_processing_states')->where('id', 1)->first();
        $meritSnapshot = json_decode((string) $run->merit_snapshot, true);
        $meritRunId = (int) ($meritSnapshot['authority']['processing_run_id'] ?? (
            $meritState && $meritState->status === 'finalized' && ! (bool) $meritState->is_stale
                ? $meritState->latest_run_id : 0
        ));
        $ncMerit = DB::connection('exam')->table('non_cadre_merit_ranks')->where('allocation_run_id', $run->id)
            ->where('registration_id', $input->registration_id)->first();
        $merit = $meritRunId > 0 ? DB::connection('exam')->table('merit_results')
            ->where('processing_run_id', $meritRunId)->where('registration_id', $input->registration_id)->first() : null;

        // Keep the NC5 candidate review bound to the exact finalized Tabulation source that
        // produced the finalized Merit run; never infer ranking inputs from live upstream rows.
        $tabulation = null;
        if ($meritRunId > 0) {
            $meritRun = DB::connection('exam')->table('merit_processing_runs')->where('id', $meritRunId)->first();
            $sourceSnapshot = json_decode((string) ($meritRun->source_snapshot ?? ''), true) ?: [];
            $tabulationRunId = (int) data_get($sourceSnapshot, 'tabulation.processing_run_id', 0);
            if ($tabulationRunId > 0) {
                $tabulation = TabulationResult::query()
                    ->where('processing_run_id', $tabulationRunId)
                    ->where('registration_id', $input->registration_id)
                    ->first();
            }
        }

        $adjustments = $choice ? DB::connection('exam')->table('non_cadre_choice_adjustments')
            ->where('choice_item_id', $choice->id)->orderByDesc('id')->get() : collect();

        $decode = static fn($value): array => array_values(array_filter(
            json_decode((string) $value, true) ?: [],
            static fn($v): bool => filled($v)
        ));
        $postCodes = collect($decode($choice?->original_choices))
            ->merge($decode($choice?->validated_choices))->merge($decode($choice?->effective_choices))
            ->merge($decode($input->allocation_ready_choices))->filter()->unique()->values();
        $posts = $postCodes->isEmpty() ? collect() : DB::connection('exam')->table('non_cadre_circular_posts')
            ->where('circular_version_id', $run->circular_version_id)->whereIn('post_code', $postCodes)
            ->get()->keyBy(fn($p) => (string) $p->post_code);

        return compact('run', 'input', 'choice', 'allocation', 'merit', 'ncMerit', 'tabulation', 'adjustments', 'posts');
    }

    public function serialMeritReport(): array
    {
        $run = $this->requireReady();
        $posts = $this->posts()->keyBy(fn($p) => (string) $p->post_code);
        $alloc = DB::connection('exam')->table('non_cadre_allocation_results as a')
            ->join('non_cadre_allocation_input_candidates as i', function ($j) {
                $j->on('i.registration_id', '=', 'a.registration_id')->on('i.allocation_run_id', '=', 'a.allocation_run_id');
            })
            ->where('a.allocation_run_id', $run->id)->whereNotNull('a.post_code')
            ->select('a.post_code', 'a.allocation_basis', 'i.common_merit_position', 'i.registration_id')
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id')->get()->groupBy('post_code');
        $rowsPerGroup = 25;
        $sections = $posts->map(function ($post) use ($alloc, $rowsPerGroup) {
            $candidateRows = collect($alloc->get((string) $post->post_code, collect()))->values()->map(fn($r, $i) => ['serial' => $i + 1, 'merit_position' => (int) $r->common_merit_position, 'allocation_basis' => strtoupper((string) ($r->allocation_basis ?: '—'))]);
            $pages = $candidateRows->chunk($rowsPerGroup * 3)->map(fn($pageRows) => ['groups' => collect([0, 1, 2])->map(fn($i) => collect($pageRows->chunk($rowsPerGroup)->values()->get($i, collect()))->values())->values()])->values();
            if ($pages->isEmpty()) {
                $pages = collect([['groups' => collect([collect(), collect(), collect()])]]);
            }

            return ['post_code' => (string) $post->post_code, 'heading' => (string) $post->post_code.' - '.(string) $post->post_title.' - '.(string) ($post->entity ?: '—').' - '.(string) ($post->ministry ?: '—'), 'total_post' => (int) $post->post_count, 'total_allocated' => $candidateRows->count(), 'pages' => $pages];
        })->filter(fn($section) => $section['total_allocated'] > 0)->values();
        $meritLabel = NonCadreMeritService::allocationLabel($run);

        return ['meritLabel' => $meritLabel, 'title' => 'Post-wise Serial, '.$meritLabel.' & Allocation Basis Verification Report', 'rows_per_group' => $rowsPerGroup, 'sections' => $sections, 'run' => $run];
    }

    public function txtContent(object $run, int $perLine, string $title, string $examName): string
    {
        $perLine = max(1, min(20, $perLine));
        $posts = DB::connection('exam')->table('non_cadre_circular_posts')->where('circular_version_id', $run->circular_version_id)->where('status', 'ACTIVE')->orderByRaw('CAST(post_grade AS UNSIGNED)')->orderByRaw('CAST(post_serial AS UNSIGNED)')->orderByRaw('CAST(COALESCE(post_sub_serial,0) AS UNSIGNED)')->get();
        $allocated = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)->whereNotNull('post_code')->orderBy('common_merit_position')->get()->groupBy('post_code');
        $lines = [$examName, $title, 'Generation Time: '.now()->format('d-m-Y h:i A'), 'TOTAL ALLOCATED = '.str_pad((string) $allocated->flatten(1)->count(), 4, '0', STR_PAD_LEFT), ''];
        foreach ($posts as $post) {
            $lines[] = '#'.$post->post_code.' - '.$post->post_title;
            $lines[] = 'Organization: '.(trim((string) ($post->entity ?? '')) !== '' ? trim((string) $post->entity) : '—');
            $lines[] = 'Ministry: '.(trim((string) ($post->ministry ?? '')) !== '' ? trim((string) $post->ministry) : '—');
            $lines[] = str_repeat('-', 60);
            $regs = $allocated->get($post->post_code, collect())->pluck('reg')->values();
            foreach ($regs->chunk($perLine) as $chunk) {
                $lines[] = $chunk->implode('   ');
            }
            $lines[] = 'TOTAL = '.$regs->count();
            $lines[] = '';
            $lines[] = '';
        }

        return implode("\r\n", $lines);
    }

    public function docxReplacements(object $run, string $examName, string $resultDate, int $perLine): array
    {
        $perLine = max(1, min(20, $perLine));
        $repl = ['EXAM_NAME' => $examName, 'RESULT_DATE' => $resultDate, 'TOTAL_ALLOCATED' => (string) $run->total_allocated];
        foreach ($this->posts() as $post) {
            $key = preg_replace('/[^A-Z0-9]+/', '_', strtoupper((string) $post->post_code));
            $regs = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)->where('post_code', $post->post_code)->orderBy('common_merit_position')->pluck('reg');
            $repl['POST_'.$key] = $regs->chunk($perLine)->map(fn($c) => $c->implode('   '))->implode("\n") ?: 'NO ALLOCATABLE CANDIDATE WAS LEFT FOR THIS POST';
            $repl['TOTAL_'.$key] = 'TOTAL = '.$regs->count();
        }

        return $repl;
    }

    private function resultHash(int $runId): string
    {
        $rows = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $runId)->orderBy('common_merit_position')->get()->map(fn($r) => [$r->registration_id, $r->post_code, $r->choice_position, $r->allocation_basis])->all();

        return hash('sha256', json_encode($rows));
    }
}
