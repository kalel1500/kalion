<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Core\Infrastructure\Utilities\Config;

use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\KalionConfig;
use Thehouseofel\Kalion\Tests\TestCase;

class KalionConfigOverrideTest extends TestCase
{
    public static function notOverridableKeys(): array
    {
        return [
            'register_routes' => ['kalion.provider.register_routes'],
            'auth enabled'    => ['kalion.auth.enabled'],
            'registration'    => ['kalion.auth.registration'],
            'password_reset'  => ['kalion.auth.password_reset'],
        ];
    }

    #[Test]
    #[DataProvider('notOverridableKeys')]
    public function the_keys_read_before_applying_the_overrides_cannot_be_overridden(string $key): void
    {
        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage($key);

        KalionConfig::override(['kalion.auth.fake' => true, $key => false], 'tests');
    }

    #[Test]
    public function a_rejected_override_is_not_registered(): void
    {
        try {
            KalionConfig::override(['kalion.auth.fake' => true, 'kalion.auth.enabled' => false], 'tests');
        } catch (InvalidValueException) {
        }

        $this->assertArrayNotHasKey('tests', KalionConfig::getRegistry());
    }

    #[Test]
    public function the_package_migrations_are_not_loaded_by_default(): void
    {
        $this->assertNotContains(KALION_PATH . '/database/migrations', $this->app['migrator']->paths());
    }

    #[Test]
    #[DefineEnvironment('overrideRunMigrations')]
    public function the_run_migrations_override_is_respected(): void
    {
        $this->assertContains(KALION_PATH . '/database/migrations', $this->app['migrator']->paths());
    }

    protected function overrideRunMigrations($app): void
    {
        KalionConfig::override(['kalion.provider.run_migrations' => true], 'tests');
    }
}