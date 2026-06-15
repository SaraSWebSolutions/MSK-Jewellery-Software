<?php
// app/Models/SaleReturn.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaleReturn extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'return_no', 'sales_transaction_id', 'contact_id',
        'return_date', 'return_time', 'reason', 'status', 'refund_method',
        'subtotal', 'discount_amount', 'cgst_amount', 'sgst_amount',
        'total_refund_amount', 'restocking_fee', 'net_refund_amount',
        'card_last4', 'card_txn_id', 'upi_txn_id', 'upi_id',
        'notes', 'created_by',
    ];

    protected $casts = [
        'return_date'         => 'date',
        'total_refund_amount' => 'decimal:2',
        'net_refund_amount'   => 'decimal:2',
        'restocking_fee'      => 'decimal:2',
    ];

    public function sale()       { return $this->belongsTo(SalesTransaction::class, 'sales_transaction_id'); }
    public function customer()   { return $this->belongsTo(Contact::class, 'contact_id'); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function items()      { return $this->hasMany(SaleReturnItem::class, 'sale_return_id'); }

    public function scopeOrdered($q) { return $q->orderBy('created_at', 'desc'); }

    public static function generateReturnNo(): string {
        $year  = date('Y');
        $count = self::whereYear('created_at', $year)->withTrashed()->count();
        return 'RTN-' . $year . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
}