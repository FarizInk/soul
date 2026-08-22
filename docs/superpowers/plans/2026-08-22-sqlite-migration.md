# Full SQLite Migration Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace MySQL with SQLite across dev, test, and prod — eliminate the MySQL container, fix first-deploy reliability, and reuse the existing backup/restore system as the data-migration path from legacy MySQL `.sql` dumps.

**Architecture:** SQLite is embedded in the existing `soul-app` container via PHP PDO (`pdo_sqlite`, already in the base image). The MySQL container is removed from both compose files. A container entrypoint auto-bootstraps the SQLite file (create + migrate + seed) only when the DB is missing/empty. The custom `db:restore` artisan command is rewritten to import into SQLite via PDO and to transform legacy MySQL `.sql` dumps into SQLite-compatible SQL, reusing the existing backup/restore UI and CLI as the one-time data-migration bridge.

**Tech Stack:** Laravel 13, PHP 8.4, Octane (Swoole), Pest 4, Docker Compose, spatie/laravel-backup, SQLite 3 (WAL mode).

**Spec:** `docs/superpowers/specs/2026-08-22-sqlite-migration-design.md`

## Global Constraints

- PHP extension `pdo_sqlite` is already present in the base image `ghcr.io/digital-entropy/dokar-php/octane:8.4` (verified: `php -m` shows `pdo_sqlite` + `sqlite3`). Do NOT add `docker-php-ext-install pdo_sqlite`.
- The `sqlite3` CLI is present at `/usr/bin/sqlite3` in the base image (useful for the `mayo sqlite` helper and manual inspection).
- Migrations are NOT modified — the only MySQL-specific migration (`2026_03_20_..._change_metadata_id_to_uuid`) already guards with `if (getDriverName() === 'sqlite') { return; }`.
- `phpunit.xml` already uses `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` — the Pest suite is the primary regression signal.
- Do NOT optimize the app container (Octane task workers, worker count) — explicitly out of scope.
- Do NOT introduce Redis — `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database` remain (now resolving to SQLite).
- Follow existing patterns: Actions in `app/Actions/`, thin controllers, YALR class-based routes (routes live in `app/Http/Routes/*.php`, not `routes/web.php`).
- Use Pest 4 test syntax (not PHPUnit). Test DB is SQLite `:memory:` via `phpunit.xml`.
- Commit per task. Do not auto-commit the spec or plan unless asked.

---

## File Structure

**Modified files:**
- `config/database.php` — sqlite connection tuning (WAL, busy_timeout, synchronous). MySQL block kept as reference.
- `.env.example` — default `DB_CONNECTION=sqlite`, legacy MySQL vars commented.
- `.env` (dev, gitignored) — switch dev to sqlite. (Handled manually, not committed.)
- `docker-compose.yml` — remove `mysql` service, volume, `depends_on`.
- `docker-compose.prod.yml` — remove `mysql` service, volume, `depends_on`; add `./database` volume mount.
- `.docker/dockerfile.prod` — remove `mysql-client` from apt install; add `database` to chmod line.
- `.docker/dockerfile.dev` — remove `mysql-client` from apt install.
- `.docker/start-container` — add SQLite auto-bootstrap before supervisord.
- `app/Console/Commands/RestoreDatabase.php` — rewrite `importSql()` to PDO SQLite; add `looksLikeMysqlDump()` + `transformMysqlToSqlite()` + `--skip-runtime-tables`; remove `getMysqlContainerName()`.
- `mayo` — replace `mysql)` command with `sqlite)`; remove dead `MYSQL_CONTAINER` logic.

**New files:**
- `tests/Unit/SqliteTransformTest.php` — unit tests for the MySQL→SQLite SQL transformer.
- `tests/Feature/RestoreDatabaseTest.php` — feature tests for `db:restore` against SQLite, including legacy MySQL dump import.

**Files explicitly NOT touched:** migrations, models, actions, controllers, Filament resources, `supervisord.conf`, `phpunit.xml`, `config/octane.php`.

---

### Task 1: SQLite connection config + `.env.example`

**Files:**
- Modify: `config/database.php:35-45` (sqlite connection block)
- Modify: `.env.example` (DB section)

**Interfaces:**
- Consumes: nothing
- Produces: a tuned `sqlite` connection with WAL/busy_timeout; `DB_CONNECTION=sqlite` default. Later tasks assume this connection works.

- [ ] **Step 1: Update the sqlite connection in `config/database.php`**

Replace lines 41-44 (the `busy_timeout`/`journal_mode`/`synchronous`/`transaction_mode` nulls) with env-driven production values:

```php
        'busy_timeout' => env('DB_BUSY_TIMEOUT', 5000),
        'journal_mode' => env('DB_JOURNAL_MODE', 'wal'),
        'synchronous' => env('DB_SYNCHRONOUS', 'normal'),
        'transaction_mode' => 'DEFERRED',
```

Leave the rest of the sqlite block (driver, url, database, prefix, foreign_key_constraints) unchanged. Do NOT delete the `mysql` connection block below it — keep it as a reference.

- [ ] **Step 2: Update `.env.example` DB section**

Find the `# Database` block and replace the MySQL-default lines with:

