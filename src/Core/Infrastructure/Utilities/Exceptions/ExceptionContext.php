<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Infrastructure\Utilities\Exceptions;

use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Thehouseofel\Kalion\Core\Domain\Contracts\Exceptions\KalionExceptionInterface;
use Thehouseofel\Kalion\Core\Domain\Exceptions\Base\KalionHttpException;
use Throwable;

/**
 * Read model with everything needed to present an exception to the client
 * (JSON response, error page or debug trace).
 *
 * It is built at render time from any `Throwable`, so the translations use the locale of the response.
 *
 * @internal This class is intended for internal package usage only.
 */
final class ExceptionContext
{
    /**
     * Titles that differ from the Symfony status texts (same as the ones used by Laravel's error pages).
     */
    private const TITLES = [
        419 => 'Page Expired',
        500 => 'Server Error',
    ];

    /**
     * @param array<string, string> $headers
     * @param array<string, string> $debugData
     */
    private function __construct(
        public readonly Throwable $exception,
        public readonly int       $statusCode,
        public readonly string    $title,
        public readonly string    $message,
        public readonly bool      $success,
        public readonly ?array    $data,
        public readonly array     $headers,
        public readonly array     $debugData,
        public readonly bool      $showLogout,
    )
    {
    }

    public static function fromThrowable(Throwable $e): self
    {
        $statusCode = self::resolveStatusCode($e);
        $title      = self::resolveTitle($statusCode);
        $isKalion   = $e instanceof KalionExceptionInterface;

        return new self(
            exception : $e,
            statusCode: $statusCode,
            title     : $title,
            message   : self::resolveMessage($e, $title),
            success   : $isKalion && $e->isSuccess(),
            data      : $isKalion ? $e->getData() : null,
            headers   : $e instanceof HttpExceptionInterface ? $e->getHeaders() : [],
            debugData : $isKalion ? $e->getDebugData() : [],
            showLogout: $e instanceof KalionHttpException
                        && $e::SHOW_LOGOUT_FORM
                        && kalion()->config()->exceptionsShowLogoutForm(),
        );
    }

    /**
     * Standard response structure (`success`, `message`, `data`), plus the debug information
     * (`exception`, `file`, `line`, `trace`, `previous`, `debug_data`) when requested and debug mode is enabled.
     */
    public function toArray(bool $includeDebugInfo = true): array
    {
        $array = [
            'success' => $this->success,
            'message' => $this->message,
            'data'    => $this->data,
        ];

        if (! $includeDebugInfo || ! kalion()->isDebug()) {
            return $array;
        }

        $previous = $this->exception->getPrevious();

        return [
            ...$array,
            'exception'  => get_class($this->exception),
            'file'       => $this->exception->getFile(),
            'line'       => $this->exception->getLine(),
            'trace'      => array_map(fn(array $frame) => Arr::except($frame, ['args']), $this->exception->getTrace()),
            'previous'   => $previous === null ? null : self::fromThrowable($previous)->toArray(),
            'debug_data' => $this->debugData,
        ];
    }

    private static function resolveStatusCode(Throwable $e): int
    {
        return ($e instanceof KalionExceptionInterface || $e instanceof HttpExceptionInterface)
            ? $e->getStatusCode()
            : Response::HTTP_INTERNAL_SERVER_ERROR;
    }

    private static function resolveTitle(int $statusCode): string
    {
        return kalion()->trans(self::TITLES[$statusCode] ?? Response::$statusTexts[$statusCode] ?? 'Unknown Error');
    }

    /**
     * The original message is only exposed when it is meant for the client (Kalion and HTTP exceptions)
     * or in debug mode. Otherwise, or when it is empty, the title is used.
     */
    private static function resolveMessage(Throwable $e, string $title): string
    {
        $message  = $e->getMessage();
        $isPublic = $e instanceof KalionExceptionInterface || $e instanceof HttpExceptionInterface || kalion()->isDebug();

        return ($isPublic && $message !== '') ? $message : $title;
    }
}
