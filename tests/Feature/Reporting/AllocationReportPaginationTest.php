<?php

namespace Tests\Feature\Reporting;

use App\Models\AllocationA5Run;
use App\Reports\Pdf\AllocationVerificationPdfReport;
use App\Services\Reporting\AllocationVerificationReportService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AllocationReportPaginationTest extends TestCase
{
    public function test_all_cadre_report_populations_have_fifty_rows_and_preserve_export_order(): void
    {
        $run = $this->prepareExamination();
        $reports = app(AllocationVerificationReportService::class);
        $counts = [
            'common' => 219, 'general' => 140, 'technical' => 219, 'technical-only' => 79,
            'quota' => 219, 'general-cadre' => 140, 'technical-cadre' => 219,
        ];

        foreach ($counts as $type => $count) {
            $code = match ($type) { 'general-cadre' => 101, 'technical-cadre' => 201, default => null };
            LengthAwarePaginator::currentPageResolver(fn () => 1);
            $first = $reports->build($type, $run, $code, filters: []);
            LengthAwarePaginator::currentPageResolver(fn () => 2);
            $second = $reports->build($type, $run, $code, filters: []);
            self::assertSame($count, $first['rows']->total(), $type);
            self::assertSame(50, $first['rows']->count(), $type);
            self::assertSame(min(50, $count - 50), $second['rows']->count(), $type);
            self::assertSame(51, $second['rows']->firstItem(), $type);

            $full = $reports->build($type, $run, $code);
            self::assertSame($count, $full['totalRows'], $type);
            self::assertSame(
                $second['rows']->pluck('merit_position')->all(),
                $full['rows']->skip(50)->take($second['rows']->count())->pluck('merit_position')->values()->all(),
                $type,
            );

            $booklet = $reports->buildBooklet($type, $run, $code, filters: []);
            self::assertSame($count - ($type === 'general' || $type === 'general-cadre' ? 0 : 1), $booklet['rows']->total(), $type);
            self::assertSame(50, $booklet['rows']->perPage(), $type);
        }

        LengthAwarePaginator::currentPageResolver(fn () => 1);
        $filtered = $reports->buildBooklet('common', $run, filters: [
            'candidate_search' => 'Candidate 175', 'merit_position' => '175', 'allocated_cadre' => '101',
        ]);
        self::assertSame(1, $filtered['rows']->total());
        self::assertSame('Candidate 175', $filtered['rows']->first()['candidate_name']);

        $exact = $reports->buildBooklet('common', $run, filters: [
            'registration' => '90000175', 'candidate_name' => 'didate 17',
        ]);
        self::assertSame(1, $exact['rows']->total());
        self::assertSame('Candidate 175', $exact['rows']->first()['candidate_name']);

        $prefix = $reports->buildBooklet('common', $run, filters: ['registration' => '9000017']);
        self::assertSame(0, $prefix['rows']->total());

        $coded = $reports->buildBooklet('common', $run, filters: [
            'candidate_search' => 'Candidate 175', 'identity_search_allowed' => false,
        ]);
        self::assertSame(0, $coded['rows']->total());

        $serial = $reports->buildCadreSerialMerit($run, interactive: true);
        $firstPage = $serial['sections']->first()['pages']->first()['groups'];
        self::assertSame(50, $firstPage->sum(fn ($group) => $group->count()));
        self::assertSame(218, $serial['totalRows']);
        $filteredSerial = $reports->buildCadreSerialMerit($run, interactive: true, filters: ['allocated_cadre' => 101, 'merit_position' => 95]);
        self::assertSame(1, $filteredSerial['totalRows']);
        self::assertSame(95, $filteredSerial['sections']->first()['pages']->first()['groups']->first()->first()['serial']);
        $serialPdf = $reports->buildCadreSerialMerit($run);
        self::assertSame(75, $serialPdf['sections']->first()['pages']->first()['groups']->sum(fn ($group) => $group->count()));
    }

    public function test_queued_cadre_pdf_renderer_handles_a_report_larger_than_one_mpdf_input(): void
    {
        if (! extension_loaded('gd')) {
            self::markTestSkipped('mPDF requires GD.');
        }
        $run = $this->prepareExamination();
        $report = app(AllocationVerificationReportService::class)->buildBooklet('general', $run);
        $viewData = $report + [
            'examinationName' => 'Test exam', 'reportType' => 'general', 'booklet' => true,
        ];
        $fullHtml = view('reports.pdf.allocation-verification', $viewData)->render();
        $limit = 70000;
        self::assertGreaterThan($limit, strlen($fullHtml));

        $saved = ini_set('pcre.backtrack_limit', (string) $limit);
        $path = tempnam(sys_get_temp_dir(), 'a6-pdf-');
        try {
            $result = app(AllocationVerificationPdfReport::class)->generate($report, 'Test exam', 'general', booklet: true, outputPath: $path);
            self::assertStringEndsWith('.pdf', $result['filename']);
            $pdf = file_get_contents($path);
            self::assertStringStartsWith('%PDF-', $pdf);
            self::assertSame(1, preg_match('/\/Count\s+(?:[2-9]|\d{2,})\b/', $pdf));
        } finally {
            ini_set('pcre.backtrack_limit', (string) $saved);
            unlink($path);
        }
    }

    private function prepareExamination(): AllocationA5Run
    {
        if (! extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('The isolated report fixture requires SQLite.');
        }
        config(['database.connections.exam' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::purge('exam');
        $exam = DB::connection('exam');
        foreach ([
            'merit_processing_states' => 'id INTEGER PRIMARY KEY, status TEXT, is_stale INTEGER, latest_run_id INTEGER',
            'merit_results' => 'id INTEGER PRIMARY KEY, processing_run_id INTEGER, registration_id INTEGER, cadre_category INTEGER, written_qualified_track TEXT, common_merit_position INTEGER, general_merit_position INTEGER, technical_merit_position INTEGER, all_merit_tech TEXT',
            'merit_cadre_ranks' => 'id INTEGER PRIMARY KEY, processing_run_id INTEGER, registration_id INTEGER, cadre_type TEXT, cadre_code INTEGER, cadre_abbr TEXT, cadre_merit_position INTEGER',
            'registrations' => 'id INTEGER PRIMARY KEY, reg TEXT, name TEXT, father_name TEXT, birth_date TEXT, bachelor_subject_code TEXT, post_related_subject_code TEXT, has_ff_quota INTEGER, has_em_quota INTEGER, has_phc_quota INTEGER',
            'allocation_result_dispositions' => 'id INTEGER PRIMARY KEY, allocation_a5_run_id INTEGER, registration_id INTEGER, cadre_code INTEGER, status TEXT, reason TEXT',
            'allocation_a4_runs' => 'id INTEGER PRIMARY KEY, input_freeze_id INTEGER',
            'allocation_a4_results' => 'id INTEGER PRIMARY KEY, allocation_a4_run_id INTEGER, registration_id INTEGER, cadre_code INTEGER, choice_position INTEGER, allocation_basis TEXT, merit_position INTEGER',
            'allocation_input_candidates' => 'id INTEGER PRIMARY KEY, input_freeze_id INTEGER, registration_id INTEGER, choice_codes TEXT, choice_source TEXT, skip_reason TEXT',
            'allocation_input_queue_entries' => 'id INTEGER PRIMARY KEY, input_freeze_id INTEGER, registration_id INTEGER, cadre_code INTEGER, choice_position INTEGER, merit_position INTEGER, eligible_cff INTEGER, eligible_em INTEGER, eligible_phc INTEGER',
            'allocation_a5_capacity_results' => 'id INTEGER PRIMARY KEY, allocation_a5_run_id INTEGER, circular_entry_id INTEGER, cadre_code INTEGER, sanctioned_posts INTEGER, allocated_count INTEGER',
            'circular_entries' => 'id INTEGER PRIMARY KEY, cadre_type TEXT, cadre_serial INTEGER, sub_serial INTEGER, cadre_name_snapshot TEXT, post_name_snapshot TEXT',
            'choice_optimization_historical_choices' => 'id INTEGER PRIMARY KEY, registration_id INTEGER, input_choice_codes TEXT, historical_recommendations TEXT, matched_cutoff TEXT',
            'manual_allocation_choice_adjustment_events' => 'id INTEGER PRIMARY KEY, registration_id INTEGER',
        ] as $name => $columns) {
            $exam->statement("CREATE TABLE {$name} ({$columns})");
        }
        foreach ([
            'cadre_masters' => 'cadre_code INTEGER, cadre_abbr TEXT, cadre_name TEXT',
            'cadre_sub_masters' => 'sub_cadre_code INTEGER, sub_cadre_abbr TEXT, post_name TEXT',
            'bachelor_subjects' => 'subject_code TEXT, subject_name TEXT',
            'post_related_subjects' => 'subject_code TEXT, subject_name TEXT',
        ] as $name => $columns) {
            DB::statement("CREATE TABLE {$name} ({$columns})");
        }

        $exam->statement("INSERT INTO merit_processing_states VALUES (1, 'finalized', 0, 7)");
        $exam->statement('INSERT INTO allocation_a4_runs VALUES (3, 8)');
        $exam->statement("INSERT INTO circular_entries VALUES (1,'GG',1,NULL,'General',''), (2,'TT',2,NULL,'Technical','')");
        $exam->statement('INSERT INTO allocation_a5_capacity_results VALUES (1,4,1,101,140,140),(2,4,2,201,80,80)');
        $exam->statement("INSERT INTO allocation_result_dispositions VALUES (1,4,1,201,'CANCELLED','Test'),(2,4,2,201,'WITHHELD','Test')");
        DB::statement("INSERT INTO cadre_masters VALUES (101,'GEN','General'),(201,'TECH','Technical')");
        $choices = json_encode(['101', '201', ...array_map('strval', range(301, 320))], JSON_THROW_ON_ERROR);
        foreach (range(1, 220) as $id) {
            $general = $id > 80;
            $exam->table('merit_results')->insert([
                'id' => $id, 'processing_run_id' => 7, 'registration_id' => $id, 'cadre_category' => $general ? 3 : 2,
                'written_qualified_track' => $general ? 'GT' : 'T', 'common_merit_position' => $id,
                'general_merit_position' => $general ? $id - 80 : null, 'technical_merit_position' => $id,
                'all_merit_tech' => '{"TECH":'.$id.'}',
            ]);
            $exam->table('merit_cadre_ranks')->insert([
                'processing_run_id' => 7, 'registration_id' => $id, 'cadre_type' => 'TT', 'cadre_code' => 201,
                'cadre_abbr' => 'TECH', 'cadre_merit_position' => $id,
            ]);
            $exam->table('registrations')->insert([
                'id' => $id, 'reg' => (string) (90000000 + $id), 'name' => 'Candidate '.$id,
                'father_name' => 'Test Parent', 'birth_date' => '1995-01-01', 'has_ff_quota' => 2,
            ]);
            $exam->table('allocation_a4_results')->insert([
                'allocation_a4_run_id' => 3, 'registration_id' => $id, 'cadre_code' => $general ? 101 : 201,
                'choice_position' => 1, 'allocation_basis' => 'MQ', 'merit_position' => $id,
            ]);
            $exam->table('allocation_input_candidates')->insert([
                'input_freeze_id' => 8, 'registration_id' => $id, 'choice_codes' => $choices,
            ]);
        }
        return (new AllocationA5Run())->forceFill(['id' => 4, 'allocation_a4_run_id' => 3]);
    }
}
