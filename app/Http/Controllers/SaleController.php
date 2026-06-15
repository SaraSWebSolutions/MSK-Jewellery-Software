<?php
// app/Http/Controllers/SaleController.php
namespace App\Http\Controllers;

use App\Models\SalesTransaction;
use App\Models\SaleItem;
use App\Models\StockItem;
use App\Models\Contact;
use App\Models\DailyRate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    // ══════════════════════════════════════════════
    // INDEX
    // ══════════════════════════════════════════════
    public function index()
    {
       $sales = SalesTransaction::with(['customer', 'createdBy', 'salesPerson', 'items'])
    ->ordered()->get();

// Load credit balance info for all sales
$creditsBySale = \App\Models\CustomerCredit::whereIn('sales_transaction_id', $sales->pluck('id'))
    ->whereIn('status', ['open', 'partial', 'overdue'])
    ->get()
    ->keyBy('sales_transaction_id');

        $totalSales     = $sales->count();
        $pendingCount   = $sales->where('status', 'suspended')->count();
        $cancelledCount = $sales->where('status', 'cancelled')->count();

        $returnsBySale = \App\Models\SaleReturn::where('status', 'completed')
            ->selectRaw('sales_transaction_id, COUNT(*) as return_count, SUM(net_refund_amount) as total_refunded')
            ->groupBy('sales_transaction_id')
            ->get()
            ->keyBy('sales_transaction_id');

        $totalReturnedAmount = $returnsBySale->sum('total_refunded');
        $todayReturnedAmount = \App\Models\SaleReturn::where('status', 'completed')
            ->whereDate('return_date', today())
            ->sum('net_refund_amount');

        $totalRevenue = $sales->where('status', 'completed')->sum('total_amount') - $totalReturnedAmount;
        $todayRevenue = $sales->filter(fn($s) =>
                $s->sale_date->toDateString() === today()->toDateString() && $s->status === 'completed'
            )->sum('total_amount') - $todayReturnedAmount;

        $todaySales = $sales->filter(fn($s) =>
            $s->sale_date->toDateString() === today()->toDateString()
        )->count();

        $returnedItemIds = \App\Models\SaleReturnItem::whereHas('saleReturn', fn($q) => $q->where('status', 'completed'))
            ->pluck('sale_item_id')->toArray();

       return view('sales.index', compact(
    'sales', 'totalSales', 'totalRevenue',
    'todaySales', 'todayRevenue', 'pendingCount', 'cancelledCount',
    'returnedItemIds', 'returnsBySale', 'creditsBySale'
));
    }

    // ══════════════════════════════════════════════
    // CREATE
    // ══════════════════════════════════════════════
   public function create()
{
    $contacts = Contact::active()
        ->whereIn('type', [
            Contact::TYPE_CUSTOMER,
            Contact::TYPE_BOTH,
            Contact::TYPE_SUPPLIER,
        ])
        ->orderBy('name')
        ->get();

    $salesPersons   = User::orderBy('name')->get();
    $dailyRatesJson = $this->getDailyRatesJson();

    return view('sales.create', compact('contacts', 'salesPersons', 'dailyRatesJson'));
}

    // ══════════════════════════════════════════════
    // EDIT
    // ══════════════════════════════════════════════
    public function edit(SalesTransaction $sale)
    {
        if ($sale->status === 'cancelled') {
            return redirect()->route('sales.show', $sale)
                ->with('error', 'Cancelled sales cannot be edited.');
        }

        $sale->load(['customer', 'salesPerson', 'items.stockItem']);
        $contacts       = Contact::customers()->orderBy('name')->get();
        $salesPersons   = User::orderBy('name')->get();
        $dailyRatesJson = $this->getDailyRatesJson();

        $existingItemsJson = $sale->items->map(fn($item) => [
            'id'                 => $item->id,
            'stock_item_id'      => $item->stock_item_id,
            'tag_no'             => $item->tag_no,
            'product_name'       => $item->product_name,
            'product_type'       => $item->product_type        ?? '',
            'metal_type'         => $item->metal_type          ?? '',
            'purity'             => $item->purity              ?? '',
            'hsn_code'           => $item->stockItem?->hsn_code ?? '',
            'huid_number'        => $item->huid_number         ?? '',
            'gross_weight'       => (float) $item->gross_weight,
            'net_weight'         => (float) ($item->net_weight ?: $item->gross_weight),
            'wastage_percent'    => (float) ($item->wastage_percent  ?? 0),
            'wastage_weight'     => (float) ($item->wastage_weight   ?? 0),
            'wastage_amount'     => (float) ($item->wastage_amount   ?? 0),
            'daily_rate_used'    => (float) ($item->daily_rate_used  ?? 0),
            'metal_cost'         => (float) ($item->metal_cost       ?? 0),
            'making_charge_type' => $item->making_charge_type  ?? 'per_gram',
            'making_charge_rate' => (float) ($item->making_charge_rate ?? 0),
            'unit_price'         => (float) $item->unit_price,
            'making_charge'      => (float) ($item->making_charge    ?? 0),
            'discount'           => (float) ($item->discount         ?? 0),
            'cgst_rate'          => (float) ($item->cgst_rate        ?? 1.5),
            'sgst_rate'          => (float) ($item->sgst_rate        ?? 1.5),
        ])->values();

        $existingOjItemsJson = \App\Models\OldJewelleryItem::where('sales_transaction_id', $sale->id)
            ->get()
            ->map(fn($oj) => [
                'id'             => $oj->id,
                'description'    => $oj->description   ?? '',
                'metal_type'     => $oj->metal_type     ?? 'gold',
                'purity'         => $oj->purity         ?? '',
                'gross_weight'   => (float) $oj->gross_weight,
                'dust_weight'    => (float) ($oj->dust_weight  ?? 0),
                'net_weight'     => (float) $oj->net_weight,
                'exchange_rate'  => (float) $oj->exchange_rate,
                'exchange_value' => (float) $oj->exchange_value,
                'condition'      => $oj->condition ?? 'melting',
                'notes'          => $oj->notes     ?? '',
            ])->values();

        return view('sales.edit', compact(
            'sale', 'contacts', 'salesPersons',
            'dailyRatesJson', 'existingItemsJson',
            'existingOjItemsJson'
        ));
    }

    // ══════════════════════════════════════════════
    // SHOW  ← UPDATED
    // ══════════════════════════════════════════════
  public function show_20_3_26(SalesTransaction $sale)
{
    $sale->load([
        'customer', 'createdBy', 'salesPerson',
        'items.productMaster', 'oldJewelleryItems',
    ]);

    // Returns made ON this sale
    $saleReturns = \App\Models\SaleReturn::with(['items.productMaster', 'createdBy'])
        ->where('sales_transaction_id', $sale->id)
        ->where('status', 'completed')
        ->orderByDesc('return_date')
        ->get();

    $totalReturnedAmount = $saleReturns->sum('net_refund_amount');
    $returnedItemIds     = $saleReturns->flatMap->items->pluck('sale_item_id')->toArray();

    // Exchange origin detection
    $exchangeOriginSale   = null;
    $exchangeOriginReturn = null;

    if ($sale->old_jewellery_exchange > 0 && $sale->notes && str_contains($sale->notes, 'orig ')) {
        preg_match('/orig\s+(SALE-[\w-]+)/i', $sale->notes, $matches);
        if (!empty($matches[1])) {
            $exchangeOriginSale = \App\Models\SalesTransaction::where('invoice_no', $matches[1])->first();
        }
        preg_match('/(RTN-[\w-]+)/i', $sale->notes, $rmatches);
        if (!empty($rmatches[1])) {
            $exchangeOriginReturn = \App\Models\SaleReturn::where('return_no', $rmatches[1])->first();
        }
    }

    // ── Credit bill data ─────────────────────────────────────────────
    $creditRecord = \App\Models\CustomerCredit::with('payments')
        ->where('sales_transaction_id', $sale->id)
        ->first();

    $isCreditSale = $sale->payment_type === 'credit' || $creditRecord !== null;

    // ── Calculate correct paid/balance for display ───────────────────
    // Formula:
    //   total_paid  = sales_transaction.paid_amount (upfront, READ ONLY)
    //               + SUM(credit_payments.amount_paid) (collected after sale)
    //   balance_due = sales_transaction.total_amount - total_paid
    //
    // ✅ NO DB updates here — display only
    if ($creditRecord) {

        // Upfront paid at sale creation time — READ ONLY, never change
        $originalPaid = round((float)($sale->paid_amount ?? 0), 2);

        // SUM of all credit payments collected after sale
        $creditPaymentsSum = round(
            $creditRecord->payments->sum('amount_paid'),
            2
        );

        // Total paid so far
        $totalPaid = round($originalPaid + $creditPaymentsSum, 2);

        // Balance = total bill - total paid
        $balanceDue = round(
            max(0, (float)$sale->total_amount - $totalPaid),
            2
        );

        // Override on object for DISPLAY ONLY — NOT saved to DB
        $creditRecord->paid_amount    = $totalPaid;
        $creditRecord->balance_amount = $balanceDue;
        $creditRecord->credit_amount  = (float)$sale->total_amount;
    }

    return view('sales.show', compact(
        'sale', 'saleReturns', 'totalReturnedAmount', 'returnedItemIds',
        'exchangeOriginSale', 'exchangeOriginReturn',
        'isCreditSale', 'creditRecord'
    ));
}

public function show(SalesTransaction $sale)
{
    $sale->load([
        'customer', 'createdBy', 'salesPerson',
        'items.productMaster', 'oldJewelleryItems', 'items.stockItem.productSubType'
    ]);
 
    // Returns made ON this sale
    $saleReturns = \App\Models\SaleReturn::with(['items.productMaster', 'createdBy'])
        ->where('sales_transaction_id', $sale->id)
        ->where('status', 'completed')
        ->orderByDesc('return_date')
        ->get();
 
    $totalReturnedAmount = $saleReturns->sum('net_refund_amount');
    $returnedItemIds     = $saleReturns->flatMap->items->pluck('sale_item_id')->toArray();
 
    // Exchange origin detection
    $exchangeOriginSale   = null;
    $exchangeOriginReturn = null;
 
    if ($sale->old_jewellery_exchange > 0 && $sale->notes && str_contains($sale->notes, 'orig ')) {
        preg_match('/orig\s+(SALE-[\w-]+)/i', $sale->notes, $matches);
        if (!empty($matches[1])) {
            $exchangeOriginSale = \App\Models\SalesTransaction::where('invoice_no', $matches[1])->first();
        }
        preg_match('/(RTN-[\w-]+)/i', $sale->notes, $rmatches);
        if (!empty($rmatches[1])) {
            $exchangeOriginReturn = \App\Models\SaleReturn::where('return_no', $rmatches[1])->first();
        }
    }
 
    // ── Credit bill data ─────────────────────────────────────────────
    $creditRecord = \App\Models\CustomerCredit::with('payments')
        ->where('sales_transaction_id', $sale->id)
        ->first();
 
    $isCreditSale = $sale->payment_type === 'credit' || $creditRecord !== null;
 
    // ── Calculate correct paid/balance for display ───────────────────
    if ($creditRecord) {
        $originalPaid      = round((float)($sale->paid_amount ?? 0), 2);
        $creditPaymentsSum = round($creditRecord->payments->sum('amount_paid'), 2);
        $totalPaid         = round($originalPaid + $creditPaymentsSum, 2);
        $balanceDue        = round(max(0, (float)$sale->total_amount - $totalPaid), 2);
 
        // Override on object for DISPLAY ONLY — NOT saved to DB
        $creditRecord->paid_amount    = $totalPaid;
        $creditRecord->balance_amount = $balanceDue;
        $creditRecord->credit_amount  = (float)$sale->total_amount;
    }
 
    // ── Scheme info ──────────────────────────────────────────────────
    $schemeApplied      = (float) ($sale->scheme_applied ?? 0);
    $schemeEnrollmentNo = $sale->scheme_enrollment_no ?? null;
    $hasScheme          = $schemeApplied > 0;
    $schemeName         = null;
    if ($hasScheme && !empty($sale->scheme_id)) {
        try {
            $schemeRecord = \App\Models\CustomerScheme::find($sale->scheme_id);
            $schemeName   = $schemeRecord?->scheme_name ?? null;
        } catch (\Exception $e) {}
    }
 
    return view('sales.show', compact(
        'sale', 'saleReturns', 'totalReturnedAmount', 'returnedItemIds',
        'exchangeOriginSale', 'exchangeOriginReturn',
        'isCreditSale', 'creditRecord',
        'schemeApplied', 'schemeEnrollmentNo', 'hasScheme', 'schemeName'
    ));
}
    // ══════════════════════════════════════════════
    // INVOICE
    // ══════════════════════════════════════════════
   public function invoice(SalesTransaction $sale)
{
  
    $sale->load([
        'customer', 'createdBy', 'salesPerson',
        'items.stockItem', 'items.productMaster',
        'oldJewelleryItems',
    ]);
    return view('sales.invoice', compact('sale'));
}

    // ══════════════════════════════════════════════
    // STORE  ← UPDATED (credit upfront deposit support)
    // ══════════════════════════════════════════════
  

