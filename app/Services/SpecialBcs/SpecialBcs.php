<?php

namespace App\Services\SpecialBcs;

use App\Enums\ExaminationType;
use App\Enums\PreliminaryProcessingStatus;
use App\Models\CircularEntry;
use App\Models\Examination;
use App\Models\PreliminaryProcessingState;
use App\Models\PreliminaryResult;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

final class SpecialBcs
{
    public static function active(): bool
    {
        return self::rules() !== null;
    }

    public static function rules(): ?array
    {
        return config('database.connections.exam.special_bcs_rules');
    }

    public static function settings(?Examination $exam = null, array $overrides = []): array
    {
        $settings = array_replace(config('special-bcs'), $exam?->special_bcs_settings ?? [], array_filter(
            $overrides,
            static fn ($value): bool => $value !== null && $value !== '',
        ));
        foreach (['preliminary_full_mark', 'viva_full_mark', 'viva_pass_percent', 'mental_ability_full_mark', 'mental_ability_pass_percent'] as $key) {
            $settings[$key] = (float) $settings[$key];
        }
        $settings['mental_ability_enabled'] = (bool) $settings['mental_ability_enabled'];
        $settings['total_full_mark'] = round($settings['preliminary_full_mark'] + $settings['viva_full_mark']
            + ($settings['mental_ability_enabled'] ? $settings['mental_ability_full_mark'] : 0), 2);

        return $settings;
    }

    public static function validationRules(): array
    {
        $onlySpecial = Rule::excludeIf(fn () => request()->input('bcs_type') !== ExaminationType::Special->value);

        return [
            'special_bcs_settings' => [$onlySpecial, 'nullable', 'array:preliminary_full_mark,viva_full_mark,viva_pass_percent,mental_ability_enabled,mental_ability_full_mark,mental_ability_pass_percent'],
            'special_bcs_settings.preliminary_full_mark' => [$onlySpecial, 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000'],
            'special_bcs_settings.viva_full_mark' => [$onlySpecial, 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000'],
            'special_bcs_settings.viva_pass_percent' => [$onlySpecial, 'nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'special_bcs_settings.mental_ability_enabled' => [$onlySpecial, 'nullable', 'boolean'],
            'special_bcs_settings.mental_ability_full_mark' => [$onlySpecial, 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000'],
            'special_bcs_settings.mental_ability_pass_percent' => [$onlySpecial, 'nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
        ];
    }

    public static function preliminaryReady(): bool
    {
        $state = PreliminaryProcessingState::query()->first();

        return $state?->status === PreliminaryProcessingStatus::ResultFinalized
            && filled($state->result_finalized_at) && filled($state->latest_finalization_run_id);
    }

    public static function preliminaryPassed(): Builder
    {
        return PreliminaryResult::query()
            ->where('candidate_status', 'active')
            ->where('result_status', 'pass')
            ->whereIn('preliminary_results.registration_id', Registration::query()->where('status', 'active')->select('id'))
            ->whereNotNull('finalized_at');
    }

    public static function academicEligible(CircularEntry $entry, Registration $registration): bool
    {
        $bachelors = $entry->bachelorSubjects->pluck('subject_code')->map(fn ($code) => (string) $code);

        return $bachelors->isEmpty()
            ? ($entry->cadre_type?->value ?? $entry->cadre_type) === 'GG'
            : $bachelors->containsStrict((string) $registration->bachelor_subject_code);
    }
}
