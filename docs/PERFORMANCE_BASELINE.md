# Field benchmark before changes

The local Windows installation uses Laravel 12.77.0, project PHP 8.5.14 and SQLite 3.54.1. The browser receives Blade HTML, local fonts, CSS and plain JavaScript. No frontend package manifest, Vite bundle, API layer, Livewire, Redis service, application jobs or production server definitions were found. The existing database session and cache drivers and synchronous queue remain supported. Existing data and uncommitted features were retained. No AGENTS.md was found.

The isolated command is `php vendor/bin/phpunit tests/Performance/FieldBenchmark.php` with SANAD_BENCH_SIZE set to 10000 or 100000 in PowerShell. It refuses a non-testing environment or persistent database and writes only metrics and SQLite plan descriptions under tmp. It runs migrations on an empty SQLite in-memory connection and seeds demo data, four camps, an approved organization and five-person households. The large run adds 20,000 families, 100,000 people and 5,000 distribution records to 50 demo families and people. Laravel test kernel, array session/cache, bcrypt cost 4, synchronous queue, no TLS, navigation, network, or follow-up redirects. Measurements include Blade rendering and CSV consumption. Fresh actor object per request, one first call and 20 warm samples in sequence. Nearest rank, p99 is the maximum at this sample size. First call is not an OS cold boot. Peak is incremental PHP allocator usage above each request start, excluding the SQLite native heap. Duplicates match SQL and bindings within one request. No SQL or bindings are saved.

|100k added people|First ms|p50|p95|p99|Queries|Duplicates|Max SQL ms|Peak KiB|Bytes|
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
|login|57.65|3.93|4.71|5.44|3|0|0.19|67.92|350|
|dashboard|108.25|82.47|104.4|206.47|15|0|53.54|566.07|26200|
|families|397.35|368.4|424.4|443.52|13|0|355.94|583.03|29928|
|search|37.45|38.34|45.35|45.91|6|0|26.71|476.08|16071|
|details|41.6|48.22|59.95|72.01|14|0|1.09|551.4|31850|
|camps|30.56|34.57|51.74|77.77|8|0|25.46|486.67|19263|
|organization|29.74|23.88|31.58|40.63|7|0|0.68|468.31|12698|
|report|459.68|210.71|265.02|349.25|9|0|146|486.95|23528|
|csv|83.47|86.31|158.07|160.84|3|0|154.1|79.05|394|
|register|6.4|4.08|4.55|5.25|8|1|0.12|69.7|378|
|edit|5.05|4.64|4.88|4.91|10|2|0.09|70.34|310|
|deliver|10.04|7.4|8.33|8.8|17|2|0.85|72.66|310|

## Priorities based on plans

1. Retain the allocation locks and guard against duplicate submissions and stale edits.
2. Address repeated active-person scans on the camp page, the correlated head lookup in search, and the duplicate materialization of coverage and people for the report count.
3. Cache public address reference data only. Keep live eligibility and account decisions authoritative. Bound export and queue work.
4. Reduce 676,220 bytes of font files and unnecessary background polling. Add feedback for lost connections.
5. Prepare deployment, telemetry and recovery instructions, then rerun the same workloads.

Excel and server PDF workflows do not exist. Their metrics, field Web Vitals, network waterfalls and production cache rates are NOT MEASURED.
