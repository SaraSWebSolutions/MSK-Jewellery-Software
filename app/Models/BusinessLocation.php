<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessLocation extends Model
{
    protected $fillable = [
        'name',
        'code',
        'email',
        'phone',
        'mobile',
        'address',
        'city',
        'state',
        'country',
        'pincode',
        'gstin',
        'currency',
        'status',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    // ✅ Users in this location
    public function users()
    {
        return $this->hasMany(User::class, 'business_location_id');
    }

    // ✅ Scope active
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}