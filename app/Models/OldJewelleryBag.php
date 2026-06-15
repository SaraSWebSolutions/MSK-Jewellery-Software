<?php
// app/Models/OldJewelleryBag.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OldJewelleryBag extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bag_no', 'bag_label', 'metal_type', 'description', 'status',
        'total_gross_weight', 'total_dust_weight', 'total_net_weight',
        'total_exchange_value', 'item_count',
        'sealed_date', 'sealed_by_name', 'seal_notes', 'sealed_by',
        'sent_for_melting_date', 'melted_date',
        'melted_weight', 'melting_loss', 'melting_loss_percent', 'melting_notes',
        'created_by',
        // Supplier / challan fields
        'supplier_id', 'challan_no', 'sent_date', 'sent_by_name',
        'expected_purity', 'actual_purity',
        'melt_remarks', 'receipt_amount',
        'mchg_amount', 'receipt_hsn',
        'receipt_description',
        'receipt_voucher_no',
        // Refining fields
        'refining_supplier_id',
        'refining_sent_date',
        'refining_sent_by',
        'refining_expected_purity',
        'refining_notes',
        'refining_description',
        'refining_hsn',
        'refining_gross_weight',
        'refining_challan_no',
        'refined_date',
        'refined_weight',
        'refining_loss',
        'refining_loss_percent',
        'refining_loss_pct',
        'refining_actual_purity',
        'refining_mchg_amount',
        'refining_receipt_amount',
        'refining_melt_remarks',
        'refining_receipt_voucher_no',
        'refining_base_amount',
        'refining_cgst_amount',
        'refining_sgst_amount',
        'refining_rate_per_gram',
        // Mfg Challan fields
        'mfg_challan_no',
        'mfg_challan_supplier_id',
        'mfg_challan_date',
        'mfg_challan_sent_by',
        'mfg_challan_remarks',
        'mfg_gross_weight',
        'mfg_net_weight',
        'mfg_purity',
        'mfg_hsn',
        'mfg_description',
        'mfg_amount',
        // Ornament Receipt fields
        'orm_receipt_no',
        'orm_supplier_id',
        'orm_receipt_date',
        'orm_party_bill_no',
        'orm_party_bill_date',
        'orm_item_name',
        'orm_hsn_code',
        'orm_pcs',
        'orm_gross_weight',
        'orm_net_weight',
        'orm_rate',
        'orm_mc_per_gram',
        'orm_mc_total',
        'orm_other_charge',
        'orm_amount',
        'orm_cgst_pct',
        'orm_cgst_amount',
        'orm_sgst_pct',
        'orm_sgst_amount',
        'orm_tds_pct',
        'orm_tds_amount',
        'orm_grand_total',
        'orm_remarks',
        'purchase_sync_status',
'bulk_purchase_id',
'purchase_synced_at',
 
