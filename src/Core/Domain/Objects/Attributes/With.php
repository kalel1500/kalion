<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class With
{
    public function __construct(
        public readonly string|array|null $relations = null,
        public readonly bool|string|null  $isFull = null,
    )
    {
    }
}
