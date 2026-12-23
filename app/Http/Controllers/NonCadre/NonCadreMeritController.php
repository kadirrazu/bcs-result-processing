<?php

namespace App\Http\Controllers\NonCadre;

use App\Enums\ResultVisibilityModule;
use App\Http\Controllers\Controller;
use App\Services\Merit\MeritRankingService;
use App\Services\NonCadre\Merit\NonCadreMeritService;
use App\Services\NonCadre\NonCadreReadinessService;
use App\Services\ResultVisibility\ResultMask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class NonCadreMeritController extends Controller
{
    public function __invoke(Request $request, NonCadreReadinessService $readiness, ResultMask $mask): View
    {
        abort_unless($request->user()->is_active, 403);
        $readiness->requireReady();
        $exam = DB::connection('exam');
        $runs = $exam->table('non_cadre_allocation_runs')->whereNotNull('freeze_hash')->whereNotNull('merit_snapshot');
        $versionId = $request->integer('run');
        $run = $versionId ? (clone $runs)->find($versionId) : $runs->where('is_stale', false)->latest('version')->first();
        abort_if($versionId && ! $run, 404);
        $snapshot = json_decode((string) ($run?->merit_snapshot ?? ''), true);
        $ties = $request->boolean('ties');
        $coded = $mask->coded(ResultVisibilityModule::CadreDisposition);
        $ranks = $run ? $exam->table('non_cadre_merit_ranks as m')
            ->leftJoin('registrations as r', 'r.id', '=', 'm.registration_id')
            ->where('m.allocation_run_id', $run->id)
            ->when($ties, fn($query) => $query->whereNotNull('m.tie_group'))
            ->orderBy('m.position')
            ->paginate(50, $coded
                ? ['m.position', 'm.historical_excluded', 'm.tie_group']
                : ['m.position', 'm.historical_excluded', 'm.tie_group', 'r.reg', 'r.name'])
            ->withQueryString() : null;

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
}
