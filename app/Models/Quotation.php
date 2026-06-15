<?php
// app/Models/Quotation.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'quotation_no', 'contact_id', 'quotation_date', 'valid_until',
        'sales_person_id', 'created_by', 'subtotal', 'discount_amount',
        'discount_percent', 'cgst_amount', 'sgst_amount', 'total_amount',
        'status', 'converted_to_sale_id', 'converted_at', 'notes','old_jewellery_exchange','old_jewellery_items','advance_id', 'advance_applied', 'advance_voucher_no',
'scheme_id', 'scheme_applied', 'scheme_enrollment_no',
    ];

    protected $casts = [
        'quotation_date'  => 'date',
        'valid_until'     => 'date',
        'converted_at'    => 'datetime',
        'subtotal'        => 'float',
        'discount_amount' => 'float',
        'discount_percent'=> 'float',
        'cgst_amount'     => 'float',
        'sgst_amount'     => 'float',
        'total_amount'    => 'float',
    ];

    // ── Relationships ──────────────────────────────
    public function customer()    { return $this->belongsTo(Contact::class, 'contact_id'); }
    public function salesPerson() { return $this->belongsTo(User::class, 'sales_person_id'); }
    public function createdBy()   { return $this->belongsTo(User::class, 'created_by'); }
    public function items()       { return $this->hasMany(QuotationItem::class); }
    public function sale()        { return $this->belongsTo(SalesTransaction::class, 'converted_to_sale_id'); }

    // ── Scopes ─────────────────────────────────────
    public function scopeOrdered($q) { return $q->latest('quotation_date')->latest('id'); }
    // Add inside the Quotation model class:

public function oldJewelleryItems()
{
    return $this->hasMany(\App\Models\OldJewelleryItem::class, 'quotation_id');
}

    // ── Helpers ────────────────────────────────────
    public static function generateQuotationNo(): string
    {
        $year   = date('Y');
        $prefix = 'QT-' . $year . '-';
        $last   = static::where('quotation_no', 'like', $prefix . '%')
                         ->orderByDesc('id')->value('quotation_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function isExpired(): bool
    {
        return $this->valid_until && $this->valid_until->isPast() && $this->status === 'sent';
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'draft'     => 'bg-soft-secondary text-secondary',
            'sent'      => 'bg-soft-primary text-primary',
            'accepted'  => 'bg-soft-success text-success',
            'rejected'  => 'bg-soft-danger text-danger',
            'converted' => 'bg-soft-warning text-warning',
            'expired'   => 'bg-soft-dark text-dark',
            default     => 'bg-soft-secondary text-secondary',
        };
    }
}