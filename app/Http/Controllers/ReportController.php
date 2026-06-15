<?php
// app/Http/Controllers/ReportController.php

namespace App\Http\Controllers;

use App\Models\SalesTransaction;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockItem;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\OldJewelleryItem;
use App\Models\BulkPurchase;
use App\Models\CustomerScheme;
use App\Models\CustomerSchemePayment;

use App\Models\CustomerAdvance;
use App\Models\CustomerAdvancePayment;
use App\Models\Counter;
use App\Models\PurchaseSplit;

class ReportController extends Controller
{
    // ══════════════════════════════════════════════════════
    // SALES REPORT
    // ══════════════════════════════════════════════════════
  
public function sales(Request $request)
{
    $period   = $request->get('period', 'this_month');
    $dateFrom = $request->get('date_from');
    $dateTo   = $request->get('date_to');
    $metal    = $request->get('metal', 'all');
    $payment  = $request->get('payment', 'all');
    $search   = $request->get('search', '');
    $searchBy = $request->get('search_by', 'invoice');

    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);

    // ── Base query ────────────────────────────────────────────────────────────
    $query = SalesTransaction::with(['customer', 'items'])
        ->where('status', 'completed')
        ->whereBetween('sale_date', [$from, $to]);

    if ($payment !== 'all') {
        $query->where('payment_type', $payment);
    }

    if ($search) {
        if ($searchBy === 'customer') {
            $query->whereHas('customer', fn($c) =>
                $c->where('name',  'like', "%{$search}%")
                  ->orWhere('phone','like', "%{$search}%")
            );
        } else {
            $query->where('invoice_no', 'like', "%{$search}%");
        }
    }

    $sales = $query->orderByDesc('sale_date')->orderByDesc('id')->get();

    if ($metal !== 'all') {
        $sales = $sales->filter(fn($s) =>
            $s->items->contains(fn($i) => strtolower($i->metal_type) === strtolower($metal))
        )->values();
    }

    $saleIds = $sales->pluck('id');

    // ══════════════════════════════════════════════════════════════════════════
    // RETURN LOGIC
    // ══════════════════════════════════════════════════════════════════════════

    // ALL returns that belong to sales in this report (regardless of return date)
    $allReturnsForSales = SaleReturn::where('status', 'completed')
        ->whereIn('sales_transaction_id', $saleIds)
        ->get();

    // Returns processed IN this date period (for the KPI banner count)
    $returnsInPeriod  = SaleReturn::where('status', 'completed')
        ->whereBetween('return_date', [$from, $to])
        ->get();
    $totalReturnCount = $returnsInPeriod->count();

    // Identify which sales are FULLY returned vs PARTIALLY returned
    $returnedSaleIds     = $allReturnsForSales->pluck('sales_transaction_id')->unique();
    $fullReturnedSaleIds = collect();
    $partReturnedSaleIds = collect();

    foreach ($returnedSaleIds as $saleId) {
        $origSale          = $sales->firstWhere('id', $saleId);
        $origItemCount     = $origSale ? $origSale->items->count() : 0;
        $returnedItemCount = \App\Models\SaleReturnItem::whereHas('saleReturn',
            fn($q) => $q->where('sales_transaction_id', $saleId)->where('status', 'completed')
        )->count();

        if ($origItemCount > 0 && $returnedItemCount >= $origItemCount) {
            $fullReturnedSaleIds->push($saleId);
        } else {
            $partReturnedSaleIds->push($saleId);
        }
    }

    // Identify exchange new-sales
    $exchangeSales   = $sales->filter(fn($s) =>
        ($s->old_jewellery_exchange ?? 0) > 0 &&
        str_contains($s->notes ?? '', 'Exchange —')
    );
    $exchangeSaleIds = $exchangeSales->pluck('id');

    // Part-return deduction amount
    $partReturnDeduction = round(
        $allReturnsForSales
            ->whereIn('sales_transaction_id', $partReturnedSaleIds->toArray())
            ->sum('net_refund_amount'),
        2
    );

    // Cash refund amount (non-exchange returns only, for KPI display)
    $cashRefundReturns   = $allReturnsForSales->filter(fn($r) => $r->refund_method !== 'exchange');
    $totalReturnAmount   = round($cashRefundReturns->sum('net_refund_amount'), 2);
    $returnsForTheseSales = round($allReturnsForSales->sum('net_refund_amount'), 2);

    // ══════════════════════════════════════════════════════════════════════════
    // REVENUE CALCULATION
    // ══════════════════════════════════════════════════════════════════════════
    $grossRevenue = round(
        $sales->whereNotIn('id', $fullReturnedSaleIds)->sum('total_amount'),
        2
    );
    $totalRevenue = round(max(0, $grossRevenue - $partReturnDeduction), 2);
    $totalSales   = $sales->count();

    // ══════════════════════════════════════════════════════════════════════════
    // PAYMENT BREAKDOWN — cash/card/gpay AT SALE (mirrors dashboard exactly)
    // ══════════════════════════════════════════════════════════════════════════
    $cashAtSale = 0.0;
    $cardAtSale = 0.0;
    $gpayAtSale = 0.0;

    foreach ($sales as $sale) {
        $pt         = $sale->payment_type;
        $isExchange = $exchangeSaleIds->contains($sale->id);

        if ($fullReturnedSaleIds->contains($sale->id)) {
            continue;
        }

        if ($isExchange) {
            $cashAtSale += (float)($sale->cash_amount ?? 0);
            $cardAtSale += (float)($sale->card_amount ?? 0);
            $gpayAtSale += (float)($sale->gpay_amount ?? 0);
            continue;
        }

        if ($pt === 'cash') {
            $cashAtSale += (float)($sale->paid_amount ?? $sale->total_amount);
        } elseif ($pt === 'card') {
            $cardAtSale += (float)($sale->paid_amount ?? $sale->total_amount);
        } elseif ($pt === 'gpay') {
            $gpayAtSale += (float)($sale->paid_amount ?? $sale->total_amount);
        } elseif ($pt === 'multiple') {
            $cashAtSale += (float)($sale->cash_amount ?? 0);
            $cardAtSale += (float)($sale->card_amount ?? 0);
            $gpayAtSale += (float)($sale->gpay_amount ?? 0);
        } elseif ($pt === 'credit') {
            $cashAtSale += (float)($sale->cash_amount ?? 0);
            $cardAtSale += (float)($sale->card_amount ?? 0);
            $gpayAtSale += (float)($sale->gpay_amount ?? 0);
        }
    }

    // Subtract part-return deductions from cash
    $cashAtSale = round(max(0, $cashAtSale - $partReturnDeduction), 2);
    $cardAtSale = round($cardAtSale, 2);
    $gpayAtSale = round($gpayAtSale, 2);

    // ══════════════════════════════════════════════════════════════════════════
    // CREDIT COLLECTIONS IN THIS PERIOD — mirrors dashboard exactly
    // ══════════════════════════════════════════════════════════════════════════

    // Exclude credit records linked to fully returned sales (same as dashboard)
    $creditIdsForReturnedSales = collect();
    if ($fullReturnedSaleIds->isNotEmpty()) {
        $creditIdsForReturnedSales = \App\Models\CustomerCredit::whereIn('sales_transaction_id', $fullReturnedSaleIds)->pluck('id');
    }

    // Credit payments collected within this report's date range
    $creditPaymentsInPeriod = \App\Models\CreditPayment::whereBetween('payment_date', [$from, $to])
        ->when(
            $creditIdsForReturnedSales->isNotEmpty(),
            fn($q) => $q->whereNotIn('customer_credit_id', $creditIdsForReturnedSales)
        )
        ->get();

    $cashFromCreditCollections = round($creditPaymentsInPeriod->where('payment_method', 'cash')->sum('amount_paid'), 2);
    $cardFromCreditCollections = round($creditPaymentsInPeriod->where('payment_method', 'card')->sum('amount_paid'), 2);
    $gpayFromCreditCollections = round($creditPaymentsInPeriod->whereIn('payment_method', ['gpay', 'upi'])->sum('amount_paid'), 2);

    // Final payment totals = sale receipts + credit collections (dashboard formula)
    $totalCash = round($cashAtSale + $cashFromCreditCollections, 2);
    $totalCard = round($cardAtSale + $cardFromCreditCollections, 2);
    $totalGpay = round($gpayAtSale + $gpayFromCreditCollections, 2);

    // ══════════════════════════════════════════════════════════════════════════
    // CREDIT OUTSTANDING — balance from THIS report's sales (mirrors dashboard)
    // ══════════════════════════════════════════════════════════════════════════
    $salesCredit   = $sales->where('payment_type', 'credit')->whereNotIn('id', $fullReturnedSaleIds);
    $creditSaleIds = $salesCredit->pluck('id');

    // Outstanding balance for credit sales in this report
    $totalCreditBalance = 0;
    if ($saleIds->isNotEmpty()) {
        $totalCreditBalance = round(
            \App\Models\CustomerCredit::whereIn('sales_transaction_id', $saleIds)
                ->when(
                    $fullReturnedSaleIds->isNotEmpty(),
                    fn($q) => $q->whereNotIn('sales_transaction_id', $fullReturnedSaleIds->toArray())
                )
                ->sum('balance_amount'),
            2
        );
    }
    $totalCredit = $totalCreditBalance;

    // ── Credit detail records for the credit section table ────────────────────
    $customerCredits = \App\Models\CustomerCredit::with(['contact', 'payments', 'sale'])
        ->whereIn('sales_transaction_id', $creditSaleIds)
        ->get();

    // Per-credit payment map: sales_transaction_id → credit info
    $creditMap = $customerCredits->keyBy('sales_transaction_id')
        ->map(fn($cr) => [
            'credit_no'      => $cr->credit_no,
            'credit_amount'  => (float) $cr->credit_amount,
            'paid_amount'    => (float) $cr->paid_amount,
            'balance_amount' => (float) $cr->balance_amount,
            'status'         => $cr->status,
            'due_date'       => $cr->due_date,
            'payments'       => $cr->payments,
            'credit_id'      => $cr->id,
        ]);

    // Aggregate KPIs for the credit section
    $creditTotalGiven     = round($customerCredits->sum('credit_amount'),  2);
    $creditTotalCollected = round($customerCredits->sum('paid_amount'),    2);
    $creditTotalBalance   = round($customerCredits->sum('balance_amount'), 2);

    $creditOpenCount    = $customerCredits->where('status', 'open')->count();
    $creditPartialCount = $customerCredits->where('status', 'partial')->count();
    $creditPaidCount    = $customerCredits->where('status', 'paid')->count();
    $creditOverdueCount = $customerCredits->filter(fn($c) =>
        in_array($c->status, ['open', 'partial', 'overdue']) &&
        $c->due_date && $c->due_date->isPast()
    )->count();
    $creditOverdueAmount = round(
        $customerCredits->filter(fn($c) =>
            in_array($c->status, ['open', 'partial', 'overdue']) &&
            $c->due_date && $c->due_date->isPast()
        )->sum('balance_amount'),
        2
    );
    $creditCollectionRate = $creditTotalGiven > 0
        ? round(($creditTotalCollected / $creditTotalGiven) * 100, 1)
        : 0;

    // ── Payment breakdown collections total (for KPI display in banner) ───────
    $creditCollectedThisPeriod = round($creditPaymentsInPeriod->sum('amount_paid'), 2);

    // ── Other KPIs (exclude fully returned sales) ─────────────────────────────
    $salesCash     = $sales->where('payment_type', 'cash')->whereNotIn('id', $fullReturnedSaleIds);
    $salesCard     = $sales->where('payment_type', 'card')->whereNotIn('id', $fullReturnedSaleIds);
    $salesGpay     = $sales->where('payment_type', 'gpay')->whereNotIn('id', $fullReturnedSaleIds);
    $salesMultiple = $sales->where('payment_type', 'multiple')->whereNotIn('id', $fullReturnedSaleIds);

    $activeSales   = $sales->whereNotIn('id', $fullReturnedSaleIds);
    $totalDiscount = round($activeSales->sum('discount_amount'), 2);
    $totalCgst     = round($activeSales->sum('cgst_amount'), 2);
    $totalSgst     = round($activeSales->sum('sgst_amount'), 2);
    $totalTax      = round($totalCgst + $totalSgst, 2);
    $avgOrder      = $totalSales > 0 ? round($totalRevenue / $totalSales, 2) : 0;

    $cashOnlySales    = round($salesCash->sum('total_amount'), 2);
    $cardOnlySales    = round($salesCard->sum('total_amount'), 2);
    $gpayOnlySales    = round($salesGpay->sum('total_amount'), 2);
    $multipleSalesAmt = round($salesMultiple->sum('total_amount'), 2);
    $creditSales      = round($salesCredit->sum('total_amount'), 2);

    $cashFromMultiple = round($salesMultiple->sum('cash_amount'), 2);
    $cardFromMultiple = round($salesMultiple->sum('card_amount'), 2);
    $gpayFromMultiple = round($salesMultiple->sum('gpay_amount'), 2);

    // ── Payment breakdown cards ───────────────────────────────────────────────
    $paymentBreak = [
        [
            'key'        => 'cash',
            'label'      => 'Cash',
            'emoji'      => '💵',
            'amount'     => $totalCash,   // now includes credit collections
            'pure_count' => $salesCash->count(),
            'pure_amt'   => $cashOnlySales,
            'split_amt'  => 0,
        ],
        [
            'key'        => 'card',
            'label'      => 'Card',
            'emoji'      => '💳',
            'amount'     => $totalCard,   // now includes credit collections
            'pure_count' => $salesCard->count(),
            'pure_amt'   => $cardOnlySales,
            'split_amt'  => 0,
        ],
        [
            'key'        => 'gpay',
            'label'      => 'GPay / UPI',
            'emoji'      => '📱',
            'amount'     => $totalGpay,   // now includes credit collections
            'pure_count' => $salesGpay->count(),
            'pure_amt'   => $gpayOnlySales,
            'split_amt'  => 0,
        ],
        [
            'key'        => 'credit',
            'label'      => 'Credit',
            'emoji'      => '📋',
            'amount'     => $creditSales,
            'pure_count' => $salesCredit->count(),
            'pure_amt'   => $creditSales,
            'split_amt'  => 0,
        ],
        [
            'key'        => 'multiple',
            'label'      => 'Multiple / Split',
            'emoji'      => '🔀',
            'amount'     => $multipleSalesAmt,
            'pure_count' => $salesMultiple->count(),
            'pure_amt'   => $multipleSalesAmt,
            'split_amt'  => 0,
        ],
    ];

    // ── Weight (exclude returned items only) ──────────────────────────────────
    $returnedSaleItemIds = \App\Models\SaleReturnItem::whereHas('saleReturn', fn($q) =>
        $q->where('status', 'completed')
          ->whereIn('sales_transaction_id', $saleIds)
    )->pluck('sale_item_id');

    $totalGrossWt = round(
        \App\Models\SaleItem::whereIn('sales_transaction_id', $saleIds)
            ->when($returnedSaleItemIds->isNotEmpty(), fn($q) => $q->whereNotIn('id', $returnedSaleItemIds))
            ->sum('gross_weight'),
        3
    );
    $totalNetWt = round(
        \App\Models\SaleItem::whereIn('sales_transaction_id', $saleIds)
            ->when($returnedSaleItemIds->isNotEmpty(), fn($q) => $q->whereNotIn('id', $returnedSaleItemIds))
            ->sum('net_weight'),
        3
    );

