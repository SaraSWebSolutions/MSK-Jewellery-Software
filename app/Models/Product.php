<?php
// app/Models/Product.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_name', 'product_code', 'sub_product', 'counter',
        'tag_type', 'ornament_type', 'size', 'jewel_group',
        'company_waste_mc', 'collections', 'brand', 'prod_design',
        'metal_color', 'tag_add_date', 'gender',
        'pieces', 'thread_wt', 'sup_ded_wt', 'rate_id',
        'gross_wt', 'less_wt', 'net_wt', 'misc_wt',
        'category_id', 'product_type_id', 'status', 'description',
    ];

    protected $casts = [
        'tag_add_date' => 'date',
        'pieces'       => 'decimal:3',
        'thread_wt'    => 'decimal:3',
        'sup_ded_wt'   => 'decimal:3',
        'gross_wt'     => 'decimal:3',
        'less_wt'      => 'decimal:3',
        'net_wt'       => 'decimal:3',
        'misc_wt'      => 'decimal:3',
    ];

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'product_type_id');
    }

    public function multiMetals()
    {
        return $this->hasMany(ProductMultiMetal::class);
    }

    public function stones()
    {
        return $this->hasMany(ProductStone::class);
    }

    public function otherCharges()
    {
        return $this->hasMany(ProductOtherCharge::class);
    }

    public function hallmarks()
    {
        return $this->hasMany(ProductHallmark::class);
    }
}