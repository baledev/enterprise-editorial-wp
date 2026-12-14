# Reconciliation closeout: epic #64

- **Date:** 2026-12-14.
- **Verified code:** `5693f50` (`main`), compared with tag `baseline-weeks-1-5` (`0eebcea`) where stated.
- **Result:** the migration is complete and the parity checks on behaviour pass. **The performance limit is not met** on the topic archive (#81).

## 1. Issues and pull requests

| Issue | Content | PR |
| --- | --- | --- |
| #57 | Audit and baseline tag | #65 |
| #58 | Scaffold mapping | #66 |
| #67 | PHP 8.4 | #71 |
| #59 | Scaffold structure, must-use plugin | #72 |
| #68 | `10up/wp-framework` | #73 |
| #69 | PHPStan | #75 |
| #70 | Missing `vendor/` guard | #76 |
| #60 | Blocks built by 10up Toolkit | #77 |
| #61 | Lint and CI | #78 |
| #62 | Theme port, block styles in CSS | #79 |
| #63 | ADRs, README, roadmap | #80 |

## 2. Verification suite

Run in the working copy, host Node 24.24.0. Every command exited 0.

| Command | Result |
| --- | --- |
| `npm ci` | Installed |
| `composer install` (root and plugin) | Installed from the lock files |
| `npm run build` | Compiled |
| `composer lint` | No findings |
| `composer static` | `[OK] No errors` (with the baseline, #74) |
| `npm run lint:js`, `npm run lint:style` | No findings |
| `npm run test:unit` | 7 of 7 passed |

## 3. Parity checks

Runtime checks ran in two throwaway wp-env clones (baseline tag and `5693f50`), one at a time, with the same database dump (5,001 published posts), Redis 7 on and `/index.php/%postname%/` permalinks. The local database of the working copy was not used. `plugin list` showed `pulsetech-core-loader` as `must-use`, and `theme list` showed `pulsetech-theme` active.

| Check | Result |
| --- | --- |
| 1. Home, topic archive, Topic Collection page, article | 200. No PHP messages in the HTML or the container log. No warning or notice flag on the Query Monitor admin bar item |
| 2. Five blocks: insert, edit, save, reload (headless Chromium) | All valid, no console errors, no failed requests |
| 2. Content saved by the baseline build, plus Callout v1 markup, opened on `5693f50` | All blocks valid, saves and reloads. The v1 Callout is saved with the current markup |
| 3. REST | Anonymous pin 401. Contributor on another user's post 403, own draft 200. `per_page=9999` 400, `?id=abc` 400, non-numeric ID in the path 404 (as in the audit) |
| 4. `Cache-Control` | `public, max-age=60, s-maxage=300, stale-while-revalidate=600` for anonymous visitors on all four pages, none on search. Logged in: `no-cache, must-revalidate, max-age=0, no-store, private` |
| 5. Query count and k6 | Query count identical. p95 over the limit on the archive, see section 4 |
| 6. `seed-topics.php` | `Success: Seed complete.` |

## 4. Performance

k6 (`loadtest.js`, 20 VUs, 30 s, Query Monitor off), runs interleaved as after, base, base, after, after, base. Median of 3, range in brackets. All k6 checks passed.

| `TARGET` | Metric | Baseline | After | Change |
| --- | --- | --- | --- | --- |
| `archive` | p95 latency | 177 ms (171-184) | 214 ms (184-220) | **+21%** |
| `archive` | req/s | 156 (150-159) | 136 (133-153) | -13% |
| `page` | p95 latency | 154 ms (151-157) | 169 ms (165-183) | +9% |
| `page` | req/s | 183 (181-188) | 172 (160-174) | -6% |
| `rest` | p95 latency | 96 ms (91-107) | 106 ms (99-109) | +10% |
| `rest` | req/s | 304 (293-319) | 277 (275-293) | -9% |

Queries per request, counted with `get_num_queries()` at shutdown by a temporary must-use plugin in the clones, after `redis-cli flushall` (cold) and on a later request (warm):

| URL | Baseline cold / warm | After cold / warm |
| --- | --- | --- |
| Topic archive | 24 / 0 | 24 / 0 |
| Topic Collection page | 23 / 0 | 23 / 0 |
| Article | 19 / 0 | 19 / 0 |

In one baseline run the warm request still ran 8 to 10 queries. The other two baseline runs and all three runs after the migration show 0. These counts are not comparable with the Query Monitor totals in the audit and the performance report, which were collected differently.

The archive result agrees with both sessions of #63 (+24% and +21%, see [the performance report](../performance-report.md#after-migration-issue-63)). The cause was not isolated. The owner of the repository approved closing the epic with this open, tracked in #81.

**Update (2026-12-14, #81):** the cause is the class discovery of ADR-019, about 2 ms per request. A new session measured the archive p95 at +5% and +8%, within the limit, and the cost is accepted. The +21% was not reproduced. See [the performance report](../performance-report.md#archive-latency-investigation-issue-81).

## 5. Still open

| Item | Where |
| --- | --- |
| 10 PHPStan findings in the baseline | #74 |
| Right-to-left layout was never tested; the Toolkit rewrites logical properties and emits no RTL file | `01-mapping.md`, R9 |
| Blocks lose part of their styling under another theme (read from the CSS, not run) | #79 |
| `npm start` watches the plugin only | README, "Daily commands" |

The next work is Week 6 in [the roadmap](../roadmap.md).
