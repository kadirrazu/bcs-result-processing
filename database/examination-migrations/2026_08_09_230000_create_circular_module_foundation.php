<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up():void
    {
        $s=Schema::connection('exam');
        if(! $s->hasTable('circular_processing_states'))$s->create('circular_processing_states', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->string('status', 40)->default('not_started')->index();
            $t->unsignedInteger('current_version')->default(0);
            $t->unsignedInteger('approved_version')->nullable();
            $t->unsignedInteger('confirmed_version')->nullable();
            $t->unsignedInteger('finalized_version')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->unsignedBigInteger('confirmed_by')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->text('confirmation_notes')->nullable();
            $t->unsignedBigInteger('finalized_by')->nullable();
            $t->timestamp('finalized_at')->nullable();
            $t->boolean('is_stale')->default(false)->index();
            $t->text('stale_reason')->nullable();
            $t->json('summary')->nullable();
            $t->timestamps();
        });
        if(! $s->hasTable('circular_entries'))$s->create('circular_entries', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('cadre_serial');
            $t->unsignedSmallInteger('sub_serial')->nullable();
            $t->unsignedInteger('cadre_code')->index();
            $t->unsignedInteger('sub_cadre_code')->nullable()->index();
            $t->unsignedInteger('effective_code')->unique();
            $t->string('cadre_type', 2)->index();
            $t->unsignedInteger('post_count');
            $t->string('status', 20)->default('active')->index();
            $t->text('note')->nullable();
            $t->unsignedInteger('version')->default(1)->index();
            $t->timestamps();
            $t->index(['cadre_serial', 'sub_serial']);
        });
        if(! $s->hasTable('circular_entry_bachelor_subjects'))$s->create('circular_entry_bachelor_subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('circular_entry_id')->constrained('circular_entries')->cascadeOnDelete();
            $t->unsignedInteger('subject_code');
            $t->unique(['circular_entry_id', 'subject_code'], 'circ_entry_bsub_unique');
            $t->index('subject_code');
        });
        if(! $s->hasTable('circular_entry_prs'))$s->create('circular_entry_prs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('circular_entry_id')->constrained('circular_entries')->cascadeOnDelete();
            $t->string('prs_code', 20);
            $t->unique(['circular_entry_id', 'prs_code'], 'circ_entry_prs_unique');
            $t->index('prs_code');
        });
        if(! $s->hasTable('circular_processing_audits'))$s->create('circular_processing_audits', function (Blueprint $t) {
            $t->id();
            $t->string('action', 80)->index();
            $t->unsignedBigInteger('actor_id')->nullable()->index();
            $t->string('actor_name')->nullable();
            $t->text('reason')->nullable();
            $t->json('changed_fields')->nullable();
            $t->json('before_snapshot')->nullable();
            $t->json('after_snapshot')->nullable();
            $t->json('summary')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }
    public function down():void
    {
        $s=Schema::connection('exam');
        $s->dropIfExists('circular_processing_audits');
        $s->dropIfExists('circular_entry_prs');
        $s->dropIfExists('circular_entry_bachelor_subjects');
        $s->dropIfExists('circular_entries');
        $s->dropIfExists('circular_processing_states');
    }
};
