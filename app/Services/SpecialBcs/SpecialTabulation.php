<?php

namespace App\Services\SpecialBcs;

use App\Models\TabulationProcessingRun;
use Illuminate\Support\Facades\DB;

final class SpecialTabulation
{
    /** Limit Special Tabulation to active Preliminary passers with a current appeared Viva record. */
    public function rows(TabulationProcessingRun $run, int $chunkSize): array
    {
        $snapshot = $run->source_snapshot;
        $rules = $snapshot['special_bcs'];
        $mental = $rules['mental_ability_enabled'] ? MentalAbilityResults::sourceSnapshot(MentalAbilityResults::currentPreliminaryId())['marks'] : [];
        $population = DB::connection('exam')->table('viva_results as v')
            ->join('registrations as r', 'r.id', '=', 'v.registration_id')
            ->joinSub(SpecialBcs::preliminaryPassed()->select(['id', 'registration_id', 'mark']), 'p', 'p.registration_id', '=', 'v.registration_id')
            ->where('v.status', 'active')->where('r.status', 'active')->where('v.attendance_status', 'appeared')
            ->where('v.processing_run_id', $snapshot['viva']['processing_run_id'])
            ->select('v.id', 'v.registration_id', 'v.reg', 'v.user_id', 'v.mark as viva', 'v.viva_result_status',
                'r.cadre_category', 'r.birth_date', 'r.graduation_year', 'p.id as preliminary_id', 'p.mark as preliminary');
        $total = (clone $population)->count();
        $done = $errors = $eligible = 0;
        $run->update(['total_rows' => $total, 'current_step' => 'Calculating Special BCS final scores']);
        $population->chunkById($chunkSize, function ($rows) use ($run, $rules, $mental, $total, &$done, &$errors, &$eligible): void {
            $insert = [];
            $now = now();
            foreach ($rows as $row) {
                $score = self::score($rules, $row->preliminary, $row->viva, $row->viva_result_status === 'pass', $mental[$row->registration_id] ?? null);
                $problems = $score['errors'];
                if (! $row->birth_date) {
                    $problems[] = 'MERIT_TIE_BREAK_BIRTH_DATE_MISSING';
                }
                $meritEligible = $score['eligible'] && $problems === [];
                $errors += (int) ($problems !== []);
                $eligible += (int) $meritEligible;
                $done++;
                $insert[] = [
                    'processing_run_id' => $run->id, 'processing_version' => $run->processing_version,
                    'registration_id' => $row->registration_id, 'preliminary_result_id' => $row->preliminary_id,
                    'written_result_id' => null, 'viva_result_id' => $row->id, 'user_id' => $row->user_id,
                    'reg' => $row->reg, 'cadre_category' => $row->cadre_category, 'birth_date' => $row->birth_date,
                    'graduation_year' => $row->graduation_year, 'written_qualified_track' => 'SP',
                    // These compatibility fields feed the existing ranking and allocation read models.
                    'preliminary_mark' => $row->preliminary, 'general_written_total' => $row->preliminary,
                    'technical_written_total' => $row->preliminary, 'viva_mark' => $row->viva ?? 0,
                    'general_grand_total' => $score['grand'], 'technical_grand_total' => $score['grand'],
                    'general_pf' => 'N/A', 'technical_pf' => 'N/A',
                    'general_merit_eligible' => $meritEligible, 'technical_merit_eligible' => $meritEligible,
                    'validation_status' => $problems ? 'error' : 'valid',
                    'validation_errors' => $problems ? json_encode($problems, JSON_THROW_ON_ERROR) : null,
                    'source_snapshot' => json_encode(['preliminary_result_id' => $row->preliminary_id, 'viva_result_id' => $row->id], JSON_THROW_ON_ERROR),
                    'processing_flags' => json_encode(['special_bcs' => true, 'viva_pass' => $row->viva_result_status === 'pass',
                        'mental_ability_mark' => $mental[$row->registration_id] ?? null, 'mental_ability_status' => $score['mental_status']], JSON_THROW_ON_ERROR),
                    'processed_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ];
            }
            foreach (array_chunk($insert, 250) as $batch) {
                DB::connection('exam')->table('tabulation_results')->insert($batch);
            }
            $run->update(['processed_rows' => $done, 'progress_percent' => min(99.9, 100 * $done / max($total, 1))]);
        }, 'v.id', 'id');

        return ['total_rows' => $total, 'valid_rows' => $total - $errors, 'warning_rows' => 0, 'error_rows' => $errors,
            'general_pass_count' => 0, 'technical_pass_count' => 0, 'general_merit_eligible_count' => $eligible,
            'technical_merit_eligible_count' => $eligible];
    }

    public static function score(array $rules, mixed $preliminary, mixed $viva, bool $vivaPass, mixed $mental): array
    {
        $errors = [];
        if ($preliminary === null || (float) $preliminary > $rules['preliminary_full_mark']) {
            $errors[] = 'PRELIMINARY_MARK_OUT_OF_RANGE';
        }
        if ($viva === null || (float) $viva < 0 || (float) $viva > $rules['viva_full_mark']) {
            $errors[] = 'VIVA_MARK_OUT_OF_RANGE';
        }
        $enabled = $rules['mental_ability_enabled'];
        if ($enabled && $mental !== null && ((float) $mental < 0 || (float) $mental > $rules['mental_ability_full_mark'])) {
            $errors[] = 'MENTAL_ABILITY_MARK_OUT_OF_RANGE';
        }
        $mentalPass = $enabled && MentalAbilityResults::markPasses($mental, $rules);
        $status = ! $enabled ? 'not_applicable' : ($mental === null ? 'absent' : ($mentalPass ? 'pass' : 'fail'));
        $eligible = $errors === [] && $vivaPass && (! $enabled || $mentalPass);

        return [
            'eligible' => $eligible,
            'grand' => $eligible ? round((float) $preliminary + (float) $viva + ($mentalPass ? (float) $mental : 0), 2) : null,
            'mental_status' => $status,
            'errors' => $errors,
        ];
    }
}
