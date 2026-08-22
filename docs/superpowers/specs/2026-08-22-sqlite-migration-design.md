# Design: Full SQLite Migration (replace MySQL)

**Date**: 2026-08-22
**Status**: Design approved (pending user spec review)
**Target**: Replace MySQL with SQLite across dev, test, and prod. Eliminate the MySQL container,
fix first-deploy reliability, and reuse the existing backup/restore system as the data-migration
path from MySQL `.sql` dumps.

## Motivation

The 1 GB VPS deployment target failed on first `./mayo up`: the MySQL container went `unhealthy`
and the app container (gated by `depends_on: service_healthy`) never started. Root causes,
confirmed via production memory capture (`docs/benchmarks/2026-08-22-baseline-prod.md`):

1. **MySQL first-init transient spike** (~400–600 MB) on a cold start — not steady-state OOM.
   Prod steady-state is only ~300 MB total (soul-app 204 MB + soul-mysql 96 MB), which *would*
   fit in 1 GB, but the init spike + no headroom killed it.
2. **No password-set fallback** — `docker-compose.prod.yml` reads MySQL creds from `.env` with
   no default; an unset/empty password makes the MySQL 8 image refuse to initialize → `unhealthy`.
3. **No first-deploy bootstrap case** — nothing auto-runs `migrate`/`seed`, so even a healthy
   MySQL needed manual `./mayo artisan migrate` before the app worked.

SQLite removes all three: no init spike, no password bootstrap, embedded in the PHP process
(no separate container). Expected prod stack after migration: ~204 MB (app, unchanged) + ~0
(SQLite embedded) ≈ **~200 MB**, with first-deploy fully automated.

A separate, urgent prod issue surfaced: disk is **92% full** with ~9 GB of dangling Docker
images. `docker image prune` is recommended alongside deployment (orthogonal to this spec).

## Scope

**In scope:**
- DB layer: MySQL → SQLite (config, both docker-compose files, dockerfiles, `.env`).
- Backup/restore: adapt the existing system to SQLite, including importing legacy MySQL `.sql`
  dumps as a one-time data-migration bridge.
- First-deploy: auto-bootstrap SQLite (create file + migrate + seed) in the container entrypoint.
- Data migration: via the existing backup/restore UI + CLI, reusing restore to import MySQL `.sql`.

**Explicitly out of scope (per user decision):**
- App container optimization (Octane task workers, worker count) — left as-is. Production runs
  `DOCKER_WORKERS=auto` (4 workers + 4 idle task workers). Not touched.
- Redis for cache/session/queue — remains `database` (now SQLite).
- Live MySQL→SQLite Eloquent row-by-row transfer — not the chosen path; `.sql` via restore is.
- CI/CD workflow changes — only image content changes, build pipeline unchanged.

## Architecture

No new services. SQLite is embedded in the existing `soul-app` container via PHP PDO. The MySQL
container is removed from both compose files. The MySQL connection config is retained in
`config/database.php` (kept commented/secondary) only as a reference and is not wired to any
running service after migration.

```
BEFORE                          AFTER
soul-app ── depends_on ──▶ soul-mysql (mysql:8.0, 96 MB cgroup, +init spike)
  Octane (PHP/Swoole)            soul-app (Octane, PHP/Swoole)
  queue worker                     ├── SQLite (embedded, file: database/database.sqlite)
  scheduler                        ├── queue worker (queue via SQLite)
                                   └── scheduler
                                 no mysql container, no depends_on, no init spike
```

## Section 1 — Config & Database

### `config/database.php`

SQLite becomes the default connection. Tuning for production concurrency:

```php
'sqlite' => [
    'driver' => 'sqlite',
    'url' => env('DB_URL'),
    'database' => env('DB_DATABASE', database_path('database.sqlite')),
    'prefix' => '',
    'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
    'busy_timeout' => env('DB_BUSY_TIMEOUT', 5000),       // ms — retry on lock
    'journal_mode' => env('DB_JOURNAL_MODE', 'wal'),      // concurrent read + 1 writer
    'synchronous' => env('DB_SYNCHRONOUS', 'normal'),     // safe under WAL
    'transaction_mode' => 'DEFERRED',
],
```