    // ── Metal breakdown (exclude returned items) ──────────────────────────────
    $metalBreak = \App\Models\SaleItem::whereIn('sales_transaction_id', $saleIds)
        ->when($returnedSaleItemIds->isNotEmpty(), fn($q) => $q->whereNotIn('id', $returnedSaleItemIds))
        ->selectRaw('LOWER(COALESCE(metal_type,\'other\')) as metal,
                     COUNT(*) as pieces,
                     SUM(gross_weight) as gross_wt,
                     SUM(net_weight) as net_wt,
                     SUM(total) as revenue')
        ->groupBy(\DB::raw('LOWER(COALESCE(metal_type,\'other\'))'))
        ->orderByDesc('revenue')
        ->get()
        ->map(fn($m) => [
            'metal'    => $m->metal,
            'pieces'   => (int)$m->pieces,
            'gross_wt' => round((float)$m->gross_wt, 3),
            'net_wt'   => round((float)$m->net_wt, 3),
            'revenue'  => round((float)$m->revenue, 2),
        ]);

    // ── Per-sale return map for table rows ────────────────────────────────────
    $returnMap = $allReturnsForSales->groupBy('sales_transaction_id')
        ->map(function ($rets, $saleId) use ($sales) {
            $origSale          = $sales->firstWhere('id', $saleId);
            $origItemCount     = $origSale ? $origSale->items->count() : 0;
            $returnedItemCount = \App\Models\SaleReturnItem::whereHas('saleReturn',
                fn($q) => $q->where('sales_transaction_id', $saleId)->where('status', 'completed')
            )->count();
            $totalRefunded = round($rets->sum('net_refund_amount'), 2);
            $isExchange    = $rets->contains(fn($r) => $r->refund_method === 'exchange');
            $isFullReturn  = $origItemCount > 0 && $returnedItemCount >= $origItemCount;

            return [
                'count'          => $rets->count(),
                'total_refunded' => $totalRefunded,
                'is_full'        => $isFullReturn,
                'is_exchange'    => $isExchange,
                'return_nos'     => $rets->pluck('return_no')->join(', '),
                'refund_method'  => $rets->first()->refund_method,
            ];
        });

    // ── Excel export ──────────────────────────────────────────────────────────
    if ($request->get('export') === 'excel') {
        return $this->exportSalesExcel(
            $sales, $from, $to,
            $totalRevenue, $totalReturnAmount, $totalReturnCount,
            $totalCash, $totalCard, $totalGpay, $totalCredit,
            $fullReturnedSaleIds
        );
    }

    return view('reports.sales', compact(
        'period','from','to','dateFrom','dateTo',
        'metal','payment','search','searchBy','sales',
        'grossRevenue','totalRevenue',
        'totalReturnAmount','totalReturnCount','returnsForTheseSales',
        'fullReturnedSaleIds','partReturnedSaleIds',
        'totalSales','totalDiscount','totalTax','totalCgst','totalSgst',
        'totalCash','totalCard','totalGpay','totalCredit','avgOrder',
        'totalGrossWt','totalNetWt',
        'metalBreak','paymentBreak',
        'salesCash','salesCard','salesGpay','salesCredit','salesMultiple',
        'cashFromMultiple','cardFromMultiple','gpayFromMultiple',
        'multipleSalesAmt','returnMap','customerCredits','creditMap',
        'creditTotalGiven','creditTotalCollected','creditTotalBalance',
        'creditOpenCount','creditPartialCount','creditPaidCount',
        'creditOverdueCount','creditOverdueAmount','creditCollectionRate',
        // new additions matching dashboard
        'cashAtSale','cardAtSale','gpayAtSale',
        'cashFromCreditCollections','cardFromCreditCollections','gpayFromCreditCollections',
        'creditCollectedThisPeriod'
    ));
}

private function exportSalesExcel(
    $sales, $from, $to,
    $totalRevenue, $totalReturnAmount, $totalReturnCount,
    $totalCash = 0, $totalCard = 0, $totalGpay = 0, $totalCredit = 0,
    $fullReturnedSaleIds = null
) {
    $fullReturnedSaleIds = $fullReturnedSaleIds ?? collect();

    // ── Pull return map ───────────────────────────────────────────────────
    $saleIds = $sales->pluck('id');
    $allReturnsForSales = \App\Models\SaleReturn::where('status', 'completed')
        ->whereIn('sales_transaction_id', $saleIds)
        ->get();

    $returnMap = $allReturnsForSales->groupBy('sales_transaction_id')
        ->map(fn($rets) => [
            'total_refunded' => round($rets->sum('net_refund_amount'), 2),
            'count'          => $rets->count(),
            'is_full'        => false,
        ]);

    foreach ($fullReturnedSaleIds as $sid) {
        if (isset($returnMap[$sid])) {
            $returnMap[$sid]['is_full'] = true;
        }
    }

    // ── Exchange sale detection ───────────────────────────────────────────
    $exchangeSaleIds = $sales->filter(
        fn($s) => ($s->old_jewellery_exchange ?? 0) > 0
               && str_contains($s->notes ?? '', 'Exchange —')
    )->pluck('id');

    $filename = 'sales-report-' . $from . '-to-' . $to . '.csv';
    $headers = [
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        'Pragma'              => 'no-cache',
        'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
        'Expires'             => '0',
    ];

    $callback = function () use (
        $sales, $from, $to,
        $totalRevenue, $totalReturnAmount, $totalReturnCount,
        $totalCash, $totalCard, $totalGpay, $totalCredit,
        $fullReturnedSaleIds, $returnMap, $exchangeSaleIds
    ) {
        $handle = fopen('php://output', 'w');
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

        $row = fn(array $cols) => fputcsv($handle, $cols);

        $activeSales = $sales->whereNotIn('id', $fullReturnedSaleIds);

        // ── Build bill-level rows grouped by metal ────────────────────────
        // ONE ROW PER BILL (not per item)
        $metalGroups  = [];
        $exchangeRows = [];

        // ── computeRawLine closure (matches invoice.blade.php exactly) ────
        $computeRawLine = function($item) {
            if (!empty($item->line_total_excl_gst) && (float)$item->line_total_excl_gst > 0)
                return (float)$item->line_total_excl_gst;
            if (!empty($item->subtotal) && (float)$item->subtotal > 0)
                return (float)$item->subtotal;
            $storedTotal = (float)($item->total ?? 0);
            $cgstRate    = (float)($item->cgst_rate ?? 1.5);
            $sgstRate    = (float)($item->sgst_rate ?? 1.5);
            if ($storedTotal > 0 && ($cgstRate + $sgstRate) > 0)
                return round($storedTotal / (1 + ($cgstRate + $sgstRate) / 100), 2);
            $metalCost  = (float)($item->metal_cost ?? 0);
            $rate       = (float)($item->daily_rate_used ?? 0);
            $netWt      = (float)($item->net_weight ?: $item->gross_weight);
            $mcAmt      = (float)($item->making_charge ?? 0);
            $wastageAmt = (float)($item->wastage_amount ?? 0);
            if ($wastageAmt == 0 && ($item->wastage_weight ?? 0) > 0 && $rate > 0)
                $wastageAmt = round(round((float)$item->wastage_weight, 3) * $rate, 2);
            return $metalCost > 0
                ? ($metalCost + $wastageAmt + $mcAmt)
                : ($rate * $netWt + $wastageAmt + $mcAmt);
        };

        foreach ($activeSales as $sale) {
            $isExchange = $exchangeSaleIds->contains($sale->id);
            $pt         = strtoupper($sale->payment_type);
            $entryType  = match(true) {
                $pt === 'CREDIT' => 'CREDIT SALES',
                $isExchange      => 'EXCHANGE SALES',
                default          => 'CASH SALES',
            };

            $saleDate  = \Carbon\Carbon::parse($sale->sale_date)->format('d-M-Y');

            // ── Recompute GST forward from items (matches invoice.blade.php) ──
            $salesItemsFiltered = $sale->items->filter(fn($i) => ($i->item_type ?? 'sale') === 'sale');
            $avgCgstRate        = $salesItemsFiltered->avg('cgst_rate') ?? 1.5;
            $avgSgstRate        = $salesItemsFiltered->avg('sgst_rate') ?? 1.5;
            $saleSubtotal       = round($salesItemsFiltered->sum($computeRawLine), 2);
            $saleCgstAmt        = round($saleSubtotal * $avgCgstRate / 100, 2);
            $saleSgstAmt        = round($saleSubtotal * $avgSgstRate / 100, 2);
            $saleTotalInclGst   = round($saleSubtotal + $saleCgstAmt + $saleSgstAmt);  // ROUNDED like invoice

            // ── Bill-level totals (ONE ROW PER BILL) ──────────────────────
            $billPieces   = $sale->items->count();
            $billGrossWt  = round($sale->items->sum('gross_weight'), 3);
            $billNetWt    = round($sale->items->sum(fn($i) => $i->net_weight ?: $i->gross_weight), 3);

            // Determine metal — if mixed use first item's metal, else use the metal name
            $billMetal = strtoupper($sale->items->first()?->metal_type ?? 'OTHER');

            $r = [
                'bill_no'      => $sale->invoice_no,
                'sale_date'    => $saleDate,
                'category'     => $billMetal . ' ORNAMENTS',
                'entry_type'   => $entryType,
                'pieces'       => $billPieces,
                'gross_wt'     => $billGrossWt,
                'net_wt'       => $billNetWt,
                'calc_wt'      => $billNetWt,
                'amount'       => $saleSubtotal,       // taxable excl GST
                'sgst'         => $saleSgstAmt,
                'cgst'         => $saleCgstAmt,
                'igst'         => 0,
                'total_amount' => $saleTotalInclGst,   // ROUNDED total
                'is_exchange'  => $isExchange,
                'metal'        => $billMetal,
            ];

            if ($isExchange) {
                $exchangeRows[] = $r;
            } else {
                $metalGroups[$billMetal][] = $r;
            }
        }

        // Grand accumulators
        $gPieces = $gGross = $gNet = $gCalc = $gAmt = $gSgst = $gCgst = $gIgst = $gTotal = 0;

        // ── Header block ──────────────────────────────────────────────────
        $row(['MSK THANGAMALIGAI']);
        $row(['59 , NAGAIKADAI BAZHAR, VIVEKANDAR SALAIRAMANATHAPURAM 623501']);
        $row([
            'DAILY TRANSACTION DETAIL REPORT( METALWISE ) Report For ' .
            \Carbon\Carbon::parse($from)->format('d-M-Y') .
            '  For Branches : (All)  With BookStock Entries'
        ]);
        $row(['For WeightType :- Net   With Cash \\ Bank Balance Details   WithOut Repair \\ Order Delivery (Weight)']);

        // ── Column headers ────────────────────────────────────────────────
        $row([
            'BillNo',        // A
            'SaleDate',      // B
            'Category Name', // C
            'Entry Type',    // D
            'Pieces',        // E
            'GrossWt',       // F
            'NetWt',         // G
            'CalcWt',        // H
            'Amount',        // I (taxable — excl. GST)
            'SGST',          // J
            'CGST',          // K
            'IGST',          // L
            'TotalAmount',   // M
        ]);

        // ── GOLD SALES section label ──────────────────────────────────────
        $row(['', '', '', '', 'GOLD SALES', '', '', '', '', '', '', '', '']);

        // ── Regular sales data rows ───────────────────────────────────────
        foreach ($metalGroups as $metal => $items) {
            $sPieces = $sGross = $sNet = $sCalc = $sAmt = $sSgst = $sCgst = $sIgst = $sTotal = 0;

            foreach ($items as $r) {
                $row([
                    $r['bill_no'],
                    $r['sale_date'],
                    $r['category'],
                    $r['entry_type'],
                    $r['pieces'],
                    $r['gross_wt'],
                    $r['net_wt'],
                    $r['calc_wt'],
                    $r['amount'],
                    $r['sgst'],
                    $r['cgst'],
                    $r['igst'],
                    $r['total_amount'],
                ]);
                $sPieces += $r['pieces'];  $sGross += $r['gross_wt'];
                $sNet    += $r['net_wt'];  $sCalc  += $r['calc_wt'];
                $sAmt    += $r['amount'];  $sSgst  += $r['sgst'];
                $sCgst   += $r['cgst'];    $sIgst  += $r['igst'];
                $sTotal  += $r['total_amount'];
            }

            // Metal subtotal row
            $row([
                '', '',
                $metal . ' SALES',
                '',
                $sPieces,
                round($sGross, 3),
                round($sNet,   3),
                round($sCalc,  3),
                round($sAmt,   2),
                round($sSgst,  2),
                round($sCgst,  2),
                round($sIgst,  2),
                round($sTotal, 2),
            ]);

            $gPieces += $sPieces; $gGross += $sGross; $gNet   += $sNet;
            $gCalc   += $sCalc;   $gAmt   += $sAmt;   $gSgst  += $sSgst;
            $gCgst   += $sCgst;   $gIgst  += $sIgst;  $gTotal += $sTotal;
        }

        // ── Exchange sales rows ───────────────────────────────────────────
        if (!empty($exchangeRows)) {
            $row(array_fill(0, 13, ''));
            $row(['', '', '', '', 'EXCHANGE SALES', '', '', '', '', '', '', '', '']);

            $exPieces = $exGross = $exNet = $exCalc = $exAmt = $exSgst = $exCgst = $exIgst = $exTotal = 0;

            foreach ($exchangeRows as $r) {
                $row([
                    $r['bill_no'],
                    $r['sale_date'],
                    $r['category'],
                    $r['entry_type'],
                    $r['pieces'],
                    $r['gross_wt'],
                    $r['net_wt'],
                    $r['calc_wt'],
                    $r['amount'],
                    $r['sgst'],
                    $r['cgst'],
                    $r['igst'],
                    $r['total_amount'],
                ]);
                $exPieces += $r['pieces'];  $exGross += $r['gross_wt'];
                $exNet    += $r['net_wt'];  $exCalc  += $r['calc_wt'];
                $exAmt    += $r['amount'];  $exSgst  += $r['sgst'];
                $exCgst   += $r['cgst'];    $exIgst  += $r['igst'];
                $exTotal  += $r['total_amount'];
            }

            // Exchange subtotal
            $row([
                '', '',
                'EXCHANGE SALES', '',
                $exPieces,
                round($exGross, 3), round($exNet, 3), round($exCalc, 3),
                round($exAmt,   2), round($exSgst, 2), round($exCgst, 2),
                round($exIgst,  2), round($exTotal, 2),
            ]);

            // Old jewellery deduction
            $totalOldJewellery = round(
                $activeSales->whereIn('id', $exchangeSaleIds)->sum('old_jewellery_exchange'), 2
            );
            if ($totalOldJewellery > 0) {
                $row([
                    '', '',
                    'OLD JEWELLERY (Exchange Taken)', '', '', '', '', '',
                    '-' . $totalOldJewellery, '', '', '', '-' . $totalOldJewellery,
                ]);
            }

            $gPieces += $exPieces; $gGross += $exGross; $gNet   += $exNet;
            $gCalc   += $exCalc;   $gAmt   += $exAmt;   $gSgst  += $exSgst;
            $gCgst   += $exCgst;   $gIgst  += $exIgst;  $gTotal += $exTotal;
        }

        $row(array_fill(0, 13, ''));

        // ── Credit sales row ──────────────────────────────────────────────
        $creditSalesAmt   = round($activeSales->where('payment_type', 'credit')->sum('total_amount'), 2);
        $creditSalesCount = $activeSales->where('payment_type', 'credit')->count();

        if ($creditSalesAmt > 0) {
            $row([
                $creditSalesCount,
                '',
                'AGAINST CREDIT SALES',
                '', '', '', '', '',
                $creditSalesAmt,
                '', '', '',
                $creditSalesAmt,
            ]);
            $row(array_fill(0, 13, ''));
        }

        // ── Account entries section ───────────────────────────────────────
        $row(['AcctName', 'Debit', 'Credit']);

        $salesLedger = round($gTotal + $creditSalesAmt, 2);

        $acct = fn($name, $debit = '', $credit = '') =>
            $row([$name, $debit !== '' ? $debit : '', $credit !== '' ? $credit : '']);

        $acct('22CT GOLD ORNAMENTS  SALES A\\C - LOCAL', $salesLedger, '');
        $acct('BOB CA A/C NO',                           $totalCash,   '');
        $acct('CENTRAL GST - CORPORATE OFFICE',          '',           round($gCgst, 2));
        $acct('INDIAN RUPEES',                           round($gAmt, 2), '');
        $acct('STATE GST - CORPORATE OFFICE',            '',           round($gSgst, 2));
        if ($creditSalesAmt > 0) {
            $acct('SUNDRY DEBTORS', '', $creditSalesAmt);
        }

        $row(array_fill(0, 13, ''));

        // ── Footer ────────────────────────────────────────────────────────
        $row([
            'Generated By :' . (auth()->user()->name ?? 'SYSTEM') .
            ' ( Super User )  At ' . now()->format('d-M-Y h:i:s A')
        ]);

        fclose($handle);
    };

    return response()->stream($callback, 200, $headers);
}
 
private function exportSalesExcel_8_5_26(
    $sales, $from, $to,
    $totalRevenue, $totalReturnAmount, $totalReturnCount,
    $totalCash = 0, $totalCard = 0, $totalGpay = 0, $totalCredit = 0,
    $fullReturnedSaleIds = null
) {
    $fullReturnedSaleIds = $fullReturnedSaleIds ?? collect();
    $filename = 'sales-report-' . $from . '-to-' . $to . '.csv';

    $headers = [
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        'Pragma'              => 'no-cache',
        'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
        'Expires'             => '0',
    ];

    $callback = function () use (
        $sales, $from, $to,
        $totalRevenue, $totalReturnAmount, $totalReturnCount,
        $totalCash, $totalCard, $totalGpay, $totalCredit,
        $fullReturnedSaleIds
    ) {
        $handle = fopen('php://output', 'w');
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

        // Columns: A=BillNo B=CategoryName C=EntryType D=Pieces E=GrossWt
        //          F=NetWt  G=CalcWt       H=Amount    I=SGST   J=CGST  K=IGST  L=TotalAmount

        $w   = fn(int $n) => array_fill(0, $n, '');
        $row = fn(array $cols) => fputcsv($handle, $cols);

        $activeSales = $sales->whereNotIn('id', $fullReturnedSaleIds);

        // Identify exchange sales
        $exchangeSaleIds = $sales->filter(fn($s) =>
            ($s->old_jewellery_exchange ?? 0) > 0 &&
            str_contains($s->notes ?? '', 'Exchange —')
        )->pluck('id');

        // ── Build item rows grouped by metal ─────────────────────────────
        $metalGroups  = [];
        $exchangeRows = [];

        foreach ($activeSales as $sale) {
            $isExchange = $exchangeSaleIds->contains($sale->id);
            $pt         = strtoupper($sale->payment_type);
            $entryType  = match(true) {
                $pt === 'CREDIT'   => 'CREDIT SALES',
                $isExchange        => 'EXCHANGE SALES',
                default            => 'CASH SALES',
            };
            $itemCount = max(1, $sale->items->count());

            foreach ($sale->items as $item) {
                $metal = strtoupper($item->metal_type ?? 'OTHER');
                $r = [
                    'bill_no'      => $sale->invoice_no,
                    'category'     => $metal . ' ORNAMENTS',
                    'entry_type'   => $entryType,
                    'pieces'       => 1,
                    'gross_wt'     => round((float)($item->gross_weight ?? 0), 3),
                    'net_wt'       => round((float)($item->net_weight   ?? 0), 3),
                    'calc_wt'      => round((float)($item->net_weight   ?? 0), 3),
                    'amount'       => round((float)($item->making_amount ?? $item->total ?? 0), 2),
                    'sgst'         => round((float)($sale->sgst_amount  ?? 0) / $itemCount, 2),
                    'cgst'         => round((float)($sale->cgst_amount  ?? 0) / $itemCount, 2),
                    'igst'         => 0,
                    'total_amount' => round((float)($item->total ?? 0), 2),
                    'is_exchange'  => $isExchange,
                ];

                if ($isExchange) {
                    $exchangeRows[] = $r;
                } else {
                    $metalGroups[$metal][] = $r;
                }
            }
        }

        // Grand accumulators
        $gPieces = $gGross = $gNet = $gCalc = $gAmt = $gSgst = $gCgst = $gIgst = $gTotal = 0;

        // ═══════════════════════════════════════
        // ROWS 1–3: Header block
        // ═══════════════════════════════════════
        // Row 1: Shop name in col A
        $row(['MSK THANGAMALIGAI']);

        // Row 2: Address in col A
        $row(['59 , NAGAIKADAI BAZHAR, VIVEKANDAR SALAIRAMANATHAPURAM 623501']);

        // Row 3: Report title with date in col A
        $row([
            'DAILY TRANSACTION DETAIL REPORT( METALWISE ) Report For ' .
            \Carbon\Carbon::parse($from)->format('d-M-Y') .
            '  For Branches : (All)  With BookStock Entries'
        ]);

        // Row 4: Sub-title
        $row(['For WeightType :- Net   With Cash \\ Bank Balance Details   WithOut Repair \\ Order Delivery (Weight)']);

        // ═══════════════════════════════════════
        // ROW 5: Column headers
        // Matches screenshot: BillNo(A) CategoryName(B) EntryType(C) Pieces(D)
        //                     GrossWt(E) NetWt(F) CalcWt(G) Amount(H)
        //                     SGST(I) CGST(J) IGST(K) TotalAmount(L)
        // ═══════════════════════════════════════
        $row([
            'BillNo',         // A
            'Category Name',  // B
            'Entry Type',     // C
            'Pieces',         // D
            'GrossWt',        // E
            'NetWt',          // F
            'CalcWt',         // G
            'Amount',         // H
            'SGST',           // I
            'CGST',           // J
            'IGST',           // K
            'TotalAmount',    // L
        ]);

        // ═══════════════════════════════════════
        // ROW 6: "GOLD SALES" label in col E (index 4)
        // ═══════════════════════════════════════
        $row([
            '',              // A
            '',              // B
            '',              // C
            '',              // D
            'GOLD SALES',   // E ← matches screenshot exactly
            '',              // F
            '',              // G
            '',              // H
            '',              // I
            '',              // J
            '',              // K
            '',              // L
        ]);

        // ── Regular sales data rows ───────────────────────────────────────
        foreach ($metalGroups as $metal => $items) {
            $sPieces = $sGross = $sNet = $sCalc = $sAmt = $sSgst = $sCgst = $sIgst = $sTotal = 0;

            foreach ($items as $r) {
                $row([
                    $r['bill_no'],       // A
                    $r['category'],      // B
                    $r['entry_type'],    // C
                    $r['pieces'],        // D
                    $r['gross_wt'],      // E
                    $r['net_wt'],        // F
                    $r['calc_wt'],       // G
                    $r['amount'],        // H
                    $r['sgst'],          // I
                    $r['cgst'],          // J
                    $r['igst'],          // K
                    $r['total_amount'],  // L
                ]);
                $sPieces += $r['pieces'];   $sGross += $r['gross_wt'];
                $sNet    += $r['net_wt'];   $sCalc  += $r['calc_wt'];
                $sAmt    += $r['amount'];   $sSgst  += $r['sgst'];
                $sCgst   += $r['cgst'];     $sIgst  += $r['igst'];
                $sTotal  += $r['total_amount'];
            }

            // ── Metal subtotal row — same columns as data rows ────────────
            // Screenshot: blank(A), "GOLD SALES"(B), blank(C), Pieces(D),
            //             GrossWt(E), NetWt(F), CalcWt(G), Amount(H),
            //             SGST(I), CGST(J), IGST(K), TotalAmount(L)
            $row([
                '',                    // A blank
                $metal . ' SALES',     // B ← "GOLD SALES" subtotal label
                '',                    // C
                $sPieces,              // D
                round($sGross, 3),     // E
                round($sNet,   3),     // F
                round($sCalc,  3),     // G
                round($sAmt,   2),     // H
                round($sSgst,  2),     // I
                round($sCgst,  2),     // J
                round($sIgst,  2),     // K
                round($sTotal, 2),     // L
            ]);

            $gPieces += $sPieces; $gGross += $sGross; $gNet   += $sNet;
            $gCalc   += $sCalc;   $gAmt   += $sAmt;   $gSgst  += $sSgst;
            $gCgst   += $sCgst;   $gIgst  += $sIgst;  $gTotal += $sTotal;
        }

        // ── Exchange sales rows ───────────────────────────────────────────
        if (!empty($exchangeRows)) {
            $row(array_fill(0, 12, '')); // blank separator

            // Exchange section header in col E (same position as GOLD SALES)
            $row(['', '', '', '', 'EXCHANGE SALES', '', '', '', '', '', '', '']);

            $exPieces = $exGross = $exNet = $exCalc = $exAmt = $exSgst = $exCgst = $exIgst = $exTotal = 0;

            foreach ($exchangeRows as $r) {
                $row([
                    $r['bill_no'], $r['category'], $r['entry_type'],
                    $r['pieces'],  $r['gross_wt'],  $r['net_wt'],
                    $r['calc_wt'], $r['amount'],     $r['sgst'],
                    $r['cgst'],    $r['igst'],        $r['total_amount'],
                ]);
                $exPieces += $r['pieces'];  $exGross += $r['gross_wt'];
                $exNet    += $r['net_wt'];  $exCalc  += $r['calc_wt'];
                $exAmt    += $r['amount'];  $exSgst  += $r['sgst'];
                $exCgst   += $r['cgst'];    $exIgst  += $r['igst'];
                $exTotal  += $r['total_amount'];
            }

            // Exchange subtotal row
            $row([
                '', 'EXCHANGE SALES', '',
                $exPieces,
                round($exGross, 3), round($exNet, 3), round($exCalc, 3),
                round($exAmt,   2), round($exSgst, 2), round($exCgst, 2),
                round($exIgst,  2), round($exTotal, 2),
            ]);

            // Old jewellery deduction row
            $totalOldJewellery = round(
                $activeSales->whereIn('id', $exchangeSaleIds)->sum('old_jewellery_exchange'), 2
            );
            if ($totalOldJewellery > 0) {
                $row([
                    '', 'OLD JEWELLERY (Exchange Taken)', '', '', '', '', '',
                    '-' . $totalOldJewellery, '', '', '', '-' . $totalOldJewellery,
                ]);
            }

            $gPieces += $exPieces; $gGross += $exGross; $gNet   += $exNet;
            $gCalc   += $exCalc;   $gAmt   += $exAmt;   $gSgst  += $exSgst;
            $gCgst   += $exCgst;   $gIgst  += $exIgst;  $gTotal += $exTotal;
        }

        // ── Blank row separator ───────────────────────────────────────────
        $row(array_fill(0, 12, ''));

        // ═══════════════════════════════════════
        // AGAINST CREDIT SALES row
        // Screenshot: count(A), label(B), blanks, Amount(H), blanks, TotalAmount(L)
        // ═══════════════════════════════════════
        $creditSalesAmt   = round($activeSales->where('payment_type', 'credit')->sum('total_amount'), 2);
        $creditSalesCount = $activeSales->where('payment_type', 'credit')->count();

        if ($creditSalesAmt > 0) {
            $row([
                $creditSalesCount,        // A — bill count
                'AGAINST CREDIT SALES',   // B
                '',                        // C
                '',                        // D
                '',                        // E
                '',                        // F
                '',                        // G
                $creditSalesAmt,           // H — amount
                '',                        // I
                '',                        // J
                '',                        // K
                $creditSalesAmt,           // L — total amount
            ]);
            $row(array_fill(0, 12, '')); // blank after credit row
        }

        // ═══════════════════════════════════════
        // ACCOUNT ENTRIES SECTION
        // Screenshot: AcctName(A), Debit(B), Credit(C) — simple 3-column layout
        // ═══════════════════════════════════════
        $row(['AcctName', 'Debit', 'Credit']); // header row

        $salesLedger = round($gTotal + $creditSalesAmt, 2);

        // Each account row: Name(A), Debit(B), Credit(C)
        $acct = fn($name, $debit = '', $credit = '') =>
            $row([$name, $debit !== '' ? $debit : '', $credit !== '' ? $credit : '']);

        $acct('22CT GOLD ORNAMENTS  SALES A\\C - LOCAL', $salesLedger, '');
        $acct('BOB CA A/C NO',                           $totalCash,   '');
        $acct('CENTRAL GST - CORPORATE OFFICE',          '',           round($gCgst, 2));
        $acct('INDIAN RUPEES',                           round($gAmt, 2), '');
        $acct('STATE GST - CORPORATE OFFICE',            '',           round($gSgst, 2));
        if ($creditSalesAmt > 0) {
            $acct('SUNDRY DEBTORS', '', $creditSalesAmt);
        }

        $row(array_fill(0, 12, '')); // blank row

        // ═══════════════════════════════════════
        // FOOTER — Generated by line
        // Screenshot: "Generated By :VIGNESH ( Super User ) At 20-Apr-2026 03:25:51 PM"
        // ═══════════════════════════════════════
        $row([
            'Generated By :' . (auth()->user()->name ?? 'SYSTEM') .
            ' ( Super User )  At ' . now()->format('d-M-Y h:i:s A')
        ]);

        fclose($handle);
    };

    return response()->stream($callback, 200, $headers);
}

private function exportSalesExcel_9_6_26(
    $sales, $from, $to,
    $totalRevenue, $totalReturnAmount, $totalReturnCount,
    $totalCash = 0, $totalCard = 0, $totalGpay = 0, $totalCredit = 0,
    $fullReturnedSaleIds = null
) {
    $fullReturnedSaleIds = $fullReturnedSaleIds ?? collect();

    // ── Pull return map (from exportSalesExcel — correct logic) ──────────
    $saleIds = $sales->pluck('id');
    $allReturnsForSales = \App\Models\SaleReturn::where('status', 'completed')
        ->whereIn('sales_transaction_id', $saleIds)
        ->get();

    $returnMap = $allReturnsForSales->groupBy('sales_transaction_id')
        ->map(fn($rets) => [
            'total_refunded' => round($rets->sum('net_refund_amount'), 2),
            'count'          => $rets->count(),
            'is_full'        => false,
        ]);

    foreach ($fullReturnedSaleIds as $sid) {
        if (isset($returnMap[$sid])) {
            $returnMap[$sid]['is_full'] = true;
        }
    }

    // ── Exchange sale detection (from exportSalesExcel) ───────────────────
    $exchangeSaleIds = $sales->filter(
        fn($s) => ($s->old_jewellery_exchange ?? 0) > 0
               && str_contains($s->notes ?? '', 'Exchange —')
    )->pluck('id');

    $filename = 'sales-report-' . $from . '-to-' . $to . '.csv';
    $headers = [
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        'Pragma'              => 'no-cache',
        'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
        'Expires'             => '0',
    ];

    $callback = function () use (
        $sales, $from, $to,
        $totalRevenue, $totalReturnAmount, $totalReturnCount,
        $totalCash, $totalCard, $totalGpay, $totalCredit,
        $fullReturnedSaleIds, $returnMap, $exchangeSaleIds
    ) {
        $handle = fopen('php://output', 'w');
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

        $row = fn(array $cols) => fputcsv($handle, $cols);

        $activeSales = $sales->whereNotIn('id', $fullReturnedSaleIds);

        // ── Build item rows grouped by metal ──────────────────────────────
        $metalGroups  = [];
        $exchangeRows = [];

        foreach ($activeSales as $sale) {
            $isExchange = $exchangeSaleIds->contains($sale->id);
            $pt         = strtoupper($sale->payment_type);
            $entryType  = match(true) {
                $pt === 'CREDIT' => 'CREDIT SALES',
                $isExchange      => 'EXCHANGE SALES',
                default          => 'CASH SALES',
            };

            $itemCount = max(1, $sale->items->count());

            // ── CORRECT GST calculation (from exportSalesExcel) ───────────
            $cgstAmt     = (float)($sale->cgst_amount ?? 0);
            $sgstAmt     = (float)($sale->sgst_amount ?? 0);
            $totalAmount = (float)$sale->total_amount;

            foreach ($sale->items as $item) {
                $metal = strtoupper($item->metal_type ?? 'OTHER');

                // Per-item amount: item's own total field
                $itemTotal  = round((float)($item->total ?? 0), 2);

                // GST split proportionally per item (correct logic)
                $itemCgst   = round($cgstAmt / $itemCount, 2);
                $itemSgst   = round($sgstAmt / $itemCount, 2);
                $itemGst    = round($itemCgst + $itemSgst, 2);

                // Taxable amount per item = itemTotal - gst  (matches exportSalesExcel)
                $itemTaxable = round($itemTotal - $itemGst, 2);

                $r = [
                    'bill_no'      => $sale->invoice_no,
                    'category'     => $metal . ' ORNAMENTS',
                    'entry_type'   => $entryType,
                    'pieces'       => 1,
                    'gross_wt'     => round((float)($item->gross_weight ?? 0), 3),
                    'net_wt'       => round((float)($item->net_weight   ?? 0), 3),
                    'calc_wt'      => round((float)($item->net_weight   ?? 0), 3),
                    'amount'       => $itemTaxable,   // ← FIXED: taxable amount (excl. GST)
                    'sgst'         => $itemSgst,      // ← FIXED: correct stored SGST
                    'cgst'         => $itemCgst,      // ← FIXED: correct stored CGST
                    'igst'         => 0,
                    'total_amount' => $itemTotal,     // ← FIXED: actual item total
                    'is_exchange'  => $isExchange,
                ];

                if ($isExchange) {
                    $exchangeRows[] = $r;
                } else {
                    $metalGroups[$metal][] = $r;
                }
            }
        }

        // Grand accumulators
        $gPieces = $gGross = $gNet = $gCalc = $gAmt = $gSgst = $gCgst = $gIgst = $gTotal = 0;

        // ── Header block (exportSalesExcel_8_5_26 format) ─────────────────
        $row(['MSK THANGAMALIGAI']);
        $row(['59 , NAGAIKADAI BAZHAR, VIVEKANDAR SALAIRAMANATHAPURAM 623501']);
        $row([
            'DAILY TRANSACTION DETAIL REPORT( METALWISE ) Report For ' .
            \Carbon\Carbon::parse($from)->format('d-M-Y') .
            '  For Branches : (All)  With BookStock Entries'
        ]);
        $row(['For WeightType :- Net   With Cash \\ Bank Balance Details   WithOut Repair \\ Order Delivery (Weight)']);

        // ── Column headers ────────────────────────────────────────────────
        $row([
            'BillNo',        // A
            'Category Name', // B
            'Entry Type',    // C
            'Pieces',        // D
            'GrossWt',       // E
            'NetWt',         // F
            'CalcWt',        // G
            'Amount',        // H  (taxable — excl. GST)
            'SGST',          // I
            'CGST',          // J
            'IGST',          // K
            'TotalAmount',   // L
        ]);

        // ── GOLD SALES section label ───────────────────────────────────────
        $row(['', '', '', '', 'GOLD SALES', '', '', '', '', '', '', '']);

        // ── Regular sales data rows ───────────────────────────────────────
        foreach ($metalGroups as $metal => $items) {
            $sPieces = $sGross = $sNet = $sCalc = $sAmt = $sSgst = $sCgst = $sIgst = $sTotal = 0;

            foreach ($items as $r) {
                $row([
                    $r['bill_no'],
                    $r['category'],
                    $r['entry_type'],
                    $r['pieces'],
                    $r['gross_wt'],
                    $r['net_wt'],
                    $r['calc_wt'],
                    $r['amount'],       // taxable (excl. GST) ← FIXED
                    $r['sgst'],         // correct stored SGST  ← FIXED
                    $r['cgst'],         // correct stored CGST  ← FIXED
                    $r['igst'],
                    $r['total_amount'], // correct item total   ← FIXED
                ]);
                $sPieces += $r['pieces'];  $sGross += $r['gross_wt'];
                $sNet    += $r['net_wt'];  $sCalc  += $r['calc_wt'];
                $sAmt    += $r['amount'];  $sSgst  += $r['sgst'];
                $sCgst   += $r['cgst'];    $sIgst  += $r['igst'];
                $sTotal  += $r['total_amount'];
            }

            // Metal subtotal row
            $row([
                '',
                $metal . ' SALES',
                '',
                $sPieces,
                round($sGross, 3),
                round($sNet,   3),
                round($sCalc,  3),
                round($sAmt,   2),
                round($sSgst,  2),
                round($sCgst,  2),
                round($sIgst,  2),
                round($sTotal, 2),
            ]);

            $gPieces += $sPieces; $gGross += $sGross; $gNet   += $sNet;
            $gCalc   += $sCalc;   $gAmt   += $sAmt;   $gSgst  += $sSgst;
            $gCgst   += $sCgst;   $gIgst  += $sIgst;  $gTotal += $sTotal;
        }

        // ── Exchange sales rows ───────────────────────────────────────────
        if (!empty($exchangeRows)) {
            $row(array_fill(0, 12, ''));
            $row(['', '', '', '', 'EXCHANGE SALES', '', '', '', '', '', '', '']);

            $exPieces = $exGross = $exNet = $exCalc = $exAmt = $exSgst = $exCgst = $exIgst = $exTotal = 0;

            foreach ($exchangeRows as $r) {
                $row([
                    $r['bill_no'], $r['category'], $r['entry_type'],
                    $r['pieces'],  $r['gross_wt'],  $r['net_wt'],
                    $r['calc_wt'], $r['amount'],     $r['sgst'],
                    $r['cgst'],    $r['igst'],        $r['total_amount'],
                ]);
                $exPieces += $r['pieces'];  $exGross += $r['gross_wt'];
                $exNet    += $r['net_wt'];  $exCalc  += $r['calc_wt'];
                $exAmt    += $r['amount'];  $exSgst  += $r['sgst'];
                $exCgst   += $r['cgst'];    $exIgst  += $r['igst'];
                $exTotal  += $r['total_amount'];
            }

            // Exchange subtotal
            $row([
                '', 'EXCHANGE SALES', '',
                $exPieces,
                round($exGross, 3), round($exNet, 3), round($exCalc, 3),
                round($exAmt,   2), round($exSgst, 2), round($exCgst, 2),
                round($exIgst,  2), round($exTotal, 2),
            ]);

            // Old jewellery deduction
            $totalOldJewellery = round(
                $activeSales->whereIn('id', $exchangeSaleIds)->sum('old_jewellery_exchange'), 2
            );
            if ($totalOldJewellery > 0) {
                $row([
                    '', 'OLD JEWELLERY (Exchange Taken)', '', '', '', '', '',
                    '-' . $totalOldJewellery, '', '', '', '-' . $totalOldJewellery,
                ]);
            }

            $gPieces += $exPieces; $gGross += $exGross; $gNet   += $exNet;
            $gCalc   += $exCalc;   $gAmt   += $exAmt;   $gSgst  += $exSgst;
            $gCgst   += $exCgst;   $gIgst  += $exIgst;  $gTotal += $exTotal;
        }

        $row(array_fill(0, 12, ''));

        // ── Credit sales row ──────────────────────────────────────────────
        $creditSalesAmt   = round($activeSales->where('payment_type', 'credit')->sum('total_amount'), 2);
        $creditSalesCount = $activeSales->where('payment_type', 'credit')->count();

        if ($creditSalesAmt > 0) {
            $row([
                $creditSalesCount,
                'AGAINST CREDIT SALES',
                '', '', '', '', '',
                $creditSalesAmt,
                '', '', '',
                $creditSalesAmt,
            ]);
            $row(array_fill(0, 12, ''));
        }

        // ── Account entries section ───────────────────────────────────────
        $row(['AcctName', 'Debit', 'Credit']);

        $salesLedger = round($gTotal + $creditSalesAmt, 2);

        $acct = fn($name, $debit = '', $credit = '') =>
            $row([$name, $debit !== '' ? $debit : '', $credit !== '' ? $credit : '']);

        $acct('22CT GOLD ORNAMENTS  SALES A\\C - LOCAL', $salesLedger, '');
        $acct('BOB CA A/C NO',                           $totalCash,   '');
        $acct('CENTRAL GST - CORPORATE OFFICE',          '',           round($gCgst, 2));
        $acct('INDIAN RUPEES',                           round($gAmt, 2), '');
        $acct('STATE GST - CORPORATE OFFICE',            '',           round($gSgst, 2));
        if ($creditSalesAmt > 0) {
            $acct('SUNDRY DEBTORS', '', $creditSalesAmt);
        }

        $row(array_fill(0, 12, ''));

        // ── Footer ────────────────────────────────────────────────────────
        $row([
            'Generated By :' . (auth()->user()->name ?? 'SYSTEM') .
            ' ( Super User )  At ' . now()->format('d-M-Y h:i:s A')
        ]);

        fclose($handle);
    };

    return response()->stream($callback, 200, $headers);
}


private function exportSalesExcel_10_6_26(
    $sales, $from, $to,
    $totalRevenue, $totalReturnAmount, $totalReturnCount,
    $totalCash = 0, $totalCard = 0, $totalGpay = 0, $totalCredit = 0,
    $fullReturnedSaleIds = null
) {
    $fullReturnedSaleIds = $fullReturnedSaleIds ?? collect();
 
    // ── Pull return map ───────────────────────────────────────────────────
    $saleIds = $sales->pluck('id');
    $allReturnsForSales = \App\Models\SaleReturn::where('status', 'completed')
        ->whereIn('sales_transaction_id', $saleIds)
        ->get();
 
    $returnMap = $allReturnsForSales->groupBy('sales_transaction_id')
        ->map(fn($rets) => [
            'total_refunded' => round($rets->sum('net_refund_amount'), 2),
            'count'          => $rets->count(),
            'is_full'        => false,
        ]);
 
    foreach ($fullReturnedSaleIds as $sid) {
        if (isset($returnMap[$sid])) {
            $returnMap[$sid]['is_full'] = true;
        }
    }
 
    // ── Exchange sale detection ───────────────────────────────────────────
    $exchangeSaleIds = $sales->filter(
        fn($s) => ($s->old_jewellery_exchange ?? 0) > 0
               && str_contains($s->notes ?? '', 'Exchange —')
    )->pluck('id');
 
    $filename = 'sales-report-' . $from . '-to-' . $to . '.csv';
    $headers = [
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        'Pragma'              => 'no-cache',
        'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
        'Expires'             => '0',
    ];
 
    $callback = function () use (
        $sales, $from, $to,
        $totalRevenue, $totalReturnAmount, $totalReturnCount,
        $totalCash, $totalCard, $totalGpay, $totalCredit,
        $fullReturnedSaleIds, $returnMap, $exchangeSaleIds
    ) {
        $handle = fopen('php://output', 'w');
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
 
        $row = fn(array $cols) => fputcsv($handle, $cols);
 
        $activeSales = $sales->whereNotIn('id', $fullReturnedSaleIds);
 
        // ── Build item rows grouped by metal ──────────────────────────────
        $metalGroups  = [];
        $exchangeRows = [];
 
        foreach ($activeSales as $sale) {
            $isExchange = $exchangeSaleIds->contains($sale->id);
            $pt         = strtoupper($sale->payment_type);
            $entryType  = match(true) {
                $pt === 'CREDIT' => 'CREDIT SALES',
                $isExchange      => 'EXCHANGE SALES',
                default          => 'CASH SALES',
            };
 
            $itemCount = max(1, $sale->items->count());
 
            $cgstAmt     = (float)($sale->cgst_amount ?? 0);
            $sgstAmt     = (float)($sale->sgst_amount ?? 0);
            $totalAmount = (float)$sale->total_amount;
 
            // *** SALE DATE formatted for Excel ***
            $saleDate = \Carbon\Carbon::parse($sale->sale_date)->format('d-M-Y');
 
            foreach ($sale->items as $item) {
                $metal = strtoupper($item->metal_type ?? 'OTHER');
 
                $itemTotal  = round((float)($item->total ?? 0), 2);
                $itemCgst   = round($cgstAmt / $itemCount, 2);
                $itemSgst   = round($sgstAmt / $itemCount, 2);
                $itemGst    = round($itemCgst + $itemSgst, 2);
                $itemTaxable = round($itemTotal - $itemGst, 2);
 
                $r = [
                    'bill_no'      => $sale->invoice_no,
                    'sale_date'    => $saleDate,              // *** NEW COLUMN ***
                    'category'     => $metal . ' ORNAMENTS',
                    'entry_type'   => $entryType,
                    'pieces'       => 1,
                    'gross_wt'     => round((float)($item->gross_weight ?? 0), 3),
                    'net_wt'       => round((float)($item->net_weight   ?? 0), 3),
                    'calc_wt'      => round((float)($item->net_weight   ?? 0), 3),
                    'amount'       => $itemTaxable,
                    'sgst'         => $itemSgst,
                    'cgst'         => $itemCgst,
                    'igst'         => 0,
                    'total_amount' => $itemTotal,
                    'is_exchange'  => $isExchange,
                ];
 
                if ($isExchange) {
                    $exchangeRows[] = $r;
                } else {
                    $metalGroups[$metal][] = $r;
                }
            }
        }
 
        // Grand accumulators
        $gPieces = $gGross = $gNet = $gCalc = $gAmt = $gSgst = $gCgst = $gIgst = $gTotal = 0;
 
        // ── Header block ──────────────────────────────────────────────────
        $row(['MSK THANGAMALIGAI']);
        $row(['59 , NAGAIKADAI BAZHAR, VIVEKANDAR SALAIRAMANATHAPURAM 623501']);
        $row([
            'DAILY TRANSACTION DETAIL REPORT( METALWISE ) Report For ' .
            \Carbon\Carbon::parse($from)->format('d-M-Y') .
            '  For Branches : (All)  With BookStock Entries'
        ]);
        $row(['For WeightType :- Net   With Cash \\ Bank Balance Details   WithOut Repair \\ Order Delivery (Weight)']);
 
        // ── Column headers (SaleDate added as column B) ───────────────────
        $row([
            'BillNo',        // A
            'SaleDate',      // B  *** NEW ***
            'Category Name', // C
            'Entry Type',    // D
            'Pieces',        // E
            'GrossWt',       // F
            'NetWt',         // G
            'CalcWt',        // H
            'Amount',        // I  (taxable — excl. GST)
            'SGST',          // J
            'CGST',          // K
            'IGST',          // L
            'TotalAmount',   // M
        ]);
 
        // ── GOLD SALES section label ──────────────────────────────────────
        $row(['', '', '', '', 'GOLD SALES', '', '', '', '', '', '', '', '']);
 
        // ── Regular sales data rows ───────────────────────────────────────
        foreach ($metalGroups as $metal => $items) {
            $sPieces = $sGross = $sNet = $sCalc = $sAmt = $sSgst = $sCgst = $sIgst = $sTotal = 0;
 
            foreach ($items as $r) {
                $row([
                    $r['bill_no'],
                    $r['sale_date'],      // *** NEW ***
                    $r['category'],
                    $r['entry_type'],
                    $r['pieces'],
                    $r['gross_wt'],
                    $r['net_wt'],
                    $r['calc_wt'],
                    $r['amount'],
                    $r['sgst'],
                    $r['cgst'],
                    $r['igst'],
                    $r['total_amount'],
                ]);
                $sPieces += $r['pieces'];  $sGross += $r['gross_wt'];
                $sNet    += $r['net_wt'];  $sCalc  += $r['calc_wt'];
                $sAmt    += $r['amount'];  $sSgst  += $r['sgst'];
                $sCgst   += $r['cgst'];    $sIgst  += $r['igst'];
                $sTotal  += $r['total_amount'];
            }
 
            // Metal subtotal row (no sale_date — empty string)
            $row([
                '',
                '',                        // *** empty for SaleDate column ***
                $metal . ' SALES',
                '',
                $sPieces,
                round($sGross, 3),
                round($sNet,   3),
                round($sCalc,  3),
                round($sAmt,   2),
                round($sSgst,  2),
                round($sCgst,  2),
                round($sIgst,  2),
                round($sTotal, 2),
            ]);
 
            $gPieces += $sPieces; $gGross += $sGross; $gNet   += $sNet;
            $gCalc   += $sCalc;   $gAmt   += $sAmt;   $gSgst  += $sSgst;
            $gCgst   += $sCgst;   $gIgst  += $sIgst;  $gTotal += $sTotal;
        }
 
        // ── Exchange sales rows ───────────────────────────────────────────
        if (!empty($exchangeRows)) {
            $row(array_fill(0, 13, ''));
            $row(['', '', '', '', 'EXCHANGE SALES', '', '', '', '', '', '', '', '']);
 
            $exPieces = $exGross = $exNet = $exCalc = $exAmt = $exSgst = $exCgst = $exIgst = $exTotal = 0;
 
            foreach ($exchangeRows as $r) {
                $row([
                    $r['bill_no'],
                    $r['sale_date'],      // *** NEW ***
                    $r['category'],
                    $r['entry_type'],
                    $r['pieces'],
                    $r['gross_wt'],
                    $r['net_wt'],
                    $r['calc_wt'],
                    $r['amount'],
                    $r['sgst'],
                    $r['cgst'],
                    $r['igst'],
                    $r['total_amount'],
                ]);
                $exPieces += $r['pieces'];  $exGross += $r['gross_wt'];
                $exNet    += $r['net_wt'];  $exCalc  += $r['calc_wt'];
                $exAmt    += $r['amount'];  $exSgst  += $r['sgst'];
                $exCgst   += $r['cgst'];    $exIgst  += $r['igst'];
                $exTotal  += $r['total_amount'];
            }
 
            // Exchange subtotal (no sale_date)
            $row([
                '', '',                    // *** empty for SaleDate column ***
                'EXCHANGE SALES', '',
                $exPieces,
                round($exGross, 3), round($exNet, 3), round($exCalc, 3),
                round($exAmt,   2), round($exSgst, 2), round($exCgst, 2),
                round($exIgst,  2), round($exTotal, 2),
            ]);
 
            // Old jewellery deduction (no sale_date)
            $totalOldJewellery = round(
                $activeSales->whereIn('id', $exchangeSaleIds)->sum('old_jewellery_exchange'), 2
            );
            if ($totalOldJewellery > 0) {
                $row([
                    '', '',                // *** empty for SaleDate column ***
                    'OLD JEWELLERY (Exchange Taken)', '', '', '', '', '',
                    '-' . $totalOldJewellery, '', '', '', '-' . $totalOldJewellery,
                ]);
            }
 
            $gPieces += $exPieces; $gGross += $exGross; $gNet   += $exNet;
            $gCalc   += $exCalc;   $gAmt   += $exAmt;   $gSgst  += $exSgst;
            $gCgst   += $exCgst;   $gIgst  += $exIgst;  $gTotal += $exTotal;
        }
 
        $row(array_fill(0, 13, ''));
 
        // ── Credit sales row (no sale_date) ───────────────────────────────
        $creditSalesAmt   = round($activeSales->where('payment_type', 'credit')->sum('total_amount'), 2);
        $creditSalesCount = $activeSales->where('payment_type', 'credit')->count();
 
        if ($creditSalesAmt > 0) {
            $row([
                $creditSalesCount,
                '',                        // *** empty for SaleDate column ***
                'AGAINST CREDIT SALES',
                '', '', '', '', '',
                $creditSalesAmt,
                '', '', '',
                $creditSalesAmt,
            ]);
            $row(array_fill(0, 13, ''));
        }
 
        // ── Account entries section ───────────────────────────────────────
        $row(['AcctName', 'Debit', 'Credit']);
 
        $salesLedger = round($gTotal + $creditSalesAmt, 2);
 
        $acct = fn($name, $debit = '', $credit = '') =>
            $row([$name, $debit !== '' ? $debit : '', $credit !== '' ? $credit : '']);
 
        $acct('22CT GOLD ORNAMENTS  SALES A\\C - LOCAL', $salesLedger, '');
        $acct('BOB CA A/C NO',                           $totalCash,   '');
        $acct('CENTRAL GST - CORPORATE OFFICE',          '',           round($gCgst, 2));
        $acct('INDIAN RUPEES',                           round($gAmt, 2), '');
        $acct('STATE GST - CORPORATE OFFICE',            '',           round($gSgst, 2));
        if ($creditSalesAmt > 0) {
            $acct('SUNDRY DEBTORS', '', $creditSalesAmt);
        }
 
        $row(array_fill(0, 13, ''));
 
        // ── Footer ────────────────────────────────────────────────────────
        $row([
            'Generated By :' . (auth()->user()->name ?? 'SYSTEM') .
            ' ( Super User )  At ' . now()->format('d-M-Y h:i:s A')
        ]);
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}




    // ══════════════════════════════════════════════════════
    // PURCHASE REPORT
    // ══════════════════════════════════════════════════════
    public function purchase(Request $request)
    {
        $period   = $request->get('period', 'this_month');
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');
        $search   = $request->get('search', '');
        $searchBy = $request->get('search_by', 'tag'); // tag | supplier

        [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);

        $query = StockItem::with(['productType', 'createdBy'])
            ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);

        if ($search) {
            if ($searchBy === 'supplier') {
                $query->where('supplier_name', 'like', "%{$search}%");
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('tag_no', 'like', "%{$search}%")
                      ->orWhere('product_name', 'like', "%{$search}%")
                      ->orWhere('huid_number', 'like', "%{$search}%");
                });
            }
        }

        $items = $query->orderByDesc('created_at')->get();

        $totalItems   = $items->count();
        $totalCost    = round($items->sum('cost_price'), 2);
        $totalSaleVal = round($items->sum('sale_price'), 2);
        $totalGrossWt = round($items->sum('gross_weight'), 3);
        $totalNetWt   = round($items->sum('net_weight'), 3);
        $totalMaking  = round($items->sum('making_charge_amt'), 2);
        $avgCost      = $totalItems > 0 ? round($totalCost / $totalItems, 2) : 0;
        $inStock      = $items->where('status', 'in_stock')->count();
        $sold         = $items->where('status', 'sold')->count();

        $metalBreak = $items->groupBy(fn($i) => strtolower($i->metal_type ?? 'other'))
            ->map(fn($grp, $m) => [
                'metal'    => $m,
                'pieces'   => $grp->count(),
                'gross_wt' => round($grp->sum('gross_weight'), 3),
                'cost'     => round($grp->sum('cost_price'), 2),
                'sale_val' => round($grp->sum('sale_price'), 2),
            ])->values()->sortByDesc('cost');

        $typeBreak = $items->groupBy('product_type')
            ->map(fn($grp, $t) => [
                'type'   => $t ?: 'Unknown',
                'pieces' => $grp->count(),
                'cost'   => round($grp->sum('cost_price'), 2),
            ])->values()->sortByDesc('cost');

        if ($request->get('export') === 'excel') {
            return $this->exportPurchaseExcel($items, $from, $to);
        }

        return view('reports.purchase', compact(
            'period','from','to','dateFrom','dateTo','search','searchBy','items',
            'totalItems','totalCost','totalSaleVal',
            'totalGrossWt','totalNetWt','totalMaking','avgCost',
            'metalBreak','typeBreak','inStock','sold'
        ));
    }

    private function exportPurchaseExcel($items, $from, $to)
    {
        $filename = 'purchase-report-' . $from . '-to-' . $to . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($items, $from, $to) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['PURCHASE REPORT']);
            fputcsv($handle, ['Period:', $from . ' to ' . $to]);
            fputcsv($handle, ['Generated:', now()->format('d M Y H:i')]);
            fputcsv($handle, ['Total Items:', $items->count()]);
            fputcsv($handle, ['Total Cost:', '₹' . number_format($items->sum('cost_price'), 2)]);
            fputcsv($handle, []);

            fputcsv($handle, [
                '#', 'Tag No', 'Product Name', 'Product Type', 'Metal', 'Purity',
                'HUID No', 'Gross Wt (g)', 'Net Wt (g)',
                'Wastage %', 'Making Type', 'Making Rate',
                'Status', 'Cost Price', 'Sale Price',
                'Date Added', 'Added By'
            ]);

            foreach ($items as $i => $item) {
                fputcsv($handle, [
                    $i + 1,
                    $item->tag_no,
                    $item->product_name,
                    $item->product_type ?? '',
                    strtoupper($item->metal_type ?? ''),
                    $item->purity ?? '',
                    $item->huid_number ?? '',
                    $item->gross_weight,
                    $item->net_weight,
                    $item->wastage_percent ?? 0,
                    $item->making_charge_type ?? '',
                    $item->making_charge_rate ?? 0,
                    ucfirst(str_replace('_', ' ', $item->status)),
                    $item->cost_price,
                    $item->sale_price,
                    \Carbon\Carbon::parse($item->created_at)->format('d/m/Y'),
                    $item->createdBy?->name ?? '',
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [
                'TOTAL', '', '', '', '', '', '', '', '', '', '', '',
                '',
                number_format($items->sum('cost_price'), 2),
                number_format($items->sum('sale_price'), 2),
                '', ''
            ]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ══════════════════════════════════════════════════════
    // STOCK REPORT
    // ══════════════════════════════════════════════════════
    public function stock(Request $request)
    {
        $status   = $request->get('status', 'all');
        $metal    = $request->get('metal', 'all');
        $type     = $request->get('type', 'all');
        $search   = $request->get('search', '');
        $searchBy = $request->get('search_by', 'tag'); // tag | product

        $query = StockItem::with(['productType', 'createdBy']);

        if ($status !== 'all') $query->where('status', $status);
        if ($metal  !== 'all') $query->where('metal_type', $metal);
        if ($type   !== 'all') $query->where('product_type', $type);

        if ($search) {
            if ($searchBy === 'product') {
                $query->where('product_name', 'like', "%{$search}%");
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('tag_no', 'like', "%{$search}%")
                      ->orWhere('huid_number', 'like', "%{$search}%");
                });
            }
        }

        $items = $query->orderByDesc('created_at')->get();

        $totalItems      = $items->count();
        $inStockItems    = $items->where('status', 'in_stock');
        $soldItems       = $items->where('status', 'sold');
        $totalCostVal    = round($items->sum('cost_price'), 2);
        $totalSaleVal    = round($items->sum('sale_price'), 2);
        $inStockCost     = round($inStockItems->sum('cost_price'), 2);
        $inStockSale     = round($inStockItems->sum('sale_price'), 2);
        $totalGrossWt    = round($items->sum('gross_weight'), 3);
        $totalNetWt      = round($items->sum('net_weight'), 3);
        $potentialProfit = round($inStockSale - $inStockCost, 2);

        $metalBreak = $items->groupBy(fn($i) => strtolower($i->metal_type ?? 'other'))
            ->map(fn($grp, $m) => [
                'metal'    => $m,
                'total'    => $grp->count(),
                'in_stock' => $grp->where('status','in_stock')->count(),
                'sold'     => $grp->where('status','sold')->count(),
                'gross_wt' => round($grp->sum('gross_weight'), 3),
                'cost_val' => round($grp->sum('cost_price'), 2),
                'sale_val' => round($grp->sum('sale_price'), 2),
            ])->values()->sortByDesc('total');

        $metalOptions = StockItem::distinct()->pluck('metal_type')->filter()->sort()->values();
        $typeOptions  = StockItem::distinct()->pluck('product_type')->filter()->sort()->values();

        if ($request->get('export') === 'excel') {
            return $this->exportStockExcel($items);
        }

        return view('reports.stock', compact(
            'status','metal','type','search','searchBy','items',
            'totalItems','inStockItems','soldItems',
            'totalCostVal','totalSaleVal',
            'inStockCost','inStockSale','potentialProfit',
            'totalGrossWt','totalNetWt',
            'metalBreak','metalOptions','typeOptions'
        ));
    }

    private function exportStockExcel($items)
    {
        $filename = 'stock-report-' . now()->format('Y-m-d') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($items) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['STOCK REPORT']);
            fputcsv($handle, ['Generated:', now()->format('d M Y H:i')]);
            fputcsv($handle, ['Total Items:', $items->count()]);
            fputcsv($handle, ['In Stock:', $items->where('status','in_stock')->count()]);
            fputcsv($handle, ['Sold:', $items->where('status','sold')->count()]);
            fputcsv($handle, ['Total Cost Value:', '₹' . number_format($items->sum('cost_price'), 2)]);
            fputcsv($handle, ['Total Sale Value:', '₹' . number_format($items->sum('sale_price'), 2)]);
            fputcsv($handle, []);

            fputcsv($handle, [
                '#', 'Tag No', 'Product Name', 'Product Type',
                'Metal', 'Purity', 'HUID No',
                'Gross Wt (g)', 'Net Wt (g)',
                'Status', 'Cost Price', 'Sale Price', 'Margin',
                'Date Added'
            ]);

            foreach ($items as $i => $item) {
                $margin = $item->sale_price - $item->cost_price;
                fputcsv($handle, [
                    $i + 1,
                    $item->tag_no,
                    $item->product_name,
                    $item->product_type ?? '',
                    strtoupper($item->metal_type ?? ''),
                    $item->purity ?? '',
                    $item->huid_number ?? '',
                    $item->gross_weight,
                    $item->net_weight,
                    ucfirst(str_replace('_', ' ', $item->status)),
                    $item->cost_price,
                    $item->sale_price,
                    round($margin, 2),
                    \Carbon\Carbon::parse($item->created_at)->format('d/m/Y'),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [
                'TOTAL', '', '', '', '', '', '', '', '', '',
                number_format($items->sum('cost_price'), 2),
                number_format($items->sum('sale_price'), 2),
                number_format($items->sum('sale_price') - $items->sum('cost_price'), 2),
                ''
            ]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── Period resolver ─────────────────────────────────────
    private function resolvePeriod(string $period, ?string $customFrom, ?string $customTo): array
    {
        $t = Carbon::today();
        return match ($period) {
            'today'      => [$t->toDateString(), $t->toDateString()],
            'yesterday'  => [$t->copy()->subDay()->toDateString(), $t->copy()->subDay()->toDateString()],
            'this_week'  => [$t->copy()->startOfWeek()->toDateString(), $t->copy()->endOfWeek()->toDateString()],
            'last_week'  => [$t->copy()->subWeek()->startOfWeek()->toDateString(), $t->copy()->subWeek()->endOfWeek()->toDateString()],
            'this_month' => [$t->copy()->startOfMonth()->toDateString(), $t->copy()->endOfMonth()->toDateString()],
            'last_month' => [$t->copy()->subMonth()->startOfMonth()->toDateString(), $t->copy()->subMonth()->endOfMonth()->toDateString()],
            'this_year'  => [$t->copy()->startOfYear()->toDateString(), $t->copy()->endOfYear()->toDateString()],
            'last_year'  => [$t->copy()->subYear()->startOfYear()->toDateString(), $t->copy()->subYear()->endOfYear()->toDateString()],
            'custom'     => [$customFrom ?? $t->toDateString(), $customTo ?? $t->toDateString()],
            default      => [$t->copy()->startOfMonth()->toDateString(), $t->copy()->endOfMonth()->toDateString()],
        };
    }


    // ══════════════════════════════════════════════════════
// OLD JEWELLERY REPORT
// ══════════════════════════════════════════════════════
public function oldJewelleryold(Request $request)
{
    $period   = $request->get('period', 'this_month');
    $dateFrom = $request->get('date_from');
    $dateTo   = $request->get('date_to');
    $metal    = $request->get('metal', 'all');
    $status   = $request->get('status', 'all');
    $condition= $request->get('condition', 'all');
    $contactId= $request->get('contact_id', '');
    $search   = $request->get('search', '');
 
    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);
 
    $query = OldJewelleryItem::with([
            'saleTransaction.customer',
            'receivedBy'
        ])
        ->whereHas('saleTransaction', fn($q) =>
            $q->whereBetween('sale_date', [$from, $to])
        );
 
    if ($metal     !== 'all') $query->where('metal_type', $metal);
    if ($status    !== 'all') $query->where('status', $status);
    if ($condition !== 'all') $query->where('condition', $condition);
 
    if ($contactId) {
        $query->whereHas('saleTransaction', fn($q) =>
            $q->where('contact_id', $contactId)
        );
    }
 
    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('item_no',     'like', "%{$search}%")
              ->orWhere('description','like', "%{$search}%")
              ->orWhere('purity',     'like', "%{$search}%")
              ->orWhereHas('saleTransaction', fn($sq) =>
                  $sq->where('invoice_no', 'like', "%{$search}%")
              )
              ->orWhereHas('saleTransaction.customer', fn($sq) =>
                  $sq->where('name',  'like', "%{$search}%")
                    ->orWhere('phone','like', "%{$search}%")
              );
        });
    }
 
    $items = $query->orderByDesc('id')->get();
 
    // ── Summary ────────────────────────────────────────────────────────
    $totalItems      = $items->count();
    $totalGrossWt    = round($items->sum('gross_weight'), 3);
    $totalDustWt     = round($items->sum('dust_weight'),  3);
    $totalNetWt      = round($items->sum('net_weight'),   3);
    $totalExchValue  = round($items->sum('exchange_value'), 2);
    $avgExchRate     = $totalNetWt > 0
        ? round($totalExchValue / $totalNetWt, 2) : 0;
 
    // Status breakdown
    $statusBreak = $items->groupBy('status')
        ->map(fn($grp, $s) => [
            'status'      => $s,
            'count'       => $grp->count(),
            'net_weight'  => round($grp->sum('net_weight'), 3),
            'exch_value'  => round($grp->sum('exchange_value'), 2),
        ])->values()->sortByDesc('count');
 
    // Metal breakdown
    $metalBreak = $items->groupBy(fn($i) => strtolower($i->metal_type ?? 'other'))
        ->map(fn($grp, $m) => [
            'metal'      => $m,
            'count'      => $grp->count(),
            'gross_wt'   => round($grp->sum('gross_weight'), 3),
            'net_wt'     => round($grp->sum('net_weight'),   3),
            'exch_value' => round($grp->sum('exchange_value'), 2),
        ])->values()->sortByDesc('exch_value');
 
    // For customer Select2 dropdown
    $customers = Contact::whereIn('type', ['customer', 'both'])
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name', 'phone', 'code']);
 
    // Excel export
    if ($request->get('export') === 'excel') {
        return $this->exportOldJewelleryExcel($items, $from, $to);
    }
 
    return view('reports.old_jewellery', compact(
        'period', 'from', 'to', 'dateFrom', 'dateTo',
        'metal', 'status', 'condition', 'contactId', 'search',
        'items', 'customers',
        'totalItems', 'totalGrossWt', 'totalDustWt', 'totalNetWt',
        'totalExchValue', 'avgExchRate',
        'statusBreak', 'metalBreak'
    ));
}
 
