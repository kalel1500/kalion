<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\ArrayNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\ArrayVo;

/**
 * Array (lista o asociativo) sin una estructura concreta, para tipar propiedades o parámetros.
 *
 * Es inmutable y de solo lectura: para manipular los datos se puede usar `collect($vo->value)` o una colección del
 * paquete (para listas de un tipo concreto, ver `AbstractCollectionVo`). Los métodos de lectura tratan el valor
 * `null` como un array vacío.
 *
 * @method ArrayVo toNotNull()
 * @method ArrayNullVo toNull()
 * @implements IteratorAggregate<array-key, mixed>
 */
abstract class AbstractArrayVo extends AbstractValueObject implements IteratorAggregate, Countable
{
    protected const CLASS_REQUIRED = ArrayVo::class;
    protected const CLASS_NULLABLE = ArrayNullVo::class;
    protected const TYPE           = 'array';

    /**
     * @var array|null
     */
    public $value;

    public static function parse($value): static
    {
        return static::from(!is_null($value) ? (array)$value : $value);
    }

    public function toArray(): ?array
    {
        return $this->value;
    }

    public function isEmpty(): bool
    {
        return empty($this->value);
    }

    public function count(): int
    {
        return count($this->value ?? []);
    }

    public function has(int|string $key): bool
    {
        return ! is_null($this->value) && array_key_exists($key, $this->value);
    }

    public function get(int|string $key, mixed $default = null): mixed
    {
        return $this->has($key) ? $this->value[$key] : $default;
    }

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->value ?? []);
    }

    /**
     * @throws \JsonException Si el valor no se puede codificar.
     */
    public function toJson(int $flags = 0): ?string
    {
        return is_null($this->value) ? null : json_encode($this->value, $flags | JSON_THROW_ON_ERROR);
    }

    public function __toString(): string
    {
        return $this->toJson() ?? '';
    }
}