The `mysql` connection block is **kept** in the config file (not deleted) — it documents the
legacy connection and remains available if a future one-off migration tool needs it. It is not
the default and no container backs it post-migration.

### `.env.example`

```
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
# DB_BUSY_TIMEOUT=5000
# DB_JOURNAL_MODE=wal
# DB_SYNCHRONOUS=normal

# Legacy MySQL connection — only for one-time data migration, safe to remove after
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_USERNAME=fariz
# DB_PASSWORD=secret
```

`QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database` remain — they now
resolve to SQLite.

### Migrations

No migration files are modified. The MySQL-specific migration
(`2026_03_20_..._change_metadata_id_to_uuid`) already guards with
`if (getDriverName() === 'sqlite') { return; }`. `->after('col')` modifiers (4 migrations) are
no-ops on SQLite (column added, ordering differs, function unaffected). `useCurrent()` becomes
`DEFAULT CURRENT_TIMESTAMP`. Verified: no JSON native columns, no foreign keys, no `ON UPDATE
CURRENT_TIMESTAMP` outside the already-guarded migration.

### Testing

`phpunit.xml` unchanged — already `DB_CONNECTION=sqlite`, `:memory:`. The entire Pest suite is
the primary regression signal: if it passes post-migration, query-level compatibility holds.

## Section 2 — Docker (dev & prod)

### `docker-compose.yml` (dev)
- Remove the entire `mysql` service, its `mysql-data` volume, and network references.
- Remove `depends_on: mysql: condition: service_healthy` from the `app` service.
- No new volume needed — dev bind-mounts `'.:/var/www/html'` which already covers `database/`
  and the SQLite file. File persists via that bind mount.

### `docker-compose.prod.yml`
- Remove the entire `mysql` service and `mysql-prod-data` volume.
- Remove `depends_on: mysql` from the `app` service.
- Add a bind mount so the SQLite file persists across container recreates (prod image only
  bind-mounts `storage`, not the whole codebase):
  ```yaml
  volumes:
    - ./storage:/var/www/storage
    - ./database:/var/www/database    # NEW: SQLite file persists here
    - ./.env:/var/www/.env
  ```

### `.docker/dockerfile.prod`
- Remove `mysql-client` from the `apt install` line (no longer needed).
- Verify `pdo_sqlite` is present in the base image `ghcr.io/digital-entropy/dokar-php/octane:8.4`.
  If absent, add `docker-php-ext-install pdo_sqlite`. (Base image is Laravel-oriented; very
  likely already included — must be verified at implementation.)
- Add `database` to the `chmod -R 775` permission line alongside `storage bootstrap/cache`.

### `.docker/dockerfile.dev`
- Remove `mysql-client` from the `apt install` line.
- Verify `pdo_sqlite`.
- `SUPERVISOR_PHP_COMMAND` unchanged (workers stay 4 — no app-container optimization per scope).

### `.docker/supervisord.conf`
Unchanged. `queue-worker` and `scheduler` keep running; queue jobs resolve to SQLite.

### `mayo` helper script
- Replace the `mysql)` command with `sqlite)` — opens a `sqlite3` shell into
  `database/database.sqlite` inside the app container (via `docker exec`), so DB inspection
  still works (`./mayo sqlite`).
- Remove dead `MYSQL_CONTAINER` logic in `get_container_name` / `ensure_running`.
- `db:export`/`db:restore`/`db:list` paths unchanged (they delegate to artisan commands).

### Disk savings
`mysql:8.0` image (799 MB prod / 1.08 GB dev) is no longer pulled or stored.

## Section 3 — Backup & Restore (adapt to SQLite + MySQL `.sql` import)

