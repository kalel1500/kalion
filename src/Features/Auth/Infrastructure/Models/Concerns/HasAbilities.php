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
 * The pivot table is read from the guard of "kalion.auth.guards" whose "model" is this model
 * ("pivot_table", "foreign_key" and "identifier"). The "getRole*" methods can be overridden.
 */
trait HasAbilities
{
    use HasRelationships;

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            $this->getRolePivotTable(),
            $this->getRolePivotForeignKey(),
            'role_id',
            $this->getRolePivotParentKey(),
        );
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
     * Column of the model referenced by the pivot table.
     */
    public function getRolePivotParentKey(): string
    {
        return $this->guardConfig('identifier') ?? $this->getKeyName();
    }

    protected function guardConfig(string $key): mixed
    {
        $guards = array_filter((array) config('kalion.auth.guards', []), fn($guard) => is_array($guard) && isset($guard['model']));

        $guard = collect($guards)->first(fn(array $guard) => $guard['model'] === static::class)
            ?? collect($guards)->first(fn(array $guard) => $this instanceof $guard['model']);

        return $guard[$key] ?? null;
    }
}
