<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure\Menu;

use InvalidArgumentException;
use Illuminate\Support\Facades\Route;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\MenuDefinition;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\MenuLink;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Navbar;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarDropdown;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarDropdownItem;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarItem;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Sidebar;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\SidebarItem;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\UserInfo;

/**
 * Resolves the menu for the current request: applies the visibility, loads the dynamic data
 * and calculates the URLs. Accessible from the components with "kalion()->menu()".
 */
class MenuResolver
{
    protected ?MenuDefinition $definition = null;
    protected ?Navbar         $navbar     = null;
    protected ?Sidebar        $sidebar    = null;

    public function __construct(
        protected MenuRegistry $registry,
    )
    {
    }

    public function navbar(): Navbar
    {
        return $this->navbar ??= $this->resolveNavbar($this->definition()->navbar ?? new Navbar());
    }

    public function sidebar(): Sidebar
    {
        return $this->sidebar ??= $this->resolveSidebar($this->definition()->sidebar ?? new Sidebar());
    }

    protected function definition(): MenuDefinition
    {
        return $this->definition ??= $this->registry->load();
    }

    /*
     * ----------------
     * --- Navbar ---
     * ----------------
     */

    protected function resolveNavbar(Navbar $navbar): Navbar
    {
        $navbar->searchAction = safe_route($navbar->searchRoute, '#');

        $items = [];
        foreach ($navbar->items as $item) {
            if (! $this->isVisible($item)) {
                continue;
            }

            $this->resolveLink($item);

            if ($item->isUser()) {
                $item->userInfo = $this->resolveUserInfo($item);
            }

            if ($item->hasDropdown()) {
                $this->resolveNavbarDropdown($item->dropdown, $item);
            }

            $items[] = $item;
        }

        $navbar->items = $items;

        return $navbar;
    }

    protected function resolveNavbarDropdown(NavbarDropdown $dropdown, NavbarItem $parent): void
    {
        $dropdown->header = $this->trans($dropdown->header);

        $items = [];
        foreach ($dropdown->items as $item) {
            if ($this->isVisible($item)) {
                $items[] = $this->resolveLink($item);
            }
        }

        if (! is_null($dropdown->itemsFrom)) {
            foreach ($this->callData($dropdown->itemsFrom, $parent) ?? [] as $item) {
                $items[] = $this->resolveLink($this->toNavbarDropdownItem($item, $dropdown->itemsFrom), translate: false);
            }
        }

        $dropdown->items = $this->removeUselessSeparators($items);

        if (! is_null($dropdown->footer)) {
            $this->resolveLink($dropdown->footer);
        }
    }

    protected function toNavbarDropdownItem(mixed $item, string $key): NavbarDropdownItem
    {
        return match (true) {
            $item instanceof NavbarDropdownItem => $item,
            is_array($item)                     => new NavbarDropdownItem(...$item),
            default                             => throw new InvalidArgumentException(sprintf(
                'The menu data [%s] must return NavbarDropdownItem instances or arrays, %s given.',
                $key,
                get_debug_type($item)
            )),
        };
    }

    protected function resolveUserInfo(NavbarItem $item): ?UserInfo
    {
        if (is_null($item->userInfoFrom)) {
            return $this->defaultUserInfo();
        }

        $userInfo = $this->callData($item->userInfoFrom, $item);

        return match (true) {
            is_null($userInfo), $userInfo instanceof UserInfo => $userInfo,
            is_array($userInfo)                               => new UserInfo(...$userInfo),
            default                                           => throw new InvalidArgumentException(sprintf(
                'The menu data [%s] must return a UserInfo instance, an array or null, %s given.',
                $item->userInfoFrom,
                get_debug_type($userInfo)
            )),
        };
    }

    protected function defaultUserInfo(): ?UserInfo
    {
        if (! kalion()->config()->authEnabled() || is_null($user = user())) {
            return null;
        }

        return new UserInfo(
            id   : $user->id->value,
            name : $user->name->value,
            email: $user->email->value,
        );
    }

    /*
     * ---------------
     * --- Sidebar ---
     * ---------------
     */

    protected function resolveSidebar(Sidebar $sidebar): Sidebar
    {
        $sidebar->searchAction = safe_route($sidebar->searchRoute, '#');
        $sidebar->items        = $this->resolveSidebarItems($sidebar->items);
        $sidebar->footer       = $this->resolveSidebarItems($sidebar->footer);

        return $sidebar;
    }

    /**
     * @param list<SidebarItem> $items
     * @return list<SidebarItem>
     */
    protected function resolveSidebarItems(array $items): array
    {
        $resolved = [];
        foreach ($items as $item) {
            if (! $this->isVisible($item)) {
                continue;
            }

            if ($item->isSeparator()) {
                $resolved[] = $item;
                continue;
            }

            if ($item->hasDropdown()) {
                $item->dropdownItems = $this->resolveSidebarItems($item->dropdownItems);

                // Hide the dropdowns whose items are all hidden
                if (! $item->hasDropdown()) {
                    continue;
                }

                $item->open = collect($item->dropdownItems)->contains(fn(SidebarItem $subItem) => $subItem->active || $subItem->open);
            }

            $this->resolveLink($item);
            $item->shortText = $this->trans($item->shortText) ?? $item->text;

            if (! is_null($item->counterFrom)) {
                $counter       = $this->callData($item->counterFrom, $item);
                $item->counter = is_null($counter) ? null : (int) $counter;
            }

            $resolved[] = $item;
        }

        return $this->removeUselessSeparators($resolved);
    }

    /*
     * --------------
     * --- Common ---
     * --------------
     */

    /**
     * @template T of MenuLink
     * @param T $link
     * @return T
     */
    protected function resolveLink(MenuLink $link, bool $translate = true): MenuLink
    {
        if ($translate) {
            $link->text    = $this->trans($link->text);
            $link->tooltip = $this->trans($link->tooltip);
        }

        if (! is_null($link->url)) {
            $link->href   = url($link->url);
            $link->active = $link->href === url()->current();
        } elseif (! is_null($link->route)) {
            $link->href   = safe_route($link->route, '#', $link->routeParams);
            $link->active = Route::currentMatches($link->route, $link->routeParams);
        }

        return $link;
    }

    protected function isVisible(MenuLink $link): bool
    {
        $rule = $this->registry->getVisibility($link->getCode());

        return is_bool($rule) ? $rule : (bool) $rule($link);
    }

    protected function callData(string $key, MenuLink $link): mixed
    {
        $callback = $this->registry->getData($key);

        if (is_null($callback)) {
            throw new InvalidArgumentException(sprintf('The menu data [%s] is not registered. Register it with KalionMenu::data().', $key));
        }

        return $callback($link);
    }

    /**
     * Removes the separators at the beginning and at the end and the consecutive ones (for example, when the items between them are hidden).
     *
     * @template T of NavbarDropdownItem|SidebarItem
     * @param list<T> $items
     * @return list<T>
     */
    protected function removeUselessSeparators(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            if ($item->isSeparator() && (empty($result) || end($result)->isSeparator())) {
                continue;
            }
            $result[] = $item;
        }

        while (! empty($result) && end($result)->isSeparator()) {
            array_pop($result);
        }

        return $result;
    }

    protected function trans(?string $text): ?string
    {
        if (is_null($text) || $text === '') {
            return $text;
        }

        $translation = __($text);

        // "__()" returns an array when the text matches the name of a translation file (e.g. "Pages" with "lang/en/pages.php")
        return is_string($translation) ? $translation : $text;
    }
}