public function store_20_3_26(Request $request)
{
    $this->validateSaleRequest($request);

    $sale = DB::transaction(function () use ($request) {

        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);

        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);

        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio, 2);
            $totalSgst = round($totalSgst * $ratio, 2);
        }

        $cartTotal       = round($taxableAmt + $totalCgst + $totalSgst, 2);
        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $advanceApplied  = (float) ($request->advance_applied ?? 0);
        $schemeApplied   = (float) ($request->scheme_applied  ?? 0);

        $isCredit      = $request->payment_type === 'credit';
        $payableAmount = max(0, round($cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied, 2));

        // ── Paid amount ─────────────────────────────────────────────────────
        // Credit payment: paid = sum of upfront cash+gpay+card collected now
        // Other payments: use paid_amount from request
        $paidAmount = $isCredit
            ? max(0, min(
                (float)($request->credit_cash_amount ?? 0)
                + (float)($request->credit_gpay_amount ?? 0)
                + (float)($request->credit_card_amount ?? 0),
                $payableAmount
            ))
            : (float)($request->paid_amount ?? $payableAmount);

        $changeAmount = $isCredit ? 0 : max(0, round($paidAmount - $payableAmount, 2));

        // ── Auto-detect partial payment → credit balance ────────────────────
        // Works for ALL payment types: cash, card, gpay, split, credit
        // If customer paid less than total, remaining goes to credit ledger
        $creditBalance     = max(0, round($payableAmount - $paidAmount, 2));
        $hasPartialCredit  = !$isCredit && $creditBalance > 0.50;
        $createCreditEntry = $isCredit || $hasPartialCredit;

        // If NOT creating credit entry, reset credit balance to 0
        if (!$createCreditEntry) {
            $creditBalance = 0;
        }

        // ── Notes with scheme info ──────────────────────────────────────────
        $notesText = trim($request->notes ?? '');
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied, 2)
            );
        }

        // ── Create sale ─────────────────────────────────────────────────────
        $sale = SalesTransaction::create([
            'invoice_no'             => SalesTransaction::generateInvoiceNo(),
            'contact_id'             => $request->contact_id ?: null,
            'sale_date'              => $request->sale_date,
            'sale_time'              => $request->sale_time ?? now()->format('H:i:s'),
            'status'                 => 'completed',
            'payment_type'           => $request->payment_type,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => $subtotalRaw,
            'discount_amount'        => $totalItemDisc + $billDisc,
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $payableAmount,
            'paid_amount'            => $paidAmount,
            'change_amount'          => $changeAmount,

            // For credit payment: store upfront split amounts
            // For other payments: store normally from request
            'cash_amount' => $isCredit
                ? (float)($request->credit_cash_amount ?? 0)
                : ($request->cash_amount ?? 0),
            'card_amount' => $isCredit
                ? (float)($request->credit_card_amount ?? 0)
                : ($request->card_amount ?? 0),
            'gpay_amount' => $isCredit
                ? (float)($request->credit_gpay_amount ?? 0)
                : ($request->gpay_amount ?? 0),

            'card_last4'             => $request->card_last4        ?? null,
            'card_bank'              => $request->card_bank         ?? null,
            'card_txn_id'            => $request->card_txn_id       ?? null,
            'card_holder_name'       => $request->card_holder_name  ?? null,
            'upi_txn_id'             => $request->upi_txn_id        ?? null,
            'upi_id'                 => $request->upi_id            ?? null,
            'upi_payer_name'         => $request->upi_payer_name    ?? null,
            'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
            'split_card_last4'       => $request->split_card_last4  ?? null,
            'split_card_txn_id'      => $request->split_card_txn_id ?? null,
            'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
            'split_upi_id'           => $request->split_upi_id      ?? null,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'advance_id'             => $request->advance_id        ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no ?? null,
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            'kyc_required'           => $request->boolean('kyc_required'),
            'kyc_doc_type'           => $request->kyc_doc_type      ?? null,
            'kyc_pan'                => $request->kyc_pan           ?? null,
            'kyc_aadhaar'            => $request->kyc_aadhaar       ?? null,
            'kyc_doc_name'           => $request->kyc_doc_name      ?? null,
            'split_bill_label'       => $request->split_bill_label  ?? null,
            'split_bill_total'       => $request->split_bill_total  ?? null,

            // credit_due_date for credit payment OR partial credit (any method)
            'credit_due_date' => ($isCredit || $hasPartialCredit)
                ? ($request->credit_due_date ?? $request->partial_credit_due_date ?? null)
                : null,
        ]);

        // ── Sale items ──────────────────────────────────────────────────────
        foreach ($calcItems as $item) {
            SaleItem::create($this->buildSaleItemData($item, $sale->id));
            $this->markStockSold($item, $item['unit_price']);
        }

        // ── Old jewellery ───────────────────────────────────────────────────
        if ($request->old_jewellery_enabled && !empty($request->old_jewellery_items)) {
            $this->storeOldJewellery($request->old_jewellery_items, $sale->id);
        }

        // ── Deduct advance ──────────────────────────────────────────────────
        if ($advanceApplied > 0 && $request->advance_id) {
            \App\Models\CustomerAdvance::where('id', $request->advance_id)
                ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                ->increment('used_amount', $advanceApplied);
        }

        // ── Record scheme redemption ────────────────────────────────────────
        if ($schemeApplied > 0 && $request->scheme_id) {
            $existingNotes = \App\Models\CustomerScheme::find($request->scheme_id)?->notes ?? '';
            \App\Models\CustomerScheme::where('id', $request->scheme_id)
                ->update([
                    'actual_end_date' => now()->toDateString(),
                    'redeemed_at'     => now(),
                    'closure_reason'  => 'redeemed_on_sale',
                    'notes'           => trim(
                        $existingNotes
                        . ' | Redeemed ₹' . number_format($schemeApplied, 2)
                        . ' on Invoice ' . $sale->invoice_no
                        . ' dated ' . now()->format('d M Y')
                    ),
                ]);
        }

        // ── Create CustomerCredit entry ─────────────────────────────────────
        // Runs for:
        //   1. payment_type = 'credit' (dedicated credit sale)
        //   2. ANY payment method (cash/card/gpay/split) where paid < total
        //      — remaining balance automatically goes to credit ledger
        if ($createCreditEntry && $creditBalance > 0) {
            $credit = \App\Models\CustomerCredit::create([
                'contact_id'           => $sale->contact_id,
                'sales_transaction_id' => $sale->id,
                'credit_no'            => \App\Models\CustomerCredit::generateCreditNo(),
                'credit_date'          => $sale->sale_date,
                'credit_amount'        => $payableAmount,   // full bill amount
                'paid_amount'          => $paidAmount,       // collected now (0 if full credit)
                'balance_amount'       => $creditBalance,    // still owed
                'status'               => $paidAmount > 0 ? 'partial' : 'open',
                'due_date'             => $request->credit_due_date
                                      ?? $request->partial_credit_due_date
                                      ?? null,
                'notes'                => $notesText,
                'kyc_doc_type'         => $request->kyc_doc_type ?? null,
                'kyc_pan'              => $request->kyc_pan      ?? null,
                'kyc_aadhaar'          => $request->kyc_aadhaar  ?? null,
                'kyc_doc_name'         => $request->kyc_doc_name ?? null,
                'created_by'           => auth()->id(),
            ]);

            $sale->update(['credit_id' => $credit->id]);
        }

        // ── Cash-split tag rename ───────────────────────────────────────────
        if ($request->filled('split_bill_label') && !empty($request->split_tag_weights)) {
            $this->applySplitTagRenames($request->split_tag_weights, $request->split_bill_label);
        }

        return $sale;
    });

    // ── Activity log ────────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'created',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [],
        newValues   : [
            'invoice_no'   => $sale->invoice_no,
            'customer'     => $sale->customer?->name ?? 'Walk-in',
            'amount'       => '₹' . number_format($sale->total_amount, 2),
            'payment_type' => ucfirst($sale->payment_type),
            'items'        => $sale->items()->count() . ' item(s)',
            'sale_date'    => $sale->sale_date,
        ],
        note        : 'Sale ₹' . number_format($sale->total_amount, 2)
                      . ' · ' . ucfirst($sale->payment_type)
                      . ($sale->customer?->name ? ' · ' . $sale->customer->name : '')
    );

    return response()->json([
        'status'     => 'success',
        'message'    => 'Sale saved! Invoice: ' . $sale->invoice_no . ' 🎉',
        'invoice_no' => $sale->invoice_no,
        'redirect'   => route('sales.show', $sale),
    ]);
}

public function storeold(Request $request)
{
//   dd($request);
    $this->validateSaleRequest($request);
 
    $sale = DB::transaction(function () use ($request) {
 
        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);
 
        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);
 
        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio);   // ← whole number
            $totalSgst = round($totalSgst * $ratio);   // ← whole number
        }
 
        // ── Round to whole numbers ──────────────────────────────────────────
        $taxableAmt = round($taxableAmt);              // ← whole number
        $totalCgst  = round($totalCgst);               // ← whole number
        $totalSgst  = round($totalSgst);               // ← whole number
        $cartTotal  = $taxableAmt + $totalCgst + $totalSgst; // ← whole number
 
        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $advanceApplied  = (float) ($request->advance_applied ?? 0);
        $schemeApplied   = (float) ($request->scheme_applied  ?? 0);
 
        $isCredit      = $request->payment_type === 'credit';
        $payableAmount = round(max(0, $cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied)); // ← whole number
 
        // ── Paid amount ─────────────────────────────────────────────────────
        $paidAmount = $isCredit
            ? max(0, min(
                (float)($request->credit_cash_amount ?? 0)
                + (float)($request->credit_gpay_amount ?? 0)
                + (float)($request->credit_card_amount ?? 0),
                $payableAmount
            ))
            : (float)($request->paid_amount ?? $payableAmount);
 
        $changeAmount = $isCredit ? 0 : max(0, round($paidAmount - $payableAmount)); // ← whole number
 
        // ── Auto-detect partial payment → credit balance ────────────────────
        $creditBalance     = max(0, round($payableAmount - $paidAmount)); // ← whole number
        $hasPartialCredit  = !$isCredit && $creditBalance > 0.50;
        $createCreditEntry = $isCredit || $hasPartialCredit;
 
        if (!$createCreditEntry) {
            $creditBalance = 0;
        }
 
        // ── Notes with scheme info ──────────────────────────────────────────
        $notesText = trim($request->notes ?? '');
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied, 2)
            );
        }
 
        // ── Create sale ─────────────────────────────────────────────────────
        $sale = SalesTransaction::create([
            'invoice_no'             => SalesTransaction::generateInvoiceNo(),
            'contact_id'             => $request->contact_id ?: null,
            'sale_date'              => $request->sale_date,
            'sale_time'              => $request->sale_time ?? now()->format('H:i:s'),
            'status'                 => 'completed',
            'payment_type'           => $request->payment_type,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => round($subtotalRaw),               // ← whole number
            'discount_amount'        => round($totalItemDisc + $billDisc), // ← whole number
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $payableAmount,
            'paid_amount'            => round($paidAmount),                // ← whole number
            'change_amount'          => $changeAmount,
 
            'cash_amount' => $isCredit
                ? (float)($request->credit_cash_amount ?? 0)
                : ($request->cash_amount ?? 0),
            'card_amount' => $isCredit
                ? (float)($request->credit_card_amount ?? 0)
                : ($request->card_amount ?? 0),
            'gpay_amount' => $isCredit
                ? (float)($request->credit_gpay_amount ?? 0)
                : ($request->gpay_amount ?? 0),
 
            'card_last4'             => $request->card_last4        ?? null,
            'card_bank'              => $request->card_bank         ?? null,
            'card_txn_id'            => $request->card_txn_id       ?? null,
            'card_holder_name'       => $request->card_holder_name  ?? null,
            'upi_txn_id'             => $request->upi_txn_id        ?? null,
            'upi_id'                 => $request->upi_id            ?? null,
            'upi_payer_name'         => $request->upi_payer_name    ?? null,
            'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
            'split_card_last4'       => $request->split_card_last4  ?? null,
            'split_card_txn_id'      => $request->split_card_txn_id ?? null,
            'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
            'split_upi_id'           => $request->split_upi_id      ?? null,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'advance_id'             => $request->advance_id        ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no ?? null,
            'scheme_id'              => $request->scheme_id          ?? null,  // ← ADD
'scheme_applied'         => $schemeApplied,                        // ← ADD
'scheme_enrollment_no'   => $request->scheme_enrollment_no ?? null, // ← ADD
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            'kyc_required'           => $request->boolean('kyc_required'),
            'kyc_doc_type'           => $request->kyc_doc_type      ?? null,
            'kyc_pan'                => $request->kyc_pan           ?? null,
            'kyc_aadhaar'            => $request->kyc_aadhaar       ?? null,
            'kyc_doc_name'           => $request->kyc_doc_name      ?? null,
            'split_bill_label'       => $request->split_bill_label  ?? null,
            'split_bill_total'       => $request->split_bill_total  ?? null,
 
            'credit_due_date' => ($isCredit || $hasPartialCredit)
                ? ($request->credit_due_date ?? $request->partial_credit_due_date ?? null)
                : null,
        ]);
 
        // ── Sale items ──────────────────────────────────────────────────────
        foreach ($calcItems as $item) {
            SaleItem::create($this->buildSaleItemData($item, $sale->id));
            $this->markStockSold($item, $item['unit_price']);
        }
 
        // ── Old jewellery ───────────────────────────────────────────────────
        if ($request->old_jewellery_enabled && !empty($request->old_jewellery_items)) {
            $this->storeOldJewellery($request->old_jewellery_items, $sale->id);
        }
 
        // ── Deduct advance ──────────────────────────────────────────────────
        if ($advanceApplied > 0 && $request->advance_id) {
            \App\Models\CustomerAdvance::where('id', $request->advance_id)
                ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                ->increment('used_amount', $advanceApplied);
        }
 
        // ── Record scheme redemption ────────────────────────────────────────
        if ($schemeApplied > 0 && $request->scheme_id) {
            $existingNotes = \App\Models\CustomerScheme::find($request->scheme_id)?->notes ?? '';
            \App\Models\CustomerScheme::where('id', $request->scheme_id)
                ->update([
                    'actual_end_date' => now()->toDateString(),
                    'redeemed_at'     => now(),
                    'closure_reason'  => 'redeemed_on_sale',
                    'notes'           => trim(
                        $existingNotes
                        . ' | Redeemed ₹' . number_format($schemeApplied, 2)
                        . ' on Invoice ' . $sale->invoice_no
                        . ' dated ' . now()->format('d M Y')
                    ),
                ]);
        }
 
        // ── Create CustomerCredit entry ─────────────────────────────────────
        if ($createCreditEntry && $creditBalance > 0) {
            $credit = \App\Models\CustomerCredit::create([
                'contact_id'           => $sale->contact_id,
                'sales_transaction_id' => $sale->id,
                'credit_no'            => \App\Models\CustomerCredit::generateCreditNo(),
                'credit_date'          => $sale->sale_date,
                'credit_amount'        => $payableAmount,
                'paid_amount'          => $paidAmount,
                'balance_amount'       => $creditBalance,
                'status'               => $paidAmount > 0 ? 'partial' : 'open',
                'due_date'             => $request->credit_due_date
                                      ?? $request->partial_credit_due_date
                                      ?? null,
                'notes'                => $notesText,
                'kyc_doc_type'         => $request->kyc_doc_type ?? null,
                'kyc_pan'              => $request->kyc_pan      ?? null,
                'kyc_aadhaar'          => $request->kyc_aadhaar  ?? null,
                'kyc_doc_name'         => $request->kyc_doc_name ?? null,
                'created_by'           => auth()->id(),
            ]);
 
            $sale->update(['credit_id' => $credit->id]);
        }
 
        // ── Cash-split tag rename ───────────────────────────────────────────
        if ($request->filled('split_bill_label') && !empty($request->split_tag_weights)) {
            $this->applySplitTagRenames($request->split_tag_weights, $request->split_bill_label);
        }
 
        return $sale;
    });
 
    // ── Activity log ────────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'created',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [],
        newValues   : [
            'invoice_no'   => $sale->invoice_no,
            'customer'     => $sale->customer?->name ?? 'Walk-in',
            'amount'       => '₹' . number_format($sale->total_amount, 2),
            'payment_type' => ucfirst($sale->payment_type),
            'items'        => $sale->items()->count() . ' item(s)',
            'sale_date'    => $sale->sale_date,
        ],
        note        : 'Sale ₹' . number_format($sale->total_amount, 2)
                      . ' · ' . ucfirst($sale->payment_type)
                      . ($sale->customer?->name ? ' · ' . $sale->customer->name : '')
    );
 
    return response()->json([
        'status'     => 'success',
        'message'    => 'Sale saved! Invoice: ' . $sale->invoice_no . ' 🎉',
        'invoice_no' => $sale->invoice_no,

        'redirect'   => route('sales.show', $sale),
    ]);
}

