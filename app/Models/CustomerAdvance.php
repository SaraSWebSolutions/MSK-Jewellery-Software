<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CustomerAdvance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'customer_advances';

    protected $fillable = [
        'voucher_no',
        'contact_id',
        'total_amount',
        'used_amount',
        'business_location_id',
        'notes',
        'status',
        'created_by',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'used_amount'  => 'decimal:2',
    ];

    // ─── Relationships ────────────────────────────────────────────────

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function businessLocation()
    {
        return $this->belongsTo(BusinessLocation::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** All individual payments made against this voucher */
    public function payments()
    {
        return $this->hasMany(CustomerAdvancePayment::class, 'advance_id')->latest();
    }

    // ─── Accessors ────────────────────────────────────────────────────

    /** Remaining balance = total collected − used in sales */
    public function getBalanceAttribute(): float
    {
        return (float) $this->total_amount - (float) $this->used_amount;
    }

    /** Status badge colour */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'used'           => 'success',
            'partially_used' => 'warning',
            'cancelled'      => 'danger',
            default          => 'info',
        };
    }

    // ─── Auto-generate voucher number ────────────────────────────────

    public static function generateVoucherNo(): string
    {
        $year = date('Y');
        $last = self::withTrashed()
                    ->where('voucher_no', 'like', "ADV-{$year}%")
                    ->orderByDesc('id')
                    ->value('voucher_no');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
        return 'ADV-' . $year . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    // ─── Recalculate total_amount from payments & sync status ────────

    public function recalculate(): void
    {
        $total = $this->payments()->sum('amount');
        $status = $this->status;

        if ($status !== 'cancelled') {
            if ($this->used_amount >= $total && $total > 0) {
                $status = 'used';
            } elseif ($this->used_amount > 0) {
                $status = 'partially_used';
            } else {
                $status = 'pending';
            }
        }

        $this->update([
            'total_amount' => $total,
            'status'       => $status,
        ]);
    }

    // ─── Scopes ───────────────────────────────────────────────────────

    public function scopeAvailable($q)
    {
        return $q->whereIn('status', ['pending', 'partially_used']);
    }

    public function scopeForContact($q, $id)
    {
        return $q->where('contact_id', $id);
    }
}