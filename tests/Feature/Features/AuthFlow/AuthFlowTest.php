<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Features\AuthFlow;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Features;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Orchestra\Testbench\Attributes\WithEnv;
use PHPUnit\Framework\Attributes\Test;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\KalionConfig;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Actions\ResetUserPassword;
use Thehouseofel\Kalion\Tests\Fixtures\AuthFlow\CustomResetUserPassword;
use Thehouseofel\Kalion\Tests\Fixtures\Models\User;
use Thehouseofel\Kalion\Tests\Support\CachesBladeIcons;
use Thehouseofel\Kalion\Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use CachesBladeIcons, DatabaseTransactions;

    protected function getPackageProviders($app)
    {
        return [
            ...parent::getPackageProviders($app),
            \BladeUI\Icons\BladeIconsServiceProvider::class,
            \BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
            \Themesberg\FlowbiteBladeIcons\FlowbiteBladeIconsServiceProvider::class,
            \Davidhsianturi\BladeBootstrapIcons\BladeBootstrapIconsServiceProvider::class,
            \AndreiIonita\BladeRemixIcon\BladeRemixIconServiceProvider::class,
            \OwenVoke\BladeFontAwesome\BladeFontAwesomeServiceProvider::class,
            \Thehouseofel\TailwindMerge\TailwindMergeServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
        $app['config']->set('cache.default', 'array');
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'kalion.auth.guards.web.model' => User::class,
            'auth.providers.users.model'   => User::class,
            'kalion.auth.redirect_users'   => '/panel',
            'kalion.auth.redirect_guests'  => '/goodbye',
        ]);
    }

    protected function createUser(string $password = 'password'): User
    {
        return User::query()->create([
            'name'     => 'AuthFlow user',
            'email'    => 'authflow@example.com',
            'password' => Hash::make($password),
        ]);
    }

    #[Test]
    public function fortify_only_enables_the_features_supported_by_kalion(): void
    {
        $this->assertSame([Features::registration(), Features::resetPasswords()], config('fortify.features'));
        $this->assertSame('login', config('fortify.limiters.login'));
        $this->assertSame('email', config('fortify.username'));

        foreach (['login', 'logout', 'register', 'password.request', 'password.reset', 'password.confirm'] as $route) {
            $this->assertTrue(Route::has($route), "The route [$route] should exist.");
        }

        foreach (['verification.notice', 'user-profile-information.update', 'user-password.update', 'two-factor.login'] as $route) {
            $this->assertFalse(Route::has($route), "The route [$route] should not exist.");
        }
    }

    #[Test]
    #[WithEnv('KALION_AUTH_REGISTRATION', 'false')]
    #[WithEnv('KALION_AUTH_PASSWORD_RESET', 'false')]
    public function registration_and_password_reset_can_be_disabled(): void
    {
        $this->assertSame([], config('fortify.features'));
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('password.request'));

        $this->get('/login')
            ->assertOk()
            ->assertDontSee(url('/register'))
            ->assertDontSee(url('/forgot-password'));
    }

    #[Test]
    public function the_fortify_username_follows_the_login_field_of_the_guard(): void
    {
        $this->assertSame('email', config('fortify.username'));
    }

    #[Test]
    public function the_auth_pages_are_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee(url('/register'))->assertSee(url('/forgot-password'));
        $this->get('/register')->assertOk()->assertViewIs('kal::pages.auth.register');
        $this->get('/forgot-password')->assertOk()->assertViewIs('kal::pages.auth.forgot-password');
        $this->get('/reset-password/token?email=a@example.com')->assertOk()->assertViewIs('kal::pages.auth.reset-password');

        $this->actingAs($this->createUser())
            ->get('/user/confirm-password')
            ->assertOk()
            ->assertViewIs('kal::pages.auth.confirm-password');
    }

    #[Test]
    public function the_login_view_depends_on_the_fake_mode(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('kal::pages.auth.login');

        config(['kalion.auth.fake' => true]);

        $this->get('/login')->assertOk()->assertViewIs('kal::pages.auth.landing');
    }

    #[Test]
    public function users_can_login_with_valid_credentials(): void
    {
        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/panel'));

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function users_are_redirected_to_the_intended_url_after_login(): void
    {
        $user = $this->createUser();

        $this->withSession(['url.intended' => url('/private')])
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/private'));
    }

    #[Test]
    public function users_can_not_login_with_an_invalid_password(): void
    {
        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function a_login_request_without_username_fails_the_validation(): void
    {
        $this->post('/login', ['password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function the_fake_mode_does_not_require_the_password(): void
    {
        config(['kalion.auth.fake' => true]);

        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email])
            ->assertRedirect(url('/panel'));

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function the_fake_mode_accepts_any_password(): void
    {
        config(['kalion.auth.fake' => true]);

        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect(url('/panel'));

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function the_fake_mode_is_ignored_in_production(): void
    {
        config(['kalion.auth.fake' => true]);
        $this->app['env'] = 'production';
        // Laravel only skips the CSRF check when the environment is "testing"
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email])->assertSessionHasErrors('password');
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function users_can_register(): void
    {
        $this->post('/register', [
            'name'                  => 'New user',
            'email'                 => 'new-user@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'terms'                 => 'on',
        ])->assertRedirect(url('/panel'));

        $this->assertAuthenticated();
        $this->assertTrue(User::query()->where('email', 'new-user@example.com')->exists());
    }

    #[Test]
    public function the_terms_must_be_accepted_to_register(): void
    {
        $this->post('/register', [
            'name'                  => 'New user',
            'email'                 => 'new-user@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('terms');

        $this->assertGuest();
    }

    #[Test]
    public function json_requests_get_the_fortify_status_codes(): void
    {
        $this->postJson('/register', [
            'name'                  => 'New user',
            'email'                 => 'new-user@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'terms'                 => true,
        ])->assertCreated();

        $this->postJson('/logout')->assertNoContent();

        $this->postJson('/login', ['email' => 'new-user@example.com', 'password' => 'password123'])
            ->assertOk()
            ->assertExactJson(['two_factor' => false]);
    }

    #[Test]
    public function users_are_redirected_to_the_guests_url_after_logout(): void
    {
        $this->actingAs($this->createUser());

        $this->post('/logout')->assertRedirect(url('/goodbye'));

        $this->assertGuest();
    }

    #[Test]
    public function the_status_message_is_shown_in_the_login_view(): void
    {
        $this->withSession(['status' => 'Your password has been reset.'])
            ->get('/login')
            ->assertSee('Your password has been reset.');
    }

    #[Test]
    #[DefineEnvironment('overrideKalionConfig')]
    public function the_kalion_config_overrides_are_respected(): void
    {
        $this->assertSame('name', config('fortify.username'));
        $this->assertInstanceOf(CustomResetUserPassword::class, $this->app->make(ResetsUserPasswords::class));
        $this->get('/register')->assertOk()->assertViewIs('kal::pages.auth.login');
    }

    protected function overrideKalionConfig($app): void
    {
        KalionConfig::override([
            'kalion.auth.guards.web.login_field'      => 'name',
            'kalion.auth.blades.register'             => 'kal::pages.auth.login',
            'kalion.auth.actions.reset_user_password' => CustomResetUserPassword::class,
        ], 'tests');
    }

    #[Test]
    public function the_reset_password_action_updates_the_password(): void
    {
        $user = $this->createUser();

        app(ResetUserPassword::class)->reset($user, [
            'password'              => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
