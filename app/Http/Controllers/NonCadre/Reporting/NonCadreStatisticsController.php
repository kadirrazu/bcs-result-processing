<?php

namespace App\Http\Controllers\NonCadre\Reporting;

use App\Reports\Pdf\ResearchStatisticsPdfReport;
use App\Services\NonCadre\Reporting\NonCadreStatisticsService;
use App\Support\Examinations\ExaminationContext;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class NonCadreStatisticsController
{
    public function show(string $type, NonCadreStatisticsService $statistics, ExaminationContext $context, ResearchStatisticsPdfReport $pdf): View
    {
        $report = $statistics->report($type);

        return view('non-cadre.reporting.statistics', [
            'report' => $report,
            'examination' => $context->current(),
            'printOrientation' => $pdf->orientation($report, []) === 'L' ? 'landscape' : 'portrait',
        ]);
    }

    public function pdf(string $type, NonCadreStatisticsService $statistics, ExaminationContext $context, ResearchStatisticsPdfReport $pdf): Response
    {
        $report = $statistics->report($type);
        $generated = $pdf->generate($report, (string) $context->current()->name, []);

        return response($generated['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$generated['filename'].'"',
        ]);
    }
}
