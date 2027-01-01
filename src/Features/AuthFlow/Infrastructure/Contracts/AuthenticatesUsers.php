<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

/**
 * Action configured in "kalion.auth.actions.authenticate_user" (used with Fortify::authenticateUsing()).
 */
interface AuthenticatesUsers
{
    /**
     * Return the user that must be logged in or null if the credentials are not valid.
     */
    public function authenticate(Request $request): ?Authenticatable;
}
