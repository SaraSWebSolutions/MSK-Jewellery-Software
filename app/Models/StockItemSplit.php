<?php
// app/Models/StockItemSplit.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockItemSplit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'parent_stock_item_id',
        'parent_tag_no',
        'parent_gross_weight',
        'child_stock_item_id',
        'child_tag_no',
        'split_label',
        'split_weight',
        'split_price',
        'split_ratio',
        'source_type',
        'source_id',
        'source_label',
        'split_group_key',
        'status',
        'created_by',
    ];

    protected $casts = [
        'parent_gross_weight' => 'decimal:3',
        'split_weight'        => 'decimal:3',
        'split_price'         => 'decimal:2',
        'split_ratio'         => 'decimal:6',
    ];

    // ── Relationships ──
    public function parentStockItem()
    {
        return $this->belongsTo(StockItem::class, 'parent_stock_item_id');
    }

    public function childStockItem()
    {
        return $this->belongsTo(StockItem::class, 'child_stock_item_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ──
    public function scopeForSale($q, $saleId)
    {
        return $q->where('source_type', 'sale')->where('source_id', $saleId);
    }

    public function scopeForQuotation($q, $quotId)
    {
        return $q->where('source_type', 'quotation')->where('source_id', $quotId);
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    // ── Helper: get all siblings in the same split group ──
    public function siblings()
    {
        return static::where('split_group_key', $this->split_group_key)
                     ->where('id', '!=', $this->id)
                     ->get();
    }

    // ── Helper: formatted ratio as percentage ──
    public function getRatioPercentAttribute(): string
    {
        return number_format($this->split_ratio * 100, 1) . '%';
    }
}