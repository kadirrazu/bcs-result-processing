<?php

namespace App\Services\NonCadre\Reporting;

use Illuminate\Support\Facades\DB;

final class NonCadreStatisticsService
{
    public const DATA_HEADING = 'RECOMMENDED CANDIDATE DATA FOR NON CADRE POSTS';

    public const TITLES = [
        'gender' => 'Post-wise Recommended Candidates by Gender',
        'vacancies' => 'Post-wise Recommendations and Remaining Vacancies',
    ];

    public function __construct(private readonly NonCadreReportingService $reporting)
    {
    }

    /** The full report total keeps the column layout consistent across PDF batches. */
    public static function showsThirdGender(array $report): bool
    {
        return ($report['non_cadre_table'] ?? null) === 'gender'
            && ($report['data']['total']['third_gender'] ?? 0) > 0;
    }

    public function report(string $type): array
    {
        abort_unless(isset(self::TITLES[$type]), 404);

        $run = $this->reporting->requireReady();
        $exam = DB::connection('exam');

        // Seeded registration gender codes are 1 (male), 2 (female) and 3 (third gender).
        $counts = $exam->table('non_cadre_allocation_results as a')
            ->leftJoin('registrations as r', 'r.id', '=', 'a.registration_id')
            ->where('a.allocation_run_id', $run->id)
            ->whereNotNull('a.post_code')
            ->where('a.decision_status', 'FINAL')
            ->selectRaw('a.post_code, COUNT(*) AS recommended')
            ->selectRaw('SUM(CASE WHEN r.sex_code = 1 THEN 1 ELSE 0 END) AS male')
            ->selectRaw('SUM(CASE WHEN r.sex_code = 2 THEN 1 ELSE 0 END) AS female')
            ->selectRaw('SUM(CASE WHEN r.sex_code = 3 THEN 1 ELSE 0 END) AS third_gender')
            ->groupBy('a.post_code');

        $posts = $exam->table('non_cadre_circular_posts as p')
            ->leftJoinSub($counts, 'c', 'c.post_code', '=', 'p.post_code')
            ->where('p.circular_version_id', $run->circular_version_id)
            ->where('p.status', 'ACTIVE')
            ->orderBy('p.post_grade')->orderBy('p.post_serial')->orderBy('p.post_sub_serial')->orderBy('p.id')
            ->get(['p.ministry', 'p.entity', 'p.post_title', 'p.post_grade', 'p.post_count',
                'c.recommended', 'c.male', 'c.female', 'c.third_gender']);

        $rows = $posts->map(function (object $post): array {
            $recommended = (int) $post->recommended;
            $male = (int) $post->male;
            $female = (int) $post->female;
            $thirdGender = (int) $post->third_gender;

            return [
                'organization' => implode(' / ', array_unique(array_filter([$post->ministry, $post->entity]))),
                'post' => $post->post_title,
                'grade' => $post->post_grade,
                'posts' => (int) $post->post_count,
                'recommended' => $recommended,
                'remaining' => (int) $post->post_count - $recommended,
                'male' => $male,
                'female' => $female,
                'third_gender' => $thirdGender,
                'unmapped_gender' => $recommended - $male - $female - $thirdGender,
            ];
        });

        $totals = [];
        foreach (['posts', 'recommended', 'remaining', 'male', 'female', 'third_gender', 'unmapped_gender'] as $column) {
            $totals[$column] = $rows->sum($column);
        }

        return [
            'key' => 'non-cadre-'.$type,
            'category' => 'recommended',
            'title' => self::TITLES[$type],
            'non_cadre_table' => $type,
            'data' => ['rows' => $rows->all(), 'total' => $totals],
        ];
    }
}
