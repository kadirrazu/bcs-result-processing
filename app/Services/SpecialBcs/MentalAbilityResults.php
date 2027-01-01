<?php

namespace App\Services\SpecialBcs;

use App\Models\PreliminaryProcessingState;
use App\Services\Dependencies\DownstreamStalePropagationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MentalAbilityResults
{
    public const TABLE = 'special_bcs_mental_ability_results';

    public static function markPasses(mixed $mark, array $rules): bool
    {
        return $mark !== null && (float) $mark >= self::passMark($rules);
    }

    public static function passMark(array $rules): float
    {
        return round($rules['mental_ability_full_mark'] * $rules['mental_ability_pass_percent'] / 100, 2);
    }

    public static function currentPreliminaryId(): ?int
    {
        $state = PreliminaryProcessingState::query()->first();

        return $state?->status === \App\Enums\PreliminaryProcessingStatus::ResultFinalized
            && $state->result_finalized_at && $state->latest_finalization_run_id
            ? (int) $state->latest_finalization_run_id
            : null;
    }

    public static function sourceSnapshot(?int $preliminaryId): array
    {
        if ($preliminaryId === null) {
            return ['complete' => false, 'preliminary_finalization_run_id' => null, 'marks' => []];
        }

        $marks = DB::connection('exam')->table(self::TABLE)
            ->where('preliminary_finalization_run_id', $preliminaryId)
            ->orderBy('registration_id')->pluck('mark', 'registration_id')->all();
        $passed = SpecialBcs::preliminaryPassed()->pluck('registration_id')->all();

        return [
            'complete' => count($passed) === count($marks) && array_diff($passed, array_keys($marks)) === [],
            'preliminary_finalization_run_id' => $preliminaryId,
            'marks' => $marks,
        ];
    }

    /** Validate a complete CSV before replacing any results for this finalization. */
    public function import(string $path, int $preliminaryId, int $actorId): void
    {
        $rules = SpecialBcs::rules();
        abort_unless($rules['mental_ability_enabled'] ?? false, 404);
        abort_unless(self::currentPreliminaryId() === $preliminaryId, 409, 'The finalized Preliminary result changed. Download a fresh template.');

        $eligible = SpecialBcs::preliminaryPassed()->toBase()->get(['registration_id', 'user_id', 'reg'])->keyBy('reg');
        $records = [];
        $file = fopen($path, 'r');
        try {
            $header = fgetcsv($file, escape: '');
            if (! $header || array_map(fn ($field) => strtolower(trim(ltrim((string) $field, "\xEF\xBB\xBF"))), $header) !== ['user', 'reg', 'mark']) {
                throw ValidationException::withMessages(['file' => 'Use the CSV headers user,reg,mark.']);
            }
            for ($line = 2; ($fields = fgetcsv($file, escape: '')) !== false; $line++) {
                if ($fields === [null]) {
                    continue;
                }
                [$user, $reg, $mark] = array_map(fn ($field) => trim((string) $field), array_pad(array_slice($fields, 0, 3), 3, ''));
                $candidate = $eligible->get($reg);
                $id = $candidate?->registration_id;
                $absent = strtoupper($mark) === 'ABS';
                if (count($fields) !== 3 || $id === null || $user === '' || $user !== (string) $candidate->user_id
                    || array_key_exists($id, $records)
                    || (! $absent && (! preg_match('/^\d+(?:\.\d{1,2})?$/', $mark) || (float) $mark > $rules['mental_ability_full_mark']))) {
                    throw ValidationException::withMessages(['file' => "Invalid or duplicate candidate/mark on CSV row {$line}. Use a matching user and registration number with a valid mark or ABS."]);
                }
                $records[$id] = $absent ? null : $mark;
            }
        } finally {
            fclose($file);
        }

        if (count($records) !== count($eligible)) {
            throw ValidationException::withMessages(['file' => 'Enter a mark or ABS for every candidate who passed Preliminary.']);
        }

        DB::connection('exam')->transaction(function () use ($records, $preliminaryId, $actorId): void {
            PreliminaryProcessingState::query()->lockForUpdate()->firstOrFail();
            abort_unless(self::currentPreliminaryId() === $preliminaryId, 409, 'The finalized Preliminary result changed during import.');
            $table = DB::connection('exam')->table(self::TABLE);
            (clone $table)->where('preliminary_finalization_run_id', $preliminaryId)->delete();
            $rows = [];
            $now = now();
            foreach ($records as $id => $mark) {
                $rows[] = ['preliminary_finalization_run_id' => $preliminaryId, 'registration_id' => $id, 'mark' => $mark,
                    'recorded_by' => $actorId, 'created_at' => $now, 'updated_at' => $now];
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                $table->insert($chunk);
            }
            $stale = app(DownstreamStalePropagationService::class);
            $reason = 'Mental Ability results were replaced.';
            $stale->markTabulation('mental_ability', $reason);
            $stale->markMerit('mental_ability', $reason);
            $stale->markChoiceValidation('mental_ability', $reason, $actorId);
            $stale->markChoiceOptimization('mental_ability', $reason, $actorId);
            $stale->markAllocation('mental_ability', $reason, $actorId);
        }, 3);
    }
}
