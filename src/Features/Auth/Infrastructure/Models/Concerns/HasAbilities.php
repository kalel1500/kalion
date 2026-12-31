<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Role;

/**
 * Relations of the authenticatable models with the roles and permissions (required by the Kalion guards).
 *
 * The pivot table with the roles is read from the guard of "kalion.auth.guards" whose "model" is this model
 * ("pivot_table" and "foreign_key"). The pivot references the primary key of the model.
 */
trait HasAbilities
{
    use HasRelationships;

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, $this->getRolePivotTable(), $this->getRolePivotForeignKey());
    }

    public function permissions(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->roles(), (new Role)->permissions());
    }

    /**
     * Pivot table between the model and the roles.
     */
    public function getRolePivotTable(): string
    {
        return $this->guardConfig('pivot_table') ?? 'role_user';
    }

    /**
     * Column of the pivot table that references the model.
     */
    public function getRolePivotForeignKey(): string
    {
        return $this->guardConfig('foreign_key') ?? $this->getForeignKey();
    }

    /**
     * Config of the guard whose "model" is this model (the exact class first, then a parent class).
     */
    protected function guardConfig(string $key): mixed
    {
        $guards = collect((array) config('kalion.auth.guards', []))->filter(fn($guard) => is_array($guard) && isset($guard['model']));

        $guard = $guards->first(fn(array $guard) => $guard['model'] === static::class)
            ?? $guards->first(fn(array $guard) => $this instanceof $guard['model']);

        return $guard[$key] ?? null;
    }
}
