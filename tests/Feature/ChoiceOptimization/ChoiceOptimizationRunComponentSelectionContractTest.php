<?php

namespace Tests\Feature\ChoiceOptimization;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ChoiceOptimizationRunComponentSelectionContractTest extends TestCase
{
    #[Test]
    public function run_ui_defaults_available_historical_sources_and_shows_mandatory_track_filter(): void
    {
        $view = file_get_contents(resource_path('views/choice-optimization/index.blade.php'));
        $this->assertStringContainsString('name="include_previous_bcs"', $view);
        $this->assertStringContainsString('@checked($previousBcsSelected)', $view);
        $this->assertStringContainsString('name="include_google_form"', $view);
        $this->assertStringContainsString('Latest valid Google Form dataset', $view);
        $this->assertStringContainsString('Written-track Filter — mandatory / runs last', $view);
    }

    #[Test]
    public function selected_historical_sources_are_consolidated_once_before_candidate_cutoff(): void
    {
        $service = file_get_contents(app_path('Services/ChoiceOptimization/ChoiceOptimizationHistoricalChoiceService.php'));
        $consolidated = file_get_contents(app_path('Services/ChoiceOptimization/ChoiceOptimizationConsolidatedHistoricalRecommendationService.php'));
        $this->assertStringContainsString('rebuild($includePreviousBcs, $includeGoogleForm, $previousBcsSourceIds, $googleFormBatchId)', $service);
        $this->assertStringContainsString("'source' => 'previous_bcs_repository'", $consolidated);
        $this->assertStringContainsString("'source' => 'google_form'", $consolidated);
        $this->assertStringContainsString('conflicts\' => 0', $consolidated);
    }

    #[Test]
    public function queued_run_freezes_exact_source_ids_and_google_form_batch(): void
    {
        $job = file_get_contents(app_path('Jobs/ProcessChoiceOptimizationHistoricalChoice.php'));
        $controller = file_get_contents(app_path('Http/Controllers/ChoiceOptimizationController.php'));
        $this->assertStringContainsString('public readonly array $previousBcsSourceIds = []', $job);
        $this->assertStringContainsString('public readonly ?int $googleFormBatchId = null', $job);
        $this->assertStringContainsString("'previous_bcs_source_ids' => \$previousBcsSourceIds", $controller);
        $this->assertStringContainsString("'google_form_batch_id' => \$googleFormBatchId", $controller);
    }

    #[Test]
    public function secondary_choice_selection_is_preserved_through_finalization(): void
    {
        $input = file_get_contents(app_path('Services/ChoiceOptimization/ChoiceOptimizationHistoricalInputService.php'));
        $optimization = file_get_contents(app_path('Services/ChoiceOptimization/ChoiceOptimizationHistoricalChoiceService.php'));
        $finalization = file_get_contents(app_path('Services/ChoiceOptimization/ChoiceOptimizationHistoricalChoiceFinalizationService.php'));
        $job = file_get_contents(app_path('Jobs/ProcessChoiceOptimizationHistoricalChoice.php'));
        $controller = file_get_contents(app_path('Http/Controllers/ChoiceOptimizationController.php'));
        $view = file_get_contents(resource_path('views/choice-optimization/index.blade.php'));

        $this->assertStringContainsString('type="hidden" name="include_secondary_choice" value="0"', $view);
        $this->assertStringContainsString('$includeSecondaryChoice = (bool) ($validatedRun[\'include_secondary_choice\'] ?? $sourceSettings->secondary_choice_enabled);', $controller);
        $this->assertStringContainsString('$historicalInput->assertReadyForOptimization($includeSecondaryChoice)', $controller);
        $this->assertStringContainsString("'last_run_components' => \$components", $controller);
        $this->assertStringContainsString('! $lockedSettings->secondary_choice_enabled', $controller);
        $this->assertStringContainsString('@checked($secondarySelected) @disabled(!$secondaryChoiceRunAvailable)', $view);
        $this->assertStringContainsString('@checked($googleFormSelected) @disabled(!$googleFormRunAvailable)', $view);
        $this->assertStringContainsString('$this->includeSecondaryChoice ?? true', $job);
        $this->assertStringContainsString('input->snapshot($includeSecondaryChoice)', $optimization);
        $this->assertStringContainsString('input->snapshot($includeSecondaryChoice)', $finalization);
        $this->assertStringContainsString("$" . "components['secondary_choice'] ?? true", $finalization);
        $this->assertStringContainsString('$includeSecondaryChoice ? (int) ChoiceOptimizationEffectiveChoice::query()->count() : 0', $input);
    }
}
