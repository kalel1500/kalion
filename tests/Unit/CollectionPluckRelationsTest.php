<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Thehouseofel\Kalion\Core\Domain\Exceptions\Database\EntityRelationException;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\Collections\TagTypeCollection;

/**
 * Comprueba qué relaciones (`with`/`isFull`) propaga `pluck()` a la colección resultante.
 */
class CollectionPluckRelationsTest extends TestCase
{
    private function relationOptions(Collection $collection): array
    {
        return [
            (new ReflectionProperty($collection, 'with'))->getValue($collection),
            (new ReflectionProperty($collection, 'isFull'))->getValue($collection),
        ];
    }

    public static function relationsProvider(): array
    {
        $grouped = ['posts:f' => ['comments:forDashboard' => ['user']], 'tags'];
        $dotted  = ['posts:f.comments:forDashboard.user', 'tags'];

        return [
            'grouped, first level'            => [$grouped, 'posts', [['comments:forDashboard' => ['user']], true]],
            'grouped, nested'                 => [$grouped, 'posts.comments', [['user'], 'forDashboard']],
            'grouped, nested with wildcard'   => [$grouped, 'posts.*.comments', [['user'], 'forDashboard']],
            'grouped, last level'             => [$grouped, 'posts.comments.user', [null, null]],
            'grouped, not loaded'             => [$grouped, 'posts.tags', null],
            'grouped, field of relation'      => [$grouped, 'posts.*.title', null],
            'dotted, first level'             => [$dotted, 'posts', ['comments:forDashboard.user', true]],
            'dotted, nested'                  => [$dotted, 'posts.comments', ['user', 'forDashboard']],
            'dotted, last level'              => [$dotted, 'posts.comments.user', [null, null]],
            'relation without sub-relations'  => [$dotted, 'tags', [null, null]],
            'mixed dotted key and group'      => [['posts:s.comments' => ['user', 'post']], 'posts.comments', [['user', 'post'], null]],
            'several grouped sub-relations'   => [['posts:f' => ['comments', 'tags:s']], 'posts', [['comments', 'tags:s'], true]],
            'string with'                     => ['posts:f.comments', 'posts', ['comments', true]],
            'snake_case path'                 => [['tagType:f' => ['tags']], 'tag_type', [['tags'], true]],
            'unknown relation'                => [$grouped, 'users', null],
        ];
    }

    public static function duplicatedRelationsProvider(): array
    {
        return [
            'dotted, first level'      => [['tags.posts', 'tags.tagType'], 'tags'],
            'flag does not matter'     => [['tags:f', 'tags:s'], 'tags'],
            'grouped and dotted'       => [['tags' => ['posts'], 'tags.tagType'], 'tags'],
            'nested level, grouped'    => [['tags' => ['posts.user', 'posts.comments']], 'tags.posts'],
            'nested level, dotted key' => [['tags.posts' => ['user', 'user:f']], 'tags.posts.user'],
        ];
    }

    #[DataProvider('duplicatedRelationsProvider')]
    public function test_with_throws_on_duplicated_relations(string|array $with, string $duplicated): void
    {
        $tagTypes = fn() => TagTypeCollection::from([['id' => 1, 'name' => 'Tecnología', 'code' => 'tech', 'tags' => []]]);

        foreach ([$tagTypes(), TagTypeCollection::from([]), $tagTypes()->first()] as $relatable) {
            try {
                $relatable->with($with, true);
                $this->fail('Expected EntityRelationException for ' . get_class($relatable));
            } catch (EntityRelationException $e) {
                $this->assertStringContainsString("'$duplicated'", $e->getMessage());
            }
        }
    }

    public function test_with_accepts_grouped_relations(): void
    {
        $tagTypes = TagTypeCollection::from([])->with(['tags:f' => ['posts.user', 'tagType'], 'other.tags', 'other2' => 'tags']);

        $this->assertCount(0, $tagTypes);
    }

    #[DataProvider('relationsProvider')]
    public function test_pluck_propagates_nested_relations(string|array $with, string $path, ?array $expected): void
    {
        $plucked = Collection::from([])->with($with, true)->pluck($path);

        $this->assertSame($expected ?? [null, null], $this->relationOptions($plucked));
    }

    public function test_pluck_without_with_does_not_propagate_relations(): void
    {
        $plucked = Collection::from([['posts' => []]])->pluck('posts');

        $this->assertSame([null, null], $this->relationOptions($plucked));
    }

    public function test_pluck_with_closure_does_not_propagate_relations(): void
    {
        $plucked = Collection::from([['posts' => []]])->with('posts.comments', true)->pluck(fn($item) => $item['posts']);

        $this->assertSame([null, null], $this->relationOptions($plucked));
    }
}
