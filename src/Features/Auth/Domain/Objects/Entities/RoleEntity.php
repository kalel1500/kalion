<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities;

use Thehouseofel\Kalion\Core\Domain\Objects\Entities\AbstractEntity;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\RelationOf;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\BoolVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AbilityEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\PermissionCollection;

class RoleEntity extends AbstractEntity implements AbilityEntity
{
    public function __construct(
        public readonly IdVo|IdNullVo $id,
        public readonly StringVo      $name,
        public readonly BoolVo        $has_all_permissions,
        public readonly BoolVo        $is_query
    )
    {
    }

    #[RelationOf(PermissionCollection::class)]
    public function permissions(): PermissionCollection
    {
        return $this->getRelation();
    }

    /**
     * Whether the role is checked with the QueryAbilityResolver instead of only with its assignment to the user.
     */
    public function isQuery(): bool
    {
        return $this->is_query->isTrue();
    }

    public function hasAllPermissions(): bool
    {
        return $this->has_all_permissions->isTrue();
    }

    /**
     * Whether the role gives the permission: it has "has_all_permissions" or the permission is assigned to it
     * (requires the "permissions" relation).
     */
    public function hasPermission(string $permission): bool
    {
        return $this->hasAllPermissions()
            || $this->permissions()->contains(fn(PermissionEntity $item) => $item->name->value === $permission);
    }
}
