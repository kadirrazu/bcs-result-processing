<?php

namespace Tests\Feature\Merit;

use App\Services\Merit\MeritRankingService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

final class MeritRankingContractTest extends TestCase
{
    public function test_common_and_nc_merit_use_their_own_criterion_order_and_tie_boundary(): void
    {
        $ranking = new MeritRankingService();
        $defaults = $this->ncRules();
        $rows = new Collection([
            $this->row(1, '1992-01-01', 500, 2015),
            $this->row(2, '1991-01-01', 495, 2014),
            $this->row(3, '1991-01-01', 495, 2013),
            $this->row(4, '1991-01-01', 495, 2013),
        ]);

        self::assertSame([1 => 1, 3 => 2, 4 => 3, 2 => 4], $ranking->rank($rows, 'common'));
        self::assertSame([3 => 1, 4 => 2, 2 => 3, 1 => 4], $ranking->rank($rows, 'nc', $defaults));
        self::assertSame([[2, 3, 4]], $this->groupIds($ranking->businessTieGroups($rows, 'common')));
        self::assertSame([[3, 4]], $this->groupIds($ranking->businessTieGroups($rows, 'nc', $defaults)));
    }

    public function test_gt_uses_general_written_score_when_grand_totals_match(): void
    {
        $row = $this->row(1, '1991-01-01', 500, 2014);
        $row->written_qualified_track = 'GT';
        $row->technical_merit_eligible = true;
        $row->technical_grand_total = $row->general_grand_total;
        $row->technical_written_total = 501;
        $ranking = new MeritRankingService();

        self::assertSame([550.0, 500.0], $ranking->applicableScores($row, 'common'));
        self::assertSame([550.0, 500.0], $ranking->applicableScores($row, 'nc'));
        self::assertSame([550.0, 501.0], $ranking->applicableScores($row, 'technical'));
    }

    public function test_cadre_ranking_is_technical_only_and_choice_independent(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3).'/app/Services/Merit/MeritGenerationService.php');
        self::assertStringNotContainsString('ChoiceValidationResult::query()', $source);
        self::assertStringContainsString('CircularEntry::query()', $source);
        self::assertStringContainsString("whereNotNull('technical_merit_position')", $source);
        self::assertStringContainsString('TECHNICAL_MERIT_AND_CIRCULAR_ELIGIBILITY', $source);
        self::assertStringContainsString('all_merit_tech', $source);
    }

    private function ncRules(): array
    {
        return ['criteria' => ['grand', 'age', 'written', 'preliminary', 'graduation'], 'fallback' => ['reg']];
    }

    private function groupIds(array $groups): array
    {
        return array_map(fn ($rows) => array_column($rows, 'id'), $groups);
    }

    private function row(int $id, string $birthDate, int $written, int $graduation): object
    {
        return (object) [
            'id' => $id,
            'reg' => (string) $id,
            'registration_id' => $id,
            'general_merit_eligible' => true,
            'technical_merit_eligible' => false,
            'written_qualified_track' => 'GG',
            'general_grand_total' => 550,
            'general_written_total' => $written,
            'preliminary_mark' => 125,
            'birth_date' => $birthDate,
            'graduation_year' => $graduation,
        ];
    }
}
