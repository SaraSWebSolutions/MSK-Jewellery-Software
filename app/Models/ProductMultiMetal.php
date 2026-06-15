<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductMultiMetal extends Model {
    protected $fillable = ['product_id','metal_type','metal_color','weight','purity','rate','amount'];
    public function product() { return $this->belongsTo(Product::class); }
}