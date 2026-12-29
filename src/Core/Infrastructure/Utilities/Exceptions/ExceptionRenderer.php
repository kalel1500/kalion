<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Infrastructure\Utilities\Exceptions;

use Illuminate\Foundation\Exceptions\Renderer\Renderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use JsonException;
use Thehouseofel\Kalion\Core\Domain\Support\Internal\DebugData;
use Throwable;

/**
 * Builds the HTTP responses of the exceptions.
 *
 * @internal This class is intended for internal package usage only.
 */
final class ExceptionRenderer
{
    /**
     * JSON response with the standard structure (`success`, `message`, `data`).
     *
     * If the `data` can not be serialized, the error is logged and a generic error response is returned.
     */
    public static function json(Throwable $e, bool $includeDebugInfo = true): JsonResponse
    {
        $context = ExceptionContext::fromThrowable($e);

        try {
            return new JsonResponse(
                data   : $context->toArray($includeDebugInfo),
                status : $context->statusCode,
                headers: $context->headers,
                options: JSON_THROW_ON_ERROR,
            );
        } catch (JsonException|InvalidArgumentException $exception) {
            $logContext = ['exception' => $exception];

            if (kalion()->isDebug()) {
                $logContext['response_data'] = DebugData::dump($context->data);
            }

            logger()->error('The exception response data could not be serialized.', $logContext);

            return new JsonResponse([
                'success' => false,
                'message' => kalion()->isDebug()
                    ? 'The exception response data could not be serialized: ' . $exception->getMessage()
                    : kalion()->trans('Server Error'),
                'data'    => null,
            ], 500);
        }
    }

    /**
     * Kalion error page.
     */
    public static function errorPage(Throwable $e): Response
    {
        $context = ExceptionContext::fromThrowable($e);

        return response()->view('kal::pages.exceptions.error', compact('context'), $context->statusCode, $context->headers);
    }

    /**
     * Laravel's debug trace page, with the Kalion debug data panel appended when the exception has debug data.
     *
     * @param int|null $statusCode Overrides the status code of the exception (e.g. when rendering the previous exception).
     */
    public static function debugPage(Throwable $e, Request $request, ?int $statusCode = null): Response
    {
        $context = ExceptionContext::fromThrowable($e);
        $html    = app(Renderer::class)->render($request, $e);

        if ($context->debugData !== []) {
            $panel = view('kal::pages.exceptions.debug-data', ['debugData' => $context->debugData])->render();
            $html  = str_contains($html, '</body>')
                ? str_replace('</body>', $panel . '</body>', $html)
                : $html . $panel;
        }

        return response($html, $statusCode ?? $context->statusCode, $context->headers);
    }
}
