<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\DataObjects;

use Thehouseofel\Kalion\Core\Domain\Objects\Attributes\BuildParams;
use Thehouseofel\Kalion\Core\Domain\Objects\Attributes\With;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\DateTimeVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\Collections\CommentCollection;

final class CommentsSummaryDto extends AbstractDataTransferObject
{
    public function __construct(
        public readonly StringVo          $name,
        #[With('user')]
        public readonly CommentCollection $comments,
        #[BuildParams(formats: ['d/m/Y H:i:s'])]
        public readonly DateTimeVo        $date,
    )
    {
    }
}
