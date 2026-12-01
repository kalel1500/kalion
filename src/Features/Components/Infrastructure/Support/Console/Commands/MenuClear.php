<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure\Support\Console\Commands;

use Illuminate\Console\Command;
use Thehouseofel\Kalion\Features\Components\Infrastructure\Menu\MenuRegistry;

class MenuClear extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kalion:menu-clear';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove the menu cache file';

    /**
     * Execute the console command.
     */
    public function handle(MenuRegistry $registry): void
    {
        $registry->clearCache();

        $this->components->info('Menu cache cleared successfully.');
    }
}
