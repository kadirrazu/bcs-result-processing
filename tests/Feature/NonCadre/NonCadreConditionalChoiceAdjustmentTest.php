<?php

namespace Tests\Feature\NonCadre;

use App\Services\NonCadre\Choice\NonCadreChoiceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class NonCadreConditionalChoiceAdjustmentTest extends TestCase
{
    public function test_preview_selection_restore_and_audits_apply_only_to_effective_nc3_choices(): void
    {
        $this->prepareVersions();
        $service = app(NonCadreChoiceService::class);
        $exam = DB::connection('exam');
        $record = $service->adjustmentVersion(2);
        $filters = ['mode' => 'except_subjects', 'reg' => '', 'subjects' => ['102'], 'posts' => ['501']];
        $preview = $service->exclusionPreview($record, $filters);

        self::assertSame(2, $preview['count']);
        self::assertSame(1, $preview['empty']);
        self::assertSame([10, 12], $preview['items']->pluck('id')->all());
        self::assertSame(0, $exam->table('non_cadre_choice_adjustments')->count());
        self::assertSame(1, $service->excludeChoices(2, $filters, $preview['revision'], [12], 'Subject committee review', 5));
        self::assertSame('[]', $exam->table('non_cadre_choice_items')->find(12)->effective_choices);
        self::assertSame('["501","502"]', $exam->table('non_cadre_choice_items')->find(10)->effective_choices);
        self::assertSame('["501"]', $exam->table('non_cadre_choice_items')->find(12)->validated_choices);
        self::assertSame('["501"]', $exam->table('non_cadre_choice_items')->find(14)->effective_choices);
        self::assertSame('Subject committee review', $exam->table('non_cadre_choice_adjustments')->first()->reason);
        self::assertSame(2, $exam->table('non_cadre_processing_audits')->count());
        self::assertSame(1, (int) $exam->table('non_cadre_allocation_runs')->find(3)->is_stale);

        try {
            $service->excludeChoices(2, $filters, $preview['revision'], null, 'Stale confirmation', 5);
            self::fail('An outdated preview was accepted.');
        } catch (ValidationException $exception) {
            self::assertStringContainsString('Refresh the preview', $exception->errors()['choice'][0]);
        }

        $candidate = ['mode' => 'candidate', 'reg' => '0010', 'subjects' => [], 'posts' => ['502', '501']];
        $preview = $service->exclusionPreview($service->adjustmentVersion(2), $candidate);
        self::assertSame(1, $preview['empty']);
        self::assertSame(1, $service->excludeChoices(2, $candidate, $preview['revision'], null, 'Remove both choices', 5));
        self::assertSame('[]', $exam->table('non_cadre_choice_items')->find(10)->effective_choices);

        $service->toggleChoice(10, '502', 'restore', 'Restore one choice', 5);
        $service->toggleChoice(10, '501', 'restore', 'Restore original rank', 5);
        self::assertSame('["501","502"]', $exam->table('non_cadre_choice_items')->find(10)->effective_choices);
        $rows = $exam->table('non_cadre_choice_items')->where('choice_import_id', 2)->where('validation_status', 'valid')->orderBy('reg')->get()
            ->map(fn (object $row): array => [
                $row->user_id, $row->reg, json_decode($row->original_choices), json_decode($row->validated_choices),
                json_decode($row->effective_choices), $row->validation_status,
            ])->all();
        self::assertSame(hash('sha256', json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            $exam->table('non_cadre_choice_imports')->find(2)->dataset_hash);

        $subject = ['mode' => 'subjects', 'reg' => '', 'subjects' => ['102'], 'posts' => ['501']];
        $preview = $service->exclusionPreview($service->adjustmentVersion(2), $subject);
        self::assertSame([11], $preview['items']->pluck('id')->all());
    }

    private function prepareVersions(): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('SQLite is required for the isolated NC3 adjustment test.');
        }
        config(['database.connections.exam' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::purge('exam');
        $exam = DB::connection('exam');

        foreach ([
            'registrations' => 'id INTEGER PRIMARY KEY, bachelor_subject_code TEXT',
            'non_cadre_choice_imports' => 'id INTEGER PRIMARY KEY, status TEXT, is_stale INTEGER, dataset_hash TEXT, updated_at TEXT',
            'non_cadre_choice_items' => 'id INTEGER PRIMARY KEY, registration_id INTEGER, choice_import_id INTEGER, user_id TEXT, reg TEXT, validation_status TEXT, original_choices TEXT, validated_choices TEXT, effective_choices TEXT, updated_at TEXT',
            'non_cadre_choice_adjustments' => 'id INTEGER PRIMARY KEY, choice_item_id INTEGER, before_choices TEXT, after_choices TEXT, reason TEXT, actor_id INTEGER, created_at TEXT',
            'non_cadre_processing_audits' => 'id INTEGER PRIMARY KEY, stage TEXT, action TEXT, entity_type TEXT, entity_id INTEGER, before_payload TEXT, after_payload TEXT, actor_id INTEGER, created_at TEXT',
            'non_cadre_allocation_runs' => 'id INTEGER PRIMARY KEY, is_stale INTEGER, status TEXT, stale_reason TEXT, staled_at TEXT, updated_at TEXT',
            'non_cadre_processing_states' => 'id INTEGER PRIMARY KEY, allocation_status TEXT, reporting_status TEXT, updated_at TEXT',
        ] as $table => $columns) {
            $exam->statement("CREATE TABLE {$table} ({$columns})");
        }

        $exam->statement("INSERT INTO non_cadre_choice_imports VALUES (1,'outdated',1,'old',NULL),(2,'finalized',0,'current',NULL)");
        $exam->statement("INSERT INTO non_cadre_allocation_runs VALUES (3,0,'phase1_complete',NULL,NULL,NULL)");
        $exam->statement("INSERT INTO non_cadre_processing_states VALUES (1,'ready','ready',NULL)");
        foreach ([
            [10, 2, '101', ['501', '502'], 'valid'],
            [11, 2, '102', ['501'], 'valid'],
            [12, 2, null, ['501'], 'valid'],
            [13, 2, '101', ['501'], 'invalid'],
            [14, 1, '101', ['501'], 'valid'],
        ] as [$id, $version, $subject, $choices, $status]) {
            $exam->table('registrations')->insert(['id' => $id, 'bachelor_subject_code' => $subject]);
            $exam->table('non_cadre_choice_items')->insert([
                'id' => $id, 'registration_id' => $id, 'choice_import_id' => $version, 'user_id' => 'U'.$id,
                'reg' => '00'.$id, 'validation_status' => $status, 'original_choices' => json_encode($choices),
                'validated_choices' => json_encode($choices), 'effective_choices' => json_encode($choices),
            ]);
        }
    }
}
