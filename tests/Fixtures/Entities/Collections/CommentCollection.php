<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections;

use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Attributes\CollectionOf;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionEntity;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\CommentEntity;

#[CollectionOf(CommentEntity::class)]
final class CommentCollection extends AbstractCollectionEntity
{
}
