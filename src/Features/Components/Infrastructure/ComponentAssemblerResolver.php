<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure;

use Thehouseofel\Kalion\Features\Components\Infrastructure\Assemblers\LayoutAppAssembler;

class ComponentAssemblerResolver
{
    private LayoutAppAssembler $layoutApp;

    public function layoutApp(): LayoutAppAssembler
    {
        return $this->layoutApp ??= new LayoutAppAssembler();
    }
}
