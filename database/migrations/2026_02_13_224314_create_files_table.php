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
        Schema::create('files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('original_name')->nullable(false);
            $table->string('filename')->nullable(false);
            $table->string('mime_type')->nullable(false);
            $table->bigInteger('size')->nullable(false);
            $table->string('s3_key')->nullable(false);
            $table->string('s3_location')->nullable(false);
            $table->string('s3_bucket')->nullable(false);
            $table->string('s3_region')->nullable(false);
            $table->string('s3_etag')->nullable();
            $table->string('related_type')->nullable(false); // note, event, metadata
            $table->uuid('related_id')->nullable(false);
            $table->string('upload_source')->default('api');
            $table->text('metadata')->nullable();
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
        Schema::dropIfExists('files');
    }
};
