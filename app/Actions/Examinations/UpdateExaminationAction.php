<?php

namespace App\Actions\Examinations;

use App\Data\ExaminationData;
use App\Models\Examination;
use App\Support\Examinations\ExaminationContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Update one central examination registry entry while preserving active-context safety.
 */
final class UpdateExaminationAction
{
    public function __construct(private readonly ExaminationContext $context)
    {
    }

    public function execute(Examination $examination, ExaminationData $data): Examination
    {
        if ($this->context->is($examination) && ! $data->isEnabled) {
            throw ValidationException::withMessages([
                'is_enabled' => 'The currently active examination cannot be disabled.',
            ]);
        }

        $wasSpecial = $examination->bcs_type === \App\Enums\ExaminationType::Special;
        $isSpecial = $data->bcsType === \App\Enums\ExaminationType::Special;
        $rulesChanged = $wasSpecial && $isSpecial
            && \App\Services\SpecialBcs\SpecialBcs::settings($examination) !== $data->specialBcsSettings;
        if (($wasSpecial !== $isSpecial || $rulesChanged) && $examination->databaseIsConnected()) {
            $connections = app(\App\Support\Examinations\ExaminationConnectionManager::class);
            try {
                $connection = $connections->configure($examination);
                foreach (['written_results', 'viva_candidate_mappings', 'viva_results', 'tabulation_results'] as $table) {
                    if ($connection->getSchemaBuilder()->hasTable($table) && $connection->table($table)->exists()) {
                        throw ValidationException::withMessages(['bcs_type' => 'Exam type and Special BCS marks are locked once Written or Viva processing has started.']);
                    }
                }
            } finally {
                $connections->disconnect();
            }
        }

        return DB::transaction(function () use ($examination, $data): Examination {
            $examination->update($data->toArray());

            return $examination->refresh();
        });
    }
}
