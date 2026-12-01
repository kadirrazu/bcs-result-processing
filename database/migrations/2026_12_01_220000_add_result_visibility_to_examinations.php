<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('examinations', function (Blueprint $table): void {
            $table->boolean('written_final_decoded')->default(false);
            $table->boolean('cadre_disposition_decoded')->default(false);
        });

        DB::table('examinations')->update([
            'written_final_decoded' => true,
            'cadre_disposition_decoded' => true,
        ]);
    }

    public function down(): void
    {
        Schema::table('examinations', function (Blueprint $table): void {
            $table->dropColumn(['written_final_decoded', 'cadre_disposition_decoded']);
        });
    }
};
