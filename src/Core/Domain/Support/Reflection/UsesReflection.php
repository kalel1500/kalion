<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Support\Reflection;

use Illuminate\Support\Arr;
use JsonException;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionUnionType;
use Thehouseofel\Kalion\Core\Domain\Contracts\Arrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\BuildArrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Constructable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Hydratable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Parsable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Relatable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Resolvable;
use Thehouseofel\Kalion\Core\Domain\Exceptions\KalionReflectionException;
use Thehouseofel\Kalion\Core\Domain\Objects\Attributes\BuildParams;
use Thehouseofel\Kalion\Core\Domain\Objects\Attributes\UseMethod;
use Thehouseofel\Kalion\Core\Domain\Objects\Attributes\With;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\Attributes\DisableReflection;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\Computed;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\AbstractId;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractArrayVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractBoolVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractDateTimeVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractFloatVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractIntVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractJsonVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractStringVo;
use Thehouseofel\Kalion\Core\Domain\Support\Internal\Serialization;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\ComputedMetadata;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\ConstructorParams;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\DisabledData;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\ParamMetadata;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\ReflectionConfig;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\UnionTypeResolution;
use Thehouseofel\Kalion\Core\Domain\Support\Type;

trait UsesReflection
{
    private static array $reflectionCache         = [];
    private static array $reflectionDisabledCache = [];
    private static array $reflectionConfigCache   = [];
    private static array $reflectionComputedCache = [];

    abstract protected static function reflectionConfig(): ReflectionConfig;

    private static function config(): ReflectionConfig
    {
        $className = static::class;

        return self::$reflectionConfigCache[$className] ??= static::reflectionConfig();
    }

    private static function getParamMetadata(ReflectionParameter|ReflectionProperty $param, bool $allowUnionTypes, bool $hydrate): ParamMetadata
    {
        $className = static::class;
        $paramName = $param->getName();
        $paramType = $param->getType();

        // Intersection type → no permitido
        if ($paramType instanceof ReflectionIntersectionType) {
            throw KalionReflectionException::intersectionTypeNotSupported($paramName, $className, '__construct');
        }

        $typeName   = null;
        $class      = null;
        $allowsNull = true;
        $isId       = false;

        // Union type (ej. [ent => IdVo|IdNullVo, dto => in props])
        if ($paramType instanceof ReflectionUnionType) {
            $unionType = self::resolveUnionType(
                paramType      : $paramType,
                paramName      : $paramName,
                className      : $className,
                allowUnionTypes: $allowUnionTypes,
            );

            $typeName   = $unionType->typeName;
            $class      = $unionType->class;
            $allowsNull = $unionType->allowsNull;
            $isId       = $unionType->isId;
        }

        // Named type (Class)
        if ($paramType instanceof ReflectionNamedType && $class === null && $typeName === null) {
            $typeName   = $paramType->getName();
            $class      = $paramType->isBuiltin() ? null : $typeName;
            $allowsNull = $paramType->allowsNull();
        }

        // Attr: UseMethod
        $useMethodAttr = $param->getAttributes(UseMethod::class);
        $useMethod     = ! empty($useMethodAttr) ? $useMethodAttr[0]->newInstance()->method : null;

        // Attr: BuildParams
        $buildParamsAttrs = $param->getAttributes(BuildParams::class);
        $makeParams       = ! empty($buildParamsAttrs) ? $buildParamsAttrs[0]->newInstance()->params : null;

        $classIsNull     = $class === null;

        // Attr: With
        $withAttrs = $param->getAttributes(With::class);
        $with      = ! empty($withAttrs) ? $withAttrs[0]->newInstance() : null;
        if ($with !== null && ($classIsNull || ! is_a($class, Relatable::class, true))) {
            throw KalionReflectionException::withAttributeNotSupported($className, $paramName, $typeName);
        }

        $isEnum          = ! $classIsNull && is_a($class, class: \BackedEnum::class, allow_string: true);
        $isVo            = ! $classIsNull && is_a($class, class: AbstractValueObject::class, allow_string: true);
        $isConstructable = ! $classIsNull && is_a($class, class: Constructable::class, allow_string: true);
        $isHydratable    = ! $classIsNull && is_a($class, class: Hydratable::class, allow_string: true);
        $isParsable      = ! $classIsNull && is_a($class, class: Parsable::class, allow_string: true);
        $isResolvable    = ! $classIsNull && is_a($class, class: Resolvable::class, allow_string: true);
        $isArrayable     = ! $classIsNull && is_a($class, class: Arrayable::class, allow_string: true);
        $isDateVo        = ! $classIsNull && is_a($class, class: AbstractDateTimeVo::class, allow_string: true);

        // Metodo con el que se crea el valor: from() al construir; hydrate()/parse() al hidratar (datos serializados
        // que hay que castear); resolve() en las uniones de Ids (IdVo|IdNullVo) para elegir la clase según el valor.
        $makeMethod = match (true) {
            $classIsNull                => null,
            $useMethod !== null         => $useMethod,
            $isId && $isResolvable      => 'resolve',
            $hydrate && $isParsable     => 'parse',
            $hydrate && $isHydratable   => 'hydrate',
            $isEnum || $isConstructable => 'from',
            default                     => throw KalionReflectionException::unexpectedTypeInConstructor($className, $paramName),
        };

        $propsMethod = match (true) {
            $isArrayable => 'toArray',
            $isDateVo    => 'jsonSerialize',
            default      => null,
        };

        $castType = match (true) {
            $classIsNull                                                     => $typeName,
            is_a($class, class: AbstractArrayVo::class, allow_string: true)  => 'array',
            is_a($class, class: AbstractBoolVo::class, allow_string: true)   => 'bool',
            is_a($class, class: AbstractFloatVo::class, allow_string: true)  => 'float',
            is_a($class, class: AbstractIntVo::class, allow_string: true)    => 'int',
            is_a($class, class: AbstractJsonVo::class, allow_string: true)   => 'string',
            is_a($class, class: AbstractStringVo::class, allow_string: true) => 'string',
            default                                                          => null,
        };

        return new ParamMetadata(
            paramName  : $paramName,
            typeName   : $typeName,
            class      : $class,
            isId       : $isId,
            allowsNull : $allowsNull,
            useMethod  : $useMethod,
            makeParams : $makeParams,
            with       : $with,
            isEnum     : $isEnum,
            isVo       : $isVo,
            makeMethod : $makeMethod,
            propsMethod: $propsMethod,
            castType   : $castType,
        );
    }

