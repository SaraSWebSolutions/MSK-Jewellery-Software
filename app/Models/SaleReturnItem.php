<?php
// app/Models/SaleReturnItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleReturnItem extends Model
{
    protected $fillable = [
        'sale_return_id', 'sale_item_id', 'stock_item_id',
        'tag_no', 'product_name', 'product_type', 'metal_type', 'purity', 'huid_number',
        'gross_weight', 'net_weight', 'wastage_percent', 'wastage_weight',
        'daily_rate_used', 'metal_cost', 'making_charge',
        'unit_price', 'discount', 'cgst_rate', 'sgst_rate',
        'cgst_amount', 'sgst_amount', 'subtotal', 'total', 'restock','product_master_id',
    ];

    protected $casts = [
        'gross_weight'  => 'decimal:3',
        'net_weight'    => 'decimal:3',
        'unit_price'    => 'decimal:2',
        'total'         => 'decimal:2',
        'restock'       => 'boolean',
    ];

    public function saleReturn() { return $this->belongsTo(SaleReturn::class, 'sale_return_id'); }
    public function saleItem()   { return $this->belongsTo(SaleItem::class, 'sale_item_id'); }
    public function stockItem()  { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
    public function productMaster()
{
    return $this->belongsTo(\App\Models\ProductMaster::class, 'product_master_id');
}
}