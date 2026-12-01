<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Install\Attributes\Step;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Install\Attributes\Title;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Install\StepBase;

#[Step(
    paths      : '',
    title      : '%s providers al archivo "bootstrap/providers.php"',
    skip       : false,
    getPathFrom: null
)]
class AddProvidersToBootstrapFile extends StepBase
{
    protected array $providers = [
        'App\Providers\DependencyServiceProvider',
        'App\Providers\MenuServiceProvider',
    ];

    #[Title('Añadiendo')]
    public function up(): void
    {
        if ($this->data->withExamples) {
            foreach ($this->providers as $provider) {
                ServiceProvider::addProviderToBootstrapFile($provider);
            }
        } else {
            $this->down();
        }
    }

    #[Title('Eliminando')]
    public function down(): void
    {
        foreach ($this->providers as $provider) {
            ServiceProvider::removeProviderFromBootstrapFile($provider);
        }
    }
}
