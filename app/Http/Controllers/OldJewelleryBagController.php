<?php
// app/Http/Controllers/OldJewelleryBagController.php
namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\OldJewelleryBag;
use App\Models\OldJewelleryItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\BulkPurchase;
use App\Models\BulkPurchaseItem;


class OldJewelleryBagController extends Controller
{
    // ══════════════════════════════════════════════
    // INDEX
    // ══════════════════════════════════════════════
    public function index()
    {
        // withCount uses the relationship definition, which now has correct pivot keys
        $bags = OldJewelleryBag::withCount('items')->with('supplier')->ordered()->get();

        $totalBags   = $bags->count();
        $openBags    = $bags->where('status', 'open')->count();
        $sealedBags  = $bags->where('status', 'sealed')->count();
        $sentBags    = $bags->where('status', 'sent_for_melting')->count();
        $meltedBags  = $bags->where('status', 'melted')->count();
        $totalWeight = $bags->sum('total_net_weight');
        $totalValue  = $bags->sum('total_exchange_value');

        // Unbagged count — pivot FK is bag_id
        $unbaggedCount = OldJewelleryItem::where('status', 'received')
            ->whereNotIn('id', function ($q) {
                $q->select('old_jewellery_item_id')->from('old_jewellery_bag_items');
            })->count();

        $suppliers = Contact::where('type', 'supplier')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('old-jewellery-bags.index', compact(
            'bags', 'totalBags', 'openBags', 'sealedBags', 'sentBags', 'meltedBags',
            'totalWeight', 'totalValue', 'unbaggedCount', 'suppliers'
        ));
    }

    // ══════════════════════════════════════════════
    // CREATE
    // ══════════════════════════════════════════════
    public function create()
    {
        $unbaggedItems = OldJewelleryItem::with('salesTransaction.customer')
            ->where('status', 'received')
            ->whereNotIn('id', function ($q) {
                $q->select('old_jewellery_item_id')->from('old_jewellery_bag_items');
            })
            ->orderByDesc('created_at')
            ->get();

        $unbaggedItemsJson = $unbaggedItems->map(fn($i) => [
            'id'             => $i->id,
            'gross_weight'   => (float) $i->gross_weight,
            'dust_weight'    => (float) ($i->dust_weight ?? 0),
            'net_weight'     => (float) $i->net_weight,
            'exchange_value' => (float) $i->exchange_value,
        ])->values();

        return view('old-jewellery-bags.create', compact('unbaggedItems', 'unbaggedItemsJson'));
    }

    // ══════════════════════════════════════════════
    // STORE
    // ══════════════════════════════════════════════
    public function store(Request $request)
    {
         dd($request);
        $request->validate([
            'metal_type'  => 'required|in:gold,silver,platinum,mixed',
            'description' => 'nullable|string',
            'item_ids'    => 'required|array|min:1',
            'item_ids.*'  => 'exists:old_jewellery_items,id',
        ]);

        $bag = DB::transaction(function () use ($request) {
            $bag = OldJewelleryBag::create([
                'bag_no'      => OldJewelleryBag::generateBagNo(),
                'metal_type'  => $request->metal_type,
                'description' => $request->description,
                'status'      => 'open',
                'created_by'  => auth()->id(),
            ]);
            $this->syncBagItems($bag, $request->item_ids);
            return $bag;
        });

        return response()->json([
            'status'   => 'success',
            'message'  => 'Bag ' . $bag->bag_no . ' created with ' . $bag->item_count . ' items!',
            'redirect' => route('old-jewellery-bags.show', $bag),
        ]);
    }

    // ══════════════════════════════════════════════
    // SHOW
    // ══════════════════════════════════════════════
    public function show(OldJewelleryBag $oldJewelleryBag)
    {
        $oldJewelleryBag->load(['items.salesTransaction.customer', 'createdBy', 'sealedBy', 'supplier']);

        $suppliers = Contact::where('type', 'supplier')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('old-jewellery-bags.show', compact('oldJewelleryBag', 'suppliers'));
    }

