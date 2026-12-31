<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Features\Auth;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\UnauthorizedException;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthFactory;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Guard;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\ApiUserEntity;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\EntityGuard;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Http\Middleware\CheckAbility;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\ApiUser;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Permission;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Role;
use Thehouseofel\Kalion\Tests\Fixtures\Auth\TestQueryAbilityResolver;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\UserEntity;
use Thehouseofel\Kalion\Tests\Fixtures\Models\User;
use Thehouseofel\Kalion\Tests\TestCase;

class CustomGuard extends EntityGuard
{
}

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
    public function contracts_are_resolved_from_the_container(): void
    {
        $this->assertInstanceOf(AuthFactory::class, kauth());
        $this->assertSame(kauth(), app(AuthFactory::class));

        // The manager creates the guards with "Guard::class", so the implementation can be replaced.
        $this->app->bind(Guard::class, CustomGuard::class);
        $this->app->forgetScopedInstances();

        $this->assertInstanceOf(CustomGuard::class, kauth('web'));
        $this->assertSame('web', kauth('web')->name());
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
    public function query_abilities_accept_lists_of_parameters(): void
    {
        $user = $this->actingAsUser(3);

        $this->assertFalse($user->can('admin_tags:1,2,3;4,5,6'));
        $this->assertSame([[1, 2, 3], [4, 5, 6]], TestQueryAbilityResolver::$lastParams);

        $this->assertTrue($user->can('admin_tags:1,2,3;4,5,' . TestQueryAbilityResolver::IMPORTANT_GROUP));
        $this->assertTrue($user->can('admin_tags', [1, TestQueryAbilityResolver::IMPORTANT_GROUP]));
    }

    #[Test]
    public function query_roles_with_all_permissions_are_resolved_on_each_check(): void
    {
        $role = Role::query()->create(['name' => 'query_admin', 'has_all_permissions' => true, 'is_query' => true]);
        DB::table('role_user')->insert(['role_id' => $role->id, 'user_id' => 4]);

        $user = $this->actingAsUser(4);

        $this->assertFalse($user->hasAllPermissions());
        $this->assertTrue($user->can('see_tags', TestQueryAbilityResolver::IMPORTANT_GROUP));
        $this->assertFalse($user->can('see_tags', 1));
        $this->assertFalse($user->toArrayWithAbilities()['can']['see_tags']);
    }

    #[Test]
    public function permissions_with_all_roles_are_given_by_every_role(): void
    {
        Permission::query()->create(['name' => 'see_logs', 'has_all_roles' => true]);

        $user = $this->actingAsUser(4);

        $this->assertTrue($user->can('see_logs'));
        $this->assertTrue($user->toArrayWithAbilities()['can']['see_logs']);

        // Without a catalog the permissions that are not assigned to the roles of the user are not known.
        $this->assertFalse($user->setAbilityCatalog(null)->can('see_logs'));

        // A user without roles does not have it.
        $this->assertFalse($this->actingAsUser(5)->can('see_logs'));
    }

    #[Test]
    public function permissions_with_all_roles_given_only_by_query_roles_use_the_resolver(): void
    {
        Permission::query()->create(['name' => 'see_logs', 'has_all_roles' => true]);
        DB::table('role_user')->insert(['role_id' => Role::query()->where('name', 'is_important_group')->value('id'), 'user_id' => 5]);

        $user = $this->actingAsUser(5);

        $this->assertTrue($user->can('see_logs', TestQueryAbilityResolver::IMPORTANT_GROUP));
        $this->assertFalse($user->can('see_logs', 1));
        $this->assertFalse($user->toArrayWithAbilities()['can']['see_logs']);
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
    public function to_array_with_abilities_adds_the_static_abilities(): void
    {
        $user = $this->actingAsUser(3);

        $array = $user->toArrayWithAbilities();

        $this->assertSame(3, $array['id']);
        $this->assertSame(['admin' => false, 'writer' => false, 'reader' => true], $array['is']);
        $this->assertSame([
            'see_post_detail' => true,
            'filter_posts'    => false,
            'see_tags'        => false,
            'admin_tags'      => false,
        ], $array['can']);
    }

    #[Test]
    public function to_array_with_abilities_requires_a_catalog(): void
    {
        $user = $this->actingAsUser(3)->setAbilityCatalog(null);

        $this->expectException(RequiredDefinitionException::class);
        $user->toArrayWithAbilities();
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
    public function the_roles_pivot_table_is_read_from_the_guard_config(): void
    {
        config([
            'kalion.auth.guards.api.pivot_table' => 'custom_role_user',
            'kalion.auth.guards.api.foreign_key' => 'custom_user_id',
        ]);

        $roles = (new ApiUser)->roles();

        $this->assertSame('custom_role_user', $roles->getTable());
        $this->assertSame('custom_user_id', $roles->getForeignPivotKeyName());
        $this->assertSame('user_id', (new User)->roles()->getForeignPivotKeyName());
    }

    #[Test]
    public function the_roles_pivot_references_the_primary_key_of_the_model(): void
    {
        $apiUser = new class extends ApiUser {
            protected $primaryKey = 'uuid';
        };

        $this->assertSame('uuid', $apiUser->roles()->getParentKeyName());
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
