<?php

namespace Tests\Feature\SpecialBcs;

use App\Services\SpecialBcs\MentalAbilityResults;
use App\Services\SpecialBcs\SpecialBcs;
use App\Services\SpecialBcs\SpecialTabulation;
use App\Services\Viva\VivaRuleConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SpecialBcsScoringTest extends TestCase
{
    public function test_mental_ability_pass_is_required_only_when_enabled(): void
    {
        $default = SpecialBcs::settings();
        self::assertSame(300.0, $default['total_full_mark']);
        self::assertFalse($default['mental_ability_enabled']);
        self::assertSame(220.0, SpecialTabulation::score($default, 150, 70, true, null)['grand']);

        $rules = SpecialBcs::settings(overrides: ['preliminary_full_mark' => 150, 'mental_ability_enabled' => true]);
        self::assertSame(300.0, $rules['total_full_mark']);
        $pass = SpecialTabulation::score($rules, 130, 70, true, 25);
        self::assertTrue($pass['eligible']);
        self::assertSame(225.0, $pass['grand']);
        foreach ([['mark' => 24.99, 'status' => 'fail'], ['mark' => null, 'status' => 'absent']] as $case) {
            $score = SpecialTabulation::score($rules, 130, 70, true, $case['mark']);
            self::assertFalse($score['eligible']);
            self::assertNull($score['grand']);
            self::assertSame($case['status'], $score['mental_status']);
        }
        self::assertFalse(SpecialTabulation::score($rules, 130, 40, false, 35)['eligible']);
    }

    public function test_viva_mark_settings_are_isolated_to_the_active_special_exam(): void
    {
        config(['viva.full_mark' => 100, 'viva.pass_percent' => 50]);
        $viva = new VivaRuleConfig();
        self::assertSame(50.0, $viva->passMark());
        config(['database.connections.exam.special_bcs_rules' => SpecialBcs::settings(overrides: [
            'viva_full_mark' => 80, 'viva_pass_percent' => 60,
        ])]);
        self::assertSame(48.0, $viva->passMark());
        config()->offsetUnset('database.connections.exam.special_bcs_rules');
        self::assertSame(50.0, $viva->passMark());
    }

    public function test_mental_ability_accepts_preliminary_passers_before_viva_exists(): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('The independent stage fixture requires SQLite.');
        }
        config(['database.connections.exam' => [
            'driver' => 'sqlite', 'database' => ':memory:',
            'special_bcs_rules' => SpecialBcs::settings(overrides: ['mental_ability_enabled' => true]),
        ]]);
        $exam = DB::connection('exam');
        $exam->unprepared("
            CREATE TABLE registrations (id INTEGER PRIMARY KEY, status TEXT);
            CREATE TABLE preliminary_processing_states (id INTEGER PRIMARY KEY, status TEXT, result_finalized_at TEXT, latest_finalization_run_id INTEGER);
            CREATE TABLE preliminary_results (id INTEGER PRIMARY KEY, registration_id INTEGER, user_id TEXT, reg TEXT, candidate_status TEXT, result_status TEXT, finalized_at TEXT);
            CREATE TABLE special_bcs_mental_ability_results (preliminary_finalization_run_id INTEGER, registration_id INTEGER, mark DECIMAL, recorded_by INTEGER, created_at TEXT, updated_at TEXT);
            INSERT INTO registrations VALUES (1, 'active'), (2, 'active'), (3, 'active');
            INSERT INTO preliminary_processing_states VALUES (1, 'result_finalized', '2027-01-01', 8);
            INSERT INTO preliminary_results VALUES
                (1, 1, '001', '51000001', 'active', 'pass', '2027-01-01'),
                (2, 2, '002', '51000002', 'active', 'pass', '2027-01-01'),
                (3, 3, '003', '51000003', 'active', 'fail', '2027-01-01');
        ");

        $file = tempnam(sys_get_temp_dir(), 'mental-ability-');
        try {
            file_put_contents($file, "user,reg,mark\n001,51000001,\"25.50\"\n002,51000002,\"ABS\"\n");
            app(MentalAbilityResults::class)->import($file, 8, 1);
            $source = MentalAbilityResults::sourceSnapshot(MentalAbilityResults::currentPreliminaryId());
            self::assertTrue($source['complete']);
            self::assertSame(8, $source['preliminary_finalization_run_id']);
            self::assertEquals([1 => 25.50, 2 => null], $source['marks']);
            file_put_contents($file, "user,reg,mark\n002,51000001,50\n001,51000002,50\n");
            try {
                app(MentalAbilityResults::class)->import($file, 8, 1);
                self::fail('An import with mismatched user and registration numbers was accepted.');
            } catch (ValidationException $error) {
                self::assertStringContainsString('matching user and registration number', $error->errors()['file'][0]);
            }
            self::assertSame($source, MentalAbilityResults::sourceSnapshot(8));

            $exam->table('preliminary_processing_states')->update(['latest_finalization_run_id' => 9]);
            self::assertFalse(MentalAbilityResults::sourceSnapshot(MentalAbilityResults::currentPreliminaryId())['complete']);
        } finally {
            unlink($file);
        }
    }
}
