<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductHallmark extends Model {
    protected $casts = ['hallmark_date' => 'date'];
    protected $fillable = ['product_id','hallmark_id','hallmark_center','purity_grade','hallmark_date','remarks'];
    public function product() { return $this->belongsTo(Product::class); }
}
