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
        Schema::create('metadata', function (Blueprint $table) {
            // UUID string PK — the Metadata model uses HasUuids ($incrementing=false,
            // keyType=string). Using id() (auto-increment integer) causes a
            // datatype mismatch on SQLite when a UUID string is inserted.
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->text('data');
            $table->timestamp('created_at')->useCurrent()->nullable(false);
            $table->timestamp('updated_at')->useCurrent()->nullable(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metadata');
    }
};
