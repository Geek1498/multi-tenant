<?php

namespace App\Models\Scopes;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Skip tenant scoping when running in console (artisan commands)
        // unless explicitly opted in
        if (app()->runningInConsole() && !config('multitenancy.tenant_scope_in_console', false)) {
            return;
        }

        // Get the current tenant (organization)
        /** @var Organization|null $tenant */
        $tenant = Organization::current();

        // If there's a current tenant, scope the query to that organization
        if ($tenant instanceof Organization) {
            $builder->where($model->getTable() . '.organization_id', $tenant->id);
        }
    }
}
