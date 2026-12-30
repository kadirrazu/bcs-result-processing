<?php

namespace Tests\Feature\Reporting;

use App\Reports\Pdf\ResearchStatisticsPdfReport;
use Tests\TestCase;

final class ResearchStatisticsPdfTest extends TestCase
{
    public function test_research_pdf_uses_column_count_to_choose_a4_orientation(): void
    {
        if (! extension_loaded('gd') || ! extension_loaded('mbstring')) {
            self::markTestSkipped('The PDF renderer requires GD and mbstring.');
        }

        $renderer = app(ResearchStatisticsPdfReport::class);
        $report = [
            'key' => 'applicant-overall', 'category' => 'applicant', 'title' => 'Applicant Statistics',
            'label_heading' => 'Category', 'has_cadre' => false, 'ranked_top_10' => false,
            'data' => [
                'rows' => [['label' => 'All Candidates', 'total' => 12, 'genders' => ['Male' => 7, 'Female' => 5]]],
                'total' => ['total' => 12, 'genders' => ['Male' => 7, 'Female' => 5]],
            ],
        ];

        $pdf = $renderer->generate($report, 'Test Examination', ['Male', 'Female', 'Unknown / Unmapped Gender']);
        self::assertStringStartsWith('%PDF-', $pdf['content']);
        self::assertMatchesRegularExpression('/\/MediaBox \[0 0 595\.28\d* 841\.89\d*\]/', $pdf['content']);

        $report['key'] = 'recommended-cadre-subject';
        $report['category'] = 'recommended';
        $report['label_heading'] = 'Bachelor Subject';
        $report['has_cadre'] = true;
        $report['data']['rows'] = array_map(fn (int $number): array => [
            'label' => 'Bachelor Subject '.$number, 'cadre' => '620 — Education',
            'total' => 3, 'genders' => ['Male' => 2, 'Female' => 1],
        ], range(1, 20));
        $report['data']['total'] = ['total' => 60, 'genders' => ['Male' => 40, 'Female' => 20]];
        $pdf = $renderer->generate($report, 'Test Examination', ['Male', 'Female', 'Third Gender', 'Unknown / Unmapped Gender', 'Other', 'Unspecified']);

        self::assertMatchesRegularExpression('/\/MediaBox \[0 0 841\.89\d* 595\.28\d*\]/', $pdf['content']);
        self::assertMatchesRegularExpression('/\/Count (?:[2-9]|\d{2,})\b/', $pdf['content']);
        self::assertMatchesRegularExpression('/^[A-Z0-9]{10}$/', $pdf['identity']);
    }
}
