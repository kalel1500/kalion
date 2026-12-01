<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure\Assemblers;

use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Layout\LayoutAppDto;

class LayoutAppAssembler
{
    public function fromProps(
        bool    $package,
        ?string $headTitle,
        ?string $navbarTitle,
        bool    $flush,
        ?string $pageData,
    ): LayoutAppDto
    {
        $userSettings = kalion()->userSettings()->get();

        return new LayoutAppDto(
            isFromPackage   : $package,
            headTitle       : $headTitle ?? config('app.name'),
            navbarTitle     : $navbarTitle,
            flush           : $flush,
            pageData        : $pageData,
            sidebarEnabled  : ! config('kalion.layout.sidebar_disabled'),
            sidebarCollapsed: $userSettings->sidebar_state_per_page ? $this->sidebarCollapsedByCurrentPage() : $userSettings->sidebar_state->isCollapsed(),
            darkMode        : $userSettings->theme->isDark(),
            dataTheme       : $userSettings->theme->getDataTheme(),
            colorTheme      : $userSettings->theme->value,
        );
    }

    private function sidebarCollapsedByCurrentPage(): bool
    {
        return kalion()->menu()->sidebar()->activeItem()?->collapseSidebar ?? false;
    }
}
