<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tag_no','karigar_return_id','product_type_id','product_category_id',
        'product_name','metal_type','purity','hsn_code',
        'gross_weight','stone_weight','net_weight','pieces',
        'making_charge','making_charge_type','cost_price','sale_price',
        'notes','status','created_by','huid_number',
        // ✅ NEW
        'wastage_percent','wastage_weight',
        'making_charge_rate','making_charge_amt',
        'metal_cost','total_cost','purchase_split_id','counter_id','design_type_id','size','product_master_id','reference_no','product_sub_type_id',
    ];

    protected $casts = [
        'gross_weight'      => 'decimal:3',
        'stone_weight'      => 'decimal:3',
        'net_weight'        => 'decimal:3',
        'wastage_percent'   => 'decimal:3',  // ✅ NEW
        'wastage_weight'    => 'decimal:3',  // ✅ NEW
        'making_charge'     => 'decimal:2',
        'making_charge_rate'=> 'decimal:2',  // ✅ NEW
        'making_charge_amt' => 'decimal:2',  // ✅ NEW
        'metal_cost'        => 'decimal:2',  // ✅ NEW
        'total_cost'        => 'decimal:2',  // ✅ NEW
        'cost_price'        => 'decimal:2',
        'sale_price'        => 'decimal:2',
        'design_type_id' => 'integer',
    ];

    public function karigarReturn()    { return $this->belongsTo(KarigarReturn::class,'karigar_return_id'); }
    public function productType()      { return $this->belongsTo(ProductType::class); }
    public function productCategory()  { return $this->belongsTo(ProductCategory::class); }
    public function createdBy()        { return $this->belongsTo(User::class,'created_by'); }
    public function purchaseSplit()    { return $this->belongsTo(PurchaseSplit::class); } // ✅ NEW

    public function scopeInStock($q)   { return $q->where('status','in_stock'); }
    public function scopeOrdered($q)   { return $q->orderBy('created_at','desc'); }

    public static function generateTagNo(): string
    {
        $year  = date('Y');
        $count = self::whereYear('created_at',$year)->withTrashed()->count();
        return 'STK-' . $year . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    public function productMaster()
{
    return $this->belongsTo(ProductMaster::class, 'product_master_id');
}
    // In app/Models/StockItem.php — add inside the class:

// When this item was the PARENT in a split
public function splits()
{
    return $this->hasMany(StockItemSplit::class, 'parent_stock_item_id');
}

// When this item is a CHILD (the result of a split)
public function splitChild()
{
    return $this->hasOne(StockItemSplit::class, 'child_stock_item_id');
}

// Quick check: was this item split?
public function getIsSplitAttribute(): bool
{
    return $this->splits()->exists();
}


// ✅ ADD THESE:
public function saleItem()         { return $this->hasOne(SaleItem::class, 'stock_item_id'); }
public function saleItems()        { return $this->hasMany(SaleItem::class, 'stock_item_id'); }
// Quick check: is this item a child of a split?
public function getIsSplitChildAttribute(): bool
{
    return $this->splitChild()->exists();
}

public function counter()
{
    return $this->belongsTo(\App\Models\Counter::class, 'counter_id');
}

public function designType()
{
    return $this->belongsTo(\App\Models\DesignType::class, 'design_type_id');
}
public function productSubType()
{
    return $this->belongsTo(\App\Models\ProductSubType::class, 'product_sub_type_id');
}

}