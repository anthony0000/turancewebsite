<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('company', 150)->nullable();
            $table->string('email', 191)->nullable()->index();
            $table->string('phone', 50)->nullable();
            $table->string('source', 30)->default('website');
            $table->string('service', 150)->nullable();
            $table->string('stage', 20)->default('new')->index();
            $table->decimal('value', 14, 2)->nullable();
            $table->date('next_follow_up_on')->nullable()->index();
            $table->text('summary')->nullable();
            $table->string('lost_reason', 255)->nullable();
            $table->foreignId('contact_message_id')->nullable()->unique()->constrained('contact_messages')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('lead_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20)->default('note');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_notes');
        Schema::dropIfExists('leads');
    }
};
