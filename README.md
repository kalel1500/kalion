<p align="center"><img src="./art/title3.png" alt="Laravel Hexagonal and DDD"></p>

<p align="center">
    <!-- <a href="https://github.com/kalel1500/kalion/actions/workflows/tests.yml"><img src="https://github.com/kalel1500/kalion/actions/workflows/tests.yml/badge.svg" alt="Build Status"></a> -->
    <a href="https://packagist.org/packages/kalel1500/kalion" target="_blank"><img src="https://img.shields.io/packagist/dt/kalel1500/kalion" alt="Total Downloads"></a>
    <a href="https://packagist.org/packages/kalel1500/kalion" target="_blank"><img src="https://img.shields.io/packagist/v/kalel1500/kalion" alt="Latest Stable Version"></a>
    <a href="https://packagist.org/packages/kalel1500/kalion" target="_blank"><img src="https://img.shields.io/packagist/l/kalel1500/kalion" alt="License"></a>
</p>

## ✨ Features

- Utilities for developing in hexagonal architecture and DDD in Laravel.

## Quick start

```bash
composer require kalel1500/kalion:@beta
```

## Publish files

To publish all the files in the package you can use the following command:

```bash
php artisan vendor:publish --provider="Thehouseofel\Kalion\KalionServiceProvider"
```

Or else you have the following to publish the files independently

```bash
php artisan vendor:publish --tag="kalion-migrations"
php artisan vendor:publish --tag="kalion-views"
php artisan vendor:publish --tag="kalion-view-layout"
php artisan vendor:publish --tag="kalion-config"
php artisan vendor:publish --tag="kalion-config-user"
php artisan vendor:publish --tag="kalion-lang"
```

## Start command

After installing the package, to start a project you can run the following command.

```bash
php artisan kalion:start
```

This command will modify several project files to the recommended settings.

In addition, it will generate new files to add complete examples to the project with the following views:
- Home
- Posts
- Tags

## Package configuration

### Redirections

You can configure where the application will redirect in two cases:
* When searching for the default path
* After login (if no previous route is found)

There are two configurations for this (in `config/kalion.php`):
* `kalion.auth.redirect_guests` (`KALION_AUTH_REDIRECT_GUESTS`)
* `kalion.auth.redirect_users` (`KALION_AUTH_REDIRECT_USERS`)

For more complex cases, you can use the configuration method:

   ```php
   use Illuminate\Http\Request;
   use Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\KalionConfig;
   
   public function register(): void
   {
        KalionConfig::redirectTo(
           guests: '/welcome',
           users: '/panel',
       );
   
        // Using a closure...
       KalionConfig::redirectTo(
           guests: fn(Request $request) => route('welcome'),
           users: fn(Request $request) => route('panel'),
       );
   }
   ```

> If both routes match, simply configure the default path.

## Menu (navbar and sidebar)

The links of the navbar and the sidebar are defined in the `boot()` method of a service provider with the `KalionMenu` class. Until the application defines its own menu, the package shows a demo menu.

```php
use Thehouseofel\Kalion\Features\Components\Infrastructure\KalionMenu;

public function boot(): void
{
    KalionMenu::define(function () {
        KalionMenu::navbar(
            search: true,
            searchRoute: 'search',
            items: [
                KalionMenu::navbarItem(
                    code: 'notifications',
                    icon: 'heroicon-s-bell',
                    text: 'View notifications',
                    dropdown: KalionMenu::navbarDropdown(
                        style: KalionMenu::DROPDOWN_STYLE_LIST, // DROPDOWN_STYLE_NORMAL | DROPDOWN_STYLE_LIST | DROPDOWN_STYLE_SQUARE
                        header: 'Notifications',
                        itemsFrom: 'getNotifications',
                    ),
                ),
                KalionMenu::navbarItemThemeToggle(),
                KalionMenu::navbarItemUser(
                    userInfoFrom: 'getUserInfo', // Optional: by default the Kalion authenticated user is used
                    dropdown: KalionMenu::navbarDropdown(items: [
                        KalionMenu::navbarDropdownItem(text: 'Docs', url: 'https://example.com/docs'),
                        KalionMenu::navbarDropdownSeparator(),
                        KalionMenu::navbarDropdownItem(text: 'Log Out', route: 'logout', method: 'POST'),
                    ]),
                ),
            ],
        );

        KalionMenu::sidebar(
            items: [
                KalionMenu::sidebarItem(icon: 'heroicon-s-home', text: 'Home', route: 'home'),
                KalionMenu::sidebarItem(icon: 'heroicon-s-inbox', text: 'Messages', route: 'messages', counterFrom: 'getMessageCounter'),
                KalionMenu::sidebarSeparator(),
                KalionMenu::sidebarItem(code: 'admin', icon: 'heroicon-s-cog-8-tooth', text: 'Administration', dropdownItems: [
                    KalionMenu::sidebarItem(text: 'Users', route: 'admin.users', collapseSidebar: true),
                ]),
            ],
            footer: [
                KalionMenu::sidebarItem(code: 'settings', icon: 'heroicon-s-cog-8-tooth', tooltip: 'Settings', route: 'settings'),
            ],
        );
    });

    // Dynamic data (never cached). Each callback receives the menu item.
    KalionMenu::data([
        'getNotifications'  => fn() => [KalionMenu::navbarDropdownItem(text: 'New message', time: '1 hour ago')],
        'getMessageCounter' => fn() => auth()->user()->unreadMessages()->count(),
        'getUserInfo'       => fn() => KalionMenu::userInfo(id: 1, name: 'John Doe', email: 'john@example.com'),
    ]);

    // Visibility of the items by "code" (if an item has no code, the slug of its text is used).
    KalionMenu::visibility([
        'admin'    => fn() => auth()->user()?->is_admin ?? false,
        'settings' => false,
    ]);
}
```

Notes:
* Each link can point to a named route (`route` + `routeParams`) or to a URL (`url`), but not both.
* Links with a `method` other than `GET` are rendered as a form with the CSRF token (and `@method` when needed).
* Any link can be opened in a new tab with `newTab: true`.
* The `text`, `shortText`, `tooltip` and `header` values are translated when the menu is rendered, so do not call `__()` inside `define()`.
* Separators that end up at the beginning, at the end or duplicated (for example, because the items between them are hidden) are removed, and so are the sidebar dropdowns without visible items.
* In the Blade components, the resolved menu is available with `kalion()->menu()->navbar()` and `kalion()->menu()->sidebar()`.

### Menu cache

The menu definition can be cached (the `data()` and `visibility()` callbacks are never cached):

```bash
php artisan kalion:menu-cache
php artisan kalion:menu-clear
```

Both commands are also executed by Laravel's `optimize` and `optimize:clear` commands.

## License

Kalion is open-sourced software licensed under the [Mozilla Public License Version 2.0](LICENSE).