// 2. Add to $casts array:

    ];

    protected $casts = [
        'sealed_date'           => 'datetime',
        'sent_for_melting_date' => 'datetime',
        'sent_date'             => 'datetime',
        'melted_date'           => 'datetime',
        'refining_sent_date'    => 'datetime',
        'refined_date'          => 'datetime',
        'mfg_challan_date'      => 'datetime',
        'orm_receipt_date'      => 'date',
        'orm_party_bill_date'   => 'date',
        'created_at'            => 'datetime',
        'updated_at'            => 'datetime',
        // Weight fields as float
        'total_gross_weight'        => 'float',
        'total_dust_weight'         => 'float',
        'total_net_weight'          => 'float',
        'total_exchange_value'      => 'float',
        'melted_weight'             => 'float',
        'melting_loss'              => 'float',
        'melting_loss_percent'      => 'float',
        'refined_weight'            => 'float',
        'refining_loss'             => 'float',
        'refining_loss_percent'     => 'float',
        'refining_loss_pct'         => 'float',
        'refining_gross_weight'     => 'float',
        'mfg_gross_weight'          => 'float',
        'mfg_net_weight'            => 'float',
        'orm_gross_weight'          => 'float',
        'orm_net_weight'            => 'float',
        'orm_rate'                  => 'float',
        'refining_rate_per_gram' => 'decimal:2',
        'purchase_synced_at' => 'datetime',
    ];

    // ══════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════

    /**
     * Pivot table uses bag_id (not old_jewellery_bag_id)
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(
            OldJewelleryItem::class,
            'old_jewellery_bag_items',
            'bag_id',
            'old_jewellery_item_id'
        )->withTimestamps();
    }

    public function bulkPurchase()
{
    return $this->belongsTo(\App\Models\BulkPurchase::class, 'bulk_purchase_id');
}
 
// 4. Add this computed attribute for badge display:
public function getPurchaseSyncBadgeAttribute(): array
{
    return match($this->purchase_sync_status) {
        'synced'  => ['bg-soft-success',  'text-success',  '✓ Added to Purchase'],
        'pending' => ['bg-soft-warning',  'text-warning',  '⏳ Not Yet Added'],
        'skipped' => ['bg-soft-secondary','text-secondary','⊘ Skipped'],
        default   => ['bg-soft-secondary','text-secondary','— No Receipt'],
    };
}
 
// 5. Add this helper:
public function isPurchaseSynced(): bool
{
    return $this->purchase_sync_status === 'synced';
}
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sealedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sealed_by');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'supplier_id');
    }

    public function refiningSupplier(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'refining_supplier_id');
    }

    public function mfgChallanSupplier(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'mfg_challan_supplier_id');
    }

    public function ormSupplier(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'orm_supplier_id');
    }

    // ══════════════════════════════════════════════
    // SCOPES
    // ══════════════════════════════════════════════

    public function scopeOrdered($q)
    {
        return $q->orderByDesc('created_at');
    }

    // ══════════════════════════════════════════════
    // STATIC GENERATORS
    // ══════════════════════════════════════════════

    public static function generateBagNo(): string
    {
        $year   = date('Y');
        $prefix = "OJB-{$year}-";
        $last   = static::withTrashed()
            ->where('bag_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('bag_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public static function generateChallanNo(): string
    {
        $count = static::whereNotNull('challan_no')->count();
        return 'OJC-' . date('Ymd') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }

    public static function generateMfgChallanNo(): string
    {
        $count = static::whereNotNull('mfg_challan_no')->count();
        return 'MFG-' . date('Ymd') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }

    public static function generateOrmReceiptNo(): string
    {
        $count = static::whereNotNull('orm_receipt_no')->count();
        return 'ORM-' . date('Ymd') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }

    // ══════════════════════════════════════════════
    // STATUS BADGE
    // ══════════════════════════════════════════════

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'open'              => ['bg-soft-success',   'text-success',   'Open'],
            'sealed'            => ['bg-soft-primary',   'text-primary',   'Sealed'],
            'sent_for_melting'  => ['bg-soft-warning',   'text-warning',   'Sent for Melting'],
            'melted'            => ['bg-soft-danger',    'text-danger',    'Melted'],
            'sent_for_refining' => ['bg-soft-info',      'text-info',      'Sent for Refining'],
            'refined'           => ['bg-soft-secondary', 'text-secondary', 'Refined'],
            'mfg_challan_sent'  => ['bg-soft-purple',    'text-purple',    'Mfg Challan Sent'],
            'ornament_received' => ['bg-soft-green',     'text-green',     'Ornament Received'],
            'completed'         => ['bg-soft-success',   'text-success',   'Completed'],
            'cancelled'         => ['bg-soft-dark',      'text-dark',      'Cancelled'],
            default             => ['bg-soft-secondary', 'text-secondary', ucfirst($this->status)],
        };
    }

    // ══════════════════════════════════════════════
    // PERMISSION HELPERS
    // ══════════════════════════════════════════════

    public function canAddItems(): bool
    {
        return $this->status === 'open';
    }

    public function canSeal(): bool
    {
        return $this->status === 'open' && $this->item_count > 0;
    }

    public function canSendForMelting(): bool
    {
        return $this->status === 'sealed';
    }

    public function canMarkMelted(): bool
    {
        return $this->status === 'sent_for_melting';
    }

    public function canSendForRefining(): bool
    {
        return in_array($this->status, ['sealed', 'melted']);
    }

    public function canEnterRefiningReceipt(): bool
    {
        return $this->status === 'sent_for_refining';
    }

    public function canGenerateMfgChallan(): bool
    {
        return $this->status === 'refined';
    }

    public function canEnterOrnamentReceipt(): bool
    {
        return $this->status === 'refined' && !empty($this->mfg_challan_no);
    }

    // ══════════════════════════════════════════════
    // WEIGHT JOURNEY HELPER
    // Returns an array of all weight stages for display
    // ══════════════════════════════════════════════

    public function getWeightJourneyAttribute(): array
    {
        $stages = [];

        // Stage 1: Original bag
        $stages[] = [
            'label'     => 'Original',
            'icon'      => 'feather-package',
            'color'     => '#3b82f6',
            'gross'     => $this->total_gross_weight,
            'net'       => $this->total_net_weight,
            'loss'      => null,
            'loss_pct'  => null,
            'date'      => $this->created_at?->format('d M Y'),
            'active'    => true,
        ];

        // Stage 2: Melting (if went through melting)
        if ($this->melted_weight) {
            $stages[] = [
                'label'     => 'After Melting',
                'icon'      => 'feather-zap',
                'color'     => '#f59e0b',
                'gross'     => $this->melted_weight,
                'net'       => $this->melted_weight,
                'loss'      => $this->melting_loss,
                'loss_pct'  => $this->melting_loss_percent,
                'date'      => $this->melted_date?->format('d M Y'),
                'active'    => true,
            ];
        }

        // Stage 3: Refining
        if ($this->refined_weight) {
            $refineGross = $this->refining_gross_weight ?? $this->melted_weight ?? $this->total_gross_weight;
            $refineLoss  = $refineGross - $this->refined_weight;
            $refineLossPct = $refineGross > 0 ? round($refineLoss / $refineGross * 100, 2) : 0;

            $stages[] = [
                'label'     => 'After Refining',
                'icon'      => 'feather-droplet',
                'color'     => '#0891b2',
                'gross'     => $this->refined_weight,
                'net'       => $this->refined_weight,
                'loss'      => $refineLoss,
                'loss_pct'  => $refineLossPct,
                'date'      => $this->refined_date?->format('d M Y'),
                'active'    => true,
            ];
        }

        // Stage 4: Mfg Challan (sent for manufacturing)
        if ($this->mfg_challan_no) {
            $mfgGross = $this->mfg_gross_weight ?? $this->refined_weight ?? $this->total_gross_weight;
            $stages[] = [
                'label'     => 'Sent for Mfg',
                'icon'      => 'feather-tool',
                'color'     => '#7c3aed',
                'gross'     => $mfgGross,
                'net'       => $this->mfg_net_weight ?? $mfgGross,
                'loss'      => null,
                'loss_pct'  => null,
                'date'      => $this->mfg_challan_date?->format('d M Y'),
                'active'    => true,
            ];
        }

        // Stage 5: Ornament Receipt (final)
        if ($this->orm_receipt_no) {
            $stages[] = [
                'label'     => 'Ornament',
                'icon'      => 'feather-star',
                'color'     => '#059669',
                'gross'     => $this->orm_gross_weight,
                'net'       => $this->orm_net_weight,
                'loss'      => null,
                'loss_pct'  => null,
                'date'      => $this->orm_receipt_date?->format('d M Y'),
                'active'    => true,
            ];
        }

        return $stages;
    }

    // ══════════════════════════════════════════════
    // TOTAL DUST WEIGHT (computed from items)
    // ══════════════════════════════════════════════

    public function getTotalDustWeightAttribute(): float
    {
        return (float) ($this->attributes['total_dust_weight'] ?? 0);
    }
}