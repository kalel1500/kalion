<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Contracts;

use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\PermissionCollection;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\RoleCollection;

/**
 * Entity of an authenticated user (returned by the guards). It is implemented by the "HasAbilities" trait.
 *
 * Abilities can be given as a string separated by "|" ("admin|writer") or as an array, and each one can have
 * parameters: "edit_post:1" / can('edit_post', 1) (see AbilityParser).
 */
interface AuthenticatableEntity
{
    /**
     * Whether the user has all the given roles.
     */
    public function is(string|array $roles, ...$params): bool;

    /**
     * Whether the user has at least one of the given roles.
     */
    public function isAny(string|array $roles, ...$params): bool;

    /**
     * Whether the user has all the given permissions.
     */
    public function can(string|array $permissions, ...$params): bool;

    /**
     * Whether the user has at least one of the given permissions.
     */
    public function canAny(string|array $permissions, ...$params): bool;

    public function roles(): RoleCollection;

    /**
     * Permissions of all the roles of the user.
     */
    public function permissions(): PermissionCollection;

    /**
     * Whether the user has a static role with "has_all_permissions".
     */
    public function hasAllPermissions(): bool;

    /**
     * The "toArray()" of the user with the map of its static abilities (to share them with the frontend):
     * `['id' => ..., 'is' => ['admin' => true, ...], 'can' => ['edit_posts' => true, ...]]`.
     *
     * It contains every role and permission of the AbilityCatalog, except the query roles (they need parameters).
     */
    public function toArrayWithAbilities(): array;

    /**
     * Resolver used to check the query abilities (roles with "is_query" and the permissions granted only by them).
     */
    public function setQueryAbilityResolver(?QueryAbilityResolver $resolver): static;

    /**
     * Catalog of all the roles and permissions (used by "toArrayWithAbilities()").
     */
    public function setAbilityCatalog(?AbilityCatalog $catalog): static;
}
