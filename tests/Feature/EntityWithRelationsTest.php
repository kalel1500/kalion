<?php

declare(strict_types=1);

use Thehouseofel\Kalion\Core\Domain\Exceptions\Database\EntityRelationException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\KalionReflectionException;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\DataObjects\CommentsSummaryDto;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\DataObjects\InvalidWithAttributeDto;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\Collections\CommentCollection;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\Collections\PostCollection;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\PostEntity;
use Thehouseofel\Kalion\Tests\TestCase;

class EntityWithRelationsTest extends TestCase
{
    private function userData(int $id): array
    {
        return ['id' => $id, 'name' => "user $id", 'email' => "user$id@test.com", 'email_verified_at' => null, 'other_field' => null];
    }

    private function commentData(int $id, int $postId): array
    {
        return ['id' => $id, 'content' => "comment $id", 'user_id' => $id, 'post_id' => $postId, 'comment_id' => null, 'user' => $this->userData($id)];
    }

    private function postData(int $id): array
    {
        return [
            'id'         => $id,
            'title'      => "post $id",
            'content'    => 'content',
            'slug'       => "post-$id",
            'user_id'    => 1,
            'created_at' => null,
            'comments'   => [$this->commentData($id * 10 + 1, $id), $this->commentData($id * 10 + 2, $id)],
        ];
    }

    private function readProperty(object $object, string $property): mixed
    {
        return (new ReflectionProperty($object, $property))->getValue($object);
    }

    public function test_entity_from_does_not_load_relations(): void
    {
        $array = PostEntity::from($this->postData(1))->toArray();

        $this->assertArrayNotHasKey('comments', $array);
        $this->assertArrayNotHasKey('number_comments', $array);
    }

    public function test_entity_with_loads_relations_after_from(): void
    {
        $post = PostEntity::from($this->postData(1))->with(['comments.user'], true);

        $array = $post->toArray();

        $this->assertInstanceOf(CommentCollection::class, $post->comments());
        $this->assertSame(2, $array['number_comments']);
        $this->assertCount(2, $array['comments']);
        $this->assertSame('user 11', $array['comments'][0]['user']['name']);
    }

    public function test_entity_with_loads_relations_after_hydrate(): void
    {
        $post = PostEntity::hydrate($this->postData(1))->with('comments');

        $this->assertCount(2, $post->toArray()['comments']);
    }

    public function test_entity_with_throws_if_relation_is_not_in_the_data(): void
    {
        $this->expectException(EntityRelationException::class);

        PostEntity::from($this->postData(1))->with('tags');
    }

    public function test_entity_merge_raw_data_allows_loading_new_relations(): void
    {
        $post = PostEntity::from($this->postData(1))->with('comments', true);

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
        $posts = PostCollection::from([$this->postData(1), $this->postData(2)])->with(['comments.user'], true);

        $this->assertSame(['comments.user'], $this->readProperty($posts, 'with'));
        $this->assertTrue($this->readProperty($posts, 'isFull'));

        foreach ($posts->toArray() as $i => $post) {
            $this->assertSame(2, $post['number_comments']);
            $this->assertSame('user ' . (($i + 1) * 10 + 1), $post['comments'][0]['user']['name']);
        }
    }

    public function test_entity_collection_hydrate_and_with(): void
    {
        $posts = PostCollection::hydrate([$this->postData(1)])->with('comments');

        $this->assertCount(2, $posts->toArray()[0]['comments']);
    }

    public function test_entity_collection_with_rejects_empty_relations(): void
    {
        $this->expectException(InvalidValueException::class);

        PostCollection::from([$this->postData(1)])->with(['comments', '']);
    }

    public function test_generic_collection_with_only_stores_the_params(): void
    {
        $collection = Collection::from([$this->postData(1)])->with(['comments.user'], true);

        $this->assertSame(['comments.user'], $this->readProperty($collection, 'with'));
        $this->assertTrue($this->readProperty($collection, 'isFull'));
        $this->assertSame([$this->postData(1)], $collection->all());
    }

    public function test_to_collection_applies_with_of_the_generic_collection(): void
    {
        $posts = Collection::from([$this->postData(1)])->with('comments', true)->toCollection(PostCollection::class);

        $this->assertInstanceOf(PostCollection::class, $posts);
        $this->assertSame(2, $posts->toArray()[0]['number_comments']);
        $this->assertCount(2, $posts->toArray()[0]['comments']);
    }

    public function test_entity_collection_keeps_with_through_generic_collection(): void
    {
        $posts = PostCollection::from([$this->postData(1), $this->postData(2)])->with('comments', true);

        $result = $posts->where('id', 2)->toCollection(PostCollection::class);

        $this->assertSame('comments', $this->readProperty($result, 'with'));
        $this->assertCount(2, $result->first()->comments());
    }

    public function test_dto_with_attribute_on_collection_and_build_params(): void
    {
        $dto = CommentsSummaryDto::from([
            'name'     => 'summary',
            'comments' => [$this->commentData(1, 1), $this->commentData(2, 1)],
            'date'     => '05/11/2026 10:00:00',
        ]);

        $array = $dto->toArray();

        $this->assertSame('user 1', $array['comments'][0]['user']['name']);
        $this->assertSame('user 2', $array['comments'][1]['user']['name']);
        $this->assertSame('2026-11-05 10:00:00', $dto->date->toDatetimeYMD());
    }

    public function test_with_attribute_on_unsupported_type_throws(): void
    {
        $this->expectException(KalionReflectionException::class);
        $this->expectExceptionMessage('#[With]');

        InvalidWithAttributeDto::from(['name' => 'aa']);
    }

    public function test_entity_and_dto_from_accept_json(): void
    {
        $json = json_encode($this->postData(1));

        $post = PostEntity::from($json)->with('comments');
        $this->assertSame('post 1', $post->title->value);
        $this->assertCount(2, $post->comments());

        $hydrated = PostEntity::hydrate($json);
        $this->assertSame('post 1', $hydrated->title->value);

        $dto = CommentsSummaryDto::from(json_encode([
            'name'     => 'summary',
            'comments' => [$this->commentData(1, 1)],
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
        $this->assertInstanceOf(PostEntity::class, PostEntity::tryFrom(json_encode($this->postData(1))));
        $this->assertInstanceOf(PostCollection::class, PostCollection::tryFrom([$this->postData(1)]));
        $this->assertNull(PostCollection::tryFrom('not an array'));
    }
}
