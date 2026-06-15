<?php
// app/Http/Controllers/BulkPurchaseController.php
namespace App\Http\Controllers;

use App\Models\BulkPurchase;
use App\Models\BulkPurchaseItem;
use App\Models\PurchaseSplit;
use App\Models\StockItem;
use App\Models\Contact;
use App\Models\ProductType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BulkPurchaseController extends Controller
{
    public function index()
    {
        $purchases = BulkPurchase::with(['supplier','createdBy','items'])->ordered()->get();
        return view('purchases.index', compact('purchases'));
    }

    public function create()
    {
        $suppliers = Contact::suppliers()->orderBy('name')->get();
        $categories = \App\Models\ProductCategory::active()->orderBy('sort_order')->get();
        return view('purchases.create', compact('suppliers','categories'));
    }

    public function storeold(Request $request)
    {
        $request->validate([
            'contact_id'                     => 'required|exists:contacts,id',
            'purchase_date'                  => 'required|date',
            'invoice_no'                     => 'nullable|string|max:100',
            'reference_no'                   => 'nullable|string|max:100',
            'notes'                          => 'nullable|string',
            'metal_items'                    => 'required|array|min:1',
            'metal_items.*.metal_type'       => 'required|in:gold,silver,platinum,diamond,other',
            'metal_items.*.product_category_id' => 'nullable|exists:product_categories,id',
            'metal_items.*.purity'           => 'nullable|string|max:50',
            'metal_items.*.hsn_code'         => 'nullable|string|max:20',
            'metal_items.*.gross_weight'     => 'required|numeric|min:0.001',
            'metal_items.*.rate_per_gram'    => 'required|numeric|min:0',
            'metal_items.*.huid_charges'     => 'nullable|numeric|min:0',
            'metal_items.*.huid_hsn'         => 'nullable|string|max:20',
            'metal_items.*.cgst_rate'        => 'nullable|numeric|min:0|max:100',
            'metal_items.*.sgst_rate'        => 'nullable|numeric|min:0|max:100',
            'metal_items.*.huid_cgst_rate'   => 'nullable|numeric|min:0|max:100',
            'metal_items.*.huid_sgst_rate'   => 'nullable|numeric|min:0|max:100',
            'product_category_id' => 'nullable|exists:product_categories,id',
        ]);

        $purchase = DB::transaction(function () use ($request) {
            $purchase = BulkPurchase::create([
                'purchase_no'   => BulkPurchase::generatePurchaseNo(),
                'contact_id'    => $request->contact_id,
                'purchase_date' => $request->purchase_date,
                'invoice_no'    => $request->invoice_no,
                'reference_no'  => $request->reference_no,
                'notes'         => $request->notes,
                'status'        => 'pending',
                'created_by'    => auth()->id(),
            ]);

            foreach ($request->metal_items as $itemData) {
                $calc = BulkPurchaseItem::calcAmounts([
                    'gross_weight'   => $itemData['gross_weight'],
                    'rate_per_gram'  => $itemData['rate_per_gram'],
                    'cgst_rate'      => $itemData['cgst_rate']      ?? 1.5,
                    'sgst_rate'      => $itemData['sgst_rate']      ?? 1.5,
                    'huid_charges'   => $itemData['huid_charges']   ?? 0,
                    'huid_cgst_rate' => $itemData['huid_cgst_rate'] ?? 9,
                    'huid_sgst_rate' => $itemData['huid_sgst_rate'] ?? 9,
                ]);
                $purchase->items()->create(array_merge([
                    'metal_type'       => $itemData['metal_type'],
                    'purity'           => $itemData['purity']         ?? null,
                    'hsn_code'         => $itemData['hsn_code']        ?? '71131910',
                    'gross_weight'     => $itemData['gross_weight'],
                    'rate_per_gram'    => $itemData['rate_per_gram'],
                    'huid_charges'     => $itemData['huid_charges']   ?? 0,
                    'huid_hsn'         => $itemData['huid_hsn']        ?? '998346',
                    'cgst_rate'        => $itemData['cgst_rate']       ?? 1.5,
                    'sgst_rate'        => $itemData['sgst_rate']       ?? 1.5,
                    'huid_cgst_rate'   => $itemData['huid_cgst_rate'] ?? 9,
                    'huid_sgst_rate'   => $itemData['huid_sgst_rate'] ?? 9,
                    'remaining_weight' => $itemData['gross_weight'],
                ], $calc));
            }
            $purchase->recalcGrandTotals();
            return $purchase;
        });

        return response()->json([
            'status'   => 'success',
            'message'  => 'Purchase recorded with ' . count($request->metal_items) . ' metal line(s)! 🎉',
            'redirect' => route('purchases.show', $purchase),
        ]);
    }
    public function store(Request $request)
{
    $request->validate([
        'contact_id'                     => 'required|exists:contacts,id',
        'purchase_date'                  => 'required|date',
        'invoice_no'                     => 'nullable|string|max:100',
        'reference_no'                   => 'nullable|string|max:100',
        'notes'                          => 'nullable|string',
        // ✅ NEW
        'discount_type'                  => 'nullable|in:amount,percent',
        'discount_value'                 => 'nullable|numeric|min:0',
        'tds_percent'                    => 'nullable|numeric|min:0|max:100',
        'tcs_percent'                    => 'nullable|numeric|min:0|max:100',
        // existing
        'metal_items'                    => 'required|array|min:1',
        'metal_items.*.metal_type'       => 'required|in:gold,silver,platinum,diamond,other',
        'metal_items.*.product_category_id' => 'nullable|exists:product_categories,id',
        'metal_items.*.purity'           => 'nullable|string|max:50',
        'metal_items.*.hsn_code'         => 'nullable|string|max:20',
        'metal_items.*.pieces'           => 'nullable|integer|min:1',    // ✅ NEW
        'metal_items.*.gross_weight'     => 'required|numeric|min:0.001',
        'metal_items.*.rate_per_gram'    => 'required|numeric|min:0',
        'metal_items.*.huid_charges'     => 'nullable|numeric|min:0',
        'metal_items.*.huid_hsn'         => 'nullable|string|max:20',
        'metal_items.*.cgst_rate'        => 'nullable|numeric|min:0|max:100',
        'metal_items.*.sgst_rate'        => 'nullable|numeric|min:0|max:100',
        'metal_items.*.huid_cgst_rate'   => 'nullable|numeric|min:0|max:100',
        'metal_items.*.huid_sgst_rate'   => 'nullable|numeric|min:0|max:100',
        'product_category_id' => 'nullable|exists:product_categories,id',
    ]);

    $purchase = DB::transaction(function () use ($request) {

        // ── Calculate discount / TDS / TCS amounts ───────────────────
        // We need grand_total first — calculate it from items
        $runningTaxable = 0;
        $runningGrand   = 0;
        foreach ($request->metal_items as $itemData) {
            $calc            = BulkPurchaseItem::calcAmounts([
                'gross_weight'   => $itemData['gross_weight'],
                'rate_per_gram'  => $itemData['rate_per_gram'],
                'cgst_rate'      => $itemData['cgst_rate']      ?? 1.5,
                'sgst_rate'      => $itemData['sgst_rate']      ?? 1.5,
                'huid_charges'   => $itemData['huid_charges']   ?? 0,
                'huid_cgst_rate' => $itemData['huid_cgst_rate'] ?? 9,
                'huid_sgst_rate' => $itemData['huid_sgst_rate'] ?? 9,
            ]);
            $runningTaxable += $calc['taxable_amount'] ?? ($itemData['gross_weight'] * $itemData['rate_per_gram']);
            $runningGrand   += $calc['line_total']     ?? 0;
        }

        $discType   = $request->discount_type  ?? 'amount';
        $discValue  = (float)($request->discount_value ?? 0);
        $discAmt    = $discType === 'percent'
                        ? round($runningGrand * $discValue / 100, 2)
                        : round($discValue, 2);

        $tdsPercent = (float)($request->tds_percent ?? 0);
        $tdsAmt     = round($runningTaxable * $tdsPercent / 100, 2);

        $tcsPercent = (float)($request->tcs_percent ?? 0);
        $tcsAmt     = round($runningTaxable * $tcsPercent / 100, 2);

        $netPayable = round($runningGrand - $discAmt - $tdsAmt + $tcsAmt, 2);

        // ── Create the purchase header ───────────────────────────────
        $purchase = BulkPurchase::create([
            'purchase_no'     => BulkPurchase::generatePurchaseNo(),
            'contact_id'      => $request->contact_id,
            'purchase_date'   => $request->purchase_date,
            'invoice_no'      => $request->invoice_no,
            'reference_no'    => $request->reference_no,
            'notes'           => $request->notes,
            'status'          => 'pending',
            'created_by'      => auth()->id(),
            // ✅ NEW
            'discount_type'   => $discType,
            'discount_value'  => $discValue,
            'discount_amount' => $discAmt,
            'tds_percent'     => $tdsPercent,
            'tds_amount'      => $tdsAmt,
            'tcs_percent'     => $tcsPercent,
            'tcs_amount'      => $tcsAmt,
            'net_payable'     => $netPayable,
        ]);

        // ── Create each metal line item ──────────────────────────────
        foreach ($request->metal_items as $itemData) {
            $calc = BulkPurchaseItem::calcAmounts([
                'gross_weight'   => $itemData['gross_weight'],
                'rate_per_gram'  => $itemData['rate_per_gram'],
                'cgst_rate'      => $itemData['cgst_rate']      ?? 1.5,
                'sgst_rate'      => $itemData['sgst_rate']      ?? 1.5,
                'huid_charges'   => $itemData['huid_charges']   ?? 0,
                'huid_cgst_rate' => $itemData['huid_cgst_rate'] ?? 9,
                'huid_sgst_rate' => $itemData['huid_sgst_rate'] ?? 9,
            ]);
            $purchase->items()->create(array_merge([
                'metal_type'       => $itemData['metal_type'],
                'product_category_id' => $itemData['product_category_id'] ?? null,
                'purity'           => $itemData['purity']         ?? null,
                'hsn_code'         => $itemData['hsn_code']        ?? '71131910',
                'pieces'           => (int)($itemData['pieces']   ?? 1),    // ✅ NEW
                'gross_weight'     => $itemData['gross_weight'],
                'rate_per_gram'    => $itemData['rate_per_gram'],
                'huid_charges'     => $itemData['huid_charges']   ?? 0,
                'huid_hsn'         => $itemData['huid_hsn']        ?? '998346',
                'cgst_rate'        => $itemData['cgst_rate']       ?? 1.5,
                'sgst_rate'        => $itemData['sgst_rate']       ?? 1.5,
                'huid_cgst_rate'   => $itemData['huid_cgst_rate'] ?? 9,
                'huid_sgst_rate'   => $itemData['huid_sgst_rate'] ?? 9,
                'remaining_weight' => $itemData['gross_weight'],
            ], $calc));
        }

        $purchase->recalcGrandTotals();
        return $purchase;
    });

    // ── Activity Log ────────────────────────────────────────────────────
   // Replace the existing ActivityLog::log() call in store()
\App\Models\ActivityLog::log(
    module      : 'purchase',
    action      : 'created',
    recordId    : $purchase->id,
    recordLabel : $purchase->purchase_no,
    oldValues   : [],
    newValues   : [
        'supplier'      => $purchase->supplier?->name ?? '—',
        'purchase_date' => $purchase->purchase_date,
        'invoice_no'    => $purchase->invoice_no ?? '—',
        'metal_lines'   => count($request->metal_items),
        'discount'      => $purchase->discount_amount ? '₹' . $purchase->discount_amount : '—',
        'tds'           => $purchase->tds_amount ? '₹' . $purchase->tds_amount : '—',
        'tcs'           => $purchase->tcs_amount ? '₹' . $purchase->tcs_amount : '—',
        'net_payable'   => '₹' . number_format($purchase->net_payable ?? 0, 2),
    ],
    note        : 'Purchase recorded · ' . ($purchase->supplier?->name ?? '—')
);
    return response()->json([
        'status'   => 'success',
        'message'  => 'Purchase recorded with ' . count($request->metal_items) . ' metal line(s)! 🎉',
        'redirect' => route('purchases.show', $purchase),
    ]);
}

   public function show(BulkPurchase $purchase)
{
   
    $purchase->load([
        'supplier',
        'createdBy',
        'items.splits.productType',
         'items.splits.productSubType',  
        'items.splits.stockItem',
         'items.splits.stockItems',
        'items.splits.productMaster', 
    ]);
    return view('purchases.view', compact('purchase'));
}

    public function edit(BulkPurchase $purchase)
    {
        $purchase->load('items');
        $suppliers = Contact::suppliers()->orderBy('name')->get();
        return view('purchases.edit', compact('purchase', 'suppliers'));
    }

    public function updateold(Request $request, BulkPurchase $purchase)
    {
        $request->validate([
            'contact_id'                  => 'required|exists:contacts,id',
            'purchase_date'               => 'required|date',
            'metal_items'                 => 'required|array|min:1',
            'metal_items.*.metal_type'    => 'required|in:gold,silver,platinum,diamond,other',
            'metal_items.*.gross_weight'  => 'required|numeric|min:0.001',
            'metal_items.*.rate_per_gram' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchase) {
            $purchase->update([
                'contact_id'    => $request->contact_id,
                'purchase_date' => $request->purchase_date,
                'invoice_no'    => $request->invoice_no,
                'reference_no'  => $request->reference_no,
                'notes'         => $request->notes,
            ]);

            $existingItemIds = $purchase->items()->pluck('id')->toArray();
            $submittedIds    = collect($request->metal_items)->pluck('id')->filter()->toArray();

            foreach (array_diff($existingItemIds, $submittedIds) as $delId) {
                $item = BulkPurchaseItem::find($delId);
                if ($item && $item->splits()->count() === 0) $item->delete();
            }

            foreach ($request->metal_items as $itemData) {
                $calc = BulkPurchaseItem::calcAmounts([
                    'gross_weight'   => $itemData['gross_weight'],
                    'rate_per_gram'  => $itemData['rate_per_gram'],
                    'cgst_rate'      => $itemData['cgst_rate']      ?? 1.5,
                    'sgst_rate'      => $itemData['sgst_rate']      ?? 1.5,
                    'huid_charges'   => $itemData['huid_charges']   ?? 0,
                    'huid_cgst_rate' => $itemData['huid_cgst_rate'] ?? 9,
                    'huid_sgst_rate' => $itemData['huid_sgst_rate'] ?? 9,
                ]);
                $payload = array_merge([
                    'metal_type'     => $itemData['metal_type'],
                    'purity'         => $itemData['purity']        ?? null,
                    'hsn_code'       => $itemData['hsn_code']       ?? '71131910',
                    'gross_weight'   => $itemData['gross_weight'],
                    'rate_per_gram'  => $itemData['rate_per_gram'],
                    'huid_charges'   => $itemData['huid_charges']  ?? 0,
                    'huid_hsn'       => $itemData['huid_hsn']       ?? '998346',
                    'cgst_rate'      => $itemData['cgst_rate']      ?? 1.5,
                    'sgst_rate'      => $itemData['sgst_rate']      ?? 1.5,
                    'huid_cgst_rate' => $itemData['huid_cgst_rate'] ?? 9,
                    'huid_sgst_rate' => $itemData['huid_sgst_rate'] ?? 9,
                ], $calc);

                if (!empty($itemData['id'])) {
                    $existingItem = BulkPurchaseItem::find($itemData['id']);
                    if ($existingItem) {
                        $splitWeight = $existingItem->splits()->sum('weight');
                        $payload['remaining_weight'] = max(0, $itemData['gross_weight'] - $splitWeight);
                        $existingItem->update($payload);
                    }
                } else {
                    $payload['remaining_weight'] = $itemData['gross_weight'];
                    $purchase->items()->create($payload);
                }
            }
            $purchase->recalcGrandTotals();
            $purchase->recalcStatus();
        });

        return response()->json([
            'status'   => 'success',
            'message'  => 'Purchase updated! ✅',
            'redirect' => route('purchases.show', $purchase),
        ]);
    }

   

public function update(Request $request, BulkPurchase $purchase)
{
    $request->validate([
        'contact_id'                  => 'required|exists:contacts,id',
        'purchase_date'               => 'required|date',
        'invoice_no'                  => 'nullable|string|max:100',
        'reference_no'                => 'nullable|string|max:100',
        'notes'                       => 'nullable|string',
        // ✅ NEW — Adjustments
        'discount_type'               => 'nullable|in:amount,percent',
        'discount_value'              => 'nullable|numeric|min:0',
        'tds_percent'                 => 'nullable|numeric|min:0|max:100',
        'tcs_percent'                 => 'nullable|numeric|min:0|max:100',
        // Metal lines
        'metal_items'                 => 'required|array|min:1',
        'metal_items.*.metal_type'    => 'required|in:gold,silver,platinum,diamond,other',
        'metal_items.*.purity'        => 'nullable|string|max:50',
        'metal_items.*.hsn_code'      => 'nullable|string|max:20',
        'metal_items.*.pieces'        => 'nullable|integer|min:1',    // ✅ NEW
        'metal_items.*.gross_weight'  => 'required|numeric|min:0.001',
        'metal_items.*.rate_per_gram' => 'required|numeric|min:0',
        'metal_items.*.huid_charges'  => 'nullable|numeric|min:0',
        'metal_items.*.huid_hsn'      => 'nullable|string|max:20',
        'metal_items.*.cgst_rate'     => 'nullable|numeric|min:0|max:100',
        'metal_items.*.sgst_rate'     => 'nullable|numeric|min:0|max:100',
        'metal_items.*.huid_cgst_rate'=> 'nullable|numeric|min:0|max:100',
        'metal_items.*.huid_sgst_rate'=> 'nullable|numeric|min:0|max:100',
    ]);

    $oldValues = [
    'supplier'      => $purchase->supplier?->name ?? '—',
    'purchase_date' => $purchase->purchase_date,
    'invoice_no'    => $purchase->invoice_no ?? '—',
    'discount'      => $purchase->discount_amount ? '₹' . $purchase->discount_amount : '—',
    'tds'           => $purchase->tds_amount ? '₹' . $purchase->tds_amount : '—',
    'tcs'           => $purchase->tcs_amount ? '₹' . $purchase->tcs_amount : '—',
    'net_payable'   => '₹' . number_format($purchase->net_payable ?? 0, 2),
    'metal_lines'   => $purchase->items()->count(),
    // ── ADD THESE ──────────────────────────────────────────────────
    'total_gross_weight' => $purchase->items()->sum('gross_weight') . 'g',
    'total_pieces'       => $purchase->items()->sum('pieces'),
    'metals'             => $purchase->items()
                                ->pluck('metal_type')
                                ->map(fn($m) => ucfirst($m))
                                ->unique()
                                ->join(', '),
    'rate_per_gram'      => $purchase->items()
                                ->get()
                                ->map(fn($i) => ucfirst($i->metal_type) . ' ₹' . $i->rate_per_gram)
                                ->unique()
                                ->join(' | '),
];
    DB::transaction(function () use ($request, $purchase) {

        // ── Pre-calculate running totals for discount / TDS / TCS ────
        $runningTaxable = 0;
        $runningGrand   = 0;
        foreach ($request->metal_items as $itemData) {
            $calc = BulkPurchaseItem::calcAmounts([
                'gross_weight'   => $itemData['gross_weight'],
                'rate_per_gram'  => $itemData['rate_per_gram'],
                'cgst_rate'      => $itemData['cgst_rate']      ?? 1.5,
                'sgst_rate'      => $itemData['sgst_rate']      ?? 1.5,
                'huid_charges'   => $itemData['huid_charges']   ?? 0,
                'huid_cgst_rate' => $itemData['huid_cgst_rate'] ?? 9,
                'huid_sgst_rate' => $itemData['huid_sgst_rate'] ?? 9,
            ]);
            $runningTaxable += $calc['taxable_amount'] ?? ($itemData['gross_weight'] * $itemData['rate_per_gram']);
            $runningGrand   += $calc['total_amount']   ?? 0;
        }

        // ── Calculate adjustment amounts ─────────────────────────────
        $discType  = $request->discount_type  ?? 'amount';
        $discValue = (float)($request->discount_value ?? 0);
        $discAmt   = $discType === 'percent'
                        ? round($runningGrand * $discValue / 100, 2)
                        : round($discValue, 2);

        $tdsPercent = (float)($request->tds_percent ?? 0);
        $tdsAmt     = round($runningTaxable * $tdsPercent / 100, 2);

        $tcsPercent = (float)($request->tcs_percent ?? 0);
        $tcsAmt     = round($runningTaxable * $tcsPercent / 100, 2);

        $netPayable = round($runningGrand - $discAmt - $tdsAmt + $tcsAmt, 2);

        // ── Update purchase header ───────────────────────────────────
        $purchase->update([
            'contact_id'      => $request->contact_id,
            'purchase_date'   => $request->purchase_date,
            'invoice_no'      => $request->invoice_no,
            'reference_no'    => $request->reference_no,
            'notes'           => $request->notes,
            // ✅ NEW
            'discount_type'   => $discType,
            'discount_value'  => $discValue,
            'discount_amount' => $discAmt,
            'tds_percent'     => $tdsPercent,
            'tds_amount'      => $tdsAmt,
            'tcs_percent'     => $tcsPercent,
            'tcs_amount'      => $tcsAmt,
            'net_payable'     => $netPayable,
        ]);

        // ── Delete removed items (only if no splits) ─────────────────
        $existingItemIds = $purchase->items()->pluck('id')->toArray();
        $submittedIds    = collect($request->metal_items)->pluck('id')->filter()->toArray();

        foreach (array_diff($existingItemIds, $submittedIds) as $delId) {
            $item = BulkPurchaseItem::find($delId);
            if ($item && $item->splits()->count() === 0) $item->delete();
        }

        // ── Update existing / create new metal lines ─────────────────
        foreach ($request->metal_items as $itemData) {
            $calc = BulkPurchaseItem::calcAmounts([
                'gross_weight'   => $itemData['gross_weight'],
                'rate_per_gram'  => $itemData['rate_per_gram'],
                'cgst_rate'      => $itemData['cgst_rate']      ?? 1.5,
                'sgst_rate'      => $itemData['sgst_rate']      ?? 1.5,
                'huid_charges'   => $itemData['huid_charges']   ?? 0,
                'huid_cgst_rate' => $itemData['huid_cgst_rate'] ?? 9,
                'huid_sgst_rate' => $itemData['huid_sgst_rate'] ?? 9,
            ]);

            $payload = array_merge([
                'metal_type'     => $itemData['metal_type'],
                'purity'         => $itemData['purity']        ?? null,
                'hsn_code'       => $itemData['hsn_code']       ?? '71131910',
                'pieces'         => (int)($itemData['pieces']  ?? 1),    // ✅ NEW
                'gross_weight'   => $itemData['gross_weight'],
                'rate_per_gram'  => $itemData['rate_per_gram'],
                'huid_charges'   => $itemData['huid_charges']  ?? 0,
                'huid_hsn'       => $itemData['huid_hsn']       ?? '998346',
                'cgst_rate'      => $itemData['cgst_rate']      ?? 1.5,
                'sgst_rate'      => $itemData['sgst_rate']      ?? 1.5,
                'huid_cgst_rate' => $itemData['huid_cgst_rate'] ?? 9,
                'huid_sgst_rate' => $itemData['huid_sgst_rate'] ?? 9,
            ], $calc);

            if (!empty($itemData['id'])) {
                // Update existing item
                $existingItem = BulkPurchaseItem::find($itemData['id']);
                if ($existingItem) {
                    $splitWeight = $existingItem->splits()->sum('weight');
                    $payload['remaining_weight'] = max(0, $itemData['gross_weight'] - $splitWeight);
                    $existingItem->update($payload);
                }
            } else {
                // New item added during edit
                $payload['remaining_weight'] = $itemData['gross_weight'];
                $purchase->items()->create($payload);
            }
        }

        // ── Recalc grand totals & status ─────────────────────────────
        // recalcGrandTotals() will also re-derive discount/tds/tcs amounts
        // from stored percents — keeping everything in sync
        $purchase->recalcGrandTotals();
        $purchase->recalcStatus();
    });
    $purchase->refresh();
   $newValues = [
    'supplier'      => $purchase->supplier?->name ?? '—',
    'purchase_date' => $purchase->purchase_date,
    'invoice_no'    => $purchase->invoice_no ?? '—',
    'discount'      => $purchase->discount_amount ? '₹' . $purchase->discount_amount : '—',
    'tds'           => $purchase->tds_amount ? '₹' . $purchase->tds_amount : '—',
    'tcs'           => $purchase->tcs_amount ? '₹' . $purchase->tcs_amount : '—',
    'net_payable'   => '₹' . number_format($purchase->net_payable ?? 0, 2),
    'metal_lines'   => $purchase->items()->count(),
    // ── ADD THESE ──────────────────────────────────────────────────
    'total_gross_weight' => $purchase->items()->sum('gross_weight') . 'g',
    'total_pieces'       => $purchase->items()->sum('pieces'),
    'metals'             => $purchase->items()
                                ->pluck('metal_type')
                                ->map(fn($m) => ucfirst($m))
                                ->unique()
                                ->join(', '),
    'rate_per_gram'      => $purchase->items()
                                ->get()
                                ->map(fn($i) => ucfirst($i->metal_type) . ' ₹' . $i->rate_per_gram)
                                ->unique()
                                ->join(' | '),
];

// ── Only log fields that actually changed ─────────────────────────
$changed    = array_keys(array_diff_assoc($newValues, $oldValues));
$oldChanged = array_intersect_key($oldValues, array_flip($changed));
$newChanged = array_intersect_key($newValues, array_flip($changed));

\App\Models\ActivityLog::log(
    module      : 'purchase',
    action      : 'edited',
    recordId    : $purchase->id,
    recordLabel : $purchase->purchase_no,
    oldValues   : $oldChanged,
    newValues   : $newChanged,
    note        : 'Purchase updated · ' . count($request->metal_items) . ' metal line(s)'
);
    return response()->json([
        'status'   => 'success',
        'message'  => 'Purchase updated! ✅',
        'redirect' => route('purchases.show', $purchase),
    ]);
}
    public function destroy(BulkPurchase $purchase)
    {
        $splitCount = $purchase->items()->withCount('splits')->get()->sum('splits_count');
        if ($splitCount > 0) {
            return response()->json(['status'=>'error','message'=>'Cannot delete — this purchase has split records!'], 422);
        }
         // ── Activity Log ────────────────────────────────────────────────────
        \App\Models\ActivityLog::log(
            module      : 'purchase',
            action      : 'deleted',
            recordId    : $purchase->id,
            recordLabel : $purchase->purchase_no,
            oldValues   : [],
            newValues   : [],
            note        : 'Purchase deleted · supplier: ' . ($purchase->supplier?->name ?? '—')
        );
        $purchase->items()->delete();
        $purchase->delete();
        return response()->json(['status'=>'success','message'=>'Purchase deleted!']);
    }

    // ══════════════════════════════════════════════
    // SPLIT CREATE
    // ══════════════════════════════════════════════
    public function splitCreateold(BulkPurchase $purchase)
    {
        $purchase->load('items');
        $availableItems = $purchase->items()->where('remaining_weight', '>', 0)->get();

        if ($availableItems->isEmpty()) {
            return redirect()->route('purchases.show', $purchase)
                ->with('error', 'No remaining weight to split!');
        }

        $productTypes      = \App\Models\ProductType::active()->ordered()->get();
        $productCategories = \App\Models\ProductCategory::active()->orderBy('sort_order')->get();
        $productMasters    = \App\Models\ProductMaster::with(['productType'])->active()->orderBy('product_name')->get();

        // ✅ NEW — Load counters (used as "Racks")
        $counters = \App\Models\Counter::where('status', 'active')
                        ->orderBy('sort_order')
                        ->get(['id', 'counter_name', 'counter_code', 'location']);

        $metalLinesJson = $availableItems->map(fn($i) => [
            'id'               => $i->id,
            'metal_type'       => $i->metal_type,
            'label'            => ucfirst($i->metal_type) . ($i->purity ? ' ' . $i->purity : ''),
            'purity'           => $i->purity ?? '',
            'rate_per_gram'    => (float)$i->rate_per_gram,
            'remaining_weight' => (float)$i->remaining_weight,
            'gross_weight'     => (float)$i->gross_weight,
            'hsn_code'         => $i->hsn_code ?? '',
        ]);

        $categoriesJson = $productCategories->map(fn($c) => [
            'id'         => $c->id,
            'name'       => $c->category_name,
            'metal_type' => $c->metal_type ?? null,
        ]);

        $productMastersJson = $productMasters->map(fn($pm) => [
            'id'                 => $pm->id,
            'code'               => $pm->product_code,
            'name'               => $pm->product_name,
            'category_id'        => $pm->category_id,
            'product_type_id'    => $pm->product_type_id,
              'product_sub_type_id' => $pm->product_sub_type_id,
            'metal_type'         => $pm->metal_type ?? '',
            'purity'             => $pm->purity ?? '',
            'gross_wt'           => (float)($pm->gross_wt ?? 0),
            'net_wt'             => (float)($pm->net_wt ?? 0),
            'stone_wt'           => (float)($pm->stone_wt ?? 0),
            'wastage_percent'    => (float)($pm->wastage_percent ?? 2),
            'making_charge_type' => $pm->making_charge_type ?? 'per_gram',
            'making_charge_rate' => (float)($pm->making_charge_rate ?? 0),
        ]);

        $productTypesJson = $productTypes->map(fn($pt) => [
            'id'   => $pt->id,
            'name' => $pt->type_name,
        ]);

        // ✅ NEW — Counters JSON for JS dropdown
        $countersJson = $counters->map(fn($c) => [
            'id'   => $c->id,
            'name' => $c->counter_name,
            'code' => $c->counter_code,
            'loc'  => $c->location ?? '',
        ]);

        return view('purchases.split', compact(
            'purchase', 'availableItems',
            'productTypes', 'productCategories', 'productMasters', 'counters',
            'metalLinesJson', 'categoriesJson', 'productMastersJson', 'productTypesJson', 'countersJson'
        ));
    }


    public function splitStoreolddd(Request $request, BulkPurchase $purchase)
    {
        $request->validate([
            'split_date'                    => 'required|date',
            'items'                         => 'required|array|min:1',
            'items.*.bulk_purchase_item_id' => 'required|exists:bulk_purchase_items,id',
            'items.*.product_type_id'       => 'required|exists:product_types,id',
            'items.*.product_category_id'   => 'nullable|exists:product_categories,id',
            'items.*.product_master_id'     => 'nullable|exists:product_masters,id',
            'items.*.counter_id'            => 'nullable|exists:counters,id', // ✅ NEW
            'items.*.weight'                => 'required|numeric|min:0.001',
            'items.*.pieces'                => 'required|integer|min:1',
            'items.*.product_name'          => 'nullable|string|max:255',
            'items.*.purity'                => 'nullable|string|max:50',
            'items.*.huid_number'           => 'nullable|string|max:500',
            'items.*.weight_per_piece'      => 'nullable|string|max:500',
            'items.*.sale_price'            => 'nullable|numeric|min:0',
            'items.*.wastage_percent'       => 'nullable|numeric|min:0|max:50',
            'items.*.making_charge_type'    => 'nullable|in:per_gram,per_piece',
            'items.*.making_charge_rate'    => 'nullable|numeric|min:0',
        ]);

        $grouped = collect($request->items)->groupBy('bulk_purchase_item_id');
        foreach ($grouped as $itemId => $rows) {
            $metalItem   = \App\Models\BulkPurchaseItem::find($itemId);
            $totalWeight = $rows->sum('weight');
            if ($totalWeight > $metalItem->remaining_weight + 0.0005) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Weight ({$totalWeight}g) exceeds remaining ({$metalItem->remaining_weight}g) for {$metalItem->metal_type_label}!",
                ], 422);
            }
        }

        $createdSplits = [];
        $newSplitIds   = [];

        DB::transaction(function () use ($request, $purchase, &$createdSplits, &$newSplitIds) {

            $existingCount = \App\Models\PurchaseSplit::whereHas(
                'bulkPurchaseItem.bulkPurchase',
                fn($q) => $q->where('bulk_purchases.id', $purchase->id)
            )->withTrashed()->count();

            $counter = $existingCount;

            foreach ($request->items as $item) {
                $metalItem = \App\Models\BulkPurchaseItem::find($item['bulk_purchase_item_id']);
                $counter++;

                $pieces = (int) $item['pieces'];
                $tagNo  = \App\Models\PurchaseSplit::generateTagNo($purchase->purchase_no, $counter);
                $purity = $item['purity'] ?? $metalItem->purity ?? null;

                $wastagePercent = (float)($item['wastage_percent'] ?? 0);
                $grossWeight    = (float)$item['weight'];
                $wastageWeight  = round($grossWeight * $wastagePercent / 100, 3);
                $netWeight      = $grossWeight; // Net = Gross (wastage stored but not deducted)

                $mcType = $item['making_charge_type'] ?? 'per_gram';
                $mcRate = (float)($item['making_charge_rate'] ?? 0);
                $mcAmt  = $mcType === 'per_gram'
                            ? round($netWeight * $mcRate, 2)
                            : round($pieces * $mcRate, 2);

                $metalCost = round($netWeight * $metalItem->rate_per_gram, 2);
                $totalCost = round($metalCost + $mcAmt, 2);

                // ✅ NEW — Counter/Rack
                $counterId   = !empty($item['counter_id']) ? (int)$item['counter_id'] : null;
                $counterName = $counterId
                    ? optional(\App\Models\Counter::find($counterId))->counter_name
                    : null;

                $huidRaw   = strtoupper(trim($item['huid_number'] ?? ''));
                $huidArray = array_values(array_filter(array_map('trim', explode(',', $huidRaw))));
                $huidNo    = !empty($huidArray) ? implode(',', $huidArray) : null;

                $wtRaw      = trim($item['weight_per_piece'] ?? '');
                $wtPieceArr = array_values(array_filter(array_map('floatval', explode(',', $wtRaw))));
                $fallbackWt = round($grossWeight / $pieces, 3);

                $productName = $item['product_name'] ?? null;
                if (!$productName && !empty($item['product_master_id'])) {
                    $productName = \App\Models\ProductMaster::find($item['product_master_id'])?->product_name;
                }
                if (!$productName) {
                    $productName = \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? 'Jewellery';
                }

                $stockItemIds = [];
                for ($p = 0; $p < $pieces; $p++) {
                    $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                    $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                    ? $wtPieceArr[$p] : $fallbackWt;

                    $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                    $pieceNetWt     = $pieceGrossWt;
                    $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                    $pieceMcAmt     = $mcType === 'per_gram'
                                        ? round($pieceNetWt * $mcRate, 2) : round($mcRate, 2);
                    $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                    $dbTagNo = $pieces > 1
                        ? $tagNo . '-' . str_pad($p + 1, 2, '0', STR_PAD_LEFT)
                        : $tagNo;

                    $stockItem = \App\Models\StockItem::create([
                        'tag_no'              => $dbTagNo,
                        'product_type_id'     => $item['product_type_id'],
                        'product_category_id' => $item['product_category_id'] ?? null,
                        'counter_id'          => $counterId,          // ✅ NEW
                        'product_name'        => $productName,
                        'metal_type'          => $metalItem->metal_type,
                        'purity'              => $purity,
                        'hsn_code'            => $metalItem->hsn_code,
                        'huid_number'         => $pieceHuid,
                        'gross_weight'        => $pieceGrossWt,
                        'wastage_percent'     => $wastagePercent,
                        'wastage_weight'      => $pieceWastageWt,
                        'net_weight'          => $pieceNetWt,
                        'stone_weight'        => 0,
                        'pieces'              => 1,
                        'making_charge_type'  => $mcType,
                        'making_charge_rate'  => $mcRate,
                        'making_charge_amt'   => $pieceMcAmt,
                        'metal_cost'          => $pieceMetalCost,
                        'total_cost'          => $pieceTotalCost,
                        'cost_price'          => $pieceTotalCost,
                        'sale_price'          => round(($item['sale_price'] ?? 0) / $pieces, 2),
                        'status'              => 'in_stock',
                        'created_by'          => auth()->id(),
                    ]);

                    $stockItemIds[] = $stockItem->id;
                }

                $split = \App\Models\PurchaseSplit::create([
                    'bulk_purchase_id'      => $purchase->id,
                    'bulk_purchase_item_id' => $metalItem->id,
                    'product_type_id'       => $item['product_type_id'],
                    'counter_id'            => $counterId,             // ✅ NEW
                    'tag_no'                => $tagNo,
                    'split_date'            => $request->split_date,
                    'weight'                => $grossWeight,
                    'wastage_percent'       => $wastagePercent,
                    'wastage_weight'        => $wastageWeight,
                    'net_weight'            => $netWeight,
                    'pieces'                => $pieces,
                    'product_name'          => $productName,
                    'huid_number'           => $huidNo,
                    'making_charge_type'    => $mcType,
                    'making_charge_rate'    => $mcRate,
                    'making_charge_amt'     => $mcAmt,
                    'metal_cost'            => $metalCost,
                    'total_cost'            => $totalCost,
                    'cost_price'            => $totalCost,
                    'sale_price'            => $item['sale_price'] ?? 0,
                    'stock_item_id'         => $stockItemIds[0],
                    'created_by'            => auth()->id(),
                ]);

                $newSplitIds[] = $split->id;

                $metalItem->decrement('remaining_weight', $grossWeight);

                for ($p = 0; $p < $pieces; $p++) {
                    $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                    $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                    ? $wtPieceArr[$p] : $fallbackWt;
                    $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                    $pieceNetWt     = $pieceGrossWt;
                    $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                    $pieceMcAmt     = $mcType === 'per_gram'
                                        ? round($pieceNetWt * $mcRate, 2) : round($mcRate, 2);
                    $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                    $createdSplits[] = [
                        'tag_no'             => $tagNo,
                        'bulk_purchase_item_id' => $metalItem->id,
                        'metal_type'         => ucfirst($metalItem->metal_type),
                        'purity'             => $purity ?? '',
                        'product_type'       => \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? '—',
                        'product_name'       => $productName,
                        'gross_weight'       => $pieceGrossWt,
                        'wastage_percent'    => $wastagePercent,
                        'wastage_weight'     => $pieceWastageWt,
                        'net_weight'         => $pieceNetWt,
                        'making_charge_type' => $mcType,
                        'making_charge_rate' => $mcRate,
                        'making_charge_amt'  => $pieceMcAmt,
                        'metal_cost'         => $pieceMetalCost,
                        'total_cost'         => $pieceTotalCost,
                        'weight'             => $pieceGrossWt,
                        'pieces'             => 1,
                        'sale_price'         => round(($item['sale_price'] ?? 0) / $pieces, 2),
                        'huid_number'        => $pieceHuid,
                        'split_id'           => $split->id,
                        'stock_item_id'      => $stockItemIds[$p] ?? $stockItemIds[0],
                        'counter_name'       => $counterName,          // ✅ NEW — for QR label
                    ];
                }
            }

            $purchase->recalcStatus();
        });

        return response()->json([
            'status'   => 'success',
            'message'  => count($createdSplits) . ' label(s) generated & added to stock! 🎉',
            'splits'   => $createdSplits,
            'redirect' => route('purchases.tags', $purchase) . '?splits=' . implode(',', $newSplitIds),
        ]);
    }



