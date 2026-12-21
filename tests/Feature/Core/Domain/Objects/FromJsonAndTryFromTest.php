<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Core\Domain\Objects;

use JsonException;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\CommentsSummaryDto;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\InvalidWithAttributeDto;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\PostCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\PostEntity;
use Thehouseofel\Kalion\Tests\Fixtures\RawData;
use Thehouseofel\Kalion\Tests\TestCase;

/**
 * `from()` acepta JSON en entidades, DTOs y colecciones y `tryFrom()` devuelve null en lugar de lanzar excepciones.
 */
class FromJsonAndTryFromTest extends TestCase
{
    public function test_entity_and_dto_from_accept_json(): void
    {
        $json = json_encode(RawData::post(1));

        $post = PostEntity::from($json)->with('comments');
        $this->assertSame('post 1', $post->title->value);
        $this->assertCount(2, $post->comments());

        $hydrated = PostEntity::hydrate($json);
        $this->assertSame('post 1', $hydrated->title->value);

        $dto = CommentsSummaryDto::from(json_encode([
            'name'     => 'summary',
            'comments' => [RawData::comment(1, 1)],
            'date'     => '05/11/2026 10:00:00',
        ]));
        $this->assertSame('summary', $dto->name->value);
    }

    public function test_from_with_invalid_json_throws(): void
    {
        $this->expectException(JsonException::class);

        PostEntity::from('{invalid');
    }

    public function test_from_with_scalar_json_throws(): void
    {
        $this->expectException(JsonException::class);

        PostEntity::from('"text"');
    }

    public function test_try_from_returns_null_on_failure(): void
    {
        $this->assertNull(PostEntity::tryFrom('{invalid'));
        $this->assertNull(PostEntity::tryFrom(['title' => 'missing fields']));
        $this->assertNull(InvalidWithAttributeDto::tryFrom(['name' => 'aa']));
        $this->assertInstanceOf(PostEntity::class, PostEntity::tryFrom(json_encode(RawData::post(1))));
        $this->assertInstanceOf(PostCollection::class, PostCollection::tryFrom([RawData::post(1)]));
        $this->assertNull(PostCollection::tryFrom('not an array'));
    }
}
