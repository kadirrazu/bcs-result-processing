<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decode_credentials', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('email');
            $table->string('username', 100)->unique();
            $table->string('password');
            $table->string('role', 30);
            $table->timestamps();
        });

        Schema::create('decode_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('examination_id')->constrained();
            $table->foreignId('actor_id')->constrained('users');
            $table->string('module', 30);
            $table->boolean('from_decoded');
            $table->boolean('to_decoded');
            $table->string('combination', 24);
            $table->json('credential_accounts');
            $table->timestamp('created_at');
            $table->index(['examination_id', 'module', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decode_audits');
        Schema::dropIfExists('decode_credentials');
    }
};