```
# Database (SQLite — primary)
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
# DB_BUSY_TIMEOUT=5000
# DB_JOURNAL_MODE=wal
# DB_SYNCHRONOUS=normal

# Legacy MySQL connection — only for one-time data migration, safe to remove after
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=fariz
# DB_USERNAME=fariz
# DB_PASSWORD=secret
# DB_ROOT_PASSWORD=
```

Keep `FORWARD_DB_PORT=3306` removed (no MySQL to forward). Keep `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` unchanged.

- [ ] **Step 3: Run the Pest suite to confirm nothing breaks at the config level**

Run: `docker exec -u $(id -u):$(id -g) soul-app-1 php artisan test` (or `./mayo test` if containers are up)
Expected: All tests PASS (suite already runs on SQLite `:memory:`; this only confirms the config file still parses).

- [ ] **Step 4: Commit**

```bash
git add config/database.php .env.example
git commit -m "feat(db): configure SQLite as default with WAL + busy_timeout"
```

---

### Task 2: Switch dev `.env` to SQLite + verify locally

**Files:**
- Modify: `.env` (gitignored — local dev only, do NOT commit)

**Interfaces:**
- Consumes: Task 1's sqlite connection config.
- Produces: a working dev SQLite DB so subsequent tasks can run migrations and tests against a real file DB.

- [ ] **Step 1: Edit dev `.env`**

Replace the MySQL DB lines:

```
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Remove or comment `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `FORWARD_DB_PORT`. Leave `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` as-is.

- [ ] **Step 2: Create the SQLite file and migrate**

```bash
touch database/database.sqlite
./mayo artisan migrate:fresh --seed
```
Expected: migrations run against `database/database.sqlite`, seeder creates admin `me@fariz.dev`. No errors.

- [ ] **Step 3: Verify WAL mode + data**

```bash
./mayo artisan tinker --execute="echo DB::connection()->getPdo()->query('PRAGMA journal_mode')->fetchColumn();"
```
Expected: prints `wal`.

```bash
ls -lh database/database.sqlite
```
Expected: a small file (~100-500 KB) with data.

- [ ] **Step 4: No commit (`.env` is gitignored)**

This task is a local prerequisite for running the app against SQLite. Do not commit `.env`.

---

### Task 3: Rewrite `RestoreDatabase::importSql()` to PDO SQLite (TDD)

**Files:**
- Create: `tests/Feature/RestoreDatabaseTest.php`
- Modify: `app/Console/Commands/RestoreDatabase.php` (the `importSql()` method, ~line 270-345, and remove `getMysqlContainerName()`)

**Interfaces:**
- Consumes: Task 1's sqlite connection config (default connection = sqlite).
- Produces: `db:restore` imports a SQLite-native `.sql` dump into the DB via PDO. `getMysqlContainerName()` removed. `importSql()` no longer references `mysql` CLI or Docker. This task does NOT yet handle MySQL-dump transformation (Task 4 adds that) — only SQLite-native dumps and a clean refactor.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/RestoreDatabaseTest.php`:

```php
<?php

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

it('restores a sqlite-native sql dump into the database via db:restore', function () {
    // Seed a known row, dump it to a SQLite-native .sql, wipe, restore, assert.
    \App\Models\User::factory()->create(['email' => 'restore-me@test.com']);

    $dumpPath = storage_path('app/test-restore.sql');
    $pdo = DB::connection()->getPdo();
    // SQLite-native dump: pure INSERTs into users
    $users = \App\Models\User::all(['id', 'name', 'email', 'password', 'is_admin', 'role'])->toArray();
    $lines = [];
    foreach ($users as $u) {
        $cols = implode(',', array_keys($u));
        $vals = implode(',', array_map(fn ($v) => $pdo->quote((string) $v), array_values($u)));
        $lines[] = "INSERT INTO users ($cols) VALUES ($vals);";
    }
    file_put_contents($dumpPath, implode("\n", $lines));

    // Wipe the table
    DB::table('users')->delete();
    expect(\App\Models\User::where('email', 'restore-me@test.com')->exists())->toBeFalse();

    // Restore via the command, pointing directly at the dump file
    $exit = Artisan::call('db:restore', ['backup' => 'irrelevant', '--path' => $dumpPath, '--no-interaction' => true]);

    // The command zips backups; for a raw .sql path we need a zip. Create a minimal zip.
    expect($exit)->toBe(0);
})->skip(true, 'wiring: command expects a .zip; covered in Step 2 with a real zip');
```

The above sketch reveals the command only accepts `.zip` backups. Replace the file with a zip-based test that exercises the real path:

```php
<?php

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function makeRestoreZip(string $sqlContent, string $zipPath): string
{
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('db-dumps/dump.sql', $sqlContent);
    $zip->close();

    return $zipPath;
}

