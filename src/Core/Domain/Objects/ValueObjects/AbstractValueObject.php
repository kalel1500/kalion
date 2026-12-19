<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects;

use JsonSerializable;
use Stringable;
use Thehouseofel\Kalion\Core\Domain\Concerns\HasTryFrom;
use Thehouseofel\Kalion\Core\Domain\Contracts\Constructable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Parsable;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Support\Str;
use Thehouseofel\Kalion\Core\Domain\Support\Type;
use TypeError;

/**
 * Base de los Value Objects.
 *
 * El constructor valida y guarda el valor:
 * 1. `null`: solo se permite si el VO es `$nullable` (si no, lanza `InvalidValueException`).
 * 2. Tipo: el valor debe cumplir `TYPE` (si no, lanza un `TypeError` con el formato nativo de PHP).
 * 3. `validateValue()`: hook para las reglas propias de cada VO (solo recibe valores no nulos del tipo correcto).
 * 4. `normalizeValue()`: hook para transformar el valor (no nulo) antes de guardarlo en `$value`.
 *
 * @template T of AbstractValueObject
 */
abstract class AbstractValueObject implements Constructable, Parsable, JsonSerializable, Stringable
{
    use HasTryFrom;

    protected const CLASS_REQUIRED = null;
    protected const CLASS_NULLABLE = null;

    /**
     * Tipo (sin `null`) que acepta el constructor, con la sintaxis de los tipos nativos de PHP (`int`, `string`,
     * `array|object|string`, `DateTimeInterface`...). La nulabilidad se define con `$nullable`.
     */
    protected const TYPE = 'mixed';

    public         $value;
    protected bool $nullable = true;

    /**
     * @throws TypeError Si el valor no cumple `TYPE`.
     * @throws InvalidValueException Si el valor es `null` y el VO no es `$nullable`, o no supera `validateValue()`.
     */
    public function __construct(mixed $value)
    {
        $this->ensureIsValidValue($value);
        $this->value = is_null($value) ? null : $this->normalizeValue($value);
    }

    public static function from($value): static
    {
        return new static($value);
    }

    public static function parse($value): static
    {
        return static::from($value);
    }

    public static function null(): static
    {
        return new static(null);
    }

    public function isNull(): bool
    {
        return is_null($this->value);
    }

    public function isNotNull(): bool
    {
        return ! $this->isNull();
    }

    public function toUppercase(): static
    {
        if ($this->isNotNull()) {
            $this->value = strtoupper($this->value);
        }
        return $this;
    }

    public function toLowercase(): static
    {
        if ($this->isNotNull()) {
            $this->value = strtolower($this->value);
        }
        return $this;
    }

    public function toSlugCamel($language = 'en', $dictionary = ['@' => 'at']): static
    {
        if ($this->isNotNull()) {
            $this->value = Str::slugCamel($this->value, language: $language, dictionary: $dictionary);
        }
        return $this;
    }

    public function toNoSpaces(): static
    {
        if ($this->isNotNull()) {
            $this->value = str_replace(' ', '', $this->value);
        }
        return $this;
    }

    public function toCleanString(): static
    {
        if ($this->isNotNull()) {
            // Eliminar acentos y convertir a caracteres sin tildes
            $this->value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $this->value);

            // Eliminar caracteres especiales excepto letras y números
            $this->value = preg_replace('/[^A-Za-z0-9 ]/', '', $this->value);
        }
        return $this;
    }

    public function toNull()
    {
        $class = static::CLASS_NULLABLE;
        return $class::from($this->value);
    }

    public function toNotNull()
    {
        $class = static::CLASS_REQUIRED;
        return $class::from($this->value);
    }

    private function ensureIsValidValue(mixed $value): void
    {
        if (is_null($value)) {
            if (! $this->nullable) {
                throw new InvalidValueException(sprintf('<%s> does not allow the value <%s>.', static::class, 'null'));
            }
            return;
        }

        Type::ensure($value, $this->expectedType(), scope: static::class);

        $this->validateValue($value);
    }

    /**
     * Hook para las reglas propias del VO. Solo recibe valores no nulos que cumplen `TYPE`.
     *
     * @throws InvalidValueException Si el valor no es válido.
     */
    protected function validateValue(mixed $value): void
    {
    }

    /**
     * Hook para transformar el valor (ya validado y no nulo) antes de guardarlo en `$value`.
     */
    protected function normalizeValue(mixed $value): mixed
    {
        return $value;
    }

    /**
     * Tipo que se muestra en el `TypeError`: `TYPE` con `null` si el VO es `$nullable` (`?int`, `array|string|null`).
     */
    private function expectedType(): string
    {
        $type = static::TYPE;

        if (! $this->nullable || $type === 'mixed') {
            return $type;
        }

        return str_contains($type, '|') ? "{$type}|null" : "?{$type}";
    }

    public function jsonSerialize(): mixed
    {
        return $this->value;
    }

    public function __toString()
    {
        return (string)$this->jsonSerialize() ?? '';
    }
}
