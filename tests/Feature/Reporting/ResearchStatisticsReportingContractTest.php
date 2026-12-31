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

        $this->assertSame('Page {PAGENO} of {nbpg}', config('statistics-report-settings.pdf.page_label'));
        $this->assertStringContainsString('recommended-cadre-subject', $service);
        $this->assertStringContainsString('recommended-cadre-division', $service);
        $this->assertStringContainsString('recommended-cadre-district', $service);
        $this->assertStringContainsString('a5stats.cadre_code', $service);
        $this->assertStringContainsString('Total — Top 10 Institutions', $pdfView);
        $table=file_get_contents(resource_path('views/reporting/research-statistics/_statistics-table.blade.php'));
        $this->assertStringContainsString('Sl. No.', $table);
        $this->assertStringContainsString('$numericAlignment', $table);
        $this->assertStringContainsString('table-bordered', $table);
        $this->assertStringContainsString('<tfoot>', $table);
        $this->assertStringContainsString('rs-metadata', $header);
        $this->assertStringContainsString('centered_group_size_pt', $header);
        $caption = file_get_contents(resource_path('views/reports/pdf/research-statistics-caption.blade.php'));
        $this->assertStringContainsString('End of the Report:', $caption);
        $this->assertSame(8, config('statistics-report-settings.pdf.end_note_size_pt'));
        $footer = file_get_contents(resource_path('views/reports/pdf/research-statistics-print-footer.blade.php'));
        $this->assertStringContainsString('footer_font', $footer);
        $this->assertStringContainsString('letter-spacing', $footer);
        $this->assertStringContainsString('Report ID:', $footer);
        $this->assertStringContainsString('Generated On:', $footer);
        $this->assertSame(1.5, config('statistics-report-settings.pdf.header_line_height'));
        $separator = 'border-top:{{ $style[\'separator_width_mm\'] }}mm solid {{ $style[\'separator_color\'] }}';
        $this->assertStringContainsString($separator, $header);
        $this->assertSame(0.25, config('statistics-report-settings.pdf.separator_width_mm'));
        $this->assertSame(12, config('statistics-report-settings.pdf.exam_title_size_pt'));
        $this->assertStringContainsString('research-statistics-print-footer', $pdf);
        $this->assertSame(4, config('statistics-report-settings.pdf.title_table_gap_mm'));
        $this->assertSame(3, config('statistics-report-settings.pdf.end_note_gap_mm'));
        $this->assertStringContainsString($separator, $footer);
        foreach (['header' => 11, 'body' => 9] as $section => $size) {
            $this->assertSame('arial', config("statistics-report-settings.pdf.{$section}_font"));
            $this->assertSame($size, config("statistics-report-settings.pdf.{$section}_size_pt"));
        }
        $this->assertSame('dejavusansmono', config('statistics-report-settings.pdf.footer_font'));
        $this->assertSame(8, config('statistics-report-settings.pdf.footer_size_pt'));
        $this->assertSame('d M Y h:i:s A', config('statistics-report-settings.pdf.generated_at_format'));
        $this->assertSame('center', config('statistics-report-settings.table_number_alignment'));
        $this->assertSame('#f8f8f8', config('statistics-report-settings.pdf.table.header_background'));
        $this->assertSame('#fafafa', config('statistics-report-settings.pdf.table.total_background'));
        $this->assertTrue(config('statistics-report-settings.pdf.table.full_grid'));
        $styles = file_get_contents(resource_path('views/reports/pdf/research-statistics-style.blade.php'));
        $this->assertStringContainsString('full_grid', $styles);
        $this->assertStringContainsString('header_line_height', $styles);
        $this->assertSame(1.15, config('statistics-report-settings.pdf.line_height'));
        $this->assertSame(4.5, config('statistics-report-settings.pdf.footer_offset_mm'));
        $this->assertSame(
            ['Eligible Applicant', 'Preliminary Passed', 'Written Passed', 'Recommended'],
            array_column(config('statistics-report-settings.groups'), 'label'),
        );
        $this->assertSame(9, config('statistics-report-settings.pdf.badge_size_pt'));
        $this->assertTrue(config('statistics-report-settings.pdf.metadata_values_uppercase'));
        $this->assertSame('B', config('statistics-report-settings.pdf.header_layout'));
        $this->assertSame(['A', 'B', 'C', 'D', 'E'], array_keys(config('statistics-report-settings.pdf.header_layouts')));
        $this->assertFalse(config('statistics-report-settings.pdf.badge_wrap'));
        $this->assertStringContainsString('total-value', $pdfView);
        $this->assertStringContainsString('<thead>', $pdfView);
        $this->assertStringContainsString('class="total"', $pdfView);
        $this->assertSame(6.35, config('statistics-report-settings.pdf.signature_space_mm'));
        $this->assertSame(3.5, config('statistics-report-settings.pdf.end_note_reserve_mm'));
        $this->assertStringContainsString('vertical-align:middle !important', $table);
        $this->assertStringContainsString('valign="middle"', $pdfView);
        $this->assertStringContainsString('rs-table-number', $table);
        $this->assertStringContainsString('tableNumberAlignment()', $pdfView);
        $this->assertStringContainsString("<strong>{{ \$style['page_label'] }}</strong>", $footer);
        $this->assertSame(
            ['top' => 12.7, 'right' => 12.7, 'bottom' => 12.7, 'left' => 12.7],
            config('statistics-report-settings.pdf.margins_mm'),
        );
    }
}