public function oldJewellery(Request $request)
{
    $period    = $request->get('period', 'this_month');
    $dateFrom  = $request->get('date_from');
    $dateTo    = $request->get('date_to');
    $metal     = $request->get('metal', 'all');
    $status    = $request->get('status', 'all');
    $condition = $request->get('condition', 'all');
    $contactId = $request->get('contact_id', '');
    $search    = $request->get('search', '');
 
    // NEW: source filter — 'all' | 'sale' | 'opening_stock'
    $source = $request->get('source', 'all');
 
    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);
 
    // ── Base query (no date constraint yet — applied below by source) ──
    $query = OldJewelleryItem::with([
        'saleTransaction.customer',
        'receivedBy',
    ]);
 
    // ── SOURCE filter ─────────────────────────────────────────────────
    // 'sale'          → only items linked to a sale, sale_date in range
    // 'opening_stock' → only items with NO sales_transaction_id
    // 'all'           → items linked to a sale in range  OR  opening stock items
    if ($source === 'sale') {
        $query->whereHas('saleTransaction', fn($q) =>
            $q->whereBetween('sale_date', [$from, $to])
        );
    } elseif ($source === 'opening_stock') {
        $query->whereNull('sales_transaction_id');
    } else {
        // ALL: sale items in date range  +  opening stock (no sale)
        $query->where(function ($q) use ($from, $to) {
            $q->whereHas('saleTransaction', fn($sq) =>
                    $sq->whereBetween('sale_date', [$from, $to])
              )
              ->orWhereNull('sales_transaction_id');
        });
    }
 
    // ── Other filters ────────────────────────────────────────────────
    if ($metal     !== 'all') $query->where('metal_type', $metal);
    if ($status    !== 'all') $query->where('status', $status);
    if ($condition !== 'all') $query->where('condition', $condition);
 
    if ($contactId) {
        $query->whereHas('saleTransaction', fn($q) =>
            $q->where('contact_id', $contactId)
        );
    }
 
    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('item_no',      'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('purity',      'like', "%{$search}%")
              ->orWhereHas('saleTransaction', fn($sq) =>
                  $sq->where('invoice_no', 'like', "%{$search}%")
              )
              ->orWhereHas('saleTransaction.customer', fn($sq) =>
                  $sq->where('name',  'like', "%{$search}%")
                    ->orWhere('phone','like', "%{$search}%")
              );
        });
    }
 
    $items = $query->orderByDesc('id')->get();
 
    // ── Summary ───────────────────────────────────────────────────────
    $totalItems     = $items->count();
    $totalGrossWt   = round($items->sum('gross_weight'), 3);
    $totalDustWt    = round($items->sum('dust_weight'),  3);
    $totalNetWt     = round($items->sum('net_weight'),   3);
    $totalExchValue = round($items->sum('exchange_value'), 2);
    $avgExchRate    = $totalNetWt > 0
        ? round($totalExchValue / $totalNetWt, 2) : 0;
 
    // Count of opening stock items (no sale linked)
    $openingStockCount = $items->whereNull('sales_transaction_id')->count();
    $saleLinkedCount   = $items->whereNotNull('sales_transaction_id')->count();
 
    // Status breakdown
    $statusBreak = $items->groupBy('status')
        ->map(fn($grp, $s) => [
            'status'     => $s,
            'count'      => $grp->count(),
            'net_weight' => round($grp->sum('net_weight'), 3),
            'exch_value' => round($grp->sum('exchange_value'), 2),
        ])->values()->sortByDesc('count');
 
    // Metal breakdown
    $metalBreak = $items->groupBy(fn($i) => strtolower($i->metal_type ?? 'other'))
        ->map(fn($grp, $m) => [
            'metal'      => $m,
            'count'      => $grp->count(),
            'gross_wt'   => round($grp->sum('gross_weight'), 3),
            'net_wt'     => round($grp->sum('net_weight'),   3),
            'exch_value' => round($grp->sum('exchange_value'), 2),
        ])->values()->sortByDesc('exch_value');
 
    // For customer Select2 dropdown
    $customers = Contact::whereIn('type', ['customer', 'both'])
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name', 'phone', 'code']);
 
    // Excel export
    if ($request->get('export') === 'excel') {
        return $this->exportOldJewelleryExcel($items, $from, $to);
    }
 
    return view('reports.old_jewellery', compact(
        'period', 'from', 'to', 'dateFrom', 'dateTo',
        'metal', 'status', 'condition', 'contactId', 'search', 'source',
        'items', 'customers',
        'totalItems', 'totalGrossWt', 'totalDustWt', 'totalNetWt',
        'totalExchValue', 'avgExchRate',
        'openingStockCount', 'saleLinkedCount',
        'statusBreak', 'metalBreak'
    ));
}
private function exportOldJewelleryExcel($items, $from, $to)
{
    $filename = 'old-jewellery-report-' . $from . '-to-' . $to . '.csv';
 
    $headers = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];
 
    $callback = function () use ($items, $from, $to) {
        $handle = fopen('php://output', 'w');
 
        fputcsv($handle, ['OLD JEWELLERY REPORT']);
        fputcsv($handle, ['Period:', $from . ' to ' . $to]);
        fputcsv($handle, ['Generated:', now()->format('d M Y H:i')]);
        fputcsv($handle, ['Total Items:', $items->count()]);
        fputcsv($handle, ['Total Gross Wt:', number_format($items->sum('gross_weight'), 3) . ' g']);
        fputcsv($handle, ['Total Net Wt:',   number_format($items->sum('net_weight'),   3) . ' g']);
        fputcsv($handle, ['Total Exchange Value:', '₹' . number_format($items->sum('exchange_value'), 2)]);
        fputcsv($handle, []);
 
        fputcsv($handle, [
            '#', 'Item No', 'Invoice No', 'Sale Date',
            'Customer', 'Customer Phone',
            'Description', 'Metal', 'Purity',
            'Gross Wt (g)', 'Dust/Stone Wt (g)', 'Net Wt (g)',
            'Exchange Rate (₹/g)', 'Exchange Value (₹)',
            'Condition', 'Status',
            'Melting Date', 'Melted Wt (g)', 'Melting Notes',
            'Received By', 'Notes'
        ]);
 
        foreach ($items as $i => $item) {
            $sale     = $item->saleTransaction;
            $customer = $sale?->customer;
 
            fputcsv($handle, [
                $i + 1,
                $item->item_no,
                $sale?->invoice_no  ?? '—',
                $sale?->sale_date?->format('d/m/Y') ?? '—',
                $customer?->name    ?? 'Walk-in',
                $customer?->phone   ?? '',
                $item->description  ?? '',
                strtoupper($item->metal_type ?? ''),
                $item->purity       ?? '',
                number_format($item->gross_weight,   3),
                number_format($item->dust_weight  ?? 0, 3),
                number_format($item->net_weight,     3),
                number_format($item->exchange_rate  ?? 0, 2),
                number_format($item->exchange_value ?? 0, 2),
                ucfirst(str_replace('_', ' ', $item->condition ?? '')),
                ucfirst(str_replace('_', ' ', $item->status    ?? '')),
                $item->melting_date?->format('d/m/Y') ?? '',
                $item->melted_weight ? number_format($item->melted_weight, 3) : '',
                $item->melting_notes ?? '',
                $item->receivedBy?->name ?? '',
                $item->notes ?? '',
            ]);
        }
 
        // Totals row
        fputcsv($handle, []);
        fputcsv($handle, [
            'TOTAL', '', '', '', '', '', '', '', '',
            number_format($items->sum('gross_weight'), 3),
            number_format($items->sum('dust_weight'),  3),
            number_format($items->sum('net_weight'),   3),
            '',
            number_format($items->sum('exchange_value'), 2),
            '', '', '', '', '', '', ''
        ]);
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}




