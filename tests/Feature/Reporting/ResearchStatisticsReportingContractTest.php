<?php

namespace Tests\Feature\Reporting;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ResearchStatisticsReportingContractTest extends TestCase
{
    #[Test]
    public function research_statistics_contract_is_wired_to_dedicated_reports_and_pdf_export(): void
    {
        $routes=file_get_contents(base_path('routes/reporting.php'));
        $service=file_get_contents(app_path('Services/Reporting/ResearchStatisticsService.php'));
        $controller=file_get_contents(app_path('Http/Controllers/Reporting/ResearchStatisticsController.php'));
        $landing=file_get_contents(resource_path('views/reporting/research-statistics/index.blade.php'));
        $show=file_get_contents(resource_path('views/reporting/research-statistics/show.blade.php'));
        $pdf=file_get_contents(app_path('Reports/Pdf/ResearchStatisticsPdfReport.php'));
        $pdfView=file_get_contents(resource_path('views/reports/pdf/research-statistics.blade.php'));

        $this->assertStringContainsString("research-statistics/{report}", $routes);
        $this->assertStringContainsString("research-statistics/{report}/pdf", $routes);
        $this->assertStringContainsString('public function catalog()', $service);
        $this->assertStringContainsString('public function report(string $key)', $service);
        $this->assertStringContainsString('PreliminaryProcessingStatus::ResultFinalized', $service);
        $this->assertStringContainsString('WrittenProcessingStatus::ResultFinalized', $service);
        $this->assertStringContainsString('applyPublishedOnly', $service);
        $this->assertStringContainsString('EDUCATION_PARENT_CADRES = [610, 620, 630, 640, 660]', $service);
        foreach (["'Below 21'", "'21-23'", "'24-26'", "'27-29'", "'30 and above'"] as $bucket) $this->assertStringContainsString($bucket, $service);
        $this->assertStringContainsString('Top 10 Educational Institutions by Recommended Candidates', $service);
        $this->assertStringContainsString("route('examination-reports.research-statistics.show'", $landing);
        $this->assertStringContainsString("route('examination-reports.research-statistics.pdf'", $show);
        $this->assertStringContainsString('ResearchStatisticsPdfReport', $controller);
        $this->assertStringContainsString('Str::random(10)', $pdf);
        $header = file_get_contents(resource_path('views/reports/pdf/research-statistics-header.blade.php'));
        $this->assertStringContainsString('Report ID', $pdf);
        $this->assertStringContainsString('Report Generated On', $pdf);
        $this->assertSame('Page {PAGENO} of {nbpg}', config('statistics-report-settings.pdf.page_label'));
        $this->assertStringContainsString('recommended-cadre-subject', $service);
        $this->assertStringContainsString('recommended-cadre-division', $service);
        $this->assertStringContainsString('recommended-cadre-district', $service);
        $this->assertStringContainsString('a5stats.cadre_code', $service);
        $this->assertStringContainsString('Total — Top 10 Institutions', $pdfView);
        $table=file_get_contents(resource_path('views/reporting/research-statistics/_statistics-table.blade.php'));
        $this->assertStringContainsString('Sl. No.', $table);
        $this->assertStringContainsString('text-end align-middle', $table);
        $this->assertStringContainsString('table-bordered', $table);
        $this->assertStringContainsString('<tfoot>', $table);
        $this->assertStringContainsString('rs-metadata', $header);
        foreach (['header', 'body', 'footer'] as $section) {
            $this->assertSame('arial', config("statistics-report-settings.pdf.{$section}_font"));
            $this->assertSame(10, config("statistics-report-settings.pdf.{$section}_size_pt"));
        }
        $this->assertSame(1.15, config('statistics-report-settings.pdf.line_height'));
        $this->assertSame(6.35, config('statistics-report-settings.pdf.footer_offset_mm'));
        $this->assertSame(
            ['Eligible Applicant', 'Preliminary Passed', 'Written Passed', 'Recommended'],
            array_column(config('statistics-report-settings.groups'), 'label'),
        );
        $this->assertSame(8, config('statistics-report-settings.pdf.badge_size_pt'));
        $this->assertTrue(config('statistics-report-settings.pdf.metadata_values_uppercase'));
        $this->assertFalse(config('statistics-report-settings.pdf.badge_wrap'));
        $this->assertStringContainsString('total-value', $pdfView);
        $this->assertStringContainsString('<thead>', $pdfView);
        $this->assertStringContainsString('class="total"', $pdfView);
        $this->assertSame(25.4, config('statistics-report-settings.pdf.signature_space_mm'));
        $this->assertSame(
            ['top' => 12.7, 'right' => 12.7, 'bottom' => 12.7, 'left' => 12.7],
            config('statistics-report-settings.pdf.margins_mm'),
        );
    }
}
