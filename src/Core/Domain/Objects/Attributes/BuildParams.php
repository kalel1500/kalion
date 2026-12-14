<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class BuildParams
{
    public readonly ?array $params;

    public function __construct(...$params)
    {
        $first        = $params[0] ?? null;
        $this->params = is_array($first) ? $first : $params;
    }
}
