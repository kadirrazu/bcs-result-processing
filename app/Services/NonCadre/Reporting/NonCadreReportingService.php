<?php

namespace App\Services\NonCadre\Reporting;

use App\Models\TabulationResult;
use App\Services\NonCadre\Allocation\NonCadreAllocationService;
use App\Services\NonCadre\Merit\NonCadreMeritService;
use App\Support\Reporting\CandidateReportSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Page;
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
        $hash = $this->allocation->resultHash((int) $run->id);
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

    public function commonMerit(bool $identity, int $perPage = 50, ?object $run = null, array $filters = []): LengthAwarePaginator
    {
        $query = $this->commonMeritQuery($run ?? $this->requireReady(), $identity);
        $this->applyCandidateFilters($query, $identity, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    public function commonMeritRows(object $run, bool $identity): LazyCollection
    {
        return $this->commonMeritQuery($run, $identity)->lazy(100);
    }

    private function commonMeritQuery(object $run, bool $identity): Builder
    {
        return DB::connection('exam')->table('non_cadre_allocation_input_candidates as i')
            ->leftJoin('non_cadre_allocation_results as a', function ($j) use ($run) {
                $j->on('a.registration_id', '=', 'i.registration_id')->where('a.allocation_run_id', '=', $run->id);
            })
            ->leftJoin('registrations as r', 'r.id', '=', 'i.registration_id')
            ->leftJoin('non_cadre_circular_posts as p', 'p.id', '=', 'a.circular_post_id')
            ->where('i.allocation_run_id', $run->id)
            ->select(['i.registration_id', 'i.reg', 'i.common_merit_position', 'i.has_cff', 'i.has_em', 'i.has_phc', 'i.allocation_ready_choices', 'i.historical_excluded', 'i.historical_exclusion_reason', 'a.post_code', 'a.choice_position', 'a.allocation_basis', 'a.decision_status', 'a.decision_reason', 'p.post_title',
                ...($identity ? ['r.user_id', 'r.name', 'r.birth_date'] : [])])
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id');
    }

    public function posts(?object $run = null): Collection
    {
        $run ??= $this->requireReady();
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

    public function postReport(string $postCode, bool $identity, int $perPage = 50, array $filters = []): array
    {
        $run = $this->requireReady();
        $post = DB::connection('exam')->table('non_cadre_circular_posts')->where('circular_version_id', $run->circular_version_id)->where('post_code', $postCode)->where('status', 'ACTIVE')->first();
        abort_if(! $post, 404);
        $query = DB::connection('exam')->table('non_cadre_allocation_input_candidates as i')
            ->leftJoin('non_cadre_allocation_results as a', function ($j) use ($run) {
                $j->on('a.registration_id', '=', 'i.registration_id')->where('a.allocation_run_id', '=', $run->id);
            })
            ->leftJoin('registrations as r', 'r.id', '=', 'i.registration_id')
            ->where('i.allocation_run_id', $run->id)
            ->whereJsonContains('i.allocation_ready_choices', $postCode)
            ->select(['i.registration_id', 'i.reg', 'i.common_merit_position', 'i.has_cff', 'i.has_em', 'i.has_phc', 'i.allocation_ready_choices', 'i.historical_excluded', 'i.historical_exclusion_reason', 'a.post_code as allocated_post_code', 'a.choice_position as allocated_choice_position', 'a.allocation_basis', 'a.decision_status',
                ...($identity ? ['r.user_id', 'r.name', 'r.birth_date'] : [])])
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id');
        $this->applyCandidateFilters($query, $identity, $filters);
        $rows = $query->paginate($perPage)->withQueryString();
        $rows->getCollection()->transform(function ($row) use ($postCode) {
            $choices = json_decode((string) $row->allocation_ready_choices, true) ?: [];
            $pos = array_search($postCode, $choices, true);
            $row->report_choice_position = $pos === false ? null : $pos + 1;

            return$row;
        });
        $post->allocated_post = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)->where('post_code', $postCode)->count();

        return compact('run', 'post', 'rows');
    }

    public function postAllocatedReport(string $postCode, bool $identity, int $perPage = 50, array $filters = []): array
    {
        $run = $this->requireReady();
        $post = DB::connection('exam')->table('non_cadre_circular_posts')->where('circular_version_id', $run->circular_version_id)->where('post_code', $postCode)->where('status', 'ACTIVE')->first();
        abort_if(! $post, 404);
        $query = DB::connection('exam')->table('non_cadre_allocation_results as a')
            ->join('non_cadre_allocation_input_candidates as i', function ($j) {
                $j->on('i.registration_id', '=', 'a.registration_id')->on('i.allocation_run_id', '=', 'a.allocation_run_id');
            })
            ->leftJoin('registrations as r', 'r.id', '=', 'a.registration_id')
            ->where('a.allocation_run_id', $run->id)->where('a.post_code', $postCode)
            ->select(['i.registration_id', 'i.reg', 'i.common_merit_position', 'i.has_cff', 'i.has_em', 'i.has_phc', 'i.allocation_ready_choices', 'i.historical_excluded', 'i.historical_exclusion_reason', 'a.post_code as allocated_post_code', 'a.choice_position as allocated_choice_position', 'a.allocation_basis', 'a.decision_status',
                ...($identity ? ['r.user_id', 'r.name', 'r.birth_date'] : [])])
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id');
        $this->applyCandidateFilters($query, $identity, $filters);
        $rows = $query->paginate($perPage)->withQueryString();
        $rows->getCollection()->transform(function ($row) use ($postCode) {
            $choices = json_decode((string) $row->allocation_ready_choices, true) ?: [];
            $pos = array_search($postCode, $choices, true);
            $row->report_choice_position = $pos === false ? null : $pos + 1;

            return$row;
        });
        $post->allocated_post = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)->where('post_code', $postCode)->count();

        return compact('run', 'post', 'rows');
    }

    private function applyCandidateFilters(Builder $query, bool $identity, array $filters): void
    {
        CandidateReportSearch::apply($query, $filters, $identity, 'i.reg', 'r.name');

        if (filled($filters['merit_position'] ?? null)) {
            $query->where('i.common_merit_position', (int) $filters['merit_position']);
        }
        if (filled($filters['allocated_post'] ?? null)) {
            $query->where('a.post_code', trim($filters['allocated_post']));
        }
        match ($filters['allocation_status'] ?? null) {
            'ALLOCATED' => $query->whereNotNull('a.post_code'),
            'NOT_ALLOCATED' => $query->whereNull('a.post_code'),
            default => null,
        };
    }

    public function postReportRows(object $run, string $postCode, bool $identity, bool $allocatedOnly): array
    {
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
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id')->lazy(100);
        $rows = $rows->map(function ($row) use ($postCode) {
            $choices = json_decode((string) $row->allocation_ready_choices, true) ?: [];
            $pos = array_search($postCode, $choices, true);
            $row->report_choice_position = $pos === false ? null : $pos + 1;

            return$row;
        });
        $post->allocated_post = DB::connection('exam')->table('non_cadre_allocation_results')->where('allocation_run_id', $run->id)->where('post_code', $postCode)->count();

        return compact('run', 'post', 'rows');
    }

    /** @return array{run:object,results:\Illuminate\Contracts\Pagination\LengthAwarePaginator,totalCandidates:int} */
    public function candidateSearch(string $search = '', int $perPage = 50): array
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

        $validationRejections = $choice ? DB::connection('exam')->table('non_cadre_choice_rejections')
            ->where('choice_item_id', $choice->id)->orderBy('choice_position')
            ->get(['choice_position', 'post_code', 'reason']) : collect();
        $specialRejections = DB::connection('exam')->table('non_cadre_special_requirement_reviews')
            ->where('allocation_run_id', $run->id)
            ->where('registration_id', $input->registration_id)
            ->where('decision', 'REJECTED')->orderBy('post_code')
            ->get(['post_code', 'reason']);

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

        return compact(
            'run', 'input', 'choice', 'allocation', 'merit', 'ncMerit', 'tabulation', 'posts',
            'adjustments', 'validationRejections', 'specialRejections',
        );
    }

    public function serialMeritReport(bool $interactive = false, ?object $run = null, array $filters = []): array
    {
        $run ??= $this->requireReady();
        $posts = $this->posts($run)->filter(fn ($post) => (int) $post->allocated_post > 0);
        $rowsPerGroup = $interactive ? 17 : 25;
        $pageSize = $interactive ? 50 : 75;
        $sections = $this->serialMeritSections($run, $posts, $rowsPerGroup);
        $data = [];
        if ($interactive) {
            $postCode = trim($filters['allocated_post'] ?? '');
            $meritPosition = (int) ($filters['merit_position'] ?? 0);
            if ($postCode !== '') {
                $posts = $posts->filter(fn ($post) => (string) $post->post_code === $postCode);
            }
            $page = Page::resolveCurrentPage();
            $remaining = $page - 1;
            $totalPages = 0;
            $sections = [];
            foreach ($posts as $post) {
                $query = $this->serialMeritRows($run, $post);
                $matches = (int) $post->allocated_post;
                if ($meritPosition > 0) {
                    // Rank the full post list so filtering preserves the printed serial.
                    $ranked = $query->reorder()->selectRaw(
                        'ROW_NUMBER() OVER (ORDER BY i.common_merit_position, i.registration_id) AS report_serial'
                    );
                    $query = DB::connection('exam')->query()->fromSub($ranked, 'ranked')
                        ->where('common_merit_position', $meritPosition)->orderBy('report_serial');
                    $matches = (clone $query)->count();
                }
                $pages = (int) ceil($matches / $pageSize);
                $totalPages += $pages;
                if ($remaining >= 0 && $remaining < $pages) {
                    $rows = $query->forPage($remaining + 1, $pageSize)->get();
                    $sections[] = $this->serialMeritSection($post, $rows, $rowsPerGroup, $remaining * $pageSize);
                    $remaining = -1;
                } elseif ($remaining >= 0) {
                    $remaining -= $pages;
                }
            }
            $data['pagination'] = (new Page($sections, $totalPages, 1, $page, [
                'path' => Page::resolveCurrentPath(),
            ]))->withQueryString();
        }
        $meritLabel = NonCadreMeritService::allocationLabel($run);

        return [...$data, 'meritLabel' => $meritLabel, 'title' => 'Post-wise Serial, '.$meritLabel.' & Allocation Basis Verification Report',
            'rows_per_group' => $rowsPerGroup, 'sections' => $interactive ? collect($sections) : $sections, 'run' => $run];
    }

    private function serialMeritSections(object $run, Collection $posts, int $rowsPerGroup): LazyCollection
    {
        return LazyCollection::make(function () use ($run, $posts, $rowsPerGroup) {
            foreach ($posts as $post) {
                $offset = 0;
                foreach ($this->serialMeritRows($run, $post)->lazy($rowsPerGroup * 3)->chunk($rowsPerGroup * 3) as $rows) {
                    yield $this->serialMeritSection($post, $rows->collect(), $rowsPerGroup, $offset);
                    $offset += $rows->count();
                }
            }
        });
    }

    private function serialMeritRows(object $run, object $post): Builder
    {
        return DB::connection('exam')->table('non_cadre_allocation_results as a')
            ->join('non_cadre_allocation_input_candidates as i', function ($join): void {
                $join->on('i.registration_id', '=', 'a.registration_id')->on('i.allocation_run_id', '=', 'a.allocation_run_id');
            })
            ->where('a.allocation_run_id', $run->id)->where('a.post_code', $post->post_code)
            ->select('a.allocation_basis', 'i.common_merit_position')
            ->orderBy('i.common_merit_position')->orderBy('i.registration_id');
    }

    private function serialMeritSection(object $post, Collection $rows, int $rowsPerGroup, int $offset): array
    {
        $groups = $rows->values()->map(fn ($row, $index) => [
            'serial' => isset($row->report_serial) ? (int) $row->report_serial : $offset + $index + 1,
            'merit_position' => (int) $row->common_merit_position,
            'allocation_basis' => strtoupper((string) ($row->allocation_basis ?: '—')),
        ])->chunk($rowsPerGroup)->values()->map(fn ($group) => $group->values());

        return [
            'post_code' => (string) $post->post_code,
            'heading' => $post->post_code.' - '.$post->post_title.' - '.($post->entity ?: '—').' - '.($post->ministry ?: '—'),
            'total_post' => (int) $post->post_count,
            'total_allocated' => (int) $post->allocated_post,
            'pages' => collect([['groups' => $groups]]),
        ];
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

}