    // ══════════════════════════════════════════════
    // SEAL BAG
    // ══════════════════════════════════════════════
    public function seal(Request $request, OldJewelleryBag $oldJewelleryBag)
    {
        if (!$oldJewelleryBag->canSeal()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot seal — bag is empty or already sealed.',
            ], 422);
        }

        $request->validate([
            'sealed_by_name' => 'nullable|string|max:100',
            'seal_notes'     => 'nullable|string',
        ]);

        $oldJewelleryBag->update([
            'status'         => 'sealed',
            'sealed_date'    => today(),
            'sealed_by_name' => $request->sealed_by_name,
            'seal_notes'     => $request->seal_notes,
            'sealed_by'      => auth()->id(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Bag ' . $oldJewelleryBag->bag_no . ' sealed successfully!',
        ]);
    }

    // ══════════════════════════════════════════════
    // REOPEN BAG
    // ══════════════════════════════════════════════
    public function reopen(OldJewelleryBag $oldJewelleryBag)
    {
        if ($oldJewelleryBag->status !== 'sealed') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Only sealed bags can be reopened.',
            ], 422);
        }

        $oldJewelleryBag->update([
            'status'         => 'open',
            'sealed_date'    => null,
            'sealed_by_name' => null,
            'seal_notes'     => null,
            'sealed_by'      => null,
        ]);

        return response()->json(['status' => 'success', 'message' => 'Bag reopened.']);
    }

    // ══════════════════════════════════════════════
    // ASSIGN SUPPLIER → SEND FOR MELTING
    // ══════════════════════════════════════════════
    public function assignSupplier(Request $request, OldJewelleryBag $oldJewelleryBag)
    {
        if ($oldJewelleryBag->status !== 'sealed') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Bag must be sealed before sending for melting.',
            ], 422);
        }

        $request->validate([
            'supplier_id'     => 'required|exists:contacts,id',
            'sent_by_name'    => 'nullable|string|max:100',
            'melting_notes'   => 'nullable|string',
            'expected_purity' => 'nullable|numeric|min:0|max:100',
        ]);

        $challanNo = OldJewelleryBag::generateChallanNo();

        $oldJewelleryBag->update([
            'status'              => 'sent_for_melting',
            'supplier_id'         => $request->supplier_id,
            'challan_no'          => $challanNo,
            'sent_date'           => today(),
            'sent_for_melting_date' => today(),
            'sent_by_name'        => $request->sent_by_name,
            'melting_notes'       => $request->melting_notes,
            'expected_purity'     => $request->expected_purity,
        ]);

        return response()->json([
            'status'     => 'success',
            'message'    => 'Bag ' . $oldJewelleryBag->bag_no . ' sent for melting. Challan: ' . $challanNo,
            'challan_no' => $challanNo,
            'redirect'   => route('old-jewellery-bags.show', $oldJewelleryBag),
        ]);
    }

    // ══════════════════════════════════════════════
    // DELIVERY CHALLAN PDF
    // ══════════════════════════════════════════════
    public function challanPdf(OldJewelleryBag $oldJewelleryBag)
    {
        if (!$oldJewelleryBag->supplier_id) {
            abort(404, 'No supplier assigned to this bag.');
        }

        $oldJewelleryBag->load(['items.salesTransaction.customer', 'supplier', 'createdBy']);

        $pdf = Pdf::loadView('old-jewellery-bags.challan-pdf', compact('oldJewelleryBag'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('Delivery-Challan-' . $oldJewelleryBag->challan_no . '.pdf');
    }

    // ══════════════════════════════════════════════
    // MARK AS MELTED
    // ══════════════════════════════════════════════
    public function markMelted(Request $request, OldJewelleryBag $oldJewelleryBag)
    {
        if ($oldJewelleryBag->status !== 'sent_for_melting') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Bag is not in sent_for_melting status.',
            ], 422);
        }

        $request->validate([
            'melted_weight'  => 'required|numeric|min:0',
            'actual_purity'  => 'nullable|numeric|min:0|max:100',
            'melt_remarks'   => 'nullable|string',
        ]);

        $grossWeight   = $oldJewelleryBag->total_gross_weight;
        $meltedWeight  = $request->melted_weight;
        $meltingLoss   = $grossWeight - $meltedWeight;
        $lossPct       = $grossWeight > 0 ? round(($meltingLoss / $grossWeight) * 100, 2) : 0;

        $oldJewelleryBag->update([
            'status'               => 'melted',
            'melted_date'          => today(),
            'melted_weight'        => $meltedWeight,
            'melting_loss'         => $meltingLoss,
            'melting_loss_percent' => $lossPct,
            'actual_purity'        => $request->actual_purity,
            'melt_remarks'         => $request->melt_remarks,
            'melting_notes'        => $request->melt_remarks, // sync existing field
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Bag ' . $oldJewelleryBag->bag_no . ' marked as melted!',
            'redirect' => route('old-jewellery-bags.show', $oldJewelleryBag),
        ]);
    }

    // ══════════════════════════════════════════════
    // ADD ITEMS (AJAX)
    // ══════════════════════════════════════════════
    public function addItems(Request $request, OldJewelleryBag $oldJewelleryBag)
    {
        if (!$oldJewelleryBag->canAddItems()) {
            return response()->json(['status' => 'error', 'message' => 'Bag is not open.'], 422);
        }

        $request->validate([
            'item_ids'   => 'required|array|min:1',
            'item_ids.*' => 'exists:old_jewellery_items,id',
        ]);

        DB::transaction(function () use ($request, $oldJewelleryBag) {
            $existing = $oldJewelleryBag->items()->pluck('old_jewellery_items.id')->toArray();
            $newIds   = array_diff($request->item_ids, $existing);
            if (!empty($newIds)) {
                $this->syncBagItems($oldJewelleryBag, array_merge($existing, $newIds));
            }
        });

        $oldJewelleryBag->refresh();
        return response()->json([
            'status'     => 'success',
            'message'    => count($request->item_ids) . ' item(s) added to bag!',
            'item_count' => $oldJewelleryBag->item_count,
        ]);
    }

    // ══════════════════════════════════════════════
    // REMOVE ITEM (AJAX)
    // ══════════════════════════════════════════════
    public function removeItem(Request $request, OldJewelleryBag $oldJewelleryBag)
    {
        if (!$oldJewelleryBag->canAddItems()) {
            return response()->json(['status' => 'error', 'message' => 'Bag is sealed.'], 422);
        }

        $request->validate(['item_id' => 'required|exists:old_jewellery_items,id']);

        DB::transaction(function () use ($request, $oldJewelleryBag) {
            $oldJewelleryBag->items()->detach($request->item_id);
            $this->recalcBag($oldJewelleryBag);
        });

        return response()->json(['status' => 'success', 'message' => 'Item removed from bag.']);
    }

    // ══════════════════════════════════════════════
    // SEARCH UNBAGGED (AJAX)
    // ══════════════════════════════════════════════
    public function searchUnbagged(Request $request)
    {
        $q = trim($request->get('q', ''));

        $query = OldJewelleryItem::with('salesTransaction.customer')
            ->where('status', 'received')
            ->whereNotIn('id', function ($sub) {
                $sub->select('old_jewellery_item_id')->from('old_jewellery_bag_items');
            });

        if ($request->metal) {
            $query->where('metal_type', $request->metal);
        }

        if ($q) {
            $query->where(function ($sq) use ($q) {
                $sq->where('description', 'like', "%{$q}%")
                   ->orWhere('item_no',   'like', "%{$q}%")
                   ->orWhereHas('salesTransaction',          fn($t) => $t->where('invoice_no', 'like', "%{$q}%"))
                   ->orWhereHas('salesTransaction.customer', fn($c) => $c->where('name',       'like', "%{$q}%"));
            });
        }

        return response()->json(
            $query->orderByDesc('created_at')->limit(50)->get()->map(fn($item) => [
                'id'             => $item->id,
                'item_no'        => $item->item_no,
                'description'    => $item->description ?: '(no description)',
                'metal_type'     => $item->metal_type,
                'purity'         => $item->purity,
                'gross_weight'   => (float) $item->gross_weight,
                'dust_weight'    => (float) ($item->dust_weight ?? 0),
                'net_weight'     => (float) $item->net_weight,
                'exchange_value' => (float) $item->exchange_value,
                'invoice_no'     => $item->salesTransaction?->invoice_no ?? '—',
                'customer_name'  => $item->salesTransaction?->customer?->name ?? 'Walk-in',
            ])
        );
    }

    // ══════════════════════════════════════════════
    // PRIVATE HELPERS
    // ══════════════════════════════════════════════
    private function syncBagItems(OldJewelleryBag $bag, array $itemIds): void
    {
        $bag->items()->sync($itemIds);
        $this->recalcBag($bag);
    }

    private function recalcBag(OldJewelleryBag $bag): void
    {
        $bag->load('items');
        $bag->update([
            'item_count'           => $bag->items->count(),
            'total_gross_weight'   => $bag->items->sum('gross_weight'),
            'total_dust_weight'    => $bag->items->sum('dust_weight'),
            'total_net_weight'     => $bag->items->sum('net_weight'),
            'total_exchange_value' => $bag->items->sum('exchange_value'),
        ]);
    }

