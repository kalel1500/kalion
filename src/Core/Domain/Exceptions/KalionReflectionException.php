<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Exceptions;

use Thehouseofel\Kalion\Core\Domain\Exceptions\Base\KalionRuntimeException;
use Throwable;

class KalionReflectionException extends KalionRuntimeException
{
    const STATUS_CODE = 500; // HTTP_INTERNAL_SERVER_ERROR

    public static function constructorMissing(string $class): static
    {
        return new static("The class $class has no constructor.");
    }

    public static function intersectionTypeNotSupported(string $param, string $class, string $method): static
    {
        return new static("Intersection types are not supported for the $$param parameter in $class::$method().");
    }

    public static function unionTypeNotSupported(string $param, string $class, string $method): static
    {
        return new static("Union types are not supported for the $$param parameter in $class::$method().");
    }

    public static function typeRequiredOnParam(string $param, string $class, string $method): static
    {
        return new static("The \$$param parameter in $class::$method() has no declared type");
    }

    public static function wrongComputedReturnType(): static
    {
        return new static("Computed method return types must not be null. Union and intersection return types are not supported.");
    }

    public static function unexpectedTypeInConstructor(string $class, string $parameter): static
    {
        return new static("Unexpected argument type when constructing the class $class. The argument $parameter was passed with an incorrect type. It was expected to be a primitive type (such as string, int, bool, etc.) or an instance of a class that extends BackedEnum or AbstractValueObject (or ArrayConvertible in DTO).");
    }

    public static function withAttributeNotSupported(string $class, string $parameter, ?string $type): static
    {
        $type ??= 'mixed';
        return new static("The #[With] attribute of the \$$parameter parameter in $class can only be used with entities or relatable collections, $type given.");
    }

    public static function disabledReflection(string $class): static
    {
        return new self(
            "The class {$class} defines the DisableReflection attribute. You must implement " .
            "either the 'props' method, or the 'toArray' method (along with 'toBuildArray' " .
            "if you need it, for example, in 'toCollection()'). Alternatively, enable 'useJsonSerialization' " .
            "in the attribute."
        );
    }

    public static function jsonSerializationFailed(string $class, array $props, Throwable $previous): static
    {
        return new static(
            message  : "Failed to serialize {$class} to an array using JSON serialization. " .
                       "The object may contain unsupported values, malformed UTF-8, or circular references.",
            previous : $previous,
            debugData: [
                'serialization_class'  => $class,
                'serialization_target' => $props,
            ],
        );
    }

    public static function resolveFailedToHydrate(Throwable $th, string $expectedClass, KalionReflectionException $exception): Throwable
    {
        $class = $th->getTrace()[0]['class'] ?? null;
        return ($class && is_a($class, $expectedClass, true)) ? $exception : $th;
    }

    public static function failedToHydrateValueObject(string $class, string $param, string $expectedClass, $value, string $errorMessage): static
    {
        $type = get_debug_type($value);
        return new static("Failed to hydrate $class using from(): parameter \"$param\" expected an instance of $expectedClass (or a compatible primitive), but received $type. Error: $errorMessage");
    }

    public static function failedToHydrateClass(string $class, string $errorMessage): static
    {
        return new static("Failed to hydrate $class using from(). Error: $errorMessage");
    }
}
