<?php
// ════════════════════════════════════════════
// app/Models/CreditPayment.php
// ════════════════════════════════════════════
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditPayment extends Model
{
    protected $fillable = [
        'customer_credit_id',
        'contact_id',
        'receipt_no',
        'payment_date',
        'amount_paid',
        'payment_method',
        'reference_no',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount_paid'  => 'decimal:2',
    ];

    public function credit()
    {
        return $this->belongsTo(CustomerCredit::class, 'customer_credit_id');
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function customerCredit()
    {
        return $this->belongsTo(CustomerCredit::class, 'customer_credit_id');
    }
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateReceiptNo(): string
    {
        $year  = date('Y');
        $count = self::whereYear('created_at', $year)->count();
        return 'RCP-' . $year . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
}