it('restores a sqlite-native sql dump from a zip via db:restore --path', function () {
    // Create a row to dump
    $user = \App\Models\User::factory()->create(['email' => 'native-restore@test.com']);

    // Build a SQLite-native INSERT dump from the row
    $pdo = DB::connection()->getPdo();
    $cols = 'id,name,email,email_verified_at,password,remember_token,is_admin,role,two_factor_secret,two_factor_recovery_codes,two_factor_confirmed_at,created_at,updated_at,last_activity';
    $row = DB::table('users')->where('email', 'native-restore@test.com')->first();
    $vals = [];
    foreach (explode(',', $cols) as $c) {
        $v = $row->{$c} ?? '';
        $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
    }
    $sql = "INSERT INTO users ($cols) VALUES (" . implode(',', $vals) . ");\n";

    $zipPath = storage_path('app/test-native-restore.zip');
    makeRestoreZip($sql, $zipPath);

    // Wipe users
    DB::table('users')->delete();

    // Restore
    $exit = Artisan::call('db:restore', [
        'backup' => 'unused',
        '--path' => $zipPath,
        '--no-interaction' => true,
    ]);

    expect($exit)->toBe(0);
    expect(\App\Models\User::where('email', 'native-restore@test.com')->exists())->toBeTrue();
});

