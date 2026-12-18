<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    // ── Constants ──
    public const SUPER_ADMIN     = 'super-admin';
    public const ADMIN           = 'admin';
    public const WEDDING_PLANNER = 'wedding-planner';
    public const CUSTOMER        = 'customer';

    // ── Relationships ──
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
