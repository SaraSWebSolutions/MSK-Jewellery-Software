<?php

namespace App\Http\Controllers;

use App\Models\ProductType;
use App\Models\ProductMaster;
use App\Models\PurchaseSplit;
use App\Models\StockItem;
use App\Models\OldJewelleryItem;
use App\Models\OldJewelleryBag;
use App\Models\OrnamentPool;
use App\Models\OrnamentPoolEntry;
use App\Models\OrnamentPoolUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProductItemsController extends Controller
{
    public function index(Request $request)
    {
        // ════════════════════════════════════════════════════════════════
        // STOCK ITEMS
        // ════════════════════════════════════════════════════════════════
        $stockItems = StockItem::with([
                'productType.productCategory',
                'productCategory',
                'productSubType',
                'productMaster',
                'purchaseSplit.bulkPurchase',
                'purchaseSplit.productSubType',
            ])
            ->orderByDesc('created_at')
            ->get();

        $allStockItems = $stockItems->map(function ($si) {

            $purchaseSplit = $si->purchaseSplit;
            $bulkPurchase  = $purchaseSplit?->bulkPurchase;

            $category = null;
            if (method_exists($si, 'productCategory') && $si->relationLoaded('productCategory')) {
                $category = $si->productCategory;
            }
            if (!$category) {
                $category = $si->productType?->productCategory ?? null;
            }

            $subTypeName = $si->productSubType?->sub_type_name
                        ?? $purchaseSplit?->productSubType?->sub_type_name
                        ?? null;

            $productName = $si->productMaster?->product_name
                        ?? $si->product_name
                        ?? $si->productType?->type_name
                        ?? '—';

            $createdRaw = $si->created_at
                ? Carbon::parse($si->created_at)->format('Y-m-d') : null;
            $splitRaw   = $purchaseSplit?->split_date
                ? Carbon::parse($purchaseSplit->split_date)->format('Y-m-d') : null;

            return [
                'id'                 => $si->id,
                'category_id'        => $si->product_category_id ?? $category?->id,
                'product_type_id'    => $si->product_type_id,
                'sub_type_id'        => $si->product_sub_type_id,
                'product_master_id'  => $si->product_master_id,

                'category_name'       => $category?->category_name ?? 'Uncategorized',
                'product_type_name'   => $si->productType?->type_name ?? 'Unknown Type',
                'sub_type_name'       => $subTypeName,
                'product_name'        => $productName,
                'product_master_name' => $si->productMaster?->product_name ?? null,

                'tag_no'       => $si->tag_no,
                'huid_number'  => $si->huid_number,
                'metal_type'   => $si->metal_type,
                'purity'       => $si->purity,
                'gross_weight' => (float)($si->gross_weight ?? 0),
                'net_weight'   => (float)($si->net_weight   ?? 0),
                'cost_price'   => (float)($si->cost_price   ?? 0),
                'sale_price'   => (float)($si->sale_price   ?? 0),
                'status'       => $si->status ?? 'in_stock',

                'created_date_raw' => $createdRaw,
                'split_date_raw'   => $splitRaw,
                'created_date'     => $createdRaw ? Carbon::parse($createdRaw)->format('d M Y') : null,
                'split_date'       => $splitRaw   ? Carbon::parse($splitRaw)->format('d M Y')   : null,

                'purchase_no' => $bulkPurchase?->purchase_no ?? null,
            ];
        })->values();

        // ════════════════════════════════════════════════════════════════
        // OLD JEWELLERY BAGS
        // ════════════════════════════════════════════════════════════════
        $bagCollection = OldJewelleryBag::orderByDesc('created_at')->get();

        $oldJewelleryBags = $bagCollection->map(function ($bag) {
            $createdRaw = $bag->created_at
                ? Carbon::parse($bag->created_at)->format('Y-m-d') : null;
            $sealedRaw  = $bag->sealed_date
                ? Carbon::parse($bag->sealed_date)->format('Y-m-d') : null;
            $meltedRaw  = $bag->melted_date
                ? Carbon::parse($bag->melted_date)->format('Y-m-d') : null;

            return [
                'id'                 => $bag->id,
                'bag_no'             => $bag->bag_no,
                'bag_label'          => $bag->bag_label,
                'metal_type'         => $bag->metal_type,
                'status'             => $bag->status,
                'item_count'         => (int)($bag->item_count ?? 0),
                'total_gross_weight' => (float)($bag->total_gross_weight ?? 0),
                'total_net_weight'   => (float)($bag->total_net_weight   ?? 0),
                'melted_weight'      => (float)($bag->melted_weight      ?? 0),
                'refined_weight'     => (float)($bag->refined_weight     ?? 0),
                'created_date_raw'   => $createdRaw,
                'sealed_date_raw'    => $sealedRaw,
                'melted_date_raw'    => $meltedRaw,
                'created_date'       => $createdRaw ? Carbon::parse($createdRaw)->format('d M Y') : null,
                'sealed_date'        => $sealedRaw  ? Carbon::parse($sealedRaw)->format('d M Y')  : null,
                'melted_date'        => $meltedRaw  ? Carbon::parse($meltedRaw)->format('d M Y')  : null,
            ];
        })->values();

        // ════════════════════════════════════════════════════════════════
        // OLD JEWELLERY ITEMS
        // ════════════════════════════════════════════════════════════════
        $ojAll = OldJewelleryItem::with(['salesTransaction'])
            ->orderByDesc('created_at')
            ->get();

        $oldJewelleryItems = $ojAll->map(function ($oj) {
            $createdRaw = $oj->created_at
                ? Carbon::parse($oj->created_at)->format('Y-m-d') : null;

            return [
                'id'               => $oj->id,
                'item_no'          => $oj->item_no,
                'description'      => $oj->description,
                'metal_type'       => $oj->metal_type,
                'purity'           => $oj->purity,
                'gross_weight'     => (float)($oj->gross_weight   ?? 0),
                'dust_weight'      => (float)($oj->dust_weight    ?? 0),
                'net_weight'       => (float)($oj->net_weight     ?? 0),
                'exchange_rate'    => (float)($oj->exchange_rate  ?? 0),
                'exchange_value'   => (float)($oj->exchange_value ?? 0),
                'condition'        => $oj->condition,
                'status'           => $oj->status ?? 'received',
                'created_date_raw' => $createdRaw,
                'created_date'     => $createdRaw ? Carbon::parse($createdRaw)->format('d M Y') : null,
                'melting_date'     => $oj->melting_date
                    ? Carbon::parse($oj->melting_date)->format('d M Y') : null,
                'purchase_no'      => $oj->salesTransaction?->transaction_no ?? null,
            ];
        })->values();

        // ════════════════════════════════════════════════════════════════
        // METAL SUMMARY — New Jewellery
        // ════════════════════════════════════════════════════════════════
        $goldNetWt = $stockItems
            ->where('status', 'in_stock')
            ->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold')
            ->sum('net_weight');

        $silverNetWt = $stockItems
            ->where('status', 'in_stock')
            ->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver')
            ->sum('net_weight');

        // ════════════════════════════════════════════════════════════════
        // OJ BALANCE
        // ════════════════════════════════════════════════════════════════
        $bagsStillInShopIds = $bagCollection
            ->whereIn('status', ['open', 'sealed'])
            ->pluck('id')
            ->toArray();

        $inShopBagItemIds = [];
        if (!empty($bagsStillInShopIds)) {
            $inShopBagItemIds = DB::table('old_jewellery_bag_items')
                ->whereIn('bag_id', $bagsStillInShopIds)
                ->pluck('old_jewellery_item_id')
                ->toArray();
        }

        $ojReceivedItems = $ojAll->where('status', 'received');
        $ojInBagItems    = $ojAll->filter(function ($oj) use ($inShopBagItemIds) {
            return $oj->status === 'in_bag'
                && in_array($oj->id, $inShopBagItemIds);
        });

        $ojReceivedWt = (float) $ojReceivedItems->sum('net_weight');
        $ojInBagWt    = (float) $ojInBagItems->sum('net_weight');
        $ojBalanceWt  = $ojReceivedWt + $ojInBagWt;

        $ojReceivedCount = $ojReceivedItems->count();
        $ojInBagCount    = $ojInBagItems->count();
        $ojInBagItemIds  = array_values($inShopBagItemIds);

        // ════════════════════════════════════════════════════════════════
        // ORNAMENT POOL DATA
        // ════════════════════════════════════════════════════════════════
        $ornamentPools = OrnamentPool::with(['entries.purchase', 'usages.supplier'])
            ->orderBy('metal_type')
            ->orderBy('purity')
            ->get();

        $allOrnamentPools = $ornamentPools->map(function ($pool) {
            // Recent entries (last 10)
            $entries = $pool->entries()
                ->with('purchase')
                ->orderByDesc('entry_date')
                ->limit(10)
                ->get()
                ->map(fn($e) => [
                    'id'              => $e->id,
                    'entry_date'      => $e->entry_date ? Carbon::parse($e->entry_date)->format('d M Y') : null,
                    'entry_date_raw'  => $e->entry_date ? Carbon::parse($e->entry_date)->format('Y-m-d') : null,
                    'weight'          => (float)($e->weight ?? 0),
                    'rate_per_gram'   => (float)($e->rate_per_gram ?? 0),
                    'purchase_no'     => $e->purchase?->purchase_no ?? null,
                    'notes'           => $e->notes,
                ]);

            // Recent usages (last 10)
            $usages = $pool->usages()
                ->with('supplier')
                ->orderByDesc('usage_date')
                ->limit(10)
                ->get()
                ->map(fn($u) => [
                    'id'             => $u->id,
                    'usage_date'     => $u->usage_date ? Carbon::parse($u->usage_date)->format('d M Y') : null,
                    'usage_date_raw' => $u->usage_date ? Carbon::parse($u->usage_date)->format('Y-m-d') : null,
                    'weight_used'    => (float)($u->weight_used ?? 0),
                    'rate_per_gram'  => (float)($u->rate_per_gram ?? 0),
                    'supplier_name'  => $u->supplier?->name ?? null,
                    'notes'          => $u->notes,
                ]);

            // All-time entry / usage totals
            $totalAdded = (float) $pool->entries()->sum('weight');
            $totalUsed  = (float) $pool->usages()->sum('weight_used');

            return [
                'id'               => $pool->id,
                'metal_type'       => $pool->metal_type,
                'purity'           => $pool->purity,
                'label'            => $pool->label,
                'color'            => $pool->color,
                'total_weight'     => (float)($pool->total_weight     ?? 0),
                'used_weight'      => (float)($pool->used_weight      ?? 0),
                'available_weight' => (float)($pool->available_weight ?? 0),
                'status'           => $pool->status,
                'notes'            => $pool->notes,
                'total_added'      => $totalAdded,
                'total_used'       => $totalUsed,
                'entries'          => $entries,
                'usages'           => $usages,
                'entry_count'      => $pool->entries()->count(),
                'usage_count'      => $pool->usages()->count(),
            ];
        })->values();

        // Summary totals for pool banner
        $poolSummary = [
            'total_pools'         => $ornamentPools->count(),
            'active_pools'        => $ornamentPools->where('status', 'active')->count(),
            'exhausted_pools'     => $ornamentPools->where('status', 'exhausted')->count(),
            'total_weight_all'    => (float) $ornamentPools->sum('total_weight'),
            'used_weight_all'     => (float) $ornamentPools->sum('used_weight'),
            'available_weight_all'=> (float) $ornamentPools->sum('available_weight'),
        ];

        // ════════════════════════════════════════════════════════════════
        // BUILD METAL SUMMARY
        // ════════════════════════════════════════════════════════════════
        $metalSummary = [
            'gold_net_wt'   => $goldNetWt,
            'silver_net_wt' => $silverNetWt,

            'oj_balance_wt'     => $ojBalanceWt,
            'oj_received_wt'    => $ojReceivedWt,
            'oj_in_bag_wt'      => $ojInBagWt,
            'oj_received_count' => $ojReceivedCount,
            'oj_in_bag_count'   => $ojInBagCount,

            'old_jewellery_net_wt' => $ojReceivedWt,
            'bags_held_net_wt'     => (float) $bagCollection->whereIn('status', ['open','sealed'])->sum('total_net_weight'),
            'bags_held_count'      => $bagCollection->whereIn('status', ['open','sealed'])->count(),
            'bags_melting_wt'      => (float) $bagCollection->whereIn('status', ['sent_for_melting'])->sum('total_net_weight'),
            'bags_melted_wt'       => (float) $bagCollection->where('status', 'melted')->sum('melted_weight'),
            'bags_melted_orig_wt'  => (float) $bagCollection->where('status', 'melted')->sum('total_net_weight'),
            'bags_refined_wt'      => (float) $bagCollection->whereIn('status', ['sent_for_refining','refined','mfg_challan_sent','ornament_received','completed'])->sum('refined_weight'),
            'bags_refined_orig_wt' => (float) $bagCollection->whereIn('status', ['sent_for_refining','refined','mfg_challan_sent','ornament_received','completed'])->sum('total_net_weight'),

            'oj_total_original_wt'  => $ojBalanceWt,
            'oj_total_remaining_wt' => $ojBalanceWt,
            'oj_melt_loss_wt'       => 0,
            'oj_melt_loss_pct'      => 0,
        ];

        return view('product-items.index', compact(
            'allStockItems',
            'oldJewelleryItems',
            'oldJewelleryBags',
            'metalSummary',
            'ojInBagItemIds',
            'allOrnamentPools',   // ← NEW
            'poolSummary'         // ← NEW
        ));
    }

    public function show(Request $request, ProductType $productType)
    {
        $stockItems = StockItem::with([
                'purchaseSplit.bulkPurchase',
                'productCategory',
                'productMaster',
                'createdBy',
                'productSubType',
            ])
            ->where('product_type_id', $productType->id)
            ->orderByDesc('created_at')
            ->get();

        $purchaseSplits = PurchaseSplit::with([
                'bulkPurchase', 'bulkPurchaseItem', 'stockItem',
                'productMaster', 'createdBy', 'productSubType',
            ])
            ->where('product_type_id', $productType->id)
            ->orderByDesc('split_date')
            ->get();

        $inStockItems  = $stockItems->where('status', 'in_stock');
        $soldItems     = $stockItems->where('status', 'sold');
        $returnedItems = $stockItems->where('status', 'returned');

        $summary = [
            'total_pieces'       => $stockItems->count(),
            'in_stock'           => $inStockItems->count(),
            'sold'               => $soldItems->count(),
            'returned'           => $returnedItems->count(),
            'total_gross_weight' => $stockItems->sum('gross_weight'),
            'total_net_weight'   => $stockItems->sum('net_weight'),
            'instock_gross_wt'   => $inStockItems->sum('gross_weight'),
            'instock_net_wt'     => $inStockItems->sum('net_weight'),
            'sold_gross_wt'      => $soldItems->sum('gross_weight'),
            'total_sale_value'   => $inStockItems->sum('sale_price'),
            'total_cost_value'   => $stockItems->sum('cost_price'),
            'sold_sale_value'    => $soldItems->sum('sale_price'),
        ];

        return view('product-items.show', compact(
            'productType', 'stockItems', 'purchaseSplits', 'summary'
        ));
    }

    public function stockItemDetail(StockItem $stockItem)
    {
        $stockItem->load([
            'purchaseSplit.bulkPurchase',
            'productType', 'productCategory', 'productMaster', 'createdBy',
        ]);
        return response()->json(['status' => 'success', 'data' => $stockItem]);
    }

    public function productMasterDetail(int $pmId)
    {
        $items = StockItem::with(['purchaseSplit.bulkPurchase', 'productSubType'])
            ->where('product_master_id', $pmId)
            ->orderByDesc('created_at')
            ->get();

        $inStock = $items->where('status', 'in_stock');
        $sold    = $items->where('status', 'sold');

        $data = [
            'total'              => $items->count(),
            'in_stock'           => $inStock->count(),
            'sold'               => $sold->count(),
            'total_gross_wt'     => $items->sum('gross_weight'),
            'total_net_wt'       => $items->sum('net_weight'),
            'instock_gross_wt'   => $inStock->sum('gross_weight'),
            'instock_net_wt'     => $inStock->sum('net_weight'),
            'sold_gross_wt'      => $sold->sum('gross_weight'),
            'instock_sale_value' => $inStock->sum('sale_price'),
            'sold_sale_value'    => $sold->sum('sale_price'),
            'total_cost_value'   => $items->sum('cost_price'),
            'items'              => $items->map(fn($si) => [
                'tag_no'        => $si->tag_no,
                'metal_type'    => $si->metal_type,
                'purity'        => $si->purity,
                'gross_weight'  => $si->gross_weight,
                'net_weight'    => $si->net_weight,
                'huid_number'   => $si->huid_number,
                'cost_price'    => $si->cost_price,
                'sale_price'    => $si->sale_price,
                'status'        => $si->status,
                'sub_type_name' => $si->productSubType?->sub_type_name
                                ?? $si->purchaseSplit?->productSubType?->sub_type_name,
                'purchase_no'   => $si->purchaseSplit?->bulkPurchase?->purchase_no ?? null,
                'split_date'    => $si->purchaseSplit?->split_date
                    ? Carbon::parse($si->purchaseSplit->split_date)->format('d M Y') : null,
            ])->values(),
        ];

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function chartData(ProductType $productType)
    {
        $items = StockItem::where('product_type_id', $productType->id)
            ->selectRaw("DATE_FORMAT(created_at,'%Y-%m') as month, COUNT(*) as pieces, SUM(net_weight) as weight, status")
            ->groupBy('month', 'status')
            ->orderBy('month')
            ->get();

        return response()->json(['status' => 'success', 'data' => $items]);
    }

    public function printReport(Request $request)
    {
        // ── Stock Items
        $stockItems = StockItem::with([
                'productType.productCategory',
                'productCategory',
                'productSubType',
                'productMaster',
                'purchaseSplit.bulkPurchase',
                'purchaseSplit.productSubType',
            ])
            ->orderByDesc('created_at')
            ->get();
 
        $allStockItems = $stockItems->map(function ($si) {
            $purchaseSplit = $si->purchaseSplit;
            $bulkPurchase  = $purchaseSplit?->bulkPurchase;
            $category = $si->productType?->productCategory ?? null;
 
            $subTypeName = $si->productSubType?->sub_type_name
                        ?? $purchaseSplit?->productSubType?->sub_type_name
                        ?? null;
 
            $productName = $si->productMaster?->product_name
                        ?? $si->product_name
                        ?? $si->productType?->type_name
                        ?? '—';
 
            $createdRaw = $si->created_at
                ? Carbon::parse($si->created_at)->format('Y-m-d') : null;
 
            return [
                'id'                  => $si->id,
                'category_id'         => $si->product_category_id ?? $category?->id,
                'product_type_id'     => $si->product_type_id,
                'sub_type_id'         => $si->product_sub_type_id,
                'product_master_id'   => $si->product_master_id,
                'category_name'       => $category?->category_name ?? 'Uncategorized',
                'product_type_name'   => $si->productType?->type_name ?? 'Unknown Type',
                'sub_type_name'       => $subTypeName,
                'product_name'        => $productName,
                'product_master_name' => $si->productMaster?->product_name ?? null,
                'tag_no'              => $si->tag_no,
                'huid_number'         => $si->huid_number,
                'metal_type'          => $si->metal_type,
                'purity'              => $si->purity,
                'gross_weight'        => (float)($si->gross_weight ?? 0),
                'net_weight'          => (float)($si->net_weight   ?? 0),
                'cost_price'          => (float)($si->cost_price   ?? 0),
                'sale_price'          => (float)($si->sale_price   ?? 0),
                'status'              => $si->status ?? 'in_stock',
                'created_date_raw'    => $createdRaw,
                'purchase_no'         => $bulkPurchase?->purchase_no ?? null,
            ];
        })->values();
 
        // ── Old Jewellery Items
        $ojAll = OldJewelleryItem::with(['salesTransaction'])
            ->orderByDesc('created_at')
            ->get();
 
        $oldJewelleryItems = $ojAll->map(function ($oj) {
            $createdRaw = $oj->created_at
                ? Carbon::parse($oj->created_at)->format('Y-m-d') : null;
            return [
                'id'               => $oj->id,
                'item_no'          => $oj->item_no,
                'description'      => $oj->description,
                'metal_type'       => $oj->metal_type,
                'purity'           => $oj->purity,
                'gross_weight'     => (float)($oj->gross_weight   ?? 0),
                'net_weight'       => (float)($oj->net_weight     ?? 0),
                'exchange_value'   => (float)($oj->exchange_value ?? 0),
                'status'           => $oj->status ?? 'received',
                'created_date_raw' => $createdRaw,
            ];
        })->values();
 
        // ── Old Jewellery Bags
        $oldJewelleryBags = OldJewelleryBag::orderByDesc('created_at')->get()->map(function ($bag) {
            return [
                'id'                 => $bag->id,
                'bag_no'             => $bag->bag_no,
                'status'             => $bag->status,
                'total_gross_weight' => (float)($bag->total_gross_weight ?? 0),
                'total_net_weight'   => (float)($bag->total_net_weight   ?? 0),
            ];
        })->values();
 
        // ── Shop Info (from config or env)
        $shopName    = config('app.shop_name',    env('SHOP_NAME',    'MSK Thangamaligai'));
        $shopAddress = config('app.shop_address', env('SHOP_ADDRESS', '59, Nagaikadai Bazhar, Vivekanandhar Salai, Ramanathapuram 623501'));
        $shopPhone   = config('app.shop_phone',   env('SHOP_PHONE',   ''));
        $shopGst     = config('app.shop_gst',     env('SHOP_GST',     ''));
 
        return view('product-items.print-report', compact(
            'allStockItems',
            'oldJewelleryItems',
            'oldJewelleryBags',
            'shopName',
            'shopAddress',
            'shopPhone',
            'shopGst'
        ));
    }

   private function buildExportData(Request $request): array
{
    $from = $request->get('from'); // Y-m-d e.g. 2026-04-01
    $to   = $request->get('to');   // Y-m-d e.g. 2026-04-03
 
    // ── Load all stock items ──────────────────────────────────────
    $allStock = StockItem::with([
            'productType.productCategory',
            'productCategory',
            'productSubType',
            'productMaster',
            'purchaseSplit.bulkPurchase',
        ])
        ->orderByDesc('created_at')
        ->get();
 
    // ── Date helpers ──────────────────────────────────────────────
    // Opening stock: items that were ALREADY in the shop BEFORE the period starts.
    // These are items created before $from, regardless of current status,
    // because even a sold item was part of opening stock.
    $isOpening = function($item) use ($from) {
        if (!$from) return false;
        return Carbon::parse($item->created_at)->format('Y-m-d') < $from;
    };
 
    // Receipt: new items added WITHIN the date range
    $isReceipt = function($item) use ($from, $to) {
        $d = Carbon::parse($item->created_at)->format('Y-m-d');
        if ($from && $d < $from) return false;
        if ($to   && $d > $to)   return false;
        return true;
    };
 
    // Issued: items sold that were added WITHIN the date range
    // (opening stock items that got sold show up in closing stock reduction)
    $isIssued = function($item) use ($from, $to) {
        if ($item->status !== 'sold') return false;
        $d = Carbon::parse($item->created_at)->format('Y-m-d');
        if ($from && $d < $from) return false;
        if ($to   && $d > $to)   return false;
        return true;
    };
 
    // ── Split by metal ────────────────────────────────────────────
    $goldAll   = $allStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold');
    $silverAll = $allStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver');
 
    // ── Aggregate totals ──────────────────────────────────────────
    $goldOpening   = $from ? $goldAll->filter($isOpening)   : collect();
    $silverOpening = $from ? $silverAll->filter($isOpening) : collect();
    $goldReceipt   = ($from || $to) ? $goldAll->filter($isReceipt)   : collect();
    $silverReceipt = ($from || $to) ? $silverAll->filter($isReceipt) : collect();
    $goldIssued    = ($from || $to) ? $goldAll->filter($isIssued)    : collect();
    $silverIssued  = ($from || $to) ? $silverAll->filter($isIssued)  : collect();
 
    // ── Build per-category breakdown rows ─────────────────────────
    // NOTE: We pass closures by reference using 'use' so they work inside the closure
    $buildRows = function ($metalItems) use ($isOpening, $isReceipt, $isIssued, $from, $to) {
        return $metalItems
            ->groupBy(function ($i) {
                $cat = $i->productType?->productCategory?->category_name
                    ?? $i->productCategory?->category_name
                    ?? 'Jewellery';
                $pur = $i->purity ?? '';
                return $cat . '|||' . $pur;
            })
            ->map(function ($items, $key) use ($isOpening, $isReceipt, $isIssued) {
                [$catName, $purity] = array_pad(explode('|||', $key, 2), 2, '');
 
                // Opening = items in this group created before $from
                $openItems    = $items->filter($isOpening);
                $receiptItems = $items->filter($isReceipt);
                $issuedItems  = $items->filter($isIssued);
 
                $openWt    = (float) $openItems->sum('gross_weight');
                $receiptWt = (float) $receiptItems->sum('gross_weight');
                $issuedWt  = (float) $issuedItems->sum('gross_weight');
                $closeWt   = $openWt + $receiptWt - $issuedWt;
 
                return [
                    'label'      => $catName . ($purity ? ' (' . strtoupper($purity) . ')' : ''),
                    'count'      => $items->count(),
                    'open_pcs'   => $openItems->count(),
                    'open_wt'    => round($openWt, 3),
                    'receipt_wt' => round($receiptWt, 3),
                    'issue_wt'   => round($issuedWt, 3),
                    'close_wt'   => round(max(0, $closeWt), 3),
                    'close_pcs'  => max(0, $openItems->count() + $receiptItems->count() - $issuedItems->count()),
                ];
            })
            ->sortBy('label')
            ->values();
    };
 
    // ── Ornament Pool ─────────────────────────────────────────────
    $ornamentPools = OrnamentPool::all();
    $poolRows = $ornamentPools->map(function ($pool) use ($from, $to) {
        $openWt = 0;
        if ($from) {
            $totalAdded = (float) $pool->entries()->whereDate('entry_date', '<', $from)->sum('weight');
            $totalUsed  = (float) $pool->usages()->whereDate('usage_date',  '<', $from)->sum('weight_used');
            $openWt = max(0, $totalAdded - $totalUsed);
        }
        $receiptWt = (float) $pool->entries()
            ->when($from, fn($q) => $q->whereDate('entry_date', '>=', $from))
            ->when($to,   fn($q) => $q->whereDate('entry_date', '<=', $to))
            ->sum('weight');
        $issueWt = (float) $pool->usages()
            ->when($from, fn($q) => $q->whereDate('usage_date', '>=', $from))
            ->when($to,   fn($q) => $q->whereDate('usage_date', '<=', $to))
            ->sum('weight_used');
        return [
            'label'      => $pool->label ?? ($pool->metal_type . ' ' . ($pool->purity ?? '') . ' Pool'),
            'open_wt'    => round($openWt, 3),
            'receipt_wt' => round($receiptWt, 3),
            'issue_wt'   => round($issueWt, 3),
            'close_wt'   => round((float) $pool->available_weight, 3),
        ];
    })->values();
 
    // ── Old Jewellery ─────────────────────────────────────────────
    $ojAll = OldJewelleryItem::orderByDesc('created_at')->get();
 
    $ojInPeriod = $ojAll->filter(function ($oj) use ($from, $to) {
        $d = $oj->created_at ? Carbon::parse($oj->created_at)->format('Y-m-d') : null;
        if (!$d) return false;
        if ($from && $d < $from) return false;
        if ($to   && $d > $to)   return false;
        return true;
    });
 
    $ojOpeningItems = $from ? $ojAll->filter(function ($oj) use ($from) {
        $d = $oj->created_at ? Carbon::parse($oj->created_at)->format('Y-m-d') : null;
        return $d && $d < $from && in_array($oj->status, ['received', 'in_bag']);
    }) : collect();
 
    $ojRows = [
        [
            'label'      => 'Old Gold Jewellery',
            'open_wt'    => round($ojOpeningItems->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold')->sum('net_weight'), 3),
            'receipt_wt' => round($ojInPeriod->filter(fn($i)    => strtolower($i->metal_type ?? '') === 'gold')->sum('net_weight'), 3),
            'issue_wt'   => 0,
            'close_wt'   => round($ojAll->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold' && in_array($i->status, ['received','in_bag']))->sum('net_weight'), 3),
        ],
        [
            'label'      => 'Old Silver Jewellery',
            'open_wt'    => round($ojOpeningItems->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver')->sum('net_weight'), 3),
            'receipt_wt' => round($ojInPeriod->filter(fn($i)    => strtolower($i->metal_type ?? '') === 'silver')->sum('net_weight'), 3),
            'issue_wt'   => 0,
            'close_wt'   => round($ojAll->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver' && in_array($i->status, ['received','in_bag']))->sum('net_weight'), 3),
        ],
    ];
 
    // ── Summary totals ────────────────────────────────────────────
    $gOpenWt = round((float) $goldOpening->sum('gross_weight'), 3);
    $gRecWt  = round((float) $goldReceipt->sum('gross_weight'), 3);
    $gIssWt  = round((float) $goldIssued->sum('gross_weight'),  3);
 
    $sOpenWt = round((float) $silverOpening->sum('gross_weight'), 3);
    $sRecWt  = round((float) $silverReceipt->sum('gross_weight'), 3);
    $sIssWt  = round((float) $silverIssued->sum('gross_weight'),  3);
 
    $goldTotal = [
        'open_pcs'   => $goldOpening->count(),
        'open_wt'    => $gOpenWt,
        'receipt_wt' => $gRecWt,
        'issue_wt'   => $gIssWt,
        'close_wt'   => round(max(0, $gOpenWt + $gRecWt - $gIssWt), 3),
        'close_pcs'  => max(0, $goldOpening->count() + $goldReceipt->count() - $goldIssued->count()),
    ];
    $silverTotal = [
        'open_pcs'   => $silverOpening->count(),
        'open_wt'    => $sOpenWt,
        'receipt_wt' => $sRecWt,
        'issue_wt'   => $sIssWt,
        'close_wt'   => round(max(0, $sOpenWt + $sRecWt - $sIssWt), 3),
        'close_pcs'  => max(0, $silverOpening->count() + $silverReceipt->count() - $silverIssued->count()),
    ];
 
    return [
        'from'               => $from,
        'to'                 => $to,
        'goldCategoryRows'   => $buildRows($goldAll),
        'silverCategoryRows' => $buildRows($silverAll),
        'goldTotal'          => $goldTotal,
        'silverTotal'        => $silverTotal,
        'poolRows'           => $poolRows,
        'ojRows'             => $ojRows,
        'shopName'           => config('app.shop_name',    env('SHOP_NAME',    'MSK Thangamaligai')),
        'shopAddress'        => config('app.shop_address', env('SHOP_ADDRESS', '59, Nagaikadai Bazhar, Vivekanandhar Salai, Ramanathapuram 623501')),
    ];
}
 
public function exportExcel(Request $request)
{
    $data     = $this->buildExportData($request);
    $filename = 'stock-weight-report-' . ($data['from'] ?? now()->format('Y-m-d')) . '.xls';
    $html     = view('product-items.export-excel', $data)->render();
 
    return response($html)
        ->header('Content-Type',        'application/vnd.ms-excel; charset=UTF-8')
        ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
        ->header('Pragma',              'no-cache')
        ->header('Expires',             '0');
}
 
public function exportPdf(Request $request)
{
    $data = $this->buildExportData($request);
    return view('product-items.export-pdf', $data);
}


public function exportTagwiseExcel(Request $request)
{
    $from  = $request->get('from');
    $to    = $request->get('to');
    $metal = strtolower($request->get('metal', 'all')); // gold | silver | all

    // ── Load stock items with relationships ──
    $query = StockItem::with([
        'productType.productCategory',
        'productCategory',
        'productSubType',
        'productMaster',
        'purchaseSplit.bulkPurchase',
        'purchaseSplit.productSubType',
    ])->orderBy('tag_no');

    // Filter by metal
    if (in_array($metal, ['gold', 'silver'])) {
        $query->whereRaw('LOWER(metal_type) = ?', [$metal]);
    }

    $stockItems = $query->get();

    // ── Date filter ──
    $filtered = $stockItems->filter(function ($si) use ($from, $to) {
        $d = $si->created_at ? Carbon::parse($si->created_at)->format('Y-m-d') : null;
        if (!$d) return false;
        if ($from && $d < $from) return false;
        if ($to   && $d > $to)   return false;
        return true;
    });

    // ── Map items ──
    $rows = $filtered->map(function ($si) {
        $purchaseSplit = $si->purchaseSplit;
        $bulkPurchase  = $purchaseSplit?->bulkPurchase;

        $category = $si->productCategory
            ?? $si->productType?->productCategory
            ?? null;

        $subTypeName = $si->productSubType?->sub_type_name
                    ?? $purchaseSplit?->productSubType?->sub_type_name
                    ?? '—';

        $productName = $si->productMaster?->product_name
                    ?? $si->product_name
                    ?? $si->productType?->type_name
                    ?? '—';

        $splitRaw = $purchaseSplit?->split_date
            ? Carbon::parse($purchaseSplit->split_date)->format('Y-m-d') : null;

        return [
            'tag_no'         => $si->tag_no          ?? '—',
            'huid_number'    => $si->huid_number      ?? '—',
            'product_name'   => $productName,
            'category_name'  => $category?->category_name ?? 'Uncategorized',
            'product_type'   => $si->productType?->type_name ?? '—',
            'sub_type'       => $subTypeName,
            'metal_type'     => ucfirst($si->metal_type ?? '—'),
            'purity'         => $si->purity           ?? '—',
            'gross_weight'   => (float)($si->gross_weight ?? 0),
            'net_weight'     => (float)($si->net_weight   ?? 0),
            'status'         => ucfirst(str_replace('_', ' ', $si->status ?? 'in_stock')),
            'purchase_no'    => $bulkPurchase?->purchase_no ?? '—',
            'split_date'     => $splitRaw
                ? Carbon::parse($splitRaw)->format('d-M-Y') : '—',
            'created_date'   => $si->created_at
                ? Carbon::parse($si->created_at)->format('d-M-Y') : '—',
        ];
    })->values();

    // ── Totals ──
    $totals = [
        'total'         => $rows->count(),
        'in_stock'      => $rows->filter(fn($r) => strtolower($r['status']) === 'in stock')->count(),
        'sold'          => $rows->filter(fn($r) => strtolower($r['status']) === 'sold')->count(),
        'gross_weight'  => round($rows->sum('gross_weight'), 3),
        'net_weight'    => round($rows->sum('net_weight'),   3),
    ];

    $metalLabel = $metal === 'all' ? 'All Metals' : ucfirst($metal);
    $shopName    = config('app.shop_name',    env('SHOP_NAME',    'MSK Thangamaligai'));
    $shopAddress = config('app.shop_address', env('SHOP_ADDRESS', ''));

    $filename = 'tag-wise-stock-' . $metal . '-'
        . ($from ?? now()->format('Y-m-d')) . '.xls';

    $html = view('product-items.export-tagwise-excel', compact(
        'rows', 'totals', 'from', 'to', 'metalLabel', 'shopName', 'shopAddress'
    ))->render();

    return response($html)
        ->header('Content-Type',        'application/vnd.ms-excel; charset=UTF-8')
        ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
        ->header('Pragma',              'no-cache')
        ->header('Expires',             '0');
}

public function exportTabExcelold(Request $request)
{
    $tab      = $request->get('tab', 'master');
    $from     = $request->get('from');
    $to       = $request->get('to');
    $status   = $request->get('status', 'all');
    $metal    = $request->get('metal', 'all');
    $dateType = $request->get('date_type', 'created'); // NEW: match frontend toggle

    $query = StockItem::with([
        'productType.productCategory',
        'productCategory',
        'productSubType',
        'productMaster',
        'purchaseSplit.bulkPurchase',
        'purchaseSplit.productSubType',
    ])->orderByDesc('created_at');

    $items = $query->get()->filter(function ($si) use ($from, $to, $status, $metal, $dateType) {

        // Pick the right date field based on dateType
        if ($dateType === 'split') {
            $d = $si->purchaseSplit?->split_date
                ? Carbon::parse($si->purchaseSplit->split_date)->format('Y-m-d')
                : null;
        } else {
            $d = $si->created_at
                ? Carbon::parse($si->created_at)->format('Y-m-d')
                : null;
        }

        // If a date filter is active but this item has no date, EXCLUDE it
        if (($from || $to) && !$d) return false;

        if ($from && $d < $from) return false;
        if ($to   && $d > $to)   return false;

        if ($status !== 'all' && ($si->status ?? 'in_stock') !== $status) return false;
        if ($metal  !== 'all' && strtolower($si->metal_type ?? '') !== strtolower($metal)) return false;

        return true;
    })->map(function ($si) {
        $purchaseSplit = $si->purchaseSplit;
        $bulkPurchase  = $purchaseSplit?->bulkPurchase;
        $category      = $si->productCategory ?? $si->productType?->productCategory ?? null;
        $subTypeName   = $si->productSubType?->sub_type_name
                      ?? $purchaseSplit?->productSubType?->sub_type_name ?? null;
        $productName   = $si->productMaster?->product_name
                      ?? $si->product_name ?? $si->productType?->type_name ?? '—';

        return [
            'category_id'         => $si->product_category_id ?? $category?->id,
            'product_type_id'     => $si->product_type_id,
            'sub_type_id'         => $si->product_sub_type_id,
            'product_master_id'   => $si->product_master_id,
            'category_name'       => $category?->category_name ?? 'Uncategorized',
            'product_type_name'   => $si->productType?->type_name ?? 'Unknown Type',
            'sub_type_name'       => $subTypeName ?? 'No Sub Type',
            'product_name'        => $productName,
            'product_master_name' => $si->productMaster?->product_name ?? $productName,
            'metal_type'          => $si->metal_type,
            'purity'              => $si->purity,
            'gross_weight'        => (float)($si->gross_weight ?? 0),
            'net_weight'          => (float)($si->net_weight   ?? 0),
            'status'              => $si->status ?? 'in_stock',
            'tag_no'              => $si->tag_no,
            'huid_number'         => $si->huid_number,
            'purchase_no'         => $bulkPurchase?->purchase_no ?? null,
        ];
    })->values();

    // Group based on tab
    $grouped = match($tab) {
        'category' => $items->groupBy('category_name'),
        'type'     => $items->groupBy('product_type_name'),
        'subtype'  => $items->groupBy('sub_type_name'),
        default    => $items->groupBy(fn($i) =>
            ($i['product_master_name'] ?: $i['product_name'] ?: 'Unnamed')
        ),
    };

    $tabLabels = [
        'master'   => 'By Product',
        'category' => 'By Category',
        'type'     => 'By Product Type',
        'subtype'  => 'By Sub Type',
    ];

    $shopName    = config('app.shop_name',    env('SHOP_NAME',    'MSK Thangamaligai'));
    $shopAddress = config('app.shop_address', env('SHOP_ADDRESS', ''));
    $tabLabel    = $tabLabels[$tab] ?? ucfirst($tab);
    $filename    = 'stock-' . $tab . '-' . ($from ?? now()->format('Y-m-d')) . '.xls';

    $html = view('product-items.export-tab-excel', compact(
        'grouped', 'tab', 'tabLabel', 'from', 'to',
        'status', 'shopName', 'shopAddress', 'items'
    ))->render();

    return response($html)
        ->header('Content-Type',        'application/vnd.ms-excel; charset=UTF-8')
        ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
        ->header('Pragma',              'no-cache')
        ->header('Expires',             '0');
}


public function exportTabExcel(Request $request)
{
    $tab      = $request->get('tab', 'master');
    $from     = $request->get('from');
    $to       = $request->get('to');
    $status   = $request->get('status', 'all');
    $metal    = $request->get('metal', 'all');
    $dateType = $request->get('date_type', 'created');

    $query = StockItem::with([
        'productType.productCategory',
        'productCategory',
        'productSubType',
        'productMaster',
        'purchaseSplit.bulkPurchase',
        'purchaseSplit.productSubType',
    ])->orderByDesc('created_at');

    $items = $query->get()->filter(function ($si) use ($from, $to, $status, $metal, $dateType) {

        if ($dateType === 'split') {
            $d = $si->purchaseSplit?->split_date
                ? Carbon::parse($si->purchaseSplit->split_date)->format('Y-m-d') : null;
        } else {
            $d = $si->created_at
                ? Carbon::parse($si->created_at)->format('Y-m-d') : null;
        }

        if (($from || $to) && !$d) return false;
        if ($from && $d < $from) return false;
        if ($to   && $d > $to)   return false;
        if ($status !== 'all' && ($si->status ?? 'in_stock') !== $status) return false;
        if ($metal  !== 'all' && strtolower($si->metal_type ?? '') !== strtolower($metal)) return false;

        return true;

    })->map(function ($si) use ($dateType) {
        $purchaseSplit = $si->purchaseSplit;
        $bulkPurchase  = $purchaseSplit?->bulkPurchase;
        $category      = $si->productCategory ?? $si->productType?->productCategory ?? null;
        $subTypeName   = $si->productSubType?->sub_type_name
                      ?? $purchaseSplit?->productSubType?->sub_type_name ?? null;
        $productName   = $si->productMaster?->product_name
                      ?? $si->product_name ?? $si->productType?->type_name ?? '—';

        $splitRaw = $purchaseSplit?->split_date
            ? Carbon::parse($purchaseSplit->split_date)->format('Y-m-d') : null;
        $createdRaw = $si->created_at
            ? Carbon::parse($si->created_at)->format('Y-m-d') : null;

        return [
            'category_id'         => $si->product_category_id ?? $category?->id,
            'product_type_id'     => $si->product_type_id,
            'sub_type_id'         => $si->product_sub_type_id,
            'product_master_id'   => $si->product_master_id,
            'category_name'       => $category?->category_name ?? 'Uncategorized',
            'product_type_name'   => $si->productType?->type_name ?? 'Unknown Type',
            'sub_type_name'       => $subTypeName ?? '—',
            'product_name'        => $productName,
            'product_master_name' => $si->productMaster?->product_name ?? $productName,
            'metal_type'          => $si->metal_type,
            'purity'              => $si->purity,
            'gross_weight'        => (float)($si->gross_weight ?? 0),
            'net_weight'          => (float)($si->net_weight   ?? 0),
            'status'              => $si->status ?? 'in_stock',
            'tag_no'              => $si->tag_no,
            'huid_number'         => $si->huid_number ?? '—',
            'purchase_no'         => $bulkPurchase?->purchase_no ?? '—',
            'split_date'          => $splitRaw ? Carbon::parse($splitRaw)->format('d-M-Y') : '—',
            'created_date'        => $createdRaw ? Carbon::parse($createdRaw)->format('d-M-Y') : '—',
        ];
    })->values();

    // ── Master tab: flat tag-wise rows sorted by product name then tag
    // ── Other tabs: grouped summary rows
    if ($tab === 'master') {
        $grouped = $items->sortBy([
            ['product_master_name', 'asc'],
            ['tag_no', 'asc'],
        ])->groupBy(fn($i) => $i['product_master_name'] ?: $i['product_name'] ?: 'Unnamed');
    } else {
        $grouped = match($tab) {
            'category' => $items->groupBy('category_name'),
            'type'     => $items->groupBy('product_type_name'),
            'subtype'  => $items->groupBy('sub_type_name'),
            default    => $items->groupBy(fn($i) => $i['product_master_name'] ?: 'Unnamed'),
        };
    }

    $tabLabels = [
        'master'   => 'By Product (Tag-wise)',
        'category' => 'By Category',
        'type'     => 'By Product Type',
        'subtype'  => 'By Sub Type',
    ];

    $shopName    = config('app.shop_name',    env('SHOP_NAME',    'MSK Thangamaligai'));
    $shopAddress = config('app.shop_address', env('SHOP_ADDRESS', ''));
    $tabLabel    = $tabLabels[$tab] ?? ucfirst($tab);
    $filename    = 'stock-' . $tab . '-' . ($from ?? now()->format('Y-m-d')) . '.xls';

    $html = view('product-items.export-tab-excel', compact(
        'grouped', 'tab', 'tabLabel', 'from', 'to',
        'status', 'shopName', 'shopAddress', 'items'
    ))->render();

    return response($html)
        ->header('Content-Type',        'application/vnd.ms-excel; charset=UTF-8')
        ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
        ->header('Pragma',              'no-cache')
        ->header('Expires',             '0');
}


}