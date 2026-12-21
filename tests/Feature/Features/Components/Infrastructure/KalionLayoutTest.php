<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Features\Components\Infrastructure;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\Test;
use Thehouseofel\Kalion\Features\Components\Infrastructure\KalionMenu;
use Thehouseofel\Kalion\Tests\Support\CachesBladeIcons;
use Thehouseofel\Kalion\Tests\TestCase;

class KalionLayoutTest extends TestCase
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

        $app['config']->set('app.name', 'Kalion App');
        $app['config']->set('kalion.auth.enabled', false);
    }

    protected function defineRoutes($router)
    {
        $router->get('/home', fn() => kalion()->layout()->sidebarCollapsed() ? 'collapsed' : 'expanded')->name('home');
        $router->get('/posts', fn() => kalion()->layout()->sidebarCollapsed() ? 'collapsed' : 'expanded')->name('posts');
    }

    protected function defineMenu(): void
    {
        KalionMenu::define(function () {
            KalionMenu::sidebar(items: [
                KalionMenu::sidebarItem(text: 'Home', route: 'home', collapseSidebar: true),
                KalionMenu::sidebarItem(text: 'Posts', route: 'posts'),
            ]);
        });
    }

    #[Test]
    public function it_resolves_the_main_gap(): void
    {
        $layout = kalion()->layout();

        $this->assertSame('20px', $layout->mainGap());
        $this->assertSame('0px', $layout->mainGap(0));
        $this->assertSame('12px', $layout->mainGap('12'));
        $this->assertSame('1.5rem', $layout->mainGap('1.5rem'));

        config(['kalion.layout.main_gap' => '8']);
        $this->assertSame('8px', $layout->mainGap());
    }

    #[Test]
    public function it_resolves_the_head_title(): void
    {
        $this->assertSame('Kalion App', kalion()->layout()->headTitle());
        $this->assertSame('Posts', kalion()->layout()->headTitle('Posts'));
    }

    #[Test]
    public function it_collapses_the_sidebar_by_the_current_page(): void
    {
        config(['kalion.layout.sidebar_state_per_page' => true]);
        $this->defineMenu();

        $this->get('/home')->assertSee('collapsed');
    }

    #[Test]
    public function it_does_not_collapse_the_sidebar_on_pages_without_collapse_sidebar(): void
    {
        config(['kalion.layout.sidebar_state_per_page' => true]);
        $this->defineMenu();

        $this->get('/posts')->assertSee('expanded');
    }

    #[Test]
    public function it_uses_the_user_sidebar_state_without_state_per_page(): void
    {
        config(['kalion.layout.default_sidebar_state' => 'collapsed']);
        $this->defineMenu();

        $this->get('/posts')->assertSee('collapsed');
    }

    #[Test]
    public function it_never_collapses_a_disabled_sidebar(): void
    {
        config(['kalion.layout.default_sidebar_state' => 'collapsed', 'kalion.layout.sidebar_disabled' => true]);

        $this->assertFalse(kalion()->layout()->sidebarEnabled());
        $this->assertFalse(kalion()->layout()->sidebarCollapsed());
    }

    #[Test]
    public function it_renders_the_app_layout(): void
    {
        // Shared by the "web" middleware group in a real request
        view()->share('errors', new ViewErrorBag());

        $html = Blade::render('<x-kal::layout.app :package="true" head-title="My page" :main-gap="0">Page content</x-kal::layout.app>');

        $this->assertStringContainsString('<title>My page</title>', $html);
        $this->assertStringContainsString('--kal-main-gap: 0px;', $html);
        $this->assertStringContainsString('--kal-navbar-height: 57px;', $html);
        $this->assertStringContainsString('Page content', $html);
        $this->assertStringContainsString('id="drawer-navigation"', $html);
    }
}
