<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Support\Facades;

use Illuminate\Support\Facades\Facade;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthFactory;

/**
 * @method static \Thehouseofel\Kalion\Features\Auth\Infrastructure\EntityGuard guard(string|null $name = null)
 * @method static string getDefaultGuard()
 * @method static \Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity|null user()
 * @method static bool check()
 * @method static bool guest()
 * @method static int|string|null id()
 * @method static array{is: array<string, bool>, can: array<string, bool>} staticAbilities()
 * @method static \Thehouseofel\Kalion\Features\Auth\Domain\Objects\DataObjects\LoginFieldDto loginField()
 * @method static string modelClass()
 * @method static string entityClass()
 *
 * @see \Thehouseofel\Kalion\Features\Auth\Infrastructure\AuthManager
 */
class Auth extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return AuthFactory::class;
    }
}
