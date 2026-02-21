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
        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamp('date')->nullable(false);
            $table->timestamp('end_date')->nullable();
            $table->string('every')->nullable(); // daily, weekly, monthly, yearly, weekdays, weekends
            $table->timestamp('reminder_at')->nullable();
            $table->string('reminder_type')->nullable(); // email, push, notification
            $table->string('location')->nullable();
            $table->boolean('is_all_day')->default(false);
            $table->string('priority')->default('normal'); // low, normal, high, urgent
            $table->string('status')->default('upcoming'); // upcoming, ongoing, completed, cancelled
            $table->string('color')->nullable();
            $table->timestamp('created_at')->useCurrent()->nullable(false);
            $table->timestamp('updated_at')->useCurrent()->nullable(false);
            $table->timestamp('deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
