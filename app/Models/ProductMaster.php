<?php
// app/Models/ProductMaster.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductMaster extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'product_masters';

    protected $fillable = [
        'product_code', 'product_name', 'hsn_code',
        'category_id', 'product_type_id', 'ornament_type',
        'metal_type', 'purity', 'metal_color',
        'gross_wt', 'stone_wt', 'less_wt', 'net_wt', 'wastage_percent',
        'stone_type', 'stone_weight', 'stone_quality',
        'making_charge_type', 'making_charge_rate',
        'mrp', 'selling_price', 'gst_percent',
        'tag_no', 'hallmark_no',
        'brand', 'design_no', 'gender', 'size',
        'counter_id',          // ← FK instead of plain string
        'description', 'status',
        'created_by', 'updated_by','product_sub_type_id'
    ];

    protected $casts = [
        'gross_wt'           => 'decimal:3',
        'stone_wt'           => 'decimal:3',
        'less_wt'            => 'decimal:3',
        'net_wt'             => 'decimal:3',
        'wastage_percent'    => 'decimal:2',
        'stone_weight'       => 'decimal:3',
        'making_charge_rate' => 'decimal:2',
        'mrp'                => 'decimal:2',
        'selling_price'      => 'decimal:2',
        'gst_percent'        => 'decimal:2',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────
    public function scopeActive($query)  { return $query->where('status', 'active'); }
    public function scopeOrdered($query) { return $query->orderBy('product_name'); }

    // ── Relationships ─────────────────────────────────────────────────────────
    public function category()    { return $this->belongsTo(ProductCategory::class, 'category_id'); }
    public function productType() { return $this->belongsTo(ProductType::class, 'product_type_id'); }
    public function counter()     { return $this->belongsTo(Counter::class, 'counter_id'); }   // ← new
    public function createdBy()   { return $this->belongsTo(User::class, 'created_by'); }
    public function updatedBy()   { return $this->belongsTo(User::class, 'updated_by'); }

    // ── Helpers ───────────────────────────────────────────────────────────────
    public function getAvatarColorAttribute(): string
    {
        return match($this->metal_type) {
            'gold'     => '#f59e0b',
            'silver'   => '#6b7280',
            'diamond'  => '#06b6d4',
            'platinum' => '#8b5cf6',
            default    => '#10b981',
        };
    }
    public function productSubType() {
    return $this->belongsTo(\App\Models\ProductSubType::class, 'product_sub_type_id');
}
}