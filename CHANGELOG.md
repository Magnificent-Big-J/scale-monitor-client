# Changelog

## v1.5.1 — 2026-12-28: security review fixes

- Read the release identifier from the new `scale-monitor.release` config key (`APP_RELEASE`) instead of calling `env()` at runtime, which returned `null` after `php artisan config:cache`.
- `VerifyScaleMonitorSignature` claims the nonce only after the HMAC verifies, so an unsigned request can no longer burn a nonce the real caller is about to use. Replays of a signed request are still rejected.
- `RequiredEnvHealthCheck`: entries in `required_env` containing a dot (`services.stripe.secret`) are read with `config()` and survive `config:cache`. Bare names keep the `env()` lookup for backward compatibility; the README explains why to prefer config keys.
- Refuse a non-HTTPS `base_url` outside the `local` and `testing` environments. Telemetry records `rejected` / `insecure_base_url` and sends nothing; `scale-monitor:ping` fails.
- Declare the `illuminate/cache` and `illuminate/database` dependencies the package already used, and simplify the PHP constraint to `^8.3`.
- Remove the unused `SerializesModels` trait from `PushScaleMonitorTelemetry`. Queued jobs serialized by v1.5.0 still unserialize: the job never held models.
- `SECURITY.md` now points to GitHub private vulnerability reporting. README: drop internal planning references, say that the health route must be registered by the host app (the dependencies route is automatic), and document `release`, `required_env` and the always-on built-in redaction keys.
- CI: pin GitHub Actions to commit SHAs, and add Pint (`--test`) and PHPStan/Larastan level 5 to the quality job.
- Report `client_version` 1.5.1 when Composer's installed version is unavailable.

## v1.5.0 — 2026-10-22: R04 delivery reliability, R06 sender boundaries

- Retry transient failures only in real asynchronous workers, with bounded attempts/delays, jitter, stable event identity/body/occurrence and fresh signatures. Keep synchronous sends/deploy markers single-attempt and fail-open; refuse redirects and count only HTTP 202 as acceptance.
- Add bounded private local outcome counters and a read-only `scale-monitor:delivery-status` command. No exception/response content, bodies, destinations or credentials are retained in this evidence; counters are best-effort, not an outbox or delivery guarantee.
- Sanitize before queue serialization and transmission, including legacy jobs. Replace exception/failed-job text with safe summaries while preserving historical error grouping. Use safe health-check exception codes and scrub custom text before length limits; omit raw transport/ping error content.
- Add real database-worker/loopback HTTP 503, 429 and timeout recovery, permanent rejection, redirect and exhaustion checks, plus synthetic-secret boundary regressions. Receiver R06 should deploy before SDK release and reviewed staged consumer upgrades.
- Report `client_version` 1.5.0 when Composer's installed version is unavailable (the fallback still said 1.3.1 in v1.4.0).

## v1.4.0 — 2026-10-15

- Add a signed `GET /api/monitoring/v1/dependencies` endpoint, registered automatically behind `scale-monitor.signature`. It returns the deployed release's locked Composer and npm package versions (with development packages flagged) and a SHA-256 of each lock file, so Scale Monitor can check them against published security advisories. No network calls, no file contents beyond names, versions and digests.
- A missing or unreadable lock file is reported as absent (`null`), never as an empty package list.
- Disable the route with `SCALE_MONITOR_DEPENDENCIES_ROUTE=false`. Existing telemetry, health and configuration contracts are unchanged.

## v1.3.1 — 2026-10-15

- Identify S3 providers from the endpoint resolved by Laravel's AWS client when no disk endpoint is explicitly configured. Default AWS endpoints identify Amazon S3; recognized SDK endpoint overrides preserve Supabase and DigitalOcean Spaces identification.
- Keep unrecognized endpoints and unsupported adapters unverified. Public URLs, disk names and credential variable names do not establish provider identity.
- Endpoint inspection performs no storage request and does not resolve credentials. Measured write/read/delete health remains independent of provider identification; consumer requirements and telemetry contracts are unchanged.

## v1.3.0 — 2026-10-12