public function splitCreate(BulkPurchase $purchase)
{
    $purchase->load('items');
    $availableItems = $purchase->items()->where('remaining_weight', '>', 0)->get();

    if ($availableItems->isEmpty()) {
        return redirect()->route('purchases.show', $purchase)
            ->with('error', 'No remaining weight to split!');
    }

    $productTypes      = \App\Models\ProductType::active()->ordered()->get();
    $productCategories = \App\Models\ProductCategory::active()->orderBy('sort_order')->get();
    $productMasters    = \App\Models\ProductMaster::with(['productType'])->active()->orderBy('product_name')->get();

    // ✅ Counters (Racks)
    $counters = \App\Models\Counter::where('status', 'active')
                    ->orderBy('sort_order')
                    ->get(['id', 'counter_name', 'counter_code', 'location']);

    // ✅ NEW — Design Types
    $designTypes = \App\Models\DesignType::where('status', 'active')
                    ->orderBy('sort_order')
                    ->get(['id', 'design_name', 'design_code', 'category', 'metal_type']);

    $metalLinesJson = $availableItems->map(fn($i) => [
        'id'               => $i->id,
        'metal_type'       => $i->metal_type,
        'label'            => ucfirst($i->metal_type) . ($i->purity ? ' ' . $i->purity : ''),
        'purity'           => $i->purity ?? '',
        'rate_per_gram'    => (float)$i->rate_per_gram,
        'remaining_weight' => (float)$i->remaining_weight,
        'gross_weight'     => (float)$i->gross_weight,
        'hsn_code'         => $i->hsn_code ?? '',
    ]);

    $categoriesJson = $productCategories->map(fn($c) => [
        'id'         => $c->id,
        'name'       => $c->category_name,
        'metal_type' => $c->metal_type ?? null,
    ]);

    $productMastersJson = $productMasters->map(fn($pm) => [
        'id'                 => $pm->id,
        'code'               => $pm->product_code,
        'name'               => $pm->product_name,
        'category_id'        => $pm->category_id,
        'product_sub_type_id' => $pm->product_sub_type_id,
        'product_type_id'    => $pm->product_type_id,
        'metal_type'         => $pm->metal_type ?? '',
        'purity'             => $pm->purity ?? '',
        'gross_wt'           => (float)($pm->gross_wt ?? 0),
        'net_wt'             => (float)($pm->net_wt ?? 0),
        'stone_wt'           => (float)($pm->stone_wt ?? 0),
        'wastage_percent'    => (float)($pm->wastage_percent ?? 2),
        'making_charge_type' => $pm->making_charge_type ?? 'per_gram',
        'making_charge_rate' => (float)($pm->making_charge_rate ?? 0),
        'ornament_type'       => $pm->ornament_type ?? '',
    ]);

    $productTypesJson = $productTypes->map(fn($pt) => [
        'id'   => $pt->id,
        'name' => $pt->type_name,
    ]);

    $countersJson = $counters->map(fn($c) => [
        'id'   => $c->id,
        'name' => $c->counter_name,
        'code' => $c->counter_code,
        'loc'  => $c->location ?? '',
    ]);

    // ✅ NEW — Design Types JSON for JS dropdown
    $designTypesJson = $designTypes->map(fn($d) => [
        'id'        => $d->id,
        'name'      => $d->design_name,
        'code'      => $d->design_code,
        'category'  => $d->category  ?? 'general',
        'metal_type'=> $d->metal_type ?? 'all',
    ]);

    $productSubTypes = \App\Models\ProductSubType::active()->ordered()->get();
    $productSubTypesJson = $productSubTypes->map(fn($s) => [
    'id'      => $s->id,
    'name'    => $s->sub_type_name,
    'code'    => $s->sub_type_code,
    'type_id' => $s->type_id,          // ← used for filtering by product type
]);

    return view('purchases.split', compact(
        'purchase', 'availableItems',
        'productTypes', 'productCategories', 'productMasters', 'counters', 'designTypes',
        'metalLinesJson', 'categoriesJson', 'productMastersJson',
        'productTypesJson', 'countersJson', 'designTypesJson','productSubTypesJson',    
    ));
}


