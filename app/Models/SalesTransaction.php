<?php
// ════════════════════════════════════════════
// app/Models/SalesTransaction.php
// ════════════════════════════════════════════
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesTransaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_no','contact_id','sale_date','sale_time','status','payment_type',
        'sales_person_id',  // ✅ ADDED
        'subtotal','discount_amount','discount_percent',
        'cgst_amount','sgst_amount','total_amount',
        'paid_amount','change_amount','advance_applied','advance_voucher_no','advance_id',
        'cash_amount','card_amount','gpay_amount','pieces', 'kyc_required','round_off',
    'kyc_doc_type',
    'kyc_pan',
    'kyc_aadhaar',
    'kyc_doc_name','split_bill_label','scheme_id', 'scheme_applied', 'scheme_enrollment_no', 'irn', 'irn_ack_no', 'irn_ack_date',
    'irn_qr_code', 'irn_status', 'irn_generated_at',
    'split_bill_total',
        'notes','created_by','card_last4','card_bank','card_txn_id','card_holder_name','upi_txn_id','upi_id','upi_payer_name','upi_bank_ref','split_card_last4','split_card_txn_id','split_upi_txn_id','split_upi_id'
       
    ];

    protected $casts = [
        'sale_date'       => 'date',
        'subtotal'        => 'decimal:2',
        'total_amount'    => 'decimal:2',
        'paid_amount'     => 'decimal:2',
        'change_amount'   => 'decimal:2',
    ];

    // ✅ All relationships
    public function customer()    { return $this->belongsTo(Contact::class, 'contact_id'); }
    public function createdBy()   { return $this->belongsTo(User::class, 'created_by'); }
    public function salesPerson() { return $this->belongsTo(User::class, 'sales_person_id'); } // ✅ ADDED
    public function items()       { return $this->hasMany(SaleItem::class, 'sales_transaction_id'); }

    public function scopeOrdered($q) { return $q->orderBy('created_at','desc'); }

    public function getPaymentLabelAttribute(): string {
        return match($this->payment_type) {
            'cash'     => 'Cash',
            'card'     => 'Card',
            'gpay'     => 'GPay',
            'multiple' => 'Multiple',
            'credit'   => 'Credit',
            default    => 'Cash',
        };
    }

    // public static function generateInvoiceNo(): string {
    //     $year  = date('Y');
    //     $count = self::whereYear('created_at', $year)->withTrashed()->count();
    //     return 'SALE-' . $year . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    // }

    public static function generateInvoiceNoold(): string
{
    $prefix = 'SALE-';
    $year   = now()->format('Y');

    $last = static::where('invoice_no', 'like', $prefix . $year . '-%')
        ->where('status', '!=', 'cancelled')   // ← ADD THIS LINE
        ->orderByDesc('id')
        ->value('invoice_no');

    $next = $last
        ? (int) substr($last, strrpos($last, '-') + 1) + 1
        : 1;

    return $prefix . $year . '-' . str_pad($next, 4, '0', STR_PAD_LEFT);
}

public static function generateInvoiceNo(string $prefix = 'MSK'): string
{
    $year       = now()->format('Y');
    $fullPrefix = $prefix . '-' . $year . '-';

    // ── Check if there's a cancelled invoice number to reuse ──────────
    $cancelled = static::where('invoice_no', 'like', $fullPrefix . '%')
        ->where('status', 'cancelled')
        ->orderBy('invoice_no')
        ->pluck('invoice_no');

    // Find all used (non-cancelled) invoice numbers for this prefix
    $usedNumbers = static::where('invoice_no', 'like', $fullPrefix . '%')
        ->where('status', '!=', 'cancelled')
        ->pluck('invoice_no')
        ->map(fn($inv) => (int) substr($inv, strrpos($inv, '-') + 1))
        ->toArray();

    // Find first cancelled number NOT in use (safe to reuse)
    foreach ($cancelled as $cancelledInvoice) {
        $cancelledNum = (int) substr($cancelledInvoice, strrpos($cancelledInvoice, '-') + 1);

        if (!in_array($cancelledNum, $usedNumbers)) {
            return $fullPrefix . str_pad($cancelledNum, 4, '0', STR_PAD_LEFT);
        }
    }

    // ── No cancelled number to reuse — generate next sequential number ─
    $last = static::where('invoice_no', 'like', $fullPrefix . '%')
        ->where('status', '!=', 'cancelled')
        ->orderByDesc('id')
        ->value('invoice_no');

    $next = $last
        ? (int) substr($last, strrpos($last, '-') + 1) + 1
        : 1;

    return $fullPrefix . str_pad($next, 4, '0', STR_PAD_LEFT);
}

    public function oldJewelleryItems() {
    return $this->hasMany(\App\Models\OldJewelleryItem::class, 'sales_transaction_id');
}
}