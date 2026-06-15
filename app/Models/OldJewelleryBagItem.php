<?php
// app/Models/OldJewelleryItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OldJewelleryItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'item_no',
        'sales_transaction_id',
        'description',
        'metal_type',
        'purity',
        'gross_weight',
        'dust_weight',
        'net_weight',
        'exchange_rate',
        'exchange_value',
        'condition',
        'notes',
        'status',
        'melting_date',
        'melted_weight',
        'melting_notes',
        'received_by',
    ];

    protected $casts = [
        'gross_weight'   => 'decimal:3',
        'dust_weight'    => 'decimal:3',
        'net_weight'     => 'decimal:3',
        'exchange_rate'  => 'decimal:2',
        'exchange_value' => 'decimal:2',
        'melted_weight'  => 'decimal:3',
        'melting_date'   => 'date',
    ];

    // ── Auto-generate item_no on create ───────────────────────────────────────
    protected static function booted(): void
    {
        static::creating(function ($item) {
            if (empty($item->item_no)) {
                $year   = date('Y');
                $prefix = "OJ-{$year}-";
                $last   = static::withTrashed()
                    ->where('item_no', 'like', $prefix . '%')
                    ->orderByDesc('id')
                    ->value('item_no');
                $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
                $item->item_no = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    // ── Relationships ─────────────────────────────────────────────────────────
    public function salesTransaction()
    {
        return $this->belongsTo(SalesTransaction::class, 'sales_transaction_id');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function bags()
    {
        return $this->belongsToMany(
            OldJewelleryBag::class,
            'old_jewellery_bag_items',
            'old_jewellery_item_id',
            'bag_id'
        )->withTimestamps();
    }

    // ── Scopes ────────────────────────────────────────────────────────────────
    public function scopeReceived($q)
    {
        return $q->where('status', 'received');
    }

    public function scopeUnbagged($q)
    {
        return $q->received()->whereNotIn('id', function ($sub) {
            $sub->select('old_jewellery_item_id')->from('old_jewellery_bag_items');
        });
    }

    public function scopeByMetal($q, string $metal)
    {
        return $q->where('metal_type', $metal);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────
    public function getConditionBadgeAttribute(): array
    {
        return match ($this->condition) {
            'good'    => ['bg-soft-success',   'text-success',   'Good'],
            'fair'    => ['bg-soft-warning',   'text-warning',   'Fair'],
            'melting' => ['bg-soft-danger',    'text-danger',    'For Melting'],
            'broken'  => ['bg-soft-secondary', 'text-secondary', 'Broken'],
            default   => ['bg-soft-secondary', 'text-secondary', ucfirst($this->condition ?? '—')],
        };
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'received' => ['bg-soft-success',   'text-success',   'Received'],
            'in_bag'   => ['bg-soft-primary',   'text-primary',   'In Bag'],
            'melted'   => ['bg-soft-danger',    'text-danger',    'Melted'],
            'returned' => ['bg-soft-warning',   'text-warning',   'Returned'],
            default    => ['bg-soft-secondary', 'text-secondary', ucfirst($this->status ?? '—')],
        };
    }

    public function isUnbagged(): bool
    {
        return $this->bags()->count() === 0;
    }
}