// ─────────────────────────────────────────────────────────────────────────────
// Also update splitStore() — add design_type_id to validation + DB inserts
// Find the existing splitStore() and add these changes:
// ─────────────────────────────────────────────────────────────────────────────

public function splitStore17_3_26(Request $request, BulkPurchase $purchase)
{


    $request->validate([
        'split_date'                    => 'required|date',
        'items'                         => 'required|array|min:1',
        'items.*.bulk_purchase_item_id' => 'required|exists:bulk_purchase_items,id',
        'items.*.product_type_id'       => 'required|exists:product_types,id',
        'items.*.product_category_id'   => 'nullable|exists:product_categories,id',
        'items.*.product_master_id'     => 'nullable|exists:product_masters,id',
        'items.*.counter_id'            => 'nullable|exists:counters,id',
        'items.*.design_type_id'        => 'nullable|exists:design_types,id',   // ✅ NEW
        'items.*.weight'                => 'required|numeric|min:0.001',
        'items.*.pieces'                => 'required|integer|min:1',
        'items.*.product_name'          => 'nullable|string|max:255',
        'items.*.purity'                => 'nullable|string|max:50',
        'items.*.huid_number'           => 'nullable|string|max:500',
        'items.*.weight_per_piece'      => 'nullable|string|max:500',
        'items.*.sale_price'            => 'nullable|numeric|min:0',
        'items.*.wastage_percent'       => 'nullable|numeric|min:0|max:50',
        'items.*.making_charge_type'    => 'nullable|in:per_gram,per_piece',
        'items.*.making_charge_rate'    => 'nullable|numeric|min:0',
        'items.*.size' => 'nullable|string|max:50',
    ]);

    $grouped = collect($request->items)->groupBy('bulk_purchase_item_id');
    foreach ($grouped as $itemId => $rows) {
        $metalItem   = \App\Models\BulkPurchaseItem::find($itemId);
        $totalWeight = $rows->sum('weight');
        if ($totalWeight > $metalItem->remaining_weight + 0.0005) {
            return response()->json([
                'status'  => 'error',
                'message' => "Weight ({$totalWeight}g) exceeds remaining ({$metalItem->remaining_weight}g) for {$metalItem->metal_type_label}!",
            ], 422);
        }
    }

    $createdSplits = [];
    $newSplitIds   = [];

    DB::transaction(function () use ($request, $purchase, &$createdSplits, &$newSplitIds) {

        $existingCount = \App\Models\PurchaseSplit::whereHas(
            'bulkPurchaseItem.bulkPurchase',
            fn($q) => $q->where('bulk_purchases.id', $purchase->id)
        )->withTrashed()->count();

        $counter = $existingCount;

        foreach ($request->items as $item) {
            $metalItem = \App\Models\BulkPurchaseItem::find($item['bulk_purchase_item_id']);
            $counter++;

            $pieces = (int) $item['pieces'];
            $tagNo  = \App\Models\PurchaseSplit::generateTagNo($purchase->purchase_no, $counter);
            $purity = $item['purity'] ?? $metalItem->purity ?? null;

            $wastagePercent = (float)($item['wastage_percent'] ?? 0);
            $grossWeight    = (float)$item['weight'];
            $wastageWeight  = round($grossWeight * $wastagePercent / 100, 3);
            $netWeight      = $grossWeight;

            $mcType = $item['making_charge_type'] ?? 'per_gram';
            $mcRate = (float)($item['making_charge_rate'] ?? 0);
            $mcAmt  = $mcType === 'per_gram'
                        ? round($netWeight * $mcRate, 2)
                        : round($pieces * $mcRate, 2);

            $metalCost = round($netWeight * $metalItem->rate_per_gram, 2);
            $totalCost = round($metalCost + $mcAmt, 2);

            // ✅ Rack / Counter
            $counterId   = !empty($item['counter_id']) ? (int)$item['counter_id'] : null;
            $counterName = $counterId
                ? optional(\App\Models\Counter::find($counterId))->counter_name
                : null;

            // ✅ NEW — Design Type
            $designTypeId = !empty($item['design_type_id']) ? (int)$item['design_type_id'] : null;

            $huidRaw   = strtoupper(trim($item['huid_number'] ?? ''));
            $huidArray = array_values(array_filter(array_map('trim', explode(',', $huidRaw))));
            $huidNo    = !empty($huidArray) ? implode(',', $huidArray) : null;

            $wtRaw      = trim($item['weight_per_piece'] ?? '');
            $wtPieceArr = array_values(array_filter(array_map('floatval', explode(',', $wtRaw))));
            $fallbackWt = round($grossWeight / $pieces, 3);

            $productName = $item['product_name'] ?? null;
            if (!$productName && !empty($item['product_master_id'])) {
                $productName = \App\Models\ProductMaster::find($item['product_master_id'])?->product_name;
            }
            if (!$productName) {
                $productName = \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? 'Jewellery';
            }

            $stockItemIds = [];
            for ($p = 0; $p < $pieces; $p++) {
                $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                ? $wtPieceArr[$p] : $fallbackWt;

                $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                $pieceNetWt     = $pieceGrossWt;
                $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                $pieceMcAmt     = $mcType === 'per_gram'
                                    ? round($pieceNetWt * $mcRate, 2) : round($mcRate, 2);
                $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                $dbTagNo = $pieces > 1
                    ? $tagNo . '-' . str_pad($p + 1, 2, '0', STR_PAD_LEFT)
                    : $tagNo;

                $stockItem = \App\Models\StockItem::create([
                    'tag_no'              => $dbTagNo,
                    'product_type_id'     => $item['product_type_id'],
                    'product_category_id' => $item['product_category_id'] ?? null,
                    'design_type_id'      => $designTypeId,               // ✅ NEW
                    'counter_id'          => $counterId,
                    'product_name'        => $productName,
                    'metal_type'          => $metalItem->metal_type,
                    'purity'              => $purity,
                    'hsn_code'            => $metalItem->hsn_code,
                    'huid_number'         => $pieceHuid,
                    'gross_weight'        => $pieceGrossWt,
                    'wastage_percent'     => $wastagePercent,
                    'wastage_weight'      => $pieceWastageWt,
                    'net_weight'          => $pieceNetWt,
                    'stone_weight'        => 0,
                    'pieces'              => 1,
                    'making_charge_type'  => $mcType,
                    'making_charge_rate'  => $mcRate,
                    'making_charge_amt'   => $pieceMcAmt,
                    'metal_cost'          => $pieceMetalCost,
                    'total_cost'          => $pieceTotalCost,
                    'cost_price'          => $pieceTotalCost,
                    'sale_price'          => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'status'              => 'in_stock',
                    'created_by'          => auth()->id(),
                    'size' => $item['size'] ?? null,
                ]);

                $stockItemIds[] = $stockItem->id;
            }

            $split = \App\Models\PurchaseSplit::create([
                'bulk_purchase_id'      => $purchase->id,
                'bulk_purchase_item_id' => $metalItem->id,
                'product_type_id'       => $item['product_type_id'],
                'design_type_id'        => $designTypeId,                 // ✅ NEW
                'counter_id'            => $counterId,
                'tag_no'                => $tagNo,
                'split_date'            => $request->split_date,
                'weight'                => $grossWeight,
                'wastage_percent'       => $wastagePercent,
                'wastage_weight'        => $wastageWeight,
                'net_weight'            => $netWeight,
                'pieces'                => $pieces,
                'product_name'          => $productName,
                'huid_number'           => $huidNo,
                'making_charge_type'    => $mcType,
                'making_charge_rate'    => $mcRate,
                'making_charge_amt'     => $mcAmt,
                'metal_cost'            => $metalCost,
                'total_cost'            => $totalCost,
                'cost_price'            => $totalCost,
                'sale_price'            => $item['sale_price'] ?? 0,
                'stock_item_id'         => $stockItemIds[0],
                'created_by'            => auth()->id(),
                'size' => $item['size'] ?? null,
            ]);

            $newSplitIds[] = $split->id;
            $metalItem->decrement('remaining_weight', $grossWeight);

            for ($p = 0; $p < $pieces; $p++) {
                $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                ? $wtPieceArr[$p] : $fallbackWt;
                $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                $pieceNetWt     = $pieceGrossWt;
                $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                $pieceMcAmt     = $mcType === 'per_gram'
                                    ? round($pieceNetWt * $mcRate, 2) : round($mcRate, 2);
                $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                $createdSplits[] = [
                    'tag_no'             => $tagNo,
                    'bulk_purchase_item_id' => $metalItem->id,
                    'metal_type'         => ucfirst($metalItem->metal_type),
                    'purity'             => $purity ?? '',
                    'product_type'       => \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? '—',
                    'product_name'       => $productName,
                    'gross_weight'       => $pieceGrossWt,
                    'wastage_percent'    => $wastagePercent,
                    'wastage_weight'     => $pieceWastageWt,
                    'net_weight'         => $pieceNetWt,
                    'making_charge_type' => $mcType,
                    'making_charge_rate' => $mcRate,
                    'making_charge_amt'  => $pieceMcAmt,
                    'metal_cost'         => $pieceMetalCost,
                    'total_cost'         => $pieceTotalCost,
                    'weight'             => $pieceGrossWt,
                    'pieces'             => 1,
                    'sale_price'         => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'huid_number'        => $pieceHuid,
                    'split_id'           => $split->id,
                    'stock_item_id'      => $stockItemIds[$p] ?? $stockItemIds[0],
                    'counter_name'       => $counterName,
                ];
            }
        }

        $purchase->recalcStatus();
    });

    return response()->json([
        'status'   => 'success',
        'message'  => count($createdSplits) . ' label(s) generated & added to stock! 🎉',
        'splits'   => $createdSplits,
        'redirect' => route('purchases.tags', $purchase) . '?splits=' . implode(',', $newSplitIds),
    ]);
}


