<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Infrastructure\Support\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Thehouseofel\Kalion\Core\Domain\Contracts\Exceptions\KalionExceptionInterface;
use Thehouseofel\Kalion\Core\Domain\Exceptions\Base\KalionHttpException;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Exceptions\ExceptionRenderer;
use Throwable;

/**
 * Configures the exception rendering of the application. Call it from `bootstrap/app.php`:
 *
 * ```php
 * ->withExceptions(function (Exceptions $exceptions): void {
 *     ExceptionHandler::handle($exceptions);
 * })
 * ```
 *
 * Laravel first calls the `render()` callbacks (the first one returning a response wins) and then the `respond()` ones.
 */
final class ExceptionHandler
{
    /**
     * @param bool $overrideModelNotFound Render the trace of the `ModelNotFoundException` (instead of the `NotFoundHttpException` that wraps it) in debug mode.
     * @param bool $overrideHttp Render the trace of the `HttpException` in debug mode (Laravel always renders its error page).
     */
    public static function handle(Exceptions $exceptions, bool $overrideModelNotFound = true, bool $overrideHttp = true): void
    {
        if ($overrideModelNotFound) {
            $exceptions->render(function (NotFoundHttpException $e, Request $request) {
                $previous = $e->getPrevious();

                if (! ($previous instanceof ModelNotFoundException) || ! self::shouldRenderDebugPage($request)) {
                    return null;
                }

                return ExceptionRenderer::debugPage($previous, $request, $e->getStatusCode());
            });
        }

        if ($overrideHttp) {
            $exceptions->render(function (HttpException $e, Request $request) {
                return self::shouldRenderDebugPage($request) ? ExceptionRenderer::debugPage($e, $request) : null;
            });
        }

        $exceptions->render(function (KalionExceptionInterface $e, Request $request) {
            if (self::shouldRenderJson($request)) {
                return ExceptionRenderer::json($e);
            }

            $hidesTrace = $e instanceof KalionHttpException && ! $e::SHOULD_RENDER_TRACE;

            if (! kalion()->isDebug() || $hidesTrace) {
                return ExceptionRenderer::errorPage($e);
            }

            return ExceptionRenderer::debugPage($e, $request);
        });

        $exceptions->shouldRenderJsonWhen(fn(Request $request, Throwable $e) => self::shouldRenderJson($request));

        // Ensure every JSON error response (including the ones rendered by Laravel) has the standard structure
        $exceptions->respond(function (Response $response) {
            if (! ($response instanceof JsonResponse)) {
                return $response;
            }

            $data = $response->getData(true);

            if (is_array($data)) {
                $response->setData([...['success' => false, 'message' => '', 'data' => null], ...$data]);
            }

            return $response;
        });
    }

    /**
     * A JSON response is expected when the request asks for it or when the URL contains an `ajax` or `fetch` segment.
     */
    private static function shouldRenderJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('ajax/*', '*/ajax/*', 'fetch/*', '*/fetch/*');
    }

    private static function shouldRenderDebugPage(Request $request): bool
    {
        return kalion()->isDebug() && ! self::shouldRenderJson($request);
    }
}
