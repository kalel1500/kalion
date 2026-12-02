<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Support;

/**
 * Blade Icons escanea todos los SVG de los sets en cada arranque de la app si no existe su manifiesto,
 * lo que es muy lento en Windows. Lo generamos una sola vez por ejecución y lo borramos al terminar.
 */
trait CachesBladeIcons
{
    protected function setUpCachesBladeIcons(): void
    {
        if (defined('KALION_TESTS_BLADE_ICONS_CACHED')) {
            return;
        }

        define('KALION_TESTS_BLADE_ICONS_CACHED', true);

        $this->artisan('icons:cache')->assertSuccessful();

        $manifest = $this->app->bootstrapPath('cache/blade-icons.php');
        register_shutdown_function(static fn() => @unlink($manifest));
    }
}
