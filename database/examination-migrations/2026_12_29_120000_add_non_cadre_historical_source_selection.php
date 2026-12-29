<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('exam')->table('choice_optimization_historical_sources', function (Blueprint $table): void {
            $table->boolean('included_in_non_cadre')->default(false);
        });

        // Preserve the initial selection without tying future NC4 edits to Cadre.
        DB::connection('exam')->table('choice_optimization_historical_sources')
            ->where('included_in_optimization', true)
            ->update(['included_in_non_cadre' => true]);
    }

    public function down(): void
    {
        Schema::connection('exam')->table('choice_optimization_historical_sources', function (Blueprint $table): void {
            $table->dropColumn('included_in_non_cadre');
        });
    }
};
