<?php
// app/Models/SaleItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    protected $fillable = [
        'sales_transaction_id',
        'stock_item_id',
        'tag_no',
        'product_name',
        'product_type',
        'metal_type',
        'purity',
        'hsn_code',
        'huid_number',
        'product_master_id',
        'pool_id',        // ← ADD THIS

        // Weight
        'gross_weight',
        'net_weight',

        // ✅ MISSING — these were blocking the save
        'wastage_percent',
        'wastage_weight',
         'wastage_amount',  

        // Rate & cost
        'daily_rate_used',
        'metal_cost',

        // ✅ MISSING — making charge detail
        'making_charge_type',
        'making_charge_rate',

        // Pricing
        'quantity',
    'pieces',   
        'unit_price',
        'making_charge',
        'discount',
        'subtotal',

        // Tax
        'cgst_rate',
        'sgst_rate',
        'cgst_amount',
        'sgst_amount',
        'total',
    ];

    protected $casts = [
        'gross_weight'       => 'decimal:3',
        'net_weight'         => 'decimal:3',
        'wastage_percent'    => 'decimal:3',
         'wastage_amount'     => 'decimal:2',
        'wastage_weight'     => 'decimal:3',
        'daily_rate_used'    => 'decimal:2',
        'metal_cost'         => 'decimal:2',
        'making_charge_rate' => 'decimal:2',
        'unit_price'         => 'decimal:2',
        'making_charge'      => 'decimal:2',
        'discount'           => 'decimal:2',
        'subtotal'           => 'decimal:2',
        'cgst_rate'          => 'decimal:2',
        'sgst_rate'          => 'decimal:2',
        'cgst_amount'        => 'decimal:2',
        'sgst_amount'        => 'decimal:2',
        'total'              => 'decimal:2',
        'pieces' => 'integer',
    ];

    public function salesTransaction()
    {
        return $this->belongsTo(SalesTransaction::class, 'sales_transaction_id');
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
     public function sale()
    {
        return $this->belongsTo(SalesTransaction::class, 'sales_transaction_id');
    }

    public function productMaster()
{
    return $this->belongsTo(ProductMaster::class, 'product_master_id');
}
public function ornamentPool()
{
    return $this->belongsTo(\App\Models\OrnamentPool::class, 'pool_id');
}

}