<?php

namespace Tests\Feature\NonCadre;

use App\Models\AllocationA5Run;
use App\Services\NonCadre\Allocation\NonCadreAllocationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

final class NonCadreFreezeHashTest extends TestCase
{
    public function test_merit_settings_have_the_same_hash_after_json_object_keys_are_reordered(): void
    {
        config(['database.connections.exam' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::purge('exam');
        $exam = DB::connection('exam');
        $schema = Schema::connection('exam');

        $schema->create('choice_optimization_processing_states', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->boolean('is_stale');
        });
        $schema->create('merit_processing_states', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->boolean('is_stale');
            $table->unsignedBigInteger('latest_finalization_run_id');
        });
        $schema->create('merit_finalization_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('processing_run_id');
            $table->string('dataset_hash');
        });
        $schema->create('merit_results', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('processing_run_id');
        });
        $schema->create('merit_cadre_ranks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('processing_run_id');
            $table->unsignedInteger('cadre_code');
            $table->unsignedInteger('cadre_merit_position');
        });

        $meritHash = hash('sha256', '');
        $exam->table('merit_processing_states')->insert([
            'id' => 1, 'status' => 'finalized', 'is_stale' => false, 'latest_finalization_run_id' => 1,
        ]);
        $exam->table('merit_finalization_runs')->insert([
            'id' => 1, 'processing_run_id' => 7, 'dataset_hash' => $meritHash,
        ]);
        $current = [
            'historical_source_ids' => [],
            'circular' => (object) ['dataset_hash' => 'circular'],
            'seat' => (object) ['dataset_hash' => 'seats'],
            'choice' => (object) ['dataset_hash' => 'choices'],
        ];
        $cadre = new AllocationA5Run(['candidate_result_hash' => 'cadre']);
        $service = app(NonCadreAllocationService::class);
        $sourceHash = new ReflectionMethod($service, 'sourceHash');
        $hash = fn (?array $snapshot) => $sourceHash->invoke($service, $current, $cadre, $snapshot);

        $snapshot = [
            'hash_version' => 2,
            'configuration' => config('non-cadre.merit'),
            'authority' => ['processing_run_id' => 7, 'dataset_hash' => $meritHash],
        ];
        $reordered = $snapshot;
        // SQLite preserves input JSON text, so explicitly emulate the database reordering its object members.
        $reordered['configuration'] = array_reverse($reordered['configuration'], true);
        $reloaded = json_decode(json_encode($reordered, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($hash($snapshot), $hash($reloaded));

        $reloaded['configuration']['criteria'] = array_reverse($reloaded['configuration']['criteria']);
        self::assertNotSame($hash($snapshot), $hash($reloaded));

        unset($snapshot['hash_version']);
        $legacyPayload = 'cadre|circular|seats|choices|NO_FINAL_HISTORICAL_AUTHORITY';
        $legacyMerit = json_encode([7, $meritHash, $snapshot['configuration']], JSON_THROW_ON_ERROR);
        self::assertSame(hash('sha256', $legacyPayload.'|'.$legacyMerit), $hash($snapshot));
        self::assertSame(hash('sha256', $legacyPayload), $hash(null));
    }
}
