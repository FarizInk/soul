<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Count of SummarizeLinkJob runs that exhausted all retries for the note's
     * current link. notes:summarize-pending stops auto-retrying once it hits
     * the cap, so an unsummarizable link cannot flood failed_jobs forever.
     */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->unsignedTinyInteger('link_summarize_failures')->default(0)->after('link_summarize');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropColumn('link_summarize_failures');
        });
    }
};
