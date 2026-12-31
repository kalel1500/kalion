<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Contracts;

use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;

/**
 * An ability that can be assigned to a user: a role (RoleEntity) or a permission (PermissionEntity).
 *
 * @property IdVo|IdNullVo $id
 * @property StringVo $name
 */
interface AbilityEntity
{
}
