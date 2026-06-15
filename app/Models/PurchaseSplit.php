<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseSplit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bulk_purchase_id','bulk_purchase_item_id',
        'product_type_id',
        'tag_no','split_date',
        'weight','pieces','product_name',
        'sale_price','cost_price',
        'stock_item_id','notes','created_by','huid_number',
        // ✅ NEW
        'wastage_percent','wastage_weight','net_weight',
        'making_charge_type','making_charge_rate','making_charge_amt',
        'metal_cost','total_cost','counter_id','design_type_id','size','product_master_id','reference_no','product_sub_type_id',
    ];

    protected $casts = [
        'split_date'         => 'date',
        'weight'             => 'decimal:3',
        'wastage_percent'    => 'decimal:3',  // ✅ NEW
        'wastage_weight'     => 'decimal:3',  // ✅ NEW
        'net_weight'         => 'decimal:3',  // ✅ NEW
        'pieces'             => 'integer',
        'making_charge_rate' => 'decimal:2',  // ✅ NEW
        'making_charge_amt'  => 'decimal:2',  // ✅ NEW
        'metal_cost'         => 'decimal:2',  // ✅ NEW
        'total_cost'         => 'decimal:2',  // ✅ NEW
        'sale_price'         => 'decimal:2',
        'cost_price'         => 'decimal:2',
        'design_type_id' => 'integer',
    ];

    public function bulkPurchase()      { return $this->belongsTo(BulkPurchase::class,'bulk_purchase_id'); }
    public function bulkPurchaseItem()  { return $this->belongsTo(BulkPurchaseItem::class,'bulk_purchase_item_id'); }
    public function productType()       { return $this->belongsTo(ProductType::class); }
    public function karigar()           { return $this->belongsTo(Karigar::class); }
    public function returns()           { return $this->hasMany(KarigarReturn::class,'purchase_split_id'); }
    public function stockItem()         { return $this->belongsTo(StockItem::class); }
    public function createdBy()         { return $this->belongsTo(User::class,'created_by'); }

 public static function generateTagNouuu(): string
{
    $yearPrefix = date('y'); // "26"

    // microsecond timestamp makes it unique without any DB check
    $unique = strtoupper(substr(base_convert(microtime(true) * 10000, 10, 36), -2));

    return $yearPrefix . $unique;
}

public static function generateTagNo(): string
{
    $yearPrefix = date('y'); // "26"

    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; // 24
    $numbers = '23456789';                  // 8

    // Try 2-letter + 1-number = "26AB3" (24×24×8 = 4608 combinations)
    for ($attempt = 0; $attempt < 10; $attempt++) {

        $candidates = [];
        for ($i = 0; $i < 20; $i++) {
            $candidates[] = $yearPrefix
                . $letters[random_int(0, 23)]
                . $letters[random_int(0, 23)]
                . $numbers[random_int(0, 7)];
        }

        $existing = self::withTrashed()
            ->whereIn('tag_no', $candidates)
            ->pluck('tag_no')
            ->toArray();

        $available = array_diff($candidates, $existing);

        if (!empty($available)) {
            return array_values($available)[0]; // e.g. "26AB3"
        }
    }

    throw new \Exception('Could not generate unique tag number!');
}
    public function counter() { return $this->belongsTo(Counter::class); }
    public function designType()
{
    return $this->belongsTo(\App\Models\DesignType::class, 'design_type_id');
}

public function productMaster()
{
    return $this->belongsTo(\App\Models\ProductMaster::class, 'product_master_id');
}

public function productSubType()
{
    return $this->belongsTo(\App\Models\ProductSubType::class, 'product_sub_type_id');
}

public function stockItems()
{
    return $this->hasMany(\App\Models\StockItem::class, 'purchase_split_id');
}

}