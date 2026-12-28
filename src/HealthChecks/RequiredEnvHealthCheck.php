<?php

namespace Rainwaves\ScaleMonitorClient\HealthChecks;

use Rainwaves\ScaleMonitorClient\Contracts\HealthCheck;
use Rainwaves\ScaleMonitorClient\Support\CheckResult;

/**
 * APP_KEY is always checked unconditionally (a missing one breaks
 * encryption/signed URLs/sessions app-wide). Anything beyond that is the
 * host app's own list — config('scale-monitor.required_env', []) — since
 * this package has no way to know which other env vars a given app
 * actually depends on.
 *
 * An entry containing a dot (`services.stripe.secret`) is read with config(),
 * which keeps working after `php artisan config:cache`. A bare name
 * (`STRIPE_SECRET`) is read with env(), which returns null once config is
 * cached, so it reports missing in most production deploys. Bare names are
 * kept only for backward compatibility; env var names never contain dots, so
 * the two forms can't collide.
 */
class RequiredEnvHealthCheck implements HealthCheck
{
    public function key(): string
    {
        return 'required_env';
    }

    public function run(): CheckResult
    {
        $missing = [];

        if (blank(config('app.key'))) {
            $missing[] = 'APP_KEY';
        }

        foreach (config('scale-monitor.required_env', []) as $variable) {
            $value = str_contains($variable, '.') ? config($variable) : env($variable);

            if (blank($value)) {
                $missing[] = $variable;
            }
        }

        if ($missing !== []) {
            return CheckResult::critical($this->key(), 'Missing required env vars: '.implode(', ', $missing), errorCode: 'REQUIRED_ENV_MISSING');
        }

        return CheckResult::healthy($this->key(), 'Every required env var is set.');
    }
}
