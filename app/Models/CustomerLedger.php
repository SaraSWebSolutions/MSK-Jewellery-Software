<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CustomerLedger extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'customer_ledger';

    protected $fillable = [
        'contact_id',
        'business_location_id',
        'transaction_type',
        'reference_id',
        'reference_no',
        'transaction_date',
        'description',
        'debit',
        'credit',
        'running_balance',
        'payment_method',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'debit'           => 'decimal:2',
        'credit'          => 'decimal:2',
        'running_balance' => 'decimal:2',
        'transaction_date'=> 'date',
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

    // ─── Accessors ────────────────────────────────────────────────────

    public function getTransactionLabelAttribute(): string
    {
        return match ($this->transaction_type) {
            'sale'            => 'Sale Invoice',
            'sale_return'     => 'Sale Return',
            'advance_payment' => 'Advance Payment',
            'advance_used'    => 'Advance Used',
            'scheme_payment'  => 'Scheme Payment',
            'manual_debit'    => 'Manual Debit',
            'manual_credit'   => 'Manual Credit',
            default           => ucfirst(str_replace('_', ' ', $this->transaction_type)),
        };
    }

    public function getTransactionBadgeAttribute(): string
    {
        return match ($this->transaction_type) {
            'sale'            => 'danger',
            'sale_return'     => 'warning',
            'advance_payment' => 'success',
            'advance_used'    => 'info',
            'scheme_payment'  => 'primary',
            'manual_debit'    => 'danger',
            'manual_credit'   => 'success',
            default           => 'secondary',
        };
    }

    public function getBalanceTypeAttribute(): string
    {
        return $this->running_balance >= 0 ? 'Dr' : 'Cr';
    }

    // ─── Static Helpers: Post Ledger Entries ─────────────────────────

    /**
     * Post a DEBIT entry (customer owes money — e.g. Sale)
     */
    public static function postDebit(array $data): self
    {
        $entry = self::create(array_merge($data, [
            'credit' => 0,
        ]));
        self::recalculateRunningBalance($data['contact_id']);
        return $entry;
    }

    /**
     * Post a CREDIT entry (customer pays — e.g. Advance, Scheme)
     */
    public static function postCredit(array $data): self
    {
        $entry = self::create(array_merge($data, [
            'debit' => 0,
        ]));
        self::recalculateRunningBalance($data['contact_id']);
        return $entry;
    }

    /**
     * Recalculate running_balance for ALL entries of a contact (chronological)
     */
    public static function recalculateRunningBalance(int $contactId): void
    {
        $entries = self::where('contact_id', $contactId)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $balance = 0;
        foreach ($entries as $entry) {
            $balance += ($entry->debit - $entry->credit);
            $entry->update(['running_balance' => $balance]);
        }
    }

    /**
     * Remove ledger entry by reference and recalculate
     */
    public static function removeEntry(string $type, int $referenceId, int $contactId): void
    {
        self::where('transaction_type', $type)
            ->where('reference_id', $referenceId)
            ->delete();
        self::recalculateRunningBalance($contactId);
    }

    // ─── Summary for a Contact ────────────────────────────────────────

    public static function summaryFor(int $contactId): array
    {
        $rows = self::where('contact_id', $contactId)->get();
        return [
            'total_debit'   => $rows->sum('debit'),
            'total_credit'  => $rows->sum('credit'),
            'balance'       => $rows->sum('debit') - $rows->sum('credit'),
            'last_txn_date' => $rows->max('transaction_date'),
        ];
    }

    // ─── Scopes ───────────────────────────────────────────────────────

    public function scopeForContact($q, int $id)
    {
        return $q->where('contact_id', $id);
    }

    public function scopeForDateRange($q, $from, $to)
    {
        return $q->whereBetween('transaction_date', [$from, $to]);
    }
}