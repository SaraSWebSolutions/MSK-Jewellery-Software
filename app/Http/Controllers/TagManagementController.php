<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StockItem;
use App\Models\DesignType;
use App\Models\ActivityLog;
use App\Models\OrnamentPool;
use App\Models\OrnamentPoolEntry;
use Illuminate\Support\Facades\DB;

class TagManagementController extends Controller
{
    /**
     * Index — list all non-sold stock items with filter/search
     */
    public function index(Request $request)
{
    $query = StockItem::with([
        'productType',
        'productSubType',
        'productMaster',
        'purchaseSplit.bulkPurchase',
        'purchaseSplit.designType',
        'purchaseSplit.bulkPurchaseItem',   // ← ADD for rate_per_gram
    ])
    ->whereNotIn('status', ['sold'])
    ->orderByDesc('created_at');

    if ($request->filled('status') && $request->status !== 'all') {
        $query->where('status', $request->status);
    }
    if ($request->filled('metal')) {
        $query->where('metal_type', $request->metal);
    }
    if ($request->filled('q')) {
        $q = $request->q;
        $query->where(function ($sub) use ($q) {
            $sub->where('tag_no',        'like', "%{$q}%")
                ->orWhere('product_name', 'like', "%{$q}%")
                ->orWhere('huid_number',  'like', "%{$q}%")
                ->orWhere('gross_weight', 'like', "%{$q}%");
        });
    }

    $items = $query->paginate(50)->withQueryString();

    // ── Build grouped rows: key = purchase_split_id (or stock item id if no split) ──
    $grouped = collect();
    $seenSplitIds = [];

    foreach ($items->getCollection() as $item) {
        $splitId = $item->purchase_split_id;

        // If this split was already processed, skip
        if ($splitId && in_array($splitId, $seenSplitIds)) {
            continue;
        }

        if ($splitId) {
            $seenSplitIds[] = $splitId;
        }

        $grouped->push($item);
    }

    $stats = StockItem::whereNotIn('status', ['sold'])
        ->selectRaw("
            COUNT(*) as total,
            SUM(gross_weight) as total_gross_wt,
            SUM(net_weight) as total_net_wt,
            SUM(total_cost) as total_cost_val,
            COUNT(CASE WHEN status = 'in_stock' THEN 1 END) as in_stock_count,
            COUNT(CASE WHEN status != 'in_stock' THEN 1 END) as other_count
        ")
        ->first();

    $metals = StockItem::whereNotIn('status', ['sold'])
        ->distinct()->pluck('metal_type')->filter()->sort()->values();

    return view('tag-management.index', compact('items', 'grouped', 'stats', 'metals'));
}

    /**
     * Reprint — show the print page for selected stock item IDs
     * POST /tag-management/reprint  { ids: [1,2,3] }
     */
   public function reprint(Request $request)
{
    

    $request->validate([
        'ids'   => 'required|array|min:1',
        'ids.*' => 'integer|exists:stock_items,id',
    ]);

    $items = StockItem::with([
        'productType',
        'productSubType',
        'productMaster',
        'purchaseSplit.designType',
        'purchaseSplit.productSubType',
    ])
    ->whereIn('id', $request->ids)
    ->orderBy('tag_no')
    ->get();

    $tagRows = collect();

    // Group stock items by their purchase_split_id
    $grouped = $items->groupBy(fn($si) => optional($si->purchaseSplit)->id ?? 'no_split_' . $si->id);

    foreach ($grouped as $splitId => $siGroup) {
        $firstSi = $siGroup->first();
        $split   = $firstSi->purchaseSplit;

        $designTypeId   = $firstSi->design_type_id ?? optional($split)->design_type_id ?? null;
        $designTypeName = null;
        if ($designTypeId) {
            $designTypeName = optional(optional($split)->designType)->design_name
                ?? optional(DesignType::find($designTypeId))->design_name;
        }

        if ($siGroup->count() > 1) {
            // Multiple pieces from same split → combine HUIDs, single tag
            $combinedHuid = $siGroup->pluck('huid_number')->filter()->implode(', ');

            $tagRows->push((object) [
                'stock_item_id'     => $firstSi->id,
                'display_tag_no'    => optional($split)->tag_no ?? $firstSi->tag_no,
                'db_tag_no'         => optional($split)->tag_no ?? $firstSi->tag_no,
                'product_name'      => $firstSi->productMaster?->product_name ?? $firstSi->product_name,
                'product_type'      => optional($firstSi->productType)->type_name ?? $firstSi->product_name ?? 'Jewellery',
                'sub_type_name'     => optional($firstSi->productSubType)->sub_type_name,
                'sub_type_code'     => optional($firstSi->productSubType)->sub_type_code,
                // 'purity'            => $firstSi->purity,
                'purity' => $firstSi->productMaster?->purity ?? $firstSi->purity,
                'metal_type'        => $firstSi->metal_type,
                'huid_number'       => $combinedHuid ?: null,
                'gross_weight'      => optional($split)->weight ?? $firstSi->gross_weight,
                'net_weight'        => optional($split)->net_weight ?? $firstSi->net_weight,
                'wastage_percent'   => $firstSi->wastage_percent,
                'wastage_weight'    => optional($split)->wastage_weight ?? $firstSi->wastage_weight,
                'metal_cost'        => optional($split)->metal_cost ?? $firstSi->metal_cost,
                'making_charge_amt' => optional($split)->making_charge_amt ?? $firstSi->making_charge_amt,
                'total_cost'        => optional($split)->total_cost ?? $firstSi->total_cost,
                'sale_price'        => optional($split)->sale_price ?? $firstSi->sale_price,
                'pieces'            => $siGroup->count(),
                'design_type_id'    => $designTypeId,
                'design_type_name'  => $designTypeName,
                'size'              => $firstSi->size ?? null,
                'reference_no'      => optional($split)->reference_no ?? $firstSi->reference_no ?? null,
            ]);
        } else {
            // Single piece — normal tag
            $tagRows->push((object) [
                'stock_item_id'     => $firstSi->id,
                'display_tag_no'    => optional($split)->tag_no ?? $firstSi->tag_no,
                'db_tag_no'         => $firstSi->tag_no,
                'product_name'      => $firstSi->productMaster?->product_name ?? $firstSi->product_name,
                'product_type'      => optional($firstSi->productType)->type_name ?? $firstSi->product_name ?? 'Jewellery',
                'sub_type_name'     => optional($firstSi->productSubType)->sub_type_name,
                'sub_type_code'     => optional($firstSi->productSubType)->sub_type_code,
                // 'purity'            => $firstSi->purity,
                'purity' => $firstSi->productMaster?->purity ?? $firstSi->purity,
                'metal_type'        => $firstSi->metal_type,
                'huid_number'       => $firstSi->huid_number,
                'gross_weight'      => $firstSi->gross_weight,
                'net_weight'        => $firstSi->net_weight,
                'wastage_percent'   => $firstSi->wastage_percent,
                'wastage_weight'    => $firstSi->wastage_weight,
                'metal_cost'        => $firstSi->metal_cost,
                'making_charge_amt' => $firstSi->making_charge_amt,
                'total_cost'        => $firstSi->total_cost,
                'sale_price'        => $firstSi->sale_price,
                'pieces'            => 1,
                'design_type_id'    => $designTypeId,
                'design_type_name'  => $designTypeName,
                'size'              => $firstSi->size ?? null,
                'reference_no'      => optional($split)->reference_no ?? $firstSi->reference_no ?? null,
            ]);
        }
    }

    ActivityLog::log(
        module      : 'tag',
        action      : 'edited',
        recordId    : $items->first()->id,
        recordLabel : $items->pluck('tag_no')->join(', '),
        oldValues   : [],
        newValues   : [
            'reprinted_tags' => $items->pluck('tag_no')->join(', '),
            'total_tags'     => $items->count(),
        ],
        note        : 'Reprint · ' . $items->count() . ' tag(s): ' . $items->pluck('tag_no')->join(', ')
    );

    return view('tag-management.reprint', compact('tagRows'));
}

/**
 * Single-item quick reprint (GET)
 * GET /tag-management/{stockItem}/reprint
 */
public function reprintSingle(StockItem $stockItem)
{
    $stockItem->load([
        'productType',
        'productSubType',
        'productMaster',
        'purchaseSplit.designType',
        'purchaseSplit.productSubType',
    ]);

    $split          = $stockItem->purchaseSplit;
    $designTypeId   = $stockItem->design_type_id ?? optional($split)->design_type_id ?? null;
    $designTypeName = null;

    if ($designTypeId) {
        $designTypeName = optional(optional($split)->designType)->design_name
            ?? optional(DesignType::find($designTypeId))->design_name;
    }

    // Check if this item belongs to a multi-piece split
    // If so, combine all sibling HUIDs into one tag
    $pieces       = 1;
    $huidNumber   = $stockItem->huid_number;
    $grossWeight  = $stockItem->gross_weight;
    $netWeight    = $stockItem->net_weight;
    $wastageWeight= $stockItem->wastage_weight;
    $metalCost    = $stockItem->metal_cost;
    $mcAmt        = $stockItem->making_charge_amt;
    $totalCost    = $stockItem->total_cost;
    $salePrice    = $stockItem->sale_price;
    $displayTagNo = optional($split)->tag_no ?? $stockItem->tag_no;
    $dbTagNo      = $stockItem->tag_no;

    if ($split && $split->pieces > 1) {
        // Load all sibling stock items for this split
        $siblings = StockItem::where('purchase_split_id', $split->id)->get();

        if ($siblings->count() > 1) {
            $huidNumber   = $siblings->pluck('huid_number')->filter()->implode(', ') ?: null;
            $grossWeight  = $split->weight;
            $netWeight    = $split->net_weight;
            $wastageWeight= $split->wastage_weight;
            $metalCost    = $split->metal_cost;
            $mcAmt        = $split->making_charge_amt;
            $totalCost    = $split->total_cost;
            $salePrice    = $split->sale_price;
            $pieces       = $siblings->count();
            $displayTagNo = $split->tag_no;
            $dbTagNo      = $split->tag_no;
        }
    }

    $tagRows = collect([(object) [
        'stock_item_id'     => $stockItem->id,
        'display_tag_no'    => $displayTagNo,
        'db_tag_no'         => $dbTagNo,
        'product_name'      => $stockItem->productMaster?->product_name ?? $stockItem->product_name,
        'product_type'      => optional($stockItem->productType)->type_name ?? $stockItem->product_name ?? 'Jewellery',
        'sub_type_name'     => optional($stockItem->productSubType)->sub_type_name,
        'sub_type_code'     => optional($stockItem->productSubType)->sub_type_code,
        // 'purity'            => $stockItem->purity,
        'purity' => $stockItem->productMaster?->purity ?? "",
        'metal_type'        => $stockItem->metal_type,
        'huid_number'       => $huidNumber,
        'gross_weight'      => $grossWeight,
        'net_weight'        => $netWeight,
        'wastage_percent'   => $stockItem->wastage_percent,
        'wastage_weight'    => $wastageWeight,
        'metal_cost'        => $metalCost,
        'making_charge_amt' => $mcAmt,
        'total_cost'        => $totalCost,
        'sale_price'        => $salePrice,
        'pieces'            => $pieces,
        'design_type_id'    => $designTypeId,
        'design_type_name'  => $designTypeName,
        'size'              => $stockItem->size ?? null,
        'reference_no'      => optional($split)->reference_no ?? $stockItem->reference_no ?? null,
    ]]);

    ActivityLog::log(
        module      : 'tag',
        action      : 'edited',
        recordId    : $stockItem->id,
        recordLabel : $stockItem->tag_no,
        oldValues   : [],
        newValues   : [
            'reprinted_tag' => $stockItem->tag_no,
            'product_name'  => $stockItem->product_name,
            'metal_type'    => ucfirst($stockItem->metal_type),
            'gross_weight'  => $stockItem->gross_weight . 'g',
        ],
        note        : 'Single reprint · ' . $stockItem->tag_no
    );

    return view('tag-management.reprint', compact('tagRows'));
}
// Add these two methods to your existing TagManagementController

public function editold(StockItem $stockItem)
{
    $stockItem->load(['productType', 'counter', 'designType', 'productMaster',
                      'purchaseSplit.bulkPurchaseItem']);

    return response()->json([
        'status' => 'success',
        'item'   => [
            'id'                  => $stockItem->id,
            'tag_no'              => $stockItem->tag_no,
            'product_name'        => $stockItem->product_name,
            'purity'              => $stockItem->purity,
            'huid_number'         => $stockItem->huid_number,
            'gross_weight'        => $stockItem->gross_weight,
            'wastage_percent'     => $stockItem->wastage_percent ?? 0,
            'making_charge_type'  => $stockItem->making_charge_type ?? 'per_gram',
            'making_charge_rate'  => $stockItem->making_charge_rate ?? 0,
            'size'                => $stockItem->size,
             'reference_no'        => $stockItem->reference_no ?? null,
            'product_type_id'     => $stockItem->product_type_id,
            'counter_id'          => $stockItem->counter_id,
            'design_type_id'      => $stockItem->design_type_id,
            'status'              => $stockItem->status,
            'rate_per_gram'       => (float) optional($stockItem->purchaseSplit?->bulkPurchaseItem)->rate_per_gram,
            'metal_cost'          => $stockItem->metal_cost,
            'making_charge_amt'   => $stockItem->making_charge_amt,
            'total_cost'          => $stockItem->total_cost,
        ],
    ]);
}

public function updateold(Request $request, StockItem $stockItem)
{
    $request->validate([
        'product_name'       => 'required|string|max:255',
        'purity'             => 'nullable|string|max:50',
        'huid_number'        => 'nullable|string|max:100',
        'gross_weight'       => 'required|numeric|min:0.001',
        'wastage_percent'    => 'nullable|numeric|min:0|max:50',
        'making_charge_type' => 'nullable|in:per_gram,per_piece',
        'making_charge_rate' => 'nullable|numeric|min:0',
        'size'               => 'nullable|string|max:50',
        'product_type_id'    => 'nullable|exists:product_types,id',
        'counter_id'         => 'nullable|exists:counters,id',
        'design_type_id'     => 'nullable|exists:design_types,id',
        'status'             => 'required|in:in_stock,returned,damaged',
        'note'               => 'nullable|string|max:500',
        'reference_no' => 'nullable|string|max:100',
    ]);

    // Snapshot old values
    $old = [
        'product_name'       => $stockItem->product_name,
        'purity'             => $stockItem->purity,
        'huid_number'        => $stockItem->huid_number,
        'gross_weight'       => $stockItem->gross_weight,
        'wastage_percent'    => $stockItem->wastage_percent,
        'making_charge_type' => $stockItem->making_charge_type,
        'making_charge_rate' => $stockItem->making_charge_rate,
        'size'               => $stockItem->size,
        'product_type_id'    => $stockItem->product_type_id,
        'counter_id'         => $stockItem->counter_id,
        'design_type_id'     => $stockItem->design_type_id,
        'status'             => $stockItem->status,
        'reference_no' => $stockItem->reference_no,
    ];

    // Recalculate costs
    $grossWt   = (float) $request->gross_weight;
    $mcType    = $request->making_charge_type ?? 'per_gram';
    $mcRate    = (float) ($request->making_charge_rate ?? 0);
    $wastageP  = (float) ($request->wastage_percent ?? 0);
    $wastageWt = round($grossWt * $wastageP / 100, 3);
    $netWt     = $grossWt;
    $rate      = (float) optional($stockItem->purchaseSplit?->bulkPurchaseItem)->rate_per_gram;
    $metalCost = round($netWt * $rate, 2);
    $mcAmt     = $mcType === 'per_gram' ? round($netWt * $mcRate, 2) : round($mcRate, 2);
    $totalCost = round($metalCost + $mcAmt, 2);

    $stockItem->update([
        'product_name'       => $request->product_name,
        'purity'             => $request->purity,
        'huid_number'        => $request->huid_number,
        'gross_weight'       => $grossWt,
        'net_weight'         => $netWt,
        'wastage_percent'    => $wastageP,
        'wastage_weight'     => $wastageWt,
        'making_charge_type' => $mcType,
        'making_charge_rate' => $mcRate,
        'making_charge_amt'  => $mcAmt,
        'metal_cost'         => $metalCost,
        'total_cost'         => $totalCost,
        'cost_price'         => $totalCost,
        'size'               => $request->size,
        'product_type_id'    => $request->product_type_id,
        'counter_id'         => $request->counter_id,
        'design_type_id'     => $request->design_type_id,
        'status'             => $request->status,
        'reference_no' => $request->reference_no,
    ]);

    $new = [
        'product_name'       => $request->product_name,
        'purity'             => $request->purity,
        'huid_number'        => $request->huid_number,
        'gross_weight'       => $grossWt,
        'wastage_percent'    => $wastageP,
        'making_charge_type' => $mcType,
        'making_charge_rate' => $mcRate,
        'size'               => $request->size,
        'product_type_id'    => $request->product_type_id,
        'counter_id'         => $request->counter_id,
        'design_type_id'     => $request->design_type_id,
        'status'             => $request->status,
        'reference_no' => $request->reference_no,
    ];

    // Only log fields that actually changed
    $changedKeys = array_keys(array_filter($new, fn($v, $k) => (string)$v !== (string)($old[$k] ?? ''), ARRAY_FILTER_USE_BOTH));
    $oldChanged  = array_intersect_key($old, array_flip($changedKeys));
    $newChanged  = array_intersect_key($new, array_flip($changedKeys));

    ActivityLog::log(
        module      : 'tag',
        action      : 'edited',
        recordId    : $stockItem->id,
        recordLabel : $stockItem->tag_no,
        oldValues   : $oldChanged,
        newValues   : $newChanged,
        note        : $request->note ?? "Tag {$stockItem->tag_no} edited"
    );

    return response()->json([
        'status'  => 'success',
        'message' => "Tag {$stockItem->tag_no} updated successfully! ✅",
    ]);
}

public function editolldd(StockItem $stockItem)
{
    $stockItem->load(['productType', 'productSubType', 'counter', 'designType', 'productMaster',
                      'purchaseSplit.bulkPurchaseItem']);

    // Fetch sub types for the current product_type_id directly here
    $subTypes = [];
    if ($stockItem->product_type_id) {
        $subTypes = \App\Models\ProductSubType::where('type_id', $stockItem->product_type_id)
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->get(['id', 'sub_type_name', 'sub_type_code'])
            ->toArray();
    }

    return response()->json([
        'status' => 'success',
        'item'   => [
            'id'                  => $stockItem->id,
            'tag_no'              => $stockItem->tag_no,
            'product_name'        => $stockItem->product_name,
            'purity'              => $stockItem->purity,
            'huid_number'         => $stockItem->huid_number,
            'gross_weight'        => $stockItem->gross_weight,
            'wastage_percent'     => $stockItem->wastage_percent ?? 0,
            'making_charge_type'  => $stockItem->making_charge_type ?? 'per_gram',
            'making_charge_rate'  => $stockItem->making_charge_rate ?? 0,
            'size'                => $stockItem->size,
            'reference_no'        => $stockItem->reference_no ?? null,
            'product_type_id'     => $stockItem->product_type_id,
            'product_sub_type_id' => $stockItem->product_sub_type_id,
            'product_master_id'   => $stockItem->product_master_id,
            'counter_id'          => $stockItem->counter_id,
            'design_type_id'      => $stockItem->design_type_id,
            'status'              => $stockItem->status,
            'rate_per_gram'       => (float) optional($stockItem->purchaseSplit?->bulkPurchaseItem)->rate_per_gram,
            'metal_cost'          => $stockItem->metal_cost,
            'making_charge_amt'   => $stockItem->making_charge_amt,
            'total_cost'          => $stockItem->total_cost,
            // ← NEW: sub types array included in response
            'sub_types'           => $subTypes,
        ],
    ]);
}

public function updateolddd(Request $request, StockItem $stockItem)
{
    $request->validate([
        'product_name'       => 'nullable|string|max:255',
        'purity'             => 'nullable|string|max:50',
        'huid_number'        => 'nullable|string|max:100',
        'gross_weight'       => 'required|numeric|min:0.001',
        'wastage_percent'    => 'nullable|numeric|min:0|max:50',
        'making_charge_type' => 'nullable|in:per_gram,per_piece',
        'making_charge_rate' => 'nullable|numeric|min:0',
        'size'               => 'nullable|string|max:50',
        'product_type_id'    => 'nullable|exists:product_types,id',
        'counter_id'         => 'nullable|exists:counters,id',
        'design_type_id'     => 'nullable|exists:design_types,id',
        'status'             => 'required|in:in_stock,returned,damaged',
        'note'               => 'nullable|string|max:500',
        'reference_no'       => 'nullable|string|max:100',
    ]);

    // ── Snapshot OLD values before update ─────────────────────────────
    $old = [
        'product_name'       => $stockItem->product_name,
        'purity'             => $stockItem->purity,
        'huid_number'        => $stockItem->huid_number,
        'gross_weight'       => $stockItem->gross_weight,
        'wastage_percent'    => $stockItem->wastage_percent,
        'making_charge_type' => $stockItem->making_charge_type,
        'making_charge_rate' => $stockItem->making_charge_rate,
        'size'               => $stockItem->size,
        'product_type_id'    => $stockItem->product_type_id,
        'counter_id'         => $stockItem->counter_id,
        'design_type_id'     => $stockItem->design_type_id,
        'status'             => $stockItem->status,
        'reference_no'       => $stockItem->reference_no,
        // ── Cost fields ───────────────────────────────────────────────
        'metal_cost'         => $stockItem->metal_cost,
        'making_charge_amt'  => $stockItem->making_charge_amt,
        'total_cost'         => $stockItem->total_cost,
        'product_master_id'   => $request->product_master_id,
'product_sub_type_id' => $request->product_sub_type_id,
    ];

    // ── Recalculate costs ─────────────────────────────────────────────
    $grossWt   = (float) $request->gross_weight;
    $mcType    = $request->making_charge_type ?? 'per_gram';
    $mcRate    = (float) ($request->making_charge_rate ?? 0);
    $wastageP  = (float) ($request->wastage_percent ?? 0);
    $wastageWt = round($grossWt * $wastageP / 100, 3);
    $netWt     = $grossWt;
    $rate      = (float) optional($stockItem->purchaseSplit?->bulkPurchaseItem)->rate_per_gram;
    $metalCost = round($netWt * $rate, 2);
    $mcAmt     = $mcType === 'per_gram' ? round($netWt * $mcRate, 2) : round($mcRate, 2);
    $totalCost = round($metalCost + $mcAmt, 2);

    // ── Apply update ──────────────────────────────────────────────────
    $stockItem->update([
        'product_name'       => $request->product_name,
        'purity'             => $request->purity,
        'huid_number'        => $request->huid_number,
        'gross_weight'       => $grossWt,
        'net_weight'         => $netWt,
        'wastage_percent'    => $wastageP,
        'wastage_weight'     => $wastageWt,
        'making_charge_type' => $mcType,
        'making_charge_rate' => $mcRate,
        'making_charge_amt'  => $mcAmt,
        'metal_cost'         => $metalCost,
        'total_cost'         => $totalCost,
        'cost_price'         => $totalCost,
        'size'               => $request->size,
        'product_type_id'    => $request->product_type_id,
        'counter_id'         => $request->counter_id,
        'design_type_id'     => $request->design_type_id,
        'status'             => $request->status,
        'reference_no'       => $request->reference_no,
    ]);

    // ── Snapshot NEW values after update ──────────────────────────────
    $new = [
        'product_name'       => $request->product_name,
        'purity'             => $request->purity,
        'huid_number'        => $request->huid_number,
        'gross_weight'       => $grossWt,
        'wastage_percent'    => $wastageP,
        'making_charge_type' => $mcType,
        'making_charge_rate' => $mcRate,
        'size'               => $request->size,
        'product_type_id'    => $request->product_type_id,
        'counter_id'         => $request->counter_id,
        'design_type_id'     => $request->design_type_id,
        'status'             => $request->status,
        'reference_no'       => $request->reference_no,
        // ── Cost fields ───────────────────────────────────────────────
        'metal_cost'         => $metalCost,
        'making_charge_amt'  => $mcAmt,
        'total_cost'         => $totalCost,
    ];

    // ── Only log fields that actually changed ─────────────────────────
    $changedKeys = array_keys(array_filter(
        $new,
        fn($v, $k) => (string)$v !== (string)($old[$k] ?? ''),
        ARRAY_FILTER_USE_BOTH
    ));
    $oldChanged = array_intersect_key($old, array_flip($changedKeys));
    $newChanged = array_intersect_key($new, array_flip($changedKeys));

    ActivityLog::log(
        module      : 'tag',
        action      : 'edited',
        recordId    : $stockItem->id,
        recordLabel : $stockItem->tag_no,
        oldValues   : $oldChanged,
        newValues   : $newChanged,
        note        : $request->note ?? "Tag {$stockItem->tag_no} edited"
    );

    return response()->json([
        'status'  => 'success',
        'message' => "Tag {$stockItem->tag_no} updated successfully! ✅",
    ]);
}

public function update(Request $request, StockItem $stockItem)
{
    $request->validate([
        'purity'              => 'nullable|string|max:50',
        'huid_number'         => 'nullable|string|max:100',
        'gross_weight'        => 'required|numeric|min:0.001',
        'wastage_percent'     => 'nullable|numeric|min:0|max:50',
        'making_charge_type'  => 'nullable|in:per_gram,per_piece',
        'making_charge_rate'  => 'nullable|numeric|min:0',
        'size'                => 'nullable|string|max:50',
        'product_type_id'     => 'nullable|exists:product_types,id',
        'product_sub_type_id' => 'nullable|exists:product_sub_types,id',
        'product_master_id'   => 'nullable|exists:product_masters,id',
        'counter_id'          => 'nullable|exists:counters,id',
        'design_type_id'      => 'nullable|exists:design_types,id',
        'status'              => 'required|in:in_stock,returned,damaged',
        'note'                => 'nullable|string|max:500',
        'reference_no'        => 'nullable|string|max:100',
        // ← NEW: siblings array validation
        'siblings'            => 'nullable|array',
        'siblings.*.id'       => 'required|integer|exists:stock_items,id',
        'siblings.*.gross_weight' => 'required|numeric|min:0.001',
        'siblings.*.huid_number'  => 'nullable|string|max:100',
    ]);

    $split    = $stockItem->purchaseSplit;
    $bulkItem = optional($split)->bulkPurchaseItem;

    // ── Detect grouped split ──────────────────────────────────────────
    $isGroup  = false;
    $siblings = collect();

    if ($split && (int)($split->pieces ?? 1) > 1) {
        $siblings = StockItem::where('purchase_split_id', $split->id)->get();
        $isGroup  = $siblings->count() > 1;
    }

    // ── For grouped: use siblings from request if provided ────────────
    $siblingsInput = collect($request->siblings ?? []);

    if ($isGroup && $siblingsInput->isNotEmpty()) {
        // Old split total (before any changes)
        $oldSplitTotal  = (float) $siblings->sum('gross_weight');
        // New split total = sum of all siblings' new weights from request
        $newSplitTotal  = $siblingsInput->sum('gross_weight');
        $bulkWeightDiff = $oldSplitTotal - $newSplitTotal;
    } else {
        $oldGrossWt     = (float) $stockItem->gross_weight;
        $newGrossWt     = (float) $request->gross_weight;
        $oldSplitTotal  = $isGroup ? (float)$siblings->sum('gross_weight') : $oldGrossWt;
        $newSplitTotal  = $isGroup ? ($oldSplitTotal - $oldGrossWt + $newGrossWt) : $newGrossWt;
        $bulkWeightDiff = $oldSplitTotal - $newSplitTotal;
    }

    // ── Guard: remaining_weight must not go negative ──────────────────
    if ($bulkWeightDiff < 0) {
        $remaining = (float) optional($bulkItem)->remaining_weight ?? 0;
        if ($remaining + $bulkWeightDiff < 0) {
            return response()->json([
                'status'  => 'error',
                'message' => "Not enough remaining weight. Available: {$remaining}g, Extra needed: " . abs($bulkWeightDiff) . "g",
            ], 422);
        }
    }

    $mcType    = $request->making_charge_type ?? 'per_gram';
    $mcRate    = (float) ($request->making_charge_rate ?? 0);
    $wastageP  = (float) ($request->wastage_percent ?? 0);
    $rate      = (float) optional($bulkItem)->rate_per_gram;

    // ── OLD snapshot ──────────────────────────────────────────────────
    $old = [
        'purity'              => $stockItem->purity,
        'huid_number'         => $stockItem->huid_number,
        'gross_weight'        => $stockItem->gross_weight,
        'wastage_percent'     => $stockItem->wastage_percent,
        'making_charge_type'  => $stockItem->making_charge_type,
        'making_charge_rate'  => $stockItem->making_charge_rate,
        'size'                => $stockItem->size,
        'reference_no'        => $stockItem->reference_no,
        'product_type_id'     => $stockItem->product_type_id,
        'product_sub_type_id' => $stockItem->product_sub_type_id,
        'product_master_id'   => $stockItem->product_master_id,
        'counter_id'          => $stockItem->counter_id,
        'design_type_id'      => $stockItem->design_type_id,
        'status'              => $stockItem->status,
        'metal_cost'          => $stockItem->metal_cost,
        'making_charge_amt'   => $stockItem->making_charge_amt,
        'total_cost'          => $stockItem->total_cost,
    ];

    if ($isGroup && $siblingsInput->isNotEmpty()) {
        // ── Update EACH sibling individually ─────────────────────────
        foreach ($siblingsInput as $sibInput) {
            $sib = StockItem::find($sibInput['id']);
            if (!$sib || $sib->purchase_split_id !== $split->id) continue;

            $sibWt     = (float) $sibInput['gross_weight'];
            $sibWstWt  = round($sibWt * $wastageP / 100, 3);
            $sibMetal  = round($sibWt * $rate, 2);
            $sibMc     = $mcType === 'per_gram' ? round($sibWt * $mcRate, 2) : round($mcRate, 2);
            $sibTotal  = round($sibMetal + $sibMc, 2);

            $sib->update([
                'huid_number'         => strtoupper(trim($sibInput['huid_number'] ?? '')) ?: null,
                'gross_weight'        => $sibWt,
                'net_weight'          => $sibWt,
                'wastage_percent'     => $wastageP,
                'wastage_weight'      => $sibWstWt,
                'making_charge_type'  => $mcType,
                'making_charge_rate'  => $mcRate,
                'making_charge_amt'   => $sibMc,
                'metal_cost'          => $sibMetal,
                'total_cost'          => $sibTotal,
                'cost_price'          => $sibTotal,
                // Shared fields (same for all siblings)
                'purity'              => $request->purity,
                'size'                => $request->size,
                'reference_no'        => $request->reference_no,
                'product_type_id'     => $request->product_type_id,
                'product_sub_type_id' => $request->product_sub_type_id,
                'product_master_id'   => $request->product_master_id,
                'counter_id'          => $request->counter_id,
                'design_type_id'      => $request->design_type_id,
                'status'              => $request->status,
            ]);
        }

        // ── Update split with fresh totals ────────────────────────────
        $freshSiblings = StockItem::where('purchase_split_id', $split->id)->get();
        $split->update([
            'weight'             => round($freshSiblings->sum('gross_weight'), 3),
            'net_weight'         => round($freshSiblings->sum('net_weight'), 3),
            'wastage_percent'    => $wastageP,
            'wastage_weight'     => round($freshSiblings->sum('wastage_weight'), 3),
            'making_charge_type' => $mcType,
            'making_charge_rate' => $mcRate,
            'making_charge_amt'  => round($freshSiblings->sum('making_charge_amt'), 2),
            'metal_cost'         => round($freshSiblings->sum('metal_cost'), 2),
            'total_cost'         => round($freshSiblings->sum('total_cost'), 2),
            'cost_price'         => round($freshSiblings->sum('total_cost'), 2),
            'size'               => $request->size,
            'reference_no'       => $request->reference_no,
            'product_type_id'    => $request->product_type_id,
            'product_sub_type_id'=> $request->product_sub_type_id,
            'product_master_id'  => $request->product_master_id,
            'counter_id'         => $request->counter_id,
            'design_type_id'     => $request->design_type_id,
        ]);

    } else {
        // ── Single piece update ───────────────────────────────────────
        $newGrossWt = (float) $request->gross_weight;
        $wastageWt  = round($newGrossWt * $wastageP / 100, 3);
        $metalCost  = round($newGrossWt * $rate, 2);
        $mcAmt      = $mcType === 'per_gram' ? round($newGrossWt * $mcRate, 2) : round($mcRate, 2);
        $totalCost  = round($metalCost + $mcAmt, 2);

        $stockItem->update([
            'purity'              => $request->purity,
            'huid_number'         => $request->huid_number,
            'gross_weight'        => $newGrossWt,
            'net_weight'          => $newGrossWt,
            'wastage_percent'     => $wastageP,
            'wastage_weight'      => $wastageWt,
            'making_charge_type'  => $mcType,
            'making_charge_rate'  => $mcRate,
            'making_charge_amt'   => $mcAmt,
            'metal_cost'          => $metalCost,
            'total_cost'          => $totalCost,
            'cost_price'          => $totalCost,
            'size'                => $request->size,
            'reference_no'        => $request->reference_no,
            'product_type_id'     => $request->product_type_id,
            'product_sub_type_id' => $request->product_sub_type_id,
            'product_master_id'   => $request->product_master_id,
            'counter_id'          => $request->counter_id,
            'design_type_id'      => $request->design_type_id,
            'status'              => $request->status,
        ]);

        if ($split) {
            $split->update([
                'weight'             => $newGrossWt,
                'net_weight'         => $newGrossWt,
                'wastage_percent'    => $wastageP,
                'wastage_weight'     => $wastageWt,
                'making_charge_type' => $mcType,
                'making_charge_rate' => $mcRate,
                'making_charge_amt'  => $mcAmt,
                'metal_cost'         => $metalCost,
                'total_cost'         => $totalCost,
                'cost_price'         => $totalCost,
                'size'               => $request->size,
                'reference_no'       => $request->reference_no,
                'product_type_id'    => $request->product_type_id,
                'product_sub_type_id'=> $request->product_sub_type_id,
                'product_master_id'  => $request->product_master_id,
                'counter_id'         => $request->counter_id,
                'design_type_id'     => $request->design_type_id,
            ]);
        }
    }

    // ── Update bulk remaining weight ──────────────────────────────────
    if ($bulkWeightDiff != 0 && $bulkItem) {
        $bulkItem->increment('remaining_weight', $bulkWeightDiff);
        optional($bulkItem->bulkPurchase)->recalcStatus();
    }

    // ── Activity log ──────────────────────────────────────────────────
    $new = [
        'purity'              => $request->purity,
        'huid_number'         => $request->huid_number,
        'gross_weight'        => $request->gross_weight,
        'wastage_percent'     => $wastageP,
        'making_charge_type'  => $mcType,
        'making_charge_rate'  => $mcRate,
        'size'                => $request->size,
        'reference_no'        => $request->reference_no,
        'product_type_id'     => $request->product_type_id,
        'product_sub_type_id' => $request->product_sub_type_id,
        'product_master_id'   => $request->product_master_id,
        'counter_id'          => $request->counter_id,
        'design_type_id'      => $request->design_type_id,
        'status'              => $request->status,
    ];

    $changedKeys = array_keys(array_filter(
        $new,
        fn($v, $k) => (string) $v !== (string) ($old[$k] ?? ''),
        ARRAY_FILTER_USE_BOTH
    ));

    ActivityLog::log(
        module      : 'tag',
        action      : 'edited',
        recordId    : $stockItem->id,
        recordLabel : $stockItem->tag_no,
        oldValues   : array_intersect_key($old, array_flip($changedKeys)),
        newValues   : array_intersect_key($new, array_flip($changedKeys)),
        note        : $request->note ?? "Tag {$stockItem->tag_no} edited"
    );

    $weightMsg = $bulkWeightDiff != 0
        ? " Split: {$oldSplitTotal}g → {$newSplitTotal}g (" . abs($bulkWeightDiff) . "g "
          . ($bulkWeightDiff > 0 ? 'returned to' : 'deducted from') . " bulk)."
        : '';

    return response()->json([
        'status'  => 'success',
        'message' => "Tag updated successfully! ✅{$weightMsg}",
    ]);
}

public function edit(StockItem $stockItem)
{
    $stockItem->load([
        'productType', 'productSubType', 'counter', 'designType', 'productMaster',
        'purchaseSplit.bulkPurchaseItem',
    ]);

    $subTypes = [];
    if ($stockItem->product_type_id) {
        $subTypes = \App\Models\ProductSubType::where('type_id', $stockItem->product_type_id)
            ->orderBy('sort_order')
            ->get(['id', 'sub_type_name', 'sub_type_code'])
            ->toArray();
    }

    $bulkItem        = optional($stockItem->purchaseSplit)->bulkPurchaseItem;
    $remainingWeight = (float) optional($bulkItem)->remaining_weight ?? 0;
    $split           = $stockItem->purchaseSplit;

    $isGroup      = false;
    $groupTotal   = (float) $stockItem->gross_weight;
    $groupPieces  = 1;
    $groupTagNo   = $stockItem->tag_no;
    $siblingsData = [];  // ← NEW: each sibling's id, weight, huid

    if ($split && (int)($split->pieces ?? 1) > 1) {
        $siblings = StockItem::where('purchase_split_id', $split->id)
            ->orderBy('id')
            ->get();

        if ($siblings->count() > 1) {
            $isGroup     = true;
            $groupTotal  = (float)($split->weight ?? $siblings->sum('gross_weight'));
            $groupPieces = $siblings->count();
            $groupTagNo  = $split->tag_no ?? $stockItem->tag_no;

            // ← Build per-sibling data for the edit form
            $siblingsData = $siblings->map(fn($s, $i) => [
                'id'           => $s->id,
                'tag_no'       => $s->tag_no,
                'piece_no'     => $i + 1,
                'gross_weight' => (float) $s->gross_weight,
                'huid_number'  => $s->huid_number ?? '',
                'is_current'   => $s->id === $stockItem->id,
            ])->values()->toArray();
        }
    }

    return response()->json([
        'status' => 'success',
        'item'   => [
            'id'                    => $stockItem->id,
            'tag_no'                => $groupTagNo,
            'product_name'          => $stockItem->productMaster?->product_name ?? $stockItem->product_name,
            'purity'                => $stockItem->purity,
            'huid_number'           => $stockItem->huid_number,
            'gross_weight'          => $stockItem->gross_weight,
            'group_total_weight'    => $groupTotal,
            'group_pieces'          => $groupPieces,
            'siblings'              => $siblingsData,   // ← NEW
            'is_group'              => $isGroup,
            'wastage_percent'       => $stockItem->wastage_percent ?? 0,
            'making_charge_type'    => $stockItem->making_charge_type ?? 'per_gram',
            'making_charge_rate'    => $stockItem->making_charge_rate ?? 0,
            'size'                  => $stockItem->size,
            'reference_no'          => $stockItem->reference_no ?? null,
            'product_type_id'       => $stockItem->product_type_id,
            'product_sub_type_id'   => $stockItem->product_sub_type_id,
            'product_master_id'     => $stockItem->product_master_id,
            'counter_id'            => $stockItem->counter_id,
            'design_type_id'        => $stockItem->design_type_id,
            'status'                => $stockItem->status,
            'rate_per_gram'         => (float) optional($bulkItem)->rate_per_gram,
            'metal_cost'            => $stockItem->metal_cost,
            'making_charge_amt'     => $stockItem->making_charge_amt,
            'total_cost'            => $stockItem->total_cost,
            'sub_types'             => $subTypes,
            'remaining_weight'      => $remainingWeight,
            'original_gross_weight' => (float) $stockItem->gross_weight,
        ],
    ]);
}
// In TagManagementController
public function subTypes(Request $request)
{
    $request->validate(['type_id' => 'required|integer|exists:product_types,id']);

    // No active filter — show all sub types
    $subTypes = \App\Models\ProductSubType::where('type_id', $request->type_id)
        ->orderBy('sort_order')
        ->get(['id', 'sub_type_name', 'sub_type_code']);

    return response()->json(['sub_types' => $subTypes]);
}


public function convertPoolInfo(StockItem $stockItem)
{
    $stockItem->load([
        'productType',
        'productSubType',
        'productMaster',
        'purchaseSplit.bulkPurchaseItem',
        'purchaseSplit.bulkPurchase',
    ]);
 
    $split    = $stockItem->purchaseSplit;
    $bulkItem = optional($split)->bulkPurchaseItem;
 
    // Grouped siblings check
    $isGroup  = false;
    $siblings = collect([$stockItem]);
 
    if ($split && (int)($split->pieces ?? 1) > 1) {
        $all = StockItem::where('purchase_split_id', $split->id)->get();
        if ($all->count() > 1) {
            $isGroup  = true;
            $siblings = $all;
        }
    }
 
    $grossWeight = $isGroup
        ? round($siblings->sum('gross_weight'), 3)
        : (float) $stockItem->gross_weight;
 
    $displayTagNo = $isGroup
        ? ($split->tag_no ?? $stockItem->tag_no)
        : $stockItem->tag_no;
 
    // MRP products: product_masters where ornament_type = 'mrp'
    // filtered by same metal_type where possible
    $mrpProductsQuery = \App\Models\ProductMaster::where('ornament_type', 'mrp')
        ->orderBy('product_name');
 
    // If metal_type is set, prefer matching products (but still return all)
    $mrpProducts = $mrpProductsQuery
        ->get(['id', 'product_name', 'product_code', 'metal_type'])
        ->map(fn($p) => [
            'id'           => $p->id,
            'product_name' => $p->product_name,
            'product_code' => $p->product_code,
            'metal_type'   => $p->metal_type,
            'label'        => $p->product_name
                              . ($p->product_code ? " ({$p->product_code})" : '')
                              . ($p->metal_type   ? " · " . ucfirst($p->metal_type) : ''),
        ]);
 
    return response()->json([
        'status' => 'success',
        'tag'    => [
            'id'           => $stockItem->id,
            'tag_no'       => $displayTagNo,
            'product_name' => $stockItem->productMaster?->product_name ?? $stockItem->product_name,
            'metal_type'   => $stockItem->metal_type,
            'purity'       => $stockItem->purity,
            'gross_weight' => $grossWeight,
            'huid_number'  => $isGroup
                ? $siblings->pluck('huid_number')->filter()->implode(', ')
                : $stockItem->huid_number,
            'is_group'     => $isGroup,
            'pieces'       => $siblings->count(),
            'rate_per_gram'=> (float) optional($bulkItem)->rate_per_gram,
            'sibling_ids'  => $siblings->pluck('id')->toArray(),
        ],
        'mrp_products' => $mrpProducts,
    ]);
}

public function convertToPool(Request $request, StockItem $stockItem)
{
    $request->validate([
        'product_master_id' => 'required|exists:product_masters,id',
        'notes'             => 'nullable|string|max:500',
    ]);
 
    $stockItem->load([
        'purchaseSplit.bulkPurchaseItem',
        'purchaseSplit.bulkPurchase',
    ]);
 
    $split    = $stockItem->purchaseSplit;
    $bulkItem = optional($split)->bulkPurchaseItem;
 
    // Collect sibling IDs if grouped
    $isGroup  = false;
    $siblings = collect([$stockItem]);
 
    if ($split && (int)($split->pieces ?? 1) > 1) {
        $all = StockItem::where('purchase_split_id', $split->id)->get();
        if ($all->count() > 1) {
            $isGroup  = true;
            $siblings = $all;
        }
    }
 
    $grossWeight  = round($siblings->sum('gross_weight'), 3);
    $displayTagNo = $isGroup ? ($split->tag_no ?? $stockItem->tag_no) : $stockItem->tag_no;
 
    DB::transaction(function () use (
        $request, $stockItem, $split, $bulkItem,
        $siblings, $grossWeight, $displayTagNo, $isGroup
    ) {
        // 1. Find or create pool for this metal + purity
        $pool = OrnamentPool::findOrCreatePool(
            $stockItem->metal_type,
            $stockItem->purity
        );
 
        // 2. Create pool entry
        OrnamentPoolEntry::create([
            'ornament_pool_id'      => $pool->id,
            'bulk_purchase_id'      => optional($split)->bulk_purchase_id
                                       ?? optional($bulkItem)->bulk_purchase_id
                                       ?? null,
            'bulk_purchase_item_id' => optional($bulkItem)->id ?? null,
            'product_master_id'     => $request->product_master_id,
            'weight'                => $grossWeight,
            'rate_per_gram'         => (float) optional($bulkItem)->rate_per_gram,
            'entry_date'            => now()->toDateString(),
            'pieces'                => $siblings->count(),
            'notes'                 => $request->notes
                                       ?? "Converted from tag {$displayTagNo}",
            'created_by'            => auth()->id(),
        ]);
 
        // 3. Update pool totals
        $pool->increment('total_weight',     $grossWeight);
        $pool->increment('available_weight', $grossWeight);
        $pool->refresh();
        // Re-activate pool if it was exhausted
        if ($pool->status === 'exhausted' && $pool->available_weight > 0) {
            $pool->update(['status' => 'active']);
        }
 
        // 4. Restore bulk_purchase_item remaining_weight
        if ($bulkItem) {
            $bulkItem->increment('remaining_weight', $grossWeight);
            optional($bulkItem->bulkPurchase)->recalcStatus();
        }
 
        // 5. Delete purchase split (if exists)
        if ($split) {
            $split->delete();
        }
 
        // 6. Delete all sibling stock items
        StockItem::whereIn('id', $siblings->pluck('id'))->delete();
 
        // 7. Activity log
        ActivityLog::log(
            module      : 'tag',
            action      : 'deleted',
            recordId    : $stockItem->id,
            recordLabel : $displayTagNo,
            oldValues   : [
                'tag_no'       => $displayTagNo,
                'gross_weight' => $grossWeight . 'g',
                'metal_type'   => $stockItem->metal_type,
                'purity'       => $stockItem->purity,
                'status'       => $stockItem->status,
            ],
            newValues   : [
                'converted_to'      => 'Ornament Pool',
                'pool_id'           => $pool->id,
                'product_master_id' => $request->product_master_id,
                'weight_added'      => $grossWeight . 'g',
            ],
            note        : "Tag {$displayTagNo} converted to Non-HUID Ornament Pool · {$grossWeight}g"
        );
    });
 
    return response()->json([
        'status'  => 'success',
        'message' => "Tag {$displayTagNo} converted to Ornament Pool successfully! 🪙 {$grossWeight}g added.",
    ]);
}


}