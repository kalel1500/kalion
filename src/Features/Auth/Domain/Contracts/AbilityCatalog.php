<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Contracts;

use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\PermissionCollection;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\RoleCollection;

/**
 * All the roles and permissions that exist (not only the ones of a user).
 */
interface AbilityCatalog
{
    public function roles(): RoleCollection;

    public function permissions(): PermissionCollection;
}
