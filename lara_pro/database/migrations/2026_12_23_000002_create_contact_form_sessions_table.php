<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per view of the contact form: where the visitor came from, how far they got,
 * where they stopped and which answers the form rejected. Never what they typed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_form_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('visitor_hash', 64)->nullable()->index();
            $table->string('landing_path', 500)->nullable();
            $table->string('referrer', 1000)->nullable();
            $table->string('entry_path', 500)->nullable();
            $table->string('utm_source', 150)->nullable();
            $table->string('utm_medium', 150)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('utm_content', 150)->nullable();
            $table->string('preselected_topic', 150)->nullable();
            $table->string('device', 20)->default('Unknown');
            $table->boolean('is_bot')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->unsignedTinyInteger('furthest_section')->default(0);
            $table->string('last_field', 40)->nullable();
            $table->json('fields_completed')->nullable();
            $table->json('error_counts')->nullable();
            $table->unsignedSmallInteger('submit_attempts')->default(0);
            $table->unsignedInteger('seconds_on_form')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('contact_message_id')->nullable()->unique()->constrained('contact_messages')->nullOnDelete();
            $table->timestamps();
            $table->index(['created_at', 'is_bot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_form_sessions');
    }
};
