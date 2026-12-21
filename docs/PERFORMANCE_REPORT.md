# Sanad field performance report

Measured locally on 2026-12-21. See [baseline and methodology](PERFORMANCE_BASELINE.md). The same 12 Laravel workflows, demo seed, 4 camps, 1 approved organization, 5-person generated families and 1 additional distribution event were used before and after. PHP 8.5.14, SQLite 3.54.1 in memory, Laravel 12.77.0, Windows, one serial client, 20 warm calls plus a first call per workflow. Test-only array session and cache, bcrypt 4. No actual beneficiary records or production requests. The generated population is additional to the 50 demo individuals. Network, worker scheduling and browser rendering are excluded.

## 100,000 additional people

Each pair reads before → after. Positive percentage means p95 decreased. Queries, incremental PHP peak memory and uncompressed body bytes are medians. No parameter values were recorded.

|Workflow|p95 ms|Reduction|Queries|Peak KiB|Body B|
|---|---:|---:|---:|---:|---:|
|login|4.71 → 6.83|-45.0%|3 → 3|67.92 → 68.91|350 → 350|
|dashboard|104.4 → 67.66|35.2%|15 → 12|566.07 → 558.78|26200 → 26435|
|families|424.4 → 49.33|88.4%|13 → 11|583.03 → 557.24|29928 → 30302|
|search|45.35 → 25.69|43.4%|6 → 6|476.08 → 472.12|16071 → 16306|
|details|59.95 → 67.49|-12.6%|14 → 14|551.4 → 558.67|31850 → 32196|
|camps|51.74 → 32.38|37.4%|8 → 8|486.67 → 490.5|19263 → 19498|
|organization|31.58 → 18.2|42.4%|7 → 7|468.31 → 472.18|12698 → 12933|
|report|265.02 → 138.29|47.8%|9 → 8|486.95 → 500.91|23528 → 23766|
|csv|158.07 → 74.75|52.7%|3 → 3|79.05 → 80.01|394 → 394|
|register|4.55 → 5.49|-20.7%|8 → 8|69.7 → 70.7|378 → 378|
|edit|4.88 → 5.28|-8.2%|10 → 10|70.34 → 71.34|310 → 310|
|deliver|8.33 → 6.33|24.0%|17 → 15|72.66 → 69.51|310 → 310|

## 10,000 additional people

|Workflow|p95 ms|Reduction|Queries|Peak KiB|Body B|
|---|---:|---:|---:|---:|---:|
|login|5.34 → 4.48|16.1%|3 → 3|67.92 → 68.91|350 → 350|
|dashboard|36.92 → 29.22|20.9%|15 → 12|566.07 → 558.78|26177 → 26412|
|families|63.59 → 35.32|44.5%|13 → 11|582.91 → 557.13|29864 → 30238|
|search|19.41 → 17.09|12.0%|6 → 6|476.08 → 472.12|16071 → 16306|
|details|107.27 → 42.97|59.9%|14 → 14|551.4 → 558.67|31850 → 32196|
|camps|24.93 → 38.28|-53.5%|8 → 8|486.67 → 490.5|19259 → 19494|
|organization|20.49 → 21.99|-7.3%|7 → 7|468.31 → 472.18|12698 → 12933|
|report|36.37 → 29.87|17.9%|9 → 8|486.95 → 500.91|23500 → 23738|
|csv|14.07 → 12.58|10.6%|3 → 3|79.05 → 80.01|377 → 377|
|register|5.57 → 7.68|-37.9%|8 → 8|69.7 → 70.7|374 → 374|
|edit|8.59 → 8.2|4.5%|10 → 10|70.34 → 71.34|310 → 310|
|deliver|6.06 → 5.28|12.9%|17 → 15|72.66 → 69.51|310 → 310|

## Final 100k run

|Workflow|First ms|p50 ms|p95 ms|p99 ms|Duplicate SQL|Longest SQL ms|
|---|---:|---:|---:|---:|---:|---:|
|login|74.91|4.41|6.83|6.9|0|0.3|
|dashboard|85.17|48.42|67.66|72.15|0|32.64|
|families|47.62|40.39|49.33|51.45|0|12.03|
|search|20.22|17.01|25.69|26.06|0|0.37|
|details|47.13|39.34|67.49|72.79|0|0.39|
|camps|24.51|21.59|32.38|34.11|0|2.31|
|organization|17.65|14.98|18.2|18.67|0|0.31|
|report|59.81|61.34|138.29|184.87|0|106.57|
|csv|72.95|45.63|74.75|79.28|0|70.82|
|register|6.93|4.22|5.49|6.16|1|0.16|
|edit|5.39|4.84|5.28|6.04|2|0.11|
|deliver|8.73|5.8|6.33|6.63|1|1.47|