public function store(Request $request)
{
    $this->validateSaleRequest($request);

    $sale = DB::transaction(function () use ($request) {

        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);

        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);

        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = $totalCgst * $ratio;   // float, no round()
            $totalSgst = $totalSgst * $ratio;   // float, no round()
        }

        $taxableAmt = round($taxableAmt);
        // GST kept as float — NO round() here
        $cartTotal  = $taxableAmt + $totalCgst + $totalSgst;  // float sum
        $roundOff   = round($cartTotal) - $cartTotal;          // e.g. +0.45 or -0.20
        $roundOff   = round($roundOff, 2);
        $cartTotal  = round($cartTotal);                       // clean integer

        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $advanceApplied  = (float) ($request->advance_applied ?? 0);
        $schemeApplied   = (float) ($request->scheme_applied  ?? 0);

        // ── Detect exchange sale from notes ────────────────────────────────
        $notesRaw       = trim($request->notes ?? '');
        $isExchangeSale = str_contains($notesRaw, 'Exchange') && str_contains($notesRaw, 'RTN-');

        $isCredit = $request->payment_type === 'credit';

        // ── Determine invoice prefix based on contact type ─────────────────
        $invoicePrefix = 'MSK';

        if ($request->contact_id) {
            $contactType = \App\Models\Contact::where('id', $request->contact_id)
                ->value('type');

           $invoicePrefix = match($contactType) {
    'supplier' => 'E-Invoice',
    'customer' => 'MSK',
    default    => 'MSK',
};
        }

        // ── Payable amount ─────────────────────────────────────────────────
        if ($isExchangeSale) {
            $payableAmount = $cartTotal;
            $roundOff      = 0;
        } else {
            $finalAmountOverride = $request->filled('final_amount')
                ? round((float) $request->final_amount)
                : null;

            $payableAmount = $finalAmountOverride
                ?? round(max(0, $cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied));
        }

        // ── Back-calc GST when final amount is manually overridden ─────────
        if (!$isExchangeSale && isset($finalAmountOverride) && $finalAmountOverride !== null && $cartTotal > 0) {
            $gstFactor       = 1 + (3 / 100);
            $backCalcTaxable = $payableAmount / $gstFactor;        // float
            $backCalcGst     = $payableAmount - $backCalcTaxable;  // float
            $totalCgst       = $backCalcGst / 2;                   // float
            $totalSgst       = $backCalcGst / 2;                   // float
            $taxableAmt      = $backCalcTaxable;
            $roundOff        = 0;  // no round-off when manually overridden
        }

        // ── Paid amount ────────────────────────────────────────────────────
        $paidAmount = $isCredit
            ? max(0, min(
                (float)($request->credit_cash_amount ?? 0)
                + (float)($request->credit_gpay_amount ?? 0)
                + (float)($request->credit_card_amount ?? 0),
                $payableAmount
            ))
            : (float)($request->paid_amount ?? $payableAmount);

        // ── Change amount ──────────────────────────────────────────────────
        $changeAmount = $isExchangeSale
            ? 0
            : ($isCredit ? 0 : max(0, round($paidAmount - $payableAmount)));

        // ── Auto-detect partial credit ─────────────────────────────────────
        $creditBalance     = max(0, round($payableAmount - $paidAmount));
        $hasPartialCredit  = !$isCredit && !$isExchangeSale && $creditBalance > 0.50;
        $createCreditEntry = $isCredit || $hasPartialCredit;

        if (!$createCreditEntry) {
            $creditBalance = 0;
        }

        // ── Notes with scheme info ─────────────────────────────────────────
        $notesText = $notesRaw;
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied, 2)
            );
        }

        // ── Create sale ────────────────────────────────────────────────────
        $sale = SalesTransaction::create([
            'invoice_no'             => SalesTransaction::generateInvoiceNo($invoicePrefix),
            'contact_id'             => $request->contact_id ?: null,
            'sale_date'              => $request->sale_date,
            'sale_time'              => $request->sale_time ?? now()->format('H:i:s'),
            'status'                 => 'completed',
            'payment_type'           => $request->payment_type,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => round($subtotalRaw),
            'discount_amount'        => round($totalItemDisc + $billDisc),
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,   // float stored directly
            'sgst_amount'            => $totalSgst,   // float stored directly
            'round_off'              => $roundOff,    // paise adjustment
            'total_amount'           => $payableAmount,
            'paid_amount'            => round($paidAmount),
            'change_amount'          => $changeAmount,

            'cash_amount' => $isCredit
                ? (float)($request->credit_cash_amount ?? 0)
                : ($request->cash_amount ?? 0),
            'card_amount' => $isCredit
                ? (float)($request->credit_card_amount ?? 0)
                : ($request->card_amount ?? 0),
            'gpay_amount' => $isCredit
                ? (float)($request->credit_gpay_amount ?? 0)
                : ($request->gpay_amount ?? 0),

            'card_last4'             => $request->card_last4        ?? null,
            'card_bank'              => $request->card_bank         ?? null,
            'card_txn_id'            => $request->card_txn_id       ?? null,
            'card_holder_name'       => $request->card_holder_name  ?? null,
            'upi_txn_id'             => $request->upi_txn_id        ?? null,
            'upi_id'                 => $request->upi_id            ?? null,
            'upi_payer_name'         => $request->upi_payer_name    ?? null,
            'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
            'split_card_last4'       => $request->split_card_last4  ?? null,
            'split_card_txn_id'      => $request->split_card_txn_id ?? null,
            'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
            'split_upi_id'           => $request->split_upi_id      ?? null,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'advance_id'             => $request->advance_id        ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no ?? null,
            'scheme_id'              => $request->scheme_id          ?? null,
            'scheme_applied'         => $schemeApplied,
            'scheme_enrollment_no'   => $request->scheme_enrollment_no ?? null,
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            'kyc_required'           => $request->boolean('kyc_required'),
            'kyc_doc_type'           => $request->kyc_doc_type      ?? null,
            'kyc_pan'                => $request->kyc_pan           ?? null,
            'kyc_aadhaar'            => $request->kyc_aadhaar       ?? null,
            'kyc_doc_name'           => $request->kyc_doc_name      ?? null,
            'split_bill_label'       => $request->split_bill_label  ?? null,
            'split_bill_total'       => $request->split_bill_total  ?? null,

            'credit_due_date' => ($isCredit || $hasPartialCredit)
                ? ($request->credit_due_date ?? $request->partial_credit_due_date ?? null)
                : null,
        ]);

        // ── Sale items ─────────────────────────────────────────────────────
        foreach ($calcItems as $item) {
            SaleItem::create($this->buildSaleItemData($item, $sale->id));

            if (($item['ornament_type'] ?? 'tag') === 'mrp') {

                $totalGrossWt = round((float)$item['gross_weight'], 3);
                $totalNetWt   = round((float)($item['net_weight'] ?? $item['gross_weight']), 3);
                $totalWastWt  = round((float)($item['wastage_weight'] ?? 0), 3);
                $totalMetal   = round((float)($item['metal_cost'] ?? 0), 2);
                $totalMaking  = round((float)($item['making_charge'] ?? 0), 2);
                $totalCost    = round((float)($item['unit_price'] ?? 0) + (float)($item['making_charge'] ?? 0), 2);

                \App\Models\StockItem::create([
                    'tag_no'             => 'MRP-' . $sale->invoice_no . '-' . ($item['product_master_id'] ?? 0),
                    'product_master_id'  => $item['product_master_id'] ?? null,
                    'product_name'       => $item['product_name'],
                    'metal_type'         => $item['metal_type'],
                    'purity'             => $item['purity'] ?? null,
                    'gross_weight'       => $totalGrossWt,
                    'net_weight'         => $totalNetWt,
                    'wastage_percent'    => $item['wastage_percent'] ?? 0,
                    'wastage_weight'     => $totalWastWt,
                    'making_charge_type' => $item['making_charge_type'] ?? 'per_gram',
                    'making_charge_rate' => $item['making_charge_rate'] ?? 0,
                    'making_charge_amt'  => $totalMaking,
                    'metal_cost'         => $totalMetal,
                    'total_cost'         => $totalCost,
                    'cost_price'         => $totalCost,
                    'sale_price'         => $totalCost,
                    'status'             => 'sold',
                    'created_by'         => auth()->id(),
                ]);

                $poolId = $item['pool_id'] ?? null;
                if ($poolId) {
                    \App\Models\OrnamentPool::where('id', $poolId)
                        ->where('available_weight', '>=', $totalGrossWt)
                        ->update([
                            'used_weight'      => DB::raw('used_weight + ' . $totalGrossWt),
                            'available_weight' => DB::raw('available_weight - ' . $totalGrossWt),
                        ]);
                }

            } else {
                $this->markStockSold($item, $item['unit_price']);
            }
        }

        // ── Old jewellery ──────────────────────────────────────────────────
        if ($request->old_jewellery_enabled && !empty($request->old_jewellery_items)) {
            $this->storeOldJewellery($request->old_jewellery_items, $sale->id);
        }

        // ── Deduct advance ─────────────────────────────────────────────────
        if ($advanceApplied > 0 && $request->advance_id) {
            \App\Models\CustomerAdvance::where('id', $request->advance_id)
                ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                ->increment('used_amount', $advanceApplied);
        }

        // ── Record scheme redemption ───────────────────────────────────────
        if ($schemeApplied > 0 && $request->scheme_id) {
            $existingNotes = \App\Models\CustomerScheme::find($request->scheme_id)?->notes ?? '';
            \App\Models\CustomerScheme::where('id', $request->scheme_id)
                ->update([
                    'actual_end_date' => now()->toDateString(),
                    'redeemed_at'     => now(),
                    'closure_reason'  => 'redeemed_on_sale',
                    'notes'           => trim(
                        $existingNotes
                        . ' | Redeemed ₹' . number_format($schemeApplied, 2)
                        . ' on Invoice ' . $sale->invoice_no
                        . ' dated ' . now()->format('d M Y')
                    ),
                ]);
        }

        // ── Create CustomerCredit entry ────────────────────────────────────
        if ($createCreditEntry && $creditBalance > 0) {
            $credit = \App\Models\CustomerCredit::create([
                'contact_id'           => $sale->contact_id,
                'sales_transaction_id' => $sale->id,
                'credit_no'            => \App\Models\CustomerCredit::generateCreditNo(),
                'credit_date'          => $sale->sale_date,
                'credit_amount'        => $payableAmount,
                'paid_amount'          => $paidAmount,
                'balance_amount'       => $creditBalance,
                'status'               => $paidAmount > 0 ? 'partial' : 'open',
                'due_date'             => $request->credit_due_date
                                      ?? $request->partial_credit_due_date
                                      ?? null,
                'notes'                => $notesText,
                'kyc_doc_type'         => $request->kyc_doc_type ?? null,
                'kyc_pan'              => $request->kyc_pan      ?? null,
                'kyc_aadhaar'          => $request->kyc_aadhaar  ?? null,
                'kyc_doc_name'         => $request->kyc_doc_name ?? null,
                'created_by'           => auth()->id(),
            ]);

            $sale->update(['credit_id' => $credit->id]);
        }

        // ── Cash-split tag rename ──────────────────────────────────────────
        if ($request->filled('split_bill_label') && !empty($request->split_tag_weights)) {
            $this->applySplitTagRenames($request->split_tag_weights, $request->split_bill_label);
        }

        return $sale;
    });

    // ── Activity Log ───────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'created',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [],
        newValues   : [
            'invoice_no'     => $sale->invoice_no,
            'customer'       => $sale->customer?->name ?? 'Walk-in',
            'sale_date'      => $sale->sale_date,
            'payment_type'   => ucfirst($sale->payment_type),
            'total_amount'   => '₹' . number_format($sale->total_amount),
            'paid_amount'    => '₹' . number_format($sale->paid_amount),
            'item_count'     => $sale->items()->count(),
            'discount'       => $sale->discount_amount > 0
                                    ? '₹' . number_format($sale->discount_amount)
                                    : '—',
            'oj_exchange'    => $sale->old_jewellery_exchange > 0
                                    ? '₹' . number_format($sale->old_jewellery_exchange)
                                    : '—',
            'advance_used'   => $sale->advance_applied > 0
                                    ? '₹' . number_format($sale->advance_applied)
                                    : '—',
            'scheme_used'    => $sale->scheme_applied > 0
                                    ? '₹' . number_format($sale->scheme_applied)
                                    : '—',
            'round_off'      => $sale->round_off != 0
                                    ? '₹' . number_format($sale->round_off, 2)
                                    : '—',
            'credit_balance' => isset($creditBalance) && $creditBalance > 0
                                    ? '₹' . number_format($creditBalance)
                                    : '—',
        ],
        note        : 'Sale ₹' . number_format($sale->total_amount)
                      . ' · ' . ucfirst($sale->payment_type)
                      . ($sale->customer?->name ? ' · ' . $sale->customer->name : '')
    );

    return response()->json([
        'status'     => 'success',
        'message'    => 'Sale saved! Invoice: ' . $sale->invoice_no . ' 🎉',
        'invoice_no' => $sale->invoice_no,
        'redirect'   => route('sales.show', $sale),
    ]);
}

public function storeold_10_6_26(Request $request)
{
    $this->validateSaleRequest($request);

    $sale = DB::transaction(function () use ($request) {

        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);

        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);

        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio);
            $totalSgst = round($totalSgst * $ratio);
        }

        $taxableAmt = round($taxableAmt);
        $totalCgst  = round($totalCgst);
        $totalSgst  = round($totalSgst);
        $cartTotal  = $taxableAmt + $totalCgst + $totalSgst;

        $finalAmountOverride = $request->filled('final_amount')
            ? round((float) $request->final_amount)
            : null;

        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $advanceApplied  = (float) ($request->advance_applied ?? 0);
        $schemeApplied   = (float) ($request->scheme_applied  ?? 0);

        // ── Detect exchange sale from notes ────────────────────────────────
        $notesRaw       = trim($request->notes ?? '');
        $isExchangeSale = str_contains($notesRaw, 'Exchange') && str_contains($notesRaw, 'RTN-');

        $isCredit = $request->payment_type === 'credit';

        // ── Determine invoice prefix based on contact type ─────────────────
        $invoicePrefix = 'MSK'; // default for walk-in / no contact

        if ($request->contact_id) {
            $contactType = \App\Models\Contact::where('id', $request->contact_id)
                ->value('type'); // 'customer' or 'supplier'

            $invoicePrefix = match($contactType) {
                'supplier' => 'SUPP',
                'customer' => 'MSK',
                default    => 'MSK',
            };
        }

        // ── Payable amount ─────────────────────────────────────────────────
        if ($isExchangeSale) {
            $payableAmount = round($cartTotal);
        } else {
            $finalAmountOverride = $request->filled('final_amount')
                ? round((float) $request->final_amount)
                : null;

            $payableAmount = $finalAmountOverride
                ?? round(max(0, $cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied));
        }

        if ($finalAmountOverride !== null && $cartTotal > 0) {
            $gstFactor       = 1 + (3 / 100);
            $backCalcTaxable = round($payableAmount / $gstFactor);
            $backCalcGst     = round($payableAmount - $backCalcTaxable);

            $totalCgst = (int) floor($backCalcGst / 2);
            $totalSgst = (int) floor($backCalcGst / 2);

            if ($backCalcGst % 2 !== 0) {
                $totalCgst = $totalSgst = (int) round($backCalcGst / 2);
            }

            $taxableAmt = $backCalcTaxable;
        }

        // ── Paid amount ────────────────────────────────────────────────────
        $paidAmount = $isCredit
            ? max(0, min(
                (float)($request->credit_cash_amount ?? 0)
                + (float)($request->credit_gpay_amount ?? 0)
                + (float)($request->credit_card_amount ?? 0),
                $payableAmount
            ))
            : (float)($request->paid_amount ?? $payableAmount);

        // ── Change amount ──────────────────────────────────────────────────
        $changeAmount = $isExchangeSale
            ? 0
            : ($isCredit ? 0 : max(0, round($paidAmount - $payableAmount)));

        // ── Auto-detect partial credit ─────────────────────────────────────
        $creditBalance     = max(0, round($payableAmount - $paidAmount));
        $hasPartialCredit  = !$isCredit && !$isExchangeSale && $creditBalance > 0.50;
        $createCreditEntry = $isCredit || $hasPartialCredit;

        if (!$createCreditEntry) {
            $creditBalance = 0;
        }

        // ── Notes with scheme info ─────────────────────────────────────────
        $notesText = $notesRaw;
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied, 2)
            );
        }

        // ── Create sale ────────────────────────────────────────────────────
        $sale = SalesTransaction::create([
            'invoice_no'             => SalesTransaction::generateInvoiceNo($invoicePrefix),
            'contact_id'             => $request->contact_id ?: null,
            'sale_date'              => $request->sale_date,
            'sale_time'              => $request->sale_time ?? now()->format('H:i:s'),
            'status'                 => 'completed',
            'payment_type'           => $request->payment_type,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => round($subtotalRaw),
            'discount_amount'        => round($totalItemDisc + $billDisc),
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $payableAmount,
            'paid_amount'            => round($paidAmount),
            'change_amount'          => $changeAmount,

            'cash_amount' => $isCredit
                ? (float)($request->credit_cash_amount ?? 0)
                : ($request->cash_amount ?? 0),
            'card_amount' => $isCredit
                ? (float)($request->credit_card_amount ?? 0)
                : ($request->card_amount ?? 0),
            'gpay_amount' => $isCredit
                ? (float)($request->credit_gpay_amount ?? 0)
                : ($request->gpay_amount ?? 0),

            'card_last4'             => $request->card_last4        ?? null,
            'card_bank'              => $request->card_bank         ?? null,
            'card_txn_id'            => $request->card_txn_id       ?? null,
            'card_holder_name'       => $request->card_holder_name  ?? null,
            'upi_txn_id'             => $request->upi_txn_id        ?? null,
            'upi_id'                 => $request->upi_id            ?? null,
            'upi_payer_name'         => $request->upi_payer_name    ?? null,
            'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
            'split_card_last4'       => $request->split_card_last4  ?? null,
            'split_card_txn_id'      => $request->split_card_txn_id ?? null,
            'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
            'split_upi_id'           => $request->split_upi_id      ?? null,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'advance_id'             => $request->advance_id        ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no ?? null,
            'scheme_id'              => $request->scheme_id          ?? null,
            'scheme_applied'         => $schemeApplied,
            'scheme_enrollment_no'   => $request->scheme_enrollment_no ?? null,
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            'kyc_required'           => $request->boolean('kyc_required'),
            'kyc_doc_type'           => $request->kyc_doc_type      ?? null,
            'kyc_pan'                => $request->kyc_pan           ?? null,
            'kyc_aadhaar'            => $request->kyc_aadhaar       ?? null,
            'kyc_doc_name'           => $request->kyc_doc_name      ?? null,
            'split_bill_label'       => $request->split_bill_label  ?? null,
            'split_bill_total'       => $request->split_bill_total  ?? null,

            'credit_due_date' => ($isCredit || $hasPartialCredit)
                ? ($request->credit_due_date ?? $request->partial_credit_due_date ?? null)
                : null,
        ]);

        // ── Sale items ─────────────────────────────────────────────────────
      foreach ($calcItems as $item) {
    SaleItem::create($this->buildSaleItemData($item, $sale->id));

    if (($item['ornament_type'] ?? 'tag') === 'mrp') {

        $pieces       = max(1, (int)($item['qty'] ?? $item['pieces'] ?? 1));
       $totalGrossWt = round((float)$item['gross_weight'], 3);
$totalNetWt   = round((float)($item['net_weight'] ?? $item['gross_weight']), 3);
$totalWastWt  = round((float)($item['wastage_weight'] ?? 0), 3);
$totalMetal   = round((float)($item['metal_cost'] ?? 0), 2);
$totalMaking  = round((float)($item['making_charge'] ?? 0), 2);
$totalCost    = round((float)($item['unit_price'] ?? 0) + (float)($item['making_charge'] ?? 0), 2);

        \App\Models\StockItem::create([
            'tag_no'             => 'MRP-' . $sale->invoice_no . '-' . ($item['product_master_id'] ?? 0),
            'product_master_id'  => $item['product_master_id'] ?? null,
            'product_name'       => $item['product_name'],
            'metal_type'         => $item['metal_type'],
            'purity'             => $item['purity'] ?? null,
            'gross_weight'       => $totalGrossWt,
            'net_weight'         => $totalNetWt,
            'wastage_percent'    => $item['wastage_percent'] ?? 0,
            'wastage_weight'     => $totalWastWt,
            'making_charge_type' => $item['making_charge_type'] ?? 'per_gram',
            'making_charge_rate' => $item['making_charge_rate'] ?? 0,
            'making_charge_amt'  => $totalMaking,
            'metal_cost'         => $totalMetal,
            'total_cost'         => $totalCost,
            'cost_price'         => $totalCost,
            'sale_price'         => $totalCost,
            'status'             => 'sold',
            'created_by'         => auth()->id(),
        ]);

        $poolId = $item['pool_id'] ?? null;
        if ($poolId) {
            \App\Models\OrnamentPool::where('id', $poolId)
                ->where('available_weight', '>=', $totalGrossWt)
                ->update([
                    'used_weight'      => DB::raw('used_weight + ' . $totalGrossWt),
                    'available_weight' => DB::raw('available_weight - ' . $totalGrossWt),
                ]);
        }

    } else {
        $this->markStockSold($item, $item['unit_price']);
    }
}
        // ── Old jewellery ──────────────────────────────────────────────────
        if ($request->old_jewellery_enabled && !empty($request->old_jewellery_items)) {
            $this->storeOldJewellery($request->old_jewellery_items, $sale->id);
        }

        // ── Deduct advance ─────────────────────────────────────────────────
        if ($advanceApplied > 0 && $request->advance_id) {
            \App\Models\CustomerAdvance::where('id', $request->advance_id)
                ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                ->increment('used_amount', $advanceApplied);
        }

        // ── Record scheme redemption ───────────────────────────────────────
        if ($schemeApplied > 0 && $request->scheme_id) {
            $existingNotes = \App\Models\CustomerScheme::find($request->scheme_id)?->notes ?? '';
            \App\Models\CustomerScheme::where('id', $request->scheme_id)
                ->update([
                    'actual_end_date' => now()->toDateString(),
                    'redeemed_at'     => now(),
                    'closure_reason'  => 'redeemed_on_sale',
                    'notes'           => trim(
                        $existingNotes
                        . ' | Redeemed ₹' . number_format($schemeApplied, 2)
                        . ' on Invoice ' . $sale->invoice_no
                        . ' dated ' . now()->format('d M Y')
                    ),
                ]);
        }

        // ── Create CustomerCredit entry ────────────────────────────────────
        if ($createCreditEntry && $creditBalance > 0) {
            $credit = \App\Models\CustomerCredit::create([
                'contact_id'           => $sale->contact_id,
                'sales_transaction_id' => $sale->id,
                'credit_no'            => \App\Models\CustomerCredit::generateCreditNo(),
                'credit_date'          => $sale->sale_date,
                'credit_amount'        => $payableAmount,
                'paid_amount'          => $paidAmount,
                'balance_amount'       => $creditBalance,
                'status'               => $paidAmount > 0 ? 'partial' : 'open',
                'due_date'             => $request->credit_due_date
                                      ?? $request->partial_credit_due_date
                                      ?? null,
                'notes'                => $notesText,
                'kyc_doc_type'         => $request->kyc_doc_type ?? null,
                'kyc_pan'              => $request->kyc_pan      ?? null,
                'kyc_aadhaar'          => $request->kyc_aadhaar  ?? null,
                'kyc_doc_name'         => $request->kyc_doc_name ?? null,
                'created_by'           => auth()->id(),
            ]);

            $sale->update(['credit_id' => $credit->id]);
        }

        // ── Cash-split tag rename ──────────────────────────────────────────
        if ($request->filled('split_bill_label') && !empty($request->split_tag_weights)) {
            $this->applySplitTagRenames($request->split_tag_weights, $request->split_bill_label);
        }

        return $sale;
    });

    // ── Activity Log ───────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'created',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [],
        newValues   : [
            'invoice_no'     => $sale->invoice_no,
            'customer'       => $sale->customer?->name ?? 'Walk-in',
            'sale_date'      => $sale->sale_date,
            'payment_type'   => ucfirst($sale->payment_type),
            'total_amount'   => '₹' . number_format($sale->total_amount),
            'paid_amount'    => '₹' . number_format($sale->paid_amount),
            'item_count'     => $sale->items()->count(),
            'discount'       => $sale->discount_amount > 0
                                    ? '₹' . number_format($sale->discount_amount)
                                    : '—',
            'oj_exchange'    => $sale->old_jewellery_exchange > 0
                                    ? '₹' . number_format($sale->old_jewellery_exchange)
                                    : '—',
            'advance_used'   => $sale->advance_applied > 0
                                    ? '₹' . number_format($sale->advance_applied)
                                    : '—',
            'scheme_used'    => $sale->scheme_applied > 0
                                    ? '₹' . number_format($sale->scheme_applied)
                                    : '—',
            'credit_balance' => isset($creditBalance) && $creditBalance > 0
                                    ? '₹' . number_format($creditBalance)
                                    : '—',
        ],
        note        : 'Sale ₹' . number_format($sale->total_amount)
                      . ' · ' . ucfirst($sale->payment_type)
                      . ($sale->customer?->name ? ' · ' . $sale->customer->name : '')
    );

    return response()->json([
        'status'     => 'success',
        'message'    => 'Sale saved! Invoice: ' . $sale->invoice_no . ' 🎉',
        'invoice_no' => $sale->invoice_no,
        'redirect'   => route('sales.show', $sale),
    ]);
}

