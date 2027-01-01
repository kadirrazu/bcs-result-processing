<?php

namespace App\Services\Viva;

use App\Models\PreliminaryProcessingState;
use App\Models\WrittenProcessingState;
use App\Models\WrittenResult;
use App\Services\SpecialBcs\SpecialBcs;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

final class VivaCandidateAuthority
{
    public static function label(): string
    {
        return SpecialBcs::active() ? 'Preliminary' : 'Written';
    }

    public static function ready(): bool
    {
        if (SpecialBcs::active()) {
            return SpecialBcs::preliminaryReady();
        }

        $state = WrittenProcessingState::query()->first();

        return (bool) $state?->result_finalized_at && ! (bool) $state?->is_stale;
    }

    public static function finalizedAt(): mixed
    {
        return SpecialBcs::active()
            ? PreliminaryProcessingState::query()->first()?->result_finalized_at
            : WrittenProcessingState::query()->first()?->result_finalized_at;
    }

    public static function query(): Builder
    {
        return SpecialBcs::active()
            ? SpecialBcs::preliminaryPassed()
            : WrittenResult::query()->where('status', 'active')->whereNotNull('written_qualified_track')->whereNotNull('finalized_at');
    }

    /** Re-check even previously approved imports before processing or finalizing Special Viva. */
    public static function verifySpecialPopulation(): void
    {
        if (! SpecialBcs::active()) {
            return;
        }
        if (! self::ready() || \App\Models\VivaResult::query()->whereNotIn('registration_id', self::query()->select('registration_id'))->exists()) {
            throw new RuntimeException('Special Viva contains candidates outside the current finalized Preliminary PASS list. Review the Viva mapping and board data.');
        }
    }
}
