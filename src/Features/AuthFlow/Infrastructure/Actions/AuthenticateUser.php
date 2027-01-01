<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Fortify;
use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Contracts\AuthenticatesUsers;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\FakeLogin;

class AuthenticateUser implements AuthenticatesUsers
{
    /**
     * Find the user by the login field (Fortify::username()) using the user provider of the Fortify guard.
     * In fake mode the password is not checked.
     */
    public function authenticate(Request $request): ?Authenticatable
    {
        $provider    = $this->userProvider();
        $credentials = [Fortify::username() => $request->input(Fortify::username())];

        if (FakeLogin::enabled()) {
            return $provider->retrieveByCredentials($credentials);
        }

        $credentials['password'] = $request->input('password');

        $user = $provider->retrieveByCredentials($credentials);

        if (! $user || ! $provider->validateCredentials($user, $credentials)) {
            return null;
        }

        $provider->rehashPasswordIfRequired($user, $credentials, (bool) config('hashing.rehash_on_login', true));

        return $user;
    }

    protected function userProvider(): UserProvider
    {
        $guard = config('fortify.guard');

        return Auth::createUserProvider(config("auth.guards.{$guard}.provider"))
            ?? throw new RequiredDefinitionException(sprintf('The guard "%s" used by Fortify ("fortify.guard") does not have a user provider.', $guard));
    }
}
