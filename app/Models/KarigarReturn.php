<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KarigarReturn extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'purchase_split_id','karigar_id','return_date',
        'returned_weight','wastage_weight','pieces',
        'product_type_id','product_name','notes','status','created_by',
    ];

    protected $casts = [
        'return_date'     => 'date',
        'returned_weight' => 'decimal:3',
        'wastage_weight'  => 'decimal:3',
    ];

    public function split()       { return $this->belongsTo(PurchaseSplit::class, 'purchase_split_id'); }
    public function karigar()     { return $this->belongsTo(Karigar::class); }
    public function productType() { return $this->belongsTo(ProductType::class); }
    public function createdBy()   { return $this->belongsTo(User::class, 'created_by'); }
    public function stockItem()   { return $this->hasOne(StockItem::class, 'karigar_return_id'); }
}
