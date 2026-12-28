<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Core\Domain\Objects\Entities;

use Thehouseofel\Kalion\Core\Domain\Exceptions\Database\EntityRelationException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\CommentCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\PostCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\PostEntity;
use Thehouseofel\Kalion\Tests\Fixtures\RawData;
use Thehouseofel\Kalion\Tests\Support\ReadsPrivateProperties;
use Thehouseofel\Kalion\Tests\TestCase;

/**
 * Carga de relaciones con `with()` en entidades y colecciones (sin base de datos): `from()`/`hydrate()` no cargan
 * relaciones y `with()` las carga a partir de los datos en crudo.
 */
class EntityRelationsTest extends TestCase
{
    use ReadsPrivateProperties;

    public function test_entity_from_does_not_load_relations(): void
    {
        $array = PostEntity::from(RawData::post(1))->toArray();

        $this->assertArrayNotHasKey('comments', $array);
        $this->assertArrayNotHasKey('number_comments', $array);
    }

    public function test_entity_with_loads_relations_after_from(): void
    {
        $post = PostEntity::from(RawData::post(1))->with(['comments.user'], true);

        $array = $post->toArray();

        $this->assertInstanceOf(CommentCollection::class, $post->comments());
        $this->assertSame(2, $array['number_comments']);
        $this->assertCount(2, $array['comments']);
        $this->assertSame('user 11', $array['comments'][0]['user']['name']);
    }

    public function test_entity_with_loads_relations_after_hydrate(): void
    {
        $post = PostEntity::hydrate(RawData::post(1))->with('comments');

        $this->assertCount(2, $post->toArray()['comments']);
    }

    public function test_entity_with_throws_if_relation_is_not_in_the_data(): void
    {
        $this->expectException(EntityRelationException::class);

        PostEntity::from(RawData::post(1))->with('tags');
    }

    public function test_entity_merge_raw_data_allows_loading_new_relations(): void
    {
        $post = PostEntity::from(RawData::post(1))->with('comments', true);

        $result = $post->mergeRawData(['tags' => []]);
        $this->assertSame($post, $result);
        $this->assertSame(['comments'], $this->readProperty($post, 'with'));

        $post->with(['comments', 'tags'], true);

        $array = $post->toArray();
        $this->assertCount(2, $array['comments']);
        $this->assertSame([], $array['tags']);
        $this->assertSame(2, $array['number_comments']);
    }

    public function test_entity_collection_with_applies_relations_to_each_item(): void
    {
        $posts = PostCollection::from([RawData::post(1), RawData::post(2)])->with(['comments.user'], true);

        $this->assertSame(['comments.user'], $this->readProperty($posts, 'with'));
        $this->assertTrue($this->readProperty($posts, 'isFull'));

        foreach ($posts->toArray() as $i => $post) {
            $this->assertSame(2, $post['number_comments']);
            $this->assertSame('user ' . (($i + 1) * 10 + 1), $post['comments'][0]['user']['name']);
        }
    }

    public function test_entity_collection_hydrate_and_with(): void
    {
        $posts = PostCollection::hydrate([RawData::post(1)])->with('comments');

        $this->assertCount(2, $posts->toArray()[0]['comments']);
    }

    public function test_entity_collection_with_rejects_empty_relations(): void
    {
        $this->expectException(InvalidValueException::class);

        PostCollection::from([RawData::post(1)])->with(['comments', '']);
    }

    public function test_generic_collection_with_only_stores_the_params(): void
    {
        $collection = Collection::from([RawData::post(1)])->with(['comments.user'], true);

        $this->assertSame(['comments.user'], $this->readProperty($collection, 'with'));
        $this->assertTrue($this->readProperty($collection, 'isFull'));
        $this->assertSame([RawData::post(1)], $collection->all());
    }

    public function test_to_collection_applies_with_of_the_generic_collection(): void
    {
        $posts = Collection::from([RawData::post(1)])->with('comments', true)->toCollection(PostCollection::class);

        $this->assertInstanceOf(PostCollection::class, $posts);
        $this->assertSame(2, $posts->toArray()[0]['number_comments']);
        $this->assertCount(2, $posts->toArray()[0]['comments']);
    }

    public function test_entity_collection_keeps_with_through_generic_collection(): void
    {
        $posts = PostCollection::from([RawData::post(1), RawData::post(2)])->with('comments', true);

        $result = $posts->where('id', 2)->toCollection(PostCollection::class);

        $this->assertSame('comments', $this->readProperty($result, 'with'));
        $this->assertCount(2, $result->first()->comments());
    }

    public function test_entity_to_build_array_includes_the_loaded_relations(): void
    {
        $post = PostEntity::from(RawData::post(1))->with(['comments.user'], true);

        $array = $post->toBuildArray();
        $this->assertArrayNotHasKey('number_comments', $array);
        $this->assertSame('user 11', $array['comments'][0]['user']['name']);

        $rebuilt = PostEntity::from($array)->with(['comments.user'], true);
        $this->assertSame($post->toArray(), $rebuilt->toArray());
    }

    public function test_entity_collection_to_collection_keeps_the_relations(): void
    {
        $posts = PostCollection::from([RawData::post(1)])->with('comments', true);

        $result = $posts->toCollection(PostCollection::class);

        $this->assertSame($posts->toArray(), $result->toArray());
    }
}
