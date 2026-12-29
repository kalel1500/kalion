<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Core\Infrastructure\Utilities\Exceptions;

use Illuminate\Support\Facades\Log;
use JsonException;
use Mockery;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\Base\KalionRuntimeException;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Exceptions\ExceptionRenderer;
use Thehouseofel\Kalion\Tests\TestCase;

class ExceptionRendererTest extends TestCase
{
    public function test_json_returns_the_standard_structure_of_kalion_exceptions(): void
    {
        config()->set('app.debug', false);

        $response = ExceptionRenderer::json(new KalionRuntimeException(
            message   : 'Public error',
            data      : ['reason' => 'expected_failure'],
            statusCode: 409,
        ));

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => 'Public error',
            'data'    => ['reason' => 'expected_failure'],
        ], $response->getData(true));
    }

    public function test_json_hides_the_message_of_internal_exceptions_in_production(): void
    {
        config()->set('app.debug', false);

        $response = ExceptionRenderer::json(new RuntimeException('Sensitive error'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('Server Error', $response->getData(true)['message']);
    }

    public function test_json_uses_the_status_title_when_the_http_exception_has_no_message(): void
    {
        config()->set('app.debug', false);

        $response = ExceptionRenderer::json(new NotFoundHttpException());

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('Not Found', $response->getData(true)['message']);
    }

    public function test_json_includes_the_debug_info_only_when_requested_in_debug_mode(): void
    {
        config()->set('app.debug', true);

        $exception = new KalionRuntimeException(
            message  : 'Public error',
            previous : new RuntimeException('Previous error'),
            debugData: ['payload' => ['id' => 1]],
        );

        $content = ExceptionRenderer::json($exception)->getData(true);

        $this->assertSame(KalionRuntimeException::class, $content['exception']);
        $this->assertSame('Previous error', $content['previous']['message']);
        $this->assertSame($exception->getDebugData(), $content['debug_data']);
        $this->assertStringContainsString('payload', array_key_first($content['debug_data']));
        $this->assertSame(['success', 'message', 'data'], array_keys(ExceptionRenderer::json($exception, includeDebugInfo: false)->getData(true)));
    }

    public function test_debug_data_is_not_collected_in_production(): void
    {
        config()->set('app.debug', false);

        $exception = new KalionRuntimeException('Public error', debugData: ['payload' => 'secret']);

        $this->assertSame([], $exception->getDebugData());
        $this->assertSame([], $exception->context());
    }

    public function test_json_returns_safe_fallback_for_non_serializable_response_data(): void
    {
        config()->set('app.debug', true);
        Log::spy();

        $response = ExceptionRenderer::json(new KalionRuntimeException('Public error', data: ['invalid_utf8' => "\xB1\x31"]));
        $content  = $response->getData(true);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertFalse($content['success']);
        $this->assertNull($content['data']);
        $this->assertStringContainsString('could not be serialized', $content['message']);

        Log::shouldHaveReceived('error')
            ->once()
            ->with(
                'The exception response data could not be serialized.',
                Mockery::on(fn(array $logContext): bool =>
                    $logContext['exception'] instanceof JsonException
                    && is_string($logContext['response_data'] ?? null)
                    && str_contains($logContext['response_data'], 'invalid_utf8')
                ),
            );
    }

    public function test_json_does_not_expose_serialization_details_in_production(): void
    {
        config()->set('app.debug', false);
        Log::spy();

        $response = ExceptionRenderer::json(new KalionRuntimeException('Sensitive error', data: ['secret' => "\xB1\x31"]));

        $this->assertSame([
            'success' => false,
            'message' => 'Server Error',
            'data'    => null,
        ], $response->getData(true));

        Log::shouldHaveReceived('error')
            ->once()
            ->with(
                'The exception response data could not be serialized.',
                Mockery::on(fn(array $logContext): bool =>
                    $logContext['exception'] instanceof JsonException
                    && ! array_key_exists('response_data', $logContext)
                ),
            );
    }
}
