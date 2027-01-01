<?php

use App\Http\Controllers\SpecialBcsMentalAbilityController;
use App\Http\Middleware\ConfigureExaminationConnection;
use App\Http\Middleware\EnsureExaminationSelected;
use Illuminate\Support\Facades\Route;

Route::middleware([EnsureExaminationSelected::class, ConfigureExaminationConnection::class])
    ->prefix('special-bcs')->name('special-bcs.')->group(function (): void {
        Route::get('/mental-ability', [SpecialBcsMentalAbilityController::class, 'show'])->name('mental-ability');
        Route::get('/mental-ability/template', [SpecialBcsMentalAbilityController::class, 'template'])->name('mental-ability.template');
        Route::post('/mental-ability', [SpecialBcsMentalAbilityController::class, 'store'])->name('mental-ability.store');
    });
