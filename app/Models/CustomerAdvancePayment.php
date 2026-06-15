<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CustomerAdvancePayment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'customer_advance_payments';

    protected $fillable = [
        'advance_id',
        'payment_date',
        'amount',
        'payment_method',
        'cheque_no',
        'bank_name',
        'reference_no',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'payment_date' => 'date',
    ];

    // ─── Relationships ────────────────────────────────────────────────

    public function advance()
    {
        return $this->belongsTo(CustomerAdvance::class, 'advance_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ─── Accessor ─────────────────────────────────────────────────────

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'bank_transfer' => 'Bank Transfer',
            'cheque'        => 'Cheque',
            'upi'           => 'UPI',
            'card'          => 'Card',
            'other'         => 'Other',
            default         => 'Cash',
        };
    }

    // ─── After save/delete → recalculate parent ───────────────────────

    protected static function booted(): void
    {
        static::saved(function (self $payment) {
            $payment->advance->recalculate();
        });

        static::deleted(function (self $payment) {
            $payment->advance->recalculate();
        });
    }
}