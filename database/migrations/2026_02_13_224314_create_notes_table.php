<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->text('link')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('is_favorite')->default(false);
            $table->timestamp('created_at')->useCurrent()->nullable(false)->default(now());
            $table->timestamp('updated_at')->useCurrent()->nullable(false)->default(now());
            $table->timestamp('deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
