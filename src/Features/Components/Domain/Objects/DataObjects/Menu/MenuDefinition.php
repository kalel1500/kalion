<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

/**
 * Menu defined with KalionMenu::define(). It is what "kalion:menu-cache" stores.
 */
final class MenuDefinition
{
    public function __construct(
        public ?Navbar  $navbar = null,
        public ?Sidebar $sidebar = null,
    )
    {
    }
}