public function splitStore23_3_26(Request $request, BulkPurchase $purchase)
{
    $request->validate([
        'split_date'                    => 'required|date',
        'items'                         => 'required|array|min:1',
        'items.*.bulk_purchase_item_id' => 'required|exists:bulk_purchase_items,id',
        'items.*.product_type_id'       => 'required|exists:product_types,id',
        'items.*.product_sub_type_id' => 'nullable|exists:product_sub_types,id',
        'items.*.product_category_id'   => 'nullable|exists:product_categories,id',
        'items.*.product_master_id'     => 'nullable|exists:product_masters,id',  // ✅
        'items.*.counter_id'            => 'nullable|exists:counters,id',
        'items.*.design_type_id'        => 'nullable|exists:design_types,id',
        'items.*.weight'                => 'required|numeric|min:0.001',
        'items.*.pieces'                => 'required|integer|min:1',
        'items.*.product_name'          => 'nullable|string|max:255',
        'items.*.purity'                => 'nullable|string|max:50',
        'items.*.huid_number'           => 'nullable|string|max:500',
        'items.*.weight_per_piece'      => 'nullable|string|max:500',
        'items.*.sale_price'            => 'nullable|numeric|min:0',
        'items.*.wastage_percent'       => 'nullable|numeric|min:0|max:50',
        'items.*.making_charge_type'    => 'nullable|in:per_gram,per_piece',
        'items.*.making_charge_rate'    => 'nullable|numeric|min:0',
        'items.*.size'                  => 'nullable|string|max:50',
        'items.*.reference_no' => 'nullable|string|max:100',
    ]);

    $grouped = collect($request->items)->groupBy('bulk_purchase_item_id');
    foreach ($grouped as $itemId => $rows) {
        $metalItem   = \App\Models\BulkPurchaseItem::find($itemId);
        $totalWeight = $rows->sum('weight');
        if ($totalWeight > $metalItem->remaining_weight + 0.0005) {
            return response()->json([
                'status'  => 'error',
                'message' => "Weight ({$totalWeight}g) exceeds remaining ({$metalItem->remaining_weight}g) for {$metalItem->metal_type_label}!",
            ], 422);
        }
    }

    $createdSplits = [];
    $newSplitIds   = [];

    DB::transaction(function () use ($request, $purchase, &$createdSplits, &$newSplitIds) {

        $existingCount = \App\Models\PurchaseSplit::whereHas(
            'bulkPurchaseItem.bulkPurchase',
            fn($q) => $q->where('bulk_purchases.id', $purchase->id)
        )->withTrashed()->count();

        $counter = $existingCount;

        foreach ($request->items as $item) {
            $metalItem = \App\Models\BulkPurchaseItem::find($item['bulk_purchase_item_id']);
            $counter++;

            $pieces = (int) $item['pieces'];
            $tagNo  = \App\Models\PurchaseSplit::generateTagNo($purchase->purchase_no, $counter);
            $purity = $item['purity'] ?? $metalItem->purity ?? null;

            // ✅ Extract product_master_id
            $productMasterId = !empty($item['product_master_id']) ? (int)$item['product_master_id'] : null;

            $wastagePercent = (float)($item['wastage_percent'] ?? 0);
            $grossWeight    = (float)$item['weight'];
            $wastageWeight  = round($grossWeight * $wastagePercent / 100, 3);
            $netWeight      = $grossWeight;

            $mcType = $item['making_charge_type'] ?? 'per_gram';
            $mcRate = (float)($item['making_charge_rate'] ?? 0);
            $mcAmt  = $mcType === 'per_gram'
                        ? round($netWeight * $mcRate, 2)
                        : round($pieces * $mcRate, 2);

            $metalCost = round($netWeight * $metalItem->rate_per_gram, 2);
            $totalCost = round($metalCost + $mcAmt, 2);

            $counterId   = !empty($item['counter_id']) ? (int)$item['counter_id'] : null;
            $counterName = $counterId
                ? optional(\App\Models\Counter::find($counterId))->counter_name
                : null;

            $designTypeId = !empty($item['design_type_id']) ? (int)$item['design_type_id'] : null;

            $huidRaw   = strtoupper(trim($item['huid_number'] ?? ''));
            $huidArray = array_values(array_filter(array_map('trim', explode(',', $huidRaw))));
            $huidNo    = !empty($huidArray) ? implode(',', $huidArray) : null;

            $wtRaw      = trim($item['weight_per_piece'] ?? '');
            $wtPieceArr = array_values(array_filter(array_map('floatval', explode(',', $wtRaw))));
            $fallbackWt = round($grossWeight / $pieces, 3);

            $productName = $item['product_name'] ?? null;
            if (!$productName && $productMasterId) {
                $productName = \App\Models\ProductMaster::find($productMasterId)?->product_name;
            }
            if (!$productName) {
                $productName = \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? 'Jewellery';
            }

            $stockItemIds = [];
            for ($p = 0; $p < $pieces; $p++) {
                $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                ? $wtPieceArr[$p] : $fallbackWt;

                $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                $pieceNetWt     = $pieceGrossWt;
                $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                $pieceMcAmt     = $mcType === 'per_gram'
                                    ? round($pieceNetWt * $mcRate, 2) : round($mcRate, 2);
                $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                $dbTagNo = $pieces > 1
                    ? $tagNo . '-' . str_pad($p + 1, 2, '0', STR_PAD_LEFT)
                    : $tagNo;

                $stockItem = \App\Models\StockItem::create([
                    'tag_no'              => $dbTagNo,
                    'product_type_id'     => $item['product_type_id'],
                    'product_sub_type_id' => !empty($item['product_sub_type_id']) ? (int)$item['product_sub_type_id'] : null,
                    'product_category_id' => $item['product_category_id'] ?? null,
                    'product_master_id'   => $productMasterId,             // ✅ NEW
                    'design_type_id'      => $designTypeId,
                    'counter_id'          => $counterId,
                    'product_name'        => $productName,
                    'metal_type'          => $metalItem->metal_type,
                    'purity'              => $purity,
                    'hsn_code'            => $metalItem->hsn_code,
                    'huid_number'         => $pieceHuid,
                    'gross_weight'        => $pieceGrossWt,
                    'wastage_percent'     => $wastagePercent,
                    'wastage_weight'      => $pieceWastageWt,
                    'net_weight'          => $pieceNetWt,
                    'stone_weight'        => 0,
                    'pieces'              => 1,
                    'making_charge_type'  => $mcType,
                    'making_charge_rate'  => $mcRate,
                    'making_charge_amt'   => $pieceMcAmt,
                    'metal_cost'          => $pieceMetalCost,
                    'total_cost'          => $pieceTotalCost,
                    'cost_price'          => $pieceTotalCost,
                    'sale_price'          => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'status'              => 'in_stock',
                    'created_by'          => auth()->id(),
                    'size'                => $item['size'] ?? null,
                    'reference_no' => $item['reference_no'] ?? null,
                ]);

                $stockItemIds[] = $stockItem->id;
            }

            $split = \App\Models\PurchaseSplit::create([
                'bulk_purchase_id'      => $purchase->id,
                'bulk_purchase_item_id' => $metalItem->id,
                'product_type_id'       => $item['product_type_id'],
                'product_sub_type_id' => !empty($item['product_sub_type_id']) ? (int)$item['product_sub_type_id'] : null,
                'product_master_id'     => $productMasterId,               // ✅ NEW
                'design_type_id'        => $designTypeId,
                'counter_id'            => $counterId,
                'tag_no'                => $tagNo,
                'split_date'            => $request->split_date,
                'weight'                => $grossWeight,
                'wastage_percent'       => $wastagePercent,
                'wastage_weight'        => $wastageWeight,
                'net_weight'            => $netWeight,
                'pieces'                => $pieces,
                'product_name'          => $productName,
                'huid_number'           => $huidNo,
                'making_charge_type'    => $mcType,
                'making_charge_rate'    => $mcRate,
                'making_charge_amt'     => $mcAmt,
                'metal_cost'            => $metalCost,
                'total_cost'            => $totalCost,
                'cost_price'            => $totalCost,
                'sale_price'            => $item['sale_price'] ?? 0,
                'stock_item_id'         => $stockItemIds[0],
                'created_by'            => auth()->id(),
                'size'                  => $item['size'] ?? null,
                'reference_no' => $item['reference_no'] ?? null,
            ]);

            $newSplitIds[] = $split->id;
            $metalItem->decrement('remaining_weight', $grossWeight);

            for ($p = 0; $p < $pieces; $p++) {
                $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                ? $wtPieceArr[$p] : $fallbackWt;
                $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                $pieceNetWt     = $pieceGrossWt;
                $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                $pieceMcAmt     = $mcType === 'per_gram'
                                    ? round($pieceNetWt * $mcRate, 2) : round($mcRate, 2);
                $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                $createdSplits[] = [
                    'tag_no'                => $tagNo,
                    'bulk_purchase_item_id' => $metalItem->id,
                    'metal_type'            => ucfirst($metalItem->metal_type),
                    'purity'                => $purity ?? '',
                    'product_type'          => \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? '—',
                    'product_master_id'     => $productMasterId,           // ✅ NEW
                    'product_name'          => $productName,
                    'gross_weight'          => $pieceGrossWt,
                    'wastage_percent'       => $wastagePercent,
                    'wastage_weight'        => $pieceWastageWt,
                    'net_weight'            => $pieceNetWt,
                    'making_charge_type'    => $mcType,
                    'making_charge_rate'    => $mcRate,
                    'making_charge_amt'     => $pieceMcAmt,
                    'metal_cost'            => $pieceMetalCost,
                    'total_cost'            => $pieceTotalCost,
                    'weight'                => $pieceGrossWt,
                    'pieces'                => 1,
                    'sale_price'            => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'huid_number'           => $pieceHuid,
                    'split_id'              => $split->id,
                    'stock_item_id'         => $stockItemIds[$p] ?? $stockItemIds[0],
                    'counter_name'          => $counterName,
                ];
            }
        }

        $purchase->recalcStatus();
    });

    // ── Activity Log ─────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'purchase',
        action      : 'split',
        recordId    : $purchase->id,
        recordLabel : $purchase->purchase_no,
        oldValues   : [],
        newValues   : [
            'split_date'   => $request->split_date,
            'total_items'  => count($createdSplits),
            'tag_nos'      => implode(', ', array_unique(array_column($createdSplits, 'tag_no'))),
            'metals'       => implode(', ', array_unique(array_column($createdSplits, 'metal_type'))),
            'total_weight' => array_sum(array_column($createdSplits, 'gross_weight')) . 'g',
            'total_pieces' => array_sum(array_column($createdSplits, 'pieces')),
            'total_cost'   => '₹' . number_format(array_sum(array_column($createdSplits, 'total_cost')), 2),
        ],
        note        : count($createdSplits) . ' item(s) split to stock on ' . $request->split_date
    );
    return response()->json([
        'status'   => 'success',
        'message'  => count($createdSplits) . ' label(s) generated & added to stock! 🎉',
        'splits'   => $createdSplits,
        'redirect' => route('purchases.tags', $purchase) . '?splits=' . implode(',', $newSplitIds),
    ]);
}



