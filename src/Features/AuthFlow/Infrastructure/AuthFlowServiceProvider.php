<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\AuthFlow\Infrastructure;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\FortifyServiceProvider;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\KalionConfig;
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

        $this->configureFeatures();

        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);

        // Fortify's controller resolves its LoginRequest from the container, so the password can be optional in fake mode.
        $this->app->bind(FortifyLoginRequest::class, LoginRequest::class);
    }

    public function boot(): void
    {
        // The Kalion config is read once the "KalionConfig" overrides have been applied (in the "booted" callback)
        KalionConfig::afterApply(function () {
            $this->configureUsername();
            $this->configureViews();
            $this->configureActions();
        });
    }

    /**
     * Fortify reads these keys when it loads its routes (in its boot method), so they must be set while registering.
     * For this reason "kalion.auth.registration" and "kalion.auth.password_reset" can't be changed with "KalionConfig::override()"
     * (it's applied in the "booted" callback, once the routes already exist): they must be set in the config file or the .env.
     *
     * Only the features that Kalion supports (with views and actions) are enabled.
     */
    protected function configureFeatures(): void
    {
        config([
            'fortify.features'       => array_values(array_filter([
                config('kalion.auth.registration') ? Features::registration() : null,
                config('kalion.auth.password_reset') ? Features::resetPasswords() : null,
            ])),
            'fortify.limiters.login' => config('fortify.limiters.login') ?? 'login',
        ]);
    }

    /**
     * The login field of the Fortify guard.
     */
    protected function configureUsername(): void
    {
        config(['fortify.username' => kauth(config('fortify.guard'))->loginField()->name]);
    }

    protected function configureViews(): void
    {
        // Closure: the fake mode is checked on each request (it depends on the environment)
        $fakeView  = config('kalion.auth.blades.fake');
        $loginView = config('kalion.auth.blades.login');

        Fortify::loginView(fn() => view(FakeLogin::enabled() ? $fakeView : $loginView));

        Fortify::registerView(config('kalion.auth.blades.register'));
        Fortify::requestPasswordResetLinkView(config('kalion.auth.blades.forgot_password'));
        Fortify::resetPasswordView(config('kalion.auth.blades.reset_password'));
        Fortify::confirmPasswordView(config('kalion.auth.blades.confirm_password'));
    }

    protected function configureActions(): void
    {
        $authenticateUser = config('kalion.auth.actions.authenticate_user');

        Fortify::authenticateUsing(function (Request $request) use ($authenticateUser) {
            /** @var AuthenticatesUsers $action */
            $action = $this->app->make($authenticateUser);

            return $action->authenticate($request);
        });

        Fortify::createUsersUsing(config('kalion.auth.actions.create_new_user'));
        Fortify::resetUserPasswordsUsing(config('kalion.auth.actions.reset_user_password'));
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
