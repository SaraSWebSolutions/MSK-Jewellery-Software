<?php
// ════════════════════════════════════════════
// app/Models/CustomerCredit.php
// ════════════════════════════════════════════
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerCredit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'contact_id',
        'sales_transaction_id',
        'credit_no',
        'credit_date',
        'credit_amount',
        'paid_amount',
        'balance_amount',
        'credit_limit',
        'status',
        'due_date',
        'notes',
        'kyc_doc_type',
        'kyc_pan',
        'kyc_aadhaar',
        'kyc_doc_name',
        'created_by',
    ];

    protected $casts = [
        'credit_date'    => 'date',
        'due_date'       => 'date',
        'credit_amount'  => 'decimal:2',
        'paid_amount'    => 'decimal:2',
        'balance_amount' => 'decimal:2',
    ];

    // ── Relationships ────────────────────────────────────────────────────
    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function sale()
    {
        return $this->belongsTo(SalesTransaction::class, 'sales_transaction_id');
    }

    public function payments()
    {
        return $this->hasMany(CreditPayment::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ───────────────────────────────────────────────────────────
    public function scopeOpen($q)
    {
        return $q->whereIn('status', ['open', 'partial', 'overdue']);
    }

    public function scopeForContact($q, int $contactId)
    {
        return $q->where('contact_id', $contactId);
    }

    public function scopeOverdue($q)
    {
        return $q->where('status', '!=', 'paid')
                 ->where('due_date', '<', today());
    }

    // ── Helpers ──────────────────────────────────────────────────────────
    /**
     * Recalculate balance and set status after a payment is recorded.
     * Call this after every CreditPayment insert.
     */
    public function recalculate(): void
    {
        $totalPaid = $this->payments()->sum('amount_paid');

        $this->paid_amount    = $totalPaid;
        $this->balance_amount = max(0, $this->credit_amount - $totalPaid);

        if ($this->balance_amount <= 0) {
            $this->status = 'paid';
        } elseif ($totalPaid > 0) {
            $this->status = $this->isOverdue() ? 'overdue' : 'partial';
        } else {
            $this->status = $this->isOverdue() ? 'overdue' : 'open';
        }

        $this->save();
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && $this->balance_amount > 0;
    }

    // ── Invoice number generator ─────────────────────────────────────────
    public static function generateCreditNo(): string
    {
        $year  = date('Y');
        $count = self::whereYear('created_at', $year)->withTrashed()->count();
        return 'CR-' . $year . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    // ── Status badge helper for views ────────────────────────────────────
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'open'        => '<span class="badge bg-soft-primary text-primary">Open</span>',
            'partial'     => '<span class="badge bg-soft-warning text-warning">Partial</span>',
            'paid'        => '<span class="badge bg-soft-success text-success">Paid</span>',
            'overdue'     => '<span class="badge bg-soft-danger text-danger">Overdue</span>',
            'written_off' => '<span class="badge bg-soft-secondary text-secondary">Written Off</span>',
            default       => '<span class="badge bg-secondary">'.$this->status.'</span>',
        };
    }
}