public function splitStore_28_3_26(Request $request, BulkPurchase $purchase)
{
    $request->validate([
        'split_date'                    => 'required|date',
        'items'                         => 'required|array|min:1',
        'items.*.bulk_purchase_item_id' => 'required|exists:bulk_purchase_items,id',
        'items.*.product_type_id'       => 'required|exists:product_types,id',
        'items.*.product_sub_type_id'   => 'nullable|exists:product_sub_types,id',
        'items.*.product_category_id'   => 'nullable|exists:product_categories,id',
        'items.*.product_master_id'     => 'nullable|exists:product_masters,id',
        'items.*.counter_id'            => 'nullable|exists:counters,id',
        'items.*.design_type_id'        => 'nullable|exists:design_types,id',
        'items.*.weight'                => 'required|numeric|min:0.001',
        'items.*.pieces'                => 'required|integer|min:1',
        'items.*.product_name'          => 'nullable|string|max:255',
        'items.*.purity'                => 'nullable|string|max:50',
        'items.*.huid_number'           => 'nullable|string|max:500',
        'items.*.weight_per_piece'      => 'nullable|string|max:500',
        'items.*.sale_price'            => 'nullable|numeric|min:0',
        'items.*.wastage_percent'       => 'nullable|numeric|min:0|max:50',
        'items.*.making_charge_type'    => 'nullable|in:per_gram,per_piece',
        'items.*.making_charge_rate'    => 'nullable|numeric|min:0',
        'items.*.size'                  => 'nullable|string|max:50',
        'items.*.reference_no'          => 'nullable|string|max:100',
    ]);

    $grouped = collect($request->items)->groupBy('bulk_purchase_item_id');
    foreach ($grouped as $itemId => $rows) {
        $metalItem   = \App\Models\BulkPurchaseItem::find($itemId);
        $totalWeight = $rows->sum('weight');
        if ($totalWeight > $metalItem->remaining_weight + 0.0005) {
            return response()->json([
                'status'  => 'error',
                'message' => "Weight ({$totalWeight}g) exceeds remaining ({$metalItem->remaining_weight}g) for {$metalItem->metal_type_label}!",
            ], 422);
        }
    }

    $createdSplits = [];
    $newSplitIds   = [];

    DB::transaction(function () use ($request, $purchase, &$createdSplits, &$newSplitIds) {

        $existingCount = \App\Models\PurchaseSplit::whereHas(
            'bulkPurchaseItem.bulkPurchase',
            fn($q) => $q->where('bulk_purchases.id', $purchase->id)
        )->withTrashed()->count();

        $counter = $existingCount;

        foreach ($request->items as $item) {
            $metalItem = \App\Models\BulkPurchaseItem::find($item['bulk_purchase_item_id']);
            $counter++;

            $pieces          = (int) $item['pieces'];
            $tagNo           = \App\Models\PurchaseSplit::generateTagNo($purchase->purchase_no, $counter);
            $purity          = $item['purity'] ?? $metalItem->purity ?? null;
            $productMasterId = !empty($item['product_master_id']) ? (int)$item['product_master_id'] : null;
            $wastagePercent  = (float)($item['wastage_percent'] ?? 0);
            $grossWeight     = (float)$item['weight'];
            $wastageWeight   = round($grossWeight * $wastagePercent / 100, 3);
            $netWeight       = $grossWeight;
            $mcType          = $item['making_charge_type'] ?? 'per_gram';
            $mcRate          = (float)($item['making_charge_rate'] ?? 0);
            $mcAmt           = $mcType === 'per_gram'
                                ? round($netWeight * $mcRate, 2)
                                : round($pieces * $mcRate, 2);
            $metalCost       = round($netWeight * $metalItem->rate_per_gram, 2);
            $totalCost       = round($metalCost + $mcAmt, 2);
            $counterId       = !empty($item['counter_id']) ? (int)$item['counter_id'] : null;
            $counterName     = $counterId
                                ? optional(\App\Models\Counter::find($counterId))->counter_name
                                : null;
            $designTypeId    = !empty($item['design_type_id']) ? (int)$item['design_type_id'] : null;
            $huidRaw         = strtoupper(trim($item['huid_number'] ?? ''));
            $huidArray       = array_values(array_filter(array_map('trim', explode(',', $huidRaw))));
            $huidNo          = !empty($huidArray) ? implode(',', $huidArray) : null;
            $wtRaw           = trim($item['weight_per_piece'] ?? '');
            $wtPieceArr      = array_values(array_filter(array_map('floatval', explode(',', $wtRaw))));
            $fallbackWt      = round($grossWeight / $pieces, 3);

            $productName = $item['product_name'] ?? null;
            if (!$productName && $productMasterId) {
                $productName = \App\Models\ProductMaster::find($productMasterId)?->product_name;
            }
            if (!$productName) {
                $productName = \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? 'Jewellery';
            }

            // ── 1. Create PurchaseSplit FIRST ─────────────────────────────
            $split = \App\Models\PurchaseSplit::create([
                'bulk_purchase_id'      => $purchase->id,
                'bulk_purchase_item_id' => $metalItem->id,
                'product_type_id'       => $item['product_type_id'],
                'product_sub_type_id'   => !empty($item['product_sub_type_id']) ? (int)$item['product_sub_type_id'] : null,
                'product_master_id'     => $productMasterId,
                'design_type_id'        => $designTypeId,
                'counter_id'            => $counterId,
                'tag_no'                => $tagNo,
                'split_date'            => $request->split_date,
                'weight'                => $grossWeight,
                'wastage_percent'       => $wastagePercent,
                'wastage_weight'        => $wastageWeight,
                'net_weight'            => $netWeight,
                'pieces'                => $pieces,
                'product_name'          => $productName,
                'huid_number'           => $huidNo,
                'making_charge_type'    => $mcType,
                'making_charge_rate'    => $mcRate,
                'making_charge_amt'     => $mcAmt,
                'metal_cost'            => $metalCost,
                'total_cost'            => $totalCost,
                'cost_price'            => $totalCost,
                'sale_price'            => $item['sale_price'] ?? 0,
                'stock_item_id'         => null, // will update after stock items
                'created_by'            => auth()->id(),
                'size'                  => $item['size'] ?? null,
                'reference_no'          => $item['reference_no'] ?? null,
            ]);

            $newSplitIds[] = $split->id;

            // ── 2. Create StockItems with purchase_split_id ───────────────
            $stockItemIds = [];
            for ($p = 0; $p < $pieces; $p++) {
                $pieceHuid      = $huidArray[$p] ?? ($huidArray[0] ?? null);
                $pieceGrossWt   = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                    ? $wtPieceArr[$p] : $fallbackWt;
                $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                $pieceNetWt     = $pieceGrossWt;
                $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                $pieceMcAmt     = $mcType === 'per_gram'
                                    ? round($pieceNetWt * $mcRate, 2)
                                    : round($mcRate, 2);
                $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                $dbTagNo = $pieces > 1
                    ? $tagNo . '-' . str_pad($p + 1, 2, '0', STR_PAD_LEFT)
                    : $tagNo;

                $stockItem = \App\Models\StockItem::create([
                    'tag_no'              => $dbTagNo,
                    'purchase_split_id'   => $split->id,  // ✅ now we have the split id
                    'product_type_id'     => $item['product_type_id'],
                    'product_sub_type_id' => !empty($item['product_sub_type_id']) ? (int)$item['product_sub_type_id'] : null,
                    'product_category_id' => $item['product_category_id'] ?? null,
                    'product_master_id'   => $productMasterId,
                    'design_type_id'      => $designTypeId,
                    'counter_id'          => $counterId,
                    'product_name'        => $productName,
                    'metal_type'          => $metalItem->metal_type,
                    'purity'              => $purity,
                    'hsn_code'            => $metalItem->hsn_code,
                    'huid_number'         => $pieceHuid,
                    'gross_weight'        => $pieceGrossWt,
                    'wastage_percent'     => $wastagePercent,
                    'wastage_weight'      => $pieceWastageWt,
                    'net_weight'          => $pieceNetWt,
                    'stone_weight'        => 0,
                    'pieces'              => 1,
                    'making_charge_type'  => $mcType,
                    'making_charge_rate'  => $mcRate,
                    'making_charge_amt'   => $pieceMcAmt,
                    'metal_cost'          => $pieceMetalCost,
                    'total_cost'          => $pieceTotalCost,
                    'cost_price'          => $pieceTotalCost,
                    'sale_price'          => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'status'              => 'in_stock',
                    'created_by'          => auth()->id(),
                    'size'                => $item['size'] ?? null,
                    'reference_no'        => $item['reference_no'] ?? null,
                ]);

                $stockItemIds[] = $stockItem->id;

                $createdSplits[] = [
                    'tag_no'                => $tagNo,
                    'bulk_purchase_item_id' => $metalItem->id,
                    'metal_type'            => ucfirst($metalItem->metal_type),
                    'purity'                => $purity ?? '',
                    'product_type'          => \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? '—',
                    'product_master_id'     => $productMasterId,
                    'product_name'          => $productName,
                    'gross_weight'          => $pieceGrossWt,
                    'wastage_percent'       => $wastagePercent,
                    'wastage_weight'        => $pieceWastageWt,
                    'net_weight'            => $pieceNetWt,
                    'making_charge_type'    => $mcType,
                    'making_charge_rate'    => $mcRate,
                    'making_charge_amt'     => $pieceMcAmt,
                    'metal_cost'            => $pieceMetalCost,
                    'total_cost'            => $pieceTotalCost,
                    'weight'                => $pieceGrossWt,
                    'pieces'                => 1,
                    'sale_price'            => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'huid_number'           => $pieceHuid,
                    'split_id'              => $split->id,
                    'stock_item_id'         => $stockItem->id,
                    'counter_name'          => $counterName,
                ];
            }

            // ── 3. Update split with first stock_item_id ──────────────────
            $split->update(['stock_item_id' => $stockItemIds[0]]);

            $metalItem->decrement('remaining_weight', $grossWeight);
        }

        $purchase->recalcStatus();
    });

    // ── Activity Log ──────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'purchase',
        action      : 'split',
        recordId    : $purchase->id,
        recordLabel : $purchase->purchase_no,
        oldValues   : [],
        newValues   : [
            'split_date'   => $request->split_date,
            'total_items'  => count($createdSplits),
            'tag_nos'      => implode(', ', array_unique(array_column($createdSplits, 'tag_no'))),
            'metals'       => implode(', ', array_unique(array_column($createdSplits, 'metal_type'))),
            'total_weight' => array_sum(array_column($createdSplits, 'gross_weight')) . 'g',
            'total_pieces' => array_sum(array_column($createdSplits, 'pieces')),
            'total_cost'   => '₹' . number_format(array_sum(array_column($createdSplits, 'total_cost')), 2),
        ],
        note        : count($createdSplits) . ' item(s) split to stock on ' . $request->split_date
    );

    return response()->json([
        'status'   => 'success',
        'message'  => count($createdSplits) . ' label(s) generated & added to stock! 🎉',
        'splits'   => $createdSplits,
        'redirect' => route('purchases.tags', $purchase) . '?splits=' . implode(',', $newSplitIds),
    ]);
}