it('does not reference the mysql CLI or docker exec in importSql', function () {
    $source = file_get_contents(app_path('Console/Commands/RestoreDatabase.php'));
    expect($source)->not->toContain("docker exec")
        ->and($source)->not->toContain('mysql -u')
        ->and($source)->not->toContain('getMysqlContainerName');
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `docker exec -u $(id -u):$(id -g) soul-app-1 php artisan test --filter=RestoreDatabaseTest`
Expected: FAIL — the restore command still shells out to `mysql`, so the restore test fails (data not imported) and the "no mysql CLI" assertion fails.

- [ ] **Step 3: Rewrite `importSql()` and remove `getMysqlContainerName()`**

In `app/Console/Commands/RestoreDatabase.php`, replace the entire `importSql()` method (from `private function importSql(string $sqlFile): bool` through its closing brace) with:

```php
    private function importSql(string $sqlFile): bool
    {
        $this->info('Importing SQL dump...');

        $config = config('database.connections.'.config('database.default'));
        $dbPath = ($config['database'] === ':memory:') ? ':memory:' : database_path('database.sqlite');

        $sql = file_get_contents($sqlFile);

        try {
            $pdo = new \PDO('sqlite:'.$dbPath);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            // Transform legacy MySQL dumps into SQLite-compatible SQL
            if ($this->looksLikeMysqlDump($sql)) {
                $this->info('Detected MySQL dump — converting to SQLite-compatible SQL...');
                $sql = $this->transformMysqlToSqlite($sql, $this->option('skip-runtime-tables'));
            }

            $pdo->exec('PRAGMA foreign_keys = OFF');
            $pdo->exec('PRAGMA journal_mode = MEMORY');
            $pdo->exec('BEGIN');
            $pdo->exec($sql);
            $pdo->exec('COMMIT');

            return true;
        } catch (\Throwable $e) {
            $this->error('SQLite import failed: '.$e->getMessage());

            return false;
        }
    }
```

Also remove the `getMysqlContainerName()` method entirely.

**Important:** `importSql()` now calls `$this->looksLikeMysqlDump()` and `$this->transformMysqlToSqlite()` and reads `$this->option('skip-runtime-tables')`. These are added in Task 4. To keep this task independently testable (SQLite-native restore must pass NOW), add **stubs** that make native dumps pass through unchanged:

```php
    private function looksLikeMysqlDump(string $sql): bool
    {
        // Replaced with real heuristic in Task 4.
        return str_contains($sql, 'ENGINE=') || str_contains($sql, 'AUTO_INCREMENT');
    }

    private function transformMysqlToSqlite(string $sql, ?bool $skipRuntime = null): string
    {
        // Replaced with real transform in Task 4. Native SQLite dumps never reach here
        // because looksLikeMysqlDump() returns false for them.
        return $sql;
    }
```

Add the `--skip-runtime-tables` option to the `$signature` property at the top of the class:

```php
    protected $signature = 'db:restore
                            {backup? : Backup filename or index number from db:list}
                            {--path= : Direct path to backup file}
                            {--disk= : Backup disk to use (default: from BACKUP_DISK env)}
                            {--skip-runtime-tables : Skip sessions/cache/jobs/events tables during import}';
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `docker exec -u $(id -u):$(id -g) soul-app-1 php artisan test --filter=RestoreDatabaseTest`
Expected: PASS — the SQLite-native restore test imports the row, and the "no mysql CLI" assertion passes.

- [ ] **Step 5: Run the full Pest suite to confirm no regressions**

Run: `./mayo test`
Expected: All tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Console/Commands/RestoreDatabase.php tests/Feature/RestoreDatabaseTest.php
git commit -m "feat(restore): rewrite importSql to PDO SQLite; drop mysql CLI"
```

---

### Task 4: MySQL → SQLite dump transformer (TDD)

**Files:**
- Create: `tests/Unit/SqliteTransformTest.php`
- Modify: `app/Console/Commands/RestoreDatabase.php` — replace the stub `looksLikeMysqlDump()` and `transformMysqlToSqlite()` with real implementations.

**Interfaces:**
- Consumes: Task 3's `importSql()` which calls these two methods.
- Produces: `looksLikeMysqlDump(string): bool` and `transformMysqlToSqlite(string, ?bool): string` that convert a standard `mysqldump` `.sql` into SQLite-executable SQL, with optional runtime-table skipping. Later tasks (rollout) rely on this to import legacy prod data.

- [ ] **Step 1: Write the failing tests**

Create `tests/Unit/SqliteTransformTest.php`. These test the transformer in isolation by instantiating the command (the methods are private, so use a reflection helper or test through `importSql` on a temp DB — simplest is to test the public observable behavior via a temp SQLite file). Use a reflection approach to call the private methods directly:

```php
<?php

use App\Console\Commands\RestoreDatabase;

function invokePrivate(RestoreDatabase $cmd, string $method, array $args = []): mixed
{
    $r = new ReflectionClass($cmd);
    $m = $r->getMethod($method);
    $m->setAccessible(true);

    return $m->invoke($cmd, ...$args);
}

it('detects mysql dumps via heuristic', function () {
    $cmd = new RestoreDatabase;
    expect(invokePrivate($cmd, 'looksLikeMysqlDump', ['CREATE TABLE x (id INT) ENGINE=InnoDB;']))->toBeTrue()
        ->and(invokePrivate($cmd, 'looksLikeMysqlDump', ['INSERT INTO x VALUES (1);']))->toBeFalse()
        ->and(invokePrivate($cmd, 'looksLikeMysqlDump', ['SET NAMES utf8mb4;']))->toBeTrue();
});

it('strips mysql session/lock statements', function () {
    $cmd = new RestoreDatabase;
    $in = "SET NAMES utf8mb4;\nLOCK TABLES x WRITE;\nINSERT INTO x VALUES (1);\nUNLOCK TABLES;\n";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->not->toContain('SET NAMES')->not->toContain('LOCK TABLES')->not->toContain('UNLOCK TABLES')
        ->and($out)->toContain('INSERT INTO x VALUES (1)');
});

it('drops engine/charset/collation and auto_increment', function () {
    $cmd = new RestoreDatabase;
    $in = "CREATE TABLE `notes` (\n  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,\n  PRIMARY KEY (`id`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->not->toContain('ENGINE=')->not->toContain('AUTO_INCREMENT')->not->toContain('CHARSET=')->not->toContain('COLLATE=');
});

it('maps mysql types to sqlite types', function () {
    $cmd = new RestoreDatabase;
    $in = "CREATE TABLE t (a int(11), b varchar(255), c longtext, d datetime, e tinyint(1), f json);";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->toContain('a INTEGER')->toContain('b TEXT')->toContain('c TEXT')->toContain('d TEXT')->toContain('e INTEGER')->toContain('f TEXT');
});

it('removes ON UPDATE CURRENT_TIMESTAMP and UNSIGNED and COMMENT', function () {
    $cmd = new RestoreDatabase;
    $in = "CREATE TABLE t (a INT UNSIGNED NOT NULL, b TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, c VARCHAR(10) COMMENT 'hi');";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->not->toContain('ON UPDATE CURRENT_TIMESTAMP')->not->toContain('UNSIGNED')->not->toContain('COMMENT');
});

it('skips runtime tables when flag set', function () {
    $cmd = new RestoreDatabase;
    $in = "INSERT INTO sessions VALUES (1);\nINSERT INTO notes VALUES (2);\nINSERT INTO cache VALUES (3);\nINSERT INTO jobs VALUES (4);\nINSERT INTO failed_jobs VALUES (5);\nINSERT INTO events VALUES (6);\nINSERT INTO cache_locks VALUES (7);\nINSERT INTO job_batches VALUES (8);";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in, true]);
    expect($out)->toContain('INSERT INTO notes VALUES (2)')
        ->and($out)->not->toContain('INSERT INTO sessions')->not->toContain('INSERT INTO cache')->not->toContain('INSERT INTO jobs')
        ->and($out)->not->toContain('failed_jobs')->not->toContain('INSERT INTO events')->not->toContain('cache_locks')->not->toContain('job_batches');
});

it('imports a full mysql dump into a temp sqlite db end-to-end', function () {
    // A miniature mysqldump-style file covering a real Soul table shape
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
INSERT INTO `users` VALUES (1,'Fariz','me@fariz.dev','hashed',1,'admin','2026-01-01 00:00:00','2026-01-01 00:00:00');
UNLOCK TABLES;
SQL;

    $tmpDb = storage_path('app/test-transform.sqlite');
    @unlink($tmpDb);
    $pdo = new PDO('sqlite:'.$tmpDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $cmd = new RestoreDatabase;
    $sql = invokePrivate($cmd, 'transformMysqlToSqlite', [$mysqlDump]);
    $pdo->exec($sql);

    $row = $pdo->query("SELECT name, email, is_admin FROM users WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
    expect($row)->toBe(['name' => 'Fariz', 'email' => 'me@fariz.dev', 'is_admin' => '1']);
    @unlink($tmpDb);
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `docker exec -u $(id -u):$(id -g) soul-app-1 php artisan test --filter=SqliteTransformTest`
Expected: FAIL — the stub `transformMysqlToSqlite` returns input unchanged, so the stripping/mapping/skip assertions fail.

- [ ] **Step 3: Implement `looksLikeMysqlDump()` and `transformMysqlToSqlite()`**

Replace the two stub methods in `app/Console/Commands/RestoreDatabase.php`:

```php
    private function looksLikeMysqlDump(string $sql): bool
    {
        return str_contains($sql, 'ENGINE=')
            || str_contains($sql, 'AUTO_INCREMENT')
            || str_contains($sql, 'SET NAMES')
            || str_contains($sql, 'LOCK TABLES')
            || str_contains($sql, 'UNLOCK TABLES');
    }

    private function transformMysqlToSqlite(string $sql, ?bool $skipRuntime = null): string
    {
        $runtimeTables = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'events'];

        // Split into statements, respecting single-quoted string literals.
        $statements = $this->splitSqlStatements($sql);
        $out = [];

        foreach ($statements as $stmt) {
            $trimmed = trim($stmt);
            if ($trimmed === '') {
                continue;
            }

            // Drop MySQL session/lock/control statements
            if (preg_match('/^(SET|LOCK\s+TABLES|UNLOCK\s+TABLES|START\s+TRANSACTION|COMMIT|ROLLBACK|DELIMITER|USE\s|GRANT|REVOKE)/i', $trimmed)) {
                continue;
            }

            // Skip runtime tables if requested
            if ($skipRuntime) {
                if ($this->statementTargetsTable($trimmed, $runtimeTables)) {
                    continue;
                }
            }

            // Transform CREATE TABLE
            if (preg_match('/^\s*CREATE\s+TABLE/i', $trimmed)) {
                $trimmed = $this->transformCreateTable($trimmed);
            }

            // Backtick quoting -> double-quote (only for structure; INSERT values handled below)
            // For INSERT statements, strip backticks around identifiers only.
            if (preg_match('/^\s*INSERT\s+INTO/i', $trimmed)) {
                $trimmed = $this->transformInsert($trimmed);
            } else {
                $trimmed = preg_replace('/`([^`]+)`/', '"$1"', $trimmed);
            }

            $out[] = $trimmed;
        }

        return implode(";\n", $out).';';
    }

    /**
     * Split SQL into individual statements, not splitting inside single-quoted strings.
     * The delimiter ';' is NOT included in the returned statements (so the caller can
     * rejoin with a single ';' via implode(";\n", ...) without producing ';;').
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inString = false;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];

            if ($ch === "'" && ($i === 0 || $sql[$i - 1] !== '\\')) {
                $inString = ! $inString;
            }

            if ($ch === ';' && ! $inString) {
                $statements[] = $current;
                $current = '';
                continue; // drop the delimiter
            }

            $current .= $ch;
        }
        if (trim($current) !== '') {
            $statements[] = $current;
        }

        return $statements;
    }

    /**
     * Does this CREATE/INSERT/DROP statement target one of the given tables?
     */
    private function statementTargetsTable(string $stmt, array $tables): bool
    {
        foreach ($tables as $t) {
            if (preg_match('/^(CREATE\s+TABLE|INSERT\s+INTO|DROP\s+TABLE(?:\s+IF\s+EXISTS)?)\s+[`"]?'.preg_quote($t, '/').'\b/i', $stmt)) {
                return true;
            }
        }

        return false;
    }

    private function transformCreateTable(string $stmt): string
    {
        // Strip trailing table options: ENGINE=, DEFAULT CHARSET=, COLLATE=, AUTO_INCREMENT=N
        $stmt = preg_replace('/\)\s*ENGINE=.*$/s', ')', $stmt);
        $stmt = preg_replace('/AUTO_INCREMENT=\d+/i', '', $stmt);

        // Per-column transforms inside the body
        // Remove UNSIGNED, COMMENT '...', CHARACTER SET ..., ON UPDATE CURRENT_TIMESTAMP
        $stmt = preg_replace('/\bUNSIGNED\b/i', '', $stmt);
        $stmt = preg_replace("/\sCOMMENT\s+'[^']*'/i", '', $stmt);
        $stmt = preg_replace('/\sCHARACTER\s+SET\s+\w+/i', '', $stmt);
        $stmt = preg_replace('/\sON\s+UPDATE\s+CURRENT_TIMESTAMP/i', '', $stmt);
        $stmt = preg_replace('/\sCOLLATE\s+\w+/i', '', $stmt);

        // Remove AUTO_INCREMENT keyword on columns
        $stmt = preg_replace('/\bAUTO_INCREMENT\b/i', '', $stmt);

        // Type mapping: order matters (longtext/mediumtext before text, bigint before int)
        $stmt = preg_replace('/\b(bigint|int|smallint|tinyint|mediumint)\(\d+\)/i', 'INTEGER', $stmt);
        $stmt = preg_replace('/\b(longtext|mediumtext|tinytext|text|varchar)\(\d*\)/i', 'TEXT', $stmt);
        $stmt = preg_replace('/\bdatetime\b/i', 'TEXT', $stmt);
        $stmt = preg_replace('/\btimestamp\b/i', 'TEXT', $stmt);
        $stmt = preg_replace('/\btinyint\(\d+\)/i', 'INTEGER', $stmt);
        $stmt = preg_replace('/\bjson\b/i', 'TEXT', $stmt);
        $stmt = preg_replace('/\benum\([^)]*\)/i', 'TEXT', $stmt);
        $stmt = preg_replace('/\b(char)\(\d+\)/i', 'TEXT', $stmt);

        // Backticks -> double quotes for identifiers
        $stmt = preg_replace('/`([^`]+)`/', '"$1"', $stmt);

        // Tidy doubled spaces left by removals
        $stmt = preg_replace('/[ \t]{2,}/', ' ', $stmt);

        return trim($stmt);
    }

    private function transformInsert(string $stmt): string
    {
        // Only strip backticks around the table/column identifiers (before VALUES)
        $parts = preg_split('/\bVALUES\b/i', $stmt, 2);
        if (count($parts) === 2) {
            $parts[0] = preg_replace('/`([^`]+)`/', '"$1"', $parts[0]);
            $stmt = $parts[0].'VALUES'.$parts[1];
        } else {
            $stmt = preg_replace('/`([^`]+)`/', '"$1"', $stmt);
        }

        return $stmt;
    }
```

- [ ] **Step 4: Run the transformer unit tests to verify they pass**

Run: `docker exec -u $(id -u):$(id -g) soul-app-1 php artisan test --filter=SqliteTransformTest`
Expected: PASS — all 7 transformer tests green.

- [ ] **Step 5: Add a feature test for end-to-end MySQL dump restore through `db:restore`**

Append to `tests/Feature/RestoreDatabaseTest.php`:

```php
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
        '--no-interaction' => true,
    ]);

    expect($exit)->toBe(0);
    expect(DB::table('users')->where('email', 'legacy@mysql.dump')->exists())->toBeTrue();
});
```

- [ ] **Step 6: Run all restore + transform tests**

Run: `docker exec -u $(id -u):$(id -g) soul-app-1 php artisan test --filter=RestoreDatabaseTest --filter=SqliteTransformTest`
Expected: PASS.

- [ ] **Step 7: Run the full Pest suite**

Run: `./mayo test`
Expected: All tests PASS.

- [ ] **Step 8: Commit**

```bash
git add app/Console/Commands/RestoreDatabase.php tests/Unit/SqliteTransformTest.php tests/Feature/RestoreDatabaseTest.php
git commit -m "feat(restore): convert legacy MySQL dumps to SQLite-compatible SQL"
```

---

### Task 5: Docker — remove MySQL from compose files + dockerfiles

**Files:**
- Modify: `docker-compose.yml` (remove mysql service, volume, depends_on)
- Modify: `docker-compose.prod.yml` (remove mysql service, volume, depends_on; add `./database` volume)
- Modify: `.docker/dockerfile.prod` (remove `mysql-client`, add `database` to chmod)
- Modify: `.docker/dockerfile.dev` (remove `mysql-client`)

**Interfaces:**
- Consumes: Tasks 1-4 (app runs on SQLite).
- Produces: compose stacks with no MySQL container; prod persists `database/database.sqlite` via bind mount. Dockerfiles no longer install `mysql-client`.

- [ ] **Step 1: Remove the `mysql` service from `docker-compose.yml`**

Delete the entire `mysql:` block (the service, its `image`, `container_name`, `restart`, `ports`, `environment`, `volumes`, `networks`, `healthcheck`). Delete the `mysql-data:` entry under the top-level `volumes:`. In the `app:` service, remove the `depends_on:` block (`mysql: condition: service_healthy`). Keep the `backend` network.

- [ ] **Step 2: Remove the `mysql` service from `docker-compose.prod.yml` and add the database volume**

Delete the entire `mysql:` service block and the `mysql-prod-data:` top-level volume. In the `app:` service, remove the `depends_on:` block. Add `- ./database:/var/www/database` to the `app` service `volumes` list, after the `storage` mount:

```yaml
        volumes:
            # Bind mount to local storage folder (outside container)
            - ./storage:/var/www/storage
            # Bind mount SQLite database (persists across container recreates)
            - ./database:/var/www/database
            # Bind mount for local backups
            - ./backup:/var/www/backup
            # Bind mount .env to override baked-in image env
            - ./.env:/var/www/.env
