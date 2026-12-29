<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('exam')->table('non_cadre_merit_ranks', function (Blueprint $table): void {
            $table->text('historical_exclusion_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('exam')->table('non_cadre_merit_ranks', function (Blueprint $table): void {
            $table->dropColumn('historical_exclusion_reason');
        });
    }
};
