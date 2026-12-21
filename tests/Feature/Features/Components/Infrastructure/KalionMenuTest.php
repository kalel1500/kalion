<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Features\Components\Infrastructure;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\SidebarItem;
use Thehouseofel\Kalion\Features\Components\Infrastructure\KalionMenu;
use Thehouseofel\Kalion\Features\Components\Infrastructure\Menu\MenuRegistry;
use Thehouseofel\Kalion\Tests\Support\CachesBladeIcons;
use Thehouseofel\Kalion\Tests\TestCase;

class KalionMenuTest extends TestCase
{
    use CachesBladeIcons;

    protected function getPackageProviders($app)
    {
        return [
            ...parent::getPackageProviders($app),
            \BladeUI\Icons\BladeIconsServiceProvider::class,
            \BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
            \Themesberg\FlowbiteBladeIcons\FlowbiteBladeIconsServiceProvider::class,
            \Davidhsianturi\BladeBootstrapIcons\BladeBootstrapIconsServiceProvider::class,
            \AndreiIonita\BladeRemixIcon\BladeRemixIconServiceProvider::class,
            \OwenVoke\BladeFontAwesome\BladeFontAwesomeServiceProvider::class,
            \Thehouseofel\TailwindMerge\TailwindMergeServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $app['config']->set('kalion.auth.enabled', false);
    }

    protected function defineRoutes($router)
    {
        $router->get('/home', fn() => 'home')->name('home');
        $router->get('/posts/{slug}', fn() => 'post')->name('post.detail');
        $router->get('/search', fn() => 'search')->name('search');
        $router->post('/logout', fn() => 'logout')->name('logout');
    }

    protected function tearDown(): void
    {
        File::delete($this->app->make(MenuRegistry::class)->cachePath());

        parent::tearDown();
    }

    /** @param list<SidebarItem> $items */
    protected function texts(array $items): array
    {
        return array_map(fn(SidebarItem $item) => $item->isSeparator() ? '---' : $item->text, $items);
    }

    #[Test]
    public function it_uses_the_default_menu_when_the_app_does_not_define_one(): void
    {
        $sidebar = kalion()->menu()->sidebar();

        $this->assertSame('Overview', $sidebar->items[0]->text);
        $this->assertSame(4, collect($sidebar->items)->firstWhere('counterFrom', 'getMessageCounter')->counter);
        $this->assertCount(5, kalion()->menu()->navbar()->items[0]->dropdown->items);
    }

    #[Test]
    public function it_resolves_routes_urls_and_methods(): void
    {
        KalionMenu::define(function () {
            KalionMenu::navbar(search: true, searchRoute: 'search', items: [
                KalionMenu::navbarItemUser(dropdown: KalionMenu::navbarDropdown(items: [
                    KalionMenu::navbarDropdownItem(text: 'Log Out', route: 'logout', method: 'post'),
                ])),
            ]);
            KalionMenu::sidebar(items: [
                KalionMenu::sidebarItem(text: 'Home', route: 'home'),
                KalionMenu::sidebarItem(text: 'Post', route: 'post.detail', routeParams: ['slug' => 'hello']),
                KalionMenu::sidebarItem(text: 'Docs', url: 'https://example.com/docs'),
                KalionMenu::sidebarItem(text: 'Relative', url: '/relative'),
                KalionMenu::sidebarItem(text: 'Missing route', route: 'missing'),
                KalionMenu::sidebarItem(text: 'Nothing'),
            ]);
        });

        $navbar = kalion()->menu()->navbar();
        $logout = $navbar->items[0]->dropdown->items[0];

        $this->assertSame(url('/search'), $navbar->searchAction);
        $this->assertSame(url('/logout'), $logout->href);
        $this->assertSame('POST', $logout->method);
        $this->assertNull($navbar->items[0]->userInfo);

        $hrefs = array_map(fn(SidebarItem $item) => $item->href, kalion()->menu()->sidebar()->items);
        $this->assertSame([url('/home'), url('/posts/hello'), 'https://example.com/docs', url('/relative'), '#', '#'], $hrefs);
    }

    #[Test]
    public function it_applies_the_visibility_and_cleans_the_separators(): void
    {
        KalionMenu::define(function () {
            KalionMenu::sidebar(items: [
                KalionMenu::sidebarSeparator(),
                KalionMenu::sidebarItem(text: 'Home'),
                KalionMenu::sidebarSeparator(),
                KalionMenu::sidebarItem(code: 'hidden', text: 'Hidden'),
                KalionMenu::sidebarSeparator(),
                KalionMenu::sidebarItem(text: 'Visible'),
                KalionMenu::sidebarItem(code: 'admin', text: 'Admin', dropdownItems: [
                    KalionMenu::sidebarItem(code: 'users', text: 'Users'),
                ]),
                KalionMenu::sidebarSeparator(),
            ]);
        });

        KalionMenu::visibility([
            'hidden' => false,
            'users'  => fn(SidebarItem $item) => $item->text === 'Other',
        ]);

        $this->assertSame(['Home', '---', 'Visible'], $this->texts(kalion()->menu()->sidebar()->items));
    }

    #[Test]
    public function it_resolves_the_dynamic_data(): void
    {
        KalionMenu::define(function () {
            KalionMenu::navbar(items: [
                KalionMenu::navbarItem(code: 'notifications', text: 'Notifications', dropdown: KalionMenu::navbarDropdown(
                    style    : KalionMenu::DROPDOWN_STYLE_LIST,
                    items    : [KalionMenu::navbarDropdownItem(text: 'Static')],
                    itemsFrom: 'getNotifications',
                )),
                KalionMenu::navbarItemUser(userInfoFrom: 'getUserInfo'),
            ]);
            KalionMenu::sidebar(items: [
                KalionMenu::sidebarItem(text: 'Messages', counterFrom: 'getCounter'),
            ]);
        });

        KalionMenu::data([
            'getNotifications' => fn() => [
                KalionMenu::navbarDropdownItem(text: 'Object'),
                ['text' => 'Array', 'time' => 'now'],
            ],
            'getUserInfo'      => fn() => ['id' => 7, 'name' => 'John', 'email' => 'john@example.com'],
            'getCounter'       => fn(SidebarItem $item) => strlen($item->text),
        ]);

        $navbar = kalion()->menu()->navbar();

        $this->assertSame(['Static', 'Object', 'Array'], array_map(fn($item) => $item->text, $navbar->items[0]->dropdown->items));
        $this->assertSame('now', $navbar->items[0]->dropdown->items[2]->time);
        $this->assertSame('John', $navbar->items[1]->userInfo->name);
        $this->assertSame(8, kalion()->menu()->sidebar()->items[0]->counter);
    }

    #[Test]
    public function it_fails_when_the_data_is_not_registered(): void
    {
        KalionMenu::define(function () {
            KalionMenu::sidebar(items: [KalionMenu::sidebarItem(text: 'Messages', counterFrom: 'unknown')]);
        });

        $this->expectException(InvalidArgumentException::class);

        kalion()->menu()->sidebar();
    }

    #[Test]
    public function it_validates_the_definition(): void
    {
        $this->assertThrows(fn() => KalionMenu::sidebarItem(text: 'Both', route: 'home', url: '/home'), InvalidArgumentException::class);
        $this->assertThrows(fn() => KalionMenu::sidebarItem(text: 'Method', method: 'OPTIONS'), InvalidArgumentException::class);
        $this->assertThrows(fn() => KalionMenu::navbarDropdown(style: 'other'), InvalidArgumentException::class);
        $this->assertThrows(fn() => KalionMenu::sidebar(), LogicException::class);
    }

    #[Test]
    public function it_caches_and_clears_the_menu_definition(): void
    {
        $registry = $this->app->make(MenuRegistry::class);
        $calls    = 0;

        KalionMenu::define(function () use (&$calls) {
            $calls++;
            KalionMenu::sidebar(items: [KalionMenu::sidebarItem(text: 'Home', route: 'home')]);
        });

        $this->artisan('kalion:menu-cache')->assertSuccessful();
        $this->assertTrue($registry->isCached());
        $this->assertSame(1, $calls);

        $this->assertSame(url('/home'), kalion()->menu()->sidebar()->items[0]->href);
        $this->assertSame(1, $calls);

        $this->artisan('kalion:menu-clear')->assertSuccessful();
        $this->assertFalse($registry->isCached());
    }

    #[Test]
    public function it_renders_the_default_menu(): void
    {
        $navbar  = Blade::render('<x-kal::navbar.full/>');
        $sidebar = Blade::render('<x-kal::sidebar.full/>');

        $this->assertStringContainsString('Jese leos and 5 others started following you.', $navbar);
        $this->assertStringContainsString('<form method="POST" action="' . safe_route('logout', '#') . '"', $navbar);
        $this->assertStringContainsString('Forgot Pass', $sidebar);
        $this->assertStringContainsString('id="dropdown-h-pages"', $sidebar);
        $this->assertStringContainsString('data-tooltip-target="tooltip-settings"', $sidebar);
    }

    #[Test]
    public function it_builds_the_menu_when_the_global_container_is_replaced(): void
    {
        // "optimize" runs "config:cache"/"route:cache" before "kalion:menu-cache", and they boot a fresh
        // application that replaces the global container instance (the one that "app()" returns)
        KalionMenu::define(function () {
            KalionMenu::sidebar(items: [KalionMenu::sidebarItem(text: 'Home', route: 'home')]);
        });

        $original = Container::getInstance();
        $registry = $original->make(MenuRegistry::class);

        Container::setInstance(new Container());

        try {
            $definition = $registry->build();
        } finally {
            Container::setInstance($original);
        }

        $this->assertSame('Home', $definition->sidebar->items[0]->text);
    }

    #[Test]
    public function it_opens_the_links_in_a_new_tab(): void
    {
        KalionMenu::define(function () {
            KalionMenu::navbar(items: [
                KalionMenu::navbarItem(code: 'docs', text: 'Docs', url: 'https://example.com/docs', newTab: true),
                KalionMenu::navbarItemUser(dropdown: KalionMenu::navbarDropdown(itemsFrom: 'getLinks')),
            ]);
            KalionMenu::sidebar(items: [
                KalionMenu::sidebarItem(text: 'External', url: 'https://example.com/external', newTab: true),
                KalionMenu::sidebarItem(text: 'Home', route: 'home'),
            ]);
        });

        KalionMenu::data([
            'getLinks' => fn() => [['text' => 'Status', 'url' => 'https://example.com/status', 'newTab' => true]],
        ]);

        $navbar  = Blade::render('<x-kal::navbar.full/>');
        $sidebar = Blade::render('<x-kal::sidebar.full/>');

        $this->assertMatchesRegularExpression('/href="https:\/\/example.com\/docs"\s+target="_blank" rel="noopener noreferrer"/', $navbar);
        $this->assertMatchesRegularExpression('/href="https:\/\/example.com\/status"\s+target="_blank" rel="noopener noreferrer"/', $navbar);
        $this->assertMatchesRegularExpression('/href="https:\/\/example.com\/external"\s+target="_blank" rel="noopener noreferrer"/', $sidebar);
        $this->assertSame(2, substr_count($navbar, 'target="_blank"'));
        $this->assertSame(1, substr_count($sidebar, 'target="_blank"'));
    }

    #[Test]
    public function it_renders_the_navbar_and_the_sidebar(): void
    {
        KalionMenu::define(function () {
            KalionMenu::navbar(items: [
                KalionMenu::navbarItem(code: 'docs', text: 'Docs', url: 'https://example.com/docs'),
                KalionMenu::navbarItemUser(dropdown: KalionMenu::navbarDropdown(items: [
                    KalionMenu::navbarDropdownItem(text: 'Log Out', route: 'logout', method: 'POST'),
                ])),
            ]);
            KalionMenu::sidebar(items: [
                KalionMenu::sidebarItem(icon: 'heroicon-s-home', text: 'Home', route: 'home'),
                KalionMenu::sidebarItem(text: 'Delete', url: '/delete', method: 'DELETE'),
            ]);
        });

        $navbar = Blade::render('<x-kal::navbar.full/>');
        $this->assertStringContainsString('href="https://example.com/docs"', $navbar);
        $this->assertMatchesRegularExpression('/<form method="POST" action="' . preg_quote(url('/logout'), '/') . '"/', $navbar);

        $sidebar = Blade::render('<x-kal::sidebar.full/>');
        $this->assertStringContainsString('href="' . url('/home') . '"', $sidebar);
        $this->assertStringContainsString('name="_method" value="DELETE"', $sidebar);
    }
}