// ══════════════════════════════════════════════════════
// BULK PURCHASE REPORT
// ══════════════════════════════════════════════════════
public function bulkPurchase(Request $request)
{
    $period    = $request->get('period', 'this_month');
    $dateFrom  = $request->get('date_from');
    $dateTo    = $request->get('date_to');
    $metal     = $request->get('metal', 'all');
    $status    = $request->get('status', 'all');
    $contactId = $request->get('contact_id', '');
    $search    = $request->get('search', '');
    $searchBy  = $request->get('search_by', 'purchase_no'); // purchase_no | supplier
 
    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);
 
    $query = BulkPurchase::with(['supplier', 'items', 'createdBy'])
        ->whereBetween('purchase_date', [$from, $to])
         ->where('purchase_no', 'not like', 'OP-%');
 
    if ($status !== 'all') {
        $query->where('status', $status);
    }
 
    if ($contactId) {
        $query->where('contact_id', $contactId);
    }
 
    if ($search) {
        if ($searchBy === 'supplier') {
            $query->whereHas('supplier', fn($q) =>
                $q->where('name',  'like', "%{$search}%")
                  ->orWhere('phone','like', "%{$search}%")
            );
        } else {
            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                  ->orWhere('invoice_no', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }
    }
 
    $purchases = $query->orderByDesc('purchase_date')->orderByDesc('id')->get();
 
    // Metal filter (collection level — filter by items)
    if ($metal !== 'all') {
        $purchases = $purchases->filter(fn($p) =>
            $p->items->contains(fn($i) => strtolower($i->metal_type ?? '') === strtolower($metal))
        )->values();
    }
 
    // ── All items from filtered purchases ──────────────────────────────
    $allItems = $purchases->flatMap->items;
 
    // ── Summary totals ────────────────────────────────────────────────
    $totalPurchases  = $purchases->count();
    $totalGrossWt    = round($allItems->sum('gross_weight'), 3);
    $totalRemainingWt= round($allItems->sum('remaining_weight'), 3);
    $totalSplitWt    = round($totalGrossWt - $totalRemainingWt, 3);
    $totalTaxable    = round($purchases->sum('grand_taxable'), 2);
    $totalTax        = round($purchases->sum('grand_tax'), 2);
    $totalGrandTotal = round($purchases->sum('grand_total'), 2);
    $totalDiscount   = round($purchases->sum('discount_amount'), 2);
    $totalTds        = round($purchases->sum('tds_amount'), 2);
    $totalTcs        = round($purchases->sum('tcs_amount'), 2);
    $totalNetPayable = round($purchases->sum('net_payable') ?: $purchases->sum('grand_total'), 2);
    $totalPieces     = $allItems->sum('pieces');
 
    // ── Metal breakdown ───────────────────────────────────────────────
    $metalBreak = $allItems->groupBy(fn($i) => strtolower($i->metal_type ?? 'other'))
        ->map(fn($grp, $m) => [
            'metal'         => $m,
            'purchases'     => $grp->pluck('bulk_purchase_id')->unique()->count(),
            'pieces'        => $grp->sum('pieces'),
            'gross_wt'      => round($grp->sum('gross_weight'), 3),
            'remaining_wt'  => round($grp->sum('remaining_weight'), 3),
            'split_wt'      => round($grp->sum('gross_weight') - $grp->sum('remaining_weight'), 3),
            'taxable'       => round($grp->sum('taxable_amount'), 2),
            'tax'           => round($grp->sum('total_tax_amount'), 2),
            'total'         => round($grp->sum('total_amount'), 2),
        ])->values()->sortByDesc('total');
 
    // ── Status breakdown ──────────────────────────────────────────────
    $statusBreak = $purchases->groupBy('status')
        ->map(fn($grp, $s) => [
            'status'    => $s,
            'count'     => $grp->count(),
            'total'     => round($grp->sum('net_payable') ?: $grp->sum('grand_total'), 2),
            'gross_wt'  => round($grp->flatMap->items->sum('gross_weight'), 3),
        ])->values()->sortByDesc('count');
 
    // ── Supplier breakdown ────────────────────────────────────────────
    $supplierBreak = $purchases->groupBy('contact_id')
        ->map(fn($grp) => [
            'name'    => $grp->first()->supplier?->name ?? 'Unknown',
            'phone'   => $grp->first()->supplier?->phone ?? '',
            'count'   => $grp->count(),
            'gross_wt'=> round($grp->flatMap->items->sum('gross_weight'), 3),
            'total'   => round($grp->sum('net_payable') ?: $grp->sum('grand_total'), 2),
        ])->values()->sortByDesc('total')->take(10);
 
    // ── For supplier Select2 ──────────────────────────────────────────
    $suppliers = Contact::where('type', 'supplier')
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name', 'phone', 'code']);
 
    if ($request->get('export') === 'excel') {
        return $this->exportBulkPurchaseExcel($purchases, $from, $to);
    }
 
    return view('reports.bulk_purchase', compact(
        'period', 'from', 'to', 'dateFrom', 'dateTo',
        'metal', 'status', 'contactId', 'search', 'searchBy',
        'purchases', 'suppliers',
        'totalPurchases', 'totalGrossWt', 'totalRemainingWt', 'totalSplitWt',
        'totalTaxable', 'totalTax', 'totalGrandTotal',
        'totalDiscount', 'totalTds', 'totalTcs', 'totalNetPayable', 'totalPieces',
        'metalBreak', 'statusBreak', 'supplierBreak'
    ));
}
 
