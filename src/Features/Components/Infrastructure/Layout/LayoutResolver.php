<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure\Layout;

use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Parameters\ThemeVo;

/**
 * Resolves the layout values for the current request (from the "kalion.layout" config, the user settings cookie
 * and the menu), so the Blade components do not need any logic. Accessible from the components with "kalion()->layout()".
 */
class LayoutResolver
{
    public const NAVBAR_HEIGHT = [
        'tight'       => '49px',
        'compact'     => '53px',
        'normal'      => '57px',
        'comfortable' => '61px',
    ];

    public const NAVBAR_TITLE_SPACING = [
        'none' => 'ms-0',
        'xs'   => 'ms-1',
        'sm'   => 'ms-2',
        'md'   => 'ms-3',
        'lg'   => 'ms-4',
        'xl'   => 'ms-6',
    ];

    public const ROUNDED_VARIANTS = [
        'none'    => 'rounded-none',
        '2xs'     => 'rounded-xxs',     /* --   -> 2px  = 2px */
        'xs'      => 'rounded-xs',      /* 2px  -> 4px  = 4px */
        'sm'      => 'rounded-sm',      /* 4px  -> 6px  = 6px */
        'md'      => 'rounded-md',      /* 6px  -> ??   = 6px */
        'rounded' => 'rounded',         /* --   -> 8px  = 8px */
        'base'    => 'rounded-base',    /* --   -> 12px = 12px */
        'lg'      => 'rounded-lg',      /* 8px  -> 16px = 16px */
    ];

    public const DEFAULT_MAIN_GAP = 20;

    /*
     * ------------
     * --- Page ---
     * ------------
     */

    /**
     * Title of the page (<title>). The application name by default.
     */
    public function headTitle(?string $title = null): string
    {
        return $title ?? (string) config('app.name');
    }

    /*
     * -------------
     * --- Theme ---
     * -------------
     */

    /**
     * Theme chosen by the user (user settings cookie) or the default one ("kalion.layout.default_theme").
     */
    public function theme(): ThemeVo
    {
        return kalion()->userSettings()->get()->theme;
    }

    /*
     * ---------------
     * --- Sidebar ---
     * ---------------
     */

    public function sidebarEnabled(): bool
    {
        return ! config('kalion.layout.sidebar_disabled');
    }

    /**
     * Whether the sidebar starts collapsed. With "kalion.layout.sidebar_state_per_page" it depends on the
     * "collapseSidebar" of the active menu item. Otherwise, on the state saved by the user.
     */
    public function sidebarCollapsed(): bool
    {
        if (! $this->sidebarEnabled()) {
            return false;
        }

        $settings = kalion()->userSettings()->get();

        return $settings->sidebar_state_per_page
            ? kalion()->menu()->sidebar()->activeItem()?->collapseSidebar ?? false
            : $settings->sidebar_state->isCollapsed();
    }

    /*
     * ---------------
     * --- Spacing ---
     * ---------------
     */

    public function navbarHeight(): string
    {
        $density = config('kalion.layout.navbar_density', 'normal');

        return self::NAVBAR_HEIGHT[$density] ?? self::NAVBAR_HEIGHT['normal'];
    }

    /**
     * Space between the navbar and the content of the page (CSS variable "--kal-main-gap").
     *
     * @param int|float|string|null $gap Value for the current page ("kalion.layout.main_gap" if null).
     *                                   Numbers are pixels and strings are used as a CSS length (e.g. "1.5rem").
     */
    public function mainGap(int|float|string|null $gap = null): string
    {
        $gap ??= config('kalion.layout.main_gap', self::DEFAULT_MAIN_GAP);

        return is_numeric($gap) ? $gap . 'px' : (string) $gap;
    }

    public function navbarTitleSpacingClass(): string
    {
        $spacing = config('kalion.layout.navbar_title_spacing', 'md');

        return self::NAVBAR_TITLE_SPACING[$spacing] ?? self::NAVBAR_TITLE_SPACING['md'];
    }

    /*
     * ----------------
     * --- Sections ---
     * ----------------
     */

    public function showFooter(): bool
    {
        return (bool) config('kalion.layout.show_footer');
    }

    public function showDebugMainBorder(): bool
    {
        return (bool) config('kalion.layout.show_debug_main_border');
    }

    /*
     * --------------
     * --- Assets ---
     * --------------
     */

    public function logoPath(): string
    {
        return (string) config('kalion.layout.logo_path');
    }

    public function faviconPath(): string
    {
        return (string) config('kalion.layout.favicon_path');
    }

    /*
     * --------------
     * --- Styles ---
     * --------------
     */

    public function getShadowClasses(string $normalShadow = ''): string
    {
        return config('kalion.layout.use_elevated_shadows')
            ? 'shadow-glow-2'
            : $normalShadow;
    }

    public function getRoundedClass(string $variant): string
    {
        return self::ROUNDED_VARIANTS[$variant];
    }
}