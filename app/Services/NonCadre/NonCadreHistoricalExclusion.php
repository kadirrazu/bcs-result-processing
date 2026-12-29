<?php

namespace App\Services\NonCadre;

final class NonCadreHistoricalExclusion
{
    public static function remark(array $evidence): string
    {
        $parts = [];
        foreach ($evidence as $e) {
            $bcs = ($e['previous_bcs_number'] ?? null) ? ((int) $e['previous_bcs_number'].'th BCS') : 'Previous BCS';
            $cadre = trim((string) ($e['cadre'] ?? ''));
            $src = ($e['source'] ?? '') === 'google_form' ? 'Google Form' : 'Previous BCS Cadre Recommendation';
            $parts[] = $src.' ('.$bcs.($cadre !== '' ? ' — '.$cadre : '').')';
        }

        return 'Not Allocated — Excluded from NC4: '.implode('; ', array_values(array_unique($parts)));
    }
}
