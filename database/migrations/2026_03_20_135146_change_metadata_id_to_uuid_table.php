<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Skip on SQLite (test env) — raw MySQL-specific DDL is not portable.
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        // Step 1: Create a new metadata table with UUID structure
        DB::statement('
            CREATE TABLE metadata_new (
                id CHAR(36) NOT NULL,
                name VARCHAR(255) NOT NULL,
                data TEXT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');

        // Step 2: Copy data from old table to new table with new UUIDs
        $oldRecords = DB::table('metadata')->get();
        $idMap = [];

        foreach ($oldRecords as $record) {
            $newUuid = Str::uuid()->toString();
            $idMap[$record->id] = $newUuid;

            DB::table('metadata_new')->insert([
                'id' => $newUuid,
                'name' => $record->name,
                'data' => $record->data,
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ]);
        }

        // Step 3: Update files table with new UUIDs
        foreach ($idMap as $oldId => $newUuid) {
            DB::table('files')
                ->where('related_type', 'metadata')
                ->where('related_id', (string) $oldId)
                ->update(['related_id' => $newUuid]);
        }

        // Step 4: Drop old table and rename new table
        DB::statement('DROP TABLE metadata');
        DB::statement('RENAME TABLE metadata_new TO metadata');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new Exception('This migration cannot be rolled back. Please restore from backup if needed.');
    }
};