public function splitStore(Request $request, BulkPurchase $purchase)
{
    $request->validate([
        'split_date'                    => 'required|date',
        'items'                         => 'required|array|min:1',
        'items.*.bulk_purchase_item_id' => 'required|exists:bulk_purchase_items,id',
        'items.*.product_type_id'       => 'required|exists:product_types,id',
        'items.*.product_sub_type_id'   => 'nullable|exists:product_sub_types,id',
        'items.*.product_category_id'   => 'nullable|exists:product_categories,id',
        'items.*.product_master_id'     => 'nullable|exists:product_masters,id',
        'items.*.counter_id'            => 'nullable|exists:counters,id',
        'items.*.design_type_id'        => 'nullable|exists:design_types,id',
        'items.*.weight'                => 'required|numeric|min:0.001',
        'items.*.pieces'                => 'required|integer|min:1',
        'items.*.product_name'          => 'nullable|string|max:255',
        'items.*.purity'                => 'nullable|string|max:50',
        'items.*.huid_number'           => 'nullable|string|max:500',
        'items.*.weight_per_piece'      => 'nullable|string',
        'items.*.sale_price'            => 'nullable|numeric|min:0',
        'items.*.wastage_percent'       => 'nullable|numeric|min:0|max:50',
        'items.*.making_charge_type'    => 'nullable|in:per_gram,per_piece',
        'items.*.making_charge_rate'    => 'nullable|numeric|min:0',
        'items.*.size'                  => 'nullable|string|max:50',
        'items.*.reference_no'          => 'nullable|string|max:100',
        'items.*.wastage_mode' => 'nullable|in:percent,gram',
    ]);
 
    $grouped = collect($request->items)->groupBy('bulk_purchase_item_id');
    foreach ($grouped as $itemId => $rows) {
        $metalItem   = \App\Models\BulkPurchaseItem::find($itemId);
        $totalWeight = $rows->sum('weight');
        if ($totalWeight > $metalItem->remaining_weight + 0.0005) {
            return response()->json([
                'status'  => 'error',
                'message' => "Weight ({$totalWeight}g) exceeds remaining ({$metalItem->remaining_weight}g) for {$metalItem->metal_type_label}!",
            ], 422);
        }
    }
 
    $createdSplits = [];
    $newSplitIds   = [];
 
    DB::transaction(function () use ($request, $purchase, &$createdSplits, &$newSplitIds) {
 
        $existingCount = \App\Models\PurchaseSplit::whereHas(
            'bulkPurchaseItem.bulkPurchase',
            fn($q) => $q->where('bulk_purchases.id', $purchase->id)
        )->withTrashed()->count();
 
        $counter = $existingCount;
 
        foreach ($request->items as $item) {
 
            // ─────────────────────────────────────────────────────────────────
            // ORNAMENT POOL DETECTION
            // If the chosen category is "Gold Ornaments" or "Silver Ornaments"
            // → send weight to pool instead of normal split/tag flow
            // ─────────────────────────────────────────────────────────────────
            $metalItem = \App\Models\BulkPurchaseItem::find($item['bulk_purchase_item_id']);
            $counter++;
 
            $isOrnamentPool = false;
 
            if (!empty($item['product_category_id'])) {
                $cat = \App\Models\ProductCategory::find($item['product_category_id']);
                if ($cat) {
                    $catNameLower = strtolower(trim($cat->category_name));
                    // Matches "Gold Ornaments", "Silver Ornaments", "Gold Ornament" etc.
                    $isOrnamentPool = str_contains($catNameLower, 'ornament');
                }
            }
 
            if ($isOrnamentPool) {
                // ── Weight check ──────────────────────────────────────────────
                $ornamentWeight = (float)$item['weight'];
                if ($ornamentWeight > $metalItem->remaining_weight + 0.0005) {
                    throw new \Exception(
                        "Ornament weight ({$ornamentWeight}g) exceeds remaining "
                        . "{$metalItem->remaining_weight}g for {$metalItem->metal_type}!"
                    );
                }
 
                // ── Find or create the pool for this metal + purity ───────────
                $pool = \App\Models\OrnamentPool::findOrCreatePool(
                    $metalItem->metal_type,
                    $item['purity'] ?? $metalItem->purity ?? null
                );
 
                // ── Log the entry ─────────────────────────────────────────────
                \App\Models\OrnamentPoolEntry::create([
                    'ornament_pool_id'      => $pool->id,
                    'bulk_purchase_id'      => $purchase->id,
                    'bulk_purchase_item_id' => $metalItem->id,
                     'product_master_id'     => !empty($item['product_master_id'])   // ← ADD THIS
                                ? (int)$item['product_master_id'] 
                                : null,
                    'weight'                => $ornamentWeight,
                    'rate_per_gram'         => $metalItem->rate_per_gram,
                    'entry_date'            => $request->split_date,
                    'notes'                 => $item['notes'] ?? null,
                     'pieces'                => (int)($item['pieces'] ?? 1),  // ← ADD THIS LINE
                    'created_by'            => auth()->id(),
                ]);
 
                // ── Update pool totals ────────────────────────────────────────
                $pool->increment('total_weight',     $ornamentWeight);
                $pool->increment('available_weight', $ornamentWeight);
 
                // ── Reduce bulk purchase item remaining weight ────────────────
                $metalItem->decrement('remaining_weight', $ornamentWeight);
 
                // ── Track for response message ────────────────────────────────
                $createdSplits[] = [
                    'tag_no'       => 'POOL-' . strtoupper($metalItem->metal_type),
                    'product_name' => ucfirst($metalItem->metal_type) . ' Ornament Pool',
                    'metal_type'   => ucfirst($metalItem->metal_type),
                    'gross_weight' => $ornamentWeight,
                    'pieces'       => 1,
                    'is_pool'      => true,  // flag so front-end knows this was a pool entry
                ];
 
                // ── SKIP normal split / stock item creation ───────────────────
                continue;
            }
 
            // ── Normal split flow (unchanged) ─────────────────────────────────
 
            $pieces          = (int) $item['pieces'];
            $tagNo           = \App\Models\PurchaseSplit::generateTagNo($purchase->purchase_no, $counter);
            $purity          = $item['purity'] ?? $metalItem->purity ?? null;
            $productMasterId = !empty($item['product_master_id']) ? (int)$item['product_master_id'] : null;
           $wastageMode    = $item['wastage_mode'] ?? 'percent';
$wastageInput   = (float)($item['wastage_percent'] ?? 0);
$grossWeight    = (float)$item['weight'];
$wastagePercent = $wastageMode === 'gram'
    ? ($grossWeight > 0 ? round($wastageInput / $grossWeight * 100, 4) : 0)  // convert g→% for storage
    : $wastageInput;
$wastageWeight  = $wastageMode === 'gram'
    ? round($wastageInput, 3)
    : round($grossWeight * $wastagePercent / 100, 3);
            $netWeight       = $grossWeight;
            $mcType          = $item['making_charge_type'] ?? 'per_gram';
            $mcRate          = (float)($item['making_charge_rate'] ?? 0);
            $mcAmt           = $mcType === 'per_gram'
                                ? round($netWeight * $mcRate, 2)
                                : round($pieces * $mcRate, 2);
            $metalCost       = round($netWeight * $metalItem->rate_per_gram, 2);
            $totalCost       = round($metalCost + $mcAmt, 2);
            $counterId       = !empty($item['counter_id']) ? (int)$item['counter_id'] : null;
            $counterName     = $counterId
                                ? optional(\App\Models\Counter::find($counterId))->counter_name
                                : null;
            $designTypeId    = !empty($item['design_type_id']) ? (int)$item['design_type_id'] : null;
            $huidRaw         = strtoupper(trim($item['huid_number'] ?? ''));
            $huidArray       = array_values(array_filter(array_map('trim', explode(',', $huidRaw))));
            $huidNo          = !empty($huidArray) ? implode(',', $huidArray) : null;
            $wtRaw           = trim($item['weight_per_piece'] ?? '');
            $wtPieceArr      = array_values(array_filter(array_map('floatval', explode(',', $wtRaw))));
            $fallbackWt      = round($grossWeight / $pieces, 3);
 
            $productName = $item['product_name'] ?? null;
            if (!$productName && $productMasterId) {
                $productName = \App\Models\ProductMaster::find($productMasterId)?->product_name;
            }
            if (!$productName) {
                $productName = \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? 'Jewellery';
            }
 
            // ── 1. Create PurchaseSplit FIRST ─────────────────────────────────
            $split = \App\Models\PurchaseSplit::create([
                'bulk_purchase_id'      => $purchase->id,
                'bulk_purchase_item_id' => $metalItem->id,
                'product_type_id'       => $item['product_type_id'],
                'product_sub_type_id'   => !empty($item['product_sub_type_id']) ? (int)$item['product_sub_type_id'] : null,
                'product_master_id'     => $productMasterId,
                'design_type_id'        => $designTypeId,
                'counter_id'            => $counterId,
                'tag_no'                => $tagNo,
                'split_date'            => $request->split_date,
                'weight'                => $grossWeight,
                'wastage_percent'       => $wastagePercent,
                'wastage_weight'        => $wastageWeight,
                'net_weight'            => $netWeight,
                'pieces'                => $pieces,
                'product_name'          => $productName,
                'huid_number'           => $huidNo,
                'making_charge_type'    => $mcType,
                'making_charge_rate'    => $mcRate,
                'making_charge_amt'     => $mcAmt,
                'metal_cost'            => $metalCost,
                'total_cost'            => $totalCost,
                'cost_price'            => $totalCost,
                'sale_price'            => $item['sale_price'] ?? 0,
                'stock_item_id'         => null, // will update after stock items
                'created_by'            => auth()->id(),
                'size'                  => $item['size'] ?? null,
                'reference_no'          => $item['reference_no'] ?? null,
            ]);
 
            $newSplitIds[] = $split->id;
 
            // ── 2. Create StockItems with purchase_split_id ───────────────────
            $stockItemIds = [];
            for ($p = 0; $p < $pieces; $p++) {
                $pieceHuid      = $huidArray[$p] ?? ($huidArray[0] ?? null);
                $pieceGrossWt   = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                    ? $wtPieceArr[$p] : $fallbackWt;
                $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                $pieceNetWt     = $pieceGrossWt;
                $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                $pieceMcAmt     = $mcType === 'per_gram'
                                    ? round($pieceNetWt * $mcRate, 2)
                                    : round($mcRate, 2);
                $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);
 
                $dbTagNo = $pieces > 1
                    ? $tagNo . '-' . str_pad($p + 1, 2, '0', STR_PAD_LEFT)
                    : $tagNo;
 
                $stockItem = \App\Models\StockItem::create([
                    'tag_no'              => $dbTagNo,
                    'purchase_split_id'   => $split->id,
                    'product_type_id'     => $item['product_type_id'],
                    'product_sub_type_id' => !empty($item['product_sub_type_id']) ? (int)$item['product_sub_type_id'] : null,
                    'product_category_id' => $item['product_category_id'] ?? null,
                    'product_master_id'   => $productMasterId,
                    'design_type_id'      => $designTypeId,
                    'counter_id'          => $counterId,
                    'product_name'        => $productName,
                    'metal_type'          => $metalItem->metal_type,
                    'purity'              => $purity,
                    'hsn_code'            => $metalItem->hsn_code,
                    'huid_number'         => $pieceHuid,
                    'gross_weight'        => $pieceGrossWt,
                    'wastage_percent'     => $wastagePercent,
                    'wastage_weight'      => $pieceWastageWt,
                    'net_weight'          => $pieceNetWt,
                    'stone_weight'        => 0,
                    'pieces'              => 1,
                    'making_charge_type'  => $mcType,
                    'making_charge_rate'  => $mcRate,
                    'making_charge_amt'   => $pieceMcAmt,
                    'metal_cost'          => $pieceMetalCost,
                    'total_cost'          => $pieceTotalCost,
                    'cost_price'          => $pieceTotalCost,
                    'sale_price'          => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'status'              => 'in_stock',
                    'created_by'          => auth()->id(),
                    'size'                => $item['size'] ?? null,
                    'reference_no'        => $item['reference_no'] ?? null,
                ]);
 
                $stockItemIds[] = $stockItem->id;
 
                $createdSplits[] = [
                    'tag_no'                => $tagNo,
                    'bulk_purchase_item_id' => $metalItem->id,
                    'metal_type'            => ucfirst($metalItem->metal_type),
                    'purity'                => $purity ?? '',
                    'product_type'          => \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? '—',
                    'product_master_id'     => $productMasterId,
                    'product_name'          => $productName,
                    'gross_weight'          => $pieceGrossWt,
                    'wastage_percent'       => $wastagePercent,
                    'wastage_weight'        => $pieceWastageWt,
                    'net_weight'            => $pieceNetWt,
                    'making_charge_type'    => $mcType,
                    'making_charge_rate'    => $mcRate,
                    'making_charge_amt'     => $pieceMcAmt,
                    'metal_cost'            => $pieceMetalCost,
                    'total_cost'            => $pieceTotalCost,
                    'weight'                => $pieceGrossWt,
                    'pieces'                => 1,
                    'sale_price'            => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'huid_number'           => $pieceHuid,
                    'split_id'              => $split->id,
                    'stock_item_id'         => $stockItem->id,
                    'counter_name'          => $counterName,
                ];
            }
 
            // ── 3. Update split with first stock_item_id ──────────────────────
            $split->update(['stock_item_id' => $stockItemIds[0]]);
 
            $metalItem->decrement('remaining_weight', $grossWeight);
        }
 
        $purchase->recalcStatus();
    });
 
    // ── Activity Log ──────────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'purchase',
        action      : 'split',
        recordId    : $purchase->id,
        recordLabel : $purchase->purchase_no,
        oldValues   : [],
        newValues   : [
            'split_date'   => $request->split_date,
            'total_items'  => count($createdSplits),
            'tag_nos'      => implode(', ', array_unique(array_column($createdSplits, 'tag_no'))),
            'metals'       => implode(', ', array_unique(array_column($createdSplits, 'metal_type'))),
            'total_weight' => array_sum(array_column($createdSplits, 'gross_weight')) . 'g',
            'total_pieces' => array_sum(array_column($createdSplits, 'pieces')),
            'total_cost'   => '₹' . number_format(array_sum(array_column($createdSplits, 'total_cost')), 2),
        ],
        note        : count($createdSplits) . ' item(s) split to stock on ' . $request->split_date
    );
 
    // ── Separate pool entries from normal splits for response ─────────────────
    $poolEntries   = array_filter($createdSplits, fn($s) => !empty($s['is_pool']));
    $normalSplits  = array_filter($createdSplits, fn($s) =>  empty($s['is_pool']));
 
    $message = '';
    if (count($normalSplits) > 0) {
        $message .= count($normalSplits) . ' label(s) generated & added to stock! 🎉';
    }
    if (count($poolEntries) > 0) {
        if ($message) $message .= ' | ';
        $message .= count($poolEntries) . ' item(s) added to Ornament Pool. 🪙';
    }
 
    return response()->json([
    'status'   => 'success',
    'message'  => $message,
    'splits'   => $createdSplits,
    'redirect' => !empty($newSplitIds)
                    ? route('purchases.tags', $purchase) . '?splits=' . implode(',', $newSplitIds)
                    : route('purchases.show', $purchase),  // ← redirect to purchase view when only pool entries
]);
}


