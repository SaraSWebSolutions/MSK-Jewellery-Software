<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Advance Receipt — {{ $advance->voucher_no }}</title>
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

/* ── Items table ── */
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
.items-table td.rate-note {
    text-align: center;
    font-size: 8.5pt; font-weight: 900;
    letter-spacing: 3px; color: #333;
    border: 1px solid #000;
}
.items-table tr.empty-row td { height: 18px; }
.items-table tr.total-row td {
    font-weight: 900;
    border-top: 1.5px solid #000;
    border-bottom: 1.5px solid #000;
}
.item-name { font-size: 9pt; font-weight: 700; }
.item-sub  { font-size: 7.5pt; color: #444; line-height: 1.5; }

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
.words-row .words-total {
    font-style: normal;
    font-weight: 700;
    font-size: 9pt;
    margin-top: 2px;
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
</style>
</head>
<body>

{{-- ── TOOLBAR ── --}}
<div class="print-bar">
    <button class="btn-print" onclick="window.print()">🖨 &nbsp;Print Receipt</button>
    <a class="btn-back" href="{{ url()->previous() }}">← Back</a>
    <a class="btn-back" href="{{ route('customer-advances.index') }}">⊞ All</a>
</div>

{{-- TOP GAP for letterhead header --}}
<div class="lh-top"></div>

@php
    $biz = \App\Models\BusinessSetting::getInstance();
    $sym = $biz->currency_symbol ?? '₹';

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
    $amtInt = (int) floor($payment->amount);
    $words  = 'Rupees ' . ($amtInt > 0 ? $nw($amtInt).' Only' : 'Zero Only');

    // Payment method label & color
    $methodLabels = [
        'cash'          => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'cheque'        => 'Cheque',
        'upi'           => 'UPI',
        'card'          => 'Card',
        'other'         => 'Other',
    ];
    $methodLabel = $methodLabels[$payment->payment_method] ?? ucfirst($payment->payment_method);

    // Gold / silver rates (optional)
    $goldRate = $silverRate = null;
    try {
        $goldRate   = \App\Models\DailyRate::where('status','active')->where('metal','gold')
                        ->whereDate('effective_date','<=',today())->orderBy('effective_date','desc')->first();
        $silverRate = \App\Models\DailyRate::where('status','active')->where('metal','silver')
                        ->whereDate('effective_date','<=',today())->orderBy('effective_date','desc')->first();
    } catch(\Exception $e) {}
@endphp

{{-- ══ CUSTOMER + BILL META ══ --}}
<div class="top-section">
    <div class="cust-block">
        <div class="cust-head">Customer Details :</div>
        <div class="cust-name">{{ $contact->name }}</div>
        <div class="cust-line">
            @if($contact->address ?? null){{ $contact->address }}<br>@endif
            @if($contact->city ?? null){{ $contact->city }}<br>@endif
            @if($contact->phone){{ $contact->phone }}@endif
        </div>
    </div>
    <div class="bill-meta">
        @if($biz->gstin)
        <div class="bm-row"><span class="bm-lbl">GSTIN</span><span class="bm-val">{{ $biz->gstin }}</span></div>
        @endif
        <div class="bm-row"><span class="bm-lbl">ADVANCE NO</span><span class="bm-val">{{ $advance->voucher_no }}</span></div>
        <div class="bm-row"><span class="bm-lbl">BILL DATE</span><span class="bm-val">{{ $payment->payment_date->format($biz->date_format ?? 'd-M-Y') }}</span></div>
        @if($goldRate)
        <div class="bm-row"><span class="bm-lbl">GOLD RATE</span><span class="bm-val">{{ number_format($goldRate->rate,0) }}/{{ $goldRate->rate_per }}</span></div>
        @endif
        @if($silverRate)
        <div class="bm-row"><span class="bm-lbl">SILVER RATE</span><span class="bm-val">{{ number_format($silverRate->rate,0) }}/{{ $silverRate->rate_per }}</span></div>
        @endif
        <div class="bm-row"><span class="bm-lbl">PLACE OF SUPPLY</span><span class="bm-val">{{ strtoupper($biz->state ?? 'TAMILNADU (33)') }}</span></div>
    </div>
</div>

{{-- ══ SECTION TITLE ══ --}}
<div class="sec-bar">Booking Advance Receipt Bill</div>

{{-- ══ MAIN TABLE ══ --}}
<table class="items-table">
    <thead>
        <tr>
            <th style="width:28px;">S.NO</th>
            <th class="tl">DESCRIPTION</th>
            <th style="width:48px;">HSN</th>
            <th style="width:32px;">PCS</th>
            <th style="width:70px;">GROSS WT<br><span style="font-size:7pt;font-weight:400;">(IN GRAMS)</span></th>
            <th style="width:70px;">NET WT<br><span style="font-size:7pt;font-weight:400;">(IN GRAMS)</span></th>
            <th style="width:80px;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>

        {{-- Rate not fixed notice --}}
        <tr>
            <td colspan="7" class="rate-note">**** RATE NOT FIXED ****</td>
        </tr>

        {{-- Main entry --}}
        <tr>
            <td>1</td>
            <td class="tl">
                <div class="item-name">Received with Thanks From</div>
                <div class="item-name">{{ $contact->name }}</div>
                <div class="item-sub">Towards Advance No. {{ $advance->voucher_no }}</div>
                @if($advance->notes)
                <div class="item-sub">Note: {{ $advance->notes }}</div>
                @endif
            </td>
            <td>—</td>
            <td>—</td>
            <td>—</td>
            <td>—</td>
            <td class="tr" style="font-size:11pt;">{{ number_format($payment->amount,2) }}</td>
        </tr>

        {{-- Empty filler rows ── --}}
        <tr class="empty-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <tr class="empty-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <tr class="empty-row"><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>

        {{-- Total row --}}
        <tr class="total-row">
            <td colspan="6" style="text-align:left;padding-left:8px;">Total</td>
            <td class="tr">{{ number_format($payment->amount,2) }}</td>
        </tr>

    </tbody>
</table>

{{-- ══ GRAND TOTAL ══ --}}
<div class="grand-full">
    <span>ADVANCE AMOUNT &nbsp; {{ $sym }}</span>
    <span class="g-val">{{ number_format($payment->amount,2) }}</span>
</div>

{{-- ══ AMOUNT IN WORDS ══ --}}
<div class="words-row">
    <div>( {{ $words }} )</div>
    <div class="words-total">[ Total Advance &nbsp; {{ $sym }}{{ number_format($payment->amount,2) }}/- ]</div>
</div>

{{-- ══ PAYMENT METHOD ══ --}}
<div class="pmeth-row">
    <div class="pmeth-lbl">Payment Method :</div>
    <div class="pmeth-val">
        {{ $methodLabel }}
        @if($payment->reference_no) &nbsp;|&nbsp; Ref: <b>{{ $payment->reference_no }}</b> @endif
    </div>
</div>

{{-- ══ SIGNATURES ══ --}}
<div class="sig-section">
    <div class="sig-box">
        <div class="sig-title">Salesman Signature</div>
        <div class="terms-text">
            1. Price including of Hallmark Charges ₹35/pcs.<br>
            2. Customer Can Get The Purity of Hallmark Jewellery / Artefacts
            Verified From any of The BIS Recognised A &amp; H Centre.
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

<script>
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 700);
    });
</script>

</body>
</html>