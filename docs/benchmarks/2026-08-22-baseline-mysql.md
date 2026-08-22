# Memory Baseline — MySQL Stack (pre-SQLite migration)

**Captured**: 2026-08-22
**Stack**: dev (docker-compose.yml) — `soul-app-1` (Octane Swoole) + `soul-mysql` (MySQL 8.0)
**Purpose**: Baseline before migrating DB to SQLite. After migration, re-benchmark and compare.
**Containers uptime at capture**: 13 days (started 2026-08-08)

> **Important caveat — dev vs prod**: This baseline is the **dev** stack.
> Dev Octane runs with `--watch` + a **node file-watcher** process (~53 MB) that does NOT exist
> in production. Prod also sets `DOCKER_WORKERS=auto` (resolves to 4 in image) vs dev's hardcoded 4.
> The node file-watcher and xdebug (dev only) inflate dev memory vs prod. Treat dev numbers as an
> upper bound; prod is expected lower by ~50-90 MB (no node watcher, no xdebug).

---

## Host (development machine, NOT the 1GB VPS)

| Metric | Value |
|---|---|
| MemTotal | 30 GiB |
| MemAvailable | ~21 GiB |
| SwapTotal | 8 GiB (308 MiB used) |

Host has ample RAM; the OOM problem is specific to the **1 GB VPS target**, not this dev box.

---

## Per-container memory (docker stats, no-stream)

| Container | MEM Usage | MEM % | CPU % | PIDs | Net I/O | Block I/O |
|---|---|---|---|---|---|---|
| soul-app-1 | 836 MiB | 2.65% | 2.45% | 42 | 1.01GB / 561MB | 50.4MB / 99.2MB |
| soul-mysql | 387 MiB | 1.19% | 1.23% | 40 | 562MB / 1.01GB | 28.4MB / 17GB |
| **Combined** | **~1,223 MiB** | | | 82 | | |

## Cgroup-accurate memory (memory.current — real resident footprint)

| Container | memory.current |
|---|---|
| soul-app-1 | **861 MB** |
| soul-mysql | **411 MB** |
| **Combined** | **~1,272 MB** |

> cgroup `memory.current` is the true footprint (deduplicates shared pages).
> The dev box's own overhead (other containers: hilir, sippmas, openclaw) is excluded here.

---

## soul-app-1 process breakdown (RSS, sum-by-type)

> RSS sum (1294 MB) > cgroup (861 MB) because shared library pages are counted per-process.
> cgroup is authoritative for "how much RAM this container really holds."

| Component | RSS | Procs |
|---|---|---|
| supervisord | 18.8 MB | 1 |
| Octane master | 55.8 MB | 1 |
| Octane manager | 18.7 MB | 1 |
| Octane workers | 213.4 MB | 6 |
| Octane task workers | 837.8 MB | 18 |
| queue worker | 90.1 MB | 3 |
| node file-watcher (DEV ONLY) | 52.9 MB | 1 |
| scheduler loop | 6.6 MB | 1 |
| **RSS sum (app)** | **1,294 MB** | 32 |

**Notes**:
- Octane spawned **18 task workers** + 6 worker processes — far more than the configured 4.
  Swoole task workers are spawned on-demand for async tasks and persist. This is the dominant
  memory consumer in the app container (~838 MB RSS, heavily shared).
- `--watch` (dev only) adds the node file-watcher; **prod does not have this**.
- queue worker shows 3 procs (parent + forked children during job processing).

## soul-mysql internals

| Variable | Value |
|---|---|
| innodb_buffer_pool_size | 128 MB (default, untuned) |
| innodb_log_buffer_size | 16 MB |
| key_buffer_size | 8 MB |
| max_connections | 151 |
| performance_schema | ON (overhead ~80-100 MB) |
| table_definition_cache | 2000 |
| table_open_cache | 4000 |
| thread_stack | 1 MB |

| Global status | Value |
|---|---|
| Innodb_buffer_pool_bytes_data | 22 MB (of 128 MB allocated — mostly empty) |
| Threads_connected | 2 |
| Open_tables | 176 |
| Uptime | 1,180,034 s (~13.7 days) |

**cgroup memory.stat (soul-mysql)**:
- anon (anonymous): 393.8 MB ← the bulk of MySQL RSS
- file: 32.8 MB
- pagetables: 1.2 MB
- slab: 1.7 MB

> MySQL holds **~394 MB anonymous memory** despite a <1 MB database. The InnoDB buffer pool
> (128 MB) + performance_schema (~80-100 MB) + per-connection/thread stacks + MySQL server
> overhead dominate. This is essentially **fixed overhead independent of data size** — the
> 1 GB VPS cannot absorb this plus the app container.

---

## Database size

| Metric | Value |
|---|---|
| Total DB size | **0.95 MB** (19 tables) |
| Largest table | drawings: 0.38 MB (2 rows, Excalidraw payloads) |
| notes | 78 rows, 0.11 MB |
| taggable_relations | 138 rows, 0.02 MB |
| personal_access_tokens | 29 rows |
| files | 17 rows |
| users | 4 rows |

**The entire database is < 1 MB.** MySQL's ~394 MB resident memory is pure overhead —
~400x the data size. SQLite will hold this in a single ~1 MB file with negligible resident
memory (kernel page cache, paged in on demand).

---

## Docker image sizes (disk)

| Image | Size |
|---|---|
| soul-dev (dev) | 1.5 GB |
| ghcr.io/farizink/soul:latest (prod) | 2.07 GB |
| mysql:8.0 | 1.08 GB |

After SQLite migration, the **mysql:8.0 image (1.08 GB) is no longer pulled**, saving ~1 GB
disk on the VPS as well.

---

## Summary table for post-migration comparison

| Metric | MySQL baseline | SQLite (TBD) | Delta |
|---|---|---|---|
| soul-app container (cgroup) | 861 MB | TBD | |
| DB container (cgroup) | 411 MB | 0 (no container) | -411 MB |
| **Total containers** | **1,272 MB** | **TBD** | |
| DB image disk | 1.08 GB | 0 | -1.08 GB |
| DB resident mem vs data | 394 MB / 0.95 MB | TBD / ~1 MB | |
| DB process count | ~40 (mysql) | 0 (embedded) | -40 |

## Re-benchmark checklist (run AFTER SQLite migration)

1. `docker stats --no-stream` for `soul-app-1` (no soul-mysql expected)
2. cgroup `memory.current` for `soul-app-1`
3. Process breakdown inside `soul-app-1` (ps by type)
4. `ls -lh database/database.sqlite` — confirm file size ~ matches data
5. Confirm WAL mode active: `docker exec soul-app-1 sqlite3 database/database.sqlite "PRAGMA journal_mode;"`
6. Smoke-test: hit a few pages, run a queue job, check no "database is locked"
7. Fill the "SQLite (TBD)" column above and compute delta
8. Verify on 1GB VPS target (with 2GB swap): `free -h` during peak