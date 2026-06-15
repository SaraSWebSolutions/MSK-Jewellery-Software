<?php
// app/Models/OrnamentPoolUsage.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrnamentPoolUsage extends Model
{
    protected $fillable = [
        'ornament_pool_id', 'bulk_purchase_id', 'contact_id',
        'weight_used', 'rate_per_gram', 'usage_date', 'notes', 'created_by', 'product_master_id',
    ];

    protected $casts = [
        'usage_date'    => 'date',
        'weight_used'   => 'decimal:3',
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

    public function supplier()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
      public function productMaster()   // ← NEW
    {
        return $this->belongsTo(ProductMaster::class, 'product_master_id');
    }
}