public function meltingReceipt(Request $request, OldJewelleryBag $oldJewelleryBag)
    {
        if ($oldJewelleryBag->status !== 'sent_for_melting') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Bag is not in sent_for_melting status.',
            ], 422);
        }

        $request->validate([
            'actual_purity'  => 'required|numeric|min:0|max:100',
            'wastage_weight' => 'required|numeric|min:0',
            'melted_weight'  => 'required|numeric|min:0',
            'mchg_amount'    => 'nullable|numeric|min:0',
            'receipt_amount' => 'nullable|numeric|min:0',
            'description'    => 'nullable|string|max:200',
            'hsn_code'       => 'nullable|string|max:20',
            'melt_remarks'   => 'nullable|string',
        ]);

        $grossWt       = (float) $oldJewelleryBag->total_gross_weight;
        $wastageWt     = (float) $request->wastage_weight;
        $meltedWt      = (float) $request->melted_weight;
        $meltingLoss   = $wastageWt;                              // wastage IS the loss
        $lossPct       = $grossWt > 0 ? round(($wastageWt / $grossWt) * 100, 2) : 0;

        // Generate receipt voucher number
        $receiptCount = \App\Models\OldJewelleryBag::whereNotNull('receipt_voucher_no')->count();
        $receiptNo    = 'RV-' . date('Ymd') . '-' . str_pad($receiptCount + 1, 3, '0', STR_PAD_LEFT);

        $oldJewelleryBag->update([
            'status'               => 'melted',
            'melted_date'          => today(),
            'melted_weight'        => $meltedWt,
            'melting_loss'         => $meltingLoss,
            'melting_loss_percent' => $lossPct,
            'actual_purity'        => $request->actual_purity,
            'melt_remarks'         => $request->melt_remarks,
            'melting_notes'        => $request->melt_remarks,
            // Receipt-specific fields
            'receipt_voucher_no'   => $receiptNo,
            'receipt_description'  => $request->description,
            'receipt_hsn'          => $request->hsn_code,
            'mchg_amount'          => $request->mchg_amount ?? 0,
            'receipt_amount'       => $request->receipt_amount ?? $oldJewelleryBag->total_exchange_value,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Melting receipt saved! Bag ' . $oldJewelleryBag->bag_no . ' marked as melted.',
            'redirect' => route('old-jewellery-bags.show', $oldJewelleryBag),
        ]);
    }

    // ══════════════════════════════════════════════
    // RECEIPT VOUCHER PDF
    // GET /old-jewellery-bags/{bag}/receipt-pdf
    // ══════════════════════════════════════════════
    public function receiptPdf(OldJewelleryBag $oldJewelleryBag)
    {
        if ($oldJewelleryBag->status !== 'melted') {
            abort(404, 'Receipt voucher only available after melting.');
        }

        $oldJewelleryBag->load(['supplier', 'createdBy']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'old-jewellery-bags.receipt-voucher-pdf',
            compact('oldJewelleryBag')
        )->setPaper('a5', 'portrait');

        return $pdf->download('Receipt-Voucher-' . ($oldJewelleryBag->receipt_voucher_no ?? $oldJewelleryBag->bag_no) . '.pdf');
    }

    public function assignRefining(Request $request, OldJewelleryBag $oldJewelleryBag)
    {
        if (!in_array($oldJewelleryBag->status, ['sealed', 'melted'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Bag must be sealed or melted before sending for refining.',
            ], 422);
        }

        $request->validate([
            'refining_supplier_id'     => 'required|exists:contacts,id',
            'refining_sent_by'         => 'nullable|string|max:100',
            'refining_expected_purity' => 'nullable|numeric|min:0|max:100',
            'refining_notes'           => 'nullable|string',
            'refining_description'     => 'nullable|string|max:200',
            'refining_hsn'             => 'nullable|string|max:20',
        ]);

        // Generate refining challan number: ORC-YYYYMMDD-001
        $count = \App\Models\OldJewelleryBag::whereNotNull('refining_challan_no')
                    ->whereDate('created_at', today())
                    ->count();
        $challanNo = 'ORC-' . date('Ymd') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

        $oldJewelleryBag->update([
            'status'                   => 'sent_for_refining',
            'refining_supplier_id'     => $request->refining_supplier_id,
            'refining_challan_no'      => $challanNo,
            'refining_sent_date'       => today(),
            'refining_sent_by'         => $request->refining_sent_by,
            'refining_expected_purity' => $request->refining_expected_purity,
            'refining_notes'           => $request->refining_notes,
            'refining_description'     => $request->refining_description,
            'refining_hsn'             => $request->refining_hsn,
            // Use melted_weight as the gross for refining (if came from melted)
            'refining_gross_weight'    => $oldJewelleryBag->melted_weight ?? $oldJewelleryBag->total_gross_weight,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Bag sent for refining. Challan ' . $challanNo . ' generated.',
            'redirect' => route('old-jewellery-bags.show', $oldJewelleryBag),
        ]);
    }

    // ── Refining Challan PDF ──────────────────────────────────────────────────
    // GET /old-jewellery-bags/{bag}/refining-challan-pdf
    public function refiningChallanPdf(OldJewelleryBag $oldJewelleryBag)
    {
        if (!in_array($oldJewelleryBag->status, ['sent_for_refining', 'refined'])) {
            abort(404, 'Refining challan not available for this bag.');
        }

        $oldJewelleryBag->load(['refiningSupplier', 'supplier', 'createdBy']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'old-jewellery-bags.refining-challan-pdf',
            compact('oldJewelleryBag')
        )->setPaper('a5', 'portrait');

        return $pdf->download('Refining-Challan-' . $oldJewelleryBag->refining_challan_no . '.pdf');
    }

    // ── Mark Refined (enter actual refined weight & purity) ───────────────────
    // POST /old-jewellery-bags/{bag}/mark-refined
    public function markRefined(Request $request, OldJewelleryBag $oldJewelleryBag)
    {
        if ($oldJewelleryBag->status !== 'sent_for_refining') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Bag is not in sent_for_refining status.',
            ], 422);
        }

        $request->validate([
            'actual_purity'   => 'required|numeric|min:0|max:100',
            'loss_pct'        => 'nullable|numeric|min:0|max:100',
            'wastage_weight'  => 'required|numeric|min:0',
            'refined_weight'  => 'required|numeric|min:0',
            'rate_per_gram'   => 'nullable|numeric|min:0',
            'mchg_amount'     => 'nullable|numeric|min:0',
            'base_amount'     => 'nullable|numeric|min:0',
            'sgst_amount'     => 'nullable|numeric|min:0',
            'cgst_amount'     => 'nullable|numeric|min:0',
            'receipt_amount'  => 'nullable|numeric|min:0',
            'melt_remarks'    => 'nullable|string',
        ]);

        $rvCount   = \App\Models\OldJewelleryBag::whereNotNull('refining_receipt_voucher_no')->count();
        $receiptNo = 'ORV-' . date('Ymd') . '-' . str_pad($rvCount + 1, 3, '0', STR_PAD_LEFT);

        $grossWt   = (float) ($oldJewelleryBag->refining_gross_weight ?? $oldJewelleryBag->total_gross_weight);
        $wastageWt = (float) $request->wastage_weight;
        $lossPct   = $grossWt > 0 ? round(($wastageWt / $grossWt) * 100, 2) : 0;

        $oldJewelleryBag->update([
            'status'                      => 'refined',
            'refined_date'                => today(),
            'refined_weight'              => $request->refined_weight,
            'refining_loss'               => $wastageWt,
            'refining_loss_percent'       => $lossPct,
            'refining_actual_purity'      => $request->actual_purity,
            'refining_rate_per_gram'      => $request->rate_per_gram ?? 0,
            'refining_mchg_amount'        => $request->mchg_amount ?? 0,
            'refining_base_amount'        => $request->base_amount ?? $oldJewelleryBag->total_exchange_value,
            'refining_sgst_amount'        => $request->sgst_amount ?? 0,
            'refining_cgst_amount'        => $request->cgst_amount ?? 0,
            'refining_receipt_amount'     => $request->receipt_amount ?? $oldJewelleryBag->total_exchange_value,
            'refining_melt_remarks'       => $request->melt_remarks,
            'refining_receipt_voucher_no' => $receiptNo,
            'refining_loss_pct'           => $request->loss_pct ?? 0,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Bag marked as refined. Receipt voucher ' . $receiptNo . ' generated.',
            'redirect' => route('old-jewellery-bags.show', $oldJewelleryBag),
        ]);
    }

    // ── Refining Receipt Voucher PDF ──────────────────────────────────────────
    // GET /old-jewellery-bags/{bag}/refining-receipt-pdf
    public function refiningReceiptPdf(OldJewelleryBag $oldJewelleryBag)
    {
        if (!in_array($oldJewelleryBag->status, ['refined', 'sent_for_refining'])) {
            abort(404, 'Refining receipt not available for this bag.');
        }

        $oldJewelleryBag->load(['refiningSupplier', 'supplier', 'createdBy']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'old-jewellery-bags.refining-receipt-pdf',
            ['oldJewelleryBag' => $oldJewelleryBag]
        )->setPaper('a5', 'portrait');

        return $pdf->download('Refining-Receipt-' . ($oldJewelleryBag->refining_receipt_voucher_no ?? $oldJewelleryBag->bag_no) . '.pdf');
    }

    
    // ══════════════════════════════════════════════
