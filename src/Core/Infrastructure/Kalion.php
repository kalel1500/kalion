<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Infrastructure;

use Illuminate\Http\Request;
use Thehouseofel\Kalion\Core\Domain\KalionKernel;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Config\Redirect\RedirectGuests;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Config\Redirect\RedirectUsers;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Cookies\UserSettingsCookieStore;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Internal\PackageAssets;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Internal\LayoutMetrics;
use Thehouseofel\Kalion\Features\Components\Infrastructure\ComponentAssemblerResolver;
use Thehouseofel\Kalion\Features\Components\Infrastructure\Menu\MenuResolver;

class Kalion extends KalionKernel
{
    protected LayoutMetrics              $layoutMetrics;
    protected ComponentAssemblerResolver $componentAssemblerResolver;
    protected MenuResolver               $menuResolver;

    public function renderCss(): string
    {
        return PackageAssets::css();
    }

    public function renderJs(): string
    {
        return PackageAssets::js();
    }

    public function redirectGuestsTo(Request $request): ?string
    {
        return app(RedirectGuests::class)->redirectTo($request);
    }

    public function redirectUsersTo(Request $request): ?string
    {
        return app(RedirectUsers::class)->redirectTo($request);
    }

    public function userSettings(): UserSettingsCookieStore
    {
        return app(UserSettingsCookieStore::class);
    }

    public function layout(): LayoutMetrics
    {
        return $this->layoutMetrics ??= new LayoutMetrics();
    }

    public function component(): ComponentAssemblerResolver
    {
        return $this->componentAssemblerResolver ??= new ComponentAssemblerResolver();
    }

    /**
     * Menu (navbar and sidebar) defined with KalionMenu, resolved for the current request.
     */
    public function menu(): MenuResolver
    {
        return $this->menuResolver ??= app(MenuResolver::class);
    }
}
