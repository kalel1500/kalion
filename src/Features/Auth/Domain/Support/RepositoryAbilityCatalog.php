<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Support;

use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AbilityCatalog;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Repositories\PermissionRepository;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Repositories\RoleRepository;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\PermissionCollection;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\RoleCollection;

/**
 * Catalog loaded (lazily and only once) from the repositories.
 */
class RepositoryAbilityCatalog implements AbilityCatalog
{
    protected ?RoleCollection $roles = null;

    protected ?PermissionCollection $permissions = null;

    public function __construct(
        protected RoleRepository       $roleRepository,
        protected PermissionRepository $permissionRepository,
    )
    {
    }

    public function roles(): RoleCollection
    {
        return $this->roles ??= $this->roleRepository->all();
    }

    public function permissions(): PermissionCollection
    {
        return $this->permissions ??= $this->permissionRepository->all();
    }
}
