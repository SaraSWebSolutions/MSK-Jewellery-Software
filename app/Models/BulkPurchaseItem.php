<?php
// app/Models/BulkPurchaseItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BulkPurchaseItem extends Model
{
   protected $fillable = [
        'bulk_purchase_id',
        'metal_type', 'purity', 'hsn_code',
        'pieces',                                                          // ✅ NEW
        'gross_weight', 'rate_per_gram', 'taxable_amount',
        'huid_charges', 'huid_hsn',
        'huid_cgst_rate', 'huid_sgst_rate', 'huid_cgst_amount', 'huid_sgst_amount',
        'cgst_rate', 'sgst_rate', 'cgst_amount', 'sgst_amount',
        'total_tax_amount', 'total_amount',
        'remaining_weight', 'notes','product_category_id'
    ];

    protected $casts = [
        'gross_weight'     => 'decimal:3',
        'remaining_weight' => 'decimal:3',
        'rate_per_gram'    => 'decimal:2',
        'taxable_amount'   => 'decimal:2',
        'total_amount'     => 'decimal:2',
        'cgst_rate'        => 'decimal:2',
        'sgst_rate'        => 'decimal:2',
        'pieces'           => 'integer',                                   // ✅ NEW
    ];


    public function bulkPurchase() { return $this->belongsTo(BulkPurchase::class); }
    public function splits()       { return $this->hasMany(PurchaseSplit::class); }

    public function getMetalTypeLabelAttribute(): string {
        return ucfirst($this->metal_type);
    }

    // Calculate all amounts from weight + rate
    public static function calcAmounts(array $data): array
    {
        $taxable      = ($data['gross_weight'] ?? 0) * ($data['rate_per_gram'] ?? 0);
        $cgstRate     = $data['cgst_rate']      ?? 1.5;
        $sgstRate     = $data['sgst_rate']      ?? 1.5;
        $cgst         = ($taxable * $cgstRate) / 100;
        $sgst         = ($taxable * $sgstRate) / 100;

        $huid         = $data['huid_charges']   ?? 0;
        $huidCgstRate = $data['huid_cgst_rate'] ?? 9;
        $huidSgstRate = $data['huid_sgst_rate'] ?? 9;
        $huidCgst     = ($huid * $huidCgstRate) / 100;
        $huidSgst     = ($huid * $huidSgstRate) / 100;

        $totalTax     = $cgst + $sgst + $huidCgst + $huidSgst;
        $totalAmount  = $taxable + $huid + $totalTax;

        return [
            'taxable_amount'   => round($taxable, 2),
            'cgst_amount'      => round($cgst, 2),
            'sgst_amount'      => round($sgst, 2),
            'huid_cgst_amount' => round($huidCgst, 2),
            'huid_sgst_amount' => round($huidSgst, 2),
            'total_tax_amount' => round($totalTax, 2),
            'total_amount'     => round($totalAmount, 2),
        ];
    }
}