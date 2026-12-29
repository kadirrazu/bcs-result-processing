<?php

namespace Tests\Feature\NonCadre;

use App\Models\MeritProcessingRun;
use App\Services\NonCadre\Merit\NonCadreMeritService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class NonCadreMeritFreezeTest extends TestCase
{
    public function test_nc_ranking_removes_cadre_allocations_and_keeps_ranked_historical_exclusions(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('SQLite is required for this isolated test.');
        }

        config(['database.connections.exam' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge('exam');
        $schema = Schema::connection('exam');
        $schema->create('merit_processing_runs', function (Blueprint $table): void {
            $table->id();
            $table->json('source_snapshot');
            $table->timestamps();
        });
        $schema->create('non_cadre_allocation_runs', fn (Blueprint $table) => $table->id());
        (require database_path('examination-migrations/2026_12_23_220000_create_merit_ranking_settings.php'))->up();
        (require database_path('examination-migrations/2026_12_29_220000_add_nc_merit_exclusion_reason.php'))->up();
        $schema->create('tabulation_results', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('processing_run_id');
            $table->unsignedInteger('registration_id');
            $table->string('reg');
            $table->string('written_qualified_track');
            $table->boolean('general_merit_eligible');
            $table->boolean('technical_merit_eligible');
            $table->date('birth_date');
            $table->unsignedInteger('graduation_year');
            $table->unsignedInteger('general_grand_total');
            $table->unsignedInteger('general_written_total');
            $table->unsignedInteger('preliminary_mark');
        });

        $exam = DB::connection('exam');
        $exam->table('non_cadre_allocation_runs')->insert(['id' => 1]);
        $merit = MeritProcessingRun::query()->create(['source_snapshot' => ['tabulation' => ['processing_run_id' => 7]]]);
        foreach ([
            [1, '1989-01-01', 2010, 550, true],
            [2, '1990-01-01', 2014, 500, true],
            [3, '1990-01-01', 2015, 500, true],
            [4, '1990-01-01', 2015, 500, true],
            [5, '1988-01-01', 2010, 550, false],
        ] as [$id, $dob, $graduation, $written, $eligible]) {
            $exam->table('tabulation_results')->insert([
                'id' => $id, 'registration_id' => $id, 'processing_run_id' => 7, 'reg' => (string) $id,
                'written_qualified_track' => 'GG', 'general_merit_eligible' => $eligible,
                'technical_merit_eligible' => false, 'birth_date' => $dob, 'graduation_year' => $graduation,
                'general_grand_total' => 600, 'general_written_total' => $written, 'preliminary_mark' => 120,
            ]);
        }

        $service = app(NonCadreMeritService::class);
        $positions = $exam->transaction(fn () => $service->materialize(
            1, (int) $merit->id, config('non-cadre.merit'), collect([1 => true]), collect([2 => [['source' => 'previous_bcs_repository', 'previous_bcs_number' => 44, 'cadre' => 'MEDI']]]),
        ));

        self::assertSame([2 => 1, 3 => 2, 4 => 3], $positions);
        $rows = $exam->table('non_cadre_merit_ranks')->where('allocation_run_id', 1)->orderBy('position')->get();
        self::assertTrue((bool) $rows[0]->historical_excluded);
        self::assertStringContainsString('44th BCS', $rows[0]->historical_exclusion_reason);
        self::assertStringContainsString('MEDI', $rows[0]->historical_exclusion_reason);
        self::assertNull($rows[1]->historical_exclusion_reason);
        self::assertNull($rows[0]->tie_group);
        self::assertSame(1, (int) $rows[1]->tie_group);
        self::assertSame($rows[1]->tie_group, $rows[2]->tie_group);
    }
}
