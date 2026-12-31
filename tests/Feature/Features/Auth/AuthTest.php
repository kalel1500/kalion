<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Features\Auth;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\UnauthorizedException;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\ApiUserEntity;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Http\Middleware\CheckAbility;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\ApiUser;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Role;
use Thehouseofel\Kalion\Tests\Fixtures\Auth\TestQueryAbilityResolver;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\UserEntity;
use Thehouseofel\Kalion\Tests\Fixtures\Models\User;
use Thehouseofel\Kalion\Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'kalion.auth.guards.web.model'                  => User::class,
            'kalion.auth.guards.web.entity'                 => UserEntity::class,
            'kalion.auth.guards.web.query_ability_resolver' => TestQueryAbilityResolver::class,
            'auth.providers.users.model'                    => User::class,
        ]);
    }

    protected function actingAsUser(int $id): UserEntity
    {
        $this->actingAs(User::query()->findOrFail($id));

        return user();
    }

    #[Test]
    public function guards_are_registered_in_laravel(): void
    {
        $this->assertSame(['driver' => 'session', 'provider' => 'users'], config('auth.guards.web'));
        $this->assertSame(['driver' => 'session', 'provider' => 'api_users'], config('auth.guards.api'));
        $this->assertSame(['driver' => 'eloquent', 'model' => ApiUser::class], config('auth.providers.api_users'));
    }

    #[Test]
    public function user_returns_null_for_guests(): void
    {
        $this->assertNull(user());
        $this->assertTrue(kauth()->guest());
        $this->assertFalse(kauth()->check());
        $this->assertNull(kauth()->id());
        $this->assertSame(['is' => [], 'can' => []], kauth()->staticAbilities());
    }

    #[Test]
    public function user_returns_the_configured_entity(): void
    {
        $user = $this->actingAsUser(2);

        $this->assertInstanceOf(UserEntity::class, $user);
        $this->assertSame(2, $user->id->value);
        $this->assertSame(2, kauth()->id());
        $this->assertTrue(kauth()->check());
        $this->assertSame($user, user());
        $this->assertSame('email', kauth()->loginField()->name);
        $this->assertSame(User::class, kauth()->modelClass());
    }

    #[Test]
    public function user_is_rebuilt_when_the_authenticated_user_changes(): void
    {
        $this->assertSame(1, $this->actingAsUser(1)->id->value);
        $this->assertSame(2, $this->actingAsUser(2)->id->value);

        auth()->logout();

        $this->assertNull(user());
    }

    #[Test]
    public function auth_manager_is_not_shared_between_requests(): void
    {
        $auth = kauth();
        $this->assertSame($auth, kauth());

        $this->app->forgetScopedInstances();

        $this->assertNotSame($auth, kauth());
    }

    #[Test]
    public function roles_are_checked(): void
    {
        $user = $this->actingAsUser(2);

        $this->assertTrue($user->is('writer'));
        $this->assertTrue($user->is('writer|reader'));
        $this->assertTrue($user->is(['writer', 'reader']));
        $this->assertFalse($user->is('writer|admin'));
        $this->assertTrue($user->isAny('writer|admin'));
        $this->assertFalse($user->isAny('admin'));
    }

    #[Test]
    public function permissions_are_checked_through_the_roles(): void
    {
        $user = $this->actingAsUser(4);

        $this->assertTrue($user->can('see_post_detail'));
        $this->assertFalse($user->can('see_post_detail|filter_posts'));
        $this->assertTrue($user->canAny('see_post_detail|filter_posts'));
        $this->assertFalse($user->hasAllPermissions());
        $this->assertSame(['see_post_detail'], $user->permissions()->pluck('name')->toArray());
    }

    #[Test]
    public function roles_with_all_permissions_grant_every_permission(): void
    {
        $user = $this->actingAsUser(1);

        $this->assertTrue($user->hasAllPermissions());
        $this->assertTrue($user->can('see_post_detail|filter_posts|see_tags|admin_tags|unknown'));
    }

    #[Test]
    public function query_roles_and_permissions_use_the_resolver(): void
    {
        $user = $this->actingAsUser(3);

        $this->assertTrue($user->is('is_important_group', TestQueryAbilityResolver::IMPORTANT_GROUP));
        $this->assertFalse($user->is('is_important_group', 1));
        $this->assertTrue($user->is('is_important_group:' . TestQueryAbilityResolver::IMPORTANT_GROUP));
        $this->assertTrue($user->can('admin_tags', TestQueryAbilityResolver::IMPORTANT_GROUP));
        $this->assertFalse($user->can('admin_tags', 1));

        // Static permission of a user that also has query roles: the resolver is not needed.
        $this->assertTrue($user->can('see_post_detail'));
    }

    #[Test]
    public function query_abilities_require_a_resolver(): void
    {
        config(['kalion.auth.guards.web.query_ability_resolver' => null]);

        $user = $this->actingAsUser(3);

        $this->assertTrue($user->is('reader'));
        $this->assertFalse($user->is('admin'));

        $this->expectException(RequiredDefinitionException::class);
        $user->is('is_important_group', 1);
    }

    #[Test]
    public function static_abilities_skip_query_roles(): void
    {
        $this->actingAsUser(3);

        $abilities = kauth()->staticAbilities();

        $this->assertSame(['admin' => false, 'writer' => false, 'reader' => true], $abilities['is']);
        $this->assertSame([
            'see_post_detail' => true,
            'filter_posts'    => false,
            'see_tags'        => false,
            'admin_tags'      => false,
        ], $abilities['can']);
    }

    #[Test]
    public function abilities_are_denied_when_disabled(): void
    {
        config(['kalion.auth.abilities_enabled' => false]);

        $user = $this->actingAsUser(1);

        $this->assertFalse($user->is('admin'));
        $this->assertFalse($user->can('see_tags'));
    }

    #[Test]
    public function api_users_use_their_own_pivot_table(): void
    {
        $apiUser = ApiUser::query()->create(['name' => 'kalion-test-api-user']);
        DB::table('api_role_user')->insert([
            'role_id'     => Role::query()->where('name', 'writer')->value('id'),
            'api_user_id' => $apiUser->id,
        ]);

        $this->actingAs($apiUser, 'api');

        $user = user('api');
        $this->assertInstanceOf(ApiUserEntity::class, $user);
        $this->assertTrue($user->is('writer'));
        $this->assertTrue($user->can('filter_posts'));
        $this->assertSame('name', kauth('api')->loginField()->name);
    }

    #[Test]
    public function undefined_guards_throw(): void
    {
        $this->expectException(RequiredDefinitionException::class);
        kauth('unknown');
    }

    #[Test]
    public function middleware_rejects_guests(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->runMiddleware('is', 'admin');
    }

    #[Test]
    public function middleware_checks_the_abilities(): void
    {
        $this->actingAsUser(2);

        $this->assertSame('ok', $this->runMiddleware('isAny', 'admin|writer'));
        $this->assertSame('ok', $this->runMiddleware('can', 'see_tags|filter_posts'));

        $this->expectException(UnauthorizedException::class);
        $this->runMiddleware('is', 'admin');
    }

    protected function runMiddleware(string $method, string $abilities, ?string $guard = null): string
    {
        return (new CheckAbility)
            ->handle(request(), fn() => response('ok'), $method, $abilities, $guard)
            ->getContent();
    }
}
