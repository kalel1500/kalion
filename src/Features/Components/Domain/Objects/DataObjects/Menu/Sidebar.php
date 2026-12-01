<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Concerns\EnsuresItemTypes;

final class Sidebar
{
    use EnsuresItemTypes;

    /** Resolved URL of the search form. */
    public string $searchAction = '#';

    /** @var list<SidebarItem> */
    public array $items;

    /** @var list<SidebarItem> */
    public array $footer;

    /**
     * @param list<SidebarItem> $items
     * @param list<SidebarItem> $footer
     */
    public function __construct(
        public bool    $search = false,
        public ?string $searchRoute = null,
        array          $items = [],
        array          $footer = [],
    )
    {
        $this->items  = self::ensureListOf($items, SidebarItem::class, 'the sidebar');
        $this->footer = self::ensureListOf($footer, SidebarItem::class, 'the sidebar footer');
    }

    public function hasFooter(): bool
    {
        return ! empty($this->footer);
    }

    /**
     * Returns the item of the sidebar (not of the footer) that points to the current page.
     */
    public function activeItem(): ?SidebarItem
    {
        foreach ($this->items as $item) {
            if ($active = $item->activeItem()) {
                return $active;
            }
        }

        return null;
    }
}
