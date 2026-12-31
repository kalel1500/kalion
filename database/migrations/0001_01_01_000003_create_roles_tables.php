<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->boolean('has_all_permissions')->default(false);
            $table->boolean('is_query')->default(false);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->boolean('has_all_roles')->default(false);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained();
            $table->foreignId('permission_id')->constrained();
        });

        // Pivot table of the "web" guard (see "kalion.auth.guards.web").
        $guard = config('kalion.auth.guards.web');
        $model = new $guard['model'];
        Schema::create($guard['pivot_table'] ?? 'role_user', function (Blueprint $table) use ($guard, $model) {
            $table->id();
            $table->foreignId('role_id')->constrained();
            $table->foreignId($guard['foreign_key'] ?? 'user_id')->constrained($model->getTable(), $model->getKeyName());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('kalion.auth.guards.web.pivot_table') ?? 'role_user');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
