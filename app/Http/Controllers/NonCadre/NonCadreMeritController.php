<?php

namespace App\Http\Controllers\NonCadre;

use App\Enums\ResultVisibilityModule;
use App\Http\Controllers\Controller;
use App\Services\Merit\MeritRankingService;
use App\Services\NonCadre\Merit\NonCadreMeritService;
use App\Services\NonCadre\NonCadreReadinessService;
use App\Services\Reporting\DbfReportWriter;
use App\Services\Reporting\SpreadsheetReportWriter;
use App\Services\ResultVisibility\ResultMask;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class NonCadreMeritController extends Controller
{
    public function __invoke(Request $request, NonCadreReadinessService $readiness, ResultMask $mask): View
    {
        abort_unless($request->user()->is_active, 403);
        $readiness->requireReady();
        $run = $this->selectedRun($request);
        $snapshot = json_decode((string) ($run?->merit_snapshot ?? ''), true);
        $ties = $request->boolean('ties');
        $coded = $mask->coded(ResultVisibilityModule::CadreDisposition);
        $ranks = $run ? $this->ranks($run, $ties, $coded)->paginate(50)->withQueryString() : null;

        return view('non-cadre.merit', [
            'run' => $run,
            'criteria' => array_map(
                fn($key) => MeritRankingService::PARAMETERS[$key],
                $snapshot['configuration']['criteria'] ?? []
            ),
            'allocationMerit' => NonCadreMeritService::allocationLabel($run),
            'ranks' => $ranks,
            'ties' => $ties,
            'coded' => $coded,
        ]);
    }

    public function export(
        string $format,
        Request $request,
        NonCadreReadinessService $readiness,
        ResultMask $mask,
        SpreadsheetReportWriter $xlsx,
        DbfReportWriter $dbf,
    ): BinaryFileResponse {
        abort_unless($request->user()->is_active, 403);
        $readiness->requireReady();
        $run = $this->selectedRun($request);
        abort_if(! $run, 404);

        $ties = $request->boolean('ties');
        $coded = $mask->coded(ResultVisibilityModule::CadreDisposition);
        $rows = $this->ranks($run, $ties, $coded)->lazy(500)->map(fn (object $row): array => [
            'NC_MERIT' => (int) $row->position,
            'REG' => $coded ? '********' : (string) $row->reg,
            'NAME' => $coded ? '********' : (string) $row->name,
            'TIE_GROUP' => $row->tie_group === null ? null : (int) $row->tie_group,
            'HIST_ELIG' => $row->historical_excluded ? 'Excluded from NC Allocation' : '',
            'REMARKS' => (string) $row->remarks,
        ]);
        $path = tempnam(sys_get_temp_dir(), 'nc-merit-');
        if ($path === false) {
            throw new RuntimeException('Unable to create the NC Merit export file.');
        }

        try {
            if ($format === 'xlsx') {
                $xlsx->write(
                    $path,
                    ['NC Merit Position', 'Registration', 'Name', 'Tie Group', 'Historical Eligibility', 'Remarks'],
                    $rows->map(fn (array $row): array => array_values($row)),
                    [2, 3, 5, 6],
                    sheetTitle: $ties ? 'NC Merit Tie Review' : 'NC Merit',
                );
            } else {
                $dbf->write($path, [
                    ['name' => 'NC_MERIT', 'type' => 'N', 'length' => 10],
                    ['name' => 'REG', 'type' => 'C', 'length' => 20],
                    ['name' => 'NAME', 'type' => 'C', 'length' => 100],
                    ['name' => 'TIE_GROUP', 'type' => 'N', 'length' => 10],
                    ['name' => 'HIST_ELIG', 'type' => 'C', 'length' => 30],
                    ['name' => 'REMARKS', 'type' => 'C', 'length' => 254],
                ], $rows);
            }
        } catch (Throwable $exception) {
            unlink($path);

            throw $exception;
        }

        $name = 'nc-merit-v'.$run->version.($ties ? '-tie-review' : '').'.'.$format;

        return response()->download($path, $name, [
            'Content-Type' => $format === 'xlsx'
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'application/x-dbf',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }

    private function selectedRun(Request $request): ?object
    {
        $runs = DB::connection('exam')->table('non_cadre_allocation_runs')
            ->whereNotNull('freeze_hash')->whereNotNull('merit_snapshot');
        $id = $request->integer('run');
        $run = $id ? $runs->find($id) : $runs->where('is_stale', false)->latest('version')->first();
        abort_if($id && ! $run, 404);

        return $run;
    }

    private function ranks(object $run, bool $ties, bool $coded): Builder
    {
        $query = DB::connection('exam')->table('non_cadre_merit_ranks as m')
            ->leftJoin('non_cadre_allocation_input_candidates as i', function ($join): void {
                $join->on('i.allocation_run_id', '=', 'm.allocation_run_id')
                    ->on('i.registration_id', '=', 'm.registration_id');
            })
            ->where('m.allocation_run_id', $run->id)
            ->when($ties, fn (Builder $query) => $query->whereNotNull('m.tie_group'))
            ->orderBy('m.position')
            ->select('m.position', 'm.historical_excluded', 'm.tie_group')
            ->selectRaw(
                'CASE WHEN m.historical_excluded THEN COALESCE(m.historical_exclusion_reason, i.historical_exclusion_reason, ?) END as remarks',
                ['Historical exclusion recorded. Source details unavailable for this saved run.'],
            );

        if (! $coded) {
            $query->leftJoin('registrations as r', 'r.id', '=', 'm.registration_id')
                ->addSelect('r.reg', 'r.name');
        }

        return $query;
    }
}
