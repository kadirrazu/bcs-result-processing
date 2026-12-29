<?php

namespace Tests\Feature\NonCadre;

use PHPUnit\Framework\TestCase;

final class NonCadreAllocationHistoricalExclusionContractTest extends TestCase
{
    public function test_nc4_historical_exclusion_contract_is_present(): void
    {
        $root=dirname(__DIR__, 3);
        $service=file_get_contents($root.'/app/Services/NonCadre/Allocation/NonCadreAllocationService.php');
        $report=file_get_contents($root.'/app/Services/NonCadre/Reporting/NonCadreReportingService.php');
        $this->assertStringContainsString("where('historical_excluded', false)", $service);
        $this->assertStringContainsString('NO_PRIOR_CADRE_RECOMMENDATION_OR_DISQUALIFYING_EMPLOYMENT', $service);
        $this->assertStringContainsString('historical_exclusion_reason', $report);
        $this->assertStringContainsString('Previous BCS Positive', file_get_contents($root.'/resources/views/non-cadre/allocation/index.blade.php'));
        $this->assertStringContainsString('historical_exclusion_reason', file_get_contents($root.'/resources/views/non-cadre/reporting/common.blade.php'));
    }

    public function test_nc4_checks_included_previous_bcs_independently_and_blocks_conflicting_reports(): void
    {
        $root = dirname(__DIR__, 3);
        $service = file_get_contents($root.'/app/Services/NonCadre/Allocation/NonCadreAllocationService.php');
        $report = file_get_contents($root.'/app/Services/NonCadre/Reporting/NonCadreReportingService.php');

        self::assertStringContainsString("->where('match_status', 'matched')", $service);
        self::assertStringContainsString("'included_in_non_cadre'", $service);
        self::assertStringContainsString("->where('status', 'pulled')", $service);
        self::assertStringContainsString('historicalSourceIds($run)', $service);
        self::assertStringNotContainsString("['previous_bcs']", $service);
        self::assertStringContainsString("->where('overall_status', 'PASS')->select('registration_id')", $service);
        self::assertStringContainsString("historicalSnapshotHash(\$p['historical_source_ids'])", $service);
        self::assertStringContainsString("hasExcludedAllocation(\$run, 'non_cadre_allocation_phase2_results')", $service);
        self::assertStringContainsString("->hasExcludedFinalAllocation(\$run)", $report);
    }
}
