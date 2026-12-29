<?php

namespace App\Services\NonCadre\Merit;

use App\Models\MeritProcessingRun;
use App\Models\TabulationResult;
use App\Services\Merit\MeritRankingService;
use App\Services\NonCadre\NonCadreHistoricalExclusion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class NonCadreMeritService
{
    public function __construct(private readonly MeritRankingService $ranking)
    {
    }

    /**
     * Rank the full eligible population after excluding finalized A5 allocations.
     * Historical exclusions remain ranked and are enforced against NC4 allocation input.
     *
     * @return array<int, int> NC Merit positions keyed by registration ID
     */
    public function materialize(
        int $allocationRunId,
        int $meritRunId,
        array $rules,
        Collection $cadreAllocated,
        Collection $historical,
    ): array {
        $meritRun = MeritProcessingRun::query()->findOrFail($meritRunId);
        $tabulationRunId = (int) $meritRun->source_snapshot['tabulation']['processing_run_id'];
        $rows = TabulationResult::query()->where('processing_run_id', $tabulationRunId)
            ->where(function ($query): void {
                $query->where('general_merit_eligible', true)->orWhere('technical_merit_eligible', true);
            })->orderBy('id')->get()->reject(fn($row) => $cadreAllocated->has((int) $row->registration_id));
        $positions = $this->ranking->rank($rows, 'nc', $rules);
        $groups = [];
        foreach ($this->ranking->businessTieGroups($rows, 'nc', $rules) as $index => $members) {
            foreach ($members as $row) {
                $groups[$row->id] = $index + 1;
            }
        }

        $byRegistration = [];
        $records = [];
        foreach ($rows as $row) {
            $registrationId = (int) $row->registration_id;
            $position = $positions[$row->id];
            $evidence = $historical->get($registrationId, []);
            $byRegistration[$registrationId] = $position;
            $records[] = [
                'allocation_run_id' => $allocationRunId,
                'registration_id' => $registrationId,
                'position' => $position,
                'tie_group' => $groups[$row->id] ?? null,
                'historical_excluded' => $historical->has($registrationId),
                'historical_exclusion_reason' => $evidence === [] ? null : NonCadreHistoricalExclusion::remark($evidence),
            ];
        }

        $table = DB::connection('exam')->table('non_cadre_merit_ranks');
        (clone $table)->where('allocation_run_id', $allocationRunId)->delete();
        foreach (array_chunk($records, 500) as $chunk) {
            $table->insert($chunk);
        }

        return $byRegistration;
    }

    public static function allocationLabel(?object $run): string
    {
        $snapshot = json_decode((string) ($run?->merit_snapshot ?? ''), true);

        return ($snapshot['configuration']['allocation_source'] ?? 'common') === 'nc'
            ? 'NC Merit'
            : 'Common Merit';
    }
}
