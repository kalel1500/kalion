<?php

declare(strict_types=1);

use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthFactory;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Guard;

if (! function_exists('kauth')) {
    /**
     * Get the Kalion auth factory or one of its guards (defined in "kalion.auth.guards").
     *
     * @return ($guard is null ? AuthFactory : Guard)
     */
    function kauth(?string $guard = null): AuthFactory|Guard
    {
        $auth = app(AuthFactory::class);

        return is_null($guard) ? $auth : $auth->guard($guard);
    }
}

if (! function_exists('user')) {
    /**
     * Get the currently authenticated user entity.
     */
    function user(?string $guard = null): ?AuthenticatableEntity
    {
        return app(AuthFactory::class)->guard($guard)->user();
    }
}
