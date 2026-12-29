<?php

namespace Tests\Feature\NonCadre;

use App\Http\Controllers\NonCadre\Allocation\NonCadreHistoricalSourceController;
use App\Models\User;
use App\Services\NonCadre\Allocation\NonCadreAllocationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

final class NonCadreSourceSelectionAndRetryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.exam' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::purge('exam');
    }

    public function test_nc_selection_is_initialized_once_and_cannot_change_cadre_selection(): void
    {
        $schema = Schema::connection('exam');
        $exam = DB::connection('exam');
        $schema->create('choice_optimization_historical_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->boolean('included_in_optimization');
        });
        $schema->create('choice_optimization_historical_matches', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('historical_source_id');
            $table->unsignedBigInteger('registration_id');
            $table->string('match_status');
        });
        $schema->create('non_cadre_processing_audits', function (Blueprint $table): void {
            $table->id();
            foreach (['stage', 'action', 'entity_type', 'before_payload', 'after_payload'] as $key) {
                $table->string($key);
            }
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->unsignedBigInteger('actor_id');
            $table->timestamp('created_at');
        });
        $sources = $exam->table('choice_optimization_historical_sources');
        $sources->insert([
            ['id' => 1, 'status' => 'pulled', 'included_in_optimization' => true],
            ['id' => 2, 'status' => 'pulled', 'included_in_optimization' => false],
        ]);
        (require database_path('examination-migrations/2026_12_29_120000_add_non_cadre_historical_source_selection.php'))->up();
        self::assertSame([1, 0], $sources->orderBy('id')->pluck('included_in_non_cadre')->all());
        $exam->table('choice_optimization_historical_matches')->insert([
            ['historical_source_id' => 1, 'registration_id' => 101, 'match_status' => 'matched'],
            ['historical_source_id' => 2, 'registration_id' => 102, 'match_status' => 'matched'],
            ['historical_source_id' => 2, 'registration_id' => 103, 'match_status' => 'review'],
        ]);

        $request = Request::create('/non-cadre/allocation/historical-sources', 'POST', ['action' => 'only', 'source_ids' => [2]]);
        $request->setUserResolver(fn () => (new User())->forceFill(['id' => 7, 'role' => 'admin', 'is_active' => true]));
        app(NonCadreHistoricalSourceController::class)->update($request);

        self::assertSame([1, 0], $sources->pluck('included_in_optimization')->all());
        self::assertSame([0, 1], $sources->pluck('included_in_non_cadre')->all());
        self::assertSame(1, $exam->table('non_cadre_processing_audits')->count());

        $service = app(NonCadreAllocationService::class);
        $scope = new ReflectionMethod($service, 'includedHistoricalMatches');
        self::assertSame([102], $scope->invoke($service, [2])->pluck('registration_id')->all());
        self::assertSame([], $scope->invoke($service, [])->pluck('registration_id')->all());
        self::assertSame([101], $scope->invoke($service, null)->pluck('registration_id')->all());
    }

    public function test_failed_nc43_requeues_on_the_same_existing_phase1_checkpoint(): void
    {
        $schema = Schema::connection('exam');
        $schema->create('non_cadre_allocation_runs', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_stale')->default(false);
            $table->string('status');
            $table->string('phase');
            $table->string('queue_stage')->nullable();
            $table->unsignedInteger('progress_percent')->default(0);
            $table->text('failure_message')->nullable();
            $table->string('freeze_hash')->nullable();
            $table->string('phase1_hash')->nullable();
            $table->json('merit_snapshot')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('processing_started_at')->nullable();
            $table->timestamp('processing_finished_at')->nullable();
            $table->timestamps();
        });
        $exam = DB::connection('exam');
        $runs = $exam->table('non_cadre_allocation_runs');
        $runs->insert([
            'id' => 4, 'status' => 'failed', 'phase' => 'PHASE1', 'queue_stage' => 'PHASE2',
            'freeze_hash' => 'frozen', 'phase1_hash' => 'phase-one-output', 'failure_message' => 'Temporary failure',
        ]);
        $service = app(NonCadreAllocationService::class);

        try {
            $service->queueStage(4, 'PHASE1', retry: true);
            self::fail('The preceding stage must not replace the failed stage.');
        } catch (ValidationException) {
            self::assertSame('failed', $runs->find(4)->status);
        }
        $run = $service->queueStage(4, 'PHASE2', retry: true);
        self::assertEquals(4, $run->id);
        self::assertSame('PHASE1', $run->phase);
        self::assertSame('phase-one-output', $run->phase1_hash);
        self::assertSame('queued', $run->status);
        self::assertSame('PHASE2', $run->queue_stage);
        self::assertNull($run->failure_message);

        try {
            // Missing upstream test tables simulate a worker exception after it claims the stage.
            $service->processQueuedStage(4, 'PHASE2', 7);
            self::fail('The worker should record a failed attempt.');
        } catch (\Illuminate\Database\QueryException) {
            $failed = $runs->find(4);
            self::assertSame('failed', $failed->status);
            self::assertSame('PHASE1', $failed->phase);
            self::assertSame('phase-one-output', $failed->phase1_hash);
            self::assertSame('PHASE2', $service->retryableStage($failed));
        }
    }
}