private function exportBulkPurchaseExcel($purchases, $from, $to)
{
    $filename = 'bulk-purchase-report-' . $from . '-to-' . $to . '.csv';
 
    $headers = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];
 
    $callback = function () use ($purchases, $from, $to) {
        $handle = fopen('php://output', 'w');
 
        fputcsv($handle, ['BULK PURCHASE REPORT']);
        fputcsv($handle, ['Period:', $from . ' to ' . $to]);
        fputcsv($handle, ['Generated:', now()->format('d M Y H:i')]);
        fputcsv($handle, ['Total Purchases:', $purchases->count()]);
        fputcsv($handle, ['Net Payable:', '₹' . number_format(
            $purchases->sum('net_payable') ?: $purchases->sum('grand_total'), 2
        )]);
        fputcsv($handle, []);
 
        // Purchase-level header
        fputcsv($handle, [
            '#', 'Purchase No', 'Date', 'Supplier', 'Supplier Phone',
            'Invoice No', 'Reference No',
            'Metals', 'Total Pieces', 'Gross Weight (g)', 'Remaining Wt (g)',
            'Taxable', 'Tax', 'Grand Total',
            'Discount', 'TDS', 'TCS', 'Net Payable',
            'Status', 'Notes'
        ]);
 
        foreach ($purchases as $i => $p) {
            $metals   = $p->items->pluck('metal_type')->filter()->unique()->map('strtoupper')->join(' + ');
            $grossWt  = round($p->items->sum('gross_weight'), 3);
            $remWt    = round($p->items->sum('remaining_weight'), 3);
            $pieces   = $p->items->sum('pieces');
 
            fputcsv($handle, [
                $i + 1,
                $p->purchase_no,
                $p->purchase_date->format('d/m/Y'),
                $p->supplier?->name  ?? '—',
                $p->supplier?->phone ?? '',
                $p->invoice_no   ?? '',
                $p->reference_no ?? '',
                $metals,
                $pieces,
                $grossWt,
                $remWt,
                number_format($p->grand_taxable   ?? 0, 2),
                number_format($p->grand_tax        ?? 0, 2),
                number_format($p->grand_total      ?? 0, 2),
                number_format($p->discount_amount  ?? 0, 2),
                number_format($p->tds_amount       ?? 0, 2),
                number_format($p->tcs_amount       ?? 0, 2),
                number_format($p->net_payable ?? $p->grand_total ?? 0, 2),
                ucfirst(str_replace('_', ' ', $p->status ?? '')),
                $p->notes ?? '',
            ]);
        }
 
        // Totals
        fputcsv($handle, []);
        fputcsv($handle, [
            'TOTAL', '', '', '', '', '', '',
            '',
            $purchases->flatMap->items->sum('pieces'),
            number_format($purchases->flatMap->items->sum('gross_weight'), 3),
            number_format($purchases->flatMap->items->sum('remaining_weight'), 3),
            number_format($purchases->sum('grand_taxable'),  2),
            number_format($purchases->sum('grand_tax'),      2),
            number_format($purchases->sum('grand_total'),    2),
            number_format($purchases->sum('discount_amount'),2),
            number_format($purchases->sum('tds_amount'),     2),
            number_format($purchases->sum('tcs_amount'),     2),
            number_format($purchases->sum('net_payable') ?: $purchases->sum('grand_total'), 2),
            '', ''
        ]);
 
        // ── Metal-level detail sheet ──────────────────────────────────
        fputcsv($handle, []);
        fputcsv($handle, ['METAL-WISE DETAIL']);
        fputcsv($handle, [
            'Purchase No', 'Date', 'Supplier',
            'Metal', 'Purity', 'Pieces', 'Gross Wt (g)', 'Remaining Wt (g)',
            'Rate/g', 'Taxable', 'CGST%', 'CGST Amt',
            'SGST%', 'SGST Amt', 'HUID Charges', 'Total Tax', 'Total Amount'
        ]);
 
        foreach ($purchases as $p) {
            foreach ($p->items as $item) {
                fputcsv($handle, [
                    $p->purchase_no,
                    $p->purchase_date->format('d/m/Y'),
                    $p->supplier?->name ?? '—',
                    strtoupper($item->metal_type ?? ''),
                    $item->purity        ?? '',
                    $item->pieces        ?? 0,
                    number_format($item->gross_weight     ?? 0, 3),
                    number_format($item->remaining_weight ?? 0, 3),
                    number_format($item->rate_per_gram    ?? 0, 2),
                    number_format($item->taxable_amount   ?? 0, 2),
                    number_format($item->cgst_rate        ?? 0, 2),
                    number_format($item->cgst_amount      ?? 0, 2),
                    number_format($item->sgst_rate        ?? 0, 2),
                    number_format($item->sgst_amount      ?? 0, 2),
                    number_format($item->huid_charges     ?? 0, 2),
                    number_format($item->total_tax_amount ?? 0, 2),
                    number_format($item->total_amount     ?? 0, 2),
                ]);
            }
        }
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}
 

public function customerSchemes(Request $request)
{
    $period    = $request->get('period', 'this_month');
    $dateFrom  = $request->get('date_from');
    $dateTo    = $request->get('date_to');
    $status    = $request->get('status', 'all');
    $schemeId  = $request->get('scheme_id', 'all');
    $payMethod = $request->get('pay_method', 'all');
    $search    = $request->get('search', '');
    $searchBy  = $request->get('search_by', 'enrollment'); // enrollment | customer
    $view      = $request->get('view', 'enrollments');     // enrollments | payments
 
    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);
 
    // ── Available schemes for filter dropdown ──────────────────
    // ✅ FIX — fetch all columns, avoids column-not-found error
$availableSchemes = \App\Models\GoldScheme::orderBy('id')->get();
 
    // ══════════════════════════════════════════════════════════
    // ENROLLMENTS VIEW
    // ══════════════════════════════════════════════════════════
    $enrollQuery = CustomerScheme::with(['customer', 'scheme', 'payments'])
        ->whereBetween('start_date', [$from, $to]);
 
    if ($status    !== 'all') $enrollQuery->where('status', $status);
    if ($schemeId  !== 'all') $enrollQuery->where('gold_scheme_id', $schemeId);
 
    if ($search) {
        if ($searchBy === 'customer') {
            $enrollQuery->whereHas('customer', fn($q) =>
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
            );
        } else {
            $enrollQuery->where('enrollment_no', 'like', "%{$search}%");
        }
    }
 
    $enrollments = $enrollQuery->orderByDesc('start_date')->orderByDesc('id')->get();
 
    // ── Enrollment KPIs ────────────────────────────────────────
    $totalEnrollments    = $enrollments->count();
    $activeCount         = $enrollments->where('status', 'active')->count();
    $completedCount      = $enrollments->where('status', 'completed')->count();
    $closedEarlyCount    = $enrollments->where('status', 'closed_early')->count();
    $defaultedCount      = $enrollments->where('status', 'defaulted')->count();
    $totalInstallAmt     = $enrollments->sum('installment_amount');
    $totalPaidAmount     = $enrollments->sum('total_paid_amount');
    $totalGoldAccum      = round($enrollments->sum('gold_accumulated_gm'), 4);
    $totalCashAccum      = round($enrollments->sum('cash_accumulated'), 2);
    $overdueCount        = $enrollments->filter(fn($e) => $e->is_overdue)->count();
 
    // Status breakdown
    $statusBreak = $enrollments->groupBy('status')
        ->map(fn($grp, $s) => [
            'status'         => $s,
            'count'          => $grp->count(),
            'paid_amount'    => round($grp->sum('total_paid_amount'), 2),
            'gold_gm'        => round($grp->sum('gold_accumulated_gm'), 4),
        ])->values()->sortByDesc('count');
 
    // Scheme breakdown
    $schemeBreak = $enrollments->groupBy(fn($e) => $e->scheme?->name ?? 'Unknown')
        ->map(fn($grp, $sn) => [
            'scheme'      => $sn,
            'count'       => $grp->count(),
            'paid_amount' => round($grp->sum('total_paid_amount'), 2),
            'gold_gm'     => round($grp->sum('gold_accumulated_gm'), 4),
        ])->values()->sortByDesc('count');
 
    // ══════════════════════════════════════════════════════════
    // PAYMENTS VIEW
    // ══════════════════════════════════════════════════════════
    $payQuery = CustomerSchemePayment::with(['customerScheme.scheme', 'customer', 'collectedBy'])
        ->whereBetween('payment_date', [$from, $to])
        ->where('status', '!=', 'cancelled');
 
    if ($payMethod !== 'all') $payQuery->where('payment_method', $payMethod);
 
    if ($search) {
        if ($searchBy === 'customer') {
            $payQuery->whereHas('customer', fn($q) =>
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
            );
        } else {
            $payQuery->where(function ($q) use ($search) {
                $q->where('receipt_no', 'like', "%{$search}%")
                  ->orWhereHas('customerScheme', fn($sq) =>
                      $sq->where('enrollment_no', 'like', "%{$search}%")
                  );
            });
        }
    }
 
    if ($schemeId !== 'all') {
        $payQuery->whereHas('customerScheme', fn($q) =>
            $q->where('gold_scheme_id', $schemeId)
        );
    }
 
    $payments = $payQuery->orderByDesc('payment_date')->orderByDesc('id')->get();
 
    // ── Payment KPIs ───────────────────────────────────────────
    $totalPayments       = $payments->count();
    $totalAmountCollected= round($payments->sum('amount_paid'), 2);
    $totalLateFees       = round($payments->sum('late_fee'), 2);
    $latePaymentsCount   = $payments->where('is_late', true)->count();
    $totalGoldCredited   = round($payments->sum('gold_grams_credited'), 4);
    $totalCashCredited   = round($payments->sum('cash_credited'), 2);
    $avgPaymentAmt       = $totalPayments > 0 ? round($totalAmountCollected / $totalPayments, 2) : 0;
 
    // Payment method breakdown
    $payMethodBreak = $payments->groupBy('payment_method')
        ->map(fn($grp, $m) => [
            'method'  => $m,
            'count'   => $grp->count(),
            'amount'  => round($grp->sum('amount_paid'), 2),
        ])->values()->sortByDesc('amount');
 
    // ── Excel export ───────────────────────────────────────────
    if ($request->get('export') === 'excel') {
        return $view === 'payments'
            ? $this->exportSchemePaymentsExcel($payments, $from, $to)
            : $this->exportSchemeEnrollmentsExcel($enrollments, $from, $to);
    }
 
    return view('reports.customer_schemes', compact(
        'period', 'from', 'to', 'dateFrom', 'dateTo',
        'status', 'schemeId', 'payMethod', 'search', 'searchBy', 'view',
        'availableSchemes',
 
        // Enrollment data
        'enrollments',
        'totalEnrollments', 'activeCount', 'completedCount',
        'closedEarlyCount', 'defaultedCount', 'overdueCount',
        'totalInstallAmt', 'totalPaidAmount',
        'totalGoldAccum', 'totalCashAccum',
        'statusBreak', 'schemeBreak',
 
        // Payment data
        'payments',
        'totalPayments', 'totalAmountCollected', 'totalLateFees',
        'latePaymentsCount', 'totalGoldCredited', 'totalCashCredited',
        'avgPaymentAmt', 'payMethodBreak'
    ));
}
 
// ── Export: Enrollments ──────────────────────────────────────────────────────
private function exportSchemeEnrollmentsExcel($enrollments, $from, $to)
{
    $filename = 'scheme-enrollments-' . $from . '-to-' . $to . '.csv';
    $headers  = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];
 
    $callback = function () use ($enrollments, $from, $to) {
        $handle = fopen('php://output', 'w');
 
        fputcsv($handle, ['CUSTOMER SCHEME ENROLLMENT REPORT']);
        fputcsv($handle, ['Period:', $from . ' to ' . $to]);
        fputcsv($handle, ['Generated:', now()->format('d M Y H:i')]);
        fputcsv($handle, ['Total Enrollments:', $enrollments->count()]);
        fputcsv($handle, ['Total Paid Amount:', '₹' . number_format($enrollments->sum('total_paid_amount'), 2)]);
        fputcsv($handle, ['Total Gold Accumulated:', number_format($enrollments->sum('gold_accumulated_gm'), 4) . ' g']);
        fputcsv($handle, []);
 
        fputcsv($handle, [
            '#', 'Enrollment No', 'Customer', 'Phone',
            'Scheme', 'Installment Amt', 'Payment Mode',
            'Duration (months)', 'Start Date', 'Expected End',
            'Paid Installments', 'Remaining', 'Progress %',
            'Total Paid Amt', 'Gold Accumulated (g)', 'Cash Accumulated',
            'Bonus Credited', 'Status', 'Next Due Date', 'Notes'
        ]);
 
        foreach ($enrollments as $i => $e) {
            fputcsv($handle, [
                $i + 1,
                $e->enrollment_no,
                $e->customer?->name ?? '—',
                $e->customer?->phone ?? '',
                $e->scheme?->name ?? '—',
                number_format($e->installment_amount, 2),
                ucfirst(str_replace('_', ' ', $e->payment_mode ?? '')),
                $e->total_months,
                $e->start_date?->format('d/m/Y') ?? '',
                $e->expected_end_date?->format('d/m/Y') ?? '',
                $e->total_paid_count,
                $e->remaining_installments,
                $e->progress_percent . '%',
                number_format($e->total_paid_amount, 2),
                number_format($e->gold_accumulated_gm, 4),
                number_format($e->cash_accumulated, 2),
                $e->bonus_credited ? 'Yes' : 'No',
                $e->status_label,
                $e->next_due_date?->format('d/m/Y') ?? '',
                $e->notes ?? '',
            ]);
        }
 
        fputcsv($handle, []);
        fputcsv($handle, [
            'TOTAL', '', '', '', '',
            number_format($enrollments->sum('installment_amount'), 2),
            '', '', '', '', '', '', '',
            number_format($enrollments->sum('total_paid_amount'), 2),
            number_format($enrollments->sum('gold_accumulated_gm'), 4),
            number_format($enrollments->sum('cash_accumulated'), 2),
            '', '', '', ''
        ]);
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}
 
// ── Export: Payments ─────────────────────────────────────────────────────────
private function exportSchemePaymentsExcel($payments, $from, $to)
{
    $filename = 'scheme-payments-' . $from . '-to-' . $to . '.csv';
    $headers  = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];
 
    $callback = function () use ($payments, $from, $to) {
        $handle = fopen('php://output', 'w');
 
        fputcsv($handle, ['CUSTOMER SCHEME PAYMENTS REPORT']);
        fputcsv($handle, ['Period:', $from . ' to ' . $to]);
        fputcsv($handle, ['Generated:', now()->format('d M Y H:i')]);
        fputcsv($handle, ['Total Payments:', $payments->count()]);
        fputcsv($handle, ['Total Collected:', '₹' . number_format($payments->sum('amount_paid'), 2)]);
        fputcsv($handle, ['Total Gold Credited:', number_format($payments->sum('gold_grams_credited'), 4) . ' g']);
        fputcsv($handle, ['Late Fees Collected:', '₹' . number_format($payments->sum('late_fee'), 2)]);
        fputcsv($handle, []);
 
        fputcsv($handle, [
            '#', 'Receipt No', 'Enrollment No', 'Installment #',
            'Customer', 'Phone', 'Scheme',
            'Payment Date', 'Due Date', 'Amount Paid',
            'Payment Method', 'Reference No',
            'Gold Rate (₹/g)', 'Gold Credited (g)', 'Cash Credited',
            'Late?', 'Late Days', 'Late Fee',
            'Status', 'Collected By', 'Notes'
        ]);
 
        foreach ($payments as $i => $p) {
            fputcsv($handle, [
                $i + 1,
                $p->receipt_no,
                $p->customerScheme?->enrollment_no ?? '—',
                $p->installment_no,
                $p->customer?->name ?? '—',
                $p->customer?->phone ?? '',
                $p->customerScheme?->scheme?->name ?? '—',
                $p->payment_date?->format('d/m/Y') ?? '',
                $p->due_date?->format('d/m/Y') ?? '',
                number_format($p->amount_paid, 2),
                $p->payment_method_label,
                $p->reference_no ?? '',
                number_format($p->gold_rate_per_gram ?? 0, 2),
                number_format($p->gold_grams_credited ?? 0, 4),
                number_format($p->cash_credited ?? 0, 2),
                $p->is_late ? 'Yes' : 'No',
                $p->late_days ?? 0,
                number_format($p->late_fee ?? 0, 2),
                ucfirst($p->status),
                $p->collectedBy?->name ?? '',
                $p->notes ?? '',
            ]);
        }
 
        fputcsv($handle, []);
        fputcsv($handle, [
            'TOTAL', '', '', '', '', '', '', '', '',
            number_format($payments->sum('amount_paid'), 2),
            '', '',
            '',
            number_format($payments->sum('gold_grams_credited'), 4),
            number_format($payments->sum('cash_credited'), 2),
            '', '',
            number_format($payments->sum('late_fee'), 2),
            '', '', ''
        ]);
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}



