<?php

namespace App\Services\Reporting\DynamicQuery;

use Illuminate\Validation\ValidationException;

final class SemanticFieldRegistry
{
    public function __construct(private readonly SemanticLookupRegistry $lookups)
    {
    }
    /** @return array<string,array<string,mixed>> */
    public function all(): array
    {
        $fields = (array) config('dynamic-reports.fields', []);
        if (\App\Services\SpecialBcs\SpecialBcs::active()) {
            $fields = array_filter($fields, fn (array $field) => ($field['source'] ?? null) !== 'written');
            foreach (['tabulation.general_written_total', 'tabulation.technical_written_total', 'tabulation.technical_grand_total',
                'tabulation.general_merit_eligible', 'tabulation.technical_merit_eligible',
                'merit.general_position', 'merit.technical_position', 'merit.written_track'] as $id) {
                unset($fields[$id]);
            }
            foreach (['tabulation.preliminary_mark' => 'MCQ Mark', 'tabulation.viva_mark' => 'Viva Mark',
                'tabulation.general_grand_total' => 'Final Total'] as $id => $label) {
                $fields[$id]['label'] = $label;
                $fields[$id]['module'] = 'Special BCS Scores';
            }
        }

        return $fields;
    }

    /** @return array<string,mixed> */
    public function get(string $id): array
    {
        $field = $this->all()[$id] ?? null;
        if (! is_array($field)) {
            throw ValidationException::withMessages(['query' => "Unsupported report field [{$id}]."]);
        }

        return $field;
    }

    /** @return array<int,array<string,mixed>> */
    public function browserFields(?array $readySources = null): array
    {
        $rows = [];
        foreach ($this->all() as $id => $field) {
            if (! ($field['selectable'] ?? false)) {
                continue;
            }

            $source = (string) ($field['source'] ?? 'registrations');
            if ($readySources !== null && ! in_array($source, $readySources, true)) {
                continue;
            }
            $rows[] = [
                'id' => $id,
                'label' => (string) ($field['label'] ?? $id),
                'module' => (string) ($field['module'] ?? 'Other'),
                'type' => (string) ($field['type'] ?? 'string'),
                'operators' => array_values((array) ($field['operators'] ?? [])),
                'options' => isset($field['lookup'])
                    ? $this->lookups->options((string) $field['lookup'])
                    : (array) ($field['options'] ?? []),
                'sortable' => (bool) ($field['sortable'] ?? false),
                'groupable' => (bool) ($field['groupable'] ?? false),
                'aggregates' => array_values((array) ($field['aggregates'] ?? [])),
            ];
        }

        return $rows;
    }
}
