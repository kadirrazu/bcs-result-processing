<?php

namespace App\Support\Reporting;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class ReportPage
{
    public const SIZE = 50;

    /** Paginate small report indexes or summaries whose totals are needed across the full collection. */
    public static function of(Collection $rows): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator(
            $rows->forPage($page, self::SIZE)->values(), $rows->count(), self::SIZE, $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        ))->withQueryString();
    }
}
