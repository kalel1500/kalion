<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Core\Domain\Objects\Entities;

use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\ExtraPropCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\ExtraPropEntity;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\PostEntity;
use Thehouseofel\Kalion\Tests\TestCase;

/**
 * Construcción y serialización básica de entidades.
 *
 * TODO: añadir tests para el resto de métodos de AbstractEntity.
 */
class EntityTest extends TestCase
{
    public function test_from_without_id(): void
    {
        $test = PostEntity::from([
            'title'   => 'aa',
            'content' => 'bb',
            'slug'    => 'cc',
            'user_id' => 1,
        ]);
        $this->assertEquals('aa', $test->title->value);
    }

    public function test_to_json_and_to_string_use_json_serialize(): void
    {
        $post = PostEntity::from(['id' => 1, 'title' => 'aa', 'content' => 'bb', 'slug' => 'cc', 'user_id' => 1]);
        $json = json_encode($post->jsonSerialize());

        $this->assertSame($json, $post->toJson());
        $this->assertSame($json, (string)$post);
        $this->assertSame('aa', json_decode((string)$post, true)['title']);
    }

    public function test_to_string_returns_empty_string_when_json_encode_fails(): void
    {
        $post = PostEntity::from(['title' => "\xB1", 'content' => 'bb', 'slug' => 'cc', 'user_id' => 1]);

        $this->assertFalse($post->toJson());
        $this->assertSame('', (string)$post);
    }

    public function test_to_array_includes_extra_props_set_in_collection_map(): void
    {
        $test = ExtraPropCollection::from([
            [
                'id'      => 1,
                'title'   => 'aa',
                'content' => 'aa',
            ],
            [
                'id'      => 2,
                'title'   => 'bb',
                'content' => 'bb',
            ],
            [
                'id'      => 3,
                'title'   => 'cc',
                'content' => 'cc',
            ],
        ]);

        $result = $test->map(function (ExtraPropEntity $item) {
            $item->otherData = 2;
            return $item;
        })->toArray();

        $this->assertEquals([
            [
                'id'        => 1,
                'title'     => 'aa',
                'content'   => 'aa',
                'otherData' => 2,
            ],
            [
                'id'        => 2,
                'title'     => 'bb',
                'content'   => 'bb',
                'otherData' => 2,
            ],
            [
                'id'        => 3,
                'title'     => 'cc',
                'content'   => 'cc',
                'otherData' => 2,
            ],
        ], $result);
    }
}
