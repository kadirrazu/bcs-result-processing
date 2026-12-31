<?php

namespace App\Support\Reporting;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

final class CandidateReportSearch
{
    /** Keep candidate identity out of the query wherever the report hides it. */
    public static function apply(
        Builder|EloquentBuilder $query,
        array $filters,
        bool $identityVisible,
        string $registrationColumn,
        string $nameColumn,
    ): void {
        $reg = trim($filters['registration'] ?? '');
        $name = trim($filters['candidate_name'] ?? '');
        $legacy = trim($filters['candidate_search'] ?? '');
        if ($reg === '' && $name === '' && $legacy === '') {
            return;
        }
        if (! $identityVisible) {
            $query->whereRaw('1 = 0');

            return;
        }
        if ($reg !== '') {
            $query->where($registrationColumn, $reg);
        }
        if ($name !== '') {
            $query->whereRaw("UPPER({$nameColumn}) LIKE ? ESCAPE '!'", [self::pattern($name)]);
        }
        if ($legacy !== '') {
            $query->where(function ($query) use ($legacy, $registrationColumn, $nameColumn): void {
                $query->where($registrationColumn, $legacy)
                    ->orWhereRaw("UPPER({$nameColumn}) LIKE ? ESCAPE '!'", [self::pattern($legacy)]);
            });
        }
    }

    private static function pattern(string $name): string
    {
        return '%'.strtr(mb_strtoupper($name), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }
}
