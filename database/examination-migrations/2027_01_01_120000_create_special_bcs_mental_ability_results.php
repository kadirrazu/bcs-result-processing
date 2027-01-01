<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('exam');
        foreach (['viva_candidate_mappings', 'viva_results', 'tabulation_results'] as $name) {
            $schema->table($name, fn (Blueprint $table) => $table->unsignedBigInteger('written_result_id')->nullable()->change());
        }

        $schema->create('special_bcs_mental_ability_results', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('preliminary_finalization_run_id');
            $table->unsignedBigInteger('registration_id');
            $table->decimal('mark', 7, 2)->nullable();
            $table->unsignedBigInteger('recorded_by');
            $table->timestamps();
            $table->unique(['preliminary_finalization_run_id', 'registration_id'], 'special_bcs_mental_run_candidate_unique');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('exam');
        foreach (['viva_candidate_mappings', 'viva_results', 'tabulation_results'] as $name) {
            if (\Illuminate\Support\Facades\DB::connection('exam')->table($name)->whereNull('written_result_id')->exists()) {
                throw new RuntimeException('An examination with Special BCS Viva or Tabulation data cannot roll back this migration.');
            }
            $schema->table($name, fn (Blueprint $table) => $table->unsignedBigInteger('written_result_id')->nullable(false)->change());
        }
        $schema->dropIfExists('special_bcs_mental_ability_results');
    }
};
