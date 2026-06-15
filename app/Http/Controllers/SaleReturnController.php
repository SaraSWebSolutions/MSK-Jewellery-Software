<?php
// app/Http/Controllers/SaleReturnController.php
namespace App\Http\Controllers;

use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\SalesTransaction;
use App\Models\StockItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleReturnController extends Controller
{
    // ── INDEX ──────────────────────────────────────────────────────────────
    public function index()
    {
        $returns        = SaleReturn::with(['sale', 'customer', 'items'])->ordered()->get();
        $totalReturns   = $returns->count();
        $totalRefunded  = $returns->where('status', 'completed')->sum('net_refund_amount');
        $todayReturns   = $returns->filter(fn($r) => $r->return_date->isToday())->count();
        $todayRefunded  = $returns->filter(fn($r) => $r->return_date->isToday() && $r->status === 'completed')->sum('net_refund_amount');

        return view('sales.returns.index', compact(
            'returns', 'totalReturns', 'totalRefunded', 'todayReturns', 'todayRefunded'
        ));
    }

    // ── CREATE ─────────────────────────────────────────────────────────────
    public function createold(SalesTransaction $sale)
    {
        if ($sale->status === 'cancelled') {
            return redirect()->route('sales.show', $sale)
                ->with('error', 'Cannot create return for a cancelled sale.');
        }

       $sale->load(['customer', 'items.stockItem', 'items.productMaster']);  // ✅

        // Items not already fully returned
        $returnedItemIds = SaleReturnItem::whereHas('saleReturn', fn($q) => $q->where('status', 'completed'))
            ->pluck('sale_item_id')->toArray();

        $returnableItems = $sale->items->filter(fn($item) => !in_array($item->id, $returnedItemIds));

        $dailyRatesJson = \App\Models\DailyRate::where('status', 'active')
    ->whereDate('effective_date', '<=', today())
    ->orderByDesc('effective_date')
    ->get()
    ->unique('metal')
    ->map(fn($r) => [
        'metal'    => $r->metal,
        'purity'   => $r->purity,
        'rate'     => (float) $r->rate,
        'rate_per' => $r->rate_per,
    ])->values();

$salesPersons = \App\Models\User::orderBy('name')->get();

return view('sales.returns.create', compact('sale', 'returnableItems', 'dailyRatesJson', 'salesPersons'));
    }

    public function create(SalesTransaction $sale)
{
    if ($sale->status === 'cancelled') {
        return redirect()->route('sales.show', $sale)
            ->with('error', 'Cannot create return for a cancelled sale.');
    }

    $sale->load(['customer', 'items.stockItem', 'items.productMaster']);

    // Items not already fully returned
    $returnedItemIds = SaleReturnItem::whereHas('saleReturn', fn($q) => $q->where('status', 'completed'))
        ->pluck('sale_item_id')->toArray();

    $returnableItems = $sale->items->filter(fn($item) => !in_array($item->id, $returnedItemIds));

    // ── Calculate gross total from returnable items ──
    $saleGrossTotal = 0;
    foreach ($returnableItems as $item) {
        $base      = (float)$item->unit_price + (float)$item->making_charge;
        $afterDisc = max(0, $base - (float)$item->discount);
        $tax       = $afterDisc * ((float)$item->cgst_rate + (float)$item->sgst_rate) / 100;
        $saleGrossTotal += round($afterDisc + $tax, 2);
    }

    // ✅ Get old jewellery exchange total from OldJewelleryItem table
    $oldJewelleryExchange = (float) \App\Models\OldJewelleryItem::where('sales_transaction_id', $sale->id)
        ->whereIn('status', ['received', 'in_store', 'melted', 'completed'])
        ->sum('exchange_value');

    $dailyRatesJson = \App\Models\DailyRate::where('status', 'active')
        ->whereDate('effective_date', '<=', today())
        ->orderByDesc('effective_date')
        ->get()
        ->unique('metal')
        ->map(fn($r) => [
            'metal'    => $r->metal,
            'purity'   => $r->purity,
            'rate'     => (float) $r->rate,
            'rate_per' => $r->rate_per,
        ])->values();

    $salesPersons = \App\Models\User::orderBy('name')->get();

    return view('sales.returns.create', compact(
        'sale',
        'returnableItems',
        'dailyRatesJson',
        'salesPersons',
        'oldJewelleryExchange',  // ✅
        'saleGrossTotal'         // ✅
    ));
}

    // ── STORE ──────────────────────────────────────────────────────────────
    public function store(Request $request)
    {

  
        $request->validate([
            'sales_transaction_id' => 'required|exists:sales_transactions,id',
            'return_date'          => 'required|date',
            'refund_method'        => 'required|in:cash,card,gpay,store_credit,exchange',
            'reason'               => 'nullable|string',
            'restocking_fee'       => 'nullable|numeric|min:0',
            'notes'                => 'nullable|string',
            'card_last4'           => 'nullable|string|max:10',
            'card_txn_id'          => 'nullable|string|max:100',
            'upi_txn_id'           => 'nullable|string|max:100',
            'upi_id'               => 'nullable|string|max:100',
            'items'                => 'required|array|min:1',
            'items.*.sale_item_id' => 'required|exists:sale_items,id',
            'items.*.restock'      => 'nullable|boolean',
        ]);

        $saleReturn = DB::transaction(function () use ($request) {
            $subtotal    = 0;
            $totalCgst   = 0;
            $totalSgst   = 0;
            $calcItems   = [];

            foreach ($request->items as $item) {
                // Load the original sale item for amounts
                $orig      = \App\Models\SaleItem::findOrFail($item['sale_item_id']);
                $base      = (float) $orig->unit_price + (float) $orig->making_charge;
                $disc      = (float) $orig->discount;
                $afterDisc = max(0, $base - $disc);
                $cgstAmt   = round($afterDisc * (float)$orig->cgst_rate / 100, 2);
                $sgstAmt   = round($afterDisc * (float)$orig->sgst_rate / 100, 2);
                $lineTotal = round($afterDisc + $cgstAmt + $sgstAmt, 2);

                $subtotal  += $base;
                $totalCgst += $cgstAmt;
                $totalSgst += $sgstAmt;

                $calcItems[] = [
                    'sale_item_id'   => $orig->id,
                    'stock_item_id'  => $orig->stock_item_id,
                    'tag_no'         => $orig->tag_no,
                    'product_name'      => $orig->product_name,
'product_master_id' => $orig->product_master_id ?? null,  // ✅ ADD
                    'product_type'   => $orig->product_type,
                    'metal_type'     => $orig->metal_type,
                    'purity'         => $orig->purity,
                    'huid_number'    => $orig->huid_number,
                    'gross_weight'   => $orig->gross_weight,
                    'net_weight'     => $orig->net_weight,
                    'wastage_percent'=> $orig->wastage_percent,
                    'wastage_weight' => $orig->wastage_weight,
                    'daily_rate_used'=> $orig->daily_rate_used,
                    'metal_cost'     => $orig->metal_cost,
                    'making_charge'  => $orig->making_charge,
                    'unit_price'     => $orig->unit_price,
                    'discount'       => $disc,
                    'cgst_rate'      => $orig->cgst_rate,
                    'sgst_rate'      => $orig->sgst_rate,
                    'cgst_amount'    => $cgstAmt,
                    'sgst_amount'    => $sgstAmt,
                    'subtotal'       => $afterDisc,
                    'total'          => $lineTotal,
                    'restock'        => (bool) ($item['restock'] ?? true),
                    'after_disc'     => $afterDisc,
                    'line_total'     => $lineTotal,
                ];
            }

            $totalRefund   = round($subtotal - array_sum(array_column($calcItems, 'discount')) + $totalCgst + $totalSgst, 2);
            $restockingFee = (float) ($request->restocking_fee ?? 0);
            $netRefund     = max(0, round($totalRefund - $restockingFee, 2));

            $saleReturn = SaleReturn::create([
                'return_no'            => SaleReturn::generateReturnNo(),
                'sales_transaction_id' => $request->sales_transaction_id,
                'contact_id'           => SalesTransaction::find($request->sales_transaction_id)->contact_id,
                'return_date'          => $request->return_date,
                'return_time'          => now()->format('H:i:s'),
                'reason'               => $request->reason,
                'status'               => 'completed',
                'refund_method'        => $request->refund_method,
                'subtotal'             => $subtotal,
                'discount_amount'      => array_sum(array_column($calcItems, 'discount')),
                'cgst_amount'          => $totalCgst,
                'sgst_amount'          => $totalSgst,
                'total_refund_amount'  => $totalRefund,
                'restocking_fee'       => $restockingFee,
                'net_refund_amount'    => $netRefund,
                'card_last4'           => $request->card_last4  ?? null,
                'card_txn_id'          => $request->card_txn_id ?? null,
                'upi_txn_id'           => $request->upi_txn_id  ?? null,
                'upi_id'               => $request->upi_id      ?? null,
                'notes'                => $request->notes,
                'created_by'           => auth()->id(),
            ]);

            foreach ($calcItems as $item) {
                SaleReturnItem::create(array_merge($item, ['sale_return_id' => $saleReturn->id]));

                // Restore stock if restock = true
                if ($item['restock'] && $item['stock_item_id']) {
                    $tagNo = $item['tag_no'];
                    StockItem::where(function ($q) use ($tagNo, $item) {
                        $q->where('id', $item['stock_item_id'])
                          ->orWhere('tag_no', $tagNo)
                          ->orWhere('tag_no', 'like', $tagNo . '-%');
                    })->update(['status' => 'in_stock']);
                }
            }

            return $saleReturn;
        });

       return response()->json([
    'status'   => 'success',
    'message'  => 'Return processed! ' . $saleReturn->return_no . ' 🎉',
     'return_no'  => $saleReturn->return_no,
    'redirect' => route('sale-returns.show', $saleReturn),
    'tags_url' => route('sale-returns.tags', $saleReturn),   // ← add this
]);
    }

    // ── SHOW ───────────────────────────────────────────────────────────────
  public function show(SaleReturn $return)
{
    $return->load(['sale.customer', 'customer', 'items.stockItem', 'items.productMaster', 'createdBy']); // ✅
    return view('sales.returns.show', compact('return'));
}

    // ── INVOICE ────────────────────────────────────────────────────────────
    public function invoice(SaleReturn $return)
    {
        $return->load(['sale', 'customer', 'items', 'createdBy']);
        return view('sales.returns.invoice', compact('return'));
    }

    // ── DESTROY (cancel) ───────────────────────────────────────────────────
    public function destroy(SaleReturn $return)
    {
        if ($return->status === 'cancelled') {
            return response()->json(['status' => 'error', 'message' => 'Already cancelled!'], 422);
        }
        DB::transaction(function () use ($return) {
            // Re-mark items as sold (undo the stock restore)
            foreach ($return->items as $item) {
                if ($item->restock && $item->stock_item_id) {
                    $tagNo = $item->tag_no;
                    StockItem::where(function ($q) use ($tagNo, $item) {
                        $q->where('id', $item->stock_item_id)
                          ->orWhere('tag_no', $tagNo)
                          ->orWhere('tag_no', 'like', $tagNo . '-%');
                    })->update(['status' => 'sold']);
                }
            }
            $return->update(['status' => 'cancelled']);
        });
        return response()->json(['status' => 'success', 'message' => 'Return cancelled & stock re-marked as sold!']);
    }

public function tags(SaleReturn $return)
{
    $return->load(['sale', 'customer', 'items.stockItem']);

    $tagRows      = collect();
    $blockedItems = collect(); // already re-sold — cannot reprint tag

    foreach ($return->items as $item) {
        if (!$item->restock) continue;

        $si = $item->stockItem;

        // ── BLOCK: stock item already sold again → skip tag ──
        if ($si && $si->status === 'sold') {
            $blockedItems->push($item);
            continue;
        }

        $tagRows->push((object) [
            'stock_item_id'    => $item->stock_item_id,
            'display_tag_no'   => $item->tag_no,
            'db_tag_no'        => $item->tag_no,
          'product_name' => $item->productMaster?->product_name ?? $item->product_name,  // ✅
            'product_type'     => $item->product_type ?? $item->product_name,
            'purity'           => $item->purity,
            'metal_type'       => $item->metal_type,
            'huid_number'      => $item->huid_number,
            'gross_weight'     => $si ? $si->gross_weight  : $item->gross_weight,
            'net_weight'       => $si ? $si->net_weight    : $item->net_weight,
            'wastage_percent'  => $si ? $si->wastage_percent : ($item->wastage_percent ?? 0),
            'wastage_weight'   => $si ? $si->wastage_weight  : ($item->wastage_weight  ?? 0),
            'metal_cost'       => $si ? $si->metal_cost      : 0,
            'making_charge_amt'=> $item->making_charge ?? 0,
            'total_cost'       => $si ? $si->total_cost      : $item->total,
            'sale_price'       => $si ? $si->sale_price      : $item->total,
            'pieces'           => 1,
            'design_type_id'   => null,
            'design_type_name' => null,
        ]);
    }

    // ALL items already re-sold → redirect back with error message
    if ($tagRows->isEmpty() && $blockedItems->isNotEmpty()) {
        return redirect()->route('sale-returns.show', $return)
            ->with('error', 'Cannot print tags — all returned items have already been sold again.');
    }

    // Some items blocked, some printable → show page with both
    return view('sales.returns.tags', compact('return', 'tagRows', 'blockedItems'));
}




















}