### Backup (create) — unchanged
`spatie/laravel-backup` `backup:run --only-db` auto-detects SQLite and uses
`Spatie\DbDumper\Databases\Sqlite`. `CreateBackup` action, `BackupController::store`, and
`mayo db:export` work as-is. Output: a zip containing `db-dumps/<name>.sqlite.sql`
(SQLite-native INSERT format).

### Restore — rewrite `RestoreDatabase::importSql()`
Everything except `importSql()` stays: zip extraction, S3 download, backup listing, path
resolution are driver-agnostic. Only `importSql()` changes from shelling out to `mysql` CLI to
using PHP PDO:

```php
private function importSql(string $sqlFile): bool
{
    $config = config('database.connections.' . config('database.default'));
    $dbPath = ($config['database'] === ':memory:')
        ? ':memory:'
        : database_path('database.sqlite');

    $sql = file_get_contents($sqlFile);
    $pdo = new \PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

    if ($this->looksLikeMysqlDump($sql)) {
        $sql = $this->transformMysqlToSqlite($sql);
    }

    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->exec('PRAGMA journal_mode = MEMORY');
    $pdo->exec('BEGIN');
    $pdo->exec($sql);   // SQLite PDO::exec handles multi-statement scripts
    $pdo->exec('COMMIT');
    return true;
}
```

Rationale for PDO over `sqlite3` CLI: portable (no dependency on the CLI binary in the image),
integrated error handling, identical behavior dev vs prod. The `pdo_sqlite` extension is
required (mandatory for Laravel SQLite anyway).

### MySQL → SQLite transformation (the data-migration bridge)

Two private methods on `RestoreDatabase`:

**`looksLikeMysqlDump(string $sql): bool`** — heuristic: returns true if the dump contains
MySQL-only markers (`ENGINE=`, `AUTO_INCREMENT`, backtick quoting, `SET NAMES`, `LOCK TABLES`).

**`transformMysqlToSqlite(string $sql): string`** — per-statement transformation. Split on `;`
respecting string literals, transform each statement, rejoin. Transformations:

| MySQL syntax | Transformation |
|---|---|
| `SET NAMES`, `SET FOREIGN_KEY_CHECKS`, `LOCK TABLES`, `UNLOCK TABLES`, `SET @...` | drop the line |
| `` `column` `` backtick quotes | strip or convert to `"column"` |
| `ENGINE=InnoDB DEFAULT CHARSET=... COLLATE=...` | drop |
| `AUTO_INCREMENT` | drop (SQLite auto-manages ROWID) |
| `UNSIGNED`, `COMMENT '...'`, `CHARACTER SET ...` | drop |
| `ON UPDATE CURRENT_TIMESTAMP` | drop |
| inline `KEY idx (col)` / duplicate `PRIMARY KEY` in CREATE TABLE | extract to `CREATE INDEX` |
| type mapping: `int(N)`/`bigint(N)` → `INTEGER`; `varchar(N)`/`longtext`/`mediumtext` → `TEXT`; `datetime`/`timestamp` → `TEXT`; `tinyint(1)` → `INTEGER`; `json` → `TEXT` | apply |
| `enum('a','b')` | `TEXT` (values stored as strings; model casts handle) |

This is not a complete SQL parser — it targets standard `mysqldump` output and Soul's simple
schema (~5 MB, 19 tables). On any unhandled edge case it throws a clear exception (no silent
corruption). A row-by-row Eloquent fallback is documented but implemented only if the user
finds the transform insufficient during trial.

### Restore flag: `--skip-runtime-tables`