public function huidCheck(Request $request)
{


    $huid = strtoupper(trim($request->query('huid', '')));

    if (strlen($huid) < 4) {
        return response()->json(['exists' => false]);
    }

    $stock = \App\Models\StockItem::where('huid_number', $huid)
                ->whereNull('deleted_at')
                ->select('tag_no')
                ->first();

    return response()->json([
        'exists' => (bool) $stock,
        'tag_no' => $stock?->tag_no,
    ]);
}



















    // ══════════════════════════════════════════════
    // SPLIT STORE — with Wastage + Making Charge
    // ══════════════════════════════════════════════
    public function splitStoreold(Request $request, BulkPurchase $purchase)
    {
        $request->validate([
            'split_date'                       => 'required|date',
            'items'                            => 'required|array|min:1',
            'items.*.bulk_purchase_item_id'    => 'required|exists:bulk_purchase_items,id',
            'items.*.product_type_id'          => 'required|exists:product_types,id',
            'items.*.product_category_id'      => 'nullable|exists:product_categories,id',
            'items.*.product_master_id'        => 'nullable|exists:product_masters,id',
            'items.*.weight'                   => 'required|numeric|min:0.001',
            'items.*.pieces'                   => 'required|integer|min:1',
            'items.*.product_name'             => 'nullable|string|max:255',
            'items.*.purity'                   => 'nullable|string|max:50',
            'items.*.huid_number'              => 'nullable|string|max:500',
            'items.*.weight_per_piece'         => 'nullable|string|max:500',
            'items.*.sale_price'               => 'nullable|numeric|min:0',
            // New fields
            'items.*.wastage_percent'          => 'nullable|numeric|min:0|max:50',
            'items.*.making_charge_type'       => 'nullable|in:per_gram,per_piece',
            'items.*.making_charge_rate'       => 'nullable|numeric|min:0',
        ]);

        // Server-side weight validation per metal line
        $grouped = collect($request->items)->groupBy('bulk_purchase_item_id');
        foreach ($grouped as $itemId => $rows) {
            $metalItem   = \App\Models\BulkPurchaseItem::find($itemId);
            $totalWeight = $rows->sum('weight');
            if ($totalWeight > $metalItem->remaining_weight + 0.0005) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Weight ({$totalWeight}g) exceeds remaining ({$metalItem->remaining_weight}g) for {$metalItem->metal_type_label}!",
                ], 422);
            }
        }

        $createdSplits = [];

        DB::transaction(function () use ($request, $purchase, &$createdSplits) {

            $existingCount = \App\Models\PurchaseSplit::whereHas(
                'bulkPurchaseItem.bulkPurchase',
                fn($q) => $q->where('bulk_purchases.id', $purchase->id)
            )->withTrashed()->count();

            $counter = $existingCount;

            foreach ($request->items as $item) {
                $metalItem = \App\Models\BulkPurchaseItem::find($item['bulk_purchase_item_id']);
                $counter++;

                $pieces = (int) $item['pieces'];
                $tagNo  = \App\Models\PurchaseSplit::generateTagNo($purchase->purchase_no, $counter);
                $purity = $item['purity'] ?? $metalItem->purity ?? null;

                // ── Wastage Calculations ──────────────────────────────────
                $wastagePercent = (float)($item['wastage_percent'] ?? 0);
                $grossWeight    = (float)$item['weight'];
                $wastageWeight  = round($grossWeight * $wastagePercent / 100, 3);
                $netWeight      = round($grossWeight - $wastageWeight, 3);

                // ── Making Charge Calculations ────────────────────────────
                $mcType    = $item['making_charge_type'] ?? 'per_gram';
                $mcRate    = (float)($item['making_charge_rate'] ?? 0);
                $mcAmt     = $mcType === 'per_gram'
                                ? round($netWeight * $mcRate, 2)
                                : round($pieces * $mcRate, 2);

                // ── Cost Calculations ─────────────────────────────────────
                $metalCost = round($netWeight * $metalItem->rate_per_gram, 2);
                $totalCost = round($metalCost + $mcAmt, 2);

                // ── Per-piece calculations ────────────────────────────────
                $metalCostPerPiece = round($metalCost / $pieces, 2);
                $mcAmtPerPiece     = round($mcAmt / $pieces, 2);
                $totalCostPerPiece = round($totalCost / $pieces, 2);
                $netWtPerPiece     = round($netWeight / $pieces, 3);
                $wastageWtPerPiece = round($wastageWeight / $pieces, 3);

                // ── Parse per-piece HUIDs ─────────────────────────────────
                $huidRaw   = strtoupper(trim($item['huid_number'] ?? ''));
                $huidArray = array_values(array_filter(array_map('trim', explode(',', $huidRaw))));
                $huidNo    = !empty($huidArray) ? implode(',', $huidArray) : null;

                // ── Parse per-piece weights ───────────────────────────────
                $wtRaw      = trim($item['weight_per_piece'] ?? '');
                $wtPieceArr = array_values(array_filter(array_map('floatval', explode(',', $wtRaw))));
                $fallbackWt = round($grossWeight / $pieces, 3);

                // ── Resolve product name ──────────────────────────────────
                $productName = $item['product_name'] ?? null;
                if (!$productName && !empty($item['product_master_id'])) {
                    $productName = \App\Models\ProductMaster::find($item['product_master_id'])?->product_name;
                }
                if (!$productName) {
                    $productName = \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? 'Jewellery';
                }

                // ── Create ONE StockItem per piece ────────────────────────
                $stockItemIds = [];
                for ($p = 0; $p < $pieces; $p++) {
                    $pieceHuid  = $huidArray[$p] ?? ($huidArray[0] ?? null);
                    $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                    ? $wtPieceArr[$p]
                                    : $fallbackWt;

                    // Net weight per piece based on actual piece gross weight
                    $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                    $pieceNetWt     = round($pieceGrossWt - $pieceWastageWt, 3);
                    $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                    $pieceMcAmt     = $mcType === 'per_gram'
                                        ? round($pieceNetWt * $mcRate, 2)
                                        : round($mcRate, 2); // per piece = flat rate per piece
                    $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                    $pieceTagNo = $pieces > 1
                                    ? $tagNo . '-' . str_pad($p + 1, 2, '0', STR_PAD_LEFT)
                                    : $tagNo;

                    $stockItem = \App\Models\StockItem::create([
                        'tag_no'              => $pieceTagNo,
                        'product_type_id'     => $item['product_type_id'],
                        'product_category_id' => $item['product_category_id'] ?? null,
                        'product_name'        => $productName,
                        'metal_type'          => $metalItem->metal_type,
                        'purity'              => $purity,
                        'hsn_code'            => $metalItem->hsn_code,
                        'huid_number'         => $pieceHuid,
                        'gross_weight'        => $pieceGrossWt,
                        'wastage_percent'     => $wastagePercent,
                        'wastage_weight'      => $pieceWastageWt,
                        'net_weight'          => $pieceNetWt,
                        'stone_weight'        => 0,
                        'pieces'              => 1,
                        'making_charge_type'  => $mcType,
                        'making_charge_rate'  => $mcRate,
                        'making_charge_amt'   => $pieceMcAmt,
                        'metal_cost'          => $pieceMetalCost,
                        'total_cost'          => $pieceTotalCost,
                        'cost_price'          => $pieceTotalCost,   // ✅ true cost
                        'sale_price'          => round(($item['sale_price'] ?? 0) / $pieces, 2),
                        'status'              => 'in_stock',
                        'created_by'          => auth()->id(),
                    ]);

                    $stockItemIds[] = $stockItem->id;
                }

                // ── Create ONE PurchaseSplit record per row ───────────────
                $split = \App\Models\PurchaseSplit::create([
                    'bulk_purchase_id'      => $purchase->id,
                    'bulk_purchase_item_id' => $metalItem->id,
                    'product_type_id'       => $item['product_type_id'],
                    'tag_no'                => $tagNo,
                    'split_date'            => $request->split_date,
                    'weight'                => $grossWeight,
                    'wastage_percent'       => $wastagePercent,
                    'wastage_weight'        => $wastageWeight,
                    'net_weight'            => $netWeight,
                    'pieces'                => $pieces,
                    'product_name'          => $productName,
                    'huid_number'           => $huidNo,
                    'making_charge_type'    => $mcType,
                    'making_charge_rate'    => $mcRate,
                    'making_charge_amt'     => $mcAmt,
                    'metal_cost'            => $metalCost,
                    'total_cost'            => $totalCost,
                    'cost_price'            => $totalCost,
                    'sale_price'            => $item['sale_price'] ?? 0,
                    'stock_item_id'         => $stockItemIds[0],
                    'created_by'            => auth()->id(),
                ]);

                $metalItem->decrement('remaining_weight', $grossWeight);

                // ── Build QR label array — ONE label per piece ─────────────
                for ($p = 0; $p < $pieces; $p++) {
                    $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                    $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                    ? $wtPieceArr[$p]
                                    : $fallbackWt;
                    $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                    $pieceNetWt     = round($pieceGrossWt - $pieceWastageWt, 3);
                    $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                    $pieceMcAmt     = $mcType === 'per_gram'
                                        ? round($pieceNetWt * $mcRate, 2)
                                        : round($mcRate, 2);
                    $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);
                    $pieceTagNo     = $pieces > 1
                                        ? $tagNo . '-' . str_pad($p + 1, 2, '0', STR_PAD_LEFT)
                                        : $tagNo;

                    $createdSplits[] = [
                        'tag_no'                => $pieceTagNo,
                        'bulk_purchase_item_id' => $metalItem->id,
                        'metal_type'            => ucfirst($metalItem->metal_type),
                        'purity'                => $purity ?? '',
                        'product_type'          => \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? '—',
                        'product_name'          => $productName,
                        'gross_weight'          => $pieceGrossWt,
                        'wastage_percent'       => $wastagePercent,
                        'wastage_weight'        => $pieceWastageWt,
                        'net_weight'            => $pieceNetWt,
                        'making_charge_type'    => $mcType,
                        'making_charge_rate'    => $mcRate,
                        'making_charge_amt'     => $pieceMcAmt,
                        'metal_cost'            => $pieceMetalCost,
                        'total_cost'            => $pieceTotalCost,
                        'weight'                => $pieceGrossWt,  // for QR label compat
                        'pieces'                => 1,
                        'sale_price'            => round(($item['sale_price'] ?? 0) / $pieces, 2),
                        'huid_number'           => $pieceHuid,
                        'split_id'              => $split->id,
                        'stock_item_id'         => $stockItemIds[$p] ?? $stockItemIds[0],
                    ];
                }
            }

            $purchase->recalcStatus();
        });

        return response()->json([
            'status'   => 'success',
            'message'  => count($createdSplits) . ' label(s) generated & added to stock! 🎉',
            'splits'   => $createdSplits,
            'redirect' => route('purchases.show', $purchase),
        ]);
    }
  

// ============================================================
// FIXED splitStore() — Wastage % is stored but does NOT
// reduce gross weight. Net weight = Gross weight always.
// ============================================================

