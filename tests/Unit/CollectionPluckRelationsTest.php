<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;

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
            'repeated relation (last wins)'   => [['posts:f.comments', 'posts.tags'], 'posts', ['tags', null]],
            'unknown relation'                => [$grouped, 'users', null],
        ];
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