Optional flag (default skip) to omit runtime tables during import: `sessions`, `cache`,
`cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `events`. These regenerate automatically
and stale data from a dump is undesirable. Implemented by filtering statements whose CREATE/INSERT
target those tables.

### Migration flow for existing prod data (end-user)

1. On the old prod MySQL: `./mayo db:export` → produces a zip with a MySQL `.sql` dump.
   (Or use a raw `mysqldump` `.sql`, zipped and placed under `backup/<APP_NAME>/` so `db:list`
   detects it.)
2. Deploy the new SQLite image. First-deploy auto-bootstrap creates an empty DB + default admin.
3. Upload the old backup zip via the `/backups` UI → restore → `importSql` detects MySQL →
   transforms → imports. Or CLI: `./mayo db:restore <old-backup>.zip`.
4. Restore replaces the DB (existing UI confirmation / `--no-interaction`). The transformed
   dump's `users` rows overwrite the default admin — intended (preserve original users).

### `RestoreBackup` action & `BackupController::restore`
Unchanged — they only call `Artisan::call('db:restore')`. The interface is identical; behavior
changes at the command level.

### Caveats handled
- `personal_access_tokens` (29 rows) restore is fine (Sanctum tokens remain valid).
- `migrations` table: the dump carries it, but the first-deploy bootstrap already populated it.
  Transform drops/recreates tables within the transaction, so no duplicate-key conflict.
- ULID/UUID string PKs stored as TEXT — identical to how MySQL stored them as CHAR(36).

## Section 4 — First-deploy auto-bootstrap

### Location: `.docker/start-container`
Add a pre-bootstrap step before supervisord starts, so the DB is ready before Octane/queue run.
In the "start supervisord" branch:

```bash
# Use the container's configured working_dir (set by compose), not a hardcoded path.
# (prod: /var/www, dev: /var/www/html)

# Auto-bootstrap SQLite if missing or empty
if [ ! -f database/database.sqlite ] || [ ! -s database/database.sqlite ]; then
    echo "→ SQLite DB not found/empty — bootstrapping (first deploy)"
    touch database/database.sqlite
    chmod 664 database/database.sqlite
    php artisan migrate --force
    php artisan db:seed --force
    echo "✓ Bootstrap complete (schema + admin user)"
