<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Infrastructure\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\UnauthorizedException;

/**
 * Checks the roles or permissions of the authenticated user (alias "ability").
 *
 * Usage: "ability:{method},{abilities}[,{guard}]"
 *  - method: "is" (all roles), "isAny" (any role), "can" (all permissions) or "canAny" (any permission).
 *  - abilities: separated by "|". Since "," separates the middleware parameters, use "+" to separate the values of a parameter.
 *
 * Examples: "ability:is,admin", "ability:canAny,edit_posts|delete_posts", "ability:can,edit_post:1+2,api".
 */
class CheckAbility
{
    protected const METHODS = ['is', 'isAny', 'can', 'canAny'];

    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     *
     * @throws AuthenticationException If the user is not authenticated.
     * @throws UnauthorizedException If the user does not have the abilities.
     */
    public function handle(Request $request, Closure $next, string $method, string $abilities, ?string $guard = null): Response
    {
        if (! in_array($method, static::METHODS, true)) {
            throw new InvalidValueException(sprintf('The method "%s" is not supported in %s middleware. Allowed methods: %s.', $method, static::class, implode(', ', static::METHODS)));
        }

        $user = user($guard);

        if (is_null($user)) {
            throw new AuthenticationException('Unauthenticated.', [$guard ?? kauth()->getDefaultGuard()]);
        }

        $abilities = str_replace('+', ',', $abilities);

        if (! $user->$method($abilities)) {
            throw str_starts_with($method, 'is')
                ? UnauthorizedException::forRoles($abilities)
                : UnauthorizedException::forPermissions($abilities);
        }

        return $next($request);
    }
}
