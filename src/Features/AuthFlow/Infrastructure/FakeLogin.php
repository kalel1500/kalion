<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\AuthFlow\Infrastructure;

/**
 * Fake login mode ("kalion.auth.fake"): users log in with the login field only (without password).
 *
 * It is intended for local development and it is always disabled in production.
 */
final class FakeLogin
{
    public static function enabled(): bool
    {
        return config('kalion.auth.fake') && ! app()->isProduction();
    }
}
