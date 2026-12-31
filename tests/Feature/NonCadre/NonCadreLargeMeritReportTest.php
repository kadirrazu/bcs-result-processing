<?php

namespace Tests\Feature\NonCadre;

use App\Reports\Pdf\NonCadreInteractivePdfReport;
use App\Services\NonCadre\Allocation\NonCadreAllocationService;
use App\Services\NonCadre\Reporting\NonCadreReportingService;
use App\Services\NonCadre\Reporting\NonCadreStatisticsService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class NonCadreLargeMeritReportTest extends TestCase
{
    public function test_large_merit_html_is_paginated_and_pdf_can_be_written_in_batches(): void
    {
        if (! extension_loaded('pdo_sqlite') || ! extension_loaded('gd')) {
            self::markTestSkipped('This report test requires SQLite and GD.');
        }
        config(['database.connections.exam' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::purge('exam');
        $exam = DB::connection('exam');
        $exam->statement('CREATE TABLE non_cadre_allocation_input_candidates (
            registration_id INTEGER, reg TEXT, allocation_run_id INTEGER, common_merit_position INTEGER,
            has_cff INTEGER, has_em INTEGER, has_phc INTEGER, allocation_ready_choices TEXT,
            historical_excluded INTEGER, historical_exclusion_reason TEXT
        )');
        $exam->statement('CREATE TABLE non_cadre_allocation_results (
            registration_id INTEGER, allocation_run_id INTEGER, circular_post_id INTEGER,
            post_code TEXT, choice_position INTEGER, allocation_basis TEXT, decision_status TEXT, decision_reason TEXT, common_merit_position INTEGER
        )');
        $exam->statement('CREATE TABLE registrations (id INTEGER, reg TEXT, user_id TEXT, name TEXT, birth_date TEXT, sex_code INTEGER)');
        $exam->statement('CREATE TABLE non_cadre_circular_posts (
            id INTEGER, post_code TEXT, post_title TEXT, circular_version_id INTEGER, status TEXT,
            post_grade INTEGER, post_serial INTEGER, post_sub_serial INTEGER, post_count INTEGER, entity TEXT, ministry TEXT
        )');
        $exam->statement('CREATE TABLE non_cadre_allocation_runs (
            id INTEGER, status TEXT, phase TEXT, is_stale INTEGER, version INTEGER, result_hash TEXT,
            circular_version_id INTEGER, cadre_allocation_a5_run_id INTEGER, merit_snapshot TEXT
        )');
        $exam->statement('CREATE TABLE allocation_a5_candidate_results (allocation_a5_run_id INTEGER, overall_status TEXT, registration_id INTEGER)');
        $exam->statement('CREATE TABLE choice_optimization_historical_sources (id INTEGER, status TEXT, included_in_optimization INTEGER)');
        $exam->statement('CREATE TABLE choice_optimization_historical_matches (registration_id INTEGER, historical_source_id INTEGER, match_status TEXT)');
        $exam->table('non_cadre_circular_posts')->insert([
            'id' => 1, 'post_code' => '101', 'post_title' => 'Test Post', 'circular_version_id' => 1,
            'status' => 'ACTIVE', 'post_grade' => 9, 'post_serial' => 1, 'post_count' => 160,
        ]);

        $exam->table('non_cadre_circular_posts')->insert([
            'id' => 2, 'post_code' => '102', 'post_title' => 'Unfilled Post', 'circular_version_id' => 1,
            'status' => 'ACTIVE', 'post_grade' => 9, 'post_serial' => 2, 'post_count' => 3,
        ]);

        $choices = json_encode(array_map('strval', range(101, 120)), JSON_THROW_ON_ERROR);
        $results = [];
        for ($id = 1; $id <= 160; $id++) {
            $exam->table('non_cadre_allocation_input_candidates')->insert([
                'registration_id' => $id, 'reg' => (string) (60000000 + $id), 'allocation_run_id' => 9,
                'common_merit_position' => $id, 'has_cff' => 0, 'has_em' => 0, 'has_phc' => 0,
                'allocation_ready_choices' => $choices, 'historical_excluded' => 0, 'historical_exclusion_reason' => null,
            ]);
            $exam->table('registrations')->insert([
                'id' => $id, 'reg' => (string) (60000000 + $id), 'name' => 'Candidate '.$id, 'sex_code' => $id === 160 ? null : ($id % 3) + 1,
            ]);
            $exam->table('non_cadre_allocation_results')->insert([
                'registration_id' => $id, 'allocation_run_id' => 9, 'post_code' => '101', 'circular_post_id' => 1,
                'choice_position' => 1, 'allocation_basis' => 'MQ', 'decision_status' => 'FINAL', 'common_merit_position' => $id,
            ]);
            $results[] = [$id, '101', 1, 'MQ'];
        }

        $hash = hash('sha256', json_encode($results));
        $exam->table('non_cadre_allocation_runs')->insert([
            'id' => 9, 'status' => 'finalized', 'phase' => 'FINALIZED', 'is_stale' => 0, 'version' => 1,
            'result_hash' => $hash, 'circular_version_id' => 1, 'cadre_allocation_a5_run_id' => 1,
            'merit_snapshot' => '{"historical_source_ids":[]}',
        ]);
        self::assertSame($hash, app(NonCadreAllocationService::class)->resultHash(9));

        $reports = app(NonCadreReportingService::class);
        $run = $reports->requireReady();
        LengthAwarePaginator::currentPageResolver(fn () => 2);
        foreach ([false, true] as $booklet) {
            foreach ([
                $reports->commonMerit($booklet, run: $run),
                $reports->postReport('101', $booklet)['rows'],
                $reports->postAllocatedReport('101', $booklet)['rows'],
            ] as $page) {
                self::assertSame(50, $page->count());
                self::assertSame(160, $page->total());
                self::assertSame(51, $page->first()->common_merit_position);
            }
        }
        self::assertSame(50, $reports->candidateSearch()['results']->count());
        self::assertSame(1, $reports->candidateSearch('60000140')['results']->total());
        $serial = $reports->serialMeritReport(interactive: true, run: $run);
        $groups = $serial['sections']->first()['pages']->first()['groups'];
        self::assertSame(50, $groups->sum(fn ($group) => $group->count()));
        self::assertSame(51, $groups->first()->first()['serial']);

        LengthAwarePaginator::currentPageResolver(fn () => 1);
        $filters = ['registration' => '60000140', 'candidate_name' => 'didate 14', 'merit_position' => 140, 'allocated_post' => '101'];
        foreach ([
            $reports->commonMerit(true, run: $run, filters: $filters),
            $reports->postReport('101', true, filters: $filters)['rows'],
            $reports->postAllocatedReport('101', true, filters: $filters)['rows'],
        ] as $matches) {
            self::assertSame(1, $matches->total());
            self::assertSame('60000140', $matches->first()->reg);
        }
        foreach ([
            ['registration' => '6000014'],
            ['allocated_post' => '10'],
            ['candidate_name' => 'Candidate 14%'],
        ] as $filter) {
            self::assertSame(0, $reports->commonMerit(true, run: $run, filters: $filter)->total());
        }
        self::assertSame(0, $reports->commonMerit(false, run: $run, filters: ['registration' => '60000140'])->total());

        $filteredSerial = $reports->serialMeritReport(interactive: true, run: $run, filters: ['allocated_post' => '101', 'merit_position' => 140]);
        self::assertSame(140, $filteredSerial['sections']->first()['pages']->first()['groups']->first()->first()['serial']);

        $statistics = app(NonCadreStatisticsService::class);
        foreach (['gender', 'vacancies'] as $type) {
            $data = $statistics->report($type)['data'];
            self::assertSame([160, 0], array_column($data['rows'], 'recommended'));
            self::assertSame([0, 3], array_column($data['rows'], 'remaining'));
            self::assertSame(
                ['posts' => 163, 'recommended' => 160, 'remaining' => 3, 'male' => 53, 'female' => 53, 'third_gender' => 53, 'unmapped_gender' => 1],
                $data['total'],
            );
        }

        $fullHtml = view('reports.pdf.non-cadre.common', [
            'rows' => $reports->commonMeritRows($run, false)->collect(),
            'mode' => 'verification', 'meritLabel' => 'Common Merit', 'title' => 'Test report', 'examinationName' => 'Test exam',
        ])->render();
        $limit = 80000;
        self::assertGreaterThan($limit, strlen($fullHtml));

        $savedLimit = ini_set('pcre.backtrack_limit', (string) $limit);
        $path = tempnam(sys_get_temp_dir(), 'nc5-');
        try {
            $name = app(NonCadreInteractivePdfReport::class)->generate($reports, 'common', 'verification', null, 'Test exam', $path, $run);
            self::assertStringEndsWith('.pdf', $name);
            self::assertStringStartsWith('%PDF-', file_get_contents($path));
            self::assertGreaterThan(0, preg_match('/\/Count\s+([2-9]|\d{2,})\b/', file_get_contents($path)));
        } finally {
            ini_set('pcre.backtrack_limit', (string) $savedLimit);
            unlink($path);
        }
    }
}
