<?php

namespace App\Http\Controllers;

use App\Services\Merit\MeritRankingService;
use App\Services\Merit\MeritRankingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class MeritRankingSettingsController extends Controller
{
    public function show(Request $request, MeritRankingSettings $settings): View
    {
        abort_unless($request->user()->isAdmin(), 403);
        $labels = $this->labels($request);
        $scope = (string) $request->query('scope', array_key_first($labels));
        abort_unless(isset($labels[$scope]), 404);

        return view('merit.ranking-settings', [
            'scope' => $scope,
            'labels' => $labels,
            'parameters' => MeritRankingService::PARAMETERS,
            'configuration' => $settings->get($scope),
        ]);
    }

    public function update(Request $request, MeritRankingSettings $settings): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'scope' => ['required', Rule::in(array_keys($this->labels($request)))],
            'action' => ['required', Rule::in(['save', 'defaults'])],
            'criteria' => ['nullable', 'array', 'max:6'],
            'criteria.*' => ['nullable', Rule::in(array_keys(MeritRankingService::PARAMETERS))],
            'fallback' => ['nullable', 'array', 'max:6'],
            'fallback.*' => ['nullable', Rule::in(array_keys(MeritRankingService::PARAMETERS))],
            'allocation_source' => ['required_if:scope,nc', 'nullable', Rule::in(['nc', 'common'])],
        ]);

        $scope = $data['scope'];
        $configuration = $settings->defaults($scope);
        if ($data['action'] === 'save') {
            foreach (['criteria', 'fallback'] as $key) {
                $positions = $data[$key] ?? [];
                ksort($positions, SORT_NUMERIC);
                $configuration[$key] = array_values(array_filter($positions));
            }
            if ($scope === 'nc') {
                $configuration['allocation_source'] = $data['allocation_source'];
            }
        }

        $settings->save($scope, $configuration, (int) $request->user()->id);

        return redirect()->route($request->routeIs('non-cadre.*') ? 'non-cadre.merit.settings' : 'merit.settings', ['scope' => $scope])
            ->with('success', 'Settings saved for the next run.');
    }

    private function labels(Request $request): array
    {
        return $request->routeIs('non-cadre.*')
            ? ['nc' => 'NC Merit']
            : ['general' => 'General Merit', 'technical' => 'Technical Merit', 'common' => 'Common Merit'];
    }
}
