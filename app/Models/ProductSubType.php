<?php
// app/Models/ProductSubType.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductSubType extends Model
{
    use HasFactory;

    protected $fillable = [
        'type_id',
        'sub_type_name',
        'sub_type_code',
        'description',
        'sort_order',
        'status',
        'created_by',
    ];

    // ── Relationships ────────────────────────────────────────────

    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'type_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('sub_type_name');
    }
}