<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Thehouseofel\Kalion\Features\Components\Infrastructure\KalionMenu;

final class MenuServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        KalionMenu::define(function () {
            KalionMenu::navbar(
                items: [
                    KalionMenu::navbarItemThemeToggle(),
                    KalionMenu::navbarItemUser(
                        dropdown: KalionMenu::navbarDropdown(
                            items: [
                                KalionMenu::navbarDropdownItem(
                                    icon  : 'heroicon-s-arrow-left-end-on-rectangle',
                                    text  : 'Log Out',
                                    route : 'logout',
                                    method: 'POST',
                                ),
                            ],
                        ),
                    ),
                ],
            );

            KalionMenu::sidebar(
                items: [
                    KalionMenu::sidebarItem(icon: 'heroicon-s-home', text: 'Home', route: 'home'),
                    KalionMenu::sidebarItem(icon: 'heroicon-s-document-text', text: 'Posts', route: 'post.list'),
                    KalionMenu::sidebarItem(icon: 'heroicon-s-tag', text: 'Tags', route: 'tags'),
                    KalionMenu::sidebarSeparator(),
                    KalionMenu::sidebarItem(icon: 'heroicon-s-computer-desktop', text: 'Laravel welcome', route: 'welcome'),
                ],
            );
        });
    }
}
