<?php

namespace Rainwaves\ScaleMonitorClient\Tests\Feature;

use Orchestra\Testbench\TestCase;
use Rainwaves\ScaleMonitorClient\HealthChecks\RequiredEnvHealthCheck;
use Rainwaves\ScaleMonitorClient\ScaleMonitorServiceProvider;

/**
 * Dotted entries are config keys (survive config:cache); bare entries are
 * env var names (legacy behaviour, broken by config:cache).
 */
class RequiredEnvHealthCheckTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [ScaleMonitorServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    }

    protected function tearDown(): void
    {
        putenv('SCALE_MONITOR_TEST_REQUIRED');
        unset($_ENV['SCALE_MONITOR_TEST_REQUIRED'], $_SERVER['SCALE_MONITOR_TEST_REQUIRED']);

        parent::tearDown();
    }

    public function test_a_dotted_entry_is_read_from_config(): void
    {
        config([
            'services.stripe.secret' => 'sk_test_value',
            'scale-monitor.required_env' => ['services.stripe.secret'],
        ]);

        $result = (new RequiredEnvHealthCheck)->run();

        $this->assertSame('healthy', $result->status);
    }

    public function test_a_missing_dotted_config_key_is_reported_by_its_key(): void
    {
        config(['scale-monitor.required_env' => ['services.stripe.secret']]);

        $result = (new RequiredEnvHealthCheck)->run();

        $this->assertSame('critical', $result->status);
        $this->assertStringContainsString('services.stripe.secret', (string) $result->summary);
    }

    public function test_a_dotted_entry_ignores_an_env_var_of_the_same_spelling(): void
    {
        putenv('services.stripe.secret=from-env');
        config(['scale-monitor.required_env' => ['services.stripe.secret']]);

        $result = (new RequiredEnvHealthCheck)->run();
        putenv('services.stripe.secret');

        $this->assertSame('critical', $result->status);
    }

    public function test_a_bare_name_is_still_read_from_the_environment(): void
    {
        putenv('SCALE_MONITOR_TEST_REQUIRED=set');
        config(['scale-monitor.required_env' => ['SCALE_MONITOR_TEST_REQUIRED']]);

        $this->assertSame('healthy', (new RequiredEnvHealthCheck)->run()->status);
    }

    public function test_a_missing_bare_name_is_reported(): void
    {
        config(['scale-monitor.required_env' => ['SCALE_MONITOR_TEST_REQUIRED']]);

        $result = (new RequiredEnvHealthCheck)->run();

        $this->assertSame('critical', $result->status);
        $this->assertStringContainsString('SCALE_MONITOR_TEST_REQUIRED', (string) $result->summary);
    }
}
