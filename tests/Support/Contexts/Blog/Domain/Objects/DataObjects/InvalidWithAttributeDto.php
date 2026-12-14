<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\DataObjects;

use Thehouseofel\Kalion\Core\Domain\Objects\Attributes\With;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;

final class InvalidWithAttributeDto extends AbstractDataTransferObject
{
    public function __construct(
        #[With('comments')]
        public readonly StringVo $name,
    )
    {
    }
}
