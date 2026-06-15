<?php
// app/Models/GoldScheme.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GoldScheme extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'gold_schemes';

    protected $fillable = [
        'scheme_code', 'scheme_name', 'scheme_type',
        'duration_months', 'bonus_months',
        'min_installment', 'max_installment', 'installment_step', 'payment_mode',
        'wastage_discount_pct', 'making_discount_pct',
        'bonus_type', 'bonus_value',
        'min_age', 'max_age', 'kyc_required',
        'early_closure_allowed', 'early_closure_penalty_pct',

        // ── Accumulation ──────────────────────────────────────
        'accumulation_mode',   // 'none' | 'gold_weight' | 'cash_amount' | 'both'
        'accumulate_gold',     // bool  – shortcut kept for backward compat
        'gold_purity',         // 24K / 22K / 18K / other
        'cash_account_label',  // e.g. "Wallet Balance", "Store Credit"

        'description', 'terms_conditions', 'scheme_image',
        'sort_order', 'is_featured', 'status',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'min_installment'           => 'decimal:2',
        'max_installment'           => 'decimal:2',
        'installment_step'          => 'decimal:2',
        'wastage_discount_pct'      => 'decimal:2',
        'making_discount_pct'       => 'decimal:2',
        'early_closure_penalty_pct' => 'decimal:2',
        'bonus_value'               => 'decimal:4',
        'kyc_required'              => 'boolean',
        'early_closure_allowed'     => 'boolean',
        'accumulate_gold'           => 'boolean',
        'is_featured'               => 'boolean',
    ];

    // ── Relationships ────────────────────────────────────────────
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function updatedBy() { return $this->belongsTo(User::class, 'updated_by'); }

    // ── Scopes ───────────────────────────────────────────────────
    public function scopeOrdered($q)  { return $q->orderBy('sort_order')->orderBy('scheme_name'); }
    public function scopeActive($q)   { return $q->where('status', 'active'); }
    public function scopeFeatured($q) { return $q->where('is_featured', 1); }

    // ── Static lookup maps ───────────────────────────────────────

    public static function schemeTypes(): array
    {
        return [
            'fixed_installment'    => 'Fixed Installment',
            'flexible_installment' => 'Flexible Installment',
            'weight_accumulation'  => 'Weight Accumulation',
            'digi_gold'            => 'Digi Gold',
        ];
    }

    public static function paymentModes(): array
    {
        return [
            'monthly' => 'Monthly',
            'weekly'  => 'Weekly',
            'daily'   => 'Daily',
            'anytime' => 'Any Time',
        ];
    }

    public static function bonusTypes(): array
    {
        return [
            'none'        => 'None',
            'extra_month' => 'Extra Month (Free)',
            'cash'        => 'Cash Bonus',
            'gold_weight' => 'Gold Weight Bonus',
        ];
    }

    public static function goldPurities(): array
    {
        return ['24K' => '24K', '22K' => '22K', '18K' => '18K', 'other' => 'Other'];
    }

    public static function statuses(): array
    {
        return ['active' => 'Active', 'inactive' => 'Inactive', 'draft' => 'Draft'];
    }

    /**
     * How the scheme accumulates value for the customer.
     *
     *  none         – no accumulation (pure discount scheme)
     *  gold_weight  – accumulate gram-equivalent of each payment at live rate
     *  cash_amount  – accumulate the rupee amount paid (wallet / store credit)
     *  both         – accumulate BOTH gold weight AND cash credit simultaneously
     */
    public static function accumulationModes(): array
    {
        return [
            'none'        => 'No Accumulation',
            'gold_weight' => 'Gold Weight (grams)',
            'cash_amount' => 'Cash / Wallet Amount (₹)',
            'both'        => 'Both Gold Weight & Cash',
        ];
    }

    // ── Accessors ────────────────────────────────────────────────

    public function getSchemeTypeLabelAttribute(): string
    {
        return self::schemeTypes()[$this->scheme_type] ?? ucfirst($this->scheme_type);
    }

    public function getPaymentModeLabelAttribute(): string
    {
        return self::paymentModes()[$this->payment_mode] ?? ucfirst($this->payment_mode);
    }

    public function getBonusTypeLabelAttribute(): string
    {
        return self::bonusTypes()[$this->bonus_type] ?? ucfirst($this->bonus_type);
    }

    public function getAccumulationModeLabelAttribute(): string
    {
        return self::accumulationModes()[$this->accumulation_mode ?? 'none'] ?? 'No Accumulation';
    }

    /** Does this scheme accumulate gold weight? */
    public function getAccumulatesGoldAttribute(): bool
    {
        return in_array($this->accumulation_mode, ['gold_weight', 'both']);
    }

    /** Does this scheme accumulate cash / wallet credit? */
    public function getAccumulatesCashAttribute(): bool
    {
        return in_array($this->accumulation_mode, ['cash_amount', 'both']);
    }

    public function getTotalMonthsAttribute(): int
    {
        return $this->duration_months + $this->bonus_months;
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'active'   => 'bg-soft-success text-success',
            'inactive' => 'bg-soft-danger text-danger',
            'draft'    => 'bg-soft-warning text-warning',
            default    => 'bg-soft-secondary text-secondary',
        };
    }

    public function getTypeColorAttribute(): string
    {
        return match ($this->scheme_type) {
            'fixed_installment'    => '#f59e0b',
            'flexible_installment' => '#10b981',
            'weight_accumulation'  => '#3b82f6',
            'digi_gold'            => '#8b5cf6',
            default                => '#6b7280',
        };
    }

    public function getAccumulationIconAttribute(): string
    {
        return match ($this->accumulation_mode ?? 'none') {
            'gold_weight' => '🪙',
            'cash_amount' => '💰',
            'both'        => '🪙+💰',
            default       => '—',
        };
    }

    // ── Auto-fill created_by / scheme_code ───────────────────────
    protected static function booted(): void
    {
        static::creating(function (GoldScheme $scheme) {
            if (empty($scheme->scheme_code)) {
                $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $scheme->scheme_name), 0, 3));
                $last   = self::where('scheme_code', 'like', $prefix . '%')->max('id') ?? 0;
                $scheme->scheme_code = $prefix . str_pad($last + 1, 3, '0', STR_PAD_LEFT);
            }
            // keep legacy accumulate_gold in sync
            $scheme->accumulate_gold = in_array($scheme->accumulation_mode, ['gold_weight', 'both']);
            $scheme->created_by      = auth()->id();
        });

        static::updating(function (GoldScheme $scheme) {
            $scheme->accumulate_gold = in_array($scheme->accumulation_mode, ['gold_weight', 'both']);
            $scheme->updated_by      = auth()->id();
        });
    }
}