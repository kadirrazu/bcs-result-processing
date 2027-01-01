<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('examinations', fn (Blueprint $table) => $table->boolean('non_cadre_enabled')->default(true));
    }

    public function down(): void
    {
        Schema::table('examinations', fn (Blueprint $table) => $table->dropColumn('non_cadre_enabled'));
    }
};
