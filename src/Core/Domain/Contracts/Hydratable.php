<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts;

interface Hydratable
{
    public static function resolveFromArray($value): ?static;
}
