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

/**
 * @template T of AbstractValueObject
 */
abstract class AbstractValueObject implements Constructable, Parsable, JsonSerializable, Stringable
{
    use HasTryFrom;

    protected const CLASS_REQUIRED = null;
    protected const CLASS_NULLABLE = null;

    public         $value;
    protected bool $nullable = true;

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

    protected function checkNullable($value): void
    {
        if (! $this->nullable && is_null($value)) {
            throw new InvalidValueException(sprintf('<%s> does not allow the value <%s>.', static::class, 'null'));
        }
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
