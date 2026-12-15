<?php

use App\Http\Controllers\ChoiceOptimizationController;
use App\Http\Controllers\ChoiceOptimizationGoogleFormController;
use App\Http\Controllers\ManualAllocationChoiceAdjustmentController;
use App\Http\Middleware\ConfigureExaminationConnection;
use App\Http\Middleware\EnsureExaminationSelected;
use Illuminate\Support\Facades\Route;

Route::middleware([EnsureExaminationSelected::class, ConfigureExaminationConnection::class])
    ->prefix('choice-optimization')
    ->name('choice-optimization.')
    ->group(function (): void {
        Route::get('/', [ChoiceOptimizationController::class, 'index'])->name('index');
        Route::post('/setting', [ChoiceOptimizationController::class, 'updateSetting'])->name('setting.update');

        Route::get('/final-allocation-ready-choice', [ManualAllocationChoiceAdjustmentController::class, 'finalIndex'])->name('final-allocation-ready-choice.index');
        Route::get('/final-allocation-ready-choice/{registrationId}', [ManualAllocationChoiceAdjustmentController::class, 'finalShow'])->name('final-allocation-ready-choice.show');

        Route::get('/manual-adjustment', [ManualAllocationChoiceAdjustmentController::class, 'index'])->name('manual-adjustment.index');
        Route::get('/manual-adjustment/{registrationId}', [ManualAllocationChoiceAdjustmentController::class, 'show'])->name('manual-adjustment.show');
        Route::post('/manual-adjustment/{registrationId}/{choiceCode}/exclude', [ManualAllocationChoiceAdjustmentController::class, 'exclude'])->name('manual-adjustment.exclude');
        Route::post('/manual-adjustment/{registrationId}/{choiceCode}/restore', [ManualAllocationChoiceAdjustmentController::class, 'restore'])->name('manual-adjustment.restore');

        Route::post('/google-form/decision', [ChoiceOptimizationGoogleFormController::class, 'decision'])->name('google-form.decision');
        Route::post('/google-form/upload', [ChoiceOptimizationGoogleFormController::class, 'upload'])->name('google-form.upload');
        Route::get('/google-form/{batch}', [ChoiceOptimizationGoogleFormController::class, 'show'])->name('google-form.show');
        Route::get('/google-form/{batch}/status', [ChoiceOptimizationGoogleFormController::class, 'status'])->name('google-form.status');
        Route::post('/google-form/{batch}/validate', [ChoiceOptimizationGoogleFormController::class, 'validateBatch'])->name('google-form.validate');
        Route::post('/google-form/{batch}/merge-valid', [ChoiceOptimizationGoogleFormController::class, 'mergeValid'])->name('google-form.merge-valid');
        Route::get('/google-form/{batch}/invalid-rows', [ChoiceOptimizationGoogleFormController::class, 'invalidRows'])->name('google-form.invalid-rows');

        Route::post('/historical-choices/process', [ChoiceOptimizationController::class, 'queueHistoricalChoiceOptimization'])->name('historical-choices.process');
        Route::get('/historical-choices', [ChoiceOptimizationController::class, 'historicalChoices'])->name('historical-choices.index');
        Route::get('/historical-choices/status', [ChoiceOptimizationController::class, 'historicalChoiceStatus'])->name('historical-choices.status');
        Route::get('/historical-choices/{choice}', [ChoiceOptimizationController::class, 'historicalChoiceShow'])->name('historical-choices.show');
        Route::post('/historical-choices/finalize', [ChoiceOptimizationController::class, 'finalizeHistoricalChoices'])->name('historical-choices.finalize');

        Route::post('/historical/pull', [ChoiceOptimizationController::class, 'pullHistorical'])->name('historical.pull');
        Route::post('/historical/source-usage', [ChoiceOptimizationController::class, 'updateHistoricalSourceUsage'])->name('historical.source-usage');
        Route::get('/historical/export/matches.xlsx', [ChoiceOptimizationController::class, 'exportHistoricalMatchesXlsx'])->name('historical.export.matches.xlsx');
        Route::get('/historical/export/matches.dbf', [ChoiceOptimizationController::class, 'exportHistoricalMatchesDbf'])->name('historical.export.matches.dbf');
        Route::get('/historical/{source}', [ChoiceOptimizationController::class, 'showHistorical'])->name('historical.show');
        Route::get('/historical/{source}/status', [ChoiceOptimizationController::class, 'historicalStatus'])->name('historical.status');
        Route::get('/historical/{source}/matches/{match}', [ChoiceOptimizationController::class, 'showHistoricalMatch'])->name('historical.matches.show');
        Route::post('/historical/{source}/matches/{match}/resolve', [ChoiceOptimizationController::class, 'resolveHistoricalMatch'])->name('historical.matches.resolve');

        Route::get('/omr/template', [ChoiceOptimizationController::class, 'omrTemplate'])->name('omr.template');
        Route::post('/secondary-choice/decision', [ChoiceOptimizationController::class, 'updateSecondaryChoiceDecision'])->name('secondary-choice.decision');
        Route::post('/omr/upload', [ChoiceOptimizationController::class, 'uploadOmr'])->name('omr.upload');
        Route::get('/omr/{batch}', [ChoiceOptimizationController::class, 'showOmr'])->name('omr.show');
        Route::get('/omr/{batch}/row/{row}', [ChoiceOptimizationController::class, 'showOmrRow'])->name('omr.row.show');
        Route::get('/omr/{batch}/status', [ChoiceOptimizationController::class, 'omrStatus'])->name('omr.status');
        Route::post('/omr/{batch}/validate', [ChoiceOptimizationController::class, 'validateOmr'])->name('omr.validate');
        Route::post('/omr/{batch}/revalidate', [ChoiceOptimizationController::class, 'revalidateOmr'])->name('omr.revalidate');
        Route::post('/omr/{batch}/approve', [ChoiceOptimizationController::class, 'approveOmr'])->name('omr.approve');
        Route::post('/omr-row/{row}/resolve-registration', [ChoiceOptimizationController::class, 'resolveOmrRegistration'])->name('omr.resolve-registration');
        Route::post('/omr-row/{row}/resolve-decision', [ChoiceOptimizationController::class, 'resolveOmrDecision'])->name('omr.resolve-decision');
    });
