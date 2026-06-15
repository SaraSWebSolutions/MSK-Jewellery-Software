{{-- resources/views/sales/invoice.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice — {{ $sale->invoice_no }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 8pt;
    color: #000;
    background: #fff;
    line-height: 1.25;
}

/* ── Screen preview ── */
@media screen {
    html { background:#888; min-height:100vh; }
    body { max-width:210mm; margin:0 auto; background:#fff;
           box-shadow:0 0 40px rgba(0,0,0,.4); padding:5mm; margin-top:50px; }
    .print-bar { position:fixed;top:0;left:0;right:0;display:flex;align-items:center;
                 justify-content:center;gap:8px;padding:9px 20px;background:#222;z-index:100; }
    .btn-print { background:#000;color:#fff;border:none;padding:7px 22px;font-size:12px;
                 font-weight:700;border-radius:3px;cursor:pointer;letter-spacing:.5px; }
    .btn-back  { background:transparent;color:rgba(255,255,255,.7);
                 border:1px solid rgba(255,255,255,.3);padding:7px 14px;font-size:11px;
                 border-radius:3px;cursor:pointer;text-decoration:none; }
}

/* ── Print: margins leave space for pre-printed letterhead header/footer ── */
@media print {
    .print-bar { display:none !important; }
    @page { size:A4; margin:48mm 8mm 50mm 8mm; }
    body { font-size: 7.5pt; }
    tr { page-break-inside: avoid; }
    
    .sig-section {
    position: absolute;
    bottom: 0px;
    left: 0;
    width: 100%;
}
.top-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-bottom: 1.5px solid #000;
    padding-bottom: 3px;
    margin-top:175px;
    margin-bottom: 2px;
}
.invoice-container{
    padding:10px;
}
}
.sig-box-center {
    text-align: center;
    width: 100%;
}

.sig-box-center .sig-bank {
    display: inline-block;
    text-align: left;
}
.invoice-container{
    padding:10px;
}
/* ════ HEADER ════ */
.top-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-bottom: 1.5px solid #000;
    padding-bottom: 3px;
    margin-bottom: 2px;
}
.cust-block { padding-right: 6px; }
.cust-block .cust-head { font-size:7pt; font-weight:900; text-transform:uppercase; color:#555; }
.cust-block .cust-name { font-size:10pt; font-weight:900; }
.cust-block .cust-line { font-size:7.5pt; color:#222; line-height:1.4; }
.bill-meta { border-left:1px solid #ccc; padding-left:6px;font-weight:bold; }
.bm-row { display:flex; justify-content:space-between; font-size:7.5pt; padding:0.5px 0; }
.bm-lbl { color:#000; font-weight:700; }
.bm-val { font-weight:800; }
.bm-val.red { color:#cc0000; }
.bm-val.badge { font-size:6.5pt; background:#fff3cd; color:#856404; padding:1px 3px; border-radius:2px; }

/* ════ SECTION TITLE ════ */
.sec-bar {
    text-align:center; font-size:8pt; font-weight:900;
    letter-spacing:2px; text-transform:uppercase;
    border-top:1px solid #000; border-bottom:1px solid #000;
    padding:2px 0; margin:3px 0 0;
}
.sec-divider {
    text-align:center; font-size:7.5pt; font-weight:900;
    letter-spacing:1.5px; text-transform:uppercase;
    border-top:1px solid #aaa; border-bottom:1px solid #aaa;
    padding:1.5px 0; margin:3px 0 0;
}

/* ════ ITEMS TABLE — NO cell borders, only header/footer lines ════ */
.items-table {
    width:100%; border-collapse:collapse; font-size:7.5pt; margin-top:0;
}
.items-table thead tr { border-bottom:1px solid #000; }
.items-table th {
    font-size:7pt; font-weight:900; text-transform:uppercase;
    padding:2px 3px; text-align:center; background:#fff; white-space:nowrap;
}
.items-table th.tl { text-align:left; }
.items-table td {
    padding:2px 3px; text-align:center;
    font-size:7.5pt; vertical-align:middle; border:none;
    font-weight:900;
}
.items-table td.tl { text-align:left; }
.items-table td.tr { text-align:right; font-weight:900; }
.items-table tbody tr { border-bottom:0.3px solid #e8e8e8; }
.items-table tfoot tr { border-top:1px solid #000; border-bottom:1px solid #000; }
.items-table tfoot td { font-weight:900; padding:2px 3px; }
.prod-name { font-size:8pt; font-weight:700; }
.prod-sub  { font-size:6.5pt; color:#555; }
.huid-txt  {  font-size:6pt; color:#000; font-weight:900;}
.nil       { color:#bbb; }
.tag-badge { font-family:monospace; font-size:6pt; color:#666; }

/* ════ TOTALS ════ */
.totals-wrap { display:flex; justify-content:flex-end; margin-top:1px; }
.totals-right { width:52%; }
.t-row {
    display:flex; justify-content:space-between;
    padding:1.5px 0; font-size:7.5pt;
    border-bottom:0.3px solid #ddd;
}
.t-row:last-child { border-bottom:none; }
.t-lbl { color:#000;font-weight:900; }
.t-val { font-weight:700; }
.t-row.red-row    .t-val { color:#cc0000; }
.t-row.adv-row    .t-val { color:#5b21b6; }
.t-row.scheme-row .t-val { color:#065f46; }
.t-row.settled    .t-lbl,
.t-row.settled    .t-val { color:#065f46; }
.t-row.refund-row .t-val { color:#dc2626; }
.t-row.bold-row   .t-lbl,
.t-row.bold-row   .t-val { font-weight:900; font-size:8.5pt; }

/* ════ GRAND TOTAL ════ */
.grand-full {
    display:flex; justify-content:space-between; align-items:center;
    border-top:1.5px solid #000; border-bottom:1.5px solid #000;
    padding:3px 0; margin-top:3px;
    font-size:10pt; font-weight:900;
}
.grand-full .g-val { font-family:'Courier New',monospace; font-size:11pt; }

/* ════ PAYMENT ════ */
.pay-ref-bar { font-size:7pt; color:#000; font-weight:900;  margin-top:2px; }
.pay-row {
    display:flex; justify-content:space-between;
    padding:1.5px 0; font-size:9pt; font-weight:900;
    border-bottom:0.3px solid #ddd;
}
.pay-row .pk { font-weight:900; }

.pay-row.credit-row .pk, .pay-row.credit-row .pv { color:#000; }
.pay-row.upi-row    .pk, .pay-row.upi-row    .pv { color:#065f46; }
.pay-row.refund-row .pk, .pay-row.refund-row .pv { color:#dc2626; }
.pay-row.settled-row .pk, .pay-row.settled-row .pv { color:#065f46; }
.words-row {
    font-size:7.5pt; color:#000; font-weight:900;
    padding:2px 0; border-top:0.5px solid #ccc; margin-top:1px;
}
.words-row.green { color:#155724; font-style:normal; font-weight:700; }

/* ════ SIGNATURE — 3 col, no outer box, just top line ════ */
.sig-section {
    display:grid; grid-template-columns:1fr 1fr 1fr;
    margin-top:8px;
      bottom: 100px;
    
    page-break-inside:avoid;
}
.sig-box {
    padding:4px 6px 4px;
    font-size:7pt; min-height:45px;
    display:flex; flex-direction:column;
   
}
.sig-box:last-child { border-right:none; }
.sig-title { font-size:7pt; font-weight:900; text-transform:uppercase; letter-spacing:.4px; margin-bottom:3px; }
.terms-text {
    font-size: 9px;
    color: #000;
    line-height: 1.5;
    text-align: justify;
}
.sig-bank {
    font-size: 9px;
    color: #000;
    line-height: 1.5;
    text-align: justify;
}
.sig-sign-line {
    margin-top:14px; padding-top:2px;
    border-top:0.5px solid #999;
    font-size:6pt; color:#888; text-align:center;
}
</style>
</head>
<body>

<div class="print-bar">
    <button class="btn-print" onclick="window.print()">🖨 &nbsp;Print Invoice</button>
    <a class="btn-back" href="{{ route('sales.show', $sale) }}">← Back to Sale</a>
    <a class="btn-back" href="{{ route('sales.index') }}">⊞ All Sales</a>
</div>

@php
    $goldRate = $silverRate = null;
    try {
        $goldRate   = \App\Models\DailyRate::where('status','active')->where('metal','gold')
                        ->whereDate('effective_date','<=',today())->orderBy('effective_date','desc')->first();
        $silverRate = \App\Models\DailyRate::where('status','active')->where('metal','silver')
                        ->whereDate('effective_date','<=',today())->orderBy('effective_date','desc')->first();
    } catch(\Exception $e) {}

    $salesItems  = $sale->items->filter(fn($i) => ($i->item_type ?? 'sale') === 'sale');
    $ojItems     = $sale->oldJewelleryItems ?? collect();
    $ojDeduction = $ojItems->count() > 0
        ? (float)$ojItems->sum('exchange_value')
        : (float)($sale->old_jewellery_exchange ?? 0);
    $hasOJ = $ojItems->count() > 0 || $ojDeduction > 0;

    $isExchangeSale = false; $originInvoiceNo = null; $linkedReturn = null;
    $returnedItems  = collect(); $notesStr = $sale->notes ?? '';
    if (str_contains($notesStr,'Exchange')||str_contains($notesStr,'exchange')||str_contains($notesStr,'RTN-')) {
        $isExchangeSale = true;
        preg_match('/RTN-[\w-]+/i',$notesStr,$mRtn);
        if (!empty($mRtn[0])) {
            try {
                $linkedReturn  = \App\Models\SaleReturn::with(['items','items.productMaster'])
                    ->where('return_no',trim($mRtn[0]))->first();
                $returnedItems = $linkedReturn?->items ?? collect();
            } catch(\Exception $e) {}
        }
        preg_match('/orig\s+(SALE-[\w-]+)/i',$notesStr,$mOrig);
        $originInvoiceNo = $mOrig[1] ?? null;
        if (!$linkedReturn && $ojDeduction > 0 && $originInvoiceNo) {
            try {
                $origSale = \App\Models\SalesTransaction::where('invoice_no',$originInvoiceNo)->first();
                if ($origSale) {
                    $linkedReturn  = \App\Models\SaleReturn::with(['items','items.productMaster'])
                        ->where('sales_transaction_id',$origSale->id)
                        ->where('refund_method','exchange')->latest()->first();
                    $returnedItems = $linkedReturn?->items ?? collect();
                }
            } catch(\Exception $e) {}
        }
    }

    $advanceApplied = (float)($sale->advance_applied ?? 0); $advanceVoucher = $sale->advance_voucher_no ?? null; $hasAdvance = $advanceApplied > 0;
    $schemeApplied  = (float)($sale->scheme_applied ?? 0);  $schemeEnrollmentNo = $sale->scheme_enrollment_no ?? null; $hasScheme = $schemeApplied > 0;
    $schemeName = null;
    if ($hasScheme && !empty($sale->scheme_id)) {
        try { $schemeName = \App\Models\CustomerScheme::find($sale->scheme_id)?->scheme_name ?? null; } catch(\Exception $e) {}
    }

    $creditRecord  = \App\Models\CustomerCredit::with('payments')->where('sales_transaction_id',$sale->id)->first();
    $isCreditSale  = $sale->payment_type === 'credit' || $creditRecord !== null;
    $creditNo      = $creditRecord?->credit_no ?? null;
    $creditBalance = $creditRecord ? (float)$creditRecord->balance_amount : 0;
    $creditDueDate = $creditRecord?->due_date ?? ($sale->credit_due_date ?? null);

    $computeRawLine = function($item) {
        if (!empty($item->line_total_excl_gst) && (float)$item->line_total_excl_gst > 0) return (float)$item->line_total_excl_gst;
        if (!empty($item->subtotal) && (float)$item->subtotal > 0) return (float)$item->subtotal;
        $storedTotal = (float)($item->total ?? 0); $cgstRate = (float)($item->cgst_rate ?? 1.5); $sgstRate = (float)($item->sgst_rate ?? 1.5);
        if ($storedTotal > 0 && ($cgstRate+$sgstRate) > 0) return round($storedTotal/(1+($cgstRate+$sgstRate)/100),2);
        $metalCost=(float)($item->metal_cost??0); $rate=(float)($item->daily_rate_used??0); $netWt=(float)($item->net_weight?:$item->gross_weight);
        $mcAmt=(float)($item->making_charge??0); $wastageAmt=(float)($item->wastage_amount??0);
        if ($wastageAmt==0 && ($item->wastage_weight??0)>0 && $rate>0) $wastageAmt=round(round((float)$item->wastage_weight,3)*$rate,2);
        return $metalCost>0 ? ($metalCost+$wastageAmt+$mcAmt) : ($rate*$netWt+$wastageAmt+$mcAmt);
    };

    $itemSubtotalSum = round($salesItems->sum($computeRawLine),2);
    $avgCgst = $salesItems->avg('cgst_rate') ?? 1.5;
    $avgSgst = $salesItems->avg('sgst_rate') ?? 1.5;
    $cgstAmt = round($itemSubtotalSum*$avgCgst/100,2);
    $sgstAmt = round($itemSubtotalSum*$avgSgst/100,2);
    $totalInclGst = round($itemSubtotalSum+$cgstAmt+$sgstAmt,2);
    $grandTotal   = (float)$sale->total_amount;
    $tGross = $salesItems->sum('gross_weight');
    $tNet   = $salesItems->sum(fn($x) => $x->net_weight ?: $x->gross_weight);

    $returnCredit=$exchangeRefundAmt=$exchangeCustomerPays=0;
    if ($isExchangeSale) {
        $returnCredit=(float)($linkedReturn?->net_refund_amount ?? $ojDeduction);
        $exchangeBal=$grandTotal-$returnCredit;
        if ($exchangeBal<-0.5) $exchangeRefundAmt=round(abs($exchangeBal),2);
        elseif ($exchangeBal>0.5) $exchangeCustomerPays=round($exchangeBal,2);
    }

    $cashAmt=(float)($sale->cash_amount??0); $cardAmt=(float)($sale->card_amount??0);
    $gpayAmt=(float)($sale->gpay_amount??0); $paidAmt=(float)($sale->paid_amount??0);
    $upfrontPaid=$cashAmt+$cardAmt+$gpayAmt;
    if ($upfrontPaid==0 && $paidAmt>0 && $isCreditSale) { $upfrontPaid=$paidAmt; $cashAmt=$paidAmt; }
    if ($upfrontPaid==0 && $creditBalance>0 && $creditBalance<$grandTotal) { $upfrontPaid=round($grandTotal-$creditBalance,2); $cashAmt=$upfrontPaid; }
    $displayCreditBalance = $creditBalance>0 ? $creditBalance : max(0,round($grandTotal-$upfrontPaid,2));

    if ($isExchangeSale) {
        if ($exchangeRefundAmt>0.5)        $amtForWords=$exchangeRefundAmt;
        elseif ($exchangeCustomerPays>0.5) $amtForWords=$paidAmt>0?$paidAmt:$exchangeCustomerPays;
        else                               $amtForWords=$grandTotal;
    } elseif ($isCreditSale) {
        $amtForWords=$displayCreditBalance>0?$displayCreditBalance:$grandTotal;
    } else { $amtForWords=$grandTotal; }

    // ── Round-off calculation ──
    // Compute the "exact" pre-rounding net payable for every sale type
    if ($hasOJ && !$isExchangeSale) {
        $grandTotalExact = $totalInclGst - $ojDeduction - $advanceApplied - $schemeApplied;
    } elseif ($hasAdvance || $hasScheme) {
        $grandTotalExact = $totalInclGst - $advanceApplied - $schemeApplied;
    } else {
        $grandTotalExact = $totalInclGst;
    }
    // $grandTotalRounded = round($grandTotalExact);
    // +0.02 means we rounded UP (customer pays more) → show green
    // -0.48 means we rounded DOWN (customer pays less) → show red
    // $roundOffAmt = round($grandTotalRounded - $grandTotalExact, 2);

     $grandTotalExact = round($itemSubtotalSum) + $cgstAmt + $sgstAmt;

$grandTotalRounded = round($grandTotalExact);

$roundOffAmt = round(
    $grandTotalRounded - $grandTotalExact,
    2
);

    // ── Round-off display values (all monetary except CGST/SGST) ──
    $itemSubtotalSumR     = round($itemSubtotalSum);
    $totalInclGstR        = round($totalInclGst);
    $grandTotalR          = round($grandTotal);
    $ojDeductionR         = round($ojDeduction);
    $advanceAppliedR      = round($advanceApplied);
    $schemeAppliedR       = round($schemeApplied);
    $returnCreditR        = round($returnCredit);
    $exchangeRefundAmtR   = round($exchangeRefundAmt);
    $exchangeCustomerPaysR= round($exchangeCustomerPays);
    $cashAmtR             = round($cashAmt);
    $cardAmtR             = round($cardAmt);
    $gpayAmtR             = round($gpayAmt);
    $paidAmtR             = round($paidAmt);
    $displayCreditBalanceR= round($displayCreditBalance);
    $upfrontPaidR         = round($upfrontPaid);

    $rupees=(int)floor($amtForWords); $paise=(int)round(($amtForWords-$rupees)*100);
    $ones_=['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
    $tens_=['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
    function inv_n2w($n,$o,$t){
        if($n==0)return '';if($n<20)return $o[$n].' ';
        if($n<100)return $t[(int)($n/10)].($n%10?' '.$o[$n%10]:'').' ';
        if($n<1000)return $o[(int)($n/100)].' Hundred '.inv_n2w($n%100,$o,$t);
        if($n<100000)return inv_n2w((int)($n/1000),$o,$t).'Thousand '.inv_n2w($n%1000,$o,$t);
        if($n<10000000)return inv_n2w((int)($n/100000),$o,$t).'Lakh '.inv_n2w($n%100000,$o,$t);
        return inv_n2w((int)($n/10000000),$o,$t).'Crore '.inv_n2w($n%10000000,$o,$t);
    }
    $words='Rupees '.trim(inv_n2w($rupees,$ones_,$tens_));
    if($paise>0) $words.=' and '.trim(inv_n2w($paise,$ones_,$tens_)).' Paise';
    $words.=' Only';
    $upiRef=$sale->upi_txn_id??$sale->split_upi_txn_id??null;
    $cardRef=$sale->card_txn_id??$sale->split_card_txn_id??null;
@endphp

<div class="invoice-container">
{{-- ══ 1. CUSTOMER + BILL META ══ --}}
<div class="top-section">
    <div class="cust-block">
        <div class="cust-head">Customer Details</div>
        <div class="cust-name">{{ $sale->customer ? 'Mr./Ms. '.$sale->customer->name : 'Walk-in Customer' }}</div>
        <div class="cust-line">
            @if($sale->customer?->address){{ $sale->customer->address }}<br>@endif
            @if($sale->customer?->city||$sale->customer?->state)
                {{ $sale->customer?->city }}@if($sale->customer?->state), {{ strtoupper($sale->customer->state) }}@endif<br>
            @endif
            @if($sale->customer?->phone){{ $sale->customer->phone }}<br>@endif
            @if($sale->kyc_pan)<span style="font-size:7pt;color:#555;">PAN: {{ $sale->kyc_pan }}</span>@endif
        </div>
    </div>
    <div class="bill-meta">
        <div class="bm-row"><span class="bm-lbl">GSTBILL NO</span><span class="bm-val">{{ $sale->invoice_no }}@if($isCreditSale)&nbsp;<span class="badge">CREDIT</span>@endif</span></div>
        <div class="bm-row"><span class="bm-lbl">BILL DATE</span><span class="bm-val">{{ $sale->sale_date->format('d-M-Y') }}</span></div>
        @if($isCreditSale && $creditNo)<div class="bm-row"><span class="bm-lbl">CREDIT REF NO</span><span class="bm-val red">{{ $creditNo }}</span></div>@endif
        @if($isCreditSale && $creditDueDate)<div class="bm-row"><span class="bm-lbl">DUE DATE</span><span class="bm-val red">{{ \Carbon\Carbon::parse($creditDueDate)->format('d-M-Y') }}</span></div>@endif
        @if($goldRate)<div class="bm-row"><span class="bm-lbl">GOLD RATE</span><span class="bm-val">{{ number_format($goldRate->rate,0) }}/{{ $goldRate->rate_per }}</span></div>@endif
        @if($silverRate)<div class="bm-row"><span class="bm-lbl">SILVER RATE</span><span class="bm-val">{{ number_format($silverRate->rate,0) }}/{{ $silverRate->rate_per }}</span></div>@endif
        <div class="bm-row"><span class="bm-lbl">PLACE OF SUPPLY</span><span class="bm-val">TAMILNADU (33)</span></div>
    </div>
</div>

{{-- ══ 2. TITLE ══ --}}
<div class="sec-bar">
    @if($isCreditSale)Credit Sales Bill{!! $creditNo?' &nbsp;&middot;&nbsp; '.$creditNo:'' !!}
    @elseif($isExchangeSale)Sales and Exchange Bill
    @elseif($hasOJ)Sales and Purchase Bill
    @else Sales Bill
    @endif
</div>

{{-- ══ 3. SALES ITEMS ══ --}}
<table class="items-table">
    <thead>
        <tr>
            <th style="width:20px;">S.NO</th>
            <th style="width:44px;">HSN</th>
            <th class="tl">DESCRIPTION</th>
            <th style="width:22px;">PCS</th>
            <th style="width:50px;">GRS.WT<br><span style="font-size:6pt;font-weight:400;">(GRAMS)</span></th>
            <th style="width:50px;">NET.WT<br><span style="font-size:6pt;font-weight:400;">(GRAMS)</span></th>
            <th style="width:48px;">RATE</th>
            <th style="width:28px;">MC</th>
            <th style="width:60px;text-align:right;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>
        @foreach($salesItems as $item)
        @php
            $netWt=(float)($item->net_weight?:$item->gross_weight);
            $metalCost=(float)($item->metal_cost??0); $mcAmt=(float)($item->making_charge??0);
            $rate=(float)($item->daily_rate_used??0);
            $wastageAmt=(float)($item->wastage_amount??0);
            if($wastageAmt==0&&($item->wastage_weight??0)>0&&$rate>0)
                $wastageAmt=round(round((float)$item->wastage_weight,3)*$rate,2);
            $storedLineTotal=(float)($item->total??0); $cgstR=(float)($item->cgst_rate??1.5); $sgstR=(float)($item->sgst_rate??1.5);
            if($storedLineTotal>0&&($cgstR+$sgstR)>0) $lineAmountExclGst=round($storedLineTotal/(1+($cgstR+$sgstR)/100),2);
            elseif(!empty($item->line_total_excl_gst)&&(float)$item->line_total_excl_gst>0) $lineAmountExclGst=(float)$item->line_total_excl_gst;
            elseif(!empty($item->subtotal)&&(float)$item->subtotal>0) $lineAmountExclGst=(float)$item->subtotal;
            elseif($metalCost>0) $lineAmountExclGst=round($metalCost+$wastageAmt+$mcAmt,2);
            else $lineAmountExclGst=round(($rate*$netWt)+$wastageAmt+$mcAmt,2);
        @endphp
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td style="font-size:7pt;">{{ $item->stockItem?->hsn_code ?? '711319' }}</td>
            <td class="tl">
                <div class="prod-name">{{ strtoupper($item->productMaster?->product_name ?? $item->product_name) }}</div>
      @if($item->metal_type)<div class="prod-sub">{{ strtoupper($item->metal_type??'') }}@if($item->purity && strtolower($item->metal_type) !== 'silver') &middot; {{ $item->purity }}@endif</div>@endif
                @if($item->huid_number)<div class="huid-txt">HUID: {{ $item->huid_number }}</div>@endif
            </td>
            <td>{{ $item->quantity??1 }}</td>
            <td style="font-weight:700;">{{ number_format($item->gross_weight,3) }}</td>
            <td>{{ number_format($netWt,3) }}</td>
            <td>@if($rate>0){{ number_format($rate,0) }}@else<span class="nil">—</span>@endif</td>
            <td>0</td>
            {{-- ROUNDED: item line amount --}}
            <td class="tr">{{ number_format(round($lineAmountExclGst),0) }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="3" class="tl">Total</td>
            <td>{{ $salesItems->sum('quantity')?:$salesItems->count() }}</td>
            <td style="font-weight:900;">{{ number_format($tGross,3) }}</td>
            <td>{{ number_format($tNet,3) }}</td>
            <td style="color:#888;">—</td>
            <td>0</td>
            {{-- ROUNDED: items subtotal footer --}}
            <td class="tr">{{ number_format($itemSubtotalSumR,0) }}</td>
        </tr>
    </tfoot>
</table>

{{-- ══ 4. GST TOTALS ══ --}}
<div class="totals-wrap">
    <div class="totals-right">
        @if(($sale->discount_amount??0)>0)
        <div class="t-row"><span class="t-lbl">Discount</span><span class="t-val">− ₹{{ number_format(round($sale->discount_amount),0) }}</span></div>
        @endif
        {{-- ROUNDED: sub total --}}
        <div class="t-row"><span class="t-lbl">Sub Total (Excl. GST)</span><span class="t-val">{{ number_format($itemSubtotalSumR,0) }}</span></div>
        {{-- KEEP 2 decimals: CGST and SGST --}}
        <div class="t-row"><span class="t-lbl">CGST @ {{ number_format($avgCgst,2) }}%</span><span class="t-val">{{ number_format($cgstAmt,2) }}</span></div>
        <div class="t-row"><span class="t-lbl">SGST @ {{ number_format($avgSgst,2) }}%</span><span class="t-val">{{ number_format($sgstAmt,2) }}</span></div>
        {{-- ROUNDED: total incl GST --}}
        <div class="t-row bold-row" style="border-top:1px solid #000;margin-top:1px;padding-top:2px;">
            <span class="t-lbl">Total Amount (Incl. GST)</span><span class="t-val">{{ number_format($totalInclGstR,0) }}</span>
        </div>
        {{-- ROUNDOFF: +/- paise difference between exact total and rounded total --}}
        @if(!$hasOJ && !$isExchangeSale && abs($roundOffAmt) > 0)
        <div class="t-row" style="border-bottom:none;">
            <span class="t-lbl" style="color:{{ $roundOffAmt > 0 ? '#065f46' : '#cc0000' }};">ROUND OFF</span>
            <span class="t-val" style="color:{{ $roundOffAmt > 0 ? '#065f46' : '#cc0000' }};">{{ $roundOffAmt > 0 ? '+' : '' }}{{ number_format($roundOffAmt,2) }}</span>
        </div>
        @endif
    </div>
</div>

{{-- ══ 5a. OLD JEWELLERY PURCHASE TABLE ══ --}}
@if($hasOJ && $ojItems->count()>0 && !$isExchangeSale)
<div class="sec-divider">Purchase - {{ optional($ojItems->first())->item_no }}</div>
<table class="items-table">
    <thead>
        <tr>
            <th style="width:28px;">S.NO</th>
            <th class="tl">DESCRIPTION</th>
            <th style="width:62px;">GRS.WT<br><span style="font-size:6pt;font-weight:400;">(GRAMS)</span></th>
            <th style="width:62px;">NET.WT<br><span style="font-size:6pt;font-weight:400;">(GRAMS)</span></th>
            <th style="width:60px;">RATE</th>
            <th style="width:70px;text-align:right;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>
        @foreach($ojItems as $oj)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td class="tl">
                <div class="prod-name">{{ strtoupper($oj->description?:ucfirst($oj->metal_type??'OLD GOLD')) }}</div>
            </td>
            <td style="font-weight:700;">{{ number_format($oj->gross_weight,3) }}</td>
            <td>{{ number_format($oj->net_weight??$oj->gross_weight,3) }}</td>
            <td>@if($oj->exchange_rate>0){{ number_format($oj->exchange_rate,0) }}@else<span class="nil">—</span>@endif</td>
            {{-- ROUNDED: OJ row amount --}}
            <td class="tr">{{ number_format(round($oj->exchange_value),0) }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="2" class="tl">Total</td>
            <td style="font-weight:900;">{{ number_format($ojItems->sum('gross_weight'),3) }}</td>
            <td>{{ number_format($ojItems->sum(fn($x)=>$x->net_weight??$x->gross_weight),3) }}</td>
            <td style="color:#888;">—</td>
            {{-- ROUNDED: OJ total --}}
            <td class="tr">{{ number_format($ojDeductionR,0) }}</td>
        </tr>
    </tfoot>
</table>
<div class="totals-wrap">
    <div class="totals-right">
        {{-- ROUNDED: OJ summary totals --}}
        <div class="t-row"><span class="t-lbl">Sales Amount</span><span class="t-val">{{ number_format($totalInclGstR,0) }}</span></div>
        <div class="t-row red-row"><span class="t-lbl">Purchase Amount (−)</span><span class="t-val">− {{ number_format($ojDeductionR,0) }}</span></div>
        @if($hasAdvance)<div class="t-row adv-row"><span class="t-lbl">Advance Adjusted{{ $advanceVoucher?' ('.$advanceVoucher.')':'' }}</span><span class="t-val">− {{ number_format($advanceAppliedR,0) }}</span></div>@endif
        @if($hasScheme)<div class="t-row scheme-row"><span class="t-lbl">Scheme Redemption{{ $schemeEnrollmentNo?' · '.$schemeEnrollmentNo:'' }}{{ $schemeName?' · '.$schemeName:'' }}</span><span class="t-val">− {{ number_format($schemeAppliedR,0) }}</span></div>@endif
        {{-- ROUNDOFF for OJ/purchase sales --}}
        @if(abs($roundOffAmt) > 0)
        <div class="t-row" style="border-bottom:none;">
            <span class="t-lbl" style="color:{{ $roundOffAmt > 0 ? '#065f46' : '#cc0000' }};">ROUND OFF</span>
            <span class="t-val" style="color:{{ $roundOffAmt > 0 ? '#065f46' : '#cc0000' }};">{{ $roundOffAmt > 0 ? '+' : '' }}{{ number_format($roundOffAmt,2) }}</span>
        </div>
        @endif
        <div class="t-row bold-row" style="border-top:1px solid #000;margin-top:1px;padding-top:2px;"><span class="t-lbl">Grand Total</span><span class="t-val">{{ number_format($grandTotalR,0) }}</span></div>
    </div>
</div>

@elseif($hasAdvance||$hasScheme)
<div class="totals-wrap">
    <div class="totals-right">
        <div class="t-row"><span class="t-lbl">Bill Amount</span><span class="t-val">{{ number_format($grandTotalR,0) }}</span></div>
        @if($hasAdvance)<div class="t-row adv-row"><span class="t-lbl">Advance Adjusted{{ $advanceVoucher?' ('.$advanceVoucher.')':'' }}</span><span class="t-val">− {{ number_format($advanceAppliedR,0) }}</span></div>@endif
        @if($hasScheme)<div class="t-row scheme-row"><span class="t-lbl">Scheme Redemption{{ $schemeEnrollmentNo?' · '.$schemeEnrollmentNo:'' }}{{ $schemeName?' · '.$schemeName:'' }}</span><span class="t-val">− {{ number_format($schemeAppliedR,0) }}</span></div>@endif
        <div class="t-row bold-row" style="border-top:1px solid #000;margin-top:1px;padding-top:2px;"><span class="t-lbl">Net Payable</span><span class="t-val">{{ number_format($grandTotalR,0) }}</span></div>
    </div>
</div>
@endif

{{-- ══ 5b. RETURNED ITEMS ══ --}}
@if($isExchangeSale && $returnedItems->count()>0)
<div class="sec-divider">Returned Items{{ $originInvoiceNo?' · Original: '.$originInvoiceNo:'' }}{{ $linkedReturn?' · '.$linkedReturn->return_no:'' }}</div>
<table class="items-table">
    <thead>
        <tr>
            <th style="width:28px;">S.NO</th>
            <th class="tl">DESCRIPTION</th>
            <th style="width:62px;">GRS.WT<br><span style="font-size:6pt;font-weight:400;">(GRAMS)</span></th>
            <th style="width:62px;">NET.WT<br><span style="font-size:6pt;font-weight:400;">(GRAMS)</span></th>
            <th style="width:52px;">RATE</th>
            <th style="width:70px;text-align:right;">RETURN VALUE</th>
        </tr>
    </thead>
    <tbody>
        @foreach($returnedItems as $ri)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td class="tl">
                <div class="prod-name">{{ strtoupper($ri->productMaster?->product_name??$ri->product_name) }}</div>
                @if($ri->purity||$ri->metal_type)<div class="prod-sub">{{ strtoupper($ri->metal_type??'') }}{{ $ri->purity?' · '.$ri->purity:'' }}</div>@endif
                @if($ri->huid_number)<div class="huid-txt">HUID: {{ $ri->huid_number }}</div>@endif
                <div class="prod-sub"><span class="tag-badge">Tag: {{ $ri->tag_no }}</span></div>
            </td>
            <td style="font-weight:700;">{{ number_format($ri->gross_weight??0,3) }}</td>
            <td>{{ number_format($ri->net_weight??$ri->gross_weight??0,3) }}</td>
            <td>@if(($ri->daily_rate_used??0)>0){{ number_format($ri->daily_rate_used,0) }}@else<span class="nil">—</span>@endif</td>
            {{-- ROUNDED: returned item value --}}
            <td class="tr" style="color:#dc2626;">{{ number_format(round($ri->total??0),0) }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="2" class="tl">Total Returned</td>
            <td style="font-weight:900;">{{ number_format($returnedItems->sum('gross_weight'),3) }}</td>
            <td>{{ number_format($returnedItems->sum(fn($x)=>$x->net_weight??$x->gross_weight),3) }}</td>
            <td style="color:#888;">—</td>
            {{-- ROUNDED: returned items total --}}
            <td class="tr" style="color:#dc2626;">{{ number_format(round($returnedItems->sum('total')),0) }}</td>
        </tr>
    </tfoot>
</table>
@php
    $totalReturnValue=(float)$returnedItems->sum('total');
    $restockingFee=(float)($linkedReturn?->restocking_fee??0);
@endphp
<div class="totals-wrap">
    <div class="totals-right">
        {{-- ROUNDED: exchange summary --}}
        <div class="t-row"><span class="t-lbl">New Purchase Amount</span><span class="t-val">{{ number_format($grandTotalR,0) }}</span></div>
        <div class="t-row"><span class="t-lbl">Return Value{{ $linkedReturn?' · '.$linkedReturn->return_no:'' }}</span><span class="t-val" style="color:#dc2626;">{{ number_format(round($totalReturnValue),0) }}</span></div>
        @if($restockingFee>0)<div class="t-row"><span class="t-lbl">Restocking Fee</span><span class="t-val" style="color:#c00;">+ {{ number_format(round($restockingFee),0) }}</span></div>@endif
        <div class="t-row red-row"><span class="t-lbl">Return Credit Adjusted</span><span class="t-val">− {{ number_format($returnCreditR,0) }}</span></div>
        @if($exchangeRefundAmt>0.5)
        <div class="t-row bold-row" style="border-top:1px solid #000;margin-top:1px;padding-top:2px;"><span class="t-lbl">Customer Pays</span><span class="t-val">0</span></div>
        @elseif($exchangeCustomerPays>0.5)
        <div class="t-row bold-row" style="border-top:1px solid #000;margin-top:1px;padding-top:2px;"><span class="t-lbl">Customer Pays</span><span class="t-val">{{ number_format($exchangeCustomerPaysR,0) }}</span></div>
        @else
        <div class="t-row settled bold-row" style="border-top:1px solid #000;margin-top:1px;padding-top:2px;"><span class="t-lbl">✓ Fully Settled</span><span class="t-val">0</span></div>
        @endif
    </div>
</div>
@endif

{{-- ══ 6. GRAND TOTAL ══ --}}
<div class="grand-full">
    <span>GRAND TOTAL &nbsp; ₹.</span>
    {{-- ROUNDED: grand total display --}}
    <span class="g-val">{{ number_format($grandTotalR,0) }}</span>
</div>

{{-- ══ 7. PAYMENT REF ══ --}}
@if($creditNo||$upiRef||$cardRef)
<div class="pay-ref-bar">
    {{ $creditNo?'[Ref: '.$creditNo.']':'' }}
    {{ $upiRef?'  [GPAY: '.$upiRef.']':'' }}
    {{ $cardRef?'  [Card: '.$cardRef.']':'' }}
</div>
@endif

{{-- ══ 8. PAYMENT ROWS ══ --}}
@if($isCreditSale)
    @if($gpayAmt>0)<div class="pay-row upi-row"><span class="pk">UPI / GPAY &nbsp; ₹.</span><span class="pv">{{ number_format($gpayAmtR,0) }}</span></div>@endif
    @if($cardAmt>0)<div class="pay-row"><span class="pk">CARD &nbsp; ₹.</span><span class="pv">{{ number_format($cardAmtR,0) }}</span></div>@endif
    @if($cashAmt>0)<div class="pay-row"><span class="pk">CASH RECD &nbsp; ₹.</span><span class="pv">{{ number_format($cashAmtR,0) }}</span></div>@endif
    @if($displayCreditBalance>0)
        <div class="pay-row credit-row"><span class="pk">CREDIT SALES &nbsp; ₹.</span><span class="pv">{{ number_format($displayCreditBalanceR,0) }}</span></div>
        <div class="words-row">Balance Due: ( {{ $words }} )</div>
    @elseif($upfrontPaid>0)
        <div class="words-row green">✓ Credit fully paid — No balance due</div>
    @else
        <div class="pay-row credit-row"><span class="pk">CREDIT SALES &nbsp; ₹.</span><span class="pv">{{ number_format($grandTotalR,0) }}</span></div>
        <div class="words-row">( {{ $words }} )</div>
    @endif

@elseif($isExchangeSale)
    @if($exchangeRefundAmt>0.5)
        @if($paidAmt>0)<div class="pay-row"><span class="pk">CASH RECD &nbsp; ₹.</span><span class="pv">{{ number_format($paidAmtR,0) }}</span></div>@endif
        <div class="pay-row refund-row"><span class="pk">💵 REFUND TO CUSTOMER &nbsp; ₹.</span><span class="pv">{{ number_format($exchangeRefundAmtR,0) }}</span></div>
        <div class="words-row">Refund: ( {{ $words }} )</div>
    @elseif($exchangeCustomerPays>0.5)
        @if($gpayAmt>0)<div class="pay-row upi-row"><span class="pk">UPI / GPAY &nbsp; ₹.</span><span class="pv">{{ number_format($gpayAmtR,0) }}</span></div>@endif
        @if($cardAmt>0)<div class="pay-row"><span class="pk">CARD &nbsp; ₹.</span><span class="pv">{{ number_format($cardAmtR,0) }}</span></div>@endif
        @if($cashAmt>0||($gpayAmt==0&&$cardAmt==0))<div class="pay-row"><span class="pk">CASH RECD &nbsp; ₹.</span><span class="pv">{{ number_format($cashAmt>0?$cashAmtR:$paidAmtR,0) }}</span></div>@endif
        <div class="words-row">( {{ $words }} )</div>
    @else
        <div class="pay-row settled-row"><span class="pk">✓ Fully Settled (Return Credit Applied)</span><span class="pv">₹0 Due</span></div>
        <div class="words-row green">✓ Fully settled — Return credit covers new purchase</div>
    @endif

@elseif($sale->payment_type==='multiple')
    @if($gpayAmt>0)<div class="pay-row upi-row"><span class="pk">UPI / GPAY &nbsp; ₹.</span><span class="pv">{{ number_format($gpayAmtR,0) }}</span></div>@endif
    @if($cardAmt>0)<div class="pay-row"><span class="pk">CARD &nbsp; ₹.</span><span class="pv">{{ number_format($cardAmtR,0) }}</span></div>@endif
    @if($cashAmt>0)<div class="pay-row"><span class="pk">CASH RECD &nbsp; ₹.</span><span class="pv">{{ number_format($cashAmtR,0) }}</span></div>@endif
    <div class="words-row">( {{ $words }} )</div>

@elseif($sale->payment_type==='gpay')
    <div class="pay-row upi-row"><span class="pk">UPI / GPAY &nbsp; ₹.</span><span class="pv">{{ number_format($paidAmtR,0) }}</span></div>
    <div class="words-row">( {{ $words }} )</div>

@elseif($sale->payment_type==='card')
    <div class="pay-row"><span class="pk">CARD &nbsp; ₹.</span><span class="pv">{{ number_format($paidAmtR,0) }}</span></div>
    <div class="words-row">( {{ $words }} )</div>

@else
    <div class="pay-row"><span class="pk">CASH RECD &nbsp; ₹.</span><span class="pv">{{ number_format($paidAmtR,0) }}</span></div>
    <div class="words-row">( {{ $words }} )</div>
@endif

{{-- ══ 9. SIGNATURES ══ --}}
<div class="sig-section">
    <div class="sig-box">
        <div class="sig-title">Salesman Signature</div>
        <div class="terms-text">
            1.Price including Hallmark Charges ₹35/pcs.<br>
            2.customer can get the purity of hallmark jewellery/ Artefacts verified from any of the BIS Recognised A&H centre
        </div>
    </div>
    <div class="sig-box">
        <div class="sig-title text-center" style="text-align:center;">Customer Signature</div>
    </div>
    <div class="sig-box">
        <div class="sig-box-center">
            <div class="sig-title">For MSK THANGA MALIGAI</div>
            <div class="sig-bank">
                Bank: BANK OF BARODA<br>
                Branch: RAMANATHAPURAM<br>
                A/C: 51690200000384<br>
                IFSC: BARB0RAMANA
            </div>
        </div>
    </div>
</div>
</div>
</body>
</html>