<?php
// app/Models/OldJewelleryItem.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OldJewelleryItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sales_transaction_id',
        'quotation_id',
        'item_no',
        'description',
        'metal_type',
        'purity',
        'gross_weight',
        'dust_weight',
        'net_weight',
        'exchange_rate',
        'exchange_value',
        'condition',
        'notes',
        'status',
        'melting_date',
        'melted_weight',
        'melting_notes',
        'received_by',
    ];

    protected $casts = [
        'gross_weight'   => 'float',
        'dust_weight'    => 'float',
        'net_weight'     => 'float',
        'exchange_rate'  => 'float',
        'exchange_value' => 'float',
        'melted_weight'  => 'float',
        'melting_date'   => 'date',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function saleTransaction()
    {
        return $this->belongsTo(SalesTransaction::class, 'sales_transaction_id');
    }
    public function salesTransaction()
    {
        return $this->saleTransaction();
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    // ── Auto-generate item_no ─────────────────────────────────────────────────

   protected static function boot()
{
    parent::boot();

    static::creating(function ($model) {
        if (empty($model->item_no)) {
            // Map metal_type to prefix
            $prefixMap = [
                'gold'     => 'OJG',
                'silver'   => 'OJS',
                'platinum' => 'OJP',
                'copper'   => 'OJC',
                // add more metals here as needed
            ];

            $metal  = strtolower(trim($model->metal_type ?? 'other'));
            $prefix = $prefixMap[$metal] ?? 'OJX'; // OJX = unknown/other metal

            // Count only same metal_type items, get next number
            $count = static::where('metal_type', $metal)->count() + 1;

            $model->item_no = $prefix . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        }
    });
}

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeByMetal($query, string $metal)
    {
        return $query->where('metal_type', $metal);
    }

    public function scopeForMelting($query)
    {
        return $query->whereIn('status', ['received', 'in_store']);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
    public function oldJewelleryBag()
{
    return $this->belongsTo(OldJewelleryBag::class, 'old_jewellery_bag_id');
}

public function bags()
{
    return $this->belongsToMany(
        OldJewelleryBag::class,
        'old_jewellery_bag_items',
        'old_jewellery_item_id',
        'bag_id'
    );
}
}