<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('examinations', fn (Blueprint $table) => $table->json('special_bcs_settings')->nullable());
    }

    public function down(): void
    {
        Schema::table('examinations', fn (Blueprint $table) => $table->dropColumn('special_bcs_settings'));
    }
};
