<?php
// app/Models/OrnamentPoolEntry.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrnamentPoolEntry extends Model
{
    protected $fillable = [
        'ornament_pool_id', 'bulk_purchase_id',
        'bulk_purchase_item_id', 'weight',
        'rate_per_gram', 'entry_date', 'notes', 'created_by', 'pieces','product_master_id', 
    ];

    protected $casts = [
        'entry_date'    => 'date',
        'weight'        => 'decimal:3',
        'rate_per_gram' => 'decimal:2',
    ];

    public function pool()
    {
        return $this->belongsTo(OrnamentPool::class, 'ornament_pool_id');
    }

    public function purchase()
    {
        return $this->belongsTo(BulkPurchase::class, 'bulk_purchase_id');
    }

    public function metalItem()
    {
        return $this->belongsTo(BulkPurchaseItem::class, 'bulk_purchase_item_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function productMaster()
{
    return $this->belongsTo(\App\Models\ProductMaster::class, 'product_master_id');
}

}