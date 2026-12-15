<?php

namespace Thehouseofel\Kalion\Core\Domain\Objects\Entities;

use Thehouseofel\Kalion\Core\Domain\Exceptions\Database\EntityRelationException;

trait ParsesRelationDefinitions
{
    protected function getInfoFromRelationWithFlag(string $relation): array
    {
        if (str_contains($relation, ':')) {
            [$name, $flag] = explode(':', $relation, 2);
            $flag = match (true) {
                $flag === 'f' => true,
                $flag === 's' => false,
                default       => $flag,
            };
            return [$name, $flag];
        }

        return [$relation, null];
    }

    /**
     * Lanza una excepción si una relación aparece más de una vez en el mismo nivel de `$relations`, en cualquier
     * nivel de profundidad (por ejemplo, `['posts.comments', 'posts.tags']`). Las sub-relaciones de una misma
     * relación se deben agrupar: `['posts' => ['comments', 'tags']]`.
     *
     * @throws EntityRelationException
     */
    protected function assertUniqueRelations(string|array|null $relations, string $parent = ''): void
    {
        $children = [];

        foreach ((array)$relations as $key => $segment) {
            if (is_null($segment)) continue;

            $nested = explode('.', is_string($key) ? $key : $segment);
            [$name] = $this->getInfoFromRelationWithFlag(array_shift($nested));

            if (array_key_exists($name, $children)) {
                throw EntityRelationException::duplicatedRelationInWith($parent . $name, static::class);
            }

            $rest            = implode('.', $nested);
            $subRelations    = is_string($key) ? $segment : null;
            $children[$name] = match (true) {
                $rest === ''           => $subRelations,
                is_null($subRelations) => $rest,
                default                => [$rest => $subRelations],
            };
        }

        foreach ($children as $name => $subRelations) {
            if (! empty($subRelations)) {
                $this->assertUniqueRelations($subRelations, "$parent$name.");
            }
        }
    }
}
