<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base;

use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;

/**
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
}