public function splitStoreoldd(Request $request, BulkPurchase $purchase)
{
    $request->validate([
        'split_date'                    => 'required|date',
        'items'                         => 'required|array|min:1',
        'items.*.bulk_purchase_item_id' => 'required|exists:bulk_purchase_items,id',
        'items.*.product_type_id'       => 'required|exists:product_types,id',
        'items.*.product_category_id'   => 'nullable|exists:product_categories,id',
        'items.*.product_master_id'     => 'nullable|exists:product_masters,id',
        'items.*.weight'                => 'required|numeric|min:0.001',
        'items.*.pieces'                => 'required|integer|min:1',
        'items.*.product_name'          => 'nullable|string|max:255',
        'items.*.purity'                => 'nullable|string|max:50',
        'items.*.huid_number'           => 'nullable|string|max:500',
        'items.*.weight_per_piece'      => 'nullable|string|max:500',
        'items.*.sale_price'            => 'nullable|numeric|min:0',
        'items.*.wastage_percent'       => 'nullable|numeric|min:0|max:50',
        'items.*.making_charge_type'    => 'nullable|in:per_gram,per_piece',
        'items.*.making_charge_rate'    => 'nullable|numeric|min:0',
    ]);

    $grouped = collect($request->items)->groupBy('bulk_purchase_item_id');
    foreach ($grouped as $itemId => $rows) {
        $metalItem   = \App\Models\BulkPurchaseItem::find($itemId);
        $totalWeight = $rows->sum('weight');
        if ($totalWeight > $metalItem->remaining_weight + 0.0005) {
            return response()->json([
                'status'  => 'error',
                'message' => "Weight ({$totalWeight}g) exceeds remaining ({$metalItem->remaining_weight}g) for {$metalItem->metal_type_label}!",
            ], 422);
        }
    }

    $createdSplits = [];
    $newSplitIds   = []; // ✅NEW

    DB::transaction(function () use ($request, $purchase, &$createdSplits, &$newSplitIds) { // ✅NEW — add &$newSplitIds

        $existingCount = \App\Models\PurchaseSplit::whereHas(
            'bulkPurchaseItem.bulkPurchase',
            fn($q) => $q->where('bulk_purchases.id', $purchase->id)
        )->withTrashed()->count();

        $counter = $existingCount;

        foreach ($request->items as $item) {
            $metalItem = \App\Models\BulkPurchaseItem::find($item['bulk_purchase_item_id']);
            $counter++;

            $pieces = (int) $item['pieces'];
            $tagNo  = \App\Models\PurchaseSplit::generateTagNo($purchase->purchase_no, $counter);
            $purity = $item['purity'] ?? $metalItem->purity ?? null;

            $wastagePercent = (float)($item['wastage_percent'] ?? 0);
            $grossWeight    = (float)$item['weight'];
            $wastageWeight  = round($grossWeight * $wastagePercent / 100, 3);
            $netWeight      = $grossWeight;

            $mcType = $item['making_charge_type'] ?? 'per_gram';
            $mcRate = (float)($item['making_charge_rate'] ?? 0);
            $mcAmt  = $mcType === 'per_gram'
                        ? round($netWeight * $mcRate, 2)
                        : round($pieces * $mcRate, 2);

            $metalCost = round($netWeight * $metalItem->rate_per_gram, 2);
            $totalCost = round($metalCost + $mcAmt, 2);

            $huidRaw   = strtoupper(trim($item['huid_number'] ?? ''));
            $huidArray = array_values(array_filter(array_map('trim', explode(',', $huidRaw))));
            $huidNo    = !empty($huidArray) ? implode(',', $huidArray) : null;

            $wtRaw      = trim($item['weight_per_piece'] ?? '');
            $wtPieceArr = array_values(array_filter(array_map('floatval', explode(',', $wtRaw))));
            $fallbackWt = round($grossWeight / $pieces, 3);

            $productName = $item['product_name'] ?? null;
            if (!$productName && !empty($item['product_master_id'])) {
                $productName = \App\Models\ProductMaster::find($item['product_master_id'])?->product_name;
            }
            if (!$productName) {
                $productName = \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? 'Jewellery';
            }

            $stockItemIds = [];
            for ($p = 0; $p < $pieces; $p++) {
                $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                ? $wtPieceArr[$p] : $fallbackWt;

                $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                $pieceNetWt     = $pieceGrossWt;
                $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                $pieceMcAmt     = $mcType === 'per_gram'
                                    ? round($pieceNetWt * $mcRate, 2) : round($mcRate, 2);
                $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                $dbTagNo = $pieces > 1
                    ? $tagNo . '-' . str_pad($p + 1, 2, '0', STR_PAD_LEFT)
                    : $tagNo;

                $stockItem = \App\Models\StockItem::create([
                    'tag_no'              => $dbTagNo,
                    'product_type_id'     => $item['product_type_id'],
                    'product_category_id' => $item['product_category_id'] ?? null,
                    'product_name'        => $productName,
                    'metal_type'          => $metalItem->metal_type,
                    'purity'              => $purity,
                    'hsn_code'            => $metalItem->hsn_code,
                    'huid_number'         => $pieceHuid,
                    'gross_weight'        => $pieceGrossWt,
                    'wastage_percent'     => $wastagePercent,
                    'wastage_weight'      => $pieceWastageWt,
                    'net_weight'          => $pieceNetWt,
                    'stone_weight'        => 0,
                    'pieces'              => 1,
                    'making_charge_type'  => $mcType,
                    'making_charge_rate'  => $mcRate,
                    'making_charge_amt'   => $pieceMcAmt,
                    'metal_cost'          => $pieceMetalCost,
                    'total_cost'          => $pieceTotalCost,
                    'cost_price'          => $pieceTotalCost,
                    'sale_price'          => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'status'              => 'in_stock',
                    'created_by'          => auth()->id(),
                ]);

                $stockItemIds[] = $stockItem->id;
            }

            $split = \App\Models\PurchaseSplit::create([
                'bulk_purchase_id'      => $purchase->id,
                'bulk_purchase_item_id' => $metalItem->id,
                'product_type_id'       => $item['product_type_id'],
                'tag_no'                => $tagNo,
                'split_date'            => $request->split_date,
                'weight'                => $grossWeight,
                'wastage_percent'       => $wastagePercent,
                'wastage_weight'        => $wastageWeight,
                'net_weight'            => $netWeight,
                'pieces'                => $pieces,
                'product_name'          => $productName,
                'huid_number'           => $huidNo,
                'making_charge_type'    => $mcType,
                'making_charge_rate'    => $mcRate,
                'making_charge_amt'     => $mcAmt,
                'metal_cost'            => $metalCost,
                'total_cost'            => $totalCost,
                'cost_price'            => $totalCost,
                'sale_price'            => $item['sale_price'] ?? 0,
                'stock_item_id'         => $stockItemIds[0],
                'created_by'            => auth()->id(),
            ]);

            $newSplitIds[] = $split->id; // ✅NEW — track this split ID

            $metalItem->decrement('remaining_weight', $grossWeight);

            for ($p = 0; $p < $pieces; $p++) {
                $pieceHuid    = $huidArray[$p] ?? ($huidArray[0] ?? null);
                $pieceGrossWt = (isset($wtPieceArr[$p]) && $wtPieceArr[$p] > 0)
                                ? $wtPieceArr[$p] : $fallbackWt;
                $pieceWastageWt = round($pieceGrossWt * $wastagePercent / 100, 3);
                $pieceNetWt     = $pieceGrossWt;
                $pieceMetalCost = round($pieceNetWt * $metalItem->rate_per_gram, 2);
                $pieceMcAmt     = $mcType === 'per_gram'
                                    ? round($pieceNetWt * $mcRate, 2) : round($mcRate, 2);
                $pieceTotalCost = round($pieceMetalCost + $pieceMcAmt, 2);

                $createdSplits[] = [
                    'tag_no'             => $tagNo,
                    'bulk_purchase_item_id' => $metalItem->id,
                    'metal_type'         => ucfirst($metalItem->metal_type),
                    'purity'             => $purity ?? '',
                    'product_type'       => \App\Models\ProductType::find($item['product_type_id'])?->type_name ?? '—',
                    'product_name'       => $productName,
                    'gross_weight'       => $pieceGrossWt,
                    'wastage_percent'    => $wastagePercent,
                    'wastage_weight'     => $pieceWastageWt,
                    'net_weight'         => $pieceNetWt,
                    'making_charge_type' => $mcType,
                    'making_charge_rate' => $mcRate,
                    'making_charge_amt'  => $pieceMcAmt,
                    'metal_cost'         => $pieceMetalCost,
                    'total_cost'         => $pieceTotalCost,
                    'weight'             => $pieceGrossWt,
                    'pieces'             => 1,
                    'sale_price'         => round(($item['sale_price'] ?? 0) / $pieces, 2),
                    'huid_number'        => $pieceHuid,
                    'split_id'           => $split->id,
                    'stock_item_id'      => $stockItemIds[$p] ?? $stockItemIds[0],
                ];
            }
        }

        $purchase->recalcStatus();
    });

    return response()->json([
        'status'   => 'success',
        'message'  => count($createdSplits) . ' label(s) generated & added to stock! 🎉',
        'splits'   => $createdSplits,
        // ✅NEW — only show tags from THIS split session
        'redirect' => route('purchases.tags', $purchase) . '?splits=' . implode(',', $newSplitIds),
    ]);
}









public function tagsold(BulkPurchase $purchase, Request $request)
{
    $purchase->load(['supplier']);

    $query = \App\Models\PurchaseSplit::where('bulk_purchase_id', $purchase->id)
        ->with(['productType', 'stockItem'])
        ->orderBy('id');

    // ✅ Filter to only new splits when ?splits=1,2,3 is in URL
    if ($request->filled('splits')) {
        $ids = array_filter(array_map('intval', explode(',', $request->splits)));
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }
    }

    $splits  = $query->get();
    $tagRows = collect();

    foreach ($splits as $split) {
        if ($split->pieces > 1) {
            $stockItems = \App\Models\StockItem::where('tag_no', 'like', $split->tag_no . '-%')
                ->orderBy('tag_no')->get();
        } else {
            $stockItems = \App\Models\StockItem::where('tag_no', $split->tag_no)->get();
        }

        foreach ($stockItems as $si) {
            $tagRows->push((object) [
                'split_id'          => $split->id,
                'stock_item_id'     => $si->id,
                'display_tag_no'    => $split->tag_no,   // base tag shown on label
                'db_tag_no'         => $si->tag_no,      // with suffix inside QR
                'product_name'      => $si->product_name,
                'product_type'      => optional($split->productType)->type_name
                                        ?? $si->product_name ?? 'Jewellery',
                'purity'            => $si->purity,
                'metal_type'        => $si->metal_type,
                'huid_number'       => $si->huid_number,
                'gross_weight'      => $si->gross_weight,
                'net_weight'        => $si->net_weight,
                'wastage_percent'   => $si->wastage_percent,
                'wastage_weight'    => $si->wastage_weight,
                'metal_cost'        => $si->metal_cost,
                'making_charge_amt' => $si->making_charge_amt,
                'total_cost'        => $si->total_cost,
                'sale_price'        => $si->sale_price,
                'pieces'            => 1,
            ]);
        }
    }

    // Pass "view all" URL for toolbar button
    $allTagsUrl = route('purchases.tags', $purchase);

    return view('purchases.tags', compact('purchase', 'tagRows', 'allTagsUrl'));
}

public function tags23_3_26(BulkPurchase $purchase, Request $request)
{
    $purchase->load(['supplier']);

   $query = \App\Models\PurchaseSplit::where('bulk_purchase_id', $purchase->id)
    ->with(['productType', 'stockItem', 'designType', 'productMaster'])  // ✅ ADD
    ->orderBy('id');

    // Filter to only new splits when ?splits=1,2,3 in URL
    if ($request->filled('splits')) {
        $ids = array_filter(array_map('intval', explode(',', $request->splits)));
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }
    }

    $splits  = $query->get();
    $tagRows = collect();

    foreach ($splits as $split) {
        if ($split->pieces > 1) {
            $stockItems = \App\Models\StockItem::where('tag_no', 'like', $split->tag_no . '-%')
                ->orderBy('tag_no')->get();
        } else {
            $stockItems = \App\Models\StockItem::where('tag_no', $split->tag_no)->get();
        }

        // Resolve design type name once per split
        $designTypeId   = $split->design_type_id ?? null;
        $designTypeName = null;
        if ($designTypeId) {
            $designTypeName = optional($split->designType)->design_name;
        }

        foreach ($stockItems as $si) {
            $tagRows->push((object) [
                'split_id'           => $split->id,
                'stock_item_id'      => $si->id,
                'display_tag_no'     => $split->tag_no,
                'db_tag_no'          => $si->tag_no,
               'product_name'       => $split->productMaster?->product_name ?? $si->product_name,  // ✅
                'product_type'       => optional($split->productType)->type_name
                                         ?? $si->product_name ?? 'Jewellery',
                'purity'             => $si->purity,
                'metal_type'         => $si->metal_type,
                'huid_number'        => $si->huid_number,
                'gross_weight'       => $si->gross_weight,
                'net_weight'         => $si->net_weight,
                'wastage_percent'    => $si->wastage_percent,
                'wastage_weight'     => $si->wastage_weight,
                'metal_cost'         => $si->metal_cost,
                'making_charge_amt'  => $si->making_charge_amt,
                'total_cost'         => $si->total_cost,
                'sale_price'         => $si->sale_price,
                'pieces'             => 1,
                // ✅ Design type fields
                'design_type_id'     => $designTypeId,
                'design_type_name'   => $designTypeName,
                'size' => $si->size ?? null,
                'reference_no'       => $split->reference_no ?? null,
            ]);
        }
    }

    $allTagsUrl = route('purchases.tags', $purchase);

    return view('purchases.tags', compact('purchase', 'tagRows', 'allTagsUrl'));
}

public function tags(BulkPurchase $purchase, Request $request)
{
    $purchase->load(['supplier']);
 
    $query = \App\Models\PurchaseSplit::where('bulk_purchase_id', $purchase->id)
        ->with([
            'productType',
            'stockItem',
            'designType',
            'productMaster',
            'productSubType',    // ← ADD
        ])
        ->orderBy('id');
 
    if ($request->filled('splits')) {
        $ids = array_filter(array_map('intval', explode(',', $request->splits)));
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }
    }
 
    $splits  = $query->get();
    $tagRows = collect();
 
   foreach ($splits as $split) {
    $designTypeId   = $split->design_type_id ?? null;
    $designTypeName = $designTypeId ? optional($split->designType)->design_name : null;
    $subTypeName    = optional($split->productSubType)->sub_type_name;
    $subTypeCode    = optional($split->productSubType)->sub_type_code;

    if ($split->pieces > 1) {
        // Fetch all child stock items
        $stockItems = \App\Models\StockItem::where('tag_no', 'like', $split->tag_no . '-%')
            ->orderBy('tag_no')->get();

        // Combine all HUIDs into one string
        $combinedHuid = $stockItems
            ->pluck('huid_number')
            ->filter()
            ->implode(', ');

        // Use first stock item for other fields, but show combined HUID
        $firstItem = $stockItems->first();

        $tagRows->push((object) [
            'split_id'          => $split->id,
            'stock_item_id'     => $firstItem->id,
            'display_tag_no'    => $split->tag_no,
            'db_tag_no'         => $split->tag_no, // no -01/-02 suffix
            'product_name'      => $split->productMaster?->product_name ?? $firstItem->product_name,
            'product_type'      => optional($split->productType)->type_name ?? $firstItem->product_name ?? 'Jewellery',
            'sub_type_name'     => $subTypeName,
            'sub_type_code'     => $subTypeCode,
          'purity' => $split->productMaster?->purity ?? "",
            'metal_type'        => $firstItem->metal_type,
            'huid_number'       => $combinedHuid ?: null, // "HUID1, HUID2"
            'gross_weight'      => $split->weight,        // total weight from split
            'net_weight'        => $split->net_weight,
            'wastage_percent'   => $split->wastage_percent,
            'wastage_weight'    => $split->wastage_weight,
            'metal_cost'        => $split->metal_cost,
            'making_charge_amt' => $split->making_charge_amt,
            'total_cost'        => $split->total_cost,
            'sale_price'        => $split->sale_price,
            'pieces'            => $split->pieces,        // show actual pieces count
            'design_type_id'    => $designTypeId,
            'design_type_name'  => $designTypeName,
            'size'              => $firstItem->size ?? null,
            'reference_no'      => $split->reference_no ?? null,
        ]);

    } else {
        // Single piece — original logic unchanged
        $si = \App\Models\StockItem::where('tag_no', $split->tag_no)->first();
        if (!$si) continue;

        $tagRows->push((object) [
            'split_id'          => $split->id,
            'stock_item_id'     => $si->id,
            'display_tag_no'    => $split->tag_no,
            'db_tag_no'         => $si->tag_no,
            'product_name'      => $split->productMaster?->product_name ?? $si->product_name,
            'product_type'      => optional($split->productType)->type_name ?? $si->product_name ?? 'Jewellery',
            'sub_type_name'     => $subTypeName,
            'sub_type_code'     => $subTypeCode,
              'purity' => $split->productMaster?->purity ?? "",
            'metal_type'        => $si->metal_type,
            'huid_number'       => $si->huid_number,
            'gross_weight'      => $si->gross_weight,
            'net_weight'        => $si->net_weight,
            'wastage_percent'   => $si->wastage_percent,
            'wastage_weight'    => $si->wastage_weight,
            'metal_cost'        => $si->metal_cost,
            'making_charge_amt' => $si->making_charge_amt,
            'total_cost'        => $si->total_cost,
            'sale_price'        => $si->sale_price,
            'pieces'            => 1,
            'design_type_id'    => $designTypeId,
            'design_type_name'  => $designTypeName,
            'size'              => $si->size ?? null,
            'reference_no'      => $split->reference_no ?? null,
        ]);
    }
}
    $allTagsUrl = route('purchases.tags', $purchase);
 
    return view('purchases.tags', compact('purchase', 'tagRows', 'allTagsUrl'));
}
















}