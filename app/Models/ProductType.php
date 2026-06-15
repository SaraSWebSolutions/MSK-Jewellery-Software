<?php
// app/Models/ProductType.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'type_name', 'type_code', 'category_id',
        'description', 'sort_order', 'status', 'created_by',
    ];

    // ── Relationships ──────────────────────────────────────────
    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function productCategory()
{
    return $this->belongsTo(ProductCategory::class, 'product_category_id');
}
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ────────────────────────────────────────────────
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('type_name');
    }
    public function stockItems()
{
    return $this->hasMany(\App\Models\StockItem::class, 'product_type_id');
}

public function purchaseSplits()
{
    return $this->hasMany(\App\Models\PurchaseSplit::class, 'product_type_id');
}

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}