- Register an enabled-only local scheduler callback every minute. Its persistent UTC marker records actual schedule execution independently of queued telemetry; manual heartbeats do not refresh it. Stopped cron remains critical until real execution recovers. Legacy markers remain supported; missing, invalid, future and cache-failure evidence retain their distinct states.
- Add explicitly named storage disk checks labelled by provider (local, Amazon S3, Supabase or DigitalOcean Spaces). Only configured, selected disks are probed; a named default replaces the generic check.
- Probe reserved unique objects with verified write/read/delete results, cleanup after failures, latency, isolated S3 connect/request timeouts and disabled transport retries. Missing, unsupported and read-only disks stay unmeasured; failed cleanup is critical.
- Keep telemetry contracts and PHP/Laravel requirements unchanged.

## v1.2.1 — 2026-10-11

- Correct scheduler heartbeat age when Carbon returns signed date differences: stale evidence now reports critical instead of a negative healthy age.
- Treat malformed or excessively future heartbeat timestamps as unverified/degraded; missing evidence remains skipped.
- Correct the Laravel API route example to account for its existing `/api` prefix.
- PHP/Laravel compatibility requirements and the telemetry contract are unchanged.

## v1.2.0 — 2026-10-08

- Attach bounded, read-only runtime evidence to scheduler heartbeats: client/PHP/framework versions, release SHA when available, telemetry queue backlog and Horizon status.
- Distinguish Horizon's reported worker count from actual worker children observed in the application process directory. Unverifiable counts stay unknown.
- Never report credentials, host paths, process arguments or user data. Collection failures preserve heartbeat delivery; existing large metadata is retained without exceeding the receiver's limit.
- Optional `SCALE_MONITOR_RUNTIME_METADATA=false` keeps the original metadata behavior. No new schedules or business jobs are installed.

## v1.1.2 — 2026-10-08

- Send metric samples with their original observation time and preserve zero values.
- Send custom-event kind/title/message fields required by the server; existing event calls remain supported, with an optional message argument.
- Map legacy low severity to the server's info severity, and preserve string-zero messages/codes.
- Configure metric thresholds in Scale Monitor; client-supplied threshold fields do not create or alter server definitions.

## v1.1.1 — 2026-10-08

- Capture UTC occurrence time and event ID before queueing, preserving both through serialization and retries. Delayed heartbeats now retain their original time.
- Use the queue envelope creation time for older serialized jobs when available.
- Ignore failed Scale Monitor transport jobs in the failed-job listener to prevent recursive telemetry. Business job failures continue to report.
- Verified with 45 tests and 76 assertions.

## v1.1.0 — 2026-09-28

Added `HealthCheckRegistry::registerCheckGroup()` — found while switching SHC over from its own
hand-written implementation to this package: SHC's deep-health payload comes from one existing
scheduled command's cached results, a variable, not-known-ahead-of-time number of checks from one
source. `registerCheck()` can't express that (one key maps to exactly one result, always). A
group's runner returns `list<CheckResult>`; each one still appears individually in the payload,
exactly as if registered on its own, and a broken group reports one critical entry instead of
crashing the whole response (same safety net `registerCheck()`'s closures already had).

## v1.0.0 — 2026-09-28

Initial release. Extracted from Smart Helpers Center's own hand-written Scale Monitor integration
(`Shc` repo, SM-306) once it was proven working end to end in production — see that repo's own
CLAUDE.md "Scale Monitor integration (SM-306)" section for the acceptance history this package
inherits.

- `ScaleMonitor::heartbeat()/error()/failedJob()/metric()/event()/deployment()` — the six
  telemetry endpoints, all fail-open.
- `VerifyScaleMonitorSignature` middleware + `HealthController` + `HealthCheckRegistry` for the
  deep-health pull (full integration mode), with seven built-in checks.
- `ReportsToScaleMonitor` exception-handler trait (min-severity + sampling gates).
- `ReportFailedJobToScaleMonitor` listener.
- `scale-monitor:ping`, `scale-monitor:heartbeat`, `scale-monitor:deployment` artisan commands.
