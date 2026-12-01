<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

final class SidebarItem extends MenuLink
{
    public const TYPE_LINK      = 'link';
    public const TYPE_SEPARATOR = 'separator';

    public readonly string $type;
    public readonly string $method;

    /** @var list<SidebarItem> */
    public array $dropdownItems;

    /** Resolved counter (from $counterFrom). */
    public ?int $counter = null;

    /** Whether the dropdown contains the current page. */
    public bool $open = false;

    /**
     * @param string|null $counterFrom Key of KalionMenu::data() that returns the counter.
     * @param bool $collapseSidebar Collapse the sidebar on this page (when "kalion.layout.sidebar_state_per_page" is enabled).
     * @param list<SidebarItem> $dropdownItems
     */
    public function __construct(
        string         $type = self::TYPE_LINK,
        ?string        $code = null,
        ?string        $icon = null,
        ?string        $text = null,
        public ?string $shortText = null,
        ?string        $tooltip = null,
        ?string        $route = null,
        array          $routeParams = [],
        ?string        $url = null,
        bool           $newTab = false,
        string         $method = 'GET',
        public ?string $counterFrom = null,
        public bool    $collapseSidebar = false,
        array          $dropdownItems = [],
    )
    {
        $this->type          = self::ensureOneOf($type, [self::TYPE_LINK, self::TYPE_SEPARATOR], 'the sidebar item "type"');
        $this->method        = self::normalizeMethod($method);
        $this->dropdownItems = self::ensureListOf($dropdownItems, self::class, 'the sidebar item "dropdownItems"');

        parent::__construct($code, $icon, $text, $tooltip, $route, $routeParams, $url, $newTab);
    }

    public function isSeparator(): bool
    {
        return $this->type === self::TYPE_SEPARATOR;
    }

    public function hasDropdown(): bool
    {
        return ! empty($this->dropdownItems);
    }

    public function hasCounter(): bool
    {
        return ! is_null($this->counter);
    }

    /**
     * Returns the deepest item (this one or a descendant) that points to the current page.
     */
    public function activeItem(): ?SidebarItem
    {
        foreach ($this->dropdownItems as $item) {
            if ($active = $item->activeItem()) {
                return $active;
            }
        }

        return $this->active ? $this : null;
    }
}
