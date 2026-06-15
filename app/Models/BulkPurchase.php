<?php
// app/Models/BulkPurchase.php  — UPDATED for multi-metal
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BulkPurchase extends Model
{
    use SoftDeletes;
protected $fillable = [
        'purchase_no', 'contact_id', 'purchase_date', 'invoice_no', 'reference_no',
        // Grand totals (sum of all metal lines)
        'grand_taxable', 'grand_tax', 'grand_total',
        // Keep for backward compat
        'total_amount',
        'status', 'notes', 'created_by',
        // ✅ NEW — Discount
        'discount_type', 'discount_value', 'discount_amount',
        // ✅ NEW — TDS
        'tds_percent', 'tds_amount',
        // ✅ NEW — TCS
        'tcs_percent', 'tcs_amount',
        // ✅ NEW — Net payable after all adjustments
        'net_payable','product_category_id'
    ];

    protected $casts = [
        'purchase_date'   => 'date',
        'grand_taxable'   => 'decimal:2',
        'grand_tax'       => 'decimal:2',
        'grand_total'     => 'decimal:2',
        'total_amount'    => 'decimal:2',
        // ✅ NEW
        'discount_value'  => 'decimal:4',
        'discount_amount' => 'decimal:2',
        'tds_percent'     => 'decimal:4',
        'tds_amount'      => 'decimal:2',
        'tcs_percent'     => 'decimal:4',
        'tcs_amount'      => 'decimal:2',
        'net_payable'     => 'decimal:2',
    ];

    // ── Relationships ─────────────────────────────
    public function supplier()  { return $this->belongsTo(Contact::class, 'contact_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function items()     { return $this->hasMany(BulkPurchaseItem::class); }  // ✅ NEW
    public function splits()    { return $this->hasManyThrough(PurchaseSplit::class, BulkPurchaseItem::class); } // through items

    // ── Scopes ────────────────────────────────────
    public function scopeOrdered($q) {
        return $q->orderBy('purchase_date','desc')->orderBy('id','desc');
    }

    // ── Computed: total gross weight across all metal lines ──
    public function getTotalGrossWeightAttribute(): float {
        return (float) $this->items->sum('gross_weight');
    }

    public function getTotalRemainingWeightAttribute(): float {
        return (float) $this->items->sum('remaining_weight');
    }

    public function getStatusLabelAttribute(): string {
        return match($this->status) {
            'pending'         => 'Pending',
            'partially_split' => 'Partially Split',
            'fully_split'     => 'Fully Split',
            default           => 'Pending',
        };
    }

    // ── Recalculate grand totals from all items ───
    public function recalcGrandTotals(): void {
        $this->update([
            'grand_taxable' => $this->items()->sum('taxable_amount'),
            'grand_tax'     => $this->items()->sum('total_tax_amount'),
            'grand_total'   => $this->items()->sum('total_amount'),
            'total_amount'  => $this->items()->sum('total_amount'),
        ]);
    }

    // ── Update status based on items ─────────────
    public function recalcStatus(): void {
        $totalWeight     = $this->items()->sum('gross_weight');
        $remainingWeight = $this->items()->sum('remaining_weight');

        $status = match(true) {
            $remainingWeight <= 0        => 'fully_split',
            $remainingWeight < $totalWeight => 'partially_split',
            default                      => 'pending',
        };
        $this->update(['status' => $status]);
    }

    // ── Auto Purchase Number ──────────────────────
 public static function generatePurchaseNo(): string {
    $year = date('Y');
    
    $last = self::where('purchase_no', 'like', 'MSK-' . $year . '-%')
        ->withTrashed()
        ->orderByRaw('CAST(SUBSTRING(purchase_no, 10) AS UNSIGNED) DESC')
        ->value('purchase_no');

    $next = $last ? ((int) substr($last, 9)) + 1 : 1;

    return 'MSK-' . $year . '-' . str_pad($next, 4, '0', STR_PAD_LEFT);
}


    public static function generatePoolPurchaseNo(): string
{
    $last = static::where('purchase_no', 'like', 'OP-%')
        ->orderByRaw('CAST(SUBSTRING(purchase_no, 4) AS UNSIGNED) DESC')
        ->value('purchase_no');

    $next = $last ? ((int) substr($last, 3)) + 1 : 1;

    return 'OP-' . str_pad($next, 6, '0', STR_PAD_LEFT);
}
}