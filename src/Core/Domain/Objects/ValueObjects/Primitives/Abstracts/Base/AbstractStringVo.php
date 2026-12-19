<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base;

use Illuminate\Support\Str as IStr;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Core\Domain\Support\Str;

/**
 * Los métodos de transformación (`upper()`, `lower()`...) son inmutables: devuelven una nueva instancia (que se
 * vuelve a validar) y, si el valor es `null`, devuelven la misma instancia.
 *
 * @method StringVo toNotNull()
 * @method StringNullVo toNull()
 */
abstract class AbstractStringVo extends AbstractValueObject
{
    protected const CLASS_REQUIRED = StringVo::class;
    protected const CLASS_NULLABLE = StringNullVo::class;
    protected const TYPE           = 'string';

    /**
     * @var string|null
     */
    public $value;

    public static function parse($value): static
    {
        return static::from(!is_null($value) ? (string)$value : $value);
    }

    public function contains(string $search): bool
    {
        return str_contains($this->value, $search);
    }

    public function upper(): static
    {
        return $this->transform(fn(string $value) => IStr::upper($value));
    }

    public function lower(): static
    {
        return $this->transform(fn(string $value) => IStr::lower($value));
    }

    public function slugCamel(string $language = 'en', array $dictionary = ['@' => 'at']): static
    {
        return $this->transform(fn(string $value) => Str::slugCamel($value, language: $language, dictionary: $dictionary));
    }

    /**
     * Elimina todos los espacios en blanco (espacios, tabulaciones, saltos de línea...).
     */
    public function removeWhitespace(): static
    {
        return $this->transform(fn(string $value) => preg_replace('/\s+/u', '', $value));
    }

    /**
     * Translitera a ASCII (`á` → `a`, `ñ` → `n`...) y elimina todo excepto letras, números y espacios.
     */
    public function onlyAlphanumeric(): static
    {
        return $this->transform(fn(string $value) => preg_replace('/[^A-Za-z0-9 ]/', '', IStr::ascii($value)));
    }

    /**
     * Crea una nueva instancia con el valor transformado (o devuelve la misma si el valor es `null`).
     *
     * @param callable(string): string $callback
     */
    protected function transform(callable $callback): static
    {
        return $this->isNull() ? $this : new static($callback($this->value));
    }
}
