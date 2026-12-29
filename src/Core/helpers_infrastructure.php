<?php

declare(strict_types=1);

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\ResultDto;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\Broadcast;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\ResponseStream;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Exceptions\ExceptionRenderer;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Response\ResponseStreamer;
use function Illuminate\Filesystem\join_paths;

if (! function_exists('response_json')) {
    function response_json(bool $success, string $message, array|object|string|null $data = null, int $responseCode = 200): JsonResponse
    {
        return response()->json([
            'success' => $success,
            'message' => $message,
            'data'    => $data
        ], $responseCode);
    }
}

if (! function_exists('response_json_with')) {
    function response_json_with(array $data = [], int $responseCode = Response::HTTP_OK): JsonResponse
    {
        return response()->json($data, $responseCode);
    }
}

if (! function_exists('response_json_error')) {
    /**
     * JSON response with the standard structure (`success`, `message`, `data`) for any exception.
     * The debug information is added when `$includeDebugInfo` is `true` and debug mode is enabled.
     */
    function response_json_error(Throwable $e, bool $includeDebugInfo = true): JsonResponse
    {
        return ExceptionRenderer::json($e, $includeDebugInfo);
    }
}

if (! function_exists('response_stream')) {
    /**
     * @param callable(ResponseStreamer): void $callback
     */
    function response_stream(callable $callback, int $status = 200, array $headers = []): StreamedResponse
    {
        return ResponseStream::make($callback, $status, $headers);
    }
}

if (! function_exists('src_path')) {
    /**
     * Get the path to the application folder.
     */
    function src_path(string $path = ''): string
    {
        $srcPath = base_path('src');
        return join_paths($srcPath, $path);
    }
}

if (! function_exists('safe_route')) {
    function safe_route(?string $name, ?string $default = null, array $params = []): ?string
    {
        $fallback = match ($default) {
            null    => null,
            '#'     => '#',
            default => url($default),
        };

        try {
            return is_null($name) ? $fallback : route($name, $params);
        } catch (\Symfony\Component\Routing\Exception\RouteNotFoundException $exception) {
            return $fallback;
        }
    }
}

if (! function_exists('app_url')) {
    function app_url(): string
    {
        return url('/');
    }
}

if (! function_exists('vite_asset')) {
    function vite_asset(string $asset, bool $silent = false): ?string
    {
        try {
            return \Illuminate\Support\Facades\Vite::asset($asset);
        } catch (\Illuminate\Foundation\ViteException $exception) {
            if (! $silent) {
                throw $exception;
            }

            return null;
        }
    }
}

if (! function_exists('safe_broadcast')) {
    function safe_broadcast(ShouldBroadcast $event): ResultDto
    {
        return Broadcast::dispatch($event);
    }
}
