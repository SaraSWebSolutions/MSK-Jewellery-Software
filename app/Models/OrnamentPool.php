<?php
// app/Models/OrnamentPool.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrnamentPool extends Model
{
    protected $fillable = [
        'metal_type', 'purity',
        'total_weight', 'used_weight', 'available_weight',
        'status', 'notes',
    ];

    protected $casts = [
        'total_weight'     => 'decimal:3',
        'used_weight'      => 'decimal:3',
        'available_weight' => 'decimal:3',
    ];

    // ── Relationships ─────────────────────────────────────────────────
    public function entries()
    {
        return $this->hasMany(OrnamentPoolEntry::class);
    }

    public function usages()
    {
        return $this->hasMany(OrnamentPoolUsage::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class, 'pool_id');
    }

    // ── Recalculate available weight & status ─────────────────────────
    public function recalc(): void
    {
        $available = round((float)$this->total_weight - (float)$this->used_weight, 3);
        $this->update([
            'available_weight' => max(0, $available),
            'status'           => $available <= 0 ? 'exhausted' : 'active',
        ]);
        $this->refresh();
    }

    // ── Get or create pool for a metal_type + purity combo ───────────
    public static function findOrCreatePool(string $metalType, ?string $purity): self
    {
        return self::firstOrCreate(
            [
                'metal_type' => strtolower($metalType),
                'purity'     => $purity ?? '',
            ],
            [
                'total_weight'     => 0,
                'used_weight'      => 0,
                'available_weight' => 0,
                'status'           => 'active',
            ]
        );
    }

    // ── Label for display ─────────────────────────────────────────────
    public function getLabelAttribute(): string
    {
        return ucfirst($this->metal_type) . ($this->purity ? ' · ' . $this->purity : '');
    }

    // ── Color for UI ──────────────────────────────────────────────────
    public function getColorAttribute(): string
    {
        return match(strtolower($this->metal_type)) {
            'gold'     => '#f59e0b',
            'silver'   => '#6b7280',
            'platinum' => '#8b5cf6',
            default    => '#10b981',
        };
    }

    // ── ★ NEW: Get real available balance for a specific product ──────
    // Formula: SUM(entries.weight) - SUM(usages.weight_used) - SUM(sales.gross_weight)
    //          all filtered by this pool + this product_master_id
    // If $productMasterId is null → returns whole pool available_weight
    // ─────────────────────────────────────────────────────────────────
    public function productBalance(?int $productMasterId): float
    {
        // No product selected → return whole pool available weight
        if (!$productMasterId) {
            return (float)$this->available_weight;
        }

        // How much was added to pool for this product
        $entered = (float) OrnamentPoolEntry::where('ornament_pool_id', $this->id)
            ->where('product_master_id', $productMasterId)
            ->sum('weight');

        // How much was converted back to purchase (used) for this product
        $used = (float) OrnamentPoolUsage::where('ornament_pool_id', $this->id)
            ->where('product_master_id', $productMasterId)
            ->sum('weight_used');

        // How much was directly sold from pool for this product
        // NOTE: If your sale_items table does NOT have product_master_id column,
        // use the fallback query below instead.
        $sold = 0;
        try {
            $sold = (float) SaleItem::where('pool_id', $this->id)
                ->where('product_master_id', $productMasterId)
                ->whereHas('salesTransaction', function ($q) {
                    $q->whereNotIn('status', ['cancelled', 'returned']);
                })
                ->sum('gross_weight');
        } catch (\Exception $e) {
            // Fallback: if product_master_id column missing in sale_items,
            // match via purchase_split
            try {
                $sold = (float) SaleItem::where('pool_id', $this->id)
                    ->whereHas('purchaseSplit', function ($q) use ($productMasterId) {
                        $q->where('product_master_id', $productMasterId);
                    })
                    ->whereHas('salesTransaction', function ($q) {
                        $q->whereNotIn('status', ['cancelled', 'returned']);
                    })
                    ->sum('gross_weight');
            } catch (\Exception $e2) {
                $sold = 0;
            }
        }

        $balance = max(0, round($entered - $used - $sold, 3));

        // Also cap by the whole pool's available_weight — can never exceed it
        return min($balance, (float)$this->available_weight);
    }

    // ── Get sold pieces count for a specific product from this pool ───────
public function productSoldPieces(?int $productMasterId): int
{
    try {
        return (int) SaleItem::where('pool_id', $this->id)
            ->where('product_master_id', $productMasterId)
            ->whereHas('salesTransaction', function ($q) {
                $q->whereNotIn('status', ['cancelled', 'returned']);
            })
            ->sum('pieces');
    } catch (\Exception $e) {
        return 0;
    }
}
}