public function store_31_3_26(Request $request)
{


    $this->validateSaleRequest($request);
 
    $sale = DB::transaction(function () use ($request) {
 
        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);
 
        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);
 
        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio);
            $totalSgst = round($totalSgst * $ratio);
        }
 
        $taxableAmt = round($taxableAmt);
        $totalCgst  = round($totalCgst);
        $totalSgst  = round($totalSgst);
        $cartTotal  = $taxableAmt + $totalCgst + $totalSgst;

        $finalAmountOverride = $request->filled('final_amount')
    ? round((float) $request->final_amount)
    : null;
 
        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $advanceApplied  = (float) ($request->advance_applied ?? 0);
        $schemeApplied   = (float) ($request->scheme_applied  ?? 0);
 
        // ── Detect exchange sale from notes ────────────────────────────────
        // JS sends notes: "Exchange — return RTN-xxx / orig SALE-xxx"
        $notesRaw       = trim($request->notes ?? '');
        $isExchangeSale = str_contains($notesRaw, 'Exchange') && str_contains($notesRaw, 'RTN-');
 
        $isCredit = $request->payment_type === 'credit';
 
        // ── Payable amount ─────────────────────────────────────────────────
        if ($isExchangeSale) {
            // ✅ EXCHANGE SALE:
            // total_amount = new sale price (what was actually sold)
            // The return credit (OJ deduction) is stored for invoice display only
            // It does NOT reduce total_amount — otherwise total goes to 0
            $payableAmount = round($cartTotal);
        } else {
            // Normal sale — subtract OJ exchange / advance / scheme
            // ── Use final_amount if owner manually set it ──────────────────────
$finalAmountOverride = $request->filled('final_amount')
    ? round((float) $request->final_amount)
    : null;

$payableAmount = $finalAmountOverride
    ?? round(max(0, $cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied));
        }
 
        if ($finalAmountOverride !== null && $cartTotal > 0) {
    $gstFactor       = 1 + (3 / 100); // 1.5% CGST + 1.5% SGST = 3%
    $backCalcTaxable = round($payableAmount / $gstFactor);
    $backCalcGst     = round($payableAmount - $backCalcTaxable);
    // Distribute GST evenly — both get floor, add remainder to CGST
$totalCgst = (int) floor($backCalcGst / 2);
$totalSgst = (int) floor($backCalcGst / 2);
// If odd number, split equally (both same)
if ($backCalcGst % 2 !== 0) {
    $totalCgst = $totalSgst = (int) round($backCalcGst / 2);
}
    $taxableAmt      = $backCalcTaxable;
}
        // ── Paid amount ────────────────────────────────────────────────────
        $paidAmount = $isCredit
            ? max(0, min(
                (float)($request->credit_cash_amount ?? 0)
                + (float)($request->credit_gpay_amount ?? 0)
                + (float)($request->credit_card_amount ?? 0),
                $payableAmount
            ))
            : (float)($request->paid_amount ?? $payableAmount);
 
        // ✅ Exchange sales: change_amount = 0 (refund is handled separately by shop)
        $changeAmount = $isExchangeSale
            ? 0
            : ($isCredit ? 0 : max(0, round($paidAmount - $payableAmount)));
 
        // ── Auto-detect partial credit ─────────────────────────────────────
        $creditBalance     = max(0, round($payableAmount - $paidAmount));
        $hasPartialCredit  = !$isCredit && !$isExchangeSale && $creditBalance > 0.50;
        $createCreditEntry = $isCredit || $hasPartialCredit;
 
        if (!$createCreditEntry) {
            $creditBalance = 0;
        }
 
        // ── Notes with scheme info ─────────────────────────────────────────
        $notesText = $notesRaw;
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied, 2)
            );
        }
 
        // ── Create sale ────────────────────────────────────────────────────
        $sale = SalesTransaction::create([
            'invoice_no'             => SalesTransaction::generateInvoiceNo(),
            'contact_id'             => $request->contact_id ?: null,
            'sale_date'              => $request->sale_date,
            'sale_time'              => $request->sale_time ?? now()->format('H:i:s'),
            'status'                 => 'completed',
            'payment_type'           => $request->payment_type,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => round($subtotalRaw),
            'discount_amount'        => round($totalItemDisc + $billDisc),
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $payableAmount,
            'paid_amount'            => round($paidAmount),
            'change_amount'          => $changeAmount,
 
            'cash_amount' => $isCredit
                ? (float)($request->credit_cash_amount ?? 0)
                : ($request->cash_amount ?? 0),
            'card_amount' => $isCredit
                ? (float)($request->credit_card_amount ?? 0)
                : ($request->card_amount ?? 0),
            'gpay_amount' => $isCredit
                ? (float)($request->credit_gpay_amount ?? 0)
                : ($request->gpay_amount ?? 0),
 
            'card_last4'             => $request->card_last4        ?? null,
            'card_bank'              => $request->card_bank         ?? null,
            'card_txn_id'            => $request->card_txn_id       ?? null,
            'card_holder_name'       => $request->card_holder_name  ?? null,
            'upi_txn_id'             => $request->upi_txn_id        ?? null,
            'upi_id'                 => $request->upi_id            ?? null,
            'upi_payer_name'         => $request->upi_payer_name    ?? null,
            'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
            'split_card_last4'       => $request->split_card_last4  ?? null,
            'split_card_txn_id'      => $request->split_card_txn_id ?? null,
            'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
            'split_upi_id'           => $request->split_upi_id      ?? null,
            // ✅ Store OJ exchange amount (return credit) for invoice display
            'old_jewellery_exchange' => $ojExchangeTotal,
            'advance_id'             => $request->advance_id        ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no ?? null,
            'scheme_id'              => $request->scheme_id          ?? null,
            'scheme_applied'         => $schemeApplied,
            'scheme_enrollment_no'   => $request->scheme_enrollment_no ?? null,
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            'kyc_required'           => $request->boolean('kyc_required'),
            'kyc_doc_type'           => $request->kyc_doc_type      ?? null,
            'kyc_pan'                => $request->kyc_pan           ?? null,
            'kyc_aadhaar'            => $request->kyc_aadhaar       ?? null,
            'kyc_doc_name'           => $request->kyc_doc_name      ?? null,
            'split_bill_label'       => $request->split_bill_label  ?? null,
            'split_bill_total'       => $request->split_bill_total  ?? null,
 
            'credit_due_date' => ($isCredit || $hasPartialCredit)
                ? ($request->credit_due_date ?? $request->partial_credit_due_date ?? null)
                : null,
        ]);
 
        // ── Sale items ─────────────────────────────────────────────────────
        // ADD THIS inside the DB::transaction in store(), after foreach ($calcItems as $item):

foreach ($calcItems as $idx => $item) {
    SaleItem::create($this->buildSaleItemData($item, $sale->id));

    if (($item['ornament_type'] ?? 'tag') === 'mrp') {

        // Create virtual stock record
        \App\Models\StockItem::create([
            'tag_no' => 'MRP-' . $sale->invoice_no . '-' . ($item['product_master_id'] ?? 0) . '-' . ($idx + 1),
            'product_master_id'  => $item['product_master_id'] ?? null,
            'product_name'       => $item['product_name'],
            'metal_type'         => $item['metal_type'],
            'purity'             => $item['purity'] ?? null,
            'gross_weight'       => $item['gross_weight'],
            'net_weight'         => $item['net_weight'] ?? $item['gross_weight'],
            'wastage_percent'    => $item['wastage_percent'] ?? 0,
            'wastage_weight'     => $item['wastage_weight'] ?? 0,
            'making_charge_type' => $item['making_charge_type'] ?? 'per_gram',
            'making_charge_rate' => $item['making_charge_rate'] ?? 0,
            'making_charge_amt'  => $item['making_charge'] ?? 0,
            'metal_cost'         => $item['metal_cost'] ?? 0,
            'total_cost'         => ($item['unit_price'] ?? 0) + ($item['making_charge'] ?? 0),
            'cost_price'         => ($item['unit_price'] ?? 0) + ($item['making_charge'] ?? 0),
            'sale_price'         => ($item['unit_price'] ?? 0) + ($item['making_charge'] ?? 0),
            'status'             => 'sold',
            'created_by'         => auth()->id(),
        ]);

        // ── Reduce ornament pool weight ──────────────────────────────
        $poolId = $item['pool_id'] ?? null;
        if ($poolId) {
            \App\Models\OrnamentPool::where('id', $poolId)
                ->where('available_weight', '>=', $item['gross_weight'])
                ->update([
                    'used_weight'      => \Illuminate\Support\Facades\DB::raw('used_weight + ' . (float)$item['gross_weight']),
                    'available_weight' => \Illuminate\Support\Facades\DB::raw('available_weight - ' . (float)$item['gross_weight']),
                ]);
        }

    } else {
        $this->markStockSold($item, $item['unit_price']);
    }
}
        // ── Old jewellery ──────────────────────────────────────────────────
        if ($request->old_jewellery_enabled && !empty($request->old_jewellery_items)) {
            $this->storeOldJewellery($request->old_jewellery_items, $sale->id);
        }
 
        // ── Deduct advance ─────────────────────────────────────────────────
        if ($advanceApplied > 0 && $request->advance_id) {
            \App\Models\CustomerAdvance::where('id', $request->advance_id)
                ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                ->increment('used_amount', $advanceApplied);
        }
 
        // ── Record scheme redemption ───────────────────────────────────────
        if ($schemeApplied > 0 && $request->scheme_id) {
            $existingNotes = \App\Models\CustomerScheme::find($request->scheme_id)?->notes ?? '';
            \App\Models\CustomerScheme::where('id', $request->scheme_id)
                ->update([
                    'actual_end_date' => now()->toDateString(),
                    'redeemed_at'     => now(),
                    'closure_reason'  => 'redeemed_on_sale',
                    'notes'           => trim(
                        $existingNotes
                        . ' | Redeemed ₹' . number_format($schemeApplied, 2)
                        . ' on Invoice ' . $sale->invoice_no
                        . ' dated ' . now()->format('d M Y')
                    ),
                ]);
        }
 
        // ── Create CustomerCredit entry ────────────────────────────────────
        if ($createCreditEntry && $creditBalance > 0) {
            $credit = \App\Models\CustomerCredit::create([
                'contact_id'           => $sale->contact_id,
                'sales_transaction_id' => $sale->id,
                'credit_no'            => \App\Models\CustomerCredit::generateCreditNo(),
                'credit_date'          => $sale->sale_date,
                'credit_amount'        => $payableAmount,
                'paid_amount'          => $paidAmount,
                'balance_amount'       => $creditBalance,
                'status'               => $paidAmount > 0 ? 'partial' : 'open',
                'due_date'             => $request->credit_due_date
                                      ?? $request->partial_credit_due_date
                                      ?? null,
                'notes'                => $notesText,
                'kyc_doc_type'         => $request->kyc_doc_type ?? null,
                'kyc_pan'              => $request->kyc_pan      ?? null,
                'kyc_aadhaar'          => $request->kyc_aadhaar  ?? null,
                'kyc_doc_name'         => $request->kyc_doc_name ?? null,
                'created_by'           => auth()->id(),
            ]);
 
            $sale->update(['credit_id' => $credit->id]);
        }
 
        // ── Cash-split tag rename ──────────────────────────────────────────
        if ($request->filled('split_bill_label') && !empty($request->split_tag_weights)) {
            $this->applySplitTagRenames($request->split_tag_weights, $request->split_bill_label);
        }
 
        return $sale;
    });
 
   // ── Activity Log ──────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'created',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [],
        newValues   : [
            'invoice_no'     => $sale->invoice_no,
            'customer'       => $sale->customer?->name ?? 'Walk-in',
            'sale_date'      => $sale->sale_date,
            'payment_type'   => ucfirst($sale->payment_type),
            'total_amount'   => '₹' . number_format($sale->total_amount),
            'paid_amount'    => '₹' . number_format($sale->paid_amount),
            'item_count'     => $sale->items()->count(),
            'discount'       => $sale->discount_amount > 0
                                    ? '₹' . number_format($sale->discount_amount)
                                    : '—',
            'oj_exchange'    => $sale->old_jewellery_exchange > 0
                                    ? '₹' . number_format($sale->old_jewellery_exchange)
                                    : '—',
            'advance_used'   => $sale->advance_applied > 0
                                    ? '₹' . number_format($sale->advance_applied)
                                    : '—',
            'scheme_used'    => $sale->scheme_applied > 0
                                    ? '₹' . number_format($sale->scheme_applied)
                                    : '—',
            'credit_balance' => isset($creditBalance) && $creditBalance > 0
                                    ? '₹' . number_format($creditBalance)
                                    : '—',
        ],
        note        : 'Sale ₹' . number_format($sale->total_amount)
                      . ' · ' . ucfirst($sale->payment_type)
                      . ($sale->customer?->name ? ' · ' . $sale->customer->name : '')
    );
 
    return response()->json([
        'status'     => 'success',
        'message'    => 'Sale saved! Invoice: ' . $sale->invoice_no . ' 🎉',
        'invoice_no' => $sale->invoice_no,
        'redirect'   => route('sales.show', $sale),
    ]);
}


