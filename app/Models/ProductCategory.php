<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_name',
        'metal_type',
        'description',
        'sort_order',
        'status',
        'created_by',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    // ─── Metal type options (for forms & display) ─────────────────────
    public static function metalTypes(): array
    {
        return [
            'gold'         => 'Gold',
            'silver'       => 'Silver',
            'diamond'      => 'Diamond',
            'platinum'     => 'Platinum',
            'loose_diamond'=> 'Loose Diamond',
            'loose_stone'  => 'Loose Stone',
            'other'        => 'Other',
        ];
    }

    // ─── Metal type label ─────────────────────────────────────────────
    public function getMetalTypeLabelAttribute(): string
    {
        return static::metalTypes()[$this->metal_type] ?? ucfirst($this->metal_type);
    }

    // ─── Relationships ────────────────────────────────────────────────
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Future: product types inside this category
    // public function productTypes()
    // {
    //     return $this->hasMany(ProductType::class, 'category_id');
    // }

    // ─── Scopes ───────────────────────────────────────────────────────
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('category_name');
    }
}