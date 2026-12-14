<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts;

interface Constructable
{
    public static function from($value): ?static;

    public static function tryFrom($value): ?static;
}
