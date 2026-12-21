<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\Entities;

use Thehouseofel\Kalion\Core\Domain\Objects\Entities\AbstractEntity;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\Computed;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\RelationOf;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\TimestampNullVo;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\CommentCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagCollection;

/**
 * Entidades de un blog (Post, Comment, Tag, TagType, User) con relaciones entre ellas y campos computed.
 * Se usan como dominio de ejemplo genérico; las tablas y modelos equivalentes están en Fixtures/Database y Fixtures/Models.
 */
final class PostEntity extends AbstractEntity
{
    public function __construct(
        public readonly IdVo|IdNullVo   $id,
        public readonly StringVo        $title,
        public readonly StringVo        $content,
        public readonly StringVo        $slug,
        public readonly IdVo            $user_id,
        public readonly TimestampNullVo $created_at,
    )
    {
    }

    #[Computed]
    public function number_comments(): int
    {
        return $this->computed(fn() => $this->comments()->count());
    }


    #[RelationOf(UserEntity::class)]
    public function user(): ?UserEntity
    {
        return $this->getRelation();
    }

    #[RelationOf(CommentCollection::class)]
    public function comments(): CommentCollection
    {
        return $this->getRelation();
    }

    #[RelationOf(TagCollection::class)]
    public function tags(): TagCollection
    {
        return $this->getRelation();
    }
}
