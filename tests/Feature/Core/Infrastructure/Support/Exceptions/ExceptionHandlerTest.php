<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Core\Infrastructure\Support\Exceptions;

use Illuminate\Contracts\Debug\ExceptionHandler as ExceptionHandlerContract;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\WithConfig;
use Thehouseofel\Kalion\Core\Domain\Exceptions\Base\KalionHttpException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\Base\KalionRuntimeException;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Exceptions\ExceptionHandler;
use Thehouseofel\Kalion\Tests\TestCase;

class ExceptionHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        ExceptionHandler::handle(new Exceptions($this->app->make(ExceptionHandlerContract::class)));
    }

    public function test_kalion_exceptions_return_the_standard_json_with_their_headers(): void
    {
        config()->set('app.debug', false);
        Route::get('ajax/kalion', fn() => throw new KalionHttpException(429, 'Slow down', data: ['retry' => true], headers: ['Retry-After' => '60']));

        $this->get('ajax/kalion')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '60')
            ->assertExactJson(['success' => false, 'message' => 'Slow down', 'data' => ['retry' => true]]);
    }

    public function test_json_rendered_by_laravel_gets_the_standard_structure_keeping_its_headers(): void
    {
        config()->set('app.debug', false);
        Route::get('ajax/laravel', fn() => abort(429, 'Too many', ['Retry-After' => '5']));

        $this->get('ajax/laravel')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '5')
            ->assertExactJson(['success' => false, 'message' => 'Too many', 'data' => null]);
    }

    #[WithConfig('app.debug', true, defer: false)]
    public function test_debug_page_keeps_the_status_code_and_shows_the_debug_data(): void
    {
        Route::get('debug-page', fn() => throw new KalionRuntimeException('Conflict', statusCode: 409, debugData: ['payload' => 'value']));

        $this->get('debug-page')
            ->assertStatus(409)
            ->assertSee('Kalion debug data');
    }
}
