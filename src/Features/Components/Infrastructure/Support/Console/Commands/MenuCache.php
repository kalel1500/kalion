<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure\Support\Console\Commands;

use Illuminate\Console\Command;
use Thehouseofel\Kalion\Features\Components\Infrastructure\Menu\MenuRegistry;

class MenuCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kalion:menu-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a cache file of the menu defined with KalionMenu::define()';

    /**
     * Execute the console command.
     */
    public function handle(MenuRegistry $registry): void
    {
        $registry->cache();

        $this->components->info('Menu cached successfully.');
    }
}
