<?php

declare(strict_types=1);

use Thehouseofel\Kalion\Features\Auth\Infrastructure\AuthManager;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\EntityGuard;

if (! function_exists('kauth')) {
    /**
     * Get the Kalion auth manager or one of its guards (defined in "kalion.auth.guards").
     *
     * @return ($guard is null ? AuthManager : EntityGuard)
     */
    function kauth(?string $guard = null): AuthManager|EntityGuard
    {
        $auth = app(AuthManager::class);

        return is_null($guard) ? $auth : $auth->guard($guard);
    }
}

if (! function_exists('user')) {
    /**
     * Get the currently authenticated user entity.
     */
    function user(?string $guard = null): ?\Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity
    {
        return app(AuthManager::class)->guard($guard)->user();
    }
}