// ══════════════════════════════════════════════════════
// DAY REPORT — Daily Opening / Closing Stock + Sales Summary
// ══════════════════════════════════════════════════════
public function dayReport(Request $request)
{
    $date = $request->get('date', today()->toDateString());
    $reportDate = \Carbon\Carbon::parse($date);
 
    // ── TODAY'S SALES ─────────────────────────────────────────────────
    $todaySales = SalesTransaction::with(['items', 'customer'])
        ->where('status', 'completed')
        ->whereDate('sale_date', $date)
        ->get();
 
    $totalSales        = $todaySales->count();
    $totalRevenue      = round($todaySales->sum('total_amount'), 2);
    $totalCash         = round($todaySales->sum('cash_amount') + $todaySales->where('payment_type','cash')->sum('total_amount'), 2);
    // Recalculate properly
    $totalCash  = round($todaySales->sum(fn($s) =>
        $s->payment_type === 'cash' ? $s->total_amount : ($s->cash_amount ?? 0)
    ), 2);
    $totalCard  = round($todaySales->sum(fn($s) =>
        $s->payment_type === 'card' ? $s->total_amount : ($s->card_amount ?? 0)
    ), 2);
    $totalGpay  = round($todaySales->sum(fn($s) =>
        $s->payment_type === 'gpay' ? $s->total_amount : ($s->gpay_amount ?? 0)
    ), 2);
    $totalCredit = round($todaySales->where('payment_type','credit')->sum('total_amount'), 2);
 
    $allSaleItems  = $todaySales->flatMap->items;
    $todayGoldSold = round($allSaleItems->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold')->sum('gross_weight'), 3);
    $todaySilverSold = round($allSaleItems->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver')->sum('gross_weight'), 3);
    $totalDiscount = round($todaySales->sum('discount_amount'), 2);
    $totalTax      = round($todaySales->sum('cgst_amount') + $todaySales->sum('sgst_amount'), 2);
    $totalPieces   = $allSaleItems->count();
 
    // ── OLD JEWELLERY RECEIVED TODAY ──────────────────────────────────
    $ojToday = OldJewelleryItem::whereHas('saleTransaction', fn($q) =>
        $q->whereDate('sale_date', $date)
    )->get();
    $ojGoldWt   = round($ojToday->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold')->sum('net_weight'), 3);
    $ojSilverWt = round($ojToday->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver')->sum('net_weight'), 3);
    $ojValue    = round($ojToday->sum('exchange_value'), 2);
 
    // ── STOCK SNAPSHOT ────────────────────────────────────────────────
    // Current in-stock items
    $inStockNow = StockItem::where('status', 'in_stock')->get();
 
    // Items sold TODAY — StockItem has no salesItem() relation
    // Find via SaleItem model which has stock_item_id + salesTransaction relation
    $soldTodayIds = SaleItem::whereNotNull('stock_item_id')
        ->whereHas('salesTransaction', fn($q) =>
            $q->whereDate('sale_date', $date)->where('status', 'completed')
        )->pluck('stock_item_id')->filter()->unique();
 
    $soldToday = StockItem::whereIn('id', $soldTodayIds)->get();
 
    // Opening stock = current in_stock + sold today
    $openingStock = $inStockNow->merge($soldToday);
    // Closing stock = current in_stock
    $closingStock = $inStockNow;
 
    // Gold stock
    $openGold  = round($openingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold')->sum('gross_weight'), 3);
    $closeGold = round($closingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold')->sum('gross_weight'), 3);
    $openGoldPcs  = $openingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold')->count();
    $closeGoldPcs = $closingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'gold')->count();
 
    // Silver stock
    $openSilver  = round($openingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver')->sum('gross_weight'), 3);
    $closeSilver = round($closingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver')->sum('gross_weight'), 3);
    $openSilverPcs  = $openingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver')->count();
    $closeSilverPcs = $closingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === 'silver')->count();
 
    // Total stock values
    $openStockValue  = round($openingStock->sum('sale_price'), 2);
    $closeStockValue = round($closingStock->sum('sale_price'), 2);
    $openStockPcs    = $openingStock->count();
    $closeStockPcs   = $closingStock->count();
 
    // ── STOCK MOVEMENT TABLE (by metal + purity) ──────────────────────
    $stockMovement = collect();
    $allMetals = $openingStock->pluck('metal_type')->merge($closingStock->pluck('metal_type'))
        ->filter()->unique()->map('strtolower');
 
    foreach ($allMetals as $mt) {
        $openGrp  = $openingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === $mt);
        $closeGrp = $closingStock->filter(fn($i) => strtolower($i->metal_type ?? '') === $mt);
        $soldGrp  = $soldToday->filter(fn($i) => strtolower($i->metal_type ?? '') === $mt);
 
        $stockMovement->push([
            'metal'       => $mt,
            'open_pcs'    => $openGrp->count(),
            'open_wt'     => round($openGrp->sum('gross_weight'), 3),
            'sold_pcs'    => $soldGrp->count(),
            'sold_wt'     => round($soldGrp->sum('gross_weight'), 3),
            'close_pcs'   => $closeGrp->count(),
            'close_wt'    => round($closeGrp->sum('gross_weight'), 3),
            'open_val'    => round($openGrp->sum('sale_price'), 2),
            'close_val'   => round($closeGrp->sum('sale_price'), 2),
        ]);
    }
 
    // ── ADVANCE VOUCHERS USED TODAY ───────────────────────────────────
    $advanceUsedToday = round($todaySales->sum('advance_applied'), 2);
    $advanceCount     = $todaySales->where('advance_applied', '>', 0)->count();
 
    // ── DAILY RATE (gold/silver) ──────────────────────────────────────
    $goldRate = null; $silverRate = null;
    try {
        $goldRate   = \App\Models\DailyRate::where('status','active')->where('metal','gold')
                        ->whereDate('effective_date','<=',$date)->orderBy('effective_date','desc')->first();
        $silverRate = \App\Models\DailyRate::where('status','active')->where('metal','silver')
                        ->whereDate('effective_date','<=',$date)->orderBy('effective_date','desc')->first();
    } catch (\Exception $e) {}
 
    // ── HOURLY SALES BREAKDOWN ────────────────────────────────────────
    $hourlyBreak = $todaySales->groupBy(fn($s) =>
        $s->sale_time ? \Carbon\Carbon::parse($s->sale_time)->format('H') : '00'
    )->map(fn($grp, $h) => [
        'hour'  => (int)$h,
        'label' => \Carbon\Carbon::createFromTime((int)$h)->format('h A'),
        'count' => $grp->count(),
        'total' => round($grp->sum('total_amount'), 2),
    ])->sortKeys()->values();
 
    // ── PREVIOUS DAY comparison ───────────────────────────────────────
    $prevDate  = $reportDate->copy()->subDay()->toDateString();
    $prevSales = SalesTransaction::where('status','completed')
        ->whereDate('sale_date', $prevDate)->get();
    $prevRevenue = round($prevSales->sum('total_amount'), 2);
    $revenueChange = $prevRevenue > 0
        ? round((($totalRevenue - $prevRevenue) / $prevRevenue) * 100, 1) : null;
 
    return view('reports.day_report', compact(
        'date', 'reportDate',
        // Sales
        'todaySales', 'totalSales', 'totalRevenue', 'totalPieces',
        'totalCash', 'totalCard', 'totalGpay', 'totalCredit',
        'totalDiscount', 'totalTax',
        'todayGoldSold', 'todaySilverSold',
        // OJ
        'ojToday', 'ojGoldWt', 'ojSilverWt', 'ojValue',
        // Stock
        'openGold', 'closeGold', 'openGoldPcs', 'closeGoldPcs',
        'openSilver', 'closeSilver', 'openSilverPcs', 'closeSilverPcs',
        'openStockValue', 'closeStockValue', 'openStockPcs', 'closeStockPcs',
        'stockMovement',
        // Rates
        'goldRate', 'silverRate',
        // Advance
        'advanceUsedToday', 'advanceCount',
        // Hourly
        'hourlyBreak',
        // Comparison
        'prevRevenue', 'revenueChange'
    ));
}

public function incomeSummary(Request $request)
{
    $period   = $request->get('period', 'this_month');
    $dateFrom = $request->get('date_from');
    $dateTo   = $request->get('date_to');
    $source   = $request->get('source', 'all');   // all | sales | advance | scheme
    $payment  = $request->get('payment', 'all');  // all | cash | card | gpay | upi | bank_transfer | cheque | credit
    $search   = $request->get('search', '');
 
    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);
 
    // ══════════════════════════════════════════════════════
    // 1. SALES INCOME
    // ══════════════════════════════════════════════════════
    $salesQuery = SalesTransaction::with('customer')
        ->where('status', 'completed')
        ->whereBetween('sale_date', [$from, $to]);
 
    if ($payment !== 'all' && in_array($payment, ['cash','card','gpay','credit','multiple'])) {
        $salesQuery->where('payment_type', $payment);
    }
    if ($search) {
        $salesQuery->where(function ($q) use ($search) {
            $q->where('invoice_no', 'like', "%{$search}%")
              ->orWhereHas('customer', fn($c) =>
                  $c->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
              );
        });
    }
 
    $sales = ($source === 'all' || $source === 'sales')
        ? $salesQuery->orderByDesc('sale_date')->get()
        : collect();
 
    // Returns to subtract
    $returnsInPeriod   = SaleReturn::where('status', 'completed')
        ->whereBetween('return_date', [$from, $to])->get();
    $totalReturnAmount = $returnsInPeriod->sum('net_refund_amount');
 
    $salesGross    = $sales->sum('total_amount');
    $salesNet      = max(0, $salesGross - $totalReturnAmount);
    $salesCash     = $sales->where('payment_type','cash')->sum('total_amount')
                   + $sales->where('payment_type','multiple')->sum('cash_amount');
    $salesCard     = $sales->where('payment_type','card')->sum('total_amount')
                   + $sales->where('payment_type','multiple')->sum('card_amount');
    $salesGpay     = $sales->where('payment_type','gpay')->sum('total_amount')
                   + $sales->where('payment_type','multiple')->sum('gpay_amount');
    $salesCredit   = $sales->where('payment_type','credit')->sum('total_amount');
    $salesDiscount = $sales->sum('discount_amount');
    $salesTax      = $sales->sum('cgst_amount') + $sales->sum('sgst_amount');
 
    // ══════════════════════════════════════════════════════
    // 2. CUSTOMER ADVANCE INCOME
    //    Source: CustomerAdvancePayment (actual cash received)
    // ══════════════════════════════════════════════════════
    $advPayQuery = CustomerAdvancePayment::with(['advance.contact'])
        ->whereBetween('payment_date', [$from, $to])
        ->whereNull('deleted_at');
 
    if ($payment !== 'all' && in_array($payment, ['cash','card','upi','bank_transfer','cheque'])) {
        $advPayQuery->where('payment_method', $payment);
    }
    if ($search) {
        $advPayQuery->whereHas('advance', function ($q) use ($search) {
            $q->where('voucher_no', 'like', "%{$search}%")
              ->orWhereHas('contact', fn($c) =>
                  $c->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
              );
        });
    }
 
    $advancePayments = ($source === 'all' || $source === 'advance')
        ? $advPayQuery->orderByDesc('payment_date')->get()
        : collect();
 
    $advanceTotal = $advancePayments->sum('amount');
 
    // Advance payment method breakdown
    $advCash        = $advancePayments->where('payment_method','cash')->sum('amount');
    $advUpi         = $advancePayments->where('payment_method','upi')->sum('amount');
    $advCard        = $advancePayments->where('payment_method','card')->sum('amount');
    $advBank        = $advancePayments->where('payment_method','bank_transfer')->sum('amount');
    $advCheque      = $advancePayments->where('payment_method','cheque')->sum('amount');
 
    // ══════════════════════════════════════════════════════
    // 3. CUSTOMER SCHEME INCOME
    //    Source: CustomerSchemePayment (actual installments received)
    // ══════════════════════════════════════════════════════
    $schemePayQuery = CustomerSchemePayment::with(['customerScheme.scheme','customer'])
        ->whereBetween('payment_date', [$from, $to])
        ->where('status', 'paid');
 
    if ($payment !== 'all' && in_array($payment, ['cash','card','upi','bank_transfer','cheque'])) {
        $schemePayQuery->where('payment_method', $payment);
    }
    if ($search) {
        $schemePayQuery->where(function ($q) use ($search) {
            $q->where('receipt_no', 'like', "%{$search}%")
              ->orWhereHas('customer', fn($c) =>
                  $c->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
              )
              ->orWhereHas('customerScheme', fn($cs) =>
                  $cs->where('enrollment_no', 'like', "%{$search}%")
              );
        });
    }
 
    $schemePayments = ($source === 'all' || $source === 'scheme')
        ? $schemePayQuery->orderByDesc('payment_date')->get()
        : collect();
 
    $schemeTotal    = $schemePayments->sum('amount_paid');
    $schemeLateFees = $schemePayments->sum('late_fee');
 
    // Scheme payment method breakdown
    $schemeCash  = $schemePayments->where('payment_method','cash')->sum('amount_paid');
    $schemeUpi   = $schemePayments->where('payment_method','upi')->sum('amount_paid');
    $schemeCard  = $schemePayments->where('payment_method','card')->sum('amount_paid');
    $schemeBank  = $schemePayments->where('payment_method','bank_transfer')->sum('amount_paid');
    $schemeCheque= $schemePayments->where('payment_method','cheque')->sum('amount_paid');
 
    // ══════════════════════════════════════════════════════
    // 4. GRAND TOTALS
    // ══════════════════════════════════════════════════════
    $grandTotal      = $salesNet + $advanceTotal + $schemeTotal;
    $grandCash       = $salesCash  + $advCash   + $schemeCash;
    $grandCard       = $salesCard  + $advCard   + $schemeCard;
    $grandGpayUpi    = $salesGpay  + $advUpi    + $schemeUpi;
    $grandBank       = $advBank    + $schemeBank;
    $grandCheque     = $advCheque  + $schemeCheque;
    $grandCredit     = $salesCredit;
 
    // Source % share
    $salesShare   = $grandTotal > 0 ? round(($salesNet    / $grandTotal) * 100, 1) : 0;
    $advShare     = $grandTotal > 0 ? round(($advanceTotal / $grandTotal) * 100, 1) : 0;
    $schemeShare  = $grandTotal > 0 ? round(($schemeTotal  / $grandTotal) * 100, 1) : 0;
 
    // ── Day-wise trend (for all 3 sources combined) ────────────────
    $dayTrend = collect();
    $current  = \Carbon\Carbon::parse($from);
    $end      = \Carbon\Carbon::parse($to);
    while ($current->lte($end)) {
        $d = $current->toDateString();
        $daySales   = $sales->filter(fn($s) => \Carbon\Carbon::parse($s->sale_date)->toDateString() === $d)->sum('total_amount');
        $dayAdv     = $advancePayments->filter(fn($p) => $p->payment_date->toDateString() === $d)->sum('amount');
        $dayScheme  = $schemePayments->filter(fn($p) => $p->payment_date->toDateString() === $d)->sum('amount_paid');
        $dayTrend->push([
            'date'   => $d,
            'label'  => $current->format('d M'),
            'sales'  => round($daySales, 2),
            'advance'=> round($dayAdv, 2),
            'scheme' => round($dayScheme, 2),
            'total'  => round($daySales + $dayAdv + $dayScheme, 2),
        ]);
        $current->addDay();
    }
 
    // ── Excel export ──────────────────────────────────────────────
    if ($request->get('export') === 'excel') {
        return $this->exportIncomeExcel(
            $sales, $advancePayments, $schemePayments,
            $from, $to,
            $salesNet, $advanceTotal, $schemeTotal, $grandTotal,
            $totalReturnAmount
        );
    }
 
    return view('reports.income_summary', compact(
        'period','from','to','dateFrom','dateTo',
        'source','payment','search',
 
        // Sales
        'sales','salesGross','salesNet','salesDiscount','salesTax',
        'salesCash','salesCard','salesGpay','salesCredit',
        'totalReturnAmount',
 
        // Advance
        'advancePayments','advanceTotal',
        'advCash','advUpi','advCard','advBank','advCheque',
 
        // Scheme
        'schemePayments','schemeTotal','schemeLateFees',
        'schemeCash','schemeUpi','schemeCard','schemeBank','schemeCheque',
 
        // Totals
        'grandTotal','grandCash','grandCard','grandGpayUpi',
        'grandBank','grandCheque','grandCredit',
        'salesShare','advShare','schemeShare',
 
        // Trend
        'dayTrend'
    ));
}
 
// ── Excel Export ──────────────────────────────────────────────────────────────
private function exportIncomeExcel(
    $sales, $advancePayments, $schemePayments,
    $from, $to,
    $salesNet, $advanceTotal, $schemeTotal, $grandTotal,
    $totalReturnAmount
) 
{
    $filename = 'income-summary-' . $from . '-to-' . $to . '.csv';
    $headers  = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];
 
    $callback = function () use (
        $sales, $advancePayments, $schemePayments,
        $from, $to,
        $salesNet, $advanceTotal, $schemeTotal, $grandTotal,
        $totalReturnAmount
    ) {
        $handle = fopen('php://output', 'w');
 
        // Summary block
        fputcsv($handle, ['INCOME SUMMARY REPORT']);
        fputcsv($handle, ['Period:', $from . ' to ' . $to]);
        fputcsv($handle, ['Generated:', now()->format('d M Y H:i')]);
        fputcsv($handle, []);
        fputcsv($handle, ['SOURCE', 'AMOUNT']);
        fputcsv($handle, ['Sales (Net)',        '₹' . number_format($salesNet, 2)]);
        fputcsv($handle, ['Customer Advances',  '₹' . number_format($advanceTotal, 2)]);
        fputcsv($handle, ['Customer Schemes',   '₹' . number_format($schemeTotal, 2)]);
        fputcsv($handle, ['GRAND TOTAL',        '₹' . number_format($grandTotal, 2)]);
        fputcsv($handle, []);
 
        // ── SALES ──
        fputcsv($handle, ['═══ SALES TRANSACTIONS ═══']);
        fputcsv($handle, [
            '#','Invoice No','Date','Customer','Phone',
            'Payment Type','Cash','Card','GPay',
            'Discount','Tax','Total'
        ]);
        foreach ($sales as $i => $s) {
            $rowCash = $s->payment_type === 'cash' ? $s->total_amount : ($s->cash_amount ?? 0);
            $rowCard = $s->payment_type === 'card' ? $s->total_amount : ($s->card_amount ?? 0);
            $rowGpay = $s->payment_type === 'gpay' ? $s->total_amount : ($s->gpay_amount ?? 0);
            fputcsv($handle, [
                $i + 1,
                $s->invoice_no,
                \Carbon\Carbon::parse($s->sale_date)->format('d/m/Y'),
                $s->customer?->name ?? 'Walk-in',
                $s->customer?->phone ?? '',
                ucfirst($s->payment_type),
                number_format($rowCash, 2),
                number_format($rowCard, 2),
                number_format($rowGpay, 2),
                number_format($s->discount_amount ?? 0, 2),
                number_format(($s->cgst_amount ?? 0) + ($s->sgst_amount ?? 0), 2),
                number_format($s->total_amount, 2),
            ]);
        }
        fputcsv($handle, ['SALES TOTAL','','','','','','','','','','', number_format($salesNet, 2)]);
        fputcsv($handle, []);
 
        // ── ADVANCES ──
        fputcsv($handle, ['═══ CUSTOMER ADVANCE PAYMENTS ═══']);
        fputcsv($handle, ['#','Receipt Date','Customer','Phone','Voucher No','Method','Reference','Amount']);
        foreach ($advancePayments as $i => $p) {
            fputcsv($handle, [
                $i + 1,
                $p->payment_date->format('d/m/Y'),
                $p->advance?->contact?->name ?? '—',
                $p->advance?->contact?->phone ?? '',
                $p->advance?->voucher_no ?? '—',
                $p->payment_method_label,
                $p->reference_no ?? '',
                number_format($p->amount, 2),
            ]);
        }
        fputcsv($handle, ['ADVANCE TOTAL','','','','','','', number_format($advanceTotal, 2)]);
        fputcsv($handle, []);
 
        // ── SCHEMES ──
        fputcsv($handle, ['═══ CUSTOMER SCHEME PAYMENTS ═══']);
        fputcsv($handle, ['#','Receipt No','Date','Customer','Phone','Enrollment No','Scheme','Method','Late Fee','Amount']);
        foreach ($schemePayments as $i => $p) {
            fputcsv($handle, [
                $i + 1,
                $p->receipt_no,
                $p->payment_date->format('d/m/Y'),
                $p->customer?->name ?? '—',
                $p->customer?->phone ?? '',
                $p->customerScheme?->enrollment_no ?? '—',
                $p->customerScheme?->scheme?->scheme_name ?? '—',
                $p->payment_method_label,
                number_format($p->late_fee ?? 0, 2),
                number_format($p->amount_paid, 2),
            ]);
        }
        fputcsv($handle, ['SCHEME TOTAL','','','','','','','','', number_format($schemeTotal, 2)]);
        fputcsv($handle, []);
        fputcsv($handle, ['GRAND TOTAL','','','','','','','','', number_format($grandTotal, 2)]);
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}


// ══════════════════════════════════════════════════════
// COUNTER / RACK WISE REPORT
// ══════════════════════════════════════════════════════
public function counterReport(Request $request)
{
    $counterId = $request->get('counter_id', 'all');
    $metal     = $request->get('metal', 'all');
    $status    = $request->get('status', 'all'); // in_stock | sold | all
    $search    = $request->get('search', '');
 
    // ── All active counters for filter ───────────────────────────────
    $counters = Counter::active()->ordered()->get();
 
    // ── Base query on PurchaseSplit (has counter_id) ──────────────────
    $query = PurchaseSplit::with([
        'stockItem',
        'productType',
        'bulkPurchase.supplier',
        'bulkPurchaseItem',
        'createdBy',
    ])->whereNotNull('counter_id');
 
    if ($counterId !== 'all') {
        $query->where('counter_id', $counterId);
    }
 
    if ($metal !== 'all') {
        $query->whereHas('bulkPurchaseItem', fn($q) =>
            $q->where('metal_type', $metal)
        );
    }
 
    // Status filter via related StockItem
    if ($status !== 'all') {
        $query->whereHas('stockItem', fn($q) =>
            $q->where('status', $status)
        );
    }
 
    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('tag_no',       'like', "%{$search}%")
              ->orWhere('product_name','like', "%{$search}%")
              ->orWhereHas('stockItem', fn($sq) =>
                  $sq->where('huid_number','like', "%{$search}%")
              )
              ->orWhereHas('productType', fn($sq) =>
                  $sq->where('name','like', "%{$search}%")
              );
        });
    }
 
    $splits = $query->orderBy('counter_id')->orderByDesc('split_date')->get();
 
    // ── Counter-wise grouping ─────────────────────────────────────────
    $counterGroups = $splits->groupBy('counter_id')->map(function ($grp, $cid) use ($counters) {
        $counter    = $counters->firstWhere('id', $cid);
        $inStock    = $grp->filter(fn($s) => $s->stockItem?->status === 'in_stock');
        $sold       = $grp->filter(fn($s) => $s->stockItem?->status === 'sold');
 
        // Metal breakdown within counter
        $metals = $grp->groupBy(fn($s) => strtolower($s->bulkPurchaseItem?->metal_type ?? 'other'))
            ->map(fn($mg, $m) => [
                'metal'        => $m,
                'total_pcs'    => $mg->count(),
                'in_stock_pcs' => $mg->filter(fn($s) => $s->stockItem?->status === 'in_stock')->count(),
                'sold_pcs'     => $mg->filter(fn($s) => $s->stockItem?->status === 'sold')->count(),
                'total_wt'     => round($mg->sum('weight'), 3),
                'in_stock_wt'  => round($mg->filter(fn($s) => $s->stockItem?->status === 'in_stock')->sum('weight'), 3),
                'sold_wt'      => round($mg->filter(fn($s) => $s->stockItem?->status === 'sold')->sum('weight'), 3),
                'sale_val'     => round($mg->sum('sale_price'), 2),
                'cost_val'     => round($mg->sum('cost_price'), 2),
            ])->values();
 
        return [
            'counter'         => $counter,
            'counter_id'      => $cid,
            'counter_name'    => $counter?->counter_name ?? 'Counter #' . $cid,
            'counter_code'    => $counter?->counter_code ?? '',
            'incharge'        => $counter?->incharge_name ?? '',
            'color'           => $counter?->avatar_color ?? '#6b7280',
            'total_pcs'       => $grp->count(),
            'in_stock_pcs'    => $inStock->count(),
            'sold_pcs'        => $sold->count(),
            'total_wt'        => round($grp->sum('weight'), 3),
            'in_stock_wt'     => round($inStock->sum('weight'), 3),
            'sold_wt'         => round($sold->sum('weight'), 3),
            'total_sale_val'  => round($grp->sum('sale_price'), 2),
            'total_cost_val'  => round($grp->sum('cost_price'), 2),
            'in_stock_val'    => round($inStock->sum('sale_price'), 2),
            'metals'          => $metals,
            'splits'          => $grp,
        ];
    })->sortByDesc('in_stock_val')->values();
 
    // ── Grand totals ──────────────────────────────────────────────────
    $grandTotalPcs     = $splits->count();
    $grandInStockPcs   = $splits->filter(fn($s) => $s->stockItem?->status === 'in_stock')->count();
    $grandSoldPcs      = $splits->filter(fn($s) => $s->stockItem?->status === 'sold')->count();
    $grandTotalWt      = round($splits->sum('weight'), 3);
    $grandInStockWt    = round($splits->filter(fn($s) => $s->stockItem?->status === 'in_stock')->sum('weight'), 3);
    $grandSaleVal      = round($splits->sum('sale_price'), 2);
    $grandCostVal      = round($splits->sum('cost_price'), 2);
    $grandInStockVal   = round($splits->filter(fn($s) => $s->stockItem?->status === 'in_stock')->sum('sale_price'), 2);
 
    // ── Metal summary across all counters ─────────────────────────────
    $metalSummary = $splits->groupBy(fn($s) => strtolower($s->bulkPurchaseItem?->metal_type ?? 'other'))
        ->map(fn($grp, $m) => [
            'metal'        => $m,
            'total_pcs'    => $grp->count(),
            'in_stock_pcs' => $grp->filter(fn($s) => $s->stockItem?->status === 'in_stock')->count(),
            'total_wt'     => round($grp->sum('weight'), 3),
            'in_stock_wt'  => round($grp->filter(fn($s) => $s->stockItem?->status === 'in_stock')->sum('weight'), 3),
            'sale_val'     => round($grp->sum('sale_price'), 2),
        ])->values()->sortByDesc('sale_val');
 
    // ── Selected counter object (for single counter view) ─────────────
    $selectedCounter = $counterId !== 'all'
        ? $counters->firstWhere('id', $counterId)
        : null;
 
    // ── Excel export ──────────────────────────────────────────────────
    if ($request->get('export') === 'excel') {
        return $this->exportCounterReportExcel($splits, $counterGroups, $counterId);
    }
 
    return view('reports.counter_report', compact(
        'counters', 'counterId', 'metal', 'status', 'search',
        'splits', 'counterGroups',
        'grandTotalPcs', 'grandInStockPcs', 'grandSoldPcs',
        'grandTotalWt', 'grandInStockWt',
        'grandSaleVal', 'grandCostVal', 'grandInStockVal',
        'metalSummary', 'selectedCounter'
    ));
}
 
private function exportCounterReportExcel($splits, $counterGroups, $counterId)
{
    $filename = 'counter-report-' . ($counterId !== 'all' ? 'counter-'.$counterId.'-' : '') . now()->format('Y-m-d') . '.csv';
 
    $headers = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];
 
    $callback = function () use ($splits, $counterGroups) {
        $handle = fopen('php://output', 'w');
 
        fputcsv($handle, ['COUNTER / RACK WISE REPORT']);
        fputcsv($handle, ['Generated:', now()->format('d M Y H:i')]);
        fputcsv($handle, ['Total Items:', $splits->count()]);
        fputcsv($handle, ['In Stock:', $splits->filter(fn($s) => $s->stockItem?->status === 'in_stock')->count()]);
        fputcsv($handle, []);
 
        // Counter summary
        fputcsv($handle, ['COUNTER SUMMARY']);
        fputcsv($handle, ['Counter', 'Code', 'Incharge', 'Total Pcs', 'In Stock Pcs', 'Sold Pcs', 'Total Wt (g)', 'In Stock Wt (g)', 'Sale Value', 'Cost Value']);
        foreach ($counterGroups as $cg) {
            fputcsv($handle, [
                $cg['counter_name'], $cg['counter_code'], $cg['incharge'],
                $cg['total_pcs'], $cg['in_stock_pcs'], $cg['sold_pcs'],
                number_format($cg['total_wt'], 3),
                number_format($cg['in_stock_wt'], 3),
                number_format($cg['total_sale_val'], 2),
                number_format($cg['total_cost_val'], 2),
            ]);
        }
 
        fputcsv($handle, []);
 
        // Item detail
        fputcsv($handle, ['ITEM DETAIL']);
        fputcsv($handle, [
            '#', 'Counter', 'Tag No', 'Product Name', 'Product Type',
            'Metal', 'Purity', 'Weight (g)', 'Net Wt (g)',
            'HUID', 'Status',
            'Cost Price', 'Sale Price',
            'Split Date', 'Purchase No', 'Supplier',
        ]);
 
        foreach ($splits as $i => $s) {
            fputcsv($handle, [
                $i + 1,
                $s->counter?->counter_name ?? 'Counter #'.$s->counter_id,
                $s->tag_no,
                $s->product_name ?? '',
                $s->productType?->name ?? '',
                strtoupper($s->bulkPurchaseItem?->metal_type ?? ''),
                $s->bulkPurchaseItem?->purity ?? '',
                number_format($s->weight ?? 0, 3),
                number_format($s->net_weight ?? 0, 3),
                $s->stockItem?->huid_number ?? '',
                ucfirst(str_replace('_', ' ', $s->stockItem?->status ?? '')),
                number_format($s->cost_price ?? 0, 2),
                number_format($s->sale_price ?? 0, 2),
                $s->split_date?->format('d/m/Y') ?? '',
                $s->bulkPurchase?->purchase_no ?? '',
                $s->bulkPurchase?->supplier?->name ?? '',
            ]);
        }
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}

public function itemsReport(Request $request)
{
    $period        = $request->get('period', 'this_month');
    $dateFrom      = $request->get('date_from');
    $dateTo        = $request->get('date_to');
    $dateFilter    = $request->get('date_filter', 'sale');     // sale | purchase
    $metal         = $request->get('metal', 'all');
    $productMaster = $request->get('product_master_id', 'all'); // ✅ product master filter
    $status        = $request->get('status', 'all');            // all | in_stock | sold
    $payment       = $request->get('payment', 'all');
    $search        = $request->get('search', '');
    $searchBy      = $request->get('search_by', 'tag');         // tag | invoice | customer | purchase | product
 
    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);
 
    // ── Base query on StockItem — eager load productMaster ───────────────
    $query = \App\Models\StockItem::with([
        'productMaster.productType',
        'productMaster.category',
        'productMaster.counter',
        'purchaseSplit.bulkPurchase.supplier',
        'purchaseSplit.bulkPurchaseItem',
        'saleItem.salesTransaction.customer',
    ]);
 
    // ── Date filter ──────────────────────────────────────────────────────
    if ($dateFilter === 'purchase') {
        $query->whereHas('purchaseSplit', fn($q) =>
            $q->whereBetween('split_date', [$from, $to])
        );
    } else {
        // sale date — only show items that were sold in period
        $query->whereHas('saleItem.salesTransaction', fn($q) =>
            $q->where('status', 'completed')
              ->whereBetween('sale_date', [$from, $to])
        );
    }
 
    // ── Status ───────────────────────────────────────────────────────────
    if ($status !== 'all') {
        $query->where('status', $status);
    }
 
    // ── Metal ────────────────────────────────────────────────────────────
    if ($metal !== 'all') {
        $query->where('metal_type', $metal);
    }
 
    // ── Product Master filter ────────────────────────────────────────────
    if ($productMaster !== 'all') {
        $query->where('product_master_id', $productMaster);
    }
 
    // ── Payment ──────────────────────────────────────────────────────────
    if ($payment !== 'all') {
        $query->whereHas('saleItem.salesTransaction', fn($q) =>
            $q->where('payment_type', $payment)
        );
    }
 
    // ── Search ───────────────────────────────────────────────────────────
    if ($search) {
        match ($searchBy) {
            'invoice'  => $query->whereHas('saleItem.salesTransaction', fn($q) =>
                              $q->where('invoice_no', 'like', "%{$search}%")),
            'customer' => $query->whereHas('saleItem.salesTransaction.customer', fn($q) =>
                              $q->where('name',  'like', "%{$search}%")
                                ->orWhere('phone','like', "%{$search}%")),
            'purchase' => $query->whereHas('purchaseSplit.bulkPurchase', fn($q) =>
                              $q->where('purchase_no', 'like', "%{$search}%")),
            'product'  => $query->whereHas('productMaster', fn($q) =>
                              $q->where('product_name', 'like', "%{$search}%")
                                ->orWhere('product_code','like', "%{$search}%")),
            default    => $query->where(function ($q) use ($search) {  // tag
                              $q->where('tag_no',        'like', "%{$search}%")
                                ->orWhere('product_name','like', "%{$search}%")
                                ->orWhere('huid_number', 'like', "%{$search}%");
                          }),
        };
    }
 
    $stockItems = $query->orderByDesc('created_at')->get();
 
    // ── Split items into sold / in_stock ─────────────────────────────────
    $soldItems    = $stockItems->filter(fn($i) => $i->status === 'sold');
    $inStockItems = $stockItems->filter(fn($i) => $i->status === 'in_stock');
 
    // ── KPI Totals ───────────────────────────────────────────────────────
    $totalItems   = $stockItems->count();
    $totalGrossWt = round($stockItems->sum('gross_weight'), 3);
    $totalNetWt   = round($stockItems->sum('net_weight'), 3);
    $totalCostVal = round($stockItems->sum('cost_price'), 2);
    $totalSaleVal = round($soldItems->sum(fn($i) => $i->saleItem?->total ?? 0), 2);
    $totalMaking  = round($stockItems->sum('making_charge_amt'), 2);
    $avgSalePrice = $soldItems->count() > 0
        ? round($totalSaleVal / $soldItems->count(), 2) : 0;
    $totalProfit  = round($totalSaleVal - $soldItems->sum('cost_price'), 2);
 
    // ── GROUP BY ProductMaster for the summary breakdown ─────────────────
    $productMasterBreak = $stockItems
        ->groupBy('product_master_id')
        ->map(function ($grp) {
            $pm = $grp->first()->productMaster;
            return [
                'id'          => $pm?->id,
                'code'        => $pm?->product_code ?? '—',
                'name'        => $pm?->product_name ?? $grp->first()->product_name ?? 'Unknown',
                'metal'       => strtoupper($pm?->metal_type ?? $grp->first()->metal_type ?? ''),
                'purity'      => $pm?->purity ?? $grp->first()->purity ?? '',
                'type'        => $pm?->productType?->name ?? '—',
                'total'       => $grp->count(),
                'sold'        => $grp->where('status','sold')->count(),
                'in_stock'    => $grp->where('status','in_stock')->count(),
                'gross_wt'    => round($grp->sum('gross_weight'), 3),
                'cost_val'    => round($grp->sum('cost_price'), 2),
                'sale_val'    => round($grp->sum(fn($i) => $i->saleItem?->total ?? 0), 2),
                'profit'      => round(
                    $grp->sum(fn($i) => $i->saleItem?->total ?? 0) -
                    $grp->where('status','sold')->sum('cost_price'), 2
                ),
            ];
        })
        ->values()
        ->sortByDesc('total');
 
    // ── Metal breakdown ──────────────────────────────────────────────────
    $metalBreak = $stockItems->groupBy(fn($i) => strtolower($i->metal_type ?? 'other'))
        ->map(fn($grp, $m) => [
            'metal'    => $m,
            'total'    => $grp->count(),
            'sold'     => $grp->where('status','sold')->count(),
            'in_stock' => $grp->where('status','in_stock')->count(),
            'gross_wt' => round($grp->sum('gross_weight'), 3),
            'cost_val' => round($grp->sum('cost_price'), 2),
            'sale_val' => round($grp->sum(fn($i) => $i->saleItem?->total ?? 0), 2),
        ])->values()->sortByDesc('total');
 
    // ── Filter dropdown options ───────────────────────────────────────────
    $metalOptions         = \App\Models\StockItem::distinct()->pluck('metal_type')->filter()->sort()->values();
    $productMasterOptions = \App\Models\ProductMaster::orderBy('product_name')
        ->get(['id','product_code','product_name','metal_type','purity']);
 
    // ── Excel export ─────────────────────────────────────────────────────
    if ($request->get('export') === 'excel') {
        return $this->exportItemsReportExcel($stockItems, $from, $to);
    }
 
    return view('reports.item_wise', compact(
        'period', 'from', 'to', 'dateFrom', 'dateTo',
        'dateFilter', 'metal', 'productMaster', 'status', 'payment',
        'search', 'searchBy',
        'stockItems', 'soldItems', 'inStockItems',
        'totalItems', 'totalGrossWt', 'totalNetWt',
        'totalCostVal', 'totalSaleVal', 'totalMaking',
        'avgSalePrice', 'totalProfit',
        'productMasterBreak', 'metalBreak',
        'metalOptions', 'productMasterOptions'
    ));
}
 
