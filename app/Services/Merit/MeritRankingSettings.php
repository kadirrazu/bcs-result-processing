<?php

namespace App\Services\Merit;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MeritRankingSettings
{
    public function defaults(string $scope): array
    {
        return $scope === 'nc' ? config('non-cadre.merit') : config('merit.ranking.'.$scope);
    }

    public function get(string $scope): array
    {
        $value = DB::connection('exam')->table($scope === 'nc' ? 'non_cadre_merit_settings' : 'merit_ranking_settings')->where('scope', $scope)->value('configuration');

        return $value === null ? $this->defaults($scope) : json_decode($value, true, flags: JSON_THROW_ON_ERROR);
    }

    public function cadre(): array
    {
        return [
            'general' => $this->get('general'),
            'technical' => $this->get('technical'),
            'common' => $this->get('common'),
        ];
    }

    public function save(string $scope, array $configuration, int $actor): void
    {
        $all = [...$configuration['criteria'], ...$configuration['fallback']];
        if ($configuration['criteria'] === [] || count(array_unique($all)) !== count($all)
            || array_diff($all, array_keys(MeritRankingService::PARAMETERS)) !== []) {
            throw ValidationException::withMessages([
                'criteria' => 'Select at least one ranking criterion. Each parameter may appear only once.',
            ]);
        }

        DB::connection('exam')->table($scope === 'nc' ? 'non_cadre_merit_settings' : 'merit_ranking_settings')->upsert([[
            'scope' => $scope,
            'configuration' => json_encode($configuration, JSON_THROW_ON_ERROR),
            'updated_by' => $actor,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['scope'], ['configuration', 'updated_by', 'updated_at']);
    }
}
