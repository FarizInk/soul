<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_links', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 64)->unique();
            $table->text('destination_url');
            $table->string('title')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('clicks_count')->default(0);
            $table->timestamp('last_clicked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('short_link_clicks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('short_link_id')->constrained('short_links')->cascadeOnDelete();
            $table->timestamp('clicked_at');
            $table->string('referrer_host')->nullable();
            $table->text('referrer_url')->nullable();
            $table->char('country', 2)->nullable();
            $table->string('device_type', 16)->default('unknown');
            $table->string('browser', 32)->nullable();
            $table->string('os', 32)->nullable();
            $table->boolean('is_bot')->default(false);
            $table->string('visitor_hash', 64);
            $table->text('query_string')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['short_link_id', 'clicked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('short_link_clicks');
        Schema::dropIfExists('short_links');
    }
};
