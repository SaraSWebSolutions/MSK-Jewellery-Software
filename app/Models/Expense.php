<?php
// app/Models/Expense.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'expenses';

    protected $fillable = [
        'expense_no', 'expense_category_id', 'title', 'amount',
        'expense_date', 'payment_method', 'reference_no',
        'cheque_no', 'bank_name', 'vendor_name',
        'description', 'attachment', 'status',
        'approved_by', 'approved_at',
        'business_location_id', 'notes',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'approved_at'  => 'datetime',
        'amount'       => 'decimal:2',
    ];

    // ── Relationships ────────────────────────────────────────
    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function businessLocation()
    {
        return $this->belongsTo(BusinessLocation::class);
    }

    // ── Accessors ────────────────────────────────────────────
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'paid'     => 'success',
            'approved' => 'primary',
            'pending'  => 'warning',
            'rejected' => 'danger',
            default    => 'secondary',
        };
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cash'          => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'cheque'        => 'Cheque',
            'upi'           => 'UPI',
            'card'          => 'Card',
            default         => 'Other',
        };
    }

    // ── Auto-generate expense_no ──────────────────────────────
    public static function generateExpenseNo(): string
    {
        $year  = date('Y');
        $last  = self::withTrashed()
                     ->where('expense_no', 'like', "EXP-{$year}%")
                     ->orderByDesc('id')
                     ->value('expense_no');
        $seq   = $last ? ((int) substr($last, -4)) + 1 : 1;
        return 'EXP-' . $year . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    protected static function booted(): void
    {
        static::creating(function ($exp) {
            if (empty($exp->expense_no)) {
                $exp->expense_no = self::generateExpenseNo();
            }
            $exp->created_by = auth()->id();
        });
        static::updating(function ($exp) {
            $exp->updated_by = auth()->id();
        });
    }
}