// CREATE MFG CHALLAN (Delivery Challan for Manufacturing)
// POST /old-jewellery-bags/{bag}/mfg-challan
// ══════════════════════════════════════════════
public function createMfgChallan(Request $request, OldJewelleryBag $oldJewelleryBag)
{
    if (!in_array($oldJewelleryBag->status, ['refined', 'melted'])) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Bag must be refined or melted to generate manufacturing challan.',
        ], 422);
    }

    $request->validate([
        'mfg_supplier_id'  => 'required|exists:contacts,id',
        'mfg_sent_by'      => 'nullable|string|max:100',
        'mfg_remarks'      => 'nullable|string',
    ]);

    // Generate challan number: MCH-YYYYMMDD-001
    $count     = \App\Models\OldJewelleryBag::whereNotNull('mfg_challan_no')
                    ->whereDate('mfg_challan_date', today())
                    ->count();
    $challanNo = 'MCH-' . date('Ymd') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

    $oldJewelleryBag->update([
        'mfg_challan_no'          => $challanNo,
        'mfg_challan_supplier_id' => $request->mfg_supplier_id,
        'mfg_challan_date'        => today(),
        'mfg_challan_sent_by'     => $request->mfg_sent_by,
        'mfg_challan_remarks'     => $request->mfg_remarks,
    ]);

    return response()->json([
        'status'      => 'success',
        'message'     => 'Manufacturing challan ' . $challanNo . ' generated!',
        'challan_no'  => $challanNo,
        'redirect'    => route('old-jewellery-bags.mfg-challan-pdf', $oldJewelleryBag),
    ]);
}

