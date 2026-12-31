<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Infrastructure;

use Illuminate\Contracts\Container\Container;
use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthFactory;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Guard;

/**
 * Creates (and caches) the guards defined in "kalion.auth.guards". Calls to unknown methods are forwarded to the default guard.
 *
 * The guards are resolved from the container with "Guard::class" and their name, so the implementation can be
 * replaced (e.g. `$this->app->bind(Guard::class, MyGuard::class)`, with a constructor parameter "$name").
 *
 * @mixin Guard
 */
class AuthManager implements AuthFactory
{
    /**
     * @var array<string, Guard>
     */
    protected array $guards = [];

    public function __construct(
        protected Container $container,
    )
    {
    }

    public function guard(?string $name = null): Guard
    {
        $name ??= $this->getDefaultGuard();

        return $this->guards[$name] ??= $this->resolve($name);
    }

    public function getDefaultGuard(): string
    {
        return config('auth.defaults.guard');
    }

    protected function resolve(string $name): Guard
    {
        if (! is_array(config("kalion.auth.guards.{$name}"))) {
            throw new RequiredDefinitionException(sprintf('The guard "%s" is not defined in "kalion.auth.guards".', $name));
        }

        return $this->container->make(Guard::class, ['name' => $name]);
    }

    public function __call($method, $args)
    {
        return $this->guard()->$method(...$args);
    }
}
