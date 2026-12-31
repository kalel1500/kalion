<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Permission;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Role;

/**
 * Relations of the authenticatable models with the roles and permissions (required by the Kalion guards).
 */
trait HasAbilities
{
    use HasRelationships;

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, $this->getRolePivotTable());
    }

    public function permissions(): HasManyDeep
    {
        return $this->hasManyDeep(Permission::class, [$this->getRolePivotTable(), Role::class, 'permission_role']);
    }

    /**
     * Pivot table between the model and the roles.
     */
    public function getRolePivotTable(): string
    {
        return 'role_user';
    }
}
