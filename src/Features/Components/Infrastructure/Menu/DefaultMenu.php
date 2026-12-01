<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure\Menu;

use Thehouseofel\Kalion\Features\Components\Infrastructure\KalionMenu;

/**
 * Demo menu shown while the application has not defined its own menu with KalionMenu::define().
 */
final class DefaultMenu
{
    public static function define(): void
    {
        KalionMenu::navbar(
            search: true,
            items : [
                KalionMenu::navbarItem(
                    code    : 'notifications',
                    icon    : 'heroicon-s-bell',
                    text    : 'View notifications',
                    dropdown: KalionMenu::navbarDropdown(
                        style    : KalionMenu::DROPDOWN_STYLE_LIST,
                        header   : 'Notifications',
                        itemsFrom: 'getNavbarNotifications',
                        footer   : KalionMenu::navbarDropdownFooter(icon: 'heroicon-s-eye', text: 'View all'),
                    ),
                ),
                KalionMenu::navbarItem(
                    code    : 'apps',
                    icon    : 'heroicon-s-squares-2x2',
                    text    : 'View other links of the application',
                    dropdown: KalionMenu::navbarDropdown(
                        style : KalionMenu::DROPDOWN_STYLE_SQUARE,
                        header: 'Apps',
                        items : [
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-shopping-bag', text: 'Sales'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-user-group', text: 'Users'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-inbox', text: 'Inbox'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-user-circle', text: 'Profile'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-cog-8-tooth', text: 'Settings'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-archive-box', text: 'Products'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-currency-dollar', text: 'Pricing'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-receipt-percent', text: 'Billing'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-arrow-left-end-on-rectangle', text: 'Logout'),
                        ],
                    ),
                ),
                KalionMenu::navbarItemThemeToggle(),
                KalionMenu::navbarItemUser(
                    dropdown: KalionMenu::navbarDropdown(
                        items: [
                            KalionMenu::navbarDropdownItem(text: 'My profile'),
                            KalionMenu::navbarDropdownItem(text: 'Account settings'),
                            KalionMenu::navbarDropdownSeparator(),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-heart', text: 'My likes'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-rectangle-stack', text: 'Collections'),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-fire;text-blue-600 dark:text-blue-500', text: 'Pro version'),
                            KalionMenu::navbarDropdownSeparator(),
                            KalionMenu::navbarDropdownItem(icon: 'heroicon-s-arrow-left-end-on-rectangle', text: 'Log Out', route: 'logout', method: 'POST'),
                        ],
                    ),
                ),
            ],
        );