// ── Excel Export ──────────────────────────────────────────────────────────────
private function exportItemsReportExcel($stockItems, $from, $to)
{
    $filename = 'items-report-' . $from . '-to-' . $to . '.csv';
    $headers  = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];
 
    $callback = function () use ($stockItems, $from, $to) {
        $handle = fopen('php://output', 'w');
 
        fputcsv($handle, ['ITEMS REPORT — PURCHASE & SALE (Product Master Wise)']);
        fputcsv($handle, ['Period:',      $from . ' to ' . $to]);
        fputcsv($handle, ['Generated:',   now()->format('d M Y H:i')]);
        fputcsv($handle, ['Total Items:', $stockItems->count()]);
        fputcsv($handle, ['Sold:',        $stockItems->where('status','sold')->count()]);
        fputcsv($handle, ['In Stock:',    $stockItems->where('status','in_stock')->count()]);
        fputcsv($handle, []);
 
        // ── Product Master Summary sheet ──────────────────────────────────
        fputcsv($handle, ['PRODUCT MASTER SUMMARY']);
        fputcsv($handle, [
            'Product Code', 'Product Name', 'Metal', 'Purity', 'Type',
            'Total Pcs', 'Sold', 'In Stock',
            'Gross Wt (g)', 'Cost Value (₹)', 'Sale Value (₹)', 'Profit (₹)'
        ]);
 
        $grouped = $stockItems->groupBy('product_master_id');
        foreach ($grouped as $pmId => $grp) {
            $pm = $grp->first()->productMaster;
            fputcsv($handle, [
                $pm?->product_code ?? '—',
                $pm?->product_name ?? $grp->first()->product_name ?? '—',
                strtoupper($pm?->metal_type ?? $grp->first()->metal_type ?? ''),
                $pm?->purity ?? $grp->first()->purity ?? '',
                $pm?->productType?->name ?? '—',
                $grp->count(),
                $grp->where('status','sold')->count(),
                $grp->where('status','in_stock')->count(),
                number_format($grp->sum('gross_weight'), 3),
                number_format($grp->sum('cost_price'), 2),
                number_format($grp->sum(fn($i) => $i->saleItem?->total ?? 0), 2),
                number_format(
                    $grp->sum(fn($i) => $i->saleItem?->total ?? 0) -
                    $grp->where('status','sold')->sum('cost_price'), 2
                ),
            ]);
        }
 
        fputcsv($handle, []);
 
        // ── Item detail sheet ─────────────────────────────────────────────
        fputcsv($handle, ['ITEM DETAIL']);
        fputcsv($handle, [
            '#',
            // Product Master
            'Product Code', 'Product Name', 'Metal', 'Purity', 'Type',
            // Stock Item
            'Tag No', 'HUID', 'Gross Wt (g)', 'Net Wt (g)', 'Status',
            // Purchase
            'Purchase No', 'Purchase Date', 'Supplier', 'Rate/g (₹)', 'Cost Price (₹)',
            'Making Type', 'Making Rate', 'Making Amt (₹)', 'Split Date',
            // Sale
            'Invoice No', 'Sale Date', 'Customer', 'Customer Phone',
            'Payment', 'Daily Rate (₹/g)', 'Metal Cost (₹)',
            'Making (₹)', 'Discount (₹)', 'CGST (₹)', 'SGST (₹)', 'Sale Total (₹)', 'Profit (₹)',
        ]);
 
        foreach ($stockItems as $i => $item) {
            $pm       = $item->productMaster;
            $split    = $item->purchaseSplit;
            $purchase = $split?->bulkPurchase;
            $bpItem   = $split?->bulkPurchaseItem;
            $si       = $item->saleItem;
            $txn      = $si?->salesTransaction;
            $customer = $txn?->customer;
            $profit   = $si ? round(($si->total ?? 0) - ($item->cost_price ?? 0), 2) : '';
 
            fputcsv($handle, [
                $i + 1,
                $pm?->product_code  ?? '—',
                $pm?->product_name  ?? $item->product_name ?? '—',
                strtoupper($pm?->metal_type ?? $item->metal_type ?? ''),
                $pm?->purity        ?? $item->purity ?? '',
                $pm?->productType?->name ?? '—',
                $item->tag_no,
                $item->huid_number  ?? '',
                number_format($item->gross_weight ?? 0, 3),
                number_format($item->net_weight   ?? 0, 3),
                ucfirst(str_replace('_',' ', $item->status ?? '')),
                $purchase?->purchase_no ?? '—',
                $purchase?->purchase_date?->format('d/m/Y') ?? '—',
                $purchase?->supplier?->name ?? '—',
                number_format($bpItem?->rate_per_gram ?? 0, 2),
                number_format($item->cost_price ?? 0, 2),
                $item->making_charge_type ?? '',
                number_format($item->making_charge_rate ?? 0, 2),
                number_format($item->making_charge_amt  ?? 0, 2),
                $split?->split_date?->format('d/m/Y') ?? '—',
                $txn?->invoice_no   ?? '—',
                $txn?->sale_date ? \Carbon\Carbon::parse($txn->sale_date)->format('d/m/Y') : '—',
                $customer?->name    ?? ($txn ? 'Walk-in' : '—'),
                $customer?->phone   ?? '',
                $txn ? ucfirst($txn->payment_type) : '—',
                number_format($si?->daily_rate_used ?? 0, 2),
                number_format($si?->metal_cost      ?? 0, 2),
                number_format($si?->making_charge   ?? 0, 2),
                number_format($si?->discount        ?? 0, 2),
                number_format($si?->cgst_amount     ?? 0, 2),
                number_format($si?->sgst_amount     ?? 0, 2),
                number_format($si?->total           ?? 0, 2),
                $profit !== '' ? number_format($profit, 2) : '—',
            ]);
        }
 
        // Totals row
        fputcsv($handle, []);
        $soldSi = $stockItems->map(fn($i) => $i->saleItem)->filter();
        fputcsv($handle, [
            'TOTAL', '', '', '', '', '', '', '',
            number_format($stockItems->sum('gross_weight'), 3),
            number_format($stockItems->sum('net_weight'),   3),
            '',
            '', '', '', '',
            number_format($stockItems->sum('cost_price'), 2),
            '', '', '', '',
            '', '', '', '', '',
            '', '',
            number_format($soldSi->sum('making_charge'), 2),
            number_format($soldSi->sum('discount'),      2),
            number_format($soldSi->sum('cgst_amount'),   2),
            number_format($soldSi->sum('sgst_amount'),   2),
            number_format($soldSi->sum('total'),         2),
            number_format($soldSi->sum('total') - $stockItems->where('status','sold')->sum('cost_price'), 2),
        ]);
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}
 

// ══════════════════════════════════════════════════════════════════════════
// SALE RETURNS REPORT
// ══════════════════════════════════════════════════════════════════════════
public function saleReturns(Request $request)
{
    $period   = $request->get('period', 'this_month');
    $dateFrom = $request->get('date_from');
    $dateTo   = $request->get('date_to');
    $metal    = $request->get('metal', 'all');
    $refund   = $request->get('refund', 'all');   // all | cash | card | gpay | exchange
    $search   = $request->get('search', '');
    $searchBy = $request->get('search_by', 'return_no'); // return_no | invoice | customer

    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);

    // ── Base query ────────────────────────────────────────────────────────
    $query = \App\Models\SaleReturn::with(['sale.customer', 'customer', 'items', 'createdBy'])
        ->where('status', 'completed')
        ->whereBetween('return_date', [$from, $to]);

    if ($refund !== 'all') {
        $query->where('refund_method', $refund);
    }

    if ($search) {
        if ($searchBy === 'customer') {
            $query->whereHas('customer', fn($c) =>
                $c->where('name',  'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
            );
        } elseif ($searchBy === 'invoice') {
            $query->whereHas('sale', fn($q) =>
                $q->where('invoice_no', 'like', "%{$search}%")
            );
        } else {
            $query->where('return_no', 'like', "%{$search}%");
        }
    }

    $returns = $query->orderByDesc('return_date')->orderByDesc('id')->get();

    // ── Metal filter (collection level — via items) ───────────────────────
    if ($metal !== 'all') {
        $returns = $returns->filter(fn($r) =>
            $r->items->contains(fn($i) => strtolower($i->metal_type ?? '') === strtolower($metal))
        )->values();
    }

    $returnIds = $returns->pluck('id');

    // ══════════════════════════════════════════════════════════════════════
    // KPI TOTALS
    // ══════════════════════════════════════════════════════════════════════
    $totalReturns       = $returns->count();
    $totalRefundAmount  = round($returns->sum('net_refund_amount'), 2);
    $totalGrossRefund   = round($returns->sum('total_refund_amount'), 2);
    $totalRestockFee    = round($returns->sum('restocking_fee'), 2);
    $totalDiscount      = round($returns->sum('discount_amount'), 2);
    $totalCgst          = round($returns->sum('cgst_amount'), 2);
    $totalSgst          = round($returns->sum('sgst_amount'), 2);
    $totalTax           = round($totalCgst + $totalSgst, 2);

    // ── Refund method breakdown ───────────────────────────────────────────
    $cashReturns     = $returns->where('refund_method', 'cash');
    $cardReturns     = $returns->where('refund_method', 'card');
    $gpayReturns     = $returns->where('refund_method', 'gpay');
    $exchangeReturns = $returns->where('refund_method', 'exchange');
    $bankReturns     = $returns->where('refund_method', 'bank_transfer');

    $totalCashRefund     = round($cashReturns->sum('net_refund_amount'), 2);
    $totalCardRefund     = round($cardReturns->sum('net_refund_amount'), 2);
    $totalGpayRefund     = round($gpayReturns->sum('net_refund_amount'), 2);
    $totalExchangeRefund = round($exchangeReturns->sum('net_refund_amount'), 2);
    $totalBankRefund     = round($bankReturns->sum('net_refund_amount'), 2);

    // ── Full vs Partial breakdown ─────────────────────────────────────────
    $fullReturnCount    = 0;
    $partialReturnCount = 0;

    foreach ($returns as $ret) {
        $origItemCount     = $ret->sale ? $ret->sale->items()->count() : 0;
        $returnedItemCount = $ret->items->count();
        if ($origItemCount > 0 && $returnedItemCount >= $origItemCount) {
            $fullReturnCount++;
        } else {
            $partialReturnCount++;
        }
    }

    // ── Weight totals (from return items) ────────────────────────────────
    $allReturnItems = $returns->flatMap->items;
    $totalGrossWt   = round($allReturnItems->sum('gross_weight'), 3);
    $totalNetWt     = round($allReturnItems->sum('net_weight'), 3);
    $totalPieces    = $allReturnItems->count();

    // ── Restock vs Not restocked ──────────────────────────────────────────
    $restockedItems    = $allReturnItems->where('restock', true)->count();
    $notRestockedItems = $allReturnItems->where('restock', false)->count();

    // ── Metal breakdown ───────────────────────────────────────────────────
    $metalBreak = \App\Models\SaleReturnItem::whereIn('sale_return_id', $returnIds)
        ->selectRaw('LOWER(COALESCE(metal_type,\'other\')) as metal,
                     COUNT(*) as pieces,
                     SUM(gross_weight) as gross_wt,
                     SUM(net_weight) as net_wt,
                     SUM(total) as refund_val')
        ->groupBy(\DB::raw('LOWER(COALESCE(metal_type,\'other\'))'))
        ->orderByDesc('refund_val')
        ->get()
        ->map(fn($m) => [
            'metal'     => $m->metal,
            'pieces'    => (int)$m->pieces,
            'gross_wt'  => round((float)$m->gross_wt, 3),
            'net_wt'    => round((float)$m->net_wt, 3),
            'refund_val'=> round((float)$m->refund_val, 2),
        ]);

    // ── Avg refund per return ─────────────────────────────────────────────
    $avgRefund = $totalReturns > 0 ? round($totalRefundAmount / $totalReturns, 2) : 0;

    // ── Reason breakdown ─────────────────────────────────────────────────
    $reasonBreak = $returns->groupBy(fn($r) => $r->reason ?: 'Not specified')
        ->map(fn($grp, $reason) => [
            'reason' => $reason,
            'count'  => $grp->count(),
            'amount' => round($grp->sum('net_refund_amount'), 2),
        ])->values()->sortByDesc('count')->take(8);

    // ── Payment breakdown array for cards ─────────────────────────────────
    $refundBreak = [
        [
            'key'        => 'cash',
            'label'      => 'Cash Refunded',
            'emoji'      => '💵',
            'amount'     => $totalCashRefund,
            'pure_count' => $cashReturns->count(),
        ],
        [
            'key'        => 'card',
            'label'      => 'Card Refunded',
            'emoji'      => '💳',
            'amount'     => $totalCardRefund,
            'pure_count' => $cardReturns->count(),
        ],
        [
            'key'        => 'gpay',
            'label'      => 'GPay Refunded',
            'emoji'      => '📱',
            'amount'     => $totalGpayRefund,
            'pure_count' => $gpayReturns->count(),
        ],
        [
            'key'        => 'exchange',
            'label'      => 'Exchange Credit',
            'emoji'      => '🔄',
            'amount'     => $totalExchangeRefund,
            'pure_count' => $exchangeReturns->count(),
        ],
        [
            'key'        => 'bank_transfer',
            'label'      => 'Bank Transfer',
            'emoji'      => '🏦',
            'amount'     => $totalBankRefund,
            'pure_count' => $bankReturns->count(),
        ],
    ];

    // ── Excel export ──────────────────────────────────────────────────────
    if ($request->get('export') === 'excel') {
        return $this->exportSaleReturnsExcel(
            $returns, $from, $to,
            $totalRefundAmount, $totalReturns
        );
    }

    return view('reports.sale_returns', compact(
        'period','from','to','dateFrom','dateTo',
        'metal','refund','search','searchBy','returns',
        'totalReturns','totalRefundAmount','totalGrossRefund',
        'totalRestockFee','totalDiscount','totalTax','totalCgst','totalSgst',
        'totalCashRefund','totalCardRefund','totalGpayRefund',
        'totalExchangeRefund','totalBankRefund',
        'cashReturns','cardReturns','gpayReturns','exchangeReturns','bankReturns',
        'fullReturnCount','partialReturnCount',
        'totalGrossWt','totalNetWt','totalPieces',
        'restockedItems','notRestockedItems',
        'avgRefund','metalBreak','reasonBreak','refundBreak'
    ));
}

private function exportSaleReturnsExcel($returns, $from, $to, $totalRefundAmount, $totalReturns)
{
    $filename = 'sale-returns-report-' . $from . '-to-' . $to . '.csv';
    $headers  = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];

    $callback = function () use ($returns, $from, $to, $totalRefundAmount, $totalReturns) {
        $handle = fopen('php://output', 'w');

        fputcsv($handle, ['SALE RETURNS REPORT']);
        fputcsv($handle, ['Period:',         $from . ' to ' . $to]);
        fputcsv($handle, ['Generated:',      now()->format('d M Y H:i')]);
        fputcsv($handle, ['Total Returns:',  $totalReturns]);
        fputcsv($handle, ['Net Refunded:',   '₹' . number_format($totalRefundAmount, 2)]);
        fputcsv($handle, []);

        fputcsv($handle, [
            '#', 'Return No', 'Return Date', 'Original Invoice',
            'Customer', 'Customer Phone',
            'Items Returned', 'Metal(s)',
            'Gross Wt (g)', 'Net Wt (g)',
            'Refund Method', 'Restocking Fee',
            'Gross Refund', 'Net Refund',
            'Reason', 'Notes'
        ]);

        foreach ($returns as $i => $r) {
            $metals  = $r->items->pluck('metal_type')->filter()->unique()->map('strtoupper')->join(', ');
            $grossWt = round($r->items->sum('gross_weight'), 3);
            $netWt   = round($r->items->sum('net_weight'), 3);

            fputcsv($handle, [
                $i + 1,
                $r->return_no,
                $r->return_date->format('d/m/Y'),
                $r->sale?->invoice_no ?? '—',
                $r->customer?->name  ?? $r->sale?->customer?->name ?? 'Walk-in',
                $r->customer?->phone ?? $r->sale?->customer?->phone ?? '',
                $r->items->count(),
                $metals,
                $grossWt,
                $netWt,
                ucfirst(str_replace('_', ' ', $r->refund_method ?? '')),
                number_format($r->restocking_fee ?? 0, 2),
                number_format($r->total_refund_amount ?? 0, 2),
                number_format($r->net_refund_amount ?? 0, 2),
                $r->reason ?? '',
                $r->notes  ?? '',
            ]);
        }

        fputcsv($handle, []);
        fputcsv($handle, [
            'TOTAL', '', '', '', '', '',
            $returns->sum(fn($r) => $r->items->count()), '', '', '', '',
            number_format($returns->sum('restocking_fee'), 2),
            number_format($returns->sum('total_refund_amount'), 2),
            number_format($returns->sum('net_refund_amount'), 2),
            '', ''
        ]);

        fclose($handle);
    };

    return response()->stream($callback, 200, $headers);
}





 
 
