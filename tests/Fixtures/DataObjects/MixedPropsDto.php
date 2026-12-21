<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\DataObjects;

use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Parameters\CheckableProcessVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;

/**
 * DTO con propiedades escalares, enum y value object nullables, y un campo computed (`only_in_to_array`) que solo
 * existe en `toArray()`.
 */
final class MixedPropsDto extends AbstractDataTransferObject
{
    public function __construct(
        public readonly string              $string1,
        public readonly string              $string2,
        public readonly int                 $number,
        public readonly ?CheckableProcessVo $enum,
        public readonly ?StringVo           $modelString,
    )
    {
    }

    public function toArray(): array
    {
        return [
            ...parent::toArray(),
            'only_in_to_array' => 'text'
        ];
    }
}
