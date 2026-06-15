<?php
// app/Models/QuotationItem.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id', 'stock_item_id', 'tag_no', 'product_name', 'product_type',
        'metal_type', 'purity', 'huid_number', 'pieces',
        'gross_weight', 'net_weight', 'wastage_percent', 'wastage_weight', 'wastage_amount',
        'daily_rate_used', 'metal_cost', 'making_charge_type', 'making_charge_rate',
        'unit_price', 'making_charge', 'discount', 'subtotal',
        'cgst_rate', 'sgst_rate', 'cgst_amount', 'sgst_amount', 'total','product_master_id',
    ];

    public function quotation() { return $this->belongsTo(Quotation::class); }
    public function stockItem() { return $this->belongsTo(StockItem::class); }

    public function productMaster()
{
    return $this->belongsTo(\App\Models\ProductMaster::class, 'product_master_id');
}
}