```

- [ ] **Step 3: Remove `mysql-client` from `.docker/dockerfile.prod`**

In the `apt install` line, remove `mysql-client` (keep `ghostscript supervisor`):

```dockerfile
RUN apt update \
    && apt install -y --no-install-recommends ghostscript supervisor \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/* /usr/share/doc/*
```

Add `database` to the permissions line:

```dockerfile
RUN chmod -R 775 storage bootstrap/cache database
```

- [ ] **Step 4: Remove `mysql-client` from `.docker/dockerfile.dev`**

In the `apt install` line, remove `mysql-client` (keep `build-essential ghostscript supervisor`):

```dockerfile
    && apt install -y --no-install-recommends build-essential ghostscript supervisor \
```

- [ ] **Step 5: Rebuild the dev image and verify it starts without MySQL**

```bash
./mayo build
docker compose -f docker-compose.yml down
./mayo up
```
Expected: only `soul-app-1` starts (no `soul-mysql`). `docker ps` shows no mysql container. App responds on the configured port.

- [ ] **Step 6: Run the full Pest suite in the rebuilt container**

Run: `./mayo test`
Expected: All tests PASS.

- [ ] **Step 7: Commit**

```bash
git add docker-compose.yml docker-compose.prod.yml .docker/dockerfile.prod .docker/dockerfile.dev
git commit -m "feat(docker): remove MySQL container; SQLite is the only database"
```

---

### Task 6: First-deploy auto-bootstrap in `start-container`

**Files:**
- Modify: `.docker/start-container` (add SQLite bootstrap before supervisord)

**Interfaces:**
- Consumes: Tasks 1, 5 (SQLite config + no MySQL container).
- Produces: container entrypoint that auto-creates `database/database.sqlite` + runs `migrate` + `seed` only when the file is missing or empty. Survives restarts; never overwrites existing data.

- [ ] **Step 1: Edit `.docker/start-container`**

In the `else` branch (the "start supervisord" path, after the `chmod -R ugo+rw /.composer` block and before `exec /usr/bin/supervisord ...`), insert the bootstrap. The script must use the container's working directory, not a hardcoded path — `start-container` runs in the image WORKDIR (`/var/www` for prod, `/var/www/html` for dev). Use a path relative to the workdir:

```bash
    # --- SQLite auto-bootstrap (first deploy) ---
    # Only runs when the DB file is missing or empty — never overwrites existing data.
    if [ ! -f database/database.sqlite ] || [ ! -s database/database.sqlite ]; then
        echo "→ SQLite DB not found/empty — bootstrapping (first deploy)"
        mkdir -p database
        touch database/database.sqlite
        chmod 664 database/database.sqlite

        php artisan migrate --force
        php artisan db:seed --force
        echo "✓ Bootstrap complete (schema + admin user)"
    fi
```

Place it immediately before:

```bash
    # Start supervisord
    exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
```

- [ ] **Step 2: Simulate a first deploy locally**

```bash
# Tear down completely including the SQLite file
docker compose -f docker-compose.yml down
rm -f database/database.sqlite
# Rebuild to bake the new start-container
./mayo build
./mayo up
sleep 10
docker logs soul-app-1 2>&1 | grep -i "bootstrap\|migrate\|seed"
```
Expected: logs show "SQLite DB not found/empty — bootstrapping", then "Bootstrap complete".

- [ ] **Step 3: Verify the admin user was created and the file is non-empty**

```bash
ls -lh database/database.sqlite
./mayo artisan tinker --execute="echo App\Models\User::where('email','me@fariz.dev')->exists() ? 'admin exists' : 'MISSING';"
```
Expected: file is non-empty; prints `admin exists`.

- [ ] **Step 4: Verify a normal restart does NOT re-bootstrap**

```bash
docker compose -f docker-compose.yml restart
sleep 8
docker logs soul-app-1 --since 30s 2>&1 | grep -i "bootstrap" || echo "no bootstrap on restart (correct)"
```
Expected: prints `no bootstrap on restart (correct)`.

- [ ] **Step 5: Run the full Pest suite**

Run: `./mayo test`
Expected: All tests PASS.

- [ ] **Step 6: Commit**

```bash
git add .docker/start-container
git commit -m "feat(docker): auto-bootstrap SQLite on first deploy"
```

---

### Task 7: `mayo` script — replace `mysql)` with `sqlite)`

**Files:**
- Modify: `mayo` (the `mysql)` case + dead `MYSQL_CONTAINER` logic)

**Interfaces:**
- Consumes: Tasks 5, 6 (no MySQL container; SQLite file at `database/database.sqlite`).
- Produces: `./mayo sqlite` opens a `sqlite3` shell into the app container's DB. Dead MySQL container logic removed.

- [ ] **Step 1: Replace the `mysql)` case with `sqlite)`**

In `mayo`, find the `mysql)` case (around line 215) and replace the whole block up to its closing `;;` with:

```bash
    sqlite)
        ACTUAL_CONTAINER=$(get_container_name "$APP_CONTAINER")
        if [ -z "$ACTUAL_CONTAINER" ]; then
            echo "App container not running"
            exit 1
        fi

        # DB path from .env (default: database/database.sqlite)
        DB_NAME=$(grep "^DB_DATABASE=" .env 2>/dev/null | cut -d '=' -f2 | tr -d ' ')
        DB_NAME=${DB_NAME:-database/database.sqlite}

        docker exec $TTY "$ACTUAL_CONTAINER" sqlite3 "$DB_NAME"
        ;;
```

Keep `mysql)` as a deprecated alias that prints a hint, so old muscle memory doesn't error opaquely — OR simply remove it. Per spec, replace it. Add a backward-compatible alias that points users to `sqlite`:

```bash
    mysql)
        echo "MySQL has been removed. Use: ./mayo sqlite"
        ;;
```

- [ ] **Step 2: Remove dead `MYSQL_CONTAINER` references**

In the environment-detection block near the top, the `MYSQL_CONTAINER="soul-mysql"` assignments (both dev and prod branches) are now dead. Remove those two lines. The `get_container_name` and `ensure_running` functions only reference `APP_CONTAINER`, so no further changes are needed there. Leave `db:export`, `db:restore`, `db:list` cases unchanged (they delegate to artisan commands already updated in Tasks 3-4).

- [ ] **Step 3: Verify the new helper works**

```bash
./mayo sqlite ".tables"
./mayo sqlite "SELECT email FROM users LIMIT 1;"
```
Expected: `.tables` lists the Soul tables; the SELECT returns `me@fariz.dev`.

- [ ] **Step 4: Verify the deprecated alias**

```bash
./mayo mysql
```
Expected: prints `MySQL has been removed. Use: ./mayo sqlite`.

- [ ] **Step 5: Commit**

```bash
git add mayo
git commit -m "feat(mayo): replace mysql shell with sqlite; remove dead mysql logic"
```

---

### Task 8: Manual smoke test + documentation update

**Files:**
- Modify: `CLAUDE.md` (DB references: MySQL → SQLite, queue worker note, first-deploy note)
- No new code files — this task verifies the integrated stack and updates docs.

**Interfaces:**
- Consumes: all prior tasks.
- Produces: a verified end-to-end SQLite stack + accurate docs.

- [ ] **Step 1: Full clean rebuild + bootstrap**

```bash
docker compose -f docker-compose.yml down
rm -f database/database.sqlite
./mayo build
./mayo up
sleep 12
```
Expected: only `soul-app-1` starts; logs show bootstrap; app reachable.

- [ ] **Step 2: Smoke-test the running app (manual)**

Open the app in a browser (or curl) and verify:
- Home page renders (public notes).
- Login as `me@fariz.dev` works.
- Dashboard loads (the `selectRaw` DATE/COUNT and `whereMonth/whereYear` queries run without error).
- Notes list + create a note.
- Filament admin at `/filament` loads and lists NoteResource.
- Tags list.
- `/backups` page loads; create a backup; verify it appears in the list.

Record any failures — if a query breaks on SQLite, that's a regression to fix before rollout.

- [ ] **Step 3: Test backup create + restore round-trip**

```bash
./mayo db:export
# note the backup filename from the output
./mayo db:list
```
Expected: backup created (zip with `db-dumps/*.sqlite.sql`), listed.

Then restore it:
```bash
# wipe DB
rm -f database/database.sqlite
docker compose -f docker-compose.yml restart
sleep 12
# now bootstrap re-ran (empty admin). Restore the backup:
./mayo db:restore <latest-backup>.zip
```
Expected: restore succeeds, data returns (notes/users present).

- [ ] **Step 4: Test legacy MySQL dump import (the migration bridge)**

If you have a real prod `.sql`, zip it as `backup/<APP_NAME>/legacy.zip` with the `.sql` inside `db-dumps/`. Otherwise construct a small `mysqldump`-style file with a `users` INSERT and restore it via `./mayo db:restore legacy.zip`. Verify the row appears. (This mirrors Task 4's feature test but via the CLI on the real stack.)

- [ ] **Step 5: Update `CLAUDE.md`**

Find every MySQL reference and update to SQLite. Key changes:
- Project Overview / Models: note SQLite is the DB (ULID string PKs unchanged).
- Development Commands: `composer dev` no longer needs a queue worker caveat about MySQL; note the supervisord queue worker applies to SQLite-backed queue.
- Docker section: remove MySQL container references; note `./database` volume (prod) and auto-bootstrap on first deploy.
- Notes Module: queue/summarizer now uses SQLite-backed `jobs` table.
- File Storage: unchanged (S3).
- Add a short "Database" subsection: SQLite (WAL, busy_timeout 5000), `./mayo sqlite` for a shell, first-deploy auto-migrates + seeds, `db:restore` accepts legacy MySQL `.sql` dumps.
- Testing: note Pest runs on SQLite `:memory:` (already true; make explicit it's now also the prod driver).

- [ ] **Step 6: Run the full Pest suite one final time**

Run: `./mayo test`
Expected: All tests PASS.

- [ ] **Step 7: Commit**

```bash
git add CLAUDE.md
git commit -m "docs: update CLAUDE.md for SQLite (no MySQL container, auto-bootstrap)"
```

---

## Rollout to production (after all tasks merged)

These steps run on the prod VPS, not part of the code tasks above. Documented in the spec Section 5.

1. `ssh` to prod; `docker image prune -a` first (disk is 92% full — reclaim ~9 GB dangling + 799 MB mysql image).
2. On old prod MySQL: `./mayo db:export` → save the resulting zip (the migration source). Or prepare a `mysqldump` `.sql`.
3. `./mayo update` (pulls the new SQLite image + recreates containers). First-deploy auto-bootstrap runs → empty DB + default admin. No `soul-mysql` container starts.
4. Restore old data: upload the old backup zip via `/backups` UI → restore, OR `./mayo db:restore <old-backup>.zip`. The legacy MySQL `.sql` is transformed and imported.
5. Smoke test: login, notes/finance/dashboard, trigger summarizer, check Filament.
6. Verify no dangling `mysql-prod-data` volume: `docker volume ls | grep mysql` (should be empty).
7. Run the post-migration re-benchmark checklist from `docs/benchmarks/2026-08-22-baseline-prod.md` and fill the "SQLite (TBD)" column.

---

## Post-migration benchmark (fill into `docs/benchmarks/2026-08-22-baseline-prod.md`)

After prod rollout, capture and record:
1. `docker stats --no-stream` for `soul-app` (no `soul-mysql`).
2. cgroup `memory.current` for `soul-app`.
3. Process breakdown inside `soul-app`.
4. `ls -lh database/database.sqlite`.
5. `PRAGMA journal_mode` → expect `wal`.
6. Smoke-test no `database is locked`.
7. Fill the comparison table; compute delta vs the 300 MB MySQL baseline.
8. On the 1 GB VPS target (with 2 GB swap): `free -h` during peak.