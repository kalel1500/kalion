<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\DataObjects;

use Thehouseofel\Kalion\Core\Domain\Objects\Attributes\With;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\PostEntity;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\TagTypeEntity;

/**
 * DTO con `#[With]` sobre propiedades de tipo entidad (con relación y con `isFull`).
 */
final class PostDetailDto extends AbstractDataTransferObject
{
    public function __construct(
        public readonly StringVo      $name,
        #[With('comments', true)]
        public readonly PostEntity    $post,
        #[With(isFull: true)]
        public readonly TagTypeEntity $tagType,
    )
    {
    }
}
