<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Support;

use Illuminate\Support\Traits\Macroable;
use TypeError;

/**
 * Validación de tipos en tiempo de ejecución que imita a los tipos nativos de PHP (en modo estricto).
 *
 * Los tipos se indican con la misma sintaxis que los tipos nativos (`int`, `?array`, `array|string|null`,
 * `DateTimeInterface`...) y los errores se lanzan como un `TypeError` con el mismo formato que el de PHP.
 *
 * El parámetro `$scope` (normalmente `static::class`) permite que el error apunte al método de esa clase que se
 * llamó desde fuera (por ejemplo, `PostCollection::from()` o `IntVo::__construct()`) en lugar de al método interno
 * que hizo la validación. Sin `$scope`, el error apunta al método que llamó a `Type`.
 */
class Type
{
    use Macroable;

    /**
     * Indica si el valor cumple el tipo. Como en el modo estricto de PHP, `float` también acepta un `int`.
     * No soporta tipos de intersección (`A&B`).
     */
    public static function is(mixed $value, string $type): bool
    {
        if (str_starts_with($type, '?')) {
            return $value === null || self::is($value, substr($type, 1));
        }

        foreach (explode('|', $type) as $single) {
            if (self::matches($value, trim($single))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param class-string|null $scope
     * @throws TypeError Si el valor no cumple el tipo.
     */
    public static function ensure(
        mixed   $value,
        string  $type,
        int     $argumentPosition = 1,
        string  $argumentName = 'value',
        ?string $scope = null
    ): mixed
    {
        if (self::is($value, $type)) {
            return $value;
        }

        self::throwTypeError($value, $type, $argumentPosition, $argumentName, $scope);
    }

    /**
     * @param class-string|null $scope
     * @throws TypeError Si el valor no es un `array` ni `null`.
     */
    public static function ensureArrayOrNull(mixed $value, int $argumentPosition = 1, string $argumentName = 'value', ?string $scope = null): ?array
    {
        return self::ensure($value, '?array', $argumentPosition, $argumentName, $scope);
    }

    /**
     * @param class-string|null $scope
     * @throws TypeError Si el valor no es un `array`, un `string` ni `null`.
     */
    public static function ensureArrayOrStringOrNull(mixed $value, int $argumentPosition = 1, string $argumentName = 'value', ?string $scope = null): array|string|null
    {
        return self::ensure($value, 'array|string|null', $argumentPosition, $argumentName, $scope);
    }

    /**
     * Lanza un `TypeError` con el formato nativo de PHP:
     * `Class::method(): Argument #1 ($value) must be of type int, string given, called in /file.php on line 10`.
     *
     * @param class-string|null $scope Clase cuyo método llamado desde fuera se indica en el error (ver la clase).
     */
    public static function throwTypeError(
        mixed   $value,
        string  $expectedType,
        int     $argumentPosition = 1,
        string  $argumentName = 'value',
        ?string $scope = null
    ): never
    {
        $caller   = self::resolveCaller($scope);
        $function = $caller['function'] ?? 'unknown';
        $class    = $scope ?? $caller['class'] ?? null;

        $message = sprintf(
            '%s(): Argument #%d ($%s) must be of type %s, %s given',
            $class !== null ? "{$class}::{$function}" : $function,
            $argumentPosition,
            $argumentName,
            $expectedType,
            get_debug_type($value)
        );

        if (isset($caller['file'], $caller['line'])) {
            $message .= sprintf(', called in %s on line %d', $caller['file'], $caller['line']);
        }

        throw new TypeError($message);
    }

    private static function matches(mixed $value, string $type): bool
    {
        return match (strtolower($type)) {
            'mixed'    => true,
            'null'     => $value === null,
            'int'      => is_int($value),
            'float'    => is_float($value) || is_int($value),
            'string'   => is_string($value),
            'bool'     => is_bool($value),
            'true'     => $value === true,
            'false'    => $value === false,
            'array'    => is_array($value),
            'object'   => is_object($value),
            'iterable' => is_iterable($value),
            'callable' => is_callable($value),
            default    => $value instanceof $type,
        };
    }

    /**
     * Frame del método que recibió el valor: el primero fuera de `Type` o, con `$scope`, el más externo de la
     * primera cadena de llamadas a métodos de `$scope` (o de sus padres y traits). Su `file`/`line` es desde donde
     * se llamó.
     *
     * @param class-string|null $scope
     */
    private static function resolveCaller(?string $scope): ?array
    {
        $frames = array_values(array_filter(
            debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS),
            fn(array $frame) => ($frame['class'] ?? null) !== self::class
        ));

        if ($scope === null) {
            return $frames[0] ?? null;
        }

        $caller = null;
        foreach ($frames as $frame) {
            if (isset($frame['class']) && is_a($scope, $frame['class'], allow_string: true)) {
                $caller = $frame;
                continue;
            }

            if ($caller !== null) {
                break;
            }
        }

        return $caller ?? $frames[0] ?? null;
    }
}
