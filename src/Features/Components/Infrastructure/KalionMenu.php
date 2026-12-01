<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure;

use Closure;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Navbar;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarDropdown;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarDropdownItem;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarItem;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Sidebar;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\SidebarItem;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\UserInfo;
use Thehouseofel\Kalion\Features\Components\Infrastructure\Menu\MenuRegistry;

/**
 * Defines the menu of the application (navbar and sidebar of the "kal::layout.app" layout).
 *
 * ```php
 * // AppServiceProvider::boot()
 * KalionMenu::define(function () {
 *     KalionMenu::navbar(items: [...]);
 *     KalionMenu::sidebar(items: [...]);
 * });
 * KalionMenu::data(['getMessageCounter' => fn() => 5]);
 * KalionMenu::visibility(['settings' => fn(SidebarItem $item) => user()?->is('admin') ?? false]);
 * ```
 *
 * The callback of define() is only run when the menu is rendered, and not at all when the menu is
 * cached ("kalion:menu-cache"), so it must only contain static values. The dynamic values go in
 * data() (referenced by key from "counterFrom", "itemsFrom" and "userInfoFrom") and in visibility().
 */
final class KalionMenu
{
    public const DROPDOWN_STYLE_NORMAL = NavbarDropdown::STYLE_NORMAL;
    public const DROPDOWN_STYLE_LIST   = NavbarDropdown::STYLE_LIST;
    public const DROPDOWN_STYLE_SQUARE = NavbarDropdown::STYLE_SQUARE;

    /*
     * ----------------
     * --- Registry ---
     * ----------------
     */

    /**
     * Defines the menu. Only the last definition is used. If no definition is registered, the package shows a demo menu.
     */
    public static function define(Closure $callback): void
    {
        self::registry()->define($callback);
    }

    /**
     * Registers the callbacks that return the dynamic data, keyed by the name used in "counterFrom", "itemsFrom" and "userInfoFrom".
     * Each callback receives the item that requests the data. Successive calls are merged.
     *
     * @param array<string, callable> $data
     */
    public static function data(array $data): void
    {
        self::registry()->data($data);
    }

    /**
     * Sets the visibility of the items, keyed by their code (or by the slug of the text if they have no code).
     * The value can be a boolean or a callback that receives the item and returns a boolean. Successive calls are merged.
     *
     * @param array<string, bool|callable> $rules
     */
    public static function visibility(array $rules): void
    {
        self::registry()->visibility($rules);
    }

    /*
     * --------------
     * --- Navbar ---
     * --------------
     */

    /**
     * @param list<NavbarItem> $items
     */
    public static function navbar(
        bool    $search = false,
        ?string $searchRoute = null,
        array   $items = [],
    ): Navbar
    {
        $navbar = new Navbar(search: $search, searchRoute: $searchRoute, items: $items);

        MenuRegistry::setNavbar($navbar);

        return $navbar;
    }

    public static function navbarItem(
        ?string         $code = null,
        ?string         $icon = null,
        ?string         $text = null,
        ?string         $tooltip = null,
        ?string         $route = null,
        array           $routeParams = [],
        ?string         $url = null,
        bool            $newTab = false,
        ?NavbarDropdown $dropdown = null,
    ): NavbarItem
    {
        return new NavbarItem(
            type       : NavbarItem::TYPE_ITEM,
            code       : $code,
            icon       : $icon,
            text       : $text,
            tooltip    : $tooltip,
            route      : $route,
            routeParams: $routeParams,
            url        : $url,
            newTab     : $newTab,
            dropdown   : $dropdown,
        );
    }

    public static function navbarItemThemeToggle(?string $code = 'theme-toggle'): NavbarItem
    {
        return new NavbarItem(type: NavbarItem::TYPE_THEME_TOGGLE, code: $code);
    }

    /**
     * @param string|null $userInfoFrom Key of data() that returns the UserInfo. If null, the user authenticated with Kalion is used.
     */
    public static function navbarItemUser(
        ?string         $code = 'user',
        ?string         $text = 'Open user menu',
        ?string         $tooltip = null,
        ?string         $userInfoFrom = null,
        ?NavbarDropdown $dropdown = null,
    ): NavbarItem
    {
        return new NavbarItem(
            type        : NavbarItem::TYPE_USER,
            code        : $code,
            text        : $text,
            tooltip     : $tooltip,
            dropdown    : $dropdown,
            userInfoFrom: $userInfoFrom,
        );
    }

