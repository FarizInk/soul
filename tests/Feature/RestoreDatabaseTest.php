<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function makeRestoreZip(string $sqlContent, string $zipPath): string
{
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('db-dumps/dump.sql', $sqlContent);
    $zip->close();

    return $zipPath;
}

it('restores a sqlite-native sql dump from a zip via db:restore --path', function () {
    // Create a row to dump
    $user = User::factory()->create(['email' => 'native-restore@test.com']);
    expect($user)->toBeInstanceOf(User::class);

    // Build a SQLite-native INSERT dump from the row (columns derived from the
    // actual schema so the dump always matches the users table)
    $pdo = DB::connection()->getPdo();
    $row = (array) DB::table('users')->where('email', 'native-restore@test.com')->first();
    $cols = implode(',', array_keys($row));
    $vals = [];
    foreach ($row as $value) {
        $vals[] = $value === null ? 'NULL' : $pdo->quote((string) $value);
    }
    $sql = "INSERT INTO users ($cols) VALUES (".implode(',', $vals).");\n";

    $zipPath = storage_path('app/test-native-restore.zip');
    makeRestoreZip($sql, $zipPath);

    // Wipe users
    DB::table('users')->delete();
    expect(User::where('email', 'native-restore@test.com')->exists())->toBeFalse();

    // Restore (explicit local disk: the test environment inherits BACKUP_DISK=s3 from .env)
    $exit = Artisan::call('db:restore', [
        'backup' => 'unused',
        '--path' => $zipPath,
        '--disk' => 'local',
        '--no-interaction' => true,
    ]);

    expect($exit)->toBe(0);
    expect(User::where('email', 'native-restore@test.com')->exists())->toBeTrue();

    @unlink($zipPath);
});

it('does not reference the mysql CLI or docker exec in importSql', function () {
    $source = file_get_contents(app_path('Console/Commands/RestoreDatabase.php'));
    expect($source)->not->toContain('docker exec')
        ->and($source)->not->toContain('mysql -u')
        ->and($source)->not->toContain('getMysqlContainerName');
});

it('restores a legacy mysql dump zip end-to-end via db:restore', function () {
    $mysqlDump = <<<'SQL'
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` longtext NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT '0',
  `role` varchar(255) NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
LOCK TABLES `users` WRITE;
INSERT INTO `users` VALUES (1,'Legacy User','legacy@mysql.dump','hashed',0,'user','2026-01-01 00:00:00','2026-01-01 00:00:00');
UNLOCK TABLES;
SQL;

    $zipPath = storage_path('app/test-mysql-restore.zip');
    makeRestoreZip($mysqlDump, $zipPath);

    // Wipe users
    DB::table('users')->delete();

    $exit = Artisan::call('db:restore', [
        'backup' => 'unused',
        '--path' => $zipPath,
        // Explicit local disk: the test environment inherits BACKUP_DISK=s3 from .env
        '--disk' => 'local',
        '--no-interaction' => true,
    ]);

    expect($exit)->toBe(0);
    expect(DB::table('users')->where('email', 'legacy@mysql.dump')->exists())->toBeTrue();

    @unlink($zipPath);
});

it('does not switch the sqlite journal mode during import', function () {
    // Switching journal_mode requires an exclusive lock: with Octane and the
    // queue worker holding the WAL database open, it throws "database is
    // locked" and the production restore always fails. The import is verified
    // to work under WAL, so journal_mode must never be touched here.
    $source = file_get_contents(app_path('Console/Commands/RestoreDatabase.php'));
    expect($source)->not->toContain('journal_mode');
});

it('restores a legacy mysql dump with escaped string literals end-to-end via db:restore', function () {
    // Bytes mysqldump would emit: tokenable_type App\Models\User has every
    // backslash doubled, and JSON quotes are escaped (\" inside the dump)
    $tokenableType = 'App\\\\Models\\\\User';
    $storedAbilities = json_encode(['note:view']);
    $dumpAbilities = str_replace(['\\', '"', "'"], ['\\\\', '\\"', "\\'"], $storedAbilities);

    $mysqlDump = <<<SQL
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `abilities` text NOT NULL,
  `last_used_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
LOCK TABLES `personal_access_tokens` WRITE;
INSERT INTO `personal_access_tokens` VALUES (1,'$tokenableType','$dumpAbilities',NULL);
UNLOCK TABLES;
SQL;

    $zipPath = storage_path('app/test-mysql-escaped-restore.zip');
    makeRestoreZip($mysqlDump, $zipPath);

    $exit = Artisan::call('db:restore', [
        'backup' => 'unused',
        '--path' => $zipPath,
        '--disk' => 'local',
        '--no-interaction' => true,
    ]);

    expect($exit)->toBe(0);

    $token = DB::table('personal_access_tokens')->where('id', 1)->first();
    // Single backslashes (App\Models\User), not the doubled dump bytes
    expect($token->tokenable_type)->toBe('App\\Models\\User')
        ->and(json_decode($token->abilities, true))->toBe(['note:view']);

    @unlink($zipPath);
});

