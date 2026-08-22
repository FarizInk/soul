# Memory Baseline — Production (MySQL stack, real prod VPS)

**Captured**: 2026-08-21T19:22:10Z
**VPS**: 3.8 GB RAM (NOT the 1 GB target — this is a different, already-running prod VPS)
**Stack**: prod (`docker-compose.prod.yml`) — `soul-app` (ghcr.io/farizink/soul:latest, Octane Swoole) + `soul-mysql` (mysql:8.0)
**Note**: The 1 GB VPS is the *deployment target that failed on first deploy*. This file captures the
healthy prod baseline for comparison. Steady-state numbers here are what SQLite must beat.

---

## Host (prod VPS — 3.8 GB, memory-stressed)

| Metric | Value |
|---|---|
| MemTotal | 3.8 GiB |
| MemAvailable | **912 MiB** ← low; host is under memory pressure |
| SwapTotal | 8 GiB (all **zram** — compressed in RAM, not disk) |
| Swap used | 2.7 GiB |
| Disk | **54G / 58G used = 92%** ← critically full, 4.8G free |

> zram swap = swap backed by compressed RAM, not disk. It trades CPU for effective memory
> density. The 2.7 GiB "swapped" is actually compressed in RAM. Real free headroom is thin.

Other containers sharing this VPS: h-app (next), suwayomi, stremio, cobalt, uptime-kuma,
umami + postgres, watchtower, openspeedtest. Soul is one of ~11 workloads.

---

## Per-container memory (PROD — steady state)

| Container | docker stats | cgroup memory.current |
|---|---|---|
| soul-app | 186 MiB | **204 MB** |
| soul-mysql | 79 MiB | **96 MB** |
| **Combined** | ~265 MiB | **~300 MB** |

### ⚠️ vs DEV baseline (huge difference)

| Container | DEV cgroup | PROD cgroup | Why |
|---|---|---|---|
| soul-app | 861 MB | **204 MB** | dev had 16 task workers (Swoole over-spawn) + node file-watcher + xdebug; prod has 4+4, no node, no xdebug |
| soul-mysql | 411 MB | **96 MB** | prod buffer pool mostly empty (5 MB data), likely zram-compressed; dev was warmed/uncapped |
| **Total** | 1,272 MB | **300 MB** | |

> The dev baseline massively overestimated prod. Production steady-state is **~300 MB** for the
> whole soul stack — modest. The 1 GB VPS failure was NOT steady-state OOM; it was the
> **MySQL first-init transient spike** (~400-600 MB) + **password-not-set → unhealthy** +
> thin headroom. Steady state would likely have fit in 1 GB.

---

## soul-app process breakdown (PROD)

| Component | RSS | Procs |
|---|---|---|
| supervisord | 7.8 MB | 1 |
| Octane master | 11.6 MB | 1 |
| Octane manager | 6.6 MB | 1 |
| Octane workers | 83.8 MB | 4 |
| **Octane task workers** | **103.1 MB** | **4** ← idle, app never uses Octane::concurrently() |
| queue worker | 10.8 MB | 3 |
| scheduler loop | 5.5 MB | 1 |
| **RSS sum** | **234 MB** | |
| **cgroup (real)** | **204 MB** | (shared pages dedup) |

`DOCKER_WORKERS=auto` → resolves to **4 workers + 4 task workers**.
`--task-workers=auto` in `runner.sh` → 4 task workers, all idle (verified: app has zero
`Octane::concurrently()` / `->task()` calls).

**Confirming the dev finding at prod scale**: 4 task workers (~103 MB RSS, ~50 MB of real
cgroup footprint after sharing) are pure waste. `--task-workers=0` is safe and reclaims them.

No xdebug (confirmed off). No node file-watcher. `memory_limit=256M`, `opcache=128M`.

---

## soul-mysql (PROD)

| Variable | Value |
|---|---|
| innodb_buffer_pool_size | 128 MB (default) |
| performance_schema | ON |
| max_connections | 151 |

| Status | Value |
|---|---|
| DB size | **5.17 MB** (19 tables) — real prod data, ~5× dev's 0.95 MB |
| cgroup memory.current | **96 MB** |

> 96 MB resident for a 5 MB database — ~19× overhead, but far less than dev's 411 MB because
> the buffer pool is cold (5 MB data can't fill 128 MB) and zram compresses the rest. On the
> 1 GB VPS (no zram, no headroom) the cold-start init spike is the killer, not this steady state.

---

## Docker images (PROD disk — 92% full!)

| Image | Size |
|---|---|
| ghcr.io/farizink/soul:latest | 1.59 GB |
| ghcr.io/farizink/soul:\<none\> × 5 (dangling!) | ~7.95 GB ← **watchtower not pruning old images** |
| mysql:8.0 | 799 MB |
| mysql:\<none\> (dangling) | 786 MB |

> **Disk is 92% full (4.8 GB free).** ~8 GB of dangling soul images + 786 MB dangling mysql
> = ~9 GB reclaimable via `docker image prune`. This is urgent and orthogonal to SQLite, but
> SQLite removes the mysql image (799 MB) permanently and stops future mysql pulls.

---

## Summary: DEV vs PROD vs target (SQLite)

| Metric | DEV | PROD | SQLite target |
|---|---|---|---|
| soul-app cgroup | 861 MB | 204 MB | ~120-150 MB (no task workers, 2 workers) |
| DB cgroup | 411 MB | 96 MB | 0 (embedded, no container) |
| **Total stack** | 1,272 MB | **300 MB** | **~120-150 MB** |
| DB image disk | 1.08 GB | 799 MB | 0 |
| First-deploy DB init spike | ~600 MB | n/a | ~0 (SQLite touch + migrate) |

**SQLite on the 1 GB VPS target**: ~150 MB stack + ~200 MB OS = ~350 MB, comfortably under
1 GB even without swap. The first-deploy problem disappears entirely (no MySQL init, no
password bootstrap, auto-migrate+seed).

---

## Action items surfaced (beyond SQLite migration)

1. **`--task-workers=0`** — confirmed waste in prod (4 idle procs). Fold into SQLite migration
   (same `runner.sh`/dockerfile touched).
2. **`docker image prune -a`** on prod VPS — reclaim ~9 GB dangling images, disk is 92% full.
3. **Watchtower image pruning** — 5 dangling soul images indicate watchtower updates aren't
   cleaning up. Consider `--cleanup` flag or schedule `docker image prune`.
4. **1 GB VPS had no zram swap** — even post-SQLite, add 2 GB swap as safety net on the target.