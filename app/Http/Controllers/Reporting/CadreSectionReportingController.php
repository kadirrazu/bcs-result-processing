<?php

namespace App\Http\Controllers\Reporting;

use App\Enums\ResultVisibilityModule;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessAllocationVerificationPdfExport;
use App\Models\AllocationA5Run;
use App\Models\ReportingExportRun;
use App\Models\User;
use App\Services\Allocation\AllocationA6ReadinessService;
use App\Services\Allocation\AllocationResultDispositionService;
use App\Services\Reporting\AllocationVerificationReportService;
use App\Services\ResultVisibility\ResultMask;
use App\Support\Examinations\ExaminationContext;
use App\Support\Reporting\ReportPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CadreSectionReportingController extends Controller
{
    private const EXPORT_MODULE = 'cadre_verification';
    private const BOOKLET_EXPORT_MODULE = 'cadre_booklet';

    public function index(AllocationA6ReadinessService $readiness): View
    {
        return view('reporting.cadre-section.index', [
            'gate' => $readiness->inspect(),
        ]);
    }

    public function generalCadreWiseIndex(
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();

        return view('reporting.cadre-section.cadre-wise-index', [
            'examination' => $context->current(),
            'kind' => 'general',
            'title' => 'General Cadre-wise Allocation Verification Reports',
            'description' => 'Every report includes the current ACTIVE General Merit candidates whose exact Allocation-ready Choice contains the selected General cadre.',
            ...$this->cadreIndex($reports->generalCadres($a5)),
            'searchPlaceholder' => 'e.g. 125 or PLIC',
            'filterLabel' => 'All General Cadres',
            'emptyMessage' => 'No current General cadre Allocation-ready Choice evidence found.',
        ]);
    }

    public function technicalCadreWiseIndex(
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();

        return view('reporting.cadre-section.cadre-wise-index', [
            'examination' => $context->current(),
            'kind' => 'technical',
            'title' => 'Technical Cadre-wise Allocation Verification Reports',
            'description' => 'Every report includes all candidates in the finalized cadre-specific merit-eligible population.',
            ...$this->cadreIndex($reports->technicalCadres($a5)),
            'searchPlaceholder' => 'e.g. 540 or MEDI',
            'filterLabel' => 'All Technical Cadres',
            'emptyMessage' => 'No current technical cadre merit evidence found.',
        ]);
    }

    public function verification(
        string $type,
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();
        $data = $reports->build($type, $a5, filters: $this->reportFilters());

        return view('reporting.allocation-verification.report', $data + [
            'examination' => $context->current(),
            'reportType' => $type,
            'cadreCode' => null,
        ]);
    }

    public function generalCadre(
        int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();
        $data = $reports->build('general-cadre', $a5, $cadreCode, filters: $this->reportFilters());

        return view('reporting.allocation-verification.report', $data + [
            'examination' => $context->current(),
            'reportType' => 'general-cadre',
            'cadreCode' => $cadreCode,
        ]);
    }

    public function technicalCadre(
        int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();
        $data = $reports->build('technical-cadre', $a5, $cadreCode, filters: $this->reportFilters());

        return view('reporting.allocation-verification.report', $data + [
            'examination' => $context->current(),
            'reportType' => 'technical-cadre',
            'cadreCode' => $cadreCode,
        ]);
    }


    public function bookletGeneralCadreWiseIndex(
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();

        return view('reporting.cadre-section.cadre-wise-index', [
            'examination' => $context->current(),
            'kind' => 'general',
            'mode' => 'booklet',
            'title' => 'General Cadre-wise Allocation Booklet Printing Reports',
            'description' => 'Identity-bearing booklet reports for the current ACTIVE General Merit population whose exact Allocation-ready Choice contains the selected General cadre.',
            ...$this->cadreIndex($reports->generalCadres($a5)),
            'searchPlaceholder' => 'e.g. 125 or PLIC',
            'filterLabel' => 'All General Cadres',
            'emptyMessage' => 'No current General cadre Allocation-ready Choice evidence found.',
        ]);
    }

    public function bookletTechnicalCadreWiseIndex(
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();

        return view('reporting.cadre-section.cadre-wise-index', [
            'examination' => $context->current(),
            'kind' => 'technical',
            'mode' => 'booklet',
            'title' => 'Technical Cadre-wise Allocation Booklet Printing Reports',
            'description' => 'Identity-bearing booklet reports for finalized cadre-specific merit-eligible populations.',
            ...$this->cadreIndex($reports->technicalCadres($a5)),
            'searchPlaceholder' => 'e.g. 540 or MEDI',
            'filterLabel' => 'All Technical Cadres',
            'emptyMessage' => 'No current technical cadre merit evidence found.',
        ]);
    }

    public function booklet(
        string $type,
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();
        $data = $reports->buildBooklet($type, $a5, filters: $this->reportFilters());

        return view('reporting.allocation-verification.report', $data + [
            'examination' => $context->current(),
            'reportType' => $type,
            'cadreCode' => null,
            'booklet' => true,
        ]);
    }

    public function bookletGeneralCadre(
        int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();
        $data = $reports->buildBooklet('general-cadre', $a5, $cadreCode, filters: $this->reportFilters());

        return view('reporting.allocation-verification.report', $data + [
            'examination' => $context->current(),
            'reportType' => 'general-cadre',
            'cadreCode' => $cadreCode,
            'booklet' => true,
        ]);
    }

    public function bookletTechnicalCadre(
        int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();
        $data = $reports->buildBooklet('technical-cadre', $a5, $cadreCode, filters: $this->reportFilters());

        return view('reporting.allocation-verification.report', $data + [
            'examination' => $context->current(),
            'reportType' => 'technical-cadre',
            'cadreCode' => $cadreCode,
            'booklet' => true,
        ]);
    }

    private function cadreIndex(\Illuminate\Support\Collection $cadres): array
    {
        $data = request()->validate(['cadre_search' => ['nullable', 'string', 'max:60'], 'cadre' => ['nullable', 'integer']]);
        $search = mb_strtoupper(trim($data['cadre_search'] ?? ''));
        $code = (int) ($data['cadre'] ?? 0);
        $matches = $cadres->filter(fn (array $row) => (!$code || (int) $row['code'] === $code)
            && ($search === '' || str_contains((string) $row['code'], $search) || str_contains(mb_strtoupper($row['abbr']), $search)));

        return ['cadres' => ReportPage::of($matches), 'cadreOptions' => $cadres];
    }

    private function reportFilters(): array
    {
        $filters = request()->validate([
            'registration' => ['nullable', 'string', 'max:20'],
            'candidate_name' => ['nullable', 'string', 'max:100'],
            'candidate_search' => ['nullable', 'string', 'max:100'],
            'merit_position' => ['nullable', 'integer', 'min:1'],
            'allocated_cadre' => ['nullable', 'string', 'max:12'],
            'quota' => ['nullable', 'in:CFF,EM,PHC'],
            'allocation_status' => ['nullable', 'in:ALLOCATED,NOT_ALLOCATED'],
        ]);
        $filters['identity_search_allowed'] = ! app(ResultMask::class)->coded(ResultVisibilityModule::CadreDisposition);

        return $filters;
    }

    public function queueBookletPdf(
        Request $request,
        string $type,
        AllocationA6ReadinessService $readiness,
        AllocationResultDispositionService $dispositions,
        ExaminationContext $context,
    ): RedirectResponse {
        abort_unless(in_array($type, ['common', 'general', 'technical', 'technical-only', 'quota'], true), 404);

        return $this->queuePdf($request, $type, null, $readiness, $dispositions, $context, true);
    }

    public function queueBookletGeneralCadrePdf(
        Request $request,
        int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationResultDispositionService $dispositions,
        ExaminationContext $context,
    ): RedirectResponse {
        return $this->queuePdf($request, 'general-cadre', $cadreCode, $readiness, $dispositions, $context, true);
    }

    public function queueBookletTechnicalCadrePdf(
        Request $request,
        int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationResultDispositionService $dispositions,
        ExaminationContext $context,
    ): RedirectResponse {
        return $this->queuePdf($request, 'technical-cadre', $cadreCode, $readiness, $dispositions, $context, true);
    }

    public function cadreSerialMerit(
        Request $request,
        AllocationA6ReadinessService $readiness,
        AllocationVerificationReportService $reports,
        ExaminationContext $context,
    ): View {
        $a5 = $readiness->requireReady();
        $data = $reports->buildCadreSerialMerit($a5, interactive: true, filters: $request->validate([
            'allocated_cadre' => ['nullable', 'integer', 'min:1'],
            'merit_position' => ['nullable', 'integer', 'min:1'],
        ]));

        return view('reporting.allocation-verification.cadre-serial-merit', $data + [
            'examination' => $context->current(),
        ]);
    }

    public function queueCadreSerialMeritPdf(
        Request $request,
        AllocationA6ReadinessService $readiness,
        AllocationResultDispositionService $dispositions,
        ExaminationContext $context,
    ): RedirectResponse {
        return $this->queuePdf(
            $request,
            'cadre-serial-merit',
            null,
            $readiness,
            $dispositions,
            $context
        );
    }

    public function queueVerificationPdf(
        Request $request,
        string $type,
        AllocationA6ReadinessService $readiness,
        AllocationResultDispositionService $dispositions,
        ExaminationContext $context,
    ): RedirectResponse {
        abort_unless(in_array($type, ['common', 'general', 'technical', 'technical-only', 'quota'], true), 404);

        return $this->queuePdf($request, $type, null, $readiness, $dispositions, $context);
    }

    public function queueGeneralCadrePdf(
        Request $request,
        int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationResultDispositionService $dispositions,
        ExaminationContext $context,
    ): RedirectResponse {
        return $this->queuePdf($request, 'general-cadre', $cadreCode, $readiness, $dispositions, $context);
    }

    public function queueTechnicalCadrePdf(
        Request $request,
        int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationResultDispositionService $dispositions,
        ExaminationContext $context,
    ): RedirectResponse {
        return $this->queuePdf($request, 'technical-cadre', $cadreCode, $readiness, $dispositions, $context);
    }

    public function exportRun(ReportingExportRun $exportRun): View
    {
        $this->assertVerificationRun($exportRun);

        $generatedByUser = $exportRun->generated_by
            ? User::query()->find((int) $exportRun->generated_by)
            : null;

        return view('reporting.allocation-verification.export-show', [
            'run' => $exportRun,
            'generatedByUser' => $generatedByUser,
            'outdated' => $exportRun->status === 'completed' && ! $this->isSnapshotCurrent($exportRun),
            'booklet' => $exportRun->module === self::BOOKLET_EXPORT_MODULE,
        ]);
    }

    public function exportStatus(ReportingExportRun $exportRun): JsonResponse
    {
        $this->assertVerificationRun($exportRun);
        $exportRun->refresh();

        $outdated = $exportRun->status === 'completed' && ! $this->isSnapshotCurrent($exportRun);

        return response()->json([
            'status' => $outdated ? 'outdated' : $exportRun->status,
            'phase' => $exportRun->phase,
            'progress_percent' => (int) $exportRun->progress_percent,
            'progress_current' => (int) $exportRun->progress_current,
            'progress_total' => (int) $exportRun->progress_total,
            'progress_message' => $exportRun->progress_message,
            'failure_message' => $exportRun->failure_message,
            'finished' => $exportRun->isFinished(),
            'download_url' => $exportRun->status === 'completed' && ! $outdated
                ? route(
                    $exportRun->module === self::BOOKLET_EXPORT_MODULE
                        ? 'examination-reports.cadre.booklet.exports.download'
                        : 'examination-reports.cadre.verification.exports.download',
                    $exportRun
                )
                : null,
        ]);
    }

    public function download(
        ReportingExportRun $exportRun,
        AllocationResultDispositionService $dispositions,
    ): BinaryFileResponse {
        $this->assertVerificationRun($exportRun);
        abort_unless($exportRun->status === 'completed', 409, 'PDF export is not ready for download.');

        $snapshot = (array) $exportRun->source_snapshot;
        $a5 = AllocationA5Run::query()->find((int) ($snapshot['allocation_a5_run_id'] ?? 0));
        abort_unless($a5, 409, 'Export source A5 is unavailable.');

        $current = $dispositions->snapshot($a5);
        $expectedHash = (string) ($snapshot['disposition_hash'] ?? '');

        abort_if(
            $expectedHash === '' || ! hash_equals($expectedHash, (string) $current['hash']),
            409,
            'This report PDF is OUTDATED because A7 publication status changed. Regenerate it before download.'
        );

        abort_unless(app(ResultMask::class)->allocationExportMatches($exportRun), 409, 'Result visibility changed. Generate a new export.');
        abort_unless($exportRun->file_path && File::isFile($exportRun->file_path), 404, 'Generated PDF file is missing.');

        return response()->download(
            $exportRun->file_path,
            (string) $exportRun->file_name,
            ['Content-Type' => 'application/pdf']
        );
    }

    private function queuePdf(
        Request $request,
        string $type,
        ?int $cadreCode,
        AllocationA6ReadinessService $readiness,
        AllocationResultDispositionService $dispositions,
        ExaminationContext $context,
        bool $booklet = false,
    ): RedirectResponse {
        $a5 = $readiness->requireReadyStrict();
        $examinationId = $context->currentId();
        abort_if($examinationId === null, 409, 'No examination is selected.');

        $disposition = $dispositions->snapshot($a5);

        $run = ReportingExportRun::query()->create([
            'module' => $booklet ? self::BOOKLET_EXPORT_MODULE : self::EXPORT_MODULE,
            'export_type' => 'PDF',
            'scope' => $type,
            'status' => 'queued',
            'phase' => 'QUEUED',
            'progress_percent' => 0,
            'progress_current' => 0,
            'progress_total' => 0,
            'progress_message' => 'Waiting for the centralized export queue.',
            'parameters' => [
                'report_type' => $type,
                'booklet' => $booklet,
                'cadre_code' => $cadreCode,
                'page_size' => $type === 'cadre-serial-merit' ? 'A4' : 'Legal',
                'orientation' => $type === 'cadre-serial-merit' ? 'Portrait' : 'Landscape',
                'margin_inches' => 0.5,
            ],
            'source_snapshot' => [
                'allocation_a5_run_id' => (int) $a5->id,
                'allocation_a4_run_id' => (int) $a5->allocation_a4_run_id,
                'a4_output_hash' => (string) $a5->a4_output_hash,
                'a5_candidate_hash' => (string) $a5->candidate_result_hash,
                'a5_capacity_hash' => (string) $a5->capacity_result_hash,
                'a5_finalized_at' => $a5->finalized_at?->toIso8601String(),
                'disposition_revision' => (int) $disposition['revision'],
                'disposition_hash' => (string) $disposition['hash'],
            ],
            'generated_by' => $request->user()?->id,
            'queued_at' => now(),
        ]);

        ProcessAllocationVerificationPdfExport::dispatch(
            $examinationId,
            (int) $run->id,
            (int) $a5->id,
            $run->generated_by,
        );

        return redirect()
            ->route(
                $booklet
                    ? 'examination-reports.cadre.booklet.exports.show'
                    : 'examination-reports.cadre.verification.exports.show',
                $run
            )
            ->with(
                'success',
                ($booklet ? 'Booklet Printing' : 'Verification').' PDF generation queued. Progress will update automatically.'
            );
    }

    private function isSnapshotCurrent(ReportingExportRun $run): bool
    {
        if (! app(ResultMask::class)->allocationExportMatches($run)) {
            return false;
        }

        $snapshot = (array) $run->source_snapshot;
        $a5 = AllocationA5Run::query()->find((int) ($snapshot['allocation_a5_run_id'] ?? 0));

        if (! $a5) return false;
        if ((int) $a5->allocation_a4_run_id !== (int) ($snapshot['allocation_a4_run_id'] ?? 0)) return false;
        if (! hash_equals((string) ($snapshot['a5_candidate_hash'] ?? ''), (string) $a5->candidate_result_hash)) return false;
        if (! hash_equals((string) ($snapshot['a5_capacity_hash'] ?? ''), (string) $a5->capacity_result_hash)) return false;

        $current = app(AllocationResultDispositionService::class)->snapshot($a5);
        $hash = (string) ($snapshot['disposition_hash'] ?? '');

        return $hash !== '' && hash_equals($hash, (string) $current['hash']);
    }

    private function assertVerificationRun(ReportingExportRun $run): void
    {
        abort_unless(
            in_array($run->module, [self::EXPORT_MODULE, self::BOOKLET_EXPORT_MODULE], true)
                && $run->export_type === 'PDF',
            404
        );
    }
}