        KalionMenu::sidebar(
            search: true,
            items : [
                KalionMenu::sidebarItem(icon: 'heroicon-s-chart-pie', text: 'Overview'),
                KalionMenu::sidebarItem(
                    icon         : 'heroicon-s-document-text',
                    text         : 'Pages',
                    dropdownItems: [
                        KalionMenu::sidebarItem(text: 'Settings'),
                        KalionMenu::sidebarItem(text: 'Kanban'),
                        KalionMenu::sidebarItem(text: 'Calendar'),
                    ],
                ),
                KalionMenu::sidebarItem(
                    icon         : 'heroicon-s-shopping-bag',
                    text         : 'Sales',
                    dropdownItems: [
                        KalionMenu::sidebarItem(text: 'Products'),
                        KalionMenu::sidebarItem(text: 'Billing'),
                        KalionMenu::sidebarItem(text: 'Invoice'),
                    ],
                ),
                KalionMenu::sidebarItem(icon: 'heroicon-s-inbox-arrow-down', text: 'Messages', counterFrom: 'getMessageCounter'),
                KalionMenu::sidebarItem(
                    icon         : 'heroicon-s-lock-closed',
                    text         : 'Authentication',
                    shortText    : 'Auth',
                    dropdownItems: [
                        KalionMenu::sidebarItem(text: 'Sign In'),
                        KalionMenu::sidebarItem(text: 'Sign Up'),
                        KalionMenu::sidebarItem(text: 'Forgot Password', shortText: 'Forgot Pass'),
                    ],
                ),
                KalionMenu::sidebarSeparator(),
                KalionMenu::sidebarItem(icon: 'heroicon-s-clipboard-document-list', text: 'Docs'),
                KalionMenu::sidebarItem(icon: 'heroicon-s-rectangle-stack', text: 'Components'),
                KalionMenu::sidebarItem(icon: 'heroicon-s-lifebuoy', text: 'Help'),
                KalionMenu::sidebarItem(
                    icon         : 'heroicon-s-document-text',
                    text         : 'Kalion',
                    dropdownItems: [
                        KalionMenu::sidebarItem(
                            code         : 'h-pages',
                            text         : 'Pages',
                            dropdownItems: [
                                KalionMenu::sidebarItem(text: 'Laravel Welcome', shortText: 'Welcome', route: 'welcome'),
                                KalionMenu::sidebarItem(text: 'Root', route: 'index'),
                                KalionMenu::sidebarItem(text: 'Queued Jobs (Pending)', shortText: 'Queued Jobs', route: 'kalion.queues.queuedJobs'),
                                KalionMenu::sidebarItem(text: 'Failed Jobs (Pending)', shortText: 'Failed Jobs', route: 'kalion.queues.failedJobs'),
                                KalionMenu::sidebarItem(text: 'Compare Html', route: 'kalion.compareHtml'),
                                KalionMenu::sidebarItem(text: 'Update Cookie', route: 'kalion.modifyCookie'),
                                KalionMenu::sidebarItem(text: 'Icons', route: 'kalion.icons'),
                            ],
                        ),
                        KalionMenu::sidebarItem(
                            text         : 'Examples',
                            dropdownItems: [
                                KalionMenu::sidebarItem(text: 'Example 1', route: 'kalion.example1'),
                                KalionMenu::sidebarItem(text: 'Example 2', route: 'kalion.example2'),
                                KalionMenu::sidebarItem(text: 'Example 3', route: 'kalion.example3'),
                                KalionMenu::sidebarItem(text: 'Example 4', route: 'kalion.example4'),
                            ],
                        ),
                    ],
                ),
            ],
            footer: [
                KalionMenu::sidebarItem(icon: 'heroicon-s-adjustments-vertical'),
                KalionMenu::sidebarItem(code: 'settings', icon: 'heroicon-s-cog-8-tooth', tooltip: 'Settings page'),
                KalionMenu::sidebarItem(
                    code         : 'language',
                    icon         : 'kal::icon.flag.us-1',
                    dropdownItems: [
                        KalionMenu::sidebarItem(icon: 'kal::icon.flag.us-2', text: 'English (US)'),
                        KalionMenu::sidebarItem(icon: 'kal::icon.flag.de', text: 'Deutsch'),
                        KalionMenu::sidebarItem(icon: 'kal::icon.flag.it', text: 'Italiano'),
                        KalionMenu::sidebarItem(icon: 'kal::icon.flag.cn', text: '中文 (繁體)'),
                    ],
                ),
            ],
        );
    }

    /**
     * @return array<string, callable>
     */
    public static function data(): array
    {
        return [
            'getMessageCounter'      => fn() => 4,
            'getNavbarNotifications' => fn() => [
                KalionMenu::navbarDropdownItem(
                    icon: 'kal::icon.user-profile',
                    text: 'New message from Bonnie Green: "Hey, what\'s up? All set for the presentation?"',
                    time: 'a few moments ago',
                ),
                KalionMenu::navbarDropdownItem(
                    icon: 'kal::icon.user-profile',
                    text: 'Jese leos and 5 others started following you.',
                    time: '10 minutes ago',
                ),
                KalionMenu::navbarDropdownItem(
                    icon: 'kal::icon.user-profile',
                    text: 'Joseph Mcfall and 141 others love your story. See it and view more stories.',
                    time: '44 minutes ago',
                ),
                KalionMenu::navbarDropdownItem(
                    icon: 'kal::icon.user-profile',
                    text: 'Leslie Livingston mentioned you in a comment: @bonnie.green what do you say?',
                    time: '1 hour ago',
                ),
                KalionMenu::navbarDropdownItem(
                    icon: 'kal::icon.user-profile',
                    text: 'Robert Brown posted a new video: Glassmorphism - learn how to implement the new design trend.',
                    time: '3 hours ago',
                ),
            ],
        ];
    }
}
