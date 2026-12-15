<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('exam')->table('choice_optimization_settings', function (Blueprint $table): void {
            $table->boolean('secondary_choice_enabled')->default(true);
            $table->json('last_run_components')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('exam')->table('choice_optimization_settings', function (Blueprint $table): void {
            $table->dropColumn(['secondary_choice_enabled', 'last_run_components']);
        });
    }
};
