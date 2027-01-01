<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\AuthFlow\Infrastructure;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\FortifyServiceProvider;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Contracts\AuthenticatesUsers;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Http\Requests\LoginRequest;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Http\Responses\LoginResponse;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Http\Responses\LogoutResponse;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Http\Responses\RegisterResponse;

/**
 * Authentication flow (login, logout, registration and password reset) built on top of Laravel Fortify.
 *
 * Fortify provides the routes, controllers and the login pipeline. Kalion provides the views, the actions,
 * the responses (redirections) and the "fake" login mode.
 */
class AuthFlowServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(FortifyServiceProvider::class);

        $this->configureFortify();

        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);

        // Fortify's controller resolves its LoginRequest from the container, so the password can be optional in fake mode.
        $this->app->bind(FortifyLoginRequest::class, LoginRequest::class);
    }

    public function boot(): void
    {
        $this->configureViews();
        $this->configureActions();
    }

    /**
     * Sync the Fortify username with the login field of the Fortify guard.
     *
     * It is called once the Kalion config overrides ("KalionConfig") have been applied.
     */
    public static function syncUsername(): void
    {
        config(['fortify.username' => kauth(config('fortify.guard'))->loginField()->name]);
    }

    /**
     * Fortify reads these keys when it loads its routes (in its boot method), so they must be set while registering.
     *
     * Only the features that Kalion supports (with views and actions) are enabled.
     */
    protected function configureFortify(): void
    {
        config([
            'fortify.features'       => array_values(array_filter([
                config('kalion.auth.registration') ? Features::registration() : null,
                config('kalion.auth.password_reset') ? Features::resetPasswords() : null,
            ])),
            'fortify.limiters.login' => config('fortify.limiters.login') ?? 'login',
        ]);
    }

    protected function configureViews(): void
    {
        Fortify::loginView(fn() => view(FakeLogin::enabled()
            ? config('kalion.auth.blades.fake')
            : config('kalion.auth.blades.login')
        ));

        Fortify::registerView(fn() => view(config('kalion.auth.blades.register')));

        Fortify::requestPasswordResetLinkView(fn() => view(config('kalion.auth.blades.forgot_password')));

        Fortify::resetPasswordView(fn(Request $request) => view(config('kalion.auth.blades.reset_password'), ['request' => $request]));

        Fortify::confirmPasswordView(fn() => view(config('kalion.auth.blades.confirm_password')));
    }

    protected function configureActions(): void
    {
        Fortify::authenticateUsing(function (Request $request) {
            /** @var AuthenticatesUsers $action */
            $action = $this->app->make(config('kalion.auth.actions.authenticate_user'));

            return $action->authenticate($request);
        });

        // Resolved lazily (instead of Fortify::createUsersUsing()) so the "KalionConfig" overrides are respected.
        $this->app->singleton(CreatesNewUsers::class, fn($app) => $app->make(config('kalion.auth.actions.create_new_user')));

        $this->app->singleton(ResetsUserPasswords::class, fn($app) => $app->make(config('kalion.auth.actions.reset_user_password')));
    }

    /**
     * Rate limiter of the login route ("fortify.limiters.login").
     *
     * It is called from the "booted" callback of KalionServiceProvider, after forcing the array drivers when needed,
     * because in some environments instantiating the configured cache store is too slow.
     */
    public static function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $username    = $request->input(Fortify::username());
            $throttleKey = Str::transliterate(Str::lower(is_string($username) ? $username : '') . '|' . $request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