// ══════════════════════════════════════════════
// MFG CHALLAN PDF
// GET /old-jewellery-bags/{bag}/mfg-challan-pdf
// ══════════════════════════════════════════════
public function mfgChallanPdf(OldJewelleryBag $oldJewelleryBag)
{
    if (!$oldJewelleryBag->mfg_challan_no) {
        abort(404, 'Manufacturing challan not yet generated for this bag.');
    }

    $oldJewelleryBag->load(['mfgChallanSupplier', 'refiningSupplier', 'supplier', 'createdBy', 'items.salesTransaction.customer']);

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
        'old-jewellery-bags.mfg-challan-pdf',
        compact('oldJewelleryBag')
    )->setPaper('a5', 'portrait');

    return $pdf->download('Mfg-Challan-' . $oldJewelleryBag->mfg_challan_no . '.pdf');
}



// ══════════════════════════════════════════════
// CREATE ORNAMENT RECEIPT MANUFACTURING
// POST /old-jewellery-bags/{bag}/ornament-receipt
// ══════════════════════════════════════════════
public function createOrnamentReceiptold(Request $request, OldJewelleryBag $oldJewelleryBag)
{
    if (!$oldJewelleryBag->mfg_challan_no) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Manufacturing challan must be generated first.',
        ], 422);
    }

    $request->validate([
        'orm_supplier_id'     => 'required|exists:contacts,id',
        'orm_item_name'       => 'required|string|max:200',
        'orm_hsn_code'        => 'required|string|max:20',
        'orm_pcs'             => 'nullable|integer|min:1',
        'orm_gross_weight'    => 'required|numeric|min:0',
        'orm_net_weight'      => 'required|numeric|min:0',
        'orm_rate'            => 'required|numeric|min:0',
        'orm_mc_per_gram'     => 'required|numeric|min:0',
        'orm_mc_total'        => 'required|numeric|min:0',
        'orm_other_charge'    => 'nullable|numeric|min:0',
        'orm_amount'          => 'required|numeric|min:0',
        'orm_cgst_pct'        => 'nullable|numeric|min:0',
        'orm_cgst_amount'     => 'nullable|numeric|min:0',
        'orm_sgst_pct'        => 'nullable|numeric|min:0',
        'orm_sgst_amount'     => 'nullable|numeric|min:0',
        'orm_tds_pct'         => 'nullable|numeric|min:0',
        'orm_tds_amount'      => 'nullable|numeric|min:0',
        'orm_grand_total'     => 'required|numeric|min:0',
        'orm_party_bill_no'   => 'nullable|string|max:100',
        'orm_party_bill_date' => 'nullable|date',
        'orm_remarks'         => 'nullable|string',
    ]);

    // Generate receipt number: ORM-YYYYMMDD-001
    $count     = \App\Models\OldJewelleryBag::whereNotNull('orm_receipt_no')
                    ->whereDate('orm_receipt_date', today())
                    ->count();
    $receiptNo = 'ORM-' . date('Ymd') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

    $oldJewelleryBag->update([
        'orm_receipt_no'      => $receiptNo,
        'orm_supplier_id'     => $request->orm_supplier_id,
        'orm_receipt_date'    => today(),
        'orm_party_bill_no'   => $request->orm_party_bill_no,
        'orm_party_bill_date' => $request->orm_party_bill_date,
        'orm_item_name'       => $request->orm_item_name,
        'orm_hsn_code'        => $request->orm_hsn_code,
        'orm_pcs'             => $request->orm_pcs ?? 1,
        'orm_gross_weight'    => $request->orm_gross_weight,
        'orm_net_weight'      => $request->orm_net_weight,
        'orm_rate'            => $request->orm_rate,
        'orm_mc_per_gram'     => $request->orm_mc_per_gram,
        'orm_mc_total'        => $request->orm_mc_total,
        'orm_other_charge'    => $request->orm_other_charge ?? 0,
        'orm_amount'          => $request->orm_amount,
        'orm_cgst_pct'        => $request->orm_cgst_pct ?? 2.50,
        'orm_cgst_amount'     => $request->orm_cgst_amount ?? 0,
        'orm_sgst_pct'        => $request->orm_sgst_pct ?? 2.50,
        'orm_sgst_amount'     => $request->orm_sgst_amount ?? 0,
        'orm_tds_pct'         => $request->orm_tds_pct ?? 2.00,
        'orm_tds_amount'      => $request->orm_tds_amount ?? 0,
        'orm_grand_total'     => $request->orm_grand_total,
        'orm_remarks'         => $request->orm_remarks,
    ]);

    return response()->json([
        'status'     => 'success',
        'message'    => 'Ornament Receipt ' . $receiptNo . ' generated!',
        'receipt_no' => $receiptNo,
        'redirect'   => route('old-jewellery-bags.ornament-receipt-pdf', $oldJewelleryBag),
    ]);
}
public function createOrnamentReceipt(Request $request, OldJewelleryBag $oldJewelleryBag)
{
    if (!$oldJewelleryBag->mfg_challan_no) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Manufacturing challan must be generated first.',
        ], 422);
    }
 
    $request->validate([
        'orm_supplier_id'     => 'required|exists:contacts,id',
        'orm_item_name'       => 'required|string|max:200',
        'orm_metal_type'      => 'required|in:gold,silver,platinum,diamond,other',
        'orm_purity'          => 'required|string|max:50',
        'orm_hsn_code'        => 'required|string|max:20',
        'orm_pcs'             => 'nullable|integer|min:1',
        'orm_gross_weight'    => 'required|numeric|min:0',
        'orm_net_weight'      => 'required|numeric|min:0',
        'orm_rate'            => 'required|numeric|min:0',
        'orm_mc_per_gram'     => 'required|numeric|min:0',
        'orm_mc_total'        => 'required|numeric|min:0',
        'orm_other_charge'    => 'nullable|numeric|min:0',
        'orm_amount'          => 'required|numeric|min:0',
        'orm_cgst_pct'        => 'nullable|numeric|min:0',
        'orm_cgst_amount'     => 'nullable|numeric|min:0',
        'orm_sgst_pct'        => 'nullable|numeric|min:0',
        'orm_sgst_amount'     => 'nullable|numeric|min:0',
        'orm_tds_pct'         => 'nullable|numeric|min:0',
        'orm_tds_amount'      => 'nullable|numeric|min:0',
        'orm_grand_total'     => 'required|numeric|min:0',
        'orm_party_bill_no'   => 'nullable|string|max:100',
        'orm_party_bill_date' => 'nullable|date',
        'orm_remarks'         => 'nullable|string',
    ]);
 
    $count     = OldJewelleryBag::whereNotNull('orm_receipt_no')
                    ->whereDate('orm_receipt_date', today())
                    ->count();
    $receiptNo = 'ORM-' . date('Ymd') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
 
    $purchase = null;
 
    DB::transaction(function () use ($request, $oldJewelleryBag, $receiptNo, &$purchase) {
 
        // ── 1. Save ORM receipt fields ────────────────────────────────
        $oldJewelleryBag->update([
            'orm_receipt_no'        => $receiptNo,
            'orm_supplier_id'       => $request->orm_supplier_id,
            'orm_receipt_date'      => today(),
            'orm_party_bill_no'     => $request->orm_party_bill_no,
            'orm_party_bill_date'   => $request->orm_party_bill_date,
            'orm_item_name'         => $request->orm_item_name,
            'orm_hsn_code'          => $request->orm_hsn_code,
            'orm_pcs'               => $request->orm_pcs ?? 1,
            'orm_gross_weight'      => $request->orm_gross_weight,
            'orm_net_weight'        => $request->orm_net_weight,
            'orm_rate'              => $request->orm_rate,
            'orm_mc_per_gram'       => $request->orm_mc_per_gram,
            'orm_mc_total'          => $request->orm_mc_total,
            'orm_other_charge'      => $request->orm_other_charge ?? 0,
            'orm_amount'            => $request->orm_amount,
            'orm_cgst_pct'          => $request->orm_cgst_pct  ?? 2.50,
            'orm_cgst_amount'       => $request->orm_cgst_amount ?? 0,
            'orm_sgst_pct'          => $request->orm_sgst_pct  ?? 2.50,
            'orm_sgst_amount'       => $request->orm_sgst_amount ?? 0,
            'orm_tds_pct'           => $request->orm_tds_pct   ?? 2.00,
            'orm_tds_amount'        => $request->orm_tds_amount ?? 0,
            'orm_grand_total'       => $request->orm_grand_total,
            'orm_remarks'           => $request->orm_remarks,
 
            // ★ Initially mark as pending — weight not yet in BulkPurchase
            'purchase_sync_status'  => 'pending',
            'bulk_purchase_id'      => null,
            'purchase_synced_at'    => null,
        ]);
 
        // ── 2. Create BulkPurchase ────────────────────────────────────
        $netWt      = (float) $request->orm_net_weight;
        $mcTotal    = (float) $request->orm_mc_total;
        $otherChg   = (float) ($request->orm_other_charge ?? 0);
        $cgstAmt    = (float) ($request->orm_cgst_amount ?? 0);
        $sgstAmt    = (float) ($request->orm_sgst_amount ?? 0);
        $grandTotal = (float) $request->orm_grand_total;
        $tdsAmt     = (float) ($request->orm_tds_amount ?? 0);
        $taxable    = $mcTotal + $otherChg;
        $taxTotal   = $cgstAmt + $sgstAmt;
 
        $purchase = BulkPurchase::create([
            'purchase_no'     => BulkPurchase::generatePurchaseNo(),
            'contact_id'      => $request->orm_supplier_id,
            'purchase_date'   => $request->orm_party_bill_date ?? today(),
            'invoice_no'      => $request->orm_party_bill_no,
            'reference_no'    => $receiptNo,
            'notes'           => 'Auto from ORM: ' . $receiptNo . ' | Bag: ' . $oldJewelleryBag->bag_no,
            'status'          => 'pending',
            'created_by'      => auth()->id(),
            'grand_taxable'   => round($taxable, 2),
            'grand_tax'       => round($taxTotal, 2),
            'grand_total'     => round($grandTotal, 2),
            'total_amount'    => round($grandTotal, 2),
            'tds_percent'     => $request->orm_tds_pct ?? 2.00,
            'tds_amount'      => $tdsAmt,
            'net_payable'     => round($grandTotal, 2),
        ]);
 
        // ── 3. Create BulkPurchaseItem ────────────────────────────────
        $purchase->items()->create([
            'metal_type'       => $request->orm_metal_type,
            'purity'           => $request->orm_purity,
            'hsn_code'         => $request->orm_hsn_code,
            'pieces'           => $request->orm_pcs ?? 1,
            'gross_weight'     => $netWt,
            'rate_per_gram'    => (float) $request->orm_mc_per_gram,
            'taxable_amount'   => round($taxable, 2),
            'cgst_rate'        => $request->orm_cgst_pct ?? 2.50,
            'cgst_amount'      => round($cgstAmt, 2),
            'sgst_rate'        => $request->orm_sgst_pct ?? 2.50,
            'sgst_amount'      => round($sgstAmt, 2),
            'huid_charges'     => 0,
            'huid_hsn'         => null,
            'huid_cgst_rate'   => 0,
            'huid_sgst_rate'   => 0,
            'huid_cgst_amount' => 0,
            'huid_sgst_amount' => 0,
            'total_tax_amount' => round($taxTotal, 2),
            'total_amount'     => round($grandTotal, 2),
            'remaining_weight' => $netWt,
            'notes'            => 'From ORM: ' . $receiptNo . ' | OJB: ' . $oldJewelleryBag->bag_no,
        ]);
 
        // ── 4. ★ Mark bag as SYNCED now that purchase is created ──────
        $oldJewelleryBag->update([
            'purchase_sync_status' => 'synced',
            'bulk_purchase_id'     => $purchase->id,
            'purchase_synced_at'   => now(),
        ]);
    });
 
    return response()->json([
        'status'      => 'success',
        'message'     => 'Ornament Receipt ' . $receiptNo . ' generated & added to Purchase ' . $purchase->purchase_no . '!',
        'receipt_no'  => $receiptNo,
        'purchase_no' => $purchase->purchase_no ?? null,
        'redirect'    => route('old-jewellery-bags.ornament-receipt-pdf', $oldJewelleryBag),
    ]);
}

// ══════════════════════════════════════════════
// ORNAMENT RECEIPT PDF
// GET /old-jewellery-bags/{bag}/ornament-receipt-pdf
// ══════════════════════════════════════════════
public function ornamentReceiptPdf(OldJewelleryBag $oldJewelleryBag)
{
    if (!$oldJewelleryBag->orm_receipt_no) {
        abort(404, 'Ornament receipt not yet generated.');
    }

    $oldJewelleryBag->load(['ormSupplier', 'mfgChallanSupplier', 'createdBy']);

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
        'old-jewellery-bags.ornament-receipt-pdf',
        compact('oldJewelleryBag')
    )->setPaper('a4', 'portrait');

    return $pdf->download('Ornament-Receipt-' . $oldJewelleryBag->orm_receipt_no . '.pdf');
}


















}