    private static function resolveConstructorParams(bool $hydrate): ConstructorParams
    {
        $className = static::class;
        $cacheKey  = $className . ($hydrate ? ':hydrate' : '');

        if (! isset(self::$reflectionCache[$cacheKey])) {
            $reflection  = new ReflectionClass($className); // REFLECTION - cached
            $constructor = $reflection->getConstructor();

            if (! $constructor) {
                throw KalionReflectionException::constructorMissing($className);
            }

            $newParamsMake  = [];
            $newParamsProps = [];

            foreach ($constructor->getParameters() as $param) {
                $newParamsMake[] = self::getParamMetadata($param, allowUnionTypes: false, hydrate: $hydrate);
            }

            if (self::config()->props_from_public) {
                foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $prop) {
                    $newParamsProps[] = self::getParamMetadata($prop, allowUnionTypes: true, hydrate: $hydrate);
                }
            } else {
                $newParamsProps = $newParamsMake;
            }

            self::$reflectionCache[$cacheKey] = new ConstructorParams(
                make : $newParamsMake,
                props: $newParamsProps,
            );
        }

        return self::$reflectionCache[$cacheKey];
    }

    private static function resolveUnionType(ReflectionUnionType $paramType, string $paramName, string $className, bool $allowUnionTypes): UnionTypeResolution
    {
        $allowsNull = $paramType->allowsNull();

        if (self::config()->allow_id_union) {
            $types = array_values(array_filter(
                array   : $paramType->getTypes(),
                callback: fn($t) => $t instanceof ReflectionNamedType && ! $t->isBuiltin()
            ));

            foreach ($types as $namedType) {
                $candidate = $namedType->getName();
                if (AbstractId::isIdClass($candidate) && ! str_ends_with($candidate, 'NullVo')) {
                    return new UnionTypeResolution(
                        typeName  : $candidate,
                        class     : $candidate,
                        allowsNull: $allowsNull,
                        isId      : true,
                    );
                }
            }
        }

        if (! $allowUnionTypes) {
            throw KalionReflectionException::unionTypeNotSupported($paramName, $className, '__construct');
        }

        $first = $paramType->getTypes()[0];
        if (! $first instanceof ReflectionNamedType) {
            throw KalionReflectionException::unionTypeNotSupported($paramName, $className, '__construct');
        }

        $typeName = $first->getName();
        $class    = $first->isBuiltin() ? null : $typeName;
        return new UnionTypeResolution(
            typeName  : $typeName,
            class     : $class,
            allowsNull: $allowsNull,
            isId      : false,
        );
    }

    private static function reflectionDisabledData(): DisabledData
    {
        $className = static::class;

        if (isset(self::$reflectionDisabledCache[$className])) {
            return self::$reflectionDisabledCache[$className];
        }

        if (!self::config()->allow_disable_reflection) {
            return self::$reflectionDisabledCache[$className] = new DisabledData(
                isDisabled          : false,
                useJsonSerialization: false,
            );
        }

        $reflection = new ReflectionClass($className); // REFLECTION - cached
        $attributes = $reflection->getAttributes(DisableReflection::class);
        $instance   = ! empty($attributes) ? $attributes[0]->newInstance() : null;

        return self::$reflectionDisabledCache[$className] = new DisabledData(
            isDisabled          : $instance !== null,
            useJsonSerialization: (bool)($instance?->useJsonSerialization ?? false),
        );
    }


    private static function castResolvedValue(mixed $value, ?string $castType, bool $hydrate): mixed
    {
        if (! $hydrate || $value === null || $castType === null) {
            return $value;
        }

        return match ($castType) {
            'array'  => (array)$value,
            'bool'   => (bool)$value,
            'float'  => (float)$value,
            'int'    => (int)$value,
            'string' => (string)$value,
        };
    }

    private static function hydrateParamValue(ParamMetadata $meta, mixed $value): mixed
    {
        $paramName  = $meta->paramName;
        $class      = $meta->class;
        $allowsNull = $meta->allowsNull;
        $isEnum     = $meta->isEnum;
        $method     = $meta->makeMethod;
        $makeParams = $meta->makeParams ?? [];
        $with       = $meta->with;

        try {
            if (($allowsNull && $value === null) || $method === null || ($value instanceof $class)) {
                return $value;
            }

            if (! $allowsNull && $value === null && $isEnum) {
                return $class::$method(KALION_ENUM_NULL_VALUE);
            }

            $result = $class::$method($value, ...$makeParams);

            return ($with === null || $result === null) ? $result : $result->with($with->relations, $with->isFull);
        } catch (\Throwable $th) {
            throw KalionReflectionException::resolveFailedToHydrate(
                th           : $th,
                expectedClass: AbstractValueObject::class,
                exception    : KalionReflectionException::failedToHydrateValueObject(static::class, $paramName, $class, $value, $th->getMessage())
            );
        }
    }

    private static function executeHydrationWrite(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (\Throwable $th) {
            throw KalionReflectionException::resolveFailedToHydrate(
                th           : $th,
                expectedClass: self::config()->expected_exception_class,
                exception    : KalionReflectionException::failedToHydrateClass(static::class, $th->getMessage())
            );
        }
    }

    /**
     * Acepta un array o un string JSON (que debe representar un objeto o un array).
     *
     * @template T of array|string|null
     * @param T $value
     * @return (T is null ? null : static)
     */
    public static function from($value): ?static
    {
        return self::build($value, false);
    }

    /**
     * Acepta un array o un string JSON (que debe representar un objeto o un array).
     *
     * @template T of array|string|null
     * @param T $value
     * @return (T is null ? null : static)
     */
    public static function hydrate($value): ?static
    {
        return self::build($value, true);
    }

    private static function build($value, bool $hydrate): ?static
    {
        $value = Type::ensureArrayOrStringOrNull($value, scope: static::class);

        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = Serialization::jsonStringToArrayOrFail($value);
        }

        $self = self::buildFromReflection($value, $hydrate);
        $self->afterBuild($value);
        return $self;
    }

    /**
     * Hook que se ejecuta tras crear la instancia con `from()` o `hydrate()`, con los datos de origen.
     */
    protected function afterBuild(array $data): void
    {
        //
    }

    private static function buildFromReflection(array $data, bool $hydrate): static
    {
        $disabled = self::reflectionDisabledData();
        if ($disabled->isDisabled) {
            return new static(...array_values($data));
        }

        $args = [];

        $params = self::resolveConstructorParams($hydrate)->make;
        $isAssoc = Arr::isAssoc($data);

        foreach ($params as $key => $meta) {
            $sourceKey = $isAssoc ? $meta->paramName : $key;
            $value     = $data[$sourceKey] ?? null;

            $value    = self::castResolvedValue($value, $meta->castType, $hydrate);
            $value    = self::hydrateParamValue($meta, $value);
            $args[]   = $value;
        }

        return self::executeHydrationWrite(fn() => new static(...$args));
    }

    public function updateProps(array $data, bool $hydrate = false): static
    {
        $disabled = self::reflectionDisabledData();
        if ($disabled->isDisabled) {
            foreach ($data as $key => $value) {
                if (property_exists($this, (string)$key)) {
                    $this->{(string)$key} = $value;
                }
            }

            return $this;
        }

        $params  = self::resolveConstructorParams($hydrate)->make;
        $isAssoc = Arr::isAssoc($data);

        foreach ($params as $key => $meta) {
            $sourceKey = $isAssoc ? $meta->paramName : $key;

            if (! array_key_exists($sourceKey, $data)) {
                continue;
            }

            $paramName = $meta->paramName;
            $value     = $data[$sourceKey];
            $value     = self::castResolvedValue($value, $meta->castType, $hydrate);
            $value     = self::hydrateParamValue($meta, $value);

            self::executeHydrationWrite(function () use ($paramName, $value): void {
                $this->{$paramName} = $value;
            });
        }

        return $this;
    }

    protected function props(): array
    {
        $disabled = self::reflectionDisabledData();
        if ($disabled->isDisabled) {
            if ($disabled->useJsonSerialization) {
                $props = [];
                foreach ($this as $key => $value) {
                    $props[$key] = $value;
                }

                try {
                    return Serialization::jsonToArrayOrFail($props);
                } catch (JsonException $exception) {
                    throw KalionReflectionException::jsonSerializationFailed(
                        class   : static::class,
                        props   : $props,
                        previous: $exception,
                    );
                }
            }

            throw KalionReflectionException::disabledReflection(static::class);
        }

        $props  = [];
        $params = self::resolveConstructorParams(false)->props;
        foreach ($params as $meta) {
            $name   = $meta->paramName;
            $isEnum = $meta->isEnum;
            $isVo   = $meta->isVo;
            $method = $meta->propsMethod;
            $value  = $this->{$name};

            $value = match (true) {
                $method !== null => $value?->{$method}(),
                $isEnum || $isVo => $value?->value,
                default          => $value,
            };

            if ($isEnum && $value === KALION_ENUM_NULL_VALUE) {
                $value = null;
            }

            $props[$name] = $value;
        }

        return $props;
    }

    /**
     * Same as `props()`, but in the format accepted by `from()`: the dates in their canonical format
     * (`AbstractDateTimeVo::toCanonicalString()`) instead of the serialization one, and the nested `BuildArrayable` objects
     * (entities, DTOs and collections) with their `toBuildArray()`. It does not depend on `kalion.dates.serialization_*`.
     */
    protected function buildProps(): array
    {
        $props = $this->props();
        foreach ($props as $key => $value) {
            $property = property_exists($this, (string)$key) ? ($this->{$key} ?? null) : null;
            $props[$key] = match (true) {
                $property instanceof AbstractDateTimeVo => $property->toCanonicalString(),
                $property instanceof BuildArrayable     => $property->toBuildArray(),
                default                                 => $value,
            };
        }
        return $props;
    }

    /**
     * Métodos públicos con el atributo #[Computed] (cacheados por clase).
     *
     * @return ComputedMetadata[]
     */
    private static function resolveComputedMethods(): array
    {
        $className = static::class;

        if (isset(self::$reflectionComputedCache[$className])) {
            return self::$reflectionComputedCache[$className];
        }

        $reflection = new ReflectionClass($className); // REFLECTION - cached
        $computed   = [];

        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $attrs = $method->getAttributes(Computed::class);

            if (empty($attrs)) {
                continue;
            }

            $returnType = $method->getReturnType();

            if (! ($returnType instanceof ReflectionNamedType)) {
                throw KalionReflectionException::wrongComputedReturnType();
            }

            $returnClass = $returnType->isBuiltin() ? null : $returnType->getName();
            $isEnum      = $returnClass !== null && is_a($returnClass, class: \BackedEnum::class, allow_string: true);
            $isVo        = $returnClass !== null && is_a($returnClass, class: AbstractValueObject::class, allow_string: true);
            $isArrayable = $returnClass !== null && is_a($returnClass, class: Arrayable::class, allow_string: true);

            /** @var Computed $attr */
            $attr = $attrs[0]->newInstance();

            $computed[] = new ComputedMetadata(
                methodName : $method->getName(),
                contexts   : is_string($attr->contexts) ? [$attr->contexts] : $attr->contexts,
                addOnFull  : $attr->addOnFull,
                isEnum     : $isEnum,
                isVo       : $isVo,
                propsMethod: $isArrayable ? 'toArray' : null,
            );
        }

        return self::$reflectionComputedCache[$className] = $computed;
    }

    /**
     * Devuelve los valores de los métodos con #[Computed].
     *
     * @param null|callable(ComputedMetadata): bool $filter Permite filtrar qué métodos se incluyen (ej. contextos en entidades)
     */
    protected function computedProps(?callable $filter = null): array
    {
        $result = [];

        foreach (self::resolveComputedMethods() as $meta) {
            if ($filter !== null && ! $filter($meta)) {
                continue;
            }

            $name  = $meta->methodName;
            $value = $this->{$name}();

            $value = match (true) {
                $meta->isEnum || $meta->isVo => $value?->value,
                $meta->propsMethod !== null  => $value?->{$meta->propsMethod}(),
                default                      => $value,
            };

            if ($meta->isEnum && $value === KALION_ENUM_NULL_VALUE) {
                $value = null;
            }

            $result[$name] = $value;
        }

        return $result;
    }
}