Final measurements use the last complete, resource-bounded run after the people-count join and verification index change. Individual runs were noisy. The p99 is the maximum of just 20 samples. The test process ran under a 192 MiB PHP memory limit for the larger runs. The native SQLite heap is separate. The first request per workflow is not a forced full cold start. The dashboard has no persistent response cache. The 100k login, details, registration and edit p95 values rose. The differences are descriptive, with no statistical claim. Repeated authorization checks inside transactions remain deliberate. A redirect's measured body excludes the destination. The registration and edit comparisons preserve the original request parameters for comparability. New idempotency and edit tokens have functional tests, their extra cost is NOT MEASURED.

## Scaling run after changes

|Workflow|10k p95 ms|100k|500k|1M|1M queries|
|---|---:|---:|---:|---:|---:|
|login|4.48|6.83|7.75|7.27|3|
|dashboard|29.22|67.66|205.03|432.22|12|
|families|35.32|49.33|99.59|143.48|11|
|search|17.09|25.69|23.26|22.01|6|
|details|42.97|67.49|45.71|45.69|14|
|camps|38.28|32.38|31.12|35.3|8|
|organization|21.99|18.2|18.06|16.97|7|
|report|29.87|138.29|286.28|575.01|8|
|csv|12.58|74.75|333.32|568.74|3|
|register|7.68|5.49|5.77|4.68|8|
|edit|8.2|5.28|6.37|9.96|10|
|deliver|5.28|6.33|12.84|21.53|15|

Baseline at 500k and 1M is NOT MEASURED. The 1M run included 200,000 additional households and 50,000 event rows. A live dashboard at 432.22 ms and report at 575.01 ms exceed the aspirational 300 ms dashboard and 500 ms list thresholds. CSV takes 568.74 ms including file generation. Enable the private export worker where appropriate. Single-user timings cannot establish concurrent throughput. The synthetic layout has few camps and does not test thousands of separate tenants, variable latency or production password cost.

## Browser resources

|Public landing page source references|Before B|After B|
|---|---:|---:|
|Initial JavaScript|19066|6518|
|Two stylesheets|34961|35472|
|Three local font files, if all requested|676220|209492|

FontTools converted each original font to WOFF2 and the Unicode maps matched. The original TTFs remain fallback resources. The assistant is loaded on demand. Its first use fetches the 6,365-byte script and guide data separately. The inbox, photo editor and recoverable submission scripts load only on applicable pages. A public page references four initial CSS/JS files instead of five. Actual wire bytes, requests, cache hit ratios in production, LCP, INP, CLS, rendering time and field p75 are NOT MEASURED. No npm build pipeline exists. No minified production bundles were generated. Static compression is prepared for Nginx. The inbox skips hidden/offline ticks. The chat checks at 10 seconds or 30 with Save-Data, contacts at 25 and the badge at 60. A contacts refresh returns a fragment. Offline and interrupted submissions were simulated in a DOM test with no real network.

## Reproduction

- Run `php artisan test` in the isolated PHPUnit environment. Run `php vendor/bin/phpunit tests/Performance/ConcurrentDelivery.php` separately. This creates a new temporary database, synchronizes two PHP workers at the same receipt, validates one audit event, exercises a backup and restore, reverses and reapplies the two migrations, and processes a released database queue job.
- Set `$env:SANAD_BENCH_SIZE='10000'` then run `php -d memory_limit=192M vendor/bin/phpunit tests/Performance/FieldBenchmark.php`. Review tmp/field-10000.json. The harness asserts query budgets for five workflows. Increase only with free memory and an external resource guard. Large runs were monitored every 3.5 seconds with stop conditions of 700,000 KiB free host RAM, 1,750 MiB process working set or 300 seconds per run.
- `node --test tests/Performance/field-ui.cjs` uses development-only jsdom 26. Point NODE_PATH to a temporary install. The production application has no Node dependency. Run Node syntax checks for all public scripts.
- Excel, server-side PDF, bulk imports and separate inventory reconciliation are NOT MEASURED because the project has no such workflows. Browser receipt printing and CSV are preserved. No static analyzer is configured. No production deployment, TLS, FPM, Redis, external email, MySQL or real device testing was performed.
