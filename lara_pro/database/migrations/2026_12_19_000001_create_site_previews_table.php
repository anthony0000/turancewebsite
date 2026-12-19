<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_previews', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('client_name')->nullable();
            $table->string('token_hash', 64)->unique();
            $table->text('share_token');
            $table->string('storage_prefix')->nullable();
            $table->foreignId('proposal_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('max_views');
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_previews');
    }
};
