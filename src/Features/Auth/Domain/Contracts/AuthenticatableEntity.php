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

    public function permissions(): PermissionCollection;

    /**
     * Whether the user has a role with "all_permissions".
     */
    public function hasAllPermissions(): bool;

    /**
     * Map of the static (non query) roles and permissions of the given catalogs, for example to share them with the frontend.
     *
     * @return array{is: array<string, bool>, can: array<string, bool>}
     */
    public function staticAbilities(RoleCollection $roles, PermissionCollection $permissions): array;

    /**
     * Resolver used to check the query abilities (roles and permissions with "is_query").
     */
    public function setQueryAbilityResolver(?QueryAbilityResolver $resolver): static;
}
