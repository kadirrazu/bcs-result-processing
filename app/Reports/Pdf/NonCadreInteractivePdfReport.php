<?php

namespace App\Reports\Pdf;

use App\Services\NonCadre\Merit\NonCadreMeritService;
use App\Services\NonCadre\Reporting\NonCadreReportingService;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;

final class NonCadreInteractivePdfReport
{
    private const HTML_BATCH_ROWS = 35;

    public function generate(
        NonCadreReportingService $reports,
        string $scope,
        string $mode,
        ?string $postCode,
        string $examinationName,
        string $outputPath,
        object $run,
    ): string {
        $identity = $mode === 'booklet';
        $meritLabel = NonCadreMeritService::allocationLabel($run);
        $data = ['mode' => $mode, 'examinationName' => $examinationName, 'meritLabel' => $meritLabel];

        if ($scope === 'common') {
            $title = $meritLabel.' Position Allocation '.($identity ? 'Booklet Publishing' : 'Verification').' Report';
            $view = 'reports.pdf.non-cadre.common';
            $key = 'rows';
            $items = $reports->commonMeritRows($run, $identity);
        } elseif ($scope === 'posts') {
            $title = 'Post Choice & Quota Eligibility Reports';
            $view = 'reports.pdf.non-cadre.posts';
            $key = 'posts';
            $items = $reports->posts($run);
        } elseif (in_array($scope, ['post', 'post-allocated'], true)) {
            abort_if(! filled($postCode), 422, 'Post code is required.');
            $payload = $reports->postReportRows($run, (string) $postCode, $identity, $scope === 'post-allocated');
            $title = ($scope === 'post-allocated' ? 'Allocated Candidates' : 'Post Choice & Quota Eligibility').' '.($identity ? 'Booklet Publishing' : 'Verification').' Report';
            $view = 'reports.pdf.non-cadre.post';
            $key = 'rows';
            $items = $payload['rows'];
            $data['post'] = $payload['post'];
        } elseif ($scope === 'serial-merit') {
            $payload = $reports->serialMeritReport(run: $run);
            $title = $payload['title'];
            $view = 'reports.pdf.non-cadre.serial-merit';
            $key = 'sections';
            $items = $payload['sections'];
        } else {
            throw new RuntimeException('Unsupported NC5 PDF report scope.');
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8', 'format' => 'A4', 'orientation' => $scope === 'common' || str_starts_with($scope, 'post') ? 'L' : 'P',
            'margin_left' => 8, 'margin_right' => 8, 'margin_top' => 10, 'margin_bottom' => 10,
            'tempDir' => $this->tempDirectory(), 'default_font' => 'dejavusans',
        ]);
        $mpdf->SetTitle($examinationName.' - '.$title);
        $mpdf->SetHTMLFooter('<div style="text-align:right;font-size:7pt;color:#667085">Page {PAGENO} of {nbpg}</div>');
        $data['title'] = $title;

        // mPDF parses each HTML input with PCRE. Keep render size bounded independently of the export size.
        $serial = $scope === 'serial-merit';
        $offset = 0;
        foreach ($items->chunk($serial ? 1 : self::HTML_BATCH_ROWS) as $batch) {
            if ($serial && $offset > 0) {
                $mpdf->AddPage();
            }
            $mpdf->WriteHTML(view($view, [
                ...$data, $key => $batch->values(), 'rowOffset' => $offset, 'continuation' => $offset > 0,
            ])->render());
            $offset += $batch->count();
        }
        if ($offset === 0) {
            $mpdf->WriteHTML(view($view, [...$data, $key => collect()])->render());
        }
        $mpdf->Output($outputPath, Destination::FILE);
        $slug = Str::slug($examinationName) ?: 'bcs';

        return $slug.'-non-cadre-'.Str::slug($scope.'-'.$mode).'-'.now()->format('Ymd-His').'.pdf';
    }

    private function tempDirectory(): string
    {
        $path = storage_path('app/private/mpdf/non-cadre-reporting');
        if (! is_dir($path) && ! mkdir($path, 0775, true) && ! is_dir($path)) {
            throw new RuntimeException("Unable to create mPDF temporary directory [{$path}].");
        }

        return $path;
    }
}
