<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class RestoreDatabase extends Command
{
    protected $signature = 'db:restore
                            {backup? : Backup filename or index number from db:list}
                            {--path= : Direct path to backup file}
                            {--disk= : Backup disk to use (default: from BACKUP_DISK env)}
                            {--skip-runtime-tables : Keep the live sessions/cache/jobs/failed_jobs/events tables instead of restoring them}';

    protected $description = 'Restore database from backup (supports local and S3)';

    private bool $isS3Backup;

    private string $backupDisk;

    public function handle(): int
    {
        $backupType = $this->option('disk') ?? env('BACKUP_DISK', 'local');
        $this->isS3Backup = $backupType === 's3';
        $this->backupDisk = $this->isS3Backup ? 'backup_s3' : 'backup_local';

        if (! $this->argument('backup') && ! $this->option('path')) {
            return $this->listBackups();
        }

        $backupPath = $this->getBackupPath();

        if (! $backupPath) {
            $this->error('Backup file not found.');

            return Command::FAILURE;
        }

        $this->info("Restoring from: {$this->getBackupName()}");

        if (! $this->option('no-interaction')) {
            if (! $this->confirm('This will REPLACE your current database. Continue?', false)) {
                $this->info('Restore cancelled.');

                return Command::SUCCESS;
            }
        }

        return $this->restore($backupPath);
    }

    private function listBackups(): int
    {
        $backupType = env('BACKUP_DISK', 'local');
        $this->info("Backup type: <info>{$backupType}</info>");
        $this->newLine();

        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));
        $files = $this->getBackupFiles($appName);

        if (empty($files)) {
            $this->warn('No backups found.');

            return Command::SUCCESS;
        }

        $this->info('Available backups:');
        $this->newLine();

        foreach ($files as $index => $file) {
            $size = $this->formatSize($file['size']);
            $date = $file['date'];
            $name = $file['name'];

            $this->line('  <fg=green>['.($index + 1)."]</> {$name}");
            $this->line("      Size: {$size} | Date: {$date}");
        }

        $this->newLine();

        return Command::SUCCESS;
    }

    private function getBackupFiles(string $appName): array
    {
        if ($this->isS3Backup) {
            $prefix = $appName;
            $files = Storage::disk($this->backupDisk)->files($prefix);

            $result = [];
            foreach ($files as $file) {
                if (str_ends_with($file, '.zip')) {
                    try {
                        $size = Storage::disk($this->backupDisk)->size($file);
                        $lastModified = Storage::disk($this->backupDisk)->lastModified($file);
                        $date = date('Y-m-d H:i:s', $lastModified);
                    } catch (\Exception $e) {
                        $size = 0;
                        $date = 'Unknown';
                        if (preg_match('/(\d{4}-\d{2}-\d{2}-\d{2}-\d{2}-\d{2})/', basename($file), $matches)) {
                            $timestamp = str_replace('-', '', $matches[1]);
                            $timestamp = substr($timestamp, 0, 4).'-'.substr($timestamp, 4, 2).'-'.substr($timestamp, 6, 2).
                                         ' '.substr($timestamp, 8, 2).':'.substr($timestamp, 10, 2).':'.substr($timestamp, 12, 2);
                            $date = $timestamp;
                        }
                    }

                    $result[] = [
                        'name' => basename($file),
                        'path' => $file,
                        'size' => $size,
                        'date' => $date,
                    ];
                }
            }

            usort($result, fn ($a, $b) => strtotime($b['date']) - strtotime($a['date']));

            return $result;
        } else {
            $backupRoot = config('filesystems.disks.backup_local.root', base_path('backup'));
            $backupPath = $backupRoot.'/'.$appName;

            if (! File::exists($backupPath)) {
                return [];
            }

            $localFiles = File::glob($backupPath.'/*.zip');
            $result = [];

            foreach ($localFiles as $file) {
                $result[] = [
                    'name' => basename($file),
                    'path' => $file,
                    'size' => File::size($file),
                    'date' => date('Y-m-d H:i:s', filemtime($file)),
                ];
            }

            usort($result, fn ($a, $b) => strtotime($b['date']) - strtotime($a['date']));

            return $result;
        }
    }

    private function getBackupPath(): ?string
    {
        if ($path = $this->option('path')) {
            return File::exists($path) ? $path : null;
        }

        $backup = $this->argument('backup');
        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));

        // If backup argument is a number, resolve it from the list
        if (is_numeric($backup)) {
            $files = $this->getBackupFiles($appName);
            $index = (int) $backup - 1;

            if (! isset($files[$index])) {
                $this->error("Backup index [{$backup}] not found. Run db:list to see available backups.");

                return null;
            }

            return $files[$index]['path'];
        }

        if (! str_ends_with($backup, '.zip')) {
            $backup .= '.zip';
        }

        if ($this->isS3Backup) {
            $prefix = $appName;
            $path = $prefix.'/'.$backup;

            return $path;
        } else {
            $backupRoot = config('filesystems.disks.backup_local.root', base_path('backup'));
            $backupPath = $backupRoot.'/'.$appName.'/'.$backup;

            if (File::exists($backupPath)) {
                return $backupPath;
            }

            return null;
        }
    }

    private function getBackupName(): string
    {
        return $this->argument('backup') ?? $this->option('path') ?? 'backup';
    }

    private function restore(string $backupPath): int
    {
        $this->info('Extracting backup...');

        $tempDir = storage_path('app/backup-temp-restore');
        File::ensureDirectoryExists($tempDir);

        if ($this->isS3Backup) {
            $this->info('Downloading from S3...');

            $zipPath = $tempDir.'/backup.zip';

            try {
                // Stream to disk instead of holding the whole archive in memory
                $source = Storage::disk($this->backupDisk)->readStream($backupPath);

                if (! is_resource($source)) {
                    $this->error('Failed to download backup from S3 — empty or null response.');
                    File::deleteDirectory($tempDir);

                    return Command::FAILURE;
                }

                $target = fopen($zipPath, 'wb');
                stream_copy_to_stream($source, $target);
                fclose($target);
                fclose($source);

                $this->info('Downloaded '.round(filesize($zipPath) / 1024, 2).' KB from S3.');
            } catch (\Exception $e) {
                $this->error('Failed to download backup from S3: '.$e->getMessage());
                File::deleteDirectory($tempDir);

                return Command::FAILURE;
            }
        } else {
            $zipPath = $backupPath;
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            $this->error('Failed to open backup file.');
            File::deleteDirectory($tempDir);

            return Command::FAILURE;
        }

        $zip->extractTo($tempDir);
        $zip->close();

        // Look for SQL dump in db-dumps folder or root
        $sqlFiles = array_merge(
            File::glob($tempDir.'/db-dumps/*.sql'),
            File::glob($tempDir.'/*.sql'),
            File::glob($tempDir.'/db-dumps/*.sql.gz'),
            File::glob($tempDir.'/*.sql.gz')
        );

        if (empty($sqlFiles)) {
            $this->error('No SQL dump file found in backup.');
            $this->info('Extracted files:');
            foreach (File::allFiles($tempDir) as $file) {
                $this->line('  - '.$file->getRelativePathname());
            }
            File::deleteDirectory($tempDir);

            return Command::FAILURE;
        }

        $sqlFile = $sqlFiles[0];
        $this->info("Found SQL dump: {$sqlFile}");

        $result = $this->importSql($sqlFile);
        File::deleteDirectory($tempDir);

        if ($result) {
            $this->info('Database restored successfully!');

            return Command::SUCCESS;
        }

        $this->error('Failed to restore database.');

        return Command::FAILURE;
    }

    /**
     * Tables that only hold runtime state (sessions, cache, queue). Skipped by
     * --skip-runtime-tables so a restore keeps the live rows — e.g. the session
     * of the admin running the restore from the web UI.
     */
    private const RUNTIME_TABLES = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'events'];

    private function importSql(string $sqlFile): bool
    {
        $this->info('Importing SQL dump...');

        $config = config('database.connections.'.config('database.default'));
        $dbPath = ($config['database'] === ':memory:') ? ':memory:' : database_path('database.sqlite');
        $skipRuntime = (bool) $this->option('skip-runtime-tables');
        $stream = null;

        try {
            // An in-memory database cannot be reopened through a new PDO handle —
            // reuse the active connection so the import lands in the same database.
            $pdo = ($dbPath === ':memory:')
                ? DB::connection()->getPdo()
                : new \PDO('sqlite:'.$dbPath);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $stream = $this->openDumpStream($sqlFile, $skipRuntime);

            $pdo->exec('PRAGMA foreign_keys = OFF');

            // A savepoint works whether or not the handle is already inside a
            // transaction (the test harness wraps every test in one), and lets a
            // failed import roll back so the live database is left untouched.
            $pdo->exec('SAVEPOINT db_restore');

            try {
                // Statements are streamed one at a time: a dump can be far larger
                // than the PHP memory_limit (a 67 MB dump used to exhaust 256 MB).
                foreach ($this->readStatements($stream) as $statement) {
                    $this->executeDumpStatement($pdo, $statement, $skipRuntime);
                }

                $pdo->exec('RELEASE db_restore');
            } catch (\Throwable $e) {
                $pdo->exec('ROLLBACK TO db_restore');
                $pdo->exec('RELEASE db_restore');

                throw $e;
            }

            return true;
        } catch (\Throwable $e) {
            $this->error('SQLite import failed: '.$e->getMessage());

            return false;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * Open the dump for streaming. SQLite dumps are read straight from disk;
     * legacy MySQL dumps (small, pre-SQLite era) are converted in memory first
     * and streamed from a temp buffer.
     *
     * @return resource
     */
    private function openDumpStream(string $sqlFile, bool $skipRuntime)
    {
        $path = str_ends_with($sqlFile, '.gz') ? 'compress.zlib://'.$sqlFile : $sqlFile;
        $stream = fopen($path, 'rb');

        if ($stream === false) {
            throw new \RuntimeException("Cannot open SQL dump: {$sqlFile}");
        }

        // MySQL markers (SET NAMES, ENGINE=, LOCK TABLES…) appear in the header
        // and first CREATE TABLE; sniffing only the head keeps note content that
        // happens to mention them from flipping detection, and keeps memory flat.
        $head = (string) fread($stream, 1024 * 1024);

        if (! $this->looksLikeMysqlDump($head)) {
            rewind($stream);

            return $stream;
        }

        $sql = $head.stream_get_contents($stream);
        fclose($stream);

        $this->info('Detected MySQL dump — converting to SQLite-compatible SQL...');
        $converted = fopen('php://temp', 'w+b');
        fwrite($converted, $this->transformMysqlToSqlite($sql, $skipRuntime));
        rewind($converted);

        return $converted;
    }

    /**
     * Yield complete SQL statements (terminating ';' included) from a stream,
     * never splitting inside '…' literals or "…" identifiers (a doubled quote is
     * an escaped quote in both), nor inside CREATE TRIGGER … END bodies.
     *
     * @param  resource  $stream
     * @return \Generator<int, string>
     */
    private function readStatements($stream): \Generator
    {
        $buffer = '';
        $quote = null;

        while (($line = fgets($stream)) !== false) {
            $len = strlen($line);
            $pos = 0;
            $start = 0;

            while ($pos < $len) {
                if ($quote === null) {
                    $pos += strcspn($line, "'\";", $pos);

                    if ($pos >= $len) {
                        break;
                    }

                    $char = $line[$pos++];

                    if ($char !== ';') {
                        $quote = $char;

                        continue;
                    }

                    $buffer .= substr($line, $start, $pos - $start);
                    $start = $pos;

                    if ($this->isUnfinishedTrigger($buffer)) {
                        continue;
                    }

                    yield $buffer;
                    $buffer = '';

                    continue;
                }

                $pos += strcspn($line, $quote, $pos);

                if ($pos >= $len) {
                    break;
                }

                if ($pos + 1 < $len && $line[$pos + 1] === $quote) {
                    $pos += 2; // doubled quote: still inside the literal

                    continue;
                }

                $pos++;
                $quote = null;
            }

            $buffer .= substr($line, $start);
        }

        if (trim($buffer) !== '') {
            yield $buffer;
        }
    }

    private function isUnfinishedTrigger(string $statement): bool
    {
        return preg_match('/^\s*CREATE\s+(?:TEMP(?:ORARY)?\s+)?TRIGGER\b/i', $statement) === 1
            && preg_match('/\bEND\s*;\s*$/i', $statement) !== 1;
    }

    private function executeDumpStatement(\PDO $pdo, string $statement, bool $skipRuntime): void
    {
        $trimmed = trim($statement);

        if (trim($trimmed, "; \t\r\n") === '') {
            return;
        }

        // SQLite `.dump` files (what spatie/laravel-backup produces) open their
        // own BEGIN TRANSACTION and end with COMMIT; nesting those inside our
        // savepoint would fail, so the dump's transaction statements are dropped.
        if (preg_match('/^(BEGIN(\s+(DEFERRED|IMMEDIATE|EXCLUSIVE))?|COMMIT|END)(\s+TRANSACTION)?\s*;?$/i', $trimmed)) {
            return;
        }

        if ($skipRuntime && $this->statementTargetsTable($trimmed, self::RUNTIME_TABLES)) {
            return;
        }

        // A full dump recreates its tables with CREATE TABLE IF NOT EXISTS, a
        // no-op on a populated database, so every INSERT would then collide with
        // the live rows. Drop each table right before the dump recreates it;
        // tables the dump does not define are left alone.
        if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?["`\[]?([A-Za-z0-9_]+)["`\]]?/i', $trimmed, $match)
            && ! str_starts_with(strtolower($match[1]), 'sqlite_')) {
            $pdo->exec('DROP TABLE IF EXISTS "'.$match[1].'"');
        }

        $pdo->exec($trimmed);
    }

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

        // Decode MySQL backslash escapes inside string literals and re-quote them
        // the SQLite way BEFORE splitting: MySQL's \' and \\ otherwise make the
        // splitter's quote tracking desync (a value ending in \\ swallows the
        // closing quote and merges the following statements).
        $sql = $this->unescapeMysqlStringLiterals($sql);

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
     * Rewrite MySQL string literals to SQLite quoting, preserving exact bytes.
     *
     * MySQL interprets backslash escape sequences inside single-quoted literals
     * ('don\'t', 'a\\b', 'line\nbreak'); SQLite does not — a backslash is an
     * ordinary character there and the only escape is a doubled '' for an
     * embedded quote. Left as-is, a real mysqldump either aborts the import
     * (\' is a syntax error in SQLite) or silently corrupts values
     * (App\\Models\\User stays doubled, breaking Sanctum morph lookups; \" and
     * \n inside JSON payloads are stored literally).
     *
     * Each literal is decoded with MySQL's escape rules into the exact bytes
     * MySQL stored, then re-emitted with SQLite quoting: embedded quotes are
     * doubled and no backslash escaping is added. JSON payloads survive
     * byte-for-byte — a stored \" becomes \\\" in the dump, decodes back to \",
     * and is re-emitted literally. Content outside single-quoted literals is
     * passed through untouched, so SQL structure is never affected.
     */
    private function unescapeMysqlStringLiterals(string $sql): string
    {
        $out = '';
        $len = strlen($sql);
        $i = 0;

        while ($i < $len) {
            $quote = strpos($sql, "'", $i);

            if ($quote === false) {
                $out .= substr($sql, $i);

                break;
            }

            // Structure between literals is copied verbatim
            $out .= substr($sql, $i, $quote - $i);

            $i = $quote + 1; // consume the opening quote
            $value = '';

            while ($i < $len) {
                // Bulk-copy up to the next ' or \ — the only interesting characters
                $run = strcspn($sql, "'\\", $i);

                if ($run > 0) {
                    $value .= substr($sql, $i, $run);
                    $i += $run;
                }

                if ($i >= $len) {
                    break;
                }

                $c = $sql[$i];

                if ($c === "'") {
                    // '' is an escaped quote in MySQL too
                    if ($i + 1 < $len && $sql[$i + 1] === "'") {
                        $value .= "'";
                        $i += 2;

                        continue;
                    }

                    $i++; // closing quote

                    break;
                }

                // $c is a backslash: a MySQL escape sequence
                if ($i + 1 >= $len) {
                    $value .= '\\';
                    $i++;

                    break;
                }

                $value .= match ($sql[$i + 1]) {
                    '0' => "\0",
                    "'" => "'",
                    '"' => '"',
                    'b' => "\x08",
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    'Z' => "\x1A",
                    '\\' => '\\',
                    // MySQL keeps the backslash for \% and \_ (LIKE wildcards)
                    '%', '_' => '\\'.$sql[$i + 1],
                    // For anything else MySQL just drops the backslash
                    default => $sql[$i + 1],
                };
                $i += 2;
            }

            // Re-quote for SQLite: double embedded quotes, no backslash escaping
            $out .= "'".str_replace("'", "''", $value)."'";
        }

        return $out;
    }

    /**
     * Split SQL into individual statements, not splitting inside single-quoted strings.
     * The delimiter ';' is NOT included in the returned statements (so the caller can
     * rejoin with a single ';' via implode(";\n", ...) without producing ';;').
     *
     * Literals are read with SQLite quoting rules: the only escape inside a string
     * is a doubled '' (embedded quote) and a backslash is an ordinary character.
     * This is correct because unescapeMysqlStringLiterals() has already rewritten
     * any MySQL backslash escapes before this runs.
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inString = false;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];

            if ($inString) {
                $current .= $ch;

                if ($ch === "'") {
                    // A doubled '' is an escaped quote, not a terminator
                    if ($i + 1 < $len && $sql[$i + 1] === "'") {
                        $current .= $sql[$i + 1];
                        $i++;
                    } else {
                        $inString = false;
                    }
                }

                continue;
            }

            if ($ch === "'") {
                $inString = true;
                $current .= $ch;

                continue;
            }

            if ($ch === ';') {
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
     * Does this CREATE/INSERT/DROP/CREATE INDEX statement target one of the given tables?
     */
    private function statementTargetsTable(string $stmt, array $tables): bool
    {
        foreach ($tables as $t) {
            if (preg_match('/^(CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|INSERT\s+INTO|DROP\s+TABLE(?:\s+IF\s+EXISTS)?)\s+[`"]?'.preg_quote($t, '/').'\b/i', $stmt)) {
                return true;
            }

            // CREATE [UNIQUE] INDEX name ON table (…) — the index of a skipped
            // table would otherwise collide with the live one
            if (preg_match('/^CREATE\s+(?:UNIQUE\s+)?INDEX\s+(?:IF\s+NOT\s+EXISTS\s+)?\S+\s+ON\s+[`"]?'.preg_quote($t, '/').'\b/i', $stmt)) {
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

        // MariaDB (and some MySQL configurations) emit the function-call form
        // current_timestamp()/current_timestamp(6) for defaults; SQLite only
        // accepts the bare keyword. Done before the ON UPDATE strip below so
        // `ON UPDATE current_timestamp()` becomes strippable as well.
        $stmt = preg_replace('/current_timestamp\s*\(\s*\d*\s*\)/i', 'CURRENT_TIMESTAMP', $stmt);

        // Per-column transforms inside the body
        // Remove UNSIGNED, COMMENT '...', CHARACTER SET ..., ON UPDATE CURRENT_TIMESTAMP
        $stmt = preg_replace('/\bUNSIGNED\b/i', '', $stmt);
        // Embedded quotes appear as '' after the literal-unescape pass, so allow
        // doubled quotes inside the comment text
        $stmt = preg_replace("/\sCOMMENT\s+'(?:[^']|'')*'/i", '', $stmt);
        $stmt = preg_replace('/\sCHARACTER\s+SET\s+\w+/i', '', $stmt);
        $stmt = preg_replace('/\sON\s+UPDATE\s+CURRENT_TIMESTAMP/i', '', $stmt);
        $stmt = preg_replace('/\sCOLLATE\s+\w+/i', '', $stmt);

        // Remove AUTO_INCREMENT keyword on columns
        $stmt = preg_replace('/\bAUTO_INCREMENT\b/i', '', $stmt);

        // Strip MySQL index declarations (KEY / UNIQUE KEY / FULLTEXT KEY / SPATIAL KEY) —
        // SQLite has no inline index syntax inside CREATE TABLE. PRIMARY KEY is a table
        // constraint and survives: its line starts with "PRIMARY", which this
        // optional-prefix pattern does not match.
        $stmt = preg_replace('/^\s*(UNIQUE\s+)?(FULLTEXT\s+|SPATIAL\s+)?KEY\b.*$/im', '', $stmt);

        // Drop the dangling comma left when stripped index lines were the last entries
        // before the closing paren (mysqldump emits: PRIMARY KEY (...), KEY (...)\n))
        $stmt = preg_replace('/,(\s*\))/s', '$1', $stmt);

        // Type mapping: order matters (longtext/mediumtext before text, bigint before int).
        // The parenthesized length is optional: MySQL text types never carry one, and
        // MySQL 8.0.19+ dumps omit integer display widths (bare `bigint`, `int`).
        $stmt = preg_replace('/\b(bigint|int|smallint|tinyint|mediumint)\b(?:\(\d+\))?/i', 'INTEGER', $stmt);
        $stmt = preg_replace('/\b(longtext|mediumtext|tinytext|varchar)\b(?:\(\d*\))?/i', 'TEXT', $stmt);
        $stmt = preg_replace('/\btext\b/i', 'TEXT', $stmt);
        $stmt = preg_replace('/\bdatetime\b/i', 'TEXT', $stmt);
        $stmt = preg_replace('/\btimestamp\b/i', 'TEXT', $stmt);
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

    private function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2).' '.$units[$i];
    }
}
