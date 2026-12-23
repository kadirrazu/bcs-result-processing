<?php

namespace App\Services\Merit;

use Illuminate\Support\Collection;

final class MeritRankingService
{
    public const LEGACY = [
        'criteria' => ['grand', 'written', 'preliminary', 'age'],
        'fallback' => ['graduation', 'reg'],
    ];

    public const PARAMETERS = [
        'grand' => 'Higher Grand Total',
        'written' => 'Higher Written Total',
        'preliminary' => 'Higher Preliminary Mark',
        'age' => 'Higher Age',
        'graduation' => 'Earlier Graduation Year',
        'reg' => 'Lower Registration/Roll',
    ];

    /** @return array<int, int> Position keyed by Tabulation result ID */
    public function rank(Collection $rows, string $scope, array $rules = self::LEGACY): array
    {
        $eligible = $rows->filter(fn($row) => $this->eligible($row, $scope))->values()->all();
        $keys = [];
        foreach ($eligible as $row) {
            $keys[$row->id] = $this->values($row, $scope, [...$rules['criteria'], ...$rules['fallback']]);
        }

        // Internal registration ID is the final deterministic fallback. It is outside Commission tie review.
        $parameters = [...$rules['criteria'], ...$rules['fallback']];
        usort($eligible, function ($a, $b) use ($keys, $parameters): int {
            foreach ($parameters as $index => $parameter) {
                $left = $keys[$a->id][$index];
                $right = $keys[$b->id][$index];
                if ($parameter === 'reg' && $left !== $right) {
                    return $left <=> $right;
                }
                if ($left != $right) {
                    return $left <=> $right;
                }
            }

            return (int) $a->registration_id <=> (int) $b->registration_id;
        });

        $positions = [];
        foreach ($eligible as $offset => $row) {
            $positions[(int) $row->id] = $offset + 1;
        }

        return $positions;
    }

    /** @return array<int, array<int, object>> Candidates tied on all selected business criteria */
    public function businessTieGroups(Collection $rows, string $scope, array $rules = self::LEGACY): array
    {
        $groups = [];
        foreach ($rows as $row) {
            if ($this->eligible($row, $scope)) {
                $key = serialize($this->values($row, $scope, $rules['criteria']));
                $groups[$key][] = $row;
            }
        }

        return array_values(array_filter($groups, fn(array $members): bool => count($members) > 1));
    }

    public function eligible(object $row, string $scope): bool
    {
        return match ($scope) {
            'general' => (bool) $row->general_merit_eligible,
            'technical' => (bool) $row->technical_merit_eligible,
            'common', 'nc' => (bool) $row->general_merit_eligible || (bool) $row->technical_merit_eligible,
            default => false,
        };
    }

    private function values(object $row, string $scope, array $parameters): array
    {
        [$grand, $written] = $this->applicableScores($row, $scope);
        $values = [
            'grand' => -$grand,
            'written' => -$written,
            'preliminary' => -(float) ($row->preliminary_mark ?? -INF),
            'age' => (string) ($row->birth_date ?? '9999-12-31'),
            'graduation' => $row->graduation_year === null ? PHP_INT_MAX : (int) $row->graduation_year,
            'reg' => (string) $row->reg,
        ];

        return array_map(fn(string $parameter) => $values[$parameter], $parameters);
    }

    /** @return array{float, float} Grand and counted Written totals from the same track */
    public function applicableScores(object $row, string $scope): array
    {
        $track = strtoupper((string) $row->written_qualified_track);
        if ($scope === 'general' || ($scope !== 'technical' && in_array($track, ['GG', 'GN'], true))) {
            return [(float) $row->general_grand_total, (float) $row->general_written_total];
        }
        if ($scope === 'technical' || in_array($track, ['TT', 'T'], true)) {
            return [(float) $row->technical_grand_total, (float) $row->technical_written_total];
        }

        // GT uses the higher eligible Grand Total. An equal total selects General and its Written score.
        $general = $row->general_merit_eligible ? (float) $row->general_grand_total : -INF;
        $technical = $row->technical_merit_eligible ? (float) $row->technical_grand_total : -INF;

        return $general >= $technical
            ? [$general, (float) $row->general_written_total]
            : [$technical, (float) $row->technical_written_total];
    }
}
