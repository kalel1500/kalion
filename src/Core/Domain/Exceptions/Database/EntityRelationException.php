<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Exceptions\Database;

use Thehouseofel\Kalion\Core\Domain\Exceptions\Base\KalionLogicException;

class EntityRelationException extends KalionLogicException
{
    const STATUS_CODE = 500; // HTTP_INTERNAL_SERVER_ERROR

    public static function cannotDeleteDueToRelation(string $model = '', string $relation = ''): static
    {
        return new static(kalion()->trans('k::database.record_is_used_in_relation', ['model' => $model, 'relation' => $relation]), statusCode: 409); // HTTP_CONFLICT;
    }

    public static function relationDataNotFound(string $entity = '', string $relation = ''): static
    {
        return new static("No hay datos en la relación [$relation] de la entidad [$entity]");
    }

    public static function relationNotLoadedInEloquentResult(string $relation = '', string $entity = ''): static
    {
        return new static("The relation '{$relation}' was not loaded in the Eloquent query result for entity '{$entity}'. Make sure to include it in the 'with()' clause.");
    }

    public static function relationNotSetInEntitySetup(string $relation = '', string $entity = ''): static
    {
        return new static("The relation '{$relation}' was not set when creating the entity '{$entity}'. Ensure it is properly initialized in the 'from()' method.");
    }

    public static function duplicatedRelationInWith(string $relation = '', string $entity = ''): static
    {
        return new static("The relation '{$relation}' appears more than once at the same level of 'with()' for entity '{$entity}'. Group its sub-relations instead: ['{$relation}' => ['relation1', 'relation2']].");
    }
}
