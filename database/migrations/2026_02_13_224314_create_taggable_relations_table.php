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
        Schema::create('taggable_relations', function (Blueprint $table) {
            $table->uuid('tag_id')->nullable(false);
            $table->string('related_type')->nullable(false); // note, event, document, etc.
            $table->uuid('related_id')->nullable(false);
            $table->timestamp('created_at')->useCurrent()->nullable(false);

            $table->primary(['tag_id', 'related_type', 'related_id']);
            $table->foreign('tag_id')->references('id')->on('tags')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taggable_relations');
    }
};
