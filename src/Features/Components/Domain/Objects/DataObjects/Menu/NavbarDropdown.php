<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Concerns\EnsuresItemTypes;

final class NavbarDropdown
{
    use EnsuresItemTypes;

    public const STYLE_NORMAL = 'normal';
    public const STYLE_LIST   = 'list';
    public const STYLE_SQUARE = 'square';

    public readonly string $style;

    /** @var list<NavbarDropdownItem> */
    public array $items;

    /**
     * @param list<NavbarDropdownItem> $items
     * @param string|null $itemsFrom Key of KalionMenu::data() that returns more items (they are added after $items).
     */
    public function __construct(
        string                     $style = self::STYLE_NORMAL,
        public ?string             $header = null,
        array                      $items = [],
        public ?string             $itemsFrom = null,
        public ?NavbarDropdownItem $footer = null,
    )
    {
        $this->style = self::ensureOneOf($style, [self::STYLE_NORMAL, self::STYLE_LIST, self::STYLE_SQUARE], 'the navbar dropdown "style"');
        $this->items = self::ensureListOf($items, NavbarDropdownItem::class, 'the navbar dropdown');
    }

    public function isNormal(): bool
    {
        return $this->style === self::STYLE_NORMAL;
    }

    public function isList(): bool
    {
        return $this->style === self::STYLE_LIST;
    }

    public function isSquare(): bool
    {
        return $this->style === self::STYLE_SQUARE;
    }
}
