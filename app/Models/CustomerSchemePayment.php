<?php
// app/Models/CustomerSchemePayment.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CustomerSchemePayment extends Model
{
    use HasFactory;

    protected $table = 'customer_scheme_payments';

    protected $fillable = [
        'customer_scheme_id', 'contact_id',
        'receipt_no', 'installment_no',
        'payment_date', 'due_date', 'amount_paid',
        'payment_method', 'reference_no',
        'gold_rate_per_gram', 'gold_grams_credited', 'cash_credited',
        'is_late', 'late_days', 'late_fee',
        'status', 'notes',
        'collected_by', 'created_by',
    ];

    protected $casts = [
        'payment_date'        => 'date',
        'due_date'            => 'date',
        'amount_paid'         => 'decimal:2',
        'gold_rate_per_gram'  => 'decimal:2',
        'gold_grams_credited' => 'decimal:4',
        'cash_credited'       => 'decimal:2',
        'late_fee'            => 'decimal:2',
        'is_late'             => 'boolean',
    ];

    // ── Relationships ─────────────────────────────────────────
    public function customerScheme() { return $this->belongsTo(CustomerScheme::class); }
    public function customer()       { return $this->belongsTo(Contact::class, 'contact_id'); }
    public function collectedBy()    { return $this->belongsTo(User::class, 'collected_by'); }

    // ── Accessors ─────────────────────────────────────────────
    public function getPaymentMethodLabelAttribute(): string
    {
        return match($this->payment_method) {
            'cash'          => 'Cash',
            'upi'           => 'UPI',
            'card'          => 'Card',
            'bank_transfer' => 'Bank Transfer',
            'cheque'        => 'Cheque',
            default         => 'Other',
        };
    }

    public function getPaymentMethodIconAttribute(): string
    {
        return match($this->payment_method) {
            'cash'          => 'feather-dollar-sign',
            'upi'           => 'feather-smartphone',
            'card'          => 'feather-credit-card',
            'bank_transfer' => 'feather-repeat',
            'cheque'        => 'feather-file-text',
            default         => 'feather-circle',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            'paid'      => 'bg-soft-success text-success',
            'pending'   => 'bg-soft-warning text-warning',
            'cancelled' => 'bg-soft-danger text-danger',
            'refunded'  => 'bg-soft-info text-info',
            default     => 'bg-soft-secondary text-secondary',
        };
    }

    // ── Auto receipt_no ───────────────────────────────────────
    protected static function booted(): void
    {
        static::creating(function (CustomerSchemePayment $p) {
            if (empty($p->receipt_no)) {
                $year  = now()->year;
                $count = self::whereYear('created_at', $year)->count() + 1;
                $p->receipt_no = 'RCP-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
            }
            $p->created_by = auth()->id();
        });
    }
}