public function einvoice(Request $request)
{
    $period     = $request->get('period', 'this_month');
    $dateFrom   = $request->get('date_from');
    $dateTo     = $request->get('date_to');
    $supplierId = $request->get('supplier_id', '');
    $gstin      = $request->get('gstin', '');
    $search     = $request->get('search', '');
 
    [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);
 
    // ── All suppliers for the dropdown ────────────────────────────────────
    $suppliers = \App\Models\Contact::where('type', 'supplier')
        ->orderBy('name')
        ->get(['id', 'name', 'gstin']);
 
    // ── Base query — supplier sales only ─────────────────────────────────
    $query = SalesTransaction::with(['customer', 'items'])
        ->where('status', 'completed')
        ->whereBetween('sale_date', [$from, $to])
        ->whereHas('customer', fn($c) => $c->where('type', 'supplier'));
 
    if ($supplierId) {
        $query->where('contact_id', $supplierId);
    }
    if ($gstin) {
        $query->whereHas('customer', fn($c) =>
            $c->where('gstin', 'like', "%{$gstin}%")
        );
    }
    if ($search) {
        $query->where('invoice_no', 'like', "%{$search}%");
    }
 
    $sales = $query->orderByDesc('sale_date')->orderByDesc('id')->get();
 
    // ── KPI Totals ────────────────────────────────────────────────────────
    $totalSales   = $sales->count();
    $totalTaxable = 0.0;
    $totalCgst    = 0.0;
    $totalSgst    = 0.0;
    $totalAmount  = 0.0;
    $totalGrossWt = 0.0;
 
    foreach ($sales as $s) {
        $items   = $s->items;
        $taxable = round($items->sum(function ($it) {
            if (!empty($it->line_total_excl_gst) && (float)$it->line_total_excl_gst > 0)
                return (float)$it->line_total_excl_gst;
            $total    = (float)($it->total ?? 0);
            $cgstRate = (float)($it->cgst_rate ?? 1.5);
            $sgstRate = (float)($it->sgst_rate ?? 1.5);
            return $total > 0
                ? round($total / (1 + ($cgstRate + $sgstRate) / 100), 2)
                : 0;
        }), 2);
 
        $totalTaxable += $taxable;
        $totalCgst    += (float)($s->cgst_amount ?? 0);
        $totalSgst    += (float)($s->sgst_amount ?? 0);
        $totalAmount  += (float)$s->total_amount;
        $totalGrossWt += $items->sum('gross_weight');
    }
 
    $totalTaxable = round($totalTaxable, 2);
    $totalCgst    = round($totalCgst,    2);
    $totalSgst    = round($totalSgst,    2);
    $totalGst     = round($totalCgst + $totalSgst, 2);
    $totalAmount  = round($totalAmount,  2);
    $totalGrossWt = round($totalGrossWt, 3);
 
    // ── Exports ───────────────────────────────────────────────────────────
    if ($request->get('export') === 'excel') {
        return $this->exportEInvoiceExcel($sales, $from, $to);
    }
 
    if ($request->get('export') === 'json') {
        return $this->exportEInvoiceJson($sales, $from, $to);
    }
 
    return view('reports.einvoice', compact(
        'period', 'from', 'to', 'dateFrom', 'dateTo',
        'supplierId', 'gstin', 'search',
        'suppliers', 'sales',
        'totalSales', 'totalTaxable', 'totalCgst', 'totalSgst',
        'totalGst', 'totalAmount', 'totalGrossWt'
    ));
}
 
// ═══════════════════════════════════════════════════════════════════════════
// JSON EXPORT — NIC e-Invoice portal format (Version 1.1)
// ═══════════════════════════════════════════════════════════════════════════
//  jjjj
private function exportEInvoiceJson($sales, $from, $to)
{
    // ── Seller details — edit these to match your company ─────────────────
    // You can also load from config/settings table
    $seller = [
        'Gstin' => config('einvoice.seller_gstin', '33ABBFM8524F1ZH'),
        'LglNm' => config('einvoice.seller_legal_name', 'MSK THANGA MALIGAI'),
        'TrdNm' => config('einvoice.seller_trade_name', 'MSK THANGA MALIGAI'),
        'Addr1' => config('einvoice.seller_addr1', '59, SWAMY VIVEKANDAR SALAI'),
        'Addr2' => config('einvoice.seller_addr2', 'RAMANATHAPURAM'),
        'Loc'   => config('einvoice.seller_location', 'RAMANATHAPURAM'),
        'Pin'   => (int) config('einvoice.seller_pin', 623501),
        'Stcd'  => config('einvoice.seller_state_code', '33'),
        'Ph'    => config('einvoice.seller_phone', '9486179730'),
        'Em'    => config('einvoice.seller_email', 'mskmaligai@gmail.com'),
    ];
 
    // ── State code lookup ──────────────────────────────────────────────────
    $stateCodeMap = [
        'ANDAMAN AND NICOBAR'    => '35', 'ANDHRA PRADESH'         => '37',
        'ARUNACHAL PRADESH'      => '12', 'ASSAM'                  => '18',
        'BIHAR'                  => '10', 'CHANDIGARH'             => '04',
        'CHHATTISGARH'           => '22', 'DADRA AND NAGAR HAVELI' => '26',
        'DAMAN AND DIU'          => '25', 'DELHI'                  => '07',
        'GOA'                    => '30', 'GUJARAT'                => '24',
        'HARYANA'                => '06', 'HIMACHAL PRADESH'       => '02',
        'JAMMU AND KASHMIR'      => '01', 'JHARKHAND'              => '20',
        'KARNATAKA'              => '29', 'KERALA'                 => '32',
        'LADAKH'                 => '38', 'LAKSHADWEEP'            => '31',
        'MADHYA PRADESH'         => '23', 'MAHARASHTRA'            => '27',
        'MANIPUR'                => '14', 'MEGHALAYA'              => '17',
        'MIZORAM'                => '15', 'NAGALAND'               => '13',
        'ODISHA'                 => '21', 'ORISSA'                 => '21',
        'PONDICHERRY'            => '34', 'PUDUCHERRY'             => '34',
        'PUNJAB'                 => '03', 'RAJASTHAN'              => '08',
        'SIKKIM'                 => '11', 'TAMIL NADU'             => '33',
        'TAMILNADU'              => '33', 'TAMIL NA'               => '33',
        'TELANGANA'              => '36', 'TELENGANA'              => '36',
        'TRIPURA'                => '16', 'UTTAR PRADESH'          => '09',
        'UTTARAKHAND'            => '05', 'WEST BENGAL'            => '19',
        'OTHER TERRITORY'        => '97', 'OTHER COUNTRIES'        => '96',
    ];
 
    $getStateCode = function (?string $state) use ($stateCodeMap): string {
        return $stateCodeMap[strtoupper(trim($state ?? ''))] ?? '33';
    };
 
    // ── Date formatter → DD/MM/YYYY ───────────────────────────────────────
    $formatDate = function ($date): string {
        if ($date instanceof \Carbon\Carbon || $date instanceof \DateTime) {
            return $date->format('d/m/Y');
        }
        $str = trim((string) $date);
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $str)) {
            return $str;
        }
        $dateOnly = substr($str, 0, 10);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateOnly, $m)) {
            return $m[3] . '/' . $m[2] . '/' . $m[1];
        }
        return \Carbon\Carbon::parse($str)->format('d/m/Y');
    };
 
    // ── Clean doc number ──────────────────────────────────────────────────
    $cleanDocNo = function (string $no): string {
        $no = strtoupper(trim($no));
        $no = preg_replace('/[^A-Z0-9\/\-]/', '', $no);
        $no = ltrim($no, '0/-');
        return substr($no, 0, 16);
    };
 
    // ── Build JSON array ──────────────────────────────────────────────────
    $invoices = [];
 
    foreach ($sales as $s) {
        $buyer = $s->customer;
        $items = $s->items;
 
        // Totals
        $taxable = round($items->sum(function ($it) {
            if (!empty($it->line_total_excl_gst) && (float)$it->line_total_excl_gst > 0)
                return (float)$it->line_total_excl_gst;
            $total    = (float)($it->total ?? 0);
            $cgstRate = (float)($it->cgst_rate ?? 1.5);
            $sgstRate = (float)($it->sgst_rate ?? 1.5);
            return $total > 0 ? round($total / (1 + ($cgstRate + $sgstRate) / 100), 2) : 0;
        }), 2);
 
        $cgstAmt      = round((float)($s->cgst_amount ?? 0), 2);
        $sgstAmt      = round((float)($s->sgst_amount ?? 0), 2);
        $gstRate      = round(($items->avg('cgst_rate') ?? 1.5) + ($items->avg('sgst_rate') ?? 1.5), 1);
        $grossWt      = round($items->sum('gross_weight'), 3);
        $discount     = round((float)($s->discount_amount ?? 0), 2);
        $roundOff     = round((float)($s->round_off ?? 0), 2);
        $invoiceTotal = round((float)$s->total_amount, 2);
        $firstItem    = $items->first();
        $unitPrice    = $grossWt > 0 ? round($taxable / $grossWt, 2) : 0;
        $grossAmt     = round($taxable + $discount, 2);
        $itemTotal    = round($taxable + $cgstAmt + $sgstAmt, 2);
 
        $buyerStateCode = $getStateCode($buyer?->state);
 
        // ── Build item list ───────────────────────────────────────────────
        // If you have multi-item support, loop $items here.
        // Currently consolidates into one line as per your CSV logic.
        $itemList = [];
        $slNo = 1;
 
        if ($items->count() === 1 || true) {
            // Single consolidated line (matches your CSV approach)
            $productDesc = $items->count() === 1
                ? ($firstItem?->product_name ?? 'GOLD ORNAMENTS')
                : 'GOLD ORNAMENTS (' . $items->count() . ' items)';
 
            $itemList[] = [
                'SlNo'               => (string) $slNo,
                'PrdDesc'            => strtoupper($productDesc),
                'IsServc'            => 'N',
                'HsnCd'              => $firstItem?->hsn_code ?? '711319',
                'Qty'                => $grossWt,
                'Unit'               => 'GMS',
                'UnitPrice'          => $unitPrice,
                'TotAmt'             => $grossAmt,
                'Discount'           => $discount,
                'PreTaxVal'          => 0,
                'AssAmt'             => $taxable,
                'GstRt'              => $gstRate,
                'IgstAmt'            => 0,
                'CgstAmt'            => $cgstAmt,
                'SgstAmt'            => $sgstAmt,
                'CesRt'              => 0,
                'CesAmt'             => 0,
                'CesNonAdvlAmt'      => 0,
                'StateCesRt'         => 0,
                'StateCesAmt'        => 0,
                'StateCesNonAdvlAmt' => 0,
                'OthChrg'            => 0,
                'TotItemVal'         => $itemTotal,
            ];
        }
 
        // ── Assemble invoice object ───────────────────────────────────────
        $invoices[] = [
            'Version'     => '1.1',
            'TranDtls'    => [
                'TaxSch'     => 'GST',
                'SupTyp'     => 'B2B',
                'IgstOnIntra'=> 'N',
                'RegRev'     => null,
                'EcmGstin'   => null,
            ],
            'DocDtls'     => [
                'Typ' => 'INV',
                'No'  => $cleanDocNo($s->invoice_no ?? ''),
                'Dt'  => $formatDate($s->sale_date),
            ],
            'SellerDtls'  => $seller,
            'BuyerDtls'   => [
                'Gstin' => $buyer?->gstin  ?? '',
                'LglNm' => strtoupper($buyer?->name ?? ''),
                'TrdNm' => null,
                'Pos'   => $buyerStateCode,
                'Addr1' => $buyer?->address ?? 'NA',
                'Addr2' => $buyer?->city    ?? null,
                'Loc'   => $buyer?->city    ?? 'NA',
                'Pin'   => $buyer?->pincode ? (int)$buyer->pincode : null,
                'Stcd'  => $buyerStateCode,
                'Ph'    => $buyer?->phone   ?? null,
                'Em'    => $buyer?->email   ?? null,
            ],
            'ValDtls'     => [
                'AssVal'    => $taxable,
                'IgstVal'   => 0,
                'CgstVal'   => $cgstAmt,
                'SgstVal'   => $sgstAmt,
                'CesVal'    => 0,
                'StCesVal'  => 0,
                'Discount'  => $discount,
                'OthChrg'   => 0,
                'RndOffAmt' => $roundOff,
                'TotInvVal' => $invoiceTotal,
            ],
            'ItemList'    => $itemList,
        ];
    }
 
    $filename = 'e-invoice-' . $from . '-to-' . $to . '.json';
 
    return response()->json($invoices, 200, [
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        'Content-Type'        => 'application/json; charset=UTF-8',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
 
 
// ═══════════════════════════════════════════════════════════════════════════
// CSV EXPORT (fixed version — with numeric state codes, INV type, N flags)
// ═══════════════════════════════════════════════════════════════════════════
 
private function exportEInvoiceExcel($sales, $from, $to)
{
    $stateCodeMap = [
        'ANDAMAN AND NICOBAR'    => '35', 'ANDHRA PRADESH'         => '37',
        'ARUNACHAL PRADESH'      => '12', 'ASSAM'                  => '18',
        'BIHAR'                  => '10', 'CHANDIGARH'             => '04',
        'CHHATTISGARH'           => '22', 'DADRA AND NAGAR HAVELI' => '26',
        'DAMAN AND DIU'          => '25', 'DELHI'                  => '07',
        'GOA'                    => '30', 'GUJARAT'                => '24',
        'HARYANA'                => '06', 'HIMACHAL PRADESH'       => '02',
        'JAMMU AND KASHMIR'      => '01', 'JHARKHAND'              => '20',
        'KARNATAKA'              => '29', 'KERALA'                 => '32',
        'LADAKH'                 => '38', 'LAKSHADWEEP'            => '31',
        'MADHYA PRADESH'         => '23', 'MAHARASHTRA'            => '27',
        'MANIPUR'                => '14', 'MEGHALAYA'              => '17',
        'MIZORAM'                => '15', 'NAGALAND'               => '13',
        'ODISHA'                 => '21', 'ORISSA'                 => '21',
        'PONDICHERRY'            => '34', 'PUDUCHERRY'             => '34',
        'PUNJAB'                 => '03', 'RAJASTHAN'              => '08',
        'SIKKIM'                 => '11', 'TAMIL NADU'             => '33',
        'TAMILNADU'              => '33', 'TAMIL NA'               => '33',
        'TELANGANA'              => '36', 'TELENGANA'              => '36',
        'TRIPURA'                => '16', 'UTTAR PRADESH'          => '09',
        'UTTARAKHAND'            => '05', 'WEST BENGAL'            => '19',
        'OTHER TERRITORY'        => '97', 'OTHER COUNTRIES'        => '96',
    ];
 
    $normaliseStateCode = function (?string $state) use ($stateCodeMap): string {
        return $stateCodeMap[strtoupper(trim($state ?? ''))] ?? '33';
    };
 
    $cleanDocNo = function (string $no): string {
        $no = strtoupper(trim($no));
        $no = preg_replace('/[^A-Z0-9\/\-]/', '', $no);
        $no = ltrim($no, '0/-');
        return substr($no, 0, 16);
    };
 
    $cleanAddr = function (?string $v): string {
        $v = preg_replace('/[^A-Za-z0-9\s,.\-]/', '', $v ?? '');
        $v = trim(preg_replace('/\s+/', ' ', $v));
        return $v ?: 'NA';
    };
 
    $formatDate = function ($date): string {
        if ($date instanceof \Carbon\Carbon || $date instanceof \DateTime) {
            return $date->format('d/m/Y');
        }
        $str = trim((string) $date);
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $str, $m)) {
            return $m[1] . '/' . $m[2] . '/' . $m[3];
        }
        $dateOnly = substr($str, 0, 10);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateOnly, $m)) {
            return $m[3] . '/' . $m[2] . '/' . $m[1];
        }
        return \Carbon\Carbon::parse($str)->format('d/m/Y');
    };
 
    $filename = 'e-invoice-' . $from . '-to-' . $to . '.csv';
    $headers  = [
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        'Pragma'              => 'no-cache',
        'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
        'Expires'             => '0',
    ];
 
    $callback = function () use ($sales, $normaliseStateCode, $cleanDocNo, $cleanAddr, $formatDate) {
        $handle = fopen('php://output', 'w');
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
 
        $row = fn(array $cols) => fputcsv($handle, $cols);
 
        $row([
            'Supply Type Code *', 'Reverse Charge', 'e-Comm GSTIN', 'Igst On Intra',
            'Document Type *', 'Document Number *', 'Document Date (DD/MM/YYYY) *',
            'Buyer GSTIN *', 'Buyer Legal Name *', 'Buyer Trade Name ', 'Buyer POS *',
            'Buyer Addr1 *', 'Buyer Addr2', 'Buyer Location *', 'Buyer Pin Code',
            'Buyer State *', 'Buyer Phone Number', 'Buyer Email Id',
            'Dispatch Name ', 'Dispatch Addr1 ', 'Dispatch Addr2', 'Dispatch Location ',
            'Dispatch Pin Code ', 'Dispatch State ',
            'Shipping GSTIN ', 'Shipping Legal Name ', 'Shipping Trade Name ',
            'Shipping Addr1 ', 'Shipping Addr2', 'Shipping Location ',
            'Shipping Pin Code ', 'Shipping State ',
            'Sl.No. *', 'Product Description', 'Is_Service *', 'HSN code *',
            'Bar code ', 'Quantity *', 'Free Quantity', 'Unit *', 'Unit Price *',
            'Gross Amount *', 'Discount', 'Pre Tax Value', 'Taxable value *',
            'GST Rate (%) *', 'Sgst Amt(Rs)', 'Cgst Amt (Rs)', 'Igst Amt (Rs)',
            'Cess Rate (%)', 'Cess Amt Adval (Rs)', 'Cess Non Adval Amt (Rs)',
            'State Cess Rate (%)', 'State Cess Adval Amt (Rs)',
            'State Cess Non-Adval Amt (Rs)', 'Other Charges  ', 'Item Total *',
            'Batch Name', 'Batch Expiry Dt', 'Warranty Dt',
            'Total Taxable value *', 'Sgst Amt', 'Cgst Amt', 'Igst Amt', 'Cess Amt',
            'State Cess Amt', 'Discount', 'Other charges', 'Round off',
            'Total Invoice value *',
            'Shipping Bill No', 'Shipping Bill Dt', 'Port', 'Refund claim',
            'Foreign Currency ', 'Country Code ', 'Export Duty Amount',
            'Trans ID', 'Trans Name', 'Trans Mode ', 'Distance ',
            'Trans Doc No.', 'Trans Doc Date', 'Vehicle No.', 'Vehicle Type',
            'Error List',
        ]);
 
        foreach ($sales as $s) {
            $buyer = $s->customer;
            $items = $s->items;
 
            $taxable = round($items->sum(function ($it) {
                if (!empty($it->line_total_excl_gst) && (float)$it->line_total_excl_gst > 0)
                    return (float)$it->line_total_excl_gst;
                $total    = (float)($it->total ?? 0);
                $cgstRate = (float)($it->cgst_rate ?? 1.5);
                $sgstRate = (float)($it->sgst_rate ?? 1.5);
                return $total > 0 ? round($total / (1 + ($cgstRate + $sgstRate) / 100), 2) : 0;
            }), 2);
 
            $cgstAmt      = round((float)($s->cgst_amount ?? 0), 2);
            $sgstAmt      = round((float)($s->sgst_amount ?? 0), 2);
            $gstRate      = round(($items->avg('cgst_rate') ?? 1.5) + ($items->avg('sgst_rate') ?? 1.5), 1);
            $grossWt      = round($items->sum('gross_weight'), 3);
            $discount     = round((float)($s->discount_amount ?? 0), 2);
            $roundOff     = round((float)($s->round_off ?? 0), 2);
            $invoiceTotal = round((float)$s->total_amount, 2);
            $firstItem    = $items->first();
            $hsn          = $firstItem?->hsn_code ?? '711319';
            $unitPrice    = $grossWt > 0 ? round($taxable / $grossWt, 2) : 0;
            $grossAmt     = round($taxable + $discount, 2);
            $itemTotal    = round($taxable + $cgstAmt + $sgstAmt, 2);
            $productDesc  = $items->count() === 1
                ? ($firstItem?->product_name ?? 'GOLD ORNAMENTS')
                : 'GOLD ORNAMENTS (' . $items->count() . ' items)';
 
            $docNo          = $cleanDocNo($s->invoice_no ?? '');
            $docDate        = $formatDate($s->sale_date);
            $buyerStateCode = $normaliseStateCode($buyer?->state);
 
            $row([
                'B2B', 'N', '', 'N',
                'INV',
                $docNo,
                $docDate,
 
                $buyer?->gstin ?? '',
                strtoupper($buyer?->name ?? ''),
                strtoupper($buyer?->name ?? ''),
                $buyerStateCode,
                $cleanAddr($buyer?->address ?? ''),
                '',
                $cleanAddr($buyer?->city ?? ''),
                $buyer?->pincode ?? '',
                $buyerStateCode,
                $buyer?->phone ?? '',
                $buyer?->email ?? '',
 
                '', '', '', '', '', '',       // Dispatch (6)
                '', '', '', '', '', '', '', '', // Shipping (8)
 
                1,
                strtoupper($productDesc),
                'N',
                $hsn,
                '',
                $grossWt,
                '',
                'GMS',
                $unitPrice,
                $grossAmt,
                $discount > 0 ? $discount : '',
                '',
                $taxable,
                $gstRate,
                $sgstAmt,
                $cgstAmt,
                '',
                '', '', '', '', '', '', '',
                $itemTotal,
 
                '', '', '',                  // Batch (3)
 
                $taxable,
                $sgstAmt,
                $cgstAmt,
                '', '',
                '',
                $discount > 0 ? $discount : '',
                '',
                $roundOff != 0 ? $roundOff : '',
                $invoiceTotal,
 
                '', '', '', '', '', '', '',   // Export (7)
                '', '', '', '', '', '', '', '', // E-waybill (8)
                '',                           // Error List
            ]);
        }
 
        fclose($handle);
    };
 
    return response()->stream($callback, 200, $headers);
}


}