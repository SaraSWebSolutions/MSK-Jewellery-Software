<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOtherCharge extends Model {
    protected $fillable = ['product_id','charge_name','charge_type','amount','remarks'];
    public function product() { return $this->belongsTo(Product::class); }
}