<?php
// app/Models/CustomerScheme.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CustomerScheme extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'customer_schemes';

    protected $fillable = [
        'enrollment_no', 'contact_id', 'gold_scheme_id',
        'installment_amount', 'payment_mode',
        'duration_months', 'bonus_months', 'total_months',
        'start_date', 'expected_end_date', 'actual_end_date', 'next_due_date',
        'accumulation_mode', 'gold_purity', 'cash_account_label',
        'total_paid_amount', 'total_paid_count',
        'gold_accumulated_gm', 'cash_accumulated',
        'bonus_credited', 'bonus_credit_date',
        'status', 'closure_reason', 'penalty_amount',
        'assigned_to', 'notes',
        'created_by', 'updated_by','redeemed_at',
    ];

    protected $casts = [
        'start_date'          => 'date',
        'expected_end_date'   => 'date',
        'actual_end_date'     => 'date',
        'next_due_date'       => 'date',
        'bonus_credit_date'   => 'date',
        'installment_amount'  => 'decimal:2',
        'total_paid_amount'   => 'decimal:2',
        'gold_accumulated_gm' => 'decimal:4',
        'cash_accumulated'    => 'decimal:2',
        'penalty_amount'      => 'decimal:2',
        'bonus_credited'      => 'boolean',
        'redeemed_at' => 'datetime',
    ];

    // ── Relationships ────────────────────────────────────────
    public function customer()   { return $this->belongsTo(Contact::class, 'contact_id'); }
    public function scheme()     { return $this->belongsTo(GoldScheme::class, 'gold_scheme_id'); }
    public function payments()   { return $this->hasMany(CustomerSchemePayment::class); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }

    // ── Scopes ───────────────────────────────────────────────
    public function scopeActive($q)    { return $q->where('status', 'active'); }
    public function scopeCompleted($q) { return $q->where('status', 'completed'); }
    public function scopeDueToday($q)  { return $q->where('next_due_date', today()); }
    public function scopeOverdue($q)   { return $q->where('next_due_date', '<', today())->where('status', 'active'); }

    // ── Accessors ────────────────────────────────────────────
    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            'active'       => 'bg-soft-success text-success',
            'completed'    => 'bg-soft-primary text-primary',
            'closed_early' => 'bg-soft-warning text-warning',
            'defaulted'    => 'bg-soft-danger text-danger',
            'on_hold'      => 'bg-soft-secondary text-secondary',
            default        => 'bg-soft-secondary text-secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'active'       => 'Active',
            'completed'    => 'Completed',
            'closed_early' => 'Closed Early',
            'defaulted'    => 'Defaulted',
            'on_hold'      => 'On Hold',
            default        => ucfirst($this->status),
        };
    }

    public function getProgressPercentAttribute(): int
    {
        if (!$this->total_months) return 0;
        return min(100, (int) round(($this->total_paid_count / $this->total_months) * 100));
    }

    public function getRemainingInstallmentsAttribute(): int
    {
        return max(0, $this->total_months - $this->total_paid_count);
    }

    public function getAccumulatesGoldAttribute(): bool
    {
        return in_array($this->accumulation_mode, ['gold_weight', 'both']);
    }

    public function getAccumulatesCashAttribute(): bool
    {
        return in_array($this->accumulation_mode, ['cash_amount', 'both']);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->next_due_date && $this->next_due_date->isPast() && $this->status === 'active';
    }

    // ── Auto-generate enrollment_no ──────────────────────────
    protected static function booted(): void
    {
        static::creating(function (CustomerScheme $cs) {
            if (empty($cs->enrollment_no)) {
                $year  = now()->year;
                $count = self::whereYear('created_at', $year)->count() + 1;
                $cs->enrollment_no = 'ENR-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
            }
            $cs->created_by = auth()->id();
        });
        static::updating(function (CustomerScheme $cs) {
            $cs->updated_by = auth()->id();
        });
    }
}