fi
```

### Safety (no overwrite)
- Trigger condition: file missing **OR** zero bytes. If the DB exists with data → **skip
  entirely**. Never auto-migrates/seeds on a normal restart.
- After first deploy, the file lives in the `./database` volume (prod) / bind mount (dev) and
  survives container recreate. Bootstrap runs once per VPS lifetime.
- `--force` skips the confirmation prompt (non-interactive container).

### Scenarios covered

| Scenario | Behavior |
|---|---|
| First deploy on a fresh VPS (the original failure case) | File missing → touch + migrate + seed → admin `me@fariz.dev` ready → container healthy. No manual `./mayo artisan migrate`. |
| Normal container restart | File exists with data → skip → start supervisord. |
| Image update (watchtower pull) | File exists (persisted volume) → skip → keeps old data. |
| Restore old backup | First-deploy creates empty DB → user restores via UI → old data overwrites. |
| Volume lost / `down -v` | File gone → re-bootstrap (data lost; restore from backup). |

### `migrations` table
`php artisan migrate` on a freshly touched empty file runs from the first migration; Laravel
auto-creates the `migrations` tracking table. No separate `migrate:install` needed.

### Permissions
`database/` must be writable by user `app`. The dockerfile `chmod -R 775` line is extended to
include `database`. The bind-mounted `./database` host directory gets correct ownership via
Docker on `up`.

### `mayo reset`
Simplifies: delete `database/database.sqlite` + containers → `up` → auto-bootstrap re-runs.
No 15-second MySQL-ready wait.

## Section 5 — Testing, Rollout & Risk

### Testing

| Area | Strategy |
|---|---|
| Existing Pest suite | `composer test` — already SQLite `:memory:`. Primary regression signal. |
| Backup create | `./mayo db:export` → verify zip contains `db-dumps/*.sqlite.sql` (SQLite-native, not MySQL). |
| Backup restore (SQLite-native) | Backup → restore into empty DB → verify data returns. |
| Restore MySQL `.sql` | Prepare legacy MySQL `.sql` → `./mayo db:restore` → verify users, notes, tags, transactions, drawings. (User will trial-and-iterate.) |
| First-deploy bootstrap | `docker compose down -v` + remove `database/database.sqlite` → `./mayo up` → verify auto-migrate + admin user, container healthy. |
| WAL + concurrency | Hit pages while a queue job runs → no `database is locked`. `PRAGMA journal_mode` → `wal`. |
| Filament admin | Open `/filament` → browse NoteResource, TransactionResource → Eloquent queries work. |
| SSE Spotify | `GET /api/spotify/stream` → stream works (long-running worker, `max_execution_time=0`). |

### Rollout (production)

1. **Backup old prod data**: `./mayo db:export` on prod MySQL → save the zip (migration source).
   Or prepare a `mysqldump` `.sql`.
2. **Build & push** the new SQLite image to `ghcr.io/farizink/soul:latest`.
3. **On prod**: `docker image prune -a` first (disk is 92% full — reclaim ~9 GB dangling + 799 MB
   mysql image before pulling the new image). Then `./mayo update` (pull + recreate). First-deploy
   auto-bootstrap runs → empty DB + default admin.
4. **Restore old data**: upload the old backup zip via `/backups` UI → restore → MySQL `.sql`
   transformed & imported. Or `./mayo db:restore <old-backup>.zip`.
5. **Smoke test**: login, browse notes/finance/dashboard, trigger summarizer.
6. **Cleanup**: remove the `mysql:8.0` image and verify no dangling `mysql-prod-data` volume
   remains (the volume is removed when the mysql service is dropped from compose; confirm with
   `docker volume ls | grep mysql`).

### Risks & mitigation

| Risk | Mitigation |
|---|---|
| `.sql` transform fails on an edge case | Throw a clear exception; user iterates. Row-by-row Eloquent fallback documented, implemented if needed. |
| `database is locked` under write burst | WAL + `busy_timeout=5000` + single queue worker. Soul data is small; not realistic. |
| SQLite file corruption | Persisted volume + regular backups; restore from backup. |
| `pdo_sqlite` missing in base image | Verify at implementation; add `docker-php-ext-install pdo_sqlite` if needed. |
| Incomplete data migration (runtime tables) | `--skip-runtime-tables` (default skip); runtime tables auto-regenerate. |
| Watchtower recreate before data restore | First-deploy creates empty DB first; restore afterward. No race. |
| Prod disk 92% full at deploy | `docker image prune -a` before pulling the new image. |

## Benchmarks

Pre-migration baselines captured for before/after comparison:
- `docs/benchmarks/2026-08-22-baseline-mysql.md` — dev stack (861 MB app + 411 MB MySQL = 1,272 MB; dev over-estimates prod due to node file-watcher + xdebug + Swoole task-worker over-spawn).
- `docs/benchmarks/2026-08-22-baseline-prod.md` — real prod (204 MB app + 96 MB MySQL = 300 MB; 5.17 MB DB; disk 92% full).

Post-migration re-benchmark checklist (run after SQLite migration, fill the comparison table in
the prod baseline file):
1. `docker stats --no-stream` for `soul-app` (no `soul-mysql` expected).
2. cgroup `memory.current` for `soul-app`.
3. Process breakdown inside `soul-app` (ps by type).
4. `ls -lh database/database.sqlite` — file size ≈ data size.
5. `PRAGMA journal_mode` → `wal`.
6. Smoke-test: pages + queue job, no `database is locked`.
7. Fill the "SQLite (TBD)" column in `2026-08-22-baseline-prod.md` and compute delta.
8. Verify on the 1 GB VPS target (with 2 GB swap): `free -h` during peak.

Expected post-migration prod: ~200 MB total stack (app 204 MB unchanged, MySQL 96 MB → 0,
SQLite embedded ≈ 0). First-deploy init spike eliminated entirely.