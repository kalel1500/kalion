<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

final class NavbarItem extends MenuLink
{
    public const TYPE_ITEM         = 'item';
    public const TYPE_THEME_TOGGLE = 'theme_toggle';
    public const TYPE_USER         = 'user';

    public readonly string $type;

    /** Resolved user info (only for the user item). */
    public ?UserInfo $userInfo = null;

    /**
     * @param string|null $userInfoFrom Key of KalionMenu::data() that returns the user info (only for the user item).
     */
    public function __construct(
        string                 $type = self::TYPE_ITEM,
        ?string                $code = null,
        ?string                $icon = null,
        ?string                $text = null,
        ?string                $tooltip = null,
        ?string                $route = null,
        array                  $routeParams = [],
        ?string                $url = null,
        bool                   $newTab = false,
        public ?NavbarDropdown $dropdown = null,
        public ?string         $userInfoFrom = null,
    )
    {
        $this->type = self::ensureOneOf($type, [self::TYPE_ITEM, self::TYPE_THEME_TOGGLE, self::TYPE_USER], 'the navbar item "type"');

        parent::__construct($code, $icon, $text, $tooltip, $route, $routeParams, $url, $newTab);
    }

    public function isThemeToggle(): bool
    {
        return $this->type === self::TYPE_THEME_TOGGLE;
    }

    public function isUser(): bool
    {
        return $this->type === self::TYPE_USER;
    }

    public function hasDropdown(): bool
    {
        return ! is_null($this->dropdown);
    }
}
