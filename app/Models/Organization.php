<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Multitenancy\Models\Concerns\ImplementsTenant;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;
use Spatie\Multitenancy\Contracts\IsTenant;
use Illuminate\Database\Eloquent\Model;

class Organization extends Model implements IsTenant
{
    use SoftDeletes, UsesLandlordConnection, ImplementsTenant;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'address',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Boot the model and auto-generate slug from name.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($organization) {
            if (empty($organization->slug)) {
                $organization->slug = Str::slug($organization->name);
            }
        });
    }

    /**
     * Users that belong to this organization.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_users')
            ->withPivot('role', 'is_active')
            ->withTimestamps();
    }

    /**
     * Get the database name for this tenant (required by IsTenant).
     * For single-database setup, return the default database name.
     */
    public function getDatabaseName(): string
    {
        return config('database.connections.'.config('database.default').'.database');
    }
}