    /**
     * @param string $style One of the KalionMenu::DROPDOWN_STYLE_* constants.
     * @param list<NavbarDropdownItem> $items
     * @param string|null $itemsFrom Key of data() that returns more items (NavbarDropdownItem instances or arrays). They are added after $items.
     */
    public static function navbarDropdown(
        string              $style = self::DROPDOWN_STYLE_NORMAL,
        ?string             $header = null,
        array               $items = [],
        ?string             $itemsFrom = null,
        ?NavbarDropdownItem $footer = null,
    ): NavbarDropdown
    {
        return new NavbarDropdown(
            style    : $style,
            header   : $header,
            items    : $items,
            itemsFrom: $itemsFrom,
            footer   : $footer,
        );
    }

    /**
     * @param bool $newTab Open the link in a new tab (target="_blank").
     * @param string $method HTTP method. If it is not "GET", the link is rendered as a form (with CSRF token).
     */
    public static function navbarDropdownItem(
        ?string $code = null,
        ?string $icon = null,
        ?string $text = null,
        ?string $time = null,
        ?string $tooltip = null,
        ?string $route = null,
        array   $routeParams = [],
        ?string $url = null,
        bool    $newTab = false,
        string  $method = 'GET',
    ): NavbarDropdownItem
    {
        return new NavbarDropdownItem(
            type       : NavbarDropdownItem::TYPE_LINK,
            code       : $code,
            icon       : $icon,
            text       : $text,
            time       : $time,
            tooltip    : $tooltip,
            route      : $route,
            routeParams: $routeParams,
            url        : $url,
            newTab     : $newTab,
            method     : $method,
        );
    }

    public static function navbarDropdownSeparator(?string $code = null): NavbarDropdownItem
    {
        return new NavbarDropdownItem(type: NavbarDropdownItem::TYPE_SEPARATOR, code: $code);
    }

    /**
     * Footer link of the dropdowns with style "list" or "square".
     */
    public static function navbarDropdownFooter(
        ?string $icon = null,
        ?string $text = null,
        ?string $route = null,
        array   $routeParams = [],
        ?string $url = null,
        bool    $newTab = false,
    ): NavbarDropdownItem
    {
        return new NavbarDropdownItem(
            type       : NavbarDropdownItem::TYPE_LINK,
            icon       : $icon,
            text       : $text,
            route      : $route,
            routeParams: $routeParams,
            url        : $url,
            newTab     : $newTab,
        );
    }

    /*
     * ---------------
     * --- Sidebar ---
     * ---------------
     */

    /**
     * @param list<SidebarItem> $items
     * @param list<SidebarItem> $footer
     */
    public static function sidebar(
        bool    $search = false,
        ?string $searchRoute = null,
        array   $items = [],
        array   $footer = [],
    ): Sidebar
    {
        $sidebar = new Sidebar(search: $search, searchRoute: $searchRoute, items: $items, footer: $footer);

        MenuRegistry::setSidebar($sidebar);

        return $sidebar;
    }

    /**
     * @param string|null $shortText Text shown when the sidebar is collapsed (the text by default).
     * @param bool $newTab Open the link in a new tab (target="_blank").
     * @param string $method HTTP method. If it is not "GET", the link is rendered as a form (with CSRF token).
     * @param string|null $counterFrom Key of data() that returns the counter (int or null).
     * @param bool $collapseSidebar Collapse the sidebar on this page (when "kalion.layout.sidebar_state_per_page" is enabled).
     * @param list<SidebarItem> $dropdownItems
     */
    public static function sidebarItem(
        ?string $code = null,
        ?string $icon = null,
        ?string $text = null,
        ?string $shortText = null,
        ?string $tooltip = null,
        ?string $route = null,
        array   $routeParams = [],
        ?string $url = null,
        bool    $newTab = false,
        string  $method = 'GET',
        ?string $counterFrom = null,
        bool    $collapseSidebar = false,
        array   $dropdownItems = [],
    ): SidebarItem
    {
        return new SidebarItem(
            type           : SidebarItem::TYPE_LINK,
            code           : $code,
            icon           : $icon,
            text           : $text,
            shortText      : $shortText,
            tooltip        : $tooltip,
            route          : $route,
            routeParams    : $routeParams,
            url            : $url,
            newTab         : $newTab,
            method         : $method,
            counterFrom    : $counterFrom,
            collapseSidebar: $collapseSidebar,
            dropdownItems  : $dropdownItems,
        );
    }

    public static function sidebarSeparator(?string $code = null): SidebarItem
    {
        return new SidebarItem(type: SidebarItem::TYPE_SEPARATOR, code: $code);
    }

    /*
     * ------------
     * --- Data ---
     * ------------
     */

    public static function userInfo(int|string $id, string $name, ?string $email = null): UserInfo
    {
        return new UserInfo(id: $id, name: $name, email: $email);
    }

    private static function registry(): MenuRegistry
    {
        return app(MenuRegistry::class);
    }
}
