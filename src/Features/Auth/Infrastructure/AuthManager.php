<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Infrastructure;

use Illuminate\Contracts\Container\Container;
use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthFactory;

/**
 * Creates (and caches) the guards defined in "kalion.auth.guards". Calls to unknown methods are forwarded to the default guard.
 *
 * @mixin \Thehouseofel\Kalion\Features\Auth\Infrastructure\EntityGuard
 */
class AuthManager implements AuthFactory
{
    /**
     * @var array<string, EntityGuard>
     */
    protected array $guards = [];

    public function __construct(
        protected Container $container,
    )
    {
    }

    public function guard(?string $name = null): EntityGuard
    {
        $name ??= $this->getDefaultGuard();

        return $this->guards[$name] ??= $this->resolve($name);
    }

    public function getDefaultGuard(): string
    {
        return config('auth.defaults.guard');
    }

    protected function resolve(string $name): EntityGuard
    {
        if (! is_array(config("kalion.auth.guards.{$name}"))) {
            throw new RequiredDefinitionException(sprintf('The guard "%s" is not defined in "kalion.auth.guards".', $name));
        }

        return new EntityGuard($name, $this->container->make('auth'), $this->container);
    }

    public function __call($method, $args)
    {
        return $this->guard()->$method(...$args);
    }
}
