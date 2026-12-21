<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\DataObjects;

use Thehouseofel\Kalion\Core\Domain\Objects\Attributes\With;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;

/**
 * DTO inválido: usa `#[With]` en una propiedad que no es una entidad ni una colección.
 */
final class InvalidWithAttributeDto extends AbstractDataTransferObject
{
    public function __construct(
        #[With('comments')]
        public readonly StringVo $name,
    )
    {
    }
}
