<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $schema = Schema::connection('exam');
        $schema->create('merit_ranking_settings', function (Blueprint $table): void {
            $table->string('scope', 16)->primary();
            $table->json('configuration');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        $schema->create('non_cadre_merit_settings', function (Blueprint $table): void {
            $table->string('scope', 16)->primary();
            $table->json('configuration');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        $schema->table('merit_processing_runs', function (Blueprint $table): void {
            $table->json('ranking_rules')->nullable();
        });
        $schema->table('non_cadre_allocation_runs', function (Blueprint $table): void {
            $table->json('merit_snapshot')->nullable();
        });
        $schema->create('non_cadre_merit_ranks', function (Blueprint $table): void {
            $table->unsignedBigInteger('allocation_run_id');
            $table->unsignedBigInteger('registration_id');
            $table->unsignedInteger('position');
            $table->unsignedInteger('tie_group')->nullable();
            $table->boolean('historical_excluded');
            $table->primary(['allocation_run_id', 'registration_id']);
            $table->unique(['allocation_run_id', 'position'], 'nc_merit_run_position_uq');
            $table->foreign('allocation_run_id', 'nc_merit_run_fk')
                ->references('id')->on('non_cadre_allocation_runs')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('exam');
        $schema->dropIfExists('non_cadre_merit_ranks');
        $schema->table('non_cadre_allocation_runs', fn (Blueprint $table) => $table->dropColumn('merit_snapshot'));
        $schema->table('merit_processing_runs', fn (Blueprint $table) => $table->dropColumn('ranking_rules'));
        $schema->dropIfExists('non_cadre_merit_settings');
        $schema->dropIfExists('merit_ranking_settings');
    }
};