public function store_30_3_26(Request $request)
{
    $this->validateSaleRequest($request);
 
    $sale = DB::transaction(function () use ($request) {
 
        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);
 
        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);
 
        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio);
            $totalSgst = round($totalSgst * $ratio);
        }
 
        $taxableAmt = round($taxableAmt);
        $totalCgst  = round($totalCgst);
        $totalSgst  = round($totalSgst);
        $cartTotal  = $taxableAmt + $totalCgst + $totalSgst;

        $finalAmountOverride = $request->filled('final_amount')
    ? round((float) $request->final_amount)
    : null;
 
        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $advanceApplied  = (float) ($request->advance_applied ?? 0);
        $schemeApplied   = (float) ($request->scheme_applied  ?? 0);
 
        // ── Detect exchange sale from notes ────────────────────────────────
        // JS sends notes: "Exchange — return RTN-xxx / orig SALE-xxx"
        $notesRaw       = trim($request->notes ?? '');
        $isExchangeSale = str_contains($notesRaw, 'Exchange') && str_contains($notesRaw, 'RTN-');
 
        $isCredit = $request->payment_type === 'credit';
 
        // ── Payable amount ─────────────────────────────────────────────────
        if ($isExchangeSale) {
            // ✅ EXCHANGE SALE:
            // total_amount = new sale price (what was actually sold)
            // The return credit (OJ deduction) is stored for invoice display only
            // It does NOT reduce total_amount — otherwise total goes to 0
            $payableAmount = round($cartTotal);
        } else {
            // Normal sale — subtract OJ exchange / advance / scheme
            // ── Use final_amount if owner manually set it ──────────────────────
$finalAmountOverride = $request->filled('final_amount')
    ? round((float) $request->final_amount)
    : null;

$payableAmount = $finalAmountOverride
    ?? round(max(0, $cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied));
        }
 
        if ($finalAmountOverride !== null && $cartTotal > 0) {
    $gstFactor       = 1 + (3 / 100); // 1.5% CGST + 1.5% SGST = 3%
    $backCalcTaxable = round($payableAmount / $gstFactor);
    $backCalcGst     = round($payableAmount - $backCalcTaxable);
    // Distribute GST evenly — both get floor, add remainder to CGST
$totalCgst = (int) floor($backCalcGst / 2);
$totalSgst = (int) floor($backCalcGst / 2);
// If odd number, split equally (both same)
if ($backCalcGst % 2 !== 0) {
    $totalCgst = $totalSgst = (int) round($backCalcGst / 2);
}
    $taxableAmt      = $backCalcTaxable;
}
        // ── Paid amount ────────────────────────────────────────────────────
        $paidAmount = $isCredit
            ? max(0, min(
                (float)($request->credit_cash_amount ?? 0)
                + (float)($request->credit_gpay_amount ?? 0)
                + (float)($request->credit_card_amount ?? 0),
                $payableAmount
            ))
            : (float)($request->paid_amount ?? $payableAmount);
 
        // ✅ Exchange sales: change_amount = 0 (refund is handled separately by shop)
        $changeAmount = $isExchangeSale
            ? 0
            : ($isCredit ? 0 : max(0, round($paidAmount - $payableAmount)));
 
        // ── Auto-detect partial credit ─────────────────────────────────────
        $creditBalance     = max(0, round($payableAmount - $paidAmount));
        $hasPartialCredit  = !$isCredit && !$isExchangeSale && $creditBalance > 0.50;
        $createCreditEntry = $isCredit || $hasPartialCredit;
 
        if (!$createCreditEntry) {
            $creditBalance = 0;
        }
 
        // ── Notes with scheme info ─────────────────────────────────────────
        $notesText = $notesRaw;
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied, 2)
            );
        }
 
        // ── Create sale ────────────────────────────────────────────────────
        $sale = SalesTransaction::create([
            'invoice_no'             => SalesTransaction::generateInvoiceNo(),
            'contact_id'             => $request->contact_id ?: null,
            'sale_date'              => $request->sale_date,
            'sale_time'              => $request->sale_time ?? now()->format('H:i:s'),
            'status'                 => 'completed',
            'payment_type'           => $request->payment_type,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => round($subtotalRaw),
            'discount_amount'        => round($totalItemDisc + $billDisc),
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $payableAmount,
            'paid_amount'            => round($paidAmount),
            'change_amount'          => $changeAmount,
 
            'cash_amount' => $isCredit
                ? (float)($request->credit_cash_amount ?? 0)
                : ($request->cash_amount ?? 0),
            'card_amount' => $isCredit
                ? (float)($request->credit_card_amount ?? 0)
                : ($request->card_amount ?? 0),
            'gpay_amount' => $isCredit
                ? (float)($request->credit_gpay_amount ?? 0)
                : ($request->gpay_amount ?? 0),
 
            'card_last4'             => $request->card_last4        ?? null,
            'card_bank'              => $request->card_bank         ?? null,
            'card_txn_id'            => $request->card_txn_id       ?? null,
            'card_holder_name'       => $request->card_holder_name  ?? null,
            'upi_txn_id'             => $request->upi_txn_id        ?? null,
            'upi_id'                 => $request->upi_id            ?? null,
            'upi_payer_name'         => $request->upi_payer_name    ?? null,
            'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
            'split_card_last4'       => $request->split_card_last4  ?? null,
            'split_card_txn_id'      => $request->split_card_txn_id ?? null,
            'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
            'split_upi_id'           => $request->split_upi_id      ?? null,
            // ✅ Store OJ exchange amount (return credit) for invoice display
            'old_jewellery_exchange' => $ojExchangeTotal,
            'advance_id'             => $request->advance_id        ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no ?? null,
            'scheme_id'              => $request->scheme_id          ?? null,
            'scheme_applied'         => $schemeApplied,
            'scheme_enrollment_no'   => $request->scheme_enrollment_no ?? null,
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            'kyc_required'           => $request->boolean('kyc_required'),
            'kyc_doc_type'           => $request->kyc_doc_type      ?? null,
            'kyc_pan'                => $request->kyc_pan           ?? null,
            'kyc_aadhaar'            => $request->kyc_aadhaar       ?? null,
            'kyc_doc_name'           => $request->kyc_doc_name      ?? null,
            'split_bill_label'       => $request->split_bill_label  ?? null,
            'split_bill_total'       => $request->split_bill_total  ?? null,
 
            'credit_due_date' => ($isCredit || $hasPartialCredit)
                ? ($request->credit_due_date ?? $request->partial_credit_due_date ?? null)
                : null,
        ]);
 
        // ── Sale items ─────────────────────────────────────────────────────
        foreach ($calcItems as $item) {
            SaleItem::create($this->buildSaleItemData($item, $sale->id));
            $this->markStockSold($item, $item['unit_price']);
        }
 
        // ── Old jewellery ──────────────────────────────────────────────────
        if ($request->old_jewellery_enabled && !empty($request->old_jewellery_items)) {
            $this->storeOldJewellery($request->old_jewellery_items, $sale->id);
        }
 
        // ── Deduct advance ─────────────────────────────────────────────────
        if ($advanceApplied > 0 && $request->advance_id) {
            \App\Models\CustomerAdvance::where('id', $request->advance_id)
                ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                ->increment('used_amount', $advanceApplied);
        }
 
        // ── Record scheme redemption ───────────────────────────────────────
        if ($schemeApplied > 0 && $request->scheme_id) {
            $existingNotes = \App\Models\CustomerScheme::find($request->scheme_id)?->notes ?? '';
            \App\Models\CustomerScheme::where('id', $request->scheme_id)
                ->update([
                    'actual_end_date' => now()->toDateString(),
                    'redeemed_at'     => now(),
                    'closure_reason'  => 'redeemed_on_sale',
                    'notes'           => trim(
                        $existingNotes
                        . ' | Redeemed ₹' . number_format($schemeApplied, 2)
                        . ' on Invoice ' . $sale->invoice_no
                        . ' dated ' . now()->format('d M Y')
                    ),
                ]);
        }
 
        // ── Create CustomerCredit entry ────────────────────────────────────
        if ($createCreditEntry && $creditBalance > 0) {
            $credit = \App\Models\CustomerCredit::create([
                'contact_id'           => $sale->contact_id,
                'sales_transaction_id' => $sale->id,
                'credit_no'            => \App\Models\CustomerCredit::generateCreditNo(),
                'credit_date'          => $sale->sale_date,
                'credit_amount'        => $payableAmount,
                'paid_amount'          => $paidAmount,
                'balance_amount'       => $creditBalance,
                'status'               => $paidAmount > 0 ? 'partial' : 'open',
                'due_date'             => $request->credit_due_date
                                      ?? $request->partial_credit_due_date
                                      ?? null,
                'notes'                => $notesText,
                'kyc_doc_type'         => $request->kyc_doc_type ?? null,
                'kyc_pan'              => $request->kyc_pan      ?? null,
                'kyc_aadhaar'          => $request->kyc_aadhaar  ?? null,
                'kyc_doc_name'         => $request->kyc_doc_name ?? null,
                'created_by'           => auth()->id(),
            ]);
 
            $sale->update(['credit_id' => $credit->id]);
        }
 
        // ── Cash-split tag rename ──────────────────────────────────────────
        if ($request->filled('split_bill_label') && !empty($request->split_tag_weights)) {
            $this->applySplitTagRenames($request->split_tag_weights, $request->split_bill_label);
        }
 
        return $sale;
    });
 
   // ── Activity Log ──────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'created',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [],
        newValues   : [
            'invoice_no'     => $sale->invoice_no,
            'customer'       => $sale->customer?->name ?? 'Walk-in',
            'sale_date'      => $sale->sale_date,
            'payment_type'   => ucfirst($sale->payment_type),
            'total_amount'   => '₹' . number_format($sale->total_amount),
            'paid_amount'    => '₹' . number_format($sale->paid_amount),
            'item_count'     => $sale->items()->count(),
            'discount'       => $sale->discount_amount > 0
                                    ? '₹' . number_format($sale->discount_amount)
                                    : '—',
            'oj_exchange'    => $sale->old_jewellery_exchange > 0
                                    ? '₹' . number_format($sale->old_jewellery_exchange)
                                    : '—',
            'advance_used'   => $sale->advance_applied > 0
                                    ? '₹' . number_format($sale->advance_applied)
                                    : '—',
            'scheme_used'    => $sale->scheme_applied > 0
                                    ? '₹' . number_format($sale->scheme_applied)
                                    : '—',
            'credit_balance' => isset($creditBalance) && $creditBalance > 0
                                    ? '₹' . number_format($creditBalance)
                                    : '—',
        ],
        note        : 'Sale ₹' . number_format($sale->total_amount)
                      . ' · ' . ucfirst($sale->payment_type)
                      . ($sale->customer?->name ? ' · ' . $sale->customer->name : '')
    );
 
    return response()->json([
        'status'     => 'success',
        'message'    => 'Sale saved! Invoice: ' . $sale->invoice_no . ' 🎉',
        'invoice_no' => $sale->invoice_no,
        'redirect'   => route('sales.show', $sale),
    ]);
}
    // ══════════════════════════════════════════════
    // UPDATE
    // ══════════════════════════════════════════════
    public function update(Request $request, SalesTransaction $sale)
    {
        if ($sale->status === 'cancelled') {
            return response()->json(['status' => 'error', 'message' => 'Cancelled sales cannot be edited.'], 422);
        }

        $this->validateSaleRequest($request, withSaleItemId: true);

        // ── Capture BEFORE values ─────────────────────────────────────────
    $oldValues = [
        'customer'       => $sale->customer?->name ?? 'Walk-in',
        'sale_date'      => $sale->sale_date,
        'payment_type'   => ucfirst($sale->payment_type),
        'total_amount'   => '₹' . number_format($sale->total_amount),
        'paid_amount'    => '₹' . number_format($sale->paid_amount),
        'discount'       => '₹' . number_format($sale->discount_amount),
        'oj_exchange'    => $sale->old_jewellery_exchange > 0
                                ? '₹' . number_format($sale->old_jewellery_exchange)
                                : '—',
        'item_count'     => $sale->items->count(),
    ];

        DB::transaction(function () use ($request, $sale) {
            $incomingSaleItemIds = collect($request->items)->pluck('sale_item_id')->filter()->toArray();

            $sale->items->filter(fn($si) => !in_array($si->id, $incomingSaleItemIds))
                ->each(function ($removed) {
                    $this->markStockRestored($removed->tag_no, $removed->stock_item_id);
                    $removed->delete();
                });

            [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst] = $this->calcItems($request->items);

            $billDisc   = (float) ($request->discount_amount ?? 0);
            $subtotal   = $subtotalRaw - $totalItemDisc;
            $taxableAmt = max(0, $subtotal - $billDisc);

            if ($billDisc > 0 && $subtotal > 0) {
                $ratio     = $taxableAmt / $subtotal;
                $totalCgst = round($totalCgst * $ratio, 2);
                $totalSgst = round($totalSgst * $ratio, 2);
            }

            $cartTotal       = round($taxableAmt + $totalCgst + $totalSgst, 2);
            $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
            $advanceApplied  = (float) ($request->advance_applied ?? 0);
            $payableAmount   = max(0, round($cartTotal - $ojExchangeTotal - $advanceApplied, 2));
            $paidAmount      = (float) ($request->paid_amount ?? $payableAmount);
            $changeAmount    = max(0, round($paidAmount - $payableAmount, 2));

            $oldAdvanceId      = $sale->advance_id;
            $oldAdvanceApplied = (float) ($sale->advance_applied ?? 0);

            $sale->update([
                'contact_id'               => $request->contact_id ?: null,
                'sale_date'                => $request->sale_date,
                'sale_time'                => $request->sale_time ?? now()->format('H:i:s'),
                'payment_type'             => $request->payment_type,
                'sales_person_id'          => $request->sales_person_id ?: null,
                'subtotal'                 => $subtotalRaw,
                'discount_amount'          => $totalItemDisc + $billDisc,
                'discount_percent'         => $request->discount_percent ?? 0,
                'cgst_amount'              => $totalCgst,
                'sgst_amount'              => $totalSgst,
                'total_amount'             => $payableAmount,
                'paid_amount'              => $paidAmount,
                'change_amount'            => $changeAmount,
                'cash_amount'              => $request->cash_amount ?? 0,
                'card_amount'              => $request->card_amount ?? 0,
                'gpay_amount'              => $request->gpay_amount ?? 0,
                'card_last4'               => $request->card_last4        ?? null,
                'card_bank'                => $request->card_bank         ?? null,
                'card_txn_id'              => $request->card_txn_id       ?? null,
                'card_holder_name'         => $request->card_holder_name  ?? null,
                'upi_txn_id'               => $request->upi_txn_id        ?? null,
                'upi_id'                   => $request->upi_id            ?? null,
                'upi_payer_name'           => $request->upi_payer_name    ?? null,
                'upi_bank_ref'             => $request->upi_bank_ref      ?? null,
                'split_card_last4'         => $request->split_card_last4  ?? null,
                'split_card_txn_id'        => $request->split_card_txn_id ?? null,
                'split_upi_txn_id'         => $request->split_upi_txn_id  ?? null,
                'split_upi_id'             => $request->split_upi_id      ?? null,
                'old_jewellery_exchange'   => $ojExchangeTotal,
                'advance_id'               => $request->advance_id        ?? null,
                'advance_applied'          => $advanceApplied,
                'advance_voucher_no'       => $request->advance_voucher_no ?? null,
                'notes'                    => $request->notes,
            ]);

            foreach ($calcItems as $item) {
                $data = $this->buildSaleItemData($item, $sale->id);
                if (!empty($item['sale_item_id'])) {
                    SaleItem::where('id', $item['sale_item_id'])->update($data);
                } else {
                    SaleItem::create($data);
                }
                $this->markStockSold($item, $item['unit_price']);
            }

            \App\Models\OldJewelleryItem::where('sales_transaction_id', $sale->id)->delete();
            if ($request->old_jewellery_enabled && !empty($request->old_jewellery_items)) {
                $this->storeOldJewellery($request->old_jewellery_items, $sale->id);
            }

            if ($oldAdvanceApplied > 0 && $oldAdvanceId) {
                \App\Models\CustomerAdvance::where('id', $oldAdvanceId)
                    ->decrement('used_amount', $oldAdvanceApplied);
            }
            if ($advanceApplied > 0 && $request->advance_id) {
                \App\Models\CustomerAdvance::where('id', $request->advance_id)
                    ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                    ->increment('used_amount', $advanceApplied);
            }
        });

         // ── Capture AFTER values ──────────────────────────────────────────
    $sale->refresh();
    $newValues = [
        'customer'       => $sale->customer?->name ?? 'Walk-in',
        'sale_date'      => $sale->sale_date,
        'payment_type'   => ucfirst($sale->payment_type),
        'total_amount'   => '₹' . number_format($sale->total_amount),
        'paid_amount'    => '₹' . number_format($sale->paid_amount),
        'discount'       => '₹' . number_format($sale->discount_amount),
        'oj_exchange'    => $sale->old_jewellery_exchange > 0
                                ? '₹' . number_format($sale->old_jewellery_exchange)
                                : '—',
        'item_count'     => $sale->items()->count(),
    ];

    // ── Only log changed fields ───────────────────────────────────────
    $changed    = array_keys(array_diff_assoc($newValues, $oldValues));
    $oldChanged = array_intersect_key($oldValues, array_flip($changed));
    $newChanged = array_intersect_key($newValues, array_flip($changed));

    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'edited',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : $oldChanged,
        newValues   : $newChanged,
        note        : 'Sale ' . $sale->invoice_no . ' updated'
                      . ' · ' . ($sale->customer?->name ?? 'Walk-in')
                      . ' · ₹' . number_format($sale->total_amount)
    );


        return response()->json([
            'status'   => 'success',
            'message'  => 'Sale updated! Invoice: ' . $sale->invoice_no,
            'redirect' => route('sales.show', $sale),
        ]);
    }

    // ══════════════════════════════════════════════
    // DESTROY
    // ══════════════════════════════════════════════
    public function destroyold(SalesTransaction $sale)
    {
        if ($sale->status === 'cancelled') {
            return response()->json(['status' => 'error', 'message' => 'Already cancelled!'], 422);
        }

         // ── Activity Log ──────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'deleted',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [
            'customer'     => $sale->customer?->name ?? 'Walk-in',
            'sale_date'    => $sale->sale_date,
            'payment_type' => ucfirst($sale->payment_type),
            'total_amount' => '₹' . number_format($sale->total_amount),
            'paid_amount'  => '₹' . number_format($sale->paid_amount),
            'item_count'   => $sale->items()->count(),
            'status'       => $sale->status,
        ],
        newValues   : [],
        note        : 'Sale ' . $sale->invoice_no . ' cancelled · stock restored'
                      . ($sale->customer?->name ? ' · ' . $sale->customer->name : '')
    );
        DB::transaction(function () use ($sale) {
            foreach ($sale->items as $item) {
                if ($item->stock_item_id) {
                    $baseTag = preg_replace('/-\d{2}$/', '', $item->tag_no);
                    StockItem::where(function ($q) use ($item, $baseTag) {
                        $q->where('id', $item->stock_item_id)
                          ->orWhere('tag_no', 'like', $baseTag . '-%');
                    })->update(['status' => 'in_stock']);
                }
            }
            $sale->update(['status' => 'cancelled']);
        });
        return response()->json(['status' => 'success', 'message' => 'Sale cancelled & stock restored!']);
    }

    public function destroy(SalesTransaction $sale)
{
    if ($sale->status === 'cancelled') {
        return response()->json(['status' => 'error', 'message' => 'Already cancelled!'], 422);
    }

    // ── Verify invoice prefix matches contact type ─────────────────────
    if ($sale->contact_id) {
        $contactType = \App\Models\Contact::where('id', $sale->contact_id)
            ->value('type');

        $expectedPrefix = match($contactType) {
            'supplier' => 'SUPP',
            default    => 'MSK',
        };

        $actualPrefix = explode('-', $sale->invoice_no)[0]; // e.g. 'SALE' or 'SUPP'

        if ($actualPrefix !== $expectedPrefix) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invoice prefix mismatch! Expected ' . $expectedPrefix
                             . ' but found ' . $actualPrefix
                             . '. Please contact admin.',
            ], 422);
        }
    }

    // ── Activity Log ───────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'deleted',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [
            'customer'     => $sale->customer?->name ?? 'Walk-in',
            'sale_date'    => $sale->sale_date,
            'payment_type' => ucfirst($sale->payment_type),
            'total_amount' => '₹' . number_format($sale->total_amount),
            'paid_amount'  => '₹' . number_format($sale->paid_amount),
            'item_count'   => $sale->items()->count(),
            'status'       => $sale->status,
        ],
        newValues   : [],
        note        : 'Sale ' . $sale->invoice_no . ' cancelled · stock restored'
                      . ($sale->customer?->name ? ' · ' . $sale->customer->name : '')
    );

    DB::transaction(function () use ($sale) {
        foreach ($sale->items as $item) {
            if ($item->stock_item_id) {
                $baseTag = preg_replace('/-\d{2}$/', '', $item->tag_no);
                StockItem::where(function ($q) use ($item, $baseTag) {
                    $q->where('id', $item->stock_item_id)
                      ->orWhere('tag_no', 'like', $baseTag . '-%');
                })->update(['status' => 'in_stock']);
            }
        }
        $sale->update(['status' => 'cancelled']);
    });

    return response()->json([
        'status'  => 'success',
        'message' => 'Sale cancelled & stock restored! Invoice ' . $sale->invoice_no . ' is now available for reuse.',
    ]);
}
    // ══════════════════════════════════════════════
    // SEARCH STOCK — AJAX
    // ══════════════════════════════════════════════
    public function searchStock_30_3_26(Request $request)
    {
        $q = trim($request->get('q', ''));
        if (strlen($q) < 1) return response()->json([]);

        $rawItems = StockItem::with(['productType','productSubType', 'productMaster'])
            ->where('status', 'in_stock')
            ->where(function ($query) use ($q) {
                $query->where('tag_no',        'like', "%{$q}%")
                      ->orWhere('product_name', 'like', "%{$q}%")
                      ->orWhere('huid_number',  'like', "%{$q}%");
            })
            ->limit(40)->get();

        $groups = [];
        foreach ($rawItems as $item) {
            $baseTag = preg_replace('/-\d{2}$/', '', $item->tag_no);
            $groups[$baseTag][] = $item;
        }

        $results = [];
        foreach ($groups as $baseTag => $siblings) {
            $first         = $siblings[0];
            $pieces        = count($siblings);
            $grossWeight   = array_sum(array_map(fn($s) => (float) $s->gross_weight, $siblings));
            $netWeight     = array_sum(array_map(fn($s) => (float) ($s->net_weight ?: $s->gross_weight), $siblings));
            $wastageWeight = array_sum(array_map(fn($s) => (float) ($s->wastage_weight ?? 0), $siblings));
            $makingAmt     = array_sum(array_map(fn($s) => (float) ($s->making_charge_amt ?? 0), $siblings));
            $huids         = array_filter(array_map(fn($s) => $s->huid_number, $siblings));

            $results[] = [
                'id'                 => $first->id,
                'stock_item_ids'     => array_map(fn($s) => $s->id, $siblings),
                'db_tag_nos'         => array_map(fn($s) => $s->tag_no, $siblings),
                'tag_no'             => $baseTag,
                'product_master_id'  => $first->product_master_id,
                'product_name'       => $first->productMaster?->product_name ?? $first->product_name,
                'product_type'       => $first->productType->type_name ?? ($first->product_type ?? ''),
                'sub_type_name'      => $first->productSubType?->sub_type_name
                     ?? $first->purchaseSplit?->productSubType?->sub_type_name
                     ?? null,
                'metal_type'         => $first->metal_type,
                'purity'             => $first->purity,
                'hsn_code'           => $first->hsn_code,
                'huid_number'        => implode(', ', $huids),
                'pieces'             => $pieces,
                'gross_weight'       => $grossWeight,
                'net_weight'         => $netWeight,
                'wastage_percent'    => (float) ($first->wastage_percent ?? 0),
                'wastage_weight'     => $wastageWeight,
                'making_charge_type' => $first->making_charge_type ?? 'per_gram',
                'making_charge_rate' => (float) ($first->making_charge_rate ?? 0),
                'making_charge_amt'  => $makingAmt,
                'cost_price'         => array_sum(array_map(fn($s) => (float) $s->cost_price, $siblings)),
                'sale_price'         => array_sum(array_map(fn($s) => (float) ($s->sale_price ?? 0), $siblings)),
            ];
        }
        return response()->json(array_values($results));
    }

    public function searchStockold(Request $request)
{
    $q = trim($request->get('q', ''));
    if (strlen($q) < 1) return response()->json([]);

    // ── Existing tagged stock items ───────────────────────────────────
    $rawItems = StockItem::with(['productType','productSubType', 'productMaster'])
        ->where('status', 'in_stock')
        ->where(function ($query) use ($q) {
            $query->where('tag_no',        'like', "%{$q}%")
                  ->orWhere('product_name', 'like', "%{$q}%")
                  ->orWhere('huid_number',  'like', "%{$q}%");
        })
        ->limit(30)->get();

    $groups = [];
    foreach ($rawItems as $item) {
        $baseTag = preg_replace('/-\d{2}$/', '', $item->tag_no);
        $groups[$baseTag][] = $item;
    }

    $results = [];
    foreach ($groups as $baseTag => $siblings) {
        $first       = $siblings[0];
        $pieces      = count($siblings);
        $grossWeight = array_sum(array_map(fn($s) => (float) $s->gross_weight, $siblings));
        $netWeight   = array_sum(array_map(fn($s) => (float) ($s->net_weight ?: $s->gross_weight), $siblings));
        $wastageWeight = array_sum(array_map(fn($s) => (float) ($s->wastage_weight ?? 0), $siblings));
        $makingAmt   = array_sum(array_map(fn($s) => (float) ($s->making_charge_amt ?? 0), $siblings));
        $huids       = array_filter(array_map(fn($s) => $s->huid_number, $siblings));

        $results[] = [
            'id'                 => $first->id,
            'stock_item_ids'     => array_map(fn($s) => $s->id, $siblings),
            'db_tag_nos'         => array_map(fn($s) => $s->tag_no, $siblings),
            'tag_no'             => $baseTag,
            'ornament_type'      => $first->productMaster?->ornament_type  ?? $first->ornament_type ,   // ← normal tagged item
            'product_master_id'  => $first->product_master_id,
            'product_name'       => $first->productMaster?->product_name ?? $first->product_name,
            'product_type'       => $first->productType->type_name ?? ($first->product_type ?? ''),
            'sub_type_name'      => $first->productSubType?->sub_type_name ?? null,
            'metal_type'         => $first->metal_type,
            'purity'             => $first->purity,
            'hsn_code'           => $first->hsn_code,
            'huid_number'        => implode(', ', $huids),
            'pieces'             => $pieces,
            'gross_weight'       => $grossWeight,
            'net_weight'         => $netWeight,
            'wastage_percent'    => (float) ($first->wastage_percent ?? 0),
            'wastage_weight'     => $wastageWeight,
            'making_charge_type' => $first->making_charge_type ?? 'per_gram',
            'making_charge_rate' => (float) ($first->making_charge_rate ?? 0),
            'making_charge_amt'  => $makingAmt,
            'cost_price'         => array_sum(array_map(fn($s) => (float) $s->cost_price, $siblings)),
            'sale_price'         => array_sum(array_map(fn($s) => (float) ($s->sale_price ?? 0), $siblings)),
        ];
    }

    // ── NEW: MRP products from product_masters ────────────────────────
    $mrpProducts = \App\Models\ProductMaster::with(['productType'])
        ->where('ornament_type', 'mrp')
        ->where(function ($query) use ($q) {
            $query->where('product_name', 'like', "%{$q}%")
                  ->orWhere('product_code', 'like', "%{$q}%");
        })
        ->limit(10)->get();

    foreach ($mrpProducts as $pm) {
        // Find matching ornament pool for this metal type
        $pool = \App\Models\OrnamentPool::where('metal_type', strtolower($pm->metal_type ?? 'gold'))
            ->where('status', 'active')
            ->where('available_weight', '>', 0)
            ->first();

        $results[] = [
            'id'                  => null,
            'stock_item_ids'      => [],
            'db_tag_nos'          => [],
            'tag_no'              => 'MRP-' . $pm->product_code,
            'ornament_type'       => 'mrp',           // ← KEY FLAG
            'product_master_id'   => $pm->id,
            'product_name'        => $pm->product_name,
            'product_type'        => $pm->productType->type_name ?? '',
            'sub_type_name'       => null,
            'metal_type'          => $pm->metal_type ?? 'gold',
            'purity'              => $pm->purity ?? '',
            'hsn_code'            => $pm->hsn_code ?? '71131910',
            'huid_number'         => '',
            'pieces'              => 1,
            'gross_weight'        => 0,   // owner will enter
            'net_weight'          => 0,
            'wastage_percent'     => (float) ($pm->wastage_percent ?? 0),
            'wastage_weight'      => 0,
            'making_charge_type'  => $pm->making_charge_type ?? 'per_gram',
            'making_charge_rate'  => (float) ($pm->making_charge_rate ?? 0),
            'making_charge_amt'   => 0,
            'cost_price'          => 0,
            'sale_price'          => 0,
            // Pool info for display in dropdown
            'pool_available'      => $pool ? (float)$pool->available_weight : 0,
            'pool_metal'          => $pool ? ucfirst($pool->metal_type) : '',
            'pool_purity'         => $pool ? $pool->purity : '',
            'pool_id'             => $pool?->id,
        ];
    }

    return response()->json(array_values($results));
}


