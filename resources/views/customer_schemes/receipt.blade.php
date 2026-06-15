{{-- resources/views/customer_schemes/receipt.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt — {{ $enrollment->enrollment_no }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 9pt;
    color: #000;
    background: #fff;
    line-height: 1.4;
}

/* ── Letterhead spacers ── */
.lh-top    { display:none; }
.lh-bottom { display:none; }

/* ── SCREEN ── */
@media screen {
    html { background:#888; min-height:100vh; }
    body { max-width:210mm; margin:0 auto; background:#fff; box-shadow:0 0 40px rgba(0,0,0,.4); padding:8mm; margin-top:50px; }
    .print-bar { position:fixed;top:0;left:0;right:0;display:flex;align-items:center;justify-content:center;gap:8px;padding:9px 20px;background:#222;z-index:100; }
    .btn-print { background:#000;color:#fff;border:none;padding:7px 22px;font-size:12px;font-weight:700;border-radius:3px;cursor:pointer;letter-spacing:.5px; }
    .btn-back  { background:transparent;color:rgba(255,255,255,.7);border:1px solid rgba(255,255,255,.3);padding:7px 14px;font-size:11px;border-radius:3px;cursor:pointer;text-decoration:none; }
}

/* ── PRINT ── */
@media print {
    .print-bar { display:none !important; }
    .lh-top    { display:block !important; height:45mm; width:100%; }
    .lh-bottom { display:block !important; height:50mm; width:100%; }
    @page { size:A4; margin:5mm 8mm; }
    tr { page-break-inside:avoid; }
}

/* ══════════════════════════════════════════
   LAYOUT — mirrors quotation print exactly
══════════════════════════════════════════ */

/* ── Customer + Meta top row ── */
.top-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border: 1px solid #000;
    margin-bottom: 0;
}
.cust-block {
    padding: 6px 10px;
    border-right: 1px solid #000;
    font-size: 9pt;
}
.cust-block .cust-head {
    font-size: 8pt; font-weight: 700; text-transform: uppercase;
    letter-spacing: .5px; margin-bottom: 3px; color: #333;
}
.cust-block .cust-name {
    font-size: 11pt; font-weight: 900; margin-bottom: 2px;
}
.cust-block .cust-line {
    font-size: 8.5pt; line-height: 1.7; color: #222;
}
.bill-meta { padding: 6px 10px; font-size: 9pt; }
.bm-row {
    display: flex; justify-content: space-between;
    padding: 2px 0; border-bottom: .5px dotted #bbb;
    font-size: 8.5pt;
}
.bm-row:last-child { border-bottom: none; }
.bm-lbl { color: #333; font-size: 8pt; }
.bm-val { font-weight: 700; text-align: right; }

/* ── Section title bar ── */
.sec-bar {
    text-align: center;
    font-size: 9pt; font-weight: 900;
    letter-spacing: 3px; text-transform: uppercase;
    border: 1px solid #000; border-top: none;
    padding: 3px;
}

/* ── Tables ── */
.items-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #000;
    border-top: none;
    font-size: 8.5pt;
}
.items-table th {
    background: #fff;
    border: 1px solid #000;
    padding: 4px 5px;
    font-size: 8pt; font-weight: 900;
    text-align: center;
    text-transform: uppercase;
    letter-spacing: .3px;
}
.items-table th.tl { text-align: left; }
.items-table td {
    border: 1px solid #bbb;
    padding: 4px 5px;
    vertical-align: middle;
    text-align: center;
    font-size: 8.5pt;
}
.items-table td.tl { text-align: left; }
.items-table td.tr { text-align: right; font-weight: 700; }
.items-table tr.total-row td {
    font-weight: 900;
    border-top: 1.5px solid #000;
    border-bottom: 1.5px solid #000;
}
.item-name { font-size: 9pt; font-weight: 700; }
.item-sub  { font-size: 7.5pt; color: #444; line-height: 1.5; }

/* ── Totals section (right-aligned box) ── */
.totals-wrap {
    display: flex;
    justify-content: flex-end;
    border: 1px solid #000;
    border-top: none;
}
.totals-left  { flex: 1; }
.totals-right { width: 55%; border-left: 1px solid #000; }
.t-row {
    display: flex;
    justify-content: space-between;
    padding: 3px 10px;
    border-bottom: .5px solid #ddd;
    font-size: 8.5pt;
}
.t-row:last-child { border-bottom: none; }
.t-lbl { color: #333; }
.t-val { font-weight: 700; text-align: right; }

/* ── Grand total full-width row ── */
.grand-full {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border: 1px solid #000;
    border-top: none;
    padding: 5px 10px;
    font-size: 10.5pt;
    font-weight: 900;
}
.grand-full .g-val {
    font-size: 12pt;
    font-family: 'Courier New', monospace;
}

/* ── Words row ── */
.words-row {
    border: 1px solid #000;
    border-top: none;
    padding: 4px 10px;
    font-size: 8.5pt;
    font-style: italic;
}

/* ── Payment method row ── */
.pmeth-row {
    display: grid;
    grid-template-columns: 130px 1fr;
    border: 1px solid #000;
    border-top: none;
    font-size: 8.5pt;
}
.pmeth-lbl { padding: 4px 10px; font-weight: 700; border-right: 1px solid #000; }
.pmeth-val { padding: 4px 10px; }

/* ── Early closure row ── */
.closure-row {
    border: 1px solid #000;
    border-top: none;
    padding: 4px 10px;
    font-size: 8pt;
    color: #333;
}

/* ── Signature section ── */
.sig-section {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    border: 1px solid #000;
    border-top: none;
}
.sig-box {
    padding: 10px 10px 8px;
    border-right: 1px solid #000;
    font-size: 8pt;
    min-height: 70px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.sig-box:last-child { border-right: none; }
.sig-title { font-size: 8pt; font-weight: 900; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 4px; }
.sig-line  { border-top: 1px solid #000; margin: 30px 10px 4px; }
.sig-auth  { font-size: 7.5pt; font-weight: 700; text-align: center; text-transform: uppercase; letter-spacing: .3px; }
.terms-text { font-size: 7.5pt; color: #444; line-height: 1.8; }
.sig-bank  { font-size: 7.5pt; line-height: 1.8; color: #333; }

/* ── Status tag ── */
.status-tag {
    display: inline-block;
    font-size: 7pt; font-weight: 900;
    letter-spacing: 1px;
    border: 1px solid #000;
    padding: 1px 6px;
}
</style>
</head>
<body>

{{-- ── TOOLBAR ── --}}
<div class="print-bar">
    <button class="btn-print" onclick="window.print()">🖨 &nbsp;Print Receipt</button>
    <a class="btn-back" href="{{ route('customer_schemes.show', $enrollment) }}">← Back</a>
    <a class="btn-back" href="{{ route('customer_schemes.index') }}">⊞ All</a>
</div>

{{-- TOP GAP for letterhead header --}}
<div class="lh-top"></div>

@php
    $biz = \App\Models\BusinessSetting::getInstance();
    $sym = $biz->currency_symbol ?? '₹';

    $regularPaid = $enrollment->payments->where('installment_no','<=',$enrollment->duration_months)->count();
    $regularAmt  = $enrollment->payments->where('installment_no','<=',$enrollment->duration_months)->sum('amount_paid');
    $bonusAmt    = $enrollment->installment_amount * $enrollment->bonus_months;
    $grandTotal  = $regularAmt + $bonusAmt;

    // Single payment mode
    $isSingle = isset($singlePayment) && $singlePayment;
    $amtW = $isSingle ? (int)$singlePayment->amount_paid : (int)$grandTotal;

    // Amount in words
    $oo=['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten',
         'Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
    $tt=['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
    $nw=null;
    $nw=function(int $n)use(&$nw,$oo,$tt):string{
        if($n<=0)return'Zero';
        if($n<20)return $oo[$n];
        if($n<100)return $tt[(int)($n/10)].($n%10?' '.$oo[$n%10]:'');
        if($n<1000)return $oo[(int)($n/100)].' Hundred'.($n%100?' '.$nw($n%100):'');
        if($n<100000)return $nw((int)($n/1000)).' Thousand'.($n%1000?' '.$nw($n%1000):'');
        if($n<10000000)return $nw((int)($n/100000)).' Lakh'.($n%100000?' '.$nw($n%100000):'');
        return $nw((int)($n/10000000)).' Crore'.($n%10000000?' '.$nw($n%10000000):'');
    };
    $words = 'Rupees '.($amtW > 0 ? $nw($amtW).' Only' : 'Zero Only');
@endphp

{{-- ══ CUSTOMER + RECEIPT META ══ --}}
<div class="top-section">
    <div class="cust-block">
        <div class="cust-head">Customer Details :</div>
        <div class="cust-name">{{ $enrollment->customer->name }}</div>
        <div class="cust-line">
            @if($enrollment->customer->address ?? false){{ $enrollment->customer->address }}<br>@endif
            @if($enrollment->customer->phone){{ $enrollment->customer->phone }}<br>@endif
            @if($enrollment->customer->code)Code : {{ $enrollment->customer->code }}@endif
        </div>
    </div>
    <div class="bill-meta">
        @if($biz->gstin)
        <div class="bm-row"><span class="bm-lbl">GSTIN</span><span class="bm-val">{{ $biz->gstin }}</span></div>
        @endif
        <div class="bm-row"><span class="bm-lbl">ENROLLMENT NO</span><span class="bm-val">{{ $enrollment->enrollment_no }}</span></div>
        @if($isSingle)
        <div class="bm-row"><span class="bm-lbl">RECEIPT NO</span><span class="bm-val">{{ $singlePayment->receipt_no }}</span></div>
        <div class="bm-row"><span class="bm-lbl">PAYMENT DATE</span><span class="bm-val">{{ $singlePayment->payment_date->format($biz->date_format ?? 'd-M-Y') }}</span></div>
        @else
        <div class="bm-row"><span class="bm-lbl">RECEIPT DATE</span><span class="bm-val">{{ now()->format($biz->date_format ?? 'd-M-Y') }}</span></div>
        @if($enrollment->actual_end_date)
        <div class="bm-row"><span class="bm-lbl">COMPLETION DATE</span><span class="bm-val">{{ $enrollment->actual_end_date->format($biz->date_format ?? 'd-M-Y') }}</span></div>
        @endif
        @endif
        <div class="bm-row"><span class="bm-lbl">START DATE</span><span class="bm-val">{{ $enrollment->start_date->format($biz->date_format ?? 'd-M-Y') }}</span></div>
        <div class="bm-row">
            <span class="bm-lbl">STATUS</span>
            <span class="bm-val">
                @if($enrollment->status==='completed') ✓ Scheme Completed
                @elseif($enrollment->status==='closed_early') ⚡ Closed Early
                @else Active @endif
            </span>
        </div>
        <div class="bm-row"><span class="bm-lbl">PLACE OF SUPPLY</span><span class="bm-val">{{ strtoupper($biz->state ?? 'TAMILNADU (33)') }}</span></div>
    </div>
</div>

{{-- ══ SECTION TITLE ══ --}}
<div class="sec-bar">
    @if($isSingle) Gold Saving Scheme — Payment Receipt
    @else Gold Saving Scheme — Completion Receipt
    @endif
</div>

{{-- ══ SCHEME DETAILS TABLE ══ --}}
<table class="items-table">
    <thead>
        <tr>
            <th class="tl">Scheme Name</th>
            <th>Duration</th>
            <th>Bonus</th>
            <th>Payment Mode</th>
            <th>Installment</th>
            <th>Paid / Total</th>
            <th>Progress</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="tl">
                <div class="item-name">{{ strtoupper($enrollment->scheme->scheme_name) }}</div>
                <div class="item-sub">{{ $enrollment->scheme->scheme_code }}</div>
            </td>
            <td>{{ $enrollment->duration_months }} Months</td>
            <td>
                @if($enrollment->bonus_months > 0)
                    +{{ $enrollment->bonus_months }} (Free)
                @else —
                @endif
            </td>
            <td>{{ ucfirst($enrollment->payment_mode) }}</td>
            <td class="tr">{{ $sym }}{{ number_format($enrollment->installment_amount,2) }}</td>
            <td><b>{{ $regularPaid }}</b> / {{ $enrollment->duration_months }}</td>
            <td><b>{{ $enrollment->progress_percent }}%</b></td>
        </tr>
    </tbody>
</table>

{{-- ══ SINGLE PAYMENT: PAYMENT DETAIL TABLE ══ --}}
@if($isSingle)
<div class="sec-bar">Payment Detail</div>
<table class="items-table">
    <thead>
        <tr>
            <th>INST. NO</th>
            <th>RECEIPT NO</th>
            <th>PAYMENT DATE</th>
            <th>METHOD</th>
            <th>TYPE</th>
            <th>STATUS</th>
            <th>AMOUNT ({{ $sym }})</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $singlePayment->installment_no }}</td>
            <td><b>{{ $singlePayment->receipt_no }}</b></td>
            <td>{{ $singlePayment->payment_date->format($biz->date_format ?? 'd-M-Y') }}</td>
            <td>{{ ucfirst(str_replace('_',' ',$singlePayment->payment_method)) }}</td>
            <td>{{ $singlePayment->installment_no > $enrollment->duration_months ? 'Bonus (Free)' : 'Regular' }}</td>
            <td>{{ $singlePayment->is_late ? 'Late ('.$singlePayment->late_days.'d)' : 'On Time' }}</td>
            <td class="tr">{{ number_format($singlePayment->amount_paid,2) }}</td>
        </tr>
        <tr class="total-row">
            <td colspan="6" style="text-align:left;padding-left:8px;">Total</td>
            <td class="tr">{{ number_format($singlePayment->amount_paid,2) }}</td>
        </tr>
    </tbody>
</table>

{{-- Single payment totals --}}
@php
    $paidSoFar = $enrollment->payments
        ->where('installment_no','<=',$enrollment->duration_months)
        ->sortBy('installment_no')
        ->take($singlePayment->installment_no)
        ->sum('amount_paid');
    $remaining = max(0, ($enrollment->duration_months * $enrollment->installment_amount) - $paidSoFar);
@endphp
<div class="totals-wrap">
    <div class="totals-left"></div>
    <div class="totals-right">
        <div class="t-row">
            <span class="t-lbl">Amount Received (This Installment)</span>
            <span class="t-val">{{ number_format($singlePayment->amount_paid,2) }}</span>
        </div>
        <div class="t-row">
            <span class="t-lbl">Total Paid So Far</span>
            <span class="t-val">{{ number_format($paidSoFar,2) }}</span>
        </div>
        <div class="t-row">
            <span class="t-lbl">Balance Remaining</span>
            <span class="t-val">{{ number_format($remaining,2) }}</span>
        </div>
    </div>
</div>

{{-- ══ FULL SCHEME / COMPLETION TOTALS ══ --}}
@else
<div class="totals-wrap">
    <div class="totals-left"></div>
    <div class="totals-right">
        <div class="t-row">
            <span class="t-lbl">Regular Installments ({{ $regularPaid }} × {{ $sym }}{{ number_format($enrollment->installment_amount,2) }})</span>
            <span class="t-val">{{ number_format($regularAmt,2) }}</span>
        </div>
        @if($enrollment->bonus_months > 0)
        <div class="t-row">
            <span class="t-lbl">Bonus by Store ({{ $enrollment->bonus_months }} month(s) — Free)</span>
            <span class="t-val">+ {{ number_format($bonusAmt,2) }}</span>
        </div>
        @endif
        <div class="t-row">
            <span class="t-lbl">Total Scheme Value {{ $sym }}</span>
            <span class="t-val">{{ number_format($grandTotal,2) }}</span>
        </div>
    </div>
</div>
@endif

{{-- ══ GRAND TOTAL ══ --}}
<div class="grand-full">
    @if($isSingle)
    <span>AMOUNT RECEIVED &nbsp; {{ $sym }}</span>
    @else
    <span>TOTAL SCHEME VALUE &nbsp; {{ $sym }}</span>
    @endif
    <span class="g-val">{{ number_format($amtW,2) }}</span>
</div>

{{-- ══ AMOUNT IN WORDS ══ --}}
<div class="words-row">( {{ $words }} )</div>

{{-- ══ PAYMENT METHOD ══ --}}
<div class="pmeth-row">
    <div class="pmeth-lbl">Payment Method :</div>
    <div class="pmeth-val">
        @if($isSingle)
            {{ ucfirst(str_replace('_',' ',$singlePayment->payment_method)) }}
            @if($singlePayment->reference_no) &nbsp;|&nbsp; Ref: {{ $singlePayment->reference_no }} @endif
        @else
            @php
                echo $enrollment->payments
                    ->where('installment_no','<=',$enrollment->duration_months)
                    ->groupBy('payment_method')
                    ->map(fn($g,$k)=>ucfirst(str_replace('_',' ',$k)).' ('.$g->count().' payment'.($g->count()>1?'s':'').')')
                    ->implode(' &nbsp;|&nbsp; ') ?: '—';
            @endphp
        @endif
    </div>
</div>

{{-- ══ EARLY CLOSURE INFO (if applicable) ══ --}}
@if($enrollment->status === 'closed_early')
<div class="closure-row">
    <b>Early Closure —</b>
    Date: {{ $enrollment->actual_end_date?->format($biz->date_format ?? 'd-M-Y') ?? '—' }} &nbsp;|&nbsp;
    Penalty: {{ $sym }}{{ number_format($enrollment->penalty_amount,2) }}
    @if($enrollment->closure_reason) &nbsp;|&nbsp; Reason: {{ $enrollment->closure_reason }} @endif
</div>
@endif

{{-- ══ SIGNATURES ══ --}}
<div class="sig-section">
    <div class="sig-box">
        <div class="sig-title">Salesman Signature</div>
        <div class="terms-text">
            1. Price including of Hallmark Charges ₹35/pcs.<br>
            2. Customer Can Get The Purity of Hallmark Jewellery Verified From any BIS Recognised A &amp; H Centre.
        </div>
    </div>
    <div class="sig-box">
        <div class="sig-title">Customer Signature</div>
        <div class="sig-line"></div>
        <div class="sig-auth">Authorised Signatory</div>
    </div>
    <div class="sig-box">
        <div class="sig-title">For {{ $biz->business_name ?? 'MSK Thanga Maligai' }}</div>
        <div class="sig-bank">
            @if($biz->bank_name ?? false)Bank Details : {{ $biz->bank_name }}<br>@endif
            @if($biz->bank_branch ?? false)Branch: {{ $biz->bank_branch }}<br>@endif
            @if($biz->bank_account_no ?? false)A/C NO: {{ $biz->bank_account_no }}<br>@endif
            @if($biz->bank_ifsc ?? false)IFSC: {{ $biz->bank_ifsc }}@endif
        </div>
        <div class="sig-line"></div>
        <div class="sig-auth">Authorised Signatory</div>
    </div>
</div>

{{-- BOTTOM GAP for letterhead footer --}}
<div class="lh-bottom"></div>

</body>
</html>