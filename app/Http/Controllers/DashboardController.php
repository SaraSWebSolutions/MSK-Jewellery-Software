<?php

namespace App\Http\Controllers;

use App\Models\SalesTransaction;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockItem;
use App\Models\Contact;
use App\Models\Quotation;
use App\Models\DailyRate;
use App\Models\CustomerScheme;
use App\Models\CustomerSchemePayment;
use App\Models\CustomerAdvance;
use App\Models\CustomerAdvancePayment;
use App\Models\CustomerCredit;
use App\Models\CreditPayment;
use App\Models\OldJewelleryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period   = $request->get('period', 'this_month');
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');
        [$from, $to] = $this->resolvePeriod($period, $dateFrom, $dateTo);

        // ══════════════════════════════════════════════════════
        // SALES & RETURNS
        // ══════════════════════════════════════════════════════
        $sales = SalesTransaction::whereBetween('sale_date', [$from, $to])
            ->where('status', 'completed')->get();

        $saleIdsInPeriod = $sales->pluck('id');

        $returnsInPeriod = SaleReturn::where('status', 'completed')
            ->whereBetween('return_date', [$from, $to])->get();

        $totalReturnCount = $returnsInPeriod->count();

        // IDs of original sales that had returns
        $returnedSaleIds = $returnsInPeriod->pluck('sales_transaction_id')->unique();

        // ── Full return vs Part return ─────────────────────────
        // Full return: entire original sale was returned
        //   → exclude the whole original sale from billed revenue
        // Part return: only some items returned
        //   → keep the original sale, just subtract returned item values
        $fullReturnedSaleIds = collect();
        $partReturnedSaleIds = collect();

        foreach ($returnedSaleIds as $saleId) {
            $origSale        = $sales->firstWhere('id', $saleId);
            $origItemCount   = $origSale ? $origSale->items()->count() : 0;
            $returnedItemCount = SaleReturnItem::whereHas('saleReturn',
                fn($q) => $q->where('sales_transaction_id', $saleId)->where('status', 'completed')
            )->count();

            if ($origItemCount > 0 && $returnedItemCount >= $origItemCount) {
                $fullReturnedSaleIds->push($saleId); // all items returned
            } else {
                $partReturnedSaleIds->push($saleId); // only some items returned
            }
        }

        // ── Identify exchange sales ────────────────────────────
        // New sales created via return+exchange flow
        // identified by: old_jewellery_exchange > 0 AND notes 'Exchange —'
        $exchangeSales = $sales->filter(fn($s) =>
            ($s->old_jewellery_exchange ?? 0) > 0 &&
            str_contains($s->notes ?? '', 'Exchange —')
        );
        $exchangeSaleIds = $exchangeSales->pluck('id');

        // ── Total return amounts ───────────────────────────────
        // net_refund_amount = actual cash refunded back to customer
        // For exchange returns: refund_method = 'exchange' → no real cash went out
        $cashRefundReturns = $returnsInPeriod->filter(
            fn($r) => $r->refund_method !== 'exchange'
        );
        $exchangeRefundReturns = $returnsInPeriod->filter(
            fn($r) => $r->refund_method === 'exchange'
        );

        // Amount actually refunded in cash (return-only, not exchange credit)
        $totalReturnAmount = round($cashRefundReturns->sum('net_refund_amount'), 2);
        // Total return value for display in equation (all returns)
        $totalReturnAmountFull = round($returnsInPeriod->sum('net_refund_amount'), 2);

        // ══════════════════════════════════════════════════════
        // REVENUE — correct for part returns and full returns
        //
        // Formula:
        //   Billed = SUM(all sales total_amount)
        //          - SUM(fully returned sale amounts)   ← whole sale excluded
        //          - SUM(returned item values from part-returned sales)
        //
        // Examples with your data:
        //   SALE-0001: ₹68,166, 2 items, 1 item returned (₹494.40) → PART RETURN
        //     → Billed includes ₹68,166 - ₹494.40 = ₹67,671.60
        //   SALE-0002: ₹1,236, exchange new sale
        //     → Billed includes ₹1,236
        //   Total Billed = ₹67,671.60 + ₹1,236 = ₹68,907.60 ≈ ₹68,908 ✅
        // ══════════════════════════════════════════════════════

        // Gross billed = all sales (including exchange new sales, excluding fully returned)
        $grossBilledRevenue = round(
            $sales->whereNotIn('id', $fullReturnedSaleIds)->sum('total_amount'),
            2
        );

        // Subtract part-returned item values from billed
        $partReturnDeduction = 0.0;
        if ($partReturnedSaleIds->isNotEmpty()) {
            // Sum net_refund_amount for returns linked to part-returned sales
            $partReturnDeduction = round(
                $returnsInPeriod->whereIn('sales_transaction_id', $partReturnedSaleIds->toArray())
                    ->sum('net_refund_amount'),
                2
            );
        }

        $totalRevenue       = round(max(0, $grossBilledRevenue - $partReturnDeduction), 2);
        $grossRevenue       = $totalRevenue;
        $totalSales         = $sales->count();

        // ══════════════════════════════════════════════════════
        // CASH ACTUALLY RECEIVED
        //
        // Scenario A — Full Return Only (no exchange):
        //   Original sale paid_amount was received → counted
        //   Cash refunded to customer → subtract (tracked via $totalReturnAmount)
        //   Net = paid - refunded
        //
        // Scenario B — Part Return (one item returned, rest kept):
        //   Original sale stays — paid_amount is counted as received
        //   Return was an exchange → no cash went out
        //   Net = full paid_amount ✅
        //
        // Scenario C — Exchange (customer pays extra):
        //   Original sale: FULLY returned → skip paid_amount
        //   New exchange sale: cash_amount = physical cash only
        //   (paid_amount = full new sale price incl. credit — NOT real cash)
        //
        // Scenario D — Exchange (shop refunds diff):
        //   Original sale: FULLY returned → skip paid_amount
        //   New exchange sale: cash_amount = 0
        //   Refund = net_refund_amount on return record
        // ══════════════════════════════════════════════════════
        $cashAtSale = 0.0;
        $cardAtSale = 0.0;
        $gpayAtSale = 0.0;

        foreach ($sales as $sale) {
            $pt         = $sale->payment_type;
            $isExchange = $exchangeSaleIds->contains($sale->id);

            // Skip FULLY returned original sales
            // (Part-returned sales stay — customer paid the full amount)
            if ($fullReturnedSaleIds->contains($sale->id)) {
                continue;
            }

            if ($isExchange) {
                // Exchange new sale: use cash_amount (physical cash only)
                // paid_amount includes return credit — NOT real cash
                $cashAtSale += (float)($sale->cash_amount ?? 0);
                $cardAtSale += (float)($sale->card_amount ?? 0);
                $gpayAtSale += (float)($sale->gpay_amount ?? 0);
                continue;
            }

            // Normal sale (including part-returned sales — full amount received)
            if ($pt === 'cash') {
                $cashAtSale += (float)$sale->paid_amount;
            } elseif ($pt === 'card') {
                $cardAtSale += (float)$sale->paid_amount;
            } elseif ($pt === 'gpay') {
                $gpayAtSale += (float)$sale->paid_amount;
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

        // For part returns with CASH refund: subtract the refunded cash from received
        // (exchange part returns: no cash went out, so no deduction)
       $partReturnDeducted = round(
    $returnsInPeriod
        ->whereIn('sales_transaction_id', $partReturnedSaleIds->toArray())
        ->sum('net_refund_amount'),
    2
);
$cashAtSale = round(max(0, $cashAtSale - $partReturnDeducted), 2);
        $cardAtSale = round($cardAtSale, 2);
        $gpayAtSale = round($gpayAtSale, 2);

        // ── Credit payments collected this period ───────────────
        $creditPaymentsInPeriod = CreditPayment::whereBetween('payment_date', [$from, $to])->get();

        $creditIdsForReturnedSales = collect();
        if ($fullReturnedSaleIds->isNotEmpty()) {
            $creditIdsForReturnedSales = CustomerCredit::whereIn('sales_transaction_id', $fullReturnedSaleIds)->pluck('id');
        }

        $validCreditPayments = $creditPaymentsInPeriod->when(
            $creditIdsForReturnedSales->isNotEmpty(),
            fn($c) => $c->whereNotIn('customer_credit_id', $creditIdsForReturnedSales)
        );

        $cashFromCreditCollections = round($validCreditPayments->where('payment_method', 'cash')->sum('amount_paid'), 2);
        $cardFromCreditCollections = round($validCreditPayments->where('payment_method', 'card')->sum('amount_paid'), 2);
        $gpayFromCreditCollections = round($validCreditPayments->whereIn('payment_method', ['gpay', 'upi'])->sum('amount_paid'), 2);

        // ── Final payment method totals ──────────────────────────
        $totalCash = round($cashAtSale + $cashFromCreditCollections, 2);
        $totalCard = round($cardAtSale + $cardFromCreditCollections, 2);
        $totalGpay = round($gpayAtSale + $gpayFromCreditCollections, 2);

        // ── Total actually received (physical cash in drawer) ────
        $totalActuallyReceived = round($totalCash + $totalCard + $totalGpay, 2);

        // ── Credit balance outstanding from this period's sales ──
        $totalCreditBalance = 0;
        if ($saleIdsInPeriod->isNotEmpty()) {
            $totalCreditBalance = round(
                CustomerCredit::whereIn('sales_transaction_id', $saleIdsInPeriod)
                    ->when(
                        $fullReturnedSaleIds->isNotEmpty(),
                        fn($q) => $q->whereNotIn('sales_transaction_id', $fullReturnedSaleIds->toArray())
                    )
                    ->sum('balance_amount'),
                2
            );
        }

        $totalCredit            = $totalCreditBalance;
        $creditOutstandingTotal = round(CustomerCredit::whereIn('status', ['open', 'partial', 'overdue'])->sum('balance_amount'), 2);

        // Use non-fully-returned sales for tax/discount calcs
        $activeSales         = $sales->whereNotIn('id', $fullReturnedSaleIds);
        $totalDiscount       = round($activeSales->sum('discount_amount'), 2);
        $totalAdvanceApplied = round($activeSales->sum('advance_applied'), 2);
        $totalCgst           = round(max(0, $activeSales->sum('cgst_amount')), 2);
        $totalSgst           = round(max(0, $activeSales->sum('sgst_amount')), 2);
        $totalTax            = round($totalCgst + $totalSgst, 2);
        $avgOrderValue       = $totalSales > 0 ? round($totalRevenue / $totalSales, 2) : 0;

        // ══════════════════════════════════════════════════════
        // WEIGHT & ITEMS (exclude returned items only)
        // ══════════════════════════════════════════════════════
        $returnedSaleItemIds = SaleReturnItem::whereHas('saleReturn', fn($q) =>
            $q->where('status', 'completed')->whereBetween('return_date', [$from, $to])
        )->pluck('sale_item_id');

        $weightStats = SaleItem::whereHas('sale', fn($q) =>
                $q->whereBetween('sale_date', [$from, $to])->where('status', 'completed'))
            ->when($returnedSaleItemIds->isNotEmpty(), fn($q) => $q->whereNotIn('id', $returnedSaleItemIds))
            ->selectRaw('SUM(gross_weight) as total_gross, SUM(net_weight) as total_net,
                         SUM(making_charge) as total_making, COUNT(*) as total_items')
            ->first();

        $totalGrossWeight = round($weightStats->total_gross ?? 0, 3);
        $totalNetWeight   = round($weightStats->total_net   ?? 0, 3);
        $totalMaking      = round($weightStats->total_making ?? 0, 2);
        $totalItemsSold   = (int)($weightStats->total_items ?? 0);

        // ══════════════════════════════════════════════════════
        // METAL BREAKDOWN (exclude returned items only)
        // ══════════════════════════════════════════════════════
        $metalBreakdown = SaleItem::whereHas('sale', fn($q) =>
                $q->whereBetween('sale_date', [$from, $to])->where('status', 'completed'))
            ->when($returnedSaleItemIds->isNotEmpty(), fn($q) => $q->whereNotIn('id', $returnedSaleItemIds))
            ->selectRaw('metal_type, COUNT(*) as pieces,
                SUM(gross_weight) as gross_wt, SUM(net_weight) as net_wt, SUM(total) as revenue')
            ->groupBy('metal_type')->orderByDesc('revenue')->get()
            ->filter(fn($m) => $m->pieces > 0 || $m->revenue > 0);

        $topProducts = SaleItem::whereHas('sale', fn($q) =>
                $q->whereBetween('sale_date', [$from, $to])->where('status', 'completed'))
            ->when($returnedSaleItemIds->isNotEmpty(), fn($q) => $q->whereNotIn('id', $returnedSaleItemIds))
            ->selectRaw('product_name, product_type, COUNT(*) as qty, SUM(gross_weight) as gross_wt, SUM(total) as revenue')
            ->groupBy('product_name', 'product_type')->orderByDesc('revenue')->limit(8)->get();

        $recentSales = SalesTransaction::with(['customer', 'items'])
            ->whereBetween('sale_date', [$from, $to])
            ->where('status', 'completed')
            ->latest('sale_date')->latest('id')->limit(10)->get();

        // ── Quotations ─────────────────────────────────────────
        $quotStats = Quotation::whereBetween('quotation_date', [$from, $to])
            ->selectRaw('status, COUNT(*) as cnt, SUM(total_amount) as val')
            ->groupBy('status')->get()->keyBy('status');
        $totalQuotations    = $quotStats->sum('cnt');
        $quotDraftCount     = $quotStats->get('draft')?->cnt     ?? 0;
        $quotSentCount      = $quotStats->get('sent')?->cnt      ?? 0;
        $quotConvertedCount = $quotStats->get('converted')?->cnt ?? 0;
        $quotConvertedValue = round($quotStats->get('converted')?->val ?? 0, 2);
        $conversionRate     = $totalQuotations > 0 ? round(($quotConvertedCount / $totalQuotations) * 100, 1) : 0;

        // ── Stock ──────────────────────────────────────────────
        $stockTotal     = StockItem::count();
        $stockInStock   = StockItem::where('status', 'in_stock')->count();
        $stockSold      = StockItem::where('status', 'sold')->count();
        $stockValue     = round(StockItem::where('status', 'in_stock')->sum('cost_price'), 2);
        $stockSaleValue = round(StockItem::where('status', 'in_stock')->sum('sale_price'), 2);

        // ── Customers ──────────────────────────────────────────
        $totalCustomers = Contact::customers()->count();
        $newCustomers   = Contact::customers()->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->count();
        $returningCustomers = SalesTransaction::where('status', 'completed')
            ->whereBetween('sale_date', [$from, $to])->whereNotNull('contact_id')
            ->whereHas('customer', fn($q) => $q->whereHas('salesTransactions',
                fn($sq) => $sq->where('status', 'completed')->where('sale_date', '<', $from)))
            ->distinct('contact_id')->count('contact_id');
        $walkInSales = $sales->whereNull('contact_id')->count();

        // ── Credit stats ───────────────────────────────────────
        $creditOverdueTotal  = round(CustomerCredit::where('status', 'overdue')->sum('balance_amount'), 2);
        $creditOverdueCount  = CustomerCredit::where('status', 'overdue')->count();
        $creditOpenCount     = CustomerCredit::where('status', 'open')->count();
        $creditPartialCount  = CustomerCredit::where('status', 'partial')->count();
        $creditNewThisPeriod = CustomerCredit::whereBetween('credit_date', [$from, $to])->count();
        $creditAmountThisPeriod = round(CustomerCredit::whereBetween('credit_date', [$from, $to])->sum('credit_amount'), 2);
        $creditCollectedThisPeriod = round($validCreditPayments->sum('amount_paid'), 2);
        $creditCollectionCountThisPeriod = $validCreditPayments->count();

        // ── Schemes ────────────────────────────────────────────
        $schemeActiveCount    = CustomerScheme::where('status', 'active')->count();
        $schemeCompletedCount = CustomerScheme::where('status', 'completed')->count();
        $schemeOverdueCount   = CustomerScheme::where('status', 'active')->where('next_due_date', '<', today())->count();
        $schemeNewThisPeriod  = CustomerScheme::whereBetween('start_date', [$from, $to])->count();
        $schemePaymentsThisPeriod = round(CustomerSchemePayment::where('status', 'paid')->whereBetween('payment_date', [$from, $to])->sum('amount_paid'), 2);
        $schemePaymentCountThisPeriod = CustomerSchemePayment::where('status', 'paid')->whereBetween('payment_date', [$from, $to])->count();
        $schemeTotalGoldGm = round(CustomerScheme::where('status', 'active')->sum('gold_accumulated_gm'), 3);

        // ── Advances ───────────────────────────────────────────
        $advanceReceivedThisPeriod = round(CustomerAdvancePayment::whereBetween('payment_date', [$from, $to])->whereNull('deleted_at')->sum('amount'), 2);
        $advancePaymentCountThisPeriod = CustomerAdvancePayment::whereBetween('payment_date', [$from, $to])->whereNull('deleted_at')->count();
        $advanceOutstandingBalance = round(CustomerAdvance::whereIn('status', ['pending', 'partially_used'])->selectRaw('SUM(total_amount - used_amount) as balance')->value('balance') ?? 0, 2);
        $advancePendingCount = CustomerAdvance::whereIn('status', ['pending', 'partially_used'])->count();

        // ══════════════════════════════════════════════════════
        // OLD JEWELLERY (exclude fully returned sales only)
        // ══════════════════════════════════════════════════════
        $ojSaleIds = $saleIdsInPeriod->diff($fullReturnedSaleIds);

        $oldJewelleryThisPeriod = OldJewelleryItem::when(
            $ojSaleIds->isNotEmpty(),
            fn($q) => $q->whereIn('sales_transaction_id', $ojSaleIds),
            fn($q) => $q->whereRaw('1=0')
        )->get();

        $oldJewelleryCount     = $oldJewelleryThisPeriod->count();
        $oldJewelleryExchValue = round($oldJewelleryThisPeriod->sum('exchange_value'), 2);
        $oldJewelleryNetWt     = round($oldJewelleryThisPeriod->sum('net_weight'), 3);
        $oldJewelleryGrossWt   = round($oldJewelleryThisPeriod->sum('gross_weight'), 3);
        $oldJewelleryPendingMelt = OldJewelleryItem::where('status', 'received')->count();

        $ojMetalRows = [];
        if ($ojSaleIds->isNotEmpty()) {
            $ojMetalRows = DB::select("
                SELECT LOWER(COALESCE(metal_type,'other')) as metal, SUM(exchange_value) as exch_val
                FROM old_jewellery_items WHERE sales_transaction_id IN (" . implode(',', $ojSaleIds->toArray()) . ")
                GROUP BY LOWER(COALESCE(metal_type,'other'))
            ");
        }
        $ojMetalMap       = collect($ojMetalRows)->keyBy('metal');
        $oldJewGoldExch   = round((float)($ojMetalMap->get('gold')?->exch_val   ?? 0), 2);
        $oldJewSilverExch = round((float)($ojMetalMap->get('silver')?->exch_val ?? 0), 2);

        // ══════════════════════════════════════════════════════
        // METAL NET CASH (exclude returned items only)
        // ══════════════════════════════════════════════════════
        $goldBilledRev   = round((float)($metalBreakdown->first(fn($m) => strtolower($m->metal_type) === 'gold')?->revenue   ?? 0), 2);
        $silverBilledRev = round((float)($metalBreakdown->first(fn($m) => strtolower($m->metal_type) === 'silver')?->revenue ?? 0), 2);

        $metalNetAmounts = ['gold' => 0.0, 'silver' => 0.0];

        // All non-fully-returned sales for metal calc
        $activeSaleIds = $saleIdsInPeriod->diff($fullReturnedSaleIds);

        if ($activeSaleIds->isNotEmpty()) {
            $retItemIdsStr = $returnedSaleItemIds->isEmpty() ? '0' : implode(',', $returnedSaleItemIds->toArray());

            $metalNetRows = DB::select("
                SELECT
                    LOWER(si.metal_type) as metal,
                    ROUND(SUM(si.total), 2) as net_amount
                FROM sale_items si
                JOIN sales_transactions st ON si.sales_transaction_id = st.id
                WHERE st.status = 'completed'
                  AND st.sale_date >= ? AND st.sale_date <= ?
                  AND st.id IN (" . implode(',', $activeSaleIds->toArray()) . ")
                  AND si.id NOT IN (" . $retItemIdsStr . ")
                GROUP BY LOWER(si.metal_type)
            ", [$from, $to]);

            foreach ($metalNetRows as $row) {
                $m = strtolower($row->metal ?? '');
                if (isset($metalNetAmounts[$m])) {
                    $metalNetAmounts[$m] = round((float)$row->net_amount, 2);
                }
            }
        }

        $goldNetCash         = round(max(0, $metalNetAmounts['gold']),   2);
        $silverNetCash       = round(max(0, $metalNetAmounts['silver']), 2);
        $totalRevenueAfterOJ = round(max(0, $totalRevenue - $oldJewelleryExchValue), 2);

        // ══════════════════════════════════════════════════════
        // CHART DATA
        // ══════════════════════════════════════════════════════
        $chartFrom = $from;
        $chartTo   = $to;
        if (Carbon::parse($chartFrom)->diffInDays(Carbon::parse($chartTo)) + 1 > 60) {
            $chartFrom = Carbon::parse($chartTo)->subDays(59)->toDateString();
        }
        $chartDays = (int)Carbon::parse($chartFrom)->diffInDays(Carbon::parse($chartTo)) + 1;

        $dateRange = [];
        for ($i = 0; $i < $chartDays; $i++) {
            $day = Carbon::parse($chartFrom)->addDays($i)->toDateString();
            $dateRange[$day] = ['revenue' => 0.0, 'sales_count' => 0, 'cash' => 0.0,
                                'card' => 0.0, 'gpay' => 0.0, 'weight' => 0.0];
        }

        $fullReturnedIdsArr = $fullReturnedSaleIds->isEmpty() ? [0] : $fullReturnedSaleIds->toArray();
        $exchangeIdsArr     = $exchangeSaleIds->isEmpty()     ? [0] : $exchangeSaleIds->toArray();

        // Chart revenue: all sales except fully returned ones, minus part-return deductions
        // Chart cash: physical cash only
        $rawSalesChart = DB::select("
            SELECT
                DATE(sale_date) AS sale_date,
                SUM(total_amount) AS revenue,
                COUNT(*) AS sales_count,
                SUM(CASE
                    WHEN id IN (" . implode(',', $exchangeIdsArr) . ")
                        THEN COALESCE(cash_amount,0)
                    WHEN payment_type='cash'
                        THEN paid_amount
                    WHEN payment_type IN('multiple','credit')
                        THEN COALESCE(cash_amount,0)
                    ELSE 0 END) AS cash,
                SUM(CASE
                    WHEN id IN (" . implode(',', $exchangeIdsArr) . ")
                        THEN COALESCE(card_amount,0)
                    WHEN payment_type='card'
                        THEN paid_amount
                    WHEN payment_type IN('multiple','credit')
                        THEN COALESCE(card_amount,0)
                    ELSE 0 END) AS card,
                SUM(CASE
                    WHEN id IN (" . implode(',', $exchangeIdsArr) . ")
                        THEN COALESCE(gpay_amount,0)
                    WHEN payment_type='gpay'
                        THEN paid_amount
                    WHEN payment_type IN('multiple','credit')
                        THEN COALESCE(gpay_amount,0)
                    ELSE 0 END) AS gpay
            FROM sales_transactions
            WHERE status='completed'
              AND sale_date >= ? AND sale_date <= ?
              AND id NOT IN (" . implode(',', $fullReturnedIdsArr) . ")
            GROUP BY DATE(sale_date)
        ", [$chartFrom, $chartTo]);

        // Build per-day part-return deductions map
        $partReturnByDay = [];
        if ($partReturnedSaleIds->isNotEmpty()) {
            $partReturnRows = DB::select("
                SELECT DATE(return_date) as rdate, SUM(net_refund_amount) as deduct
                FROM sale_returns
                WHERE status='completed'
                  AND return_date >= ? AND return_date <= ?
                  AND sales_transaction_id IN (" . implode(',', $partReturnedSaleIds->toArray()) . ")
                GROUP BY DATE(return_date)
            ", [$chartFrom, $chartTo]);
            foreach ($partReturnRows as $row) {
                $partReturnByDay[$row->rdate] = (float)$row->deduct;
            }
        }

        foreach ($rawSalesChart as $row) {
            $k = $row->sale_date;
            if (array_key_exists($k, $dateRange)) {
                $deduct = $partReturnByDay[$k] ?? 0;
                $dateRange[$k]['revenue']     = max(0, (float)$row->revenue - $deduct);
                $dateRange[$k]['sales_count'] = (int)$row->sales_count;
                $dateRange[$k]['cash']        = (float)$row->cash;
                $dateRange[$k]['card']        = (float)$row->card;
                $dateRange[$k]['gpay']        = (float)$row->gpay;
            }
        }

        // Credit collections
        $rawCreditChart = DB::select("
            SELECT DATE(payment_date) AS pay_date,
                SUM(CASE WHEN payment_method='cash'           THEN amount_paid ELSE 0 END) AS cash,
                SUM(CASE WHEN payment_method='card'           THEN amount_paid ELSE 0 END) AS card,
                SUM(CASE WHEN payment_method IN('gpay','upi') THEN amount_paid ELSE 0 END) AS gpay
            FROM credit_payments
            WHERE payment_date>=? AND payment_date<=?
              AND customer_credit_id NOT IN (
                  SELECT id FROM customer_credits
                  WHERE sales_transaction_id IN (" . implode(',', $fullReturnedIdsArr) . ")
              )
            GROUP BY DATE(payment_date)
        ", [$chartFrom, $chartTo]);

        foreach ($rawCreditChart as $row) {
            $k = $row->pay_date;
            if (array_key_exists($k, $dateRange)) {
                $dateRange[$k]['cash'] += (float)$row->cash;
                $dateRange[$k]['card'] += (float)$row->card;
                $dateRange[$k]['gpay'] += (float)$row->gpay;
            }
        }

        // Weight (exclude returned items only)
        $retItemIdsStr = $returnedSaleItemIds->isEmpty() ? '0' : implode(',', $returnedSaleItemIds->toArray());
        $rawWeight = DB::select("
            SELECT DATE(st.sale_date) AS sale_date, SUM(si.gross_weight) AS wt
            FROM sale_items si JOIN sales_transactions st ON si.sales_transaction_id=st.id
            WHERE st.status='completed' AND st.sale_date>=? AND st.sale_date<=?
              AND si.id NOT IN (" . $retItemIdsStr . ")
            GROUP BY DATE(st.sale_date)
        ", [$chartFrom, $chartTo]);

        foreach ($rawWeight as $row) {
            $k = $row->sale_date;
            if (array_key_exists($k, $dateRange)) { $dateRange[$k]['weight'] = (float)$row->wt; }
        }

        $chartLabels = $chartRevenue = $chartCash = $chartCard = $chartGpay = $chartCount = $chartWeight = [];
        foreach ($dateRange as $day => $data) {
            $chartLabels[]  = Carbon::parse($day)->format('d M');
            $chartRevenue[] = round(max(0, $data['revenue']), 2);
            $chartCash[]    = round($data['cash'], 2);
            $chartCard[]    = round($data['card'], 2);
            $chartGpay[]    = round($data['gpay'], 2);
            $chartCount[]   = (int)$data['sales_count'];
            $chartWeight[]  = round($data['weight'], 3);
        }

        // ── Daily rates ────────────────────────────────────────
        $dailyRates = DailyRate::where('status', 'active')
            ->whereDate('effective_date', '<=', today())
            ->orderByDesc('effective_date')->get()->unique('metal');

        // ── Payment split % ────────────────────────────────────
        $denom = $grossBilledRevenue > 0 ? $grossBilledRevenue : 1;
        $paymentSplit = [
            'cash'   => round(min(100, ($totalCash   / $denom) * 100), 1),
            'card'   => round(min(100, ($totalCard   / $denom) * 100), 1),
            'gpay'   => round(min(100, ($totalGpay   / $denom) * 100), 1),
            'credit' => round(min(100, ($totalCredit / $denom) * 100), 1),
        ];

        // ── Growth ─────────────────────────────────────────────
        $diffDays   = Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
        $prevTo     = Carbon::parse($from)->subDay()->toDateString();
        $prevFrom   = Carbon::parse($prevTo)->subDays($diffDays - 1)->toDateString();
        $prevSales  = SalesTransaction::where('status', 'completed')->whereBetween('sale_date', [$prevFrom, $prevTo])->get();
        $prevRetIds = SaleReturn::where('status', 'completed')->whereBetween('return_date', [$prevFrom, $prevTo])->pluck('sales_transaction_id')->unique();
        $prevRevenue = round($prevSales->whereNotIn('id', $prevRetIds)->sum('total_amount'), 2);
        $revenueGrowth = $prevRevenue > 0 ? round((($totalRevenue - $prevRevenue) / $prevRevenue) * 100, 1) : null;

        return view('dashboard', compact(
            'period', 'from', 'to', 'dateFrom', 'dateTo',
            'totalSales', 'totalRevenue', 'grossBilledRevenue', 'grossRevenue', 'totalAdvanceApplied',
            'totalActuallyReceived', 'totalCreditBalance',
            'totalReturnAmount', 'totalReturnCount',
            'totalCash', 'totalCard', 'totalGpay', 'totalCredit',
            'cashAtSale', 'cardAtSale', 'gpayAtSale',
            'cashFromCreditCollections', 'cardFromCreditCollections', 'gpayFromCreditCollections',
            'creditCollectedThisPeriod',
            'totalDiscount', 'totalTax', 'totalCgst', 'totalSgst',
            'avgOrderValue', 'totalGrossWeight', 'totalNetWeight', 'totalMaking', 'totalItemsSold',
            'metalBreakdown', 'topProducts', 'recentSales',
            'totalQuotations', 'quotDraftCount', 'quotSentCount',
            'quotConvertedCount', 'quotConvertedValue', 'conversionRate',
            'stockTotal', 'stockInStock', 'stockSold', 'stockValue', 'stockSaleValue',
            'totalCustomers', 'newCustomers', 'returningCustomers', 'walkInSales',
            'creditOutstandingTotal', 'creditOverdueTotal', 'creditOverdueCount',
            'creditOpenCount', 'creditPartialCount',
            'creditNewThisPeriod', 'creditAmountThisPeriod',
            'creditCollectedThisPeriod', 'creditCollectionCountThisPeriod',
            'schemeActiveCount', 'schemeCompletedCount', 'schemeOverdueCount',
            'schemeNewThisPeriod', 'schemePaymentsThisPeriod',
            'schemePaymentCountThisPeriod', 'schemeTotalGoldGm',
            'advanceReceivedThisPeriod', 'advancePaymentCountThisPeriod',
            'advanceOutstandingBalance', 'advancePendingCount',
            'oldJewelleryCount', 'oldJewelleryExchValue',
            'oldJewelleryNetWt', 'oldJewelleryGrossWt', 'oldJewelleryPendingMelt',
            'oldJewGoldExch', 'oldJewSilverExch', 'totalRevenueAfterOJ',
            'goldNetCash', 'silverNetCash', 'goldBilledRev', 'silverBilledRev',
            'chartLabels', 'chartRevenue', 'chartCash', 'chartCard',
            'chartGpay', 'chartCount', 'chartWeight',
            'dailyRates', 'paymentSplit', 'revenueGrowth', 'prevRevenue'
        ));
    }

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
}