it('restores a full sqlite .dump (own transaction, existing tables) over the live database', function () {
    // spatie/laravel-backup dumps SQLite with `.dump`: the file opens its own
    // transaction and recreates every table with CREATE TABLE IF NOT EXISTS,
    // so restoring over a populated database must replace those tables.
    $kept = User::factory()->create(['email' => 'from-backup@test.com']);
    $pdo = DB::connection()->getPdo();
    $schema = DB::selectOne("select sql from sqlite_master where type = 'table' and name = 'users'")->sql;
    $schema = preg_replace('/^CREATE TABLE/i', 'CREATE TABLE IF NOT EXISTS', $schema);
    $row = (array) DB::table('users')->where('id', $kept->id)->first();
    $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
    $sql = "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n{$schema};\nINSERT INTO users VALUES(".implode(',', $vals).");\nCOMMIT;\n";

    // The live row with the same id changed after the backup was taken
    DB::table('users')->where('id', $kept->id)->update(['email' => 'changed-later@test.com']);
    User::factory()->create(['email' => 'created-after-backup@test.com']);

    $zipPath = storage_path('app/test-full-dump-restore.zip');
    makeRestoreZip($sql, $zipPath);

    $exit = Artisan::call('db:restore', [
        'backup' => 'unused',
        '--path' => $zipPath,
        '--disk' => 'local',
        '--no-interaction' => true,
    ]);

    expect($exit)->toBe(0, Artisan::output())
        ->and(DB::table('users')->pluck('email')->all())->toBe(['from-backup@test.com']);

    @unlink($zipPath);
});

it('leaves the database untouched when the dump fails part-way', function () {
    User::factory()->create(['email' => 'survivor@test.com']);
    $schema = DB::selectOne("select sql from sqlite_master where type = 'table' and name = 'users'")->sql;
    $sql = "BEGIN TRANSACTION;\n".preg_replace('/^CREATE TABLE/i', 'CREATE TABLE IF NOT EXISTS', $schema).";\nINSERT INTO nope VALUES(1);\nCOMMIT;\n";

    $zipPath = storage_path('app/test-broken-dump-restore.zip');
    makeRestoreZip($sql, $zipPath);

    $exit = Artisan::call('db:restore', ['backup' => 'unused', '--path' => $zipPath, '--disk' => 'local', '--no-interaction' => true]);

    expect($exit)->toBe(1)
        ->and(DB::table('users')->where('email', 'survivor@test.com')->exists())->toBeTrue();

    @unlink($zipPath);
});

it('streams statements without splitting inside literals or trigger bodies', function () {
    $sql = <<<'SQL'
PRAGMA foreign_keys=OFF;
BEGIN TRANSACTION;
CREATE TABLE IF NOT EXISTS "restore_probe" ("id" INTEGER PRIMARY KEY, "body" TEXT, "log" TEXT);
INSERT INTO restore_probe VALUES(1,'semi; colon;
next line; it''s "quoted"','');
INSERT INTO "restore_probe" VALUES(2,'plain','');
CREATE TRIGGER restore_probe_log AFTER UPDATE ON restore_probe BEGIN
  UPDATE restore_probe SET log = 'touched;' WHERE id = NEW.id;
END;
COMMIT;
SQL;

    $zipPath = storage_path('app/test-streaming-restore.zip');
    makeRestoreZip($sql, $zipPath);

    $exit = Artisan::call('db:restore', ['backup' => 'unused', '--path' => $zipPath, '--disk' => 'local', '--no-interaction' => true]);

    expect($exit)->toBe(0, Artisan::output())
        ->and(DB::table('restore_probe')->where('id', 1)->value('body'))->toBe("semi; colon;\nnext line; it's \"quoted\"")
        ->and(DB::table('restore_probe')->count())->toBe(2);

    DB::table('restore_probe')->where('id', 2)->update(['body' => 'x']);
    expect(DB::table('restore_probe')->where('id', 2)->value('log'))->toBe('touched;');

    @unlink($zipPath);
});

it('keeps live runtime tables of a sqlite dump with --skip-runtime-tables', function () {
    DB::table('sessions')->insert(['id' => 'live-session', 'payload' => 'x', 'last_activity' => time()]);
    $user = User::factory()->create(['email' => 'restored@test.com']);
    $pdo = DB::connection()->getPdo();
    $dumpOf = function (string $table, string $where) use ($pdo) {
        $schema = preg_replace('/^CREATE TABLE/i', 'CREATE TABLE IF NOT EXISTS', DB::selectOne("select sql from sqlite_master where type = 'table' and name = ?", [$table])->sql);
        $rows = DB::select("select * from {$table} where {$where}");
        $inserts = array_map(fn ($r) => "INSERT INTO {$table} VALUES(".implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values((array) $r))).');', $rows);

        return $schema.";\n".implode("\n", $inserts)."\n";
    };
    DB::table('sessions')->insert(['id' => 'backup-session', 'payload' => 'y', 'last_activity' => time()]);
    $sql = "BEGIN TRANSACTION;\n".$dumpOf('users', "id = '{$user->id}'").$dumpOf('sessions', "id = 'backup-session'")
        ."CREATE INDEX sessions_probe_index on sessions (last_activity);\nCOMMIT;\n";
    DB::table('sessions')->where('id', 'backup-session')->delete();

    $zipPath = storage_path('app/test-skip-runtime-restore.zip');
    makeRestoreZip($sql, $zipPath);

    $exit = Artisan::call('db:restore', ['backup' => 'unused', '--path' => $zipPath, '--disk' => 'local', '--skip-runtime-tables' => true, '--no-interaction' => true]);

    expect($exit)->toBe(0, Artisan::output())
        ->and(DB::table('sessions')->pluck('id')->all())->toBe(['live-session'])
        ->and(DB::table('users')->pluck('email')->all())->toBe(['restored@test.com']);

    @unlink($zipPath);
});
