<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Concerns\EnsuresItemTypes;

final class Navbar
{
    use EnsuresItemTypes;

    /** Resolved URL of the search form. */
    public string $searchAction = '#';

    /** @var list<NavbarItem> */
    public array $items;

    /**
     * @param list<NavbarItem> $items
     */
    public function __construct(
        public bool    $search = false,
        public ?string $searchRoute = null,
        array          $items = [],
    )
    {
        $this->items = self::ensureListOf($items, NavbarItem::class, 'the navbar');
    }
}