public function searchStock(Request $request)
{
    $q = trim($request->get('q', ''));
    if (strlen($q) < 1) return response()->json([]);
 
    // ── Existing tagged stock items ───────────────────────────────────────
    $rawItems = StockItem::with(['productType','productSubType', 'productMaster'])
        ->where('status', 'in_stock')
        ->where(function ($query) use ($q) {
            $query->where('tag_no',        'like', "%{$q}%")
                  ->orWhere('product_name', 'like', "%{$q}%")
                  ->orWhere('huid_number',  'like', "%{$q}%");
        })
        ->limit(30)->get();
 
    $groups = [];
    foreach ($rawItems as $item) {
        $baseTag = preg_replace('/-\d{2}$/', '', $item->tag_no);
        $groups[$baseTag][] = $item;
    }
 
    $results = [];
    foreach ($groups as $baseTag => $siblings) {
        $first         = $siblings[0];
        $pieces        = count($siblings);
        $grossWeight   = array_sum(array_map(fn($s) => (float) $s->gross_weight, $siblings));
        $netWeight     = array_sum(array_map(fn($s) => (float) ($s->net_weight ?: $s->gross_weight), $siblings));
        $wastageWeight = array_sum(array_map(fn($s) => (float) ($s->wastage_weight ?? 0), $siblings));
        $makingAmt     = array_sum(array_map(fn($s) => (float) ($s->making_charge_amt ?? 0), $siblings));
        $huids         = array_filter(array_map(fn($s) => $s->huid_number, $siblings));
 
        $results[] = [
            'id'                 => $first->id,
            'stock_item_ids'     => array_map(fn($s) => $s->id, $siblings),
            'db_tag_nos'         => array_map(fn($s) => $s->tag_no, $siblings),
            'tag_no'             => $baseTag,
            'ornament_type'      => $first->productMaster?->ornament_type ?? $first->ornament_type,
            'product_master_id'  => $first->product_master_id,
            'product_name'       => $first->productMaster?->product_name ?? $first->product_name,
            'product_type'       => $first->productType->type_name ?? ($first->product_type ?? ''),
            'sub_type_name'      => $first->productSubType?->sub_type_name ?? null,
            'metal_type'         => $first->metal_type,
            'purity'             => $first->purity,
            'hsn_code'           => $first->hsn_code,
            'huid_number'        => implode(', ', $huids),
            'pieces'             => $pieces,
            'gross_weight'       => $grossWeight,
            'net_weight'         => $netWeight,
            'wastage_percent'    => (float) ($first->wastage_percent ?? 0),
            'wastage_weight'     => $wastageWeight,
            'making_charge_type' => $first->making_charge_type ?? 'per_gram',
            'making_charge_rate' => (float) ($first->making_charge_rate ?? 0),
            'making_charge_amt'  => $makingAmt,
            'cost_price'         => array_sum(array_map(fn($s) => (float) $s->cost_price, $siblings)),
            'sale_price'         => array_sum(array_map(fn($s) => (float) ($s->sale_price ?? 0), $siblings)),
        ];
    }
 
    // ── MRP products from product_masters ─────────────────────────────────
    $mrpProducts = \App\Models\ProductMaster::with(['productType'])
        ->where('ornament_type', 'mrp')
        ->where(function ($query) use ($q) {
            $query->where('product_name', 'like', "%{$q}%")
                  ->orWhere('product_code', 'like', "%{$q}%");
        })
        ->limit(10)->get();
 
    foreach ($mrpProducts as $pm) {
 
        // ── Find the matching active ornament pool for this metal type ────
        $pool = \App\Models\OrnamentPool::where('metal_type', strtolower($pm->metal_type ?? 'gold'))
            ->where('status', 'active')
            ->first();
 
        // ══════════════════════════════════════════════════════════════════
        // ★ FIXED: Use productBalance() helper from OrnamentPool model.
        //
        // Old code computed: entered - used
        // Problem: it never subtracted SOLD weight (sales made directly
        // from pool), so after a sale the balance stayed too high.
        //
        // New code via productBalance() computes:
        //   entered_for_product
        //   - used_for_product   (converted back to bulk purchase)
        //   - sold_for_product   (sold directly from pool via sale_items)
        //
        // Also capped at pool->available_weight so it can never exceed
        // the pool total (handles "Use Entire Pool" deductions correctly).
        // ══════════════════════════════════════════════════════════════════
 
        $productBalance  = 0;
        $productEntered  = 0;
        $productUsed     = 0;
        $productSold     = 0;
 
        if ($pool) {
            // Use the centralized helper — single source of truth
            $productBalance = $pool->productBalance($pm->id);
 
            // Keep individual values for debugging/display
            $productEntered = (float) \App\Models\OrnamentPoolEntry::where('ornament_pool_id', $pool->id)
                ->where('product_master_id', $pm->id)
                ->sum('weight');
 
            $productUsed = (float) \App\Models\OrnamentPoolUsage::where('ornament_pool_id', $pool->id)
                ->where('product_master_id', $pm->id)
                ->sum('weight_used');
 
            // ★ Sold weight — what was sold directly from this pool for this product
            // Try primary method: sale_items has product_master_id column
            try {
                $productSold = (float) \App\Models\SaleItem::where('pool_id', $pool->id)
                    ->where('product_master_id', $pm->id)
                    ->whereHas('salesTransaction', function ($q) {
                        $q->whereNotIn('status', ['cancelled', 'returned']);
                    })
                    ->sum('gross_weight');
            } catch (\Exception $e) {
                // Fallback: sale_items doesn't have product_master_id,
                // match via purchase_split relationship
                try {
                    $productSold = (float) \App\Models\SaleItem::where('pool_id', $pool->id)
                        ->whereHas('purchaseSplit', function ($q) use ($pm) {
                            $q->where('product_master_id', $pm->id);
                        })
                        ->whereHas('salesTransaction', function ($q) {
                            $q->whereNotIn('status', ['cancelled', 'returned']);
                        })
                        ->sum('gross_weight');
                } catch (\Exception $e2) {
                    $productSold = 0;
                }
            }
        }
 
        $results[] = [
            'id'                   => null,
            'stock_item_ids'       => [],
            'db_tag_nos'           => [],
            'tag_no'               => 'MRP-' . $pm->product_code,
            'ornament_type'        => 'mrp',
            'product_master_id'    => $pm->id,
            'product_name'         => $pm->product_name,
            'product_type'         => $pm->productType->type_name ?? '',
            'sub_type_name'        => null,
            'metal_type'           => $pm->metal_type ?? 'gold',
            'purity'               => $pm->purity ?? '',
            'hsn_code'             => $pm->hsn_code ?? '71131910',
            'huid_number'          => '',
            'pieces'               => 1,
            'gross_weight'         => 0,
            'net_weight'           => 0,
            'wastage_percent'      => (float) ($pm->wastage_percent ?? 0),
            'wastage_weight'       => 0,
            'making_charge_type'   => $pm->making_charge_type ?? 'per_gram',
            'making_charge_rate'   => (float) ($pm->making_charge_rate ?? 0),
            'making_charge_amt'    => 0,
            'cost_price'           => 0,
            'sale_price'           => 0,
            // ★ REAL balance: entered - used - sold, capped at pool available
            'pool_available'       => $productBalance,
            'pool_metal'           => $pool ? ucfirst($pool->metal_type) : '',
            'pool_purity'          => $pool ? ($pool->purity ?? '') : '',
            'pool_id'              => $pool?->id,
            // Breakdown for debugging
            'pool_product_entered' => $productEntered,
            'pool_product_used'    => $productUsed,
            'pool_product_sold'    => $productSold,
        ];
    }
 
    return response()->json(array_values($results));
}
    // ══════════════════════════════════════════════
    // GET DAILY RATE — AJAX
    // ══════════════════════════════════════════════
    public function getDailyRate(Request $request)
    {
        $metal  = $request->get('metal', 'gold');
        $purity = $request->get('purity');

        $query = DailyRate::where('status', 'active')
                    ->where('metal', $metal)
                    ->whereDate('effective_date', '<=', today())
                    ->orderBy('effective_date', 'desc');
        if ($purity) $query->where('purity', $purity);

        $rate = $query->first();
        if (!$rate) return response()->json(['rate' => 0, 'found' => false]);

        return response()->json([
            'found'    => true,
            'rate'     => (float) $rate->rate,
            'rate_per' => $rate->rate_per,
            'purity'   => $rate->purity,
            'metal'    => $rate->metal,
            'date'     => $rate->effective_date,
        ]);
    }

    // ══════════════════════════════════════════════
    // CREDIT — INDEX
    // ══════════════════════════════════════════════
    public function creditIndex()
    {
        $credits = \App\Models\CustomerCredit::with(['contact', 'sale', 'payments'])
            ->orderByDesc('created_at')
            ->get();

        $totalOutstanding = $credits->whereIn('status', ['open', 'partial', 'overdue'])->sum('balance_amount');
        $overdueCount     = $credits->where('status', 'overdue')->count();
        $partialCount     = $credits->where('status', 'partial')->count();
        $openCount        = $credits->where('status', 'open')->count();

        return view('credits.index', compact(
            'credits', 'totalOutstanding', 'overdueCount', 'partialCount', 'openCount'
        ));
    }

    // ══════════════════════════════════════════════
    // CREDIT — COLLECT PAYMENT  ← UPDATED
    // ══════════════════════════════════════════════
    public function collectPaymentold(Request $request, \App\Models\CustomerCredit $credit)
    {
        $request->validate([
            'amount_paid'    => 'required|numeric|min:0.01|max:' . $credit->balance_amount,
            'payment_method' => 'required|in:cash,card,gpay,upi,bank,cheque',
            'reference_no'   => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:500',
            'payment_date'   => 'required|date',
        ]);

        if ($credit->status === 'paid' || $credit->status === 'written_off') {
            return response()->json([
                'status'  => 'error',
                'message' => 'This credit is already ' . $credit->status . '.',
            ], 422);
        }

        DB::transaction(function () use ($request, $credit) {
            \App\Models\CreditPayment::create([
                'customer_credit_id' => $credit->id,
                'contact_id'         => $credit->contact_id,
                'receipt_no'         => \App\Models\CreditPayment::generateReceiptNo(),
                'payment_date'       => $request->payment_date,
                'amount_paid'        => $request->amount_paid,
                'payment_method'     => $request->payment_method,
                'reference_no'       => $request->reference_no ?? null,
                'notes'              => $request->notes ?? null,
                'created_by'         => auth()->id(),
            ]);

            // Recalculate balance + status on credit record
            $credit->recalculate();

            // ── Update paid_amount on the linked sale ───────────────────
            if ($credit->sales_transaction_id) {
                $freshCredit = $credit->fresh();

                // paid_amount on sale = total paid so far against credit
                $updateData = ['paid_amount' => $freshCredit->paid_amount];

                // When fully paid → set sale paid_amount = total_amount so balance = ₹0
                if ($freshCredit->status === 'paid') {
                    $updateData['paid_amount'] = $freshCredit->credit_amount;
                }

                \App\Models\SalesTransaction::where('id', $credit->sales_transaction_id)
                    ->update($updateData);
            }
        });

        $credit->refresh();

        return response()->json([
            'status'         => 'success',
            'message'        => 'Payment of ₹' . number_format($request->amount_paid, 2)
                                . ' recorded. Balance: ₹' . number_format($credit->balance_amount, 2),
            'balance_amount' => $credit->balance_amount,
            'credit_status'  => $credit->status,
        ]);
    }

    public function collectPayment(Request $request, \App\Models\CustomerCredit $credit)
{
    // ── Calculate real balance before validation ─────────────────────
    // Formula: balance = sale.total_amount - sale.paid_amount - SUM(credit_payments)
    $sale = \App\Models\SalesTransaction::find($credit->sales_transaction_id);

    $originalPaid      = round((float)($sale->paid_amount ?? 0), 2);
    $creditPaymentsSum = round(
        \App\Models\CreditPayment::where('customer_credit_id', $credit->id)->sum('amount_paid'),
        2
    );
    $totalPaid      = round($originalPaid + $creditPaymentsSum, 2);
    $realBalance    = round(max(0, (float)$sale->total_amount - $totalPaid), 2);

    $request->validate([
        'amount_paid'    => 'required|numeric|min:0.01|max:' . $realBalance,
        'payment_method' => 'required|in:cash,card,gpay,upi,bank,cheque',
        'reference_no'   => 'nullable|string|max:100',
        'notes'          => 'nullable|string|max:500',
        'payment_date'   => 'required|date',
    ]);

    if ($credit->status === 'paid' || $credit->status === 'written_off') {
        return response()->json([
            'status'  => 'error',
            'message' => 'This credit is already ' . $credit->status . '.',
        ], 422);
    }

    DB::transaction(function () use ($request, $credit, $sale, $originalPaid) {

        // ── 1. Record the credit payment ────────────────────────────
        \App\Models\CreditPayment::create([
            'customer_credit_id' => $credit->id,
            'contact_id'         => $credit->contact_id,
            'receipt_no'         => \App\Models\CreditPayment::generateReceiptNo(),
            'payment_date'       => $request->payment_date,
            'amount_paid'        => $request->amount_paid,
            'payment_method'     => $request->payment_method,
            'reference_no'       => $request->reference_no ?? null,
            'notes'              => $request->notes ?? null,
            'created_by'         => auth()->id(),
        ]);

        // ── 2. Recalculate using correct formula ────────────────────
        // total_paid  = sales_transaction.paid_amount (READ ONLY)
        //             + SUM(credit_payments.amount_paid) after new payment
        // balance_due = sales_transaction.total_amount - total_paid
        // ✅ NEVER update sales_transaction table

        $newCreditPaymentsSum = round(
            \App\Models\CreditPayment::where('customer_credit_id', $credit->id)
                ->sum('amount_paid'),
            2
        );

        $newTotalPaid  = round($originalPaid + $newCreditPaymentsSum, 2);
        $newBalanceDue = round(max(0, (float)$sale->total_amount - $newTotalPaid), 2);

        $newStatus = $newBalanceDue <= 0
            ? 'paid'
            : ($newCreditPaymentsSum > 0 ? 'partial' : 'open');

        // ── 3. Update customer_credits ONLY ─────────────────────────
        // ✅ Never touch sales_transactions table
        $credit->update([
            'paid_amount'    => $newTotalPaid,
            'balance_amount' => $newBalanceDue,
            'status'         => $newStatus,
        ]);
    });

    $credit->refresh();

    // ── Activity Log ──────────────────────────────────────────────────────
\App\Models\ActivityLog::log(
    module      : 'sale',
    action      : 'payment',
    recordId    : $sale->id,
    recordLabel : $sale->invoice_no,
    oldValues   : [],
    newValues   : [
        'payment_method'  => ucfirst($request->payment_method),
        'amount_paid'     => '₹' . number_format($request->amount_paid),
        'payment_date'    => $request->payment_date,
        'balance_after'   => '₹' . number_format($credit->balance_amount),
        'credit_status'   => ucfirst($credit->status),
        'reference_no'    => $request->reference_no ?? '—',
    ],
    note        : 'Credit payment ₹' . number_format($request->amount_paid)
                  . ' · Balance: ₹' . number_format($credit->balance_amount)
                  . ($credit->contact?->name ? ' · ' . $credit->contact->name : '')
);

    return response()->json([
        'status'         => 'success',
        'message'        => 'Payment of ₹' . number_format($request->amount_paid, 2)
                            . ' recorded. Balance: ₹' . number_format($credit->balance_amount, 2),
        'balance_amount' => $credit->balance_amount,
        'credit_status'  => $credit->status,
    ]);
}
    // ══════════════════════════════════════════════
    // CREDIT — PRINT RECEIPT
    // ══════════════════════════════════════════════
    public function printReceiptold(\App\Models\CreditPayment $payment)
    {
        $payment->load(['credit.contact', 'credit.sale']);
        return view('credits.receipt', compact('payment'));
    }

    public function printReceipt(\App\Models\CreditPayment $payment)
{
    // Load all relationships the receipt blade needs
    $payment->load([
        'customerCredit',
        'customerCredit.contact',
        'customerCredit.sale',   // SalesTransaction via customerCredit
    ]);
 
    return view('credits.receipt', compact('payment'));
}



    // ══════════════════════════════════════════════
    // API — CUSTOMER ADVANCE
    // ══════════════════════════════════════════════
    public function getCustomerAdvance(Request $request)
    {
        $contactId = $request->get('contact_id');
        if (!$contactId) return response()->json(null);

        $advance = \App\Models\CustomerAdvance::available()
            ->forContact($contactId)
            ->orderByDesc('id')
            ->first();

        if (!$advance) return response()->json(null);

        return response()->json([
            'id'           => $advance->id,
            'voucher_no'   => $advance->voucher_no,
            'total_amount' => (float) $advance->total_amount,
            'used_amount'  => (float) $advance->used_amount,
            'balance'      => (float) $advance->balance,
        ]);
    }

    // ══════════════════════════════════════════════
    // API — CUSTOMER CREDIT SUMMARY
    // ══════════════════════════════════════════════
    public function getCustomerCreditSummary(Request $request)
    {
        $contactId = $request->get('contact_id');
        if (!$contactId) return response()->json(null);

        $credits = \App\Models\CustomerCredit::open()
            ->forContact($contactId)
            ->get();

        if ($credits->isEmpty()) return response()->json(['total_outstanding' => 0, 'count' => 0]);

        return response()->json([
            'count'             => $credits->count(),
            'total_outstanding' => $credits->sum('balance_amount'),
            'overdue_amount'    => $credits->where('status', 'overdue')->sum('balance_amount'),
            'oldest_due_date'   => $credits->whereNotNull('due_date')->min('due_date'),
        ]);
    }

    // ══════════════════════════════════════════════
    // API — CUSTOMER SCHEMES
    // ══════════════════════════════════════════════
    public function getCustomerSchemes(Request $request)
    {
        $contactId = $request->get('contact_id');
        if (!$contactId) return response()->json([]);

        $schemes = \App\Models\CustomerScheme::with('scheme')
            ->where('contact_id', $contactId)
            ->whereIn('status', ['completed', 'closed_early'])
            ->whereNull('redeemed_at')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn($cs) => [
                'id'                => $cs->id,
                'enrollment_no'     => $cs->enrollment_no,
                'scheme_name'       => $cs->scheme?->name ?? 'Gold Scheme',
                'status'            => $cs->status,
                'status_label'      => $cs->status_label,
                'total_paid_amount' => (float) $cs->total_paid_amount,
                'total_paid_count'  => $cs->total_paid_count,
                'duration_months'   => $cs->total_months,
                'start_date'        => $cs->start_date?->format('d M Y'),
                'actual_end_date'   => $cs->actual_end_date?->format('d M Y'),
            ]);

        return response()->json($schemes);
    }

    // ══════════════════════════════════════════════
    // API — CUSTOMER CREDITS (for POS warning panel)
    // ══════════════════════════════════════════════
    public function getCustomerCreditsold(Request $request)
    {
      
        $contactId = $request->get('contact_id');
        if (!$contactId) return response()->json([]);

        $sales = \App\Models\SalesTransaction::where('contact_id', $contactId)
            ->where('status', 'completed')
            ->whereColumn('paid_amount', '<', 'total_amount')
            ->orderByDesc('sale_date')
            ->get()
            ->map(function ($s) {
                $balance   = (float) $s->total_amount - (float) $s->paid_amount;
                $isOverdue = $s->credit_due_date && \Carbon\Carbon::parse($s->credit_due_date)->isPast();

                return [
                    'id'             => $s->id,
                    'invoice_no'     => $s->invoice_no,
                    'sale_date'      => $s->sale_date?->format('d M Y'),
                    'due_date'       => $s->credit_due_date
                                           ? \Carbon\Carbon::parse($s->credit_due_date)->format('d M Y')
                                           : null,
                    'total_amount'   => (float) $s->total_amount,
                    'paid_amount'    => (float) $s->paid_amount,
                    'balance_amount' => round($balance, 2),
                    'is_overdue'     => $isOverdue,
                    'status_label'   => $isOverdue ? 'Overdue' : 'Pending',
                ];
            })
            ->filter(fn($s) => $s['balance_amount'] > 0)
            ->values();

        return response()->json($sales);
    }

    public function getCustomerCredits(Request $request)
{

    $contactId = $request->get('contact_id');
    if (!$contactId) return response()->json([]);

    $sales = \App\Models\SalesTransaction::where('contact_id', $contactId)
        ->where('status', 'completed')
        ->whereColumn('paid_amount', '<', 'total_amount')
        ->orderByDesc('sale_date')
        ->get();

    // Load all credit records + their payments for these sales in one query
    // (avoids N+1 — one query instead of one per sale)
    $creditRecords = \App\Models\CustomerCredit::with('payments')
        ->whereIn('sales_transaction_id', $sales->pluck('id'))
        ->get()
        ->keyBy('sales_transaction_id');

    $result = $sales->map(function ($s) use ($creditRecords) {

        // ── Same formula as show() ────────────────────────────────────
        // Upfront paid at sale creation — READ ONLY
        $originalPaid = round((float) ($s->paid_amount ?? 0), 2);

        // SUM of all credit payments collected after the sale
        $creditRecord      = $creditRecords->get($s->id);
        $creditPaymentsSum = $creditRecord
            ? round($creditRecord->payments->sum('amount_paid'), 2)
            : 0.0;

        // Total paid so far (matches show() logic exactly)
        $totalPaid  = round($originalPaid + $creditPaymentsSum, 2);

        // Balance = total bill - total paid
        $balanceDue = round(max(0, (float) $s->total_amount - $totalPaid), 2);

        $isOverdue = $s->credit_due_date
            && \Carbon\Carbon::parse($s->credit_due_date)->isPast()
            && $balanceDue > 0;

        return [
            'id'             => $s->id,
            'invoice_no'     => $s->invoice_no,
            'sale_date'      => $s->sale_date?->format('d M Y'),
            'due_date'       => $s->credit_due_date
                                    ? \Carbon\Carbon::parse($s->credit_due_date)->format('d M Y')
                                    : null,
            'total_amount'   => (float) $s->total_amount,
            'paid_amount'    => $totalPaid,       // ✅ includes credit payments
            'balance_amount' => $balanceDue,      // ✅ correct remaining balance
            'is_overdue'     => $isOverdue,
            'status_label'   => $isOverdue ? 'Overdue' : 'Pending',
        ];
    })
    ->filter(fn($s) => $s['balance_amount'] > 0)  // ✅ only truly unpaid sales
    ->values();

    return response()->json($result);
}
    // ══════════════════════════════════════════════
    // PRIVATE HELPERS
    // ══════════════════════════════════════════════

    private function applySplitTagRenames(array $splitTagWeights, string $billLabel): void
    {
        foreach ($splitTagWeights as $entry) {
            $originalTagNo = $entry['original_tag_no'] ?? null;
            $newTagNo      = $entry['new_tag_no']      ?? null;
            $weight        = isset($entry['weight']) ? (float) $entry['weight'] : null;
            if (!$originalTagNo || !$newTagNo) continue;
            \App\Models\StockItem::where('tag_no', $originalTagNo)
                ->update(array_filter([
                    'tag_no'       => $newTagNo,
                    'gross_weight' => $weight,
                ], fn($v) => $v !== null));
        }
    }

    private function storeOldJewelleryold(array $ojItems, int $saleId): void
    {
        foreach ($ojItems as $oj) {
            \App\Models\OldJewelleryItem::create([
                'sales_transaction_id' => $saleId,
                'description'          => $oj['description']    ?? null,
                'metal_type'           => $oj['metal_type']     ?? 'gold',
                'purity'               => $oj['purity']         ?? null,
                'gross_weight'         => (float) ($oj['gross_weight']   ?? 0),
                'dust_weight'          => (float) ($oj['dust_weight']    ?? 0),
                'net_weight'           => (float) ($oj['net_weight']     ?? 0),
                'exchange_rate'        => (float) ($oj['exchange_rate']  ?? 0),
                'exchange_value'       => (float) ($oj['exchange_value'] ?? 0),
                'condition'            => $oj['condition'] ?? 'melting',
                'notes'                => $oj['notes']     ?? null,
                'status'               => 'received',
                'received_by'          => auth()->id(),
            ]);
        }
    }
    private function storeOldJewellery(array $ojItems, int $saleId): void
{
    foreach ($ojItems as $oj) {
        $metal = $oj['metal_type'] ?? 'gold';
        
        \App\Models\OldJewelleryItem::create([
            'sales_transaction_id' => $saleId,
            'description'          => $oj['description'] ?? ('Old ' . ucfirst($metal)),
            'metal_type'           => $metal,
            'purity'               => $oj['purity']         ?? null,
            'gross_weight'         => (float) ($oj['gross_weight']   ?? 0),
            'dust_weight'          => (float) ($oj['dust_weight']    ?? 0),
            'net_weight'           => (float) ($oj['net_weight']     ?? 0),
            'exchange_rate'        => (float) ($oj['exchange_rate']  ?? 0),
            'exchange_value'       => (float) ($oj['exchange_value'] ?? 0),
            'condition'            => $oj['condition'] ?? 'melting',
            'notes'                => $oj['notes']     ?? null,
            'status'               => 'received',
            'received_by'          => auth()->id(),
        ]);
    }
}

    private function markStockSold(array $item, float $salePrice): void
    {
        $tagNo = $item['tag_no'] ?? null;
        if (!$tagNo) return;

        $idsToMark = [];
        if (!empty($item['stock_item_ids']) && is_array($item['stock_item_ids'])) {
            $idsToMark = array_map('intval', $item['stock_item_ids']);
        } elseif (!empty($item['stock_item_id'])) {
            $idsToMark = [(int) $item['stock_item_id']];
        }

        $siblingIds = StockItem::where(function ($q) use ($tagNo) {
            $q->where('tag_no', $tagNo)
              ->orWhere('tag_no', 'like', $tagNo . '-%');
        })->pluck('id')->toArray();

        $allIds = array_unique(array_merge($idsToMark, $siblingIds));
        if (!empty($allIds)) {
            StockItem::whereIn('id', $allIds)->update([
                'status'     => 'sold',
                'sale_price' => $salePrice,
            ]);
        }
    }

    private function markStockRestored(string $tagNo, ?int $stockItemId = null): void
    {
        StockItem::where(function ($q) use ($tagNo) {
            $q->where('tag_no', $tagNo)
              ->orWhere('tag_no', 'like', $tagNo . '-%');
        })->update(['status' => 'in_stock']);
    }

   private function buildSaleItemData(array $item, int $salesTransactionId): array
{
    $pieces = max(1, (int)($item['qty'] ?? $item['pieces'] ?? 1));  // ← get qty
    
   $grossWeight  = (float)$item['gross_weight'];
$netWeight    = (float)($item['net_weight'] ?? $item['gross_weight']);
$wastageWt    = (float)($item['wastage_weight'] ?? 0);
    $wastageAmt   = round($wastageWt * (float)($item['daily_rate_used'] ?? 0), 2);

    return [
        'sales_transaction_id' => $salesTransactionId,
        'pool_id'              => $item['pool_id'] ?? null,
        'stock_item_id'        => $item['stock_item_id'],
        'product_master_id'    => $item['product_master_id'] ?? null,
        'tag_no'               => $item['tag_no'],
        'product_name'         => $item['product_name'],
        'product_type'         => $item['product_type']       ?? null,
        'metal_type'           => $item['metal_type']         ?? null,
        'purity'               => $item['purity']             ?? null,
        'huid_number'          => $item['huid_number']        ?? null,
        'gross_weight'         => $grossWeight,        // ← now 4g for qty=2
        'net_weight'           => $netWeight,          // ← now 4g for qty=2
        'wastage_percent'      => $item['wastage_percent']    ?? 0,
        'wastage_weight'       => $wastageWt,          // ← multiplied
        'wastage_amount'       => $wastageAmt,
        'daily_rate_used'      => $item['daily_rate_used']    ?? 0,
       'metal_cost'    => (float)($item['metal_cost'] ?? 0),
        'making_charge_type'   => $item['making_charge_type'] ?? 'per_gram',
        'making_charge_rate'   => $item['making_charge_rate'] ?? 0,
        'quantity'             => $pieces,             // ← store actual qty
        'unit_price'           => $item['unit_price'], // ← keep per-unit price
        'making_charge' => (float)($item['making_charge'] ?? 0),
        'discount'             => $item['discount']           ?? 0,
        'subtotal'             => $item['after_disc'],
        'cgst_rate'            => $item['cgst_rate']          ?? 1.5,
        'sgst_rate'            => $item['sgst_rate']          ?? 1.5,
        'cgst_amount'          => $item['cgst_amt'],
        'sgst_amount'          => $item['sgst_amt'],
        'total'                => $item['line_total'],
        'ornament_type'        => $item['ornament_type'] ?? 'tag',
        'pieces'               => $pieces,
    ];
}

   private function calcItems(array $items): array
{
    $subtotalRaw   = 0;
    $totalItemDisc = 0;
    $totalCgst     = 0;
    $totalSgst     = 0;
    $calcItems     = [];

    foreach ($items as $item) {
        $pieces    = max(1, (int)($item['qty'] ?? $item['pieces'] ?? 1));
        $unitBase  = ($item['unit_price'] ?? 0) + ($item['making_charge'] ?? 0);
       $base         = $unitBase;       // ← multiply by pieces here
        $itemDisc  = $item['discount'] ?? 0;
        $afterDisc = max(0, $base - $itemDisc);    // ← now qty-multiplied
        $cgstRate  = $item['cgst_rate'] ?? 1.5;
        $sgstRate  = $item['sgst_rate'] ?? 1.5;
        $lineCgst  = round($afterDisc * $cgstRate / 100, 2);
        $lineSgst  = round($afterDisc * $sgstRate / 100, 2);
        $lineTotal = round($afterDisc + $lineCgst + $lineSgst, 2);

       $subtotalRaw += $unitBase;    // ← qty-multiplied
        $totalItemDisc += $itemDisc;
        $totalCgst     += $lineCgst;
        $totalSgst     += $lineSgst;

        $calcItems[] = array_merge($item, [
            'after_disc' => $afterDisc,            // ← now correct total
            'cgst_amt'   => $lineCgst,
            'sgst_amt'   => $lineSgst,
            'line_total' => $lineTotal,
            'pieces'     => $pieces,
        ]);
    }

    return [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst];
}

    private function validateSaleRequest(Request $request, bool $withSaleItemId = false): void
    {
        $rules = [
            'contact_id'                 => 'nullable|exists:contacts,id',
            'final_amount' => 'nullable|numeric|min:0',
            'sale_date'                  => 'required|date',
            'sale_time'                  => 'nullable',
            'payment_type'               => 'required|in:cash,card,gpay,multiple,credit',
            'sales_person_id'            => 'nullable|exists:users,id',
            'items'                      => 'required|array|min:1',
            'items.*.stock_item_ids'     => 'nullable|array',
            'items.*.stock_item_ids.*'   => 'nullable|exists:stock_items,id',
            'items.*.pieces'             => 'nullable|integer|min:1',
            'items.*.tag_no'             => 'required|string',
            'items.*.product_name'       => 'required|string',
            'items.*.gross_weight'       => 'required|numeric|min:0',
            'items.*.net_weight'         => 'nullable|numeric|min:0',
            'items.*.wastage_percent'    => 'nullable|numeric|min:0',
            'items.*.wastage_weight'     => 'nullable|numeric|min:0',
            'items.*.daily_rate_used'    => 'nullable|numeric|min:0',
            'items.*.metal_cost'         => 'nullable|numeric|min:0',
            'items.*.making_charge_type' => 'nullable|in:per_gram,per_piece',
            'items.*.making_charge_rate' => 'nullable|numeric|min:0',
            'items.*.unit_price'         => 'required|numeric|min:0',
            'items.*.making_charge'      => 'nullable|numeric|min:0',
            'items.*.discount'           => 'nullable|numeric|min:0',
            'items.*.cgst_rate'          => 'nullable|numeric|min:0|max:100',
            'items.*.sgst_rate'          => 'nullable|numeric|min:0|max:100',
            'discount_amount'            => 'nullable|numeric|min:0',
            'discount_percent'           => 'nullable|numeric|min:0|max:100',
            'paid_amount'                => 'nullable|numeric|min:0',
            'cash_amount'                => 'nullable|numeric|min:0',
            'card_amount'                => 'nullable|numeric|min:0',
            'gpay_amount'                => 'nullable|numeric|min:0',
            'notes'                      => 'nullable|string',
            'card_last4'                 => 'nullable|string|max:10',
            'card_bank'                  => 'nullable|string|max:100',
            'card_txn_id'                => 'nullable|string|max:100',
            'card_holder_name'           => 'nullable|string|max:100',
            'upi_txn_id'                 => 'nullable|string|max:100',
            'upi_id'                     => 'nullable|string|max:100',
            'upi_payer_name'             => 'nullable|string|max:100',
            'upi_bank_ref'               => 'nullable|string|max:100',
            'split_card_last4'           => 'nullable|string|max:10',
            'split_card_txn_id'          => 'nullable|string|max:100',
            'split_upi_txn_id'           => 'nullable|string|max:100',
            'split_upi_id'               => 'nullable|string|max:100',
            'kyc_required'               => 'nullable|boolean',
            'kyc_doc_type'               => 'nullable|in:pan,aadhaar,both',
            'kyc_pan'                    => 'nullable|string|max:10',
            'kyc_aadhaar'                => 'nullable|string|max:12',
            'kyc_doc_name'               => 'nullable|string|max:200',
            'scheme_id'                  => 'nullable|exists:customer_schemes,id',
            'scheme_applied'             => 'nullable|numeric|min:0',
            'scheme_enrollment_no'       => 'nullable|string|max:50',
            'items.*.ornament_type' => 'nullable|in:tag,mrp',
'items.*.pool_id'       => 'nullable|integer|exists:ornament_pools,id',
        ];

        if ($withSaleItemId) {
            $rules['items.*.sale_item_id'] = 'nullable|exists:sale_items,id';
        }

        $request->validate($rules);
    }

    private function getDailyRatesJson()
    {
        return DailyRate::where('status', 'active')
            ->whereDate('effective_date', '<=', today())
            ->orderBy('effective_date', 'desc')
            ->get()
            ->unique('metal')
            ->map(fn($r) => [
                'metal'    => $r->metal,
                'purity'   => $r->purity,
                'rate'     => (float) $r->rate,
                'rate_per' => $r->rate_per,
                'currency' => $r->currency ?? 'INR',
            ])->values();
    }


}