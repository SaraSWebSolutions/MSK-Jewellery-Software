{{-- resources/views/quotations/print.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Quotation — {{ $quotation->quotation_no }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 9pt;
    color: #000;
    background: #fff;
    line-height: 1.4;
}

/* ── Letterhead spacers — hidden on screen ── */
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

    /* TOP gap — adjust height to match your letterhead header */
    .lh-top {
        display: block !important;
        height: 45mm;
        width: 100%;
    }

    /* BOTTOM gap — adjust height to match your letterhead footer */
    .lh-bottom {
        display: block !important;
        height: 50mm;
        width: 100%;
    }

    @page {
        size: A4;
        margin: 5mm 8mm;
    }
}

/* ══════════════════════════════════════════
   LAYOUT — matches your invoice screenshot
══════════════════════════════════════════ */

/* ── Customer + Bill info top row ── */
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
.bill-meta {
    padding: 6px 10px;
    font-size: 9pt;
}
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
.items-table tr.total-row td {
    font-weight: 900;
    border-top: 1.5px solid #000;
    border-bottom: 1.5px solid #000;
}
.item-name { font-size: 9pt; font-weight: 700; }
.item-sub  { font-size: 7.5pt; color: #444; line-height: 1.5; }
.item-huid { font-size: 7pt; font-family: monospace; color: #333; }

/* ── Totals section (right-aligned box like invoice) ── */
.totals-wrap {
    display: flex;
    justify-content: flex-end;
    border: 1px solid #000;
    border-top: none;
}
.totals-left {
    flex: 1;
    /* empty left side */
}
.totals-right {
    width: 55%;
    border-left: 1px solid #000;
}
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
.t-row.grand {
    border-top: 1.5px solid #000;
    border-bottom: 1.5px solid #000;
    font-size: 10pt; font-weight: 900;
    padding: 5px 10px;
}
.t-row.grand .t-lbl { font-weight: 900; color: #000; }

/* ── Grand total full-width row (like invoice) ── */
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

/* ── Signature section ── */
.sig-section {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    border: 1px solid #000;
    border-top: none;
    margin-top: 0;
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
.sig-content { font-size: 7.5pt; line-height: 1.8; color: #333; }
.sig-bank  { font-size: 7.5pt; line-height: 1.8; color: #333; }

/* ── Terms ── */
.terms-text { font-size: 7.5pt; color: #444; line-height: 1.8; }

/* ── Stamp ── */
.not-est {
    display: inline-block; font-size: 7pt; font-weight: 900;
    letter-spacing: 1.5px; border: 1px solid #000;
    padding: 1px 6px; margin-top: 3px;
}
</style>
</head>
<body>

{{-- ── TOOLBAR ── --}}
<div class="print-bar">
    <button class="btn-print" onclick="window.print()">🖨 &nbsp;Print Quotation</button>
    <a class="btn-back" href="{{ route('quotations.show', $quotation) }}">← Back</a>
    <a class="btn-back" href="{{ route('quotations.index') }}">⊞ All</a>
</div>

{{-- TOP GAP for letterhead header --}}
<div class="lh-top"></div>

@php
    $biz = \App\Models\BusinessSetting::getInstance();

    $goldRate = $silverRate = null;
    try {
        $goldRate   = \App\Models\DailyRate::where('status','active')->where('metal','gold')
                        ->whereDate('effective_date','<=',today())->orderBy('effective_date','desc')->first();
        $silverRate = \App\Models\DailyRate::where('status','active')->where('metal','silver')
                        ->whereDate('effective_date','<=',today())->orderBy('effective_date','desc')->first();
    } catch(\Exception $e) {}

    $items = $quotation->items;
    $tNet  = $items->sum(fn($x) => $x->net_weight ?: $x->gross_weight);
    $tMC   = $items->sum('making_charge');
    $sym   = $biz->currency_symbol ?? '₹';

    // Amount in words
    $rupees = (int) floor($quotation->total_amount);
    $paise  = (int) round(($quotation->total_amount - $rupees) * 100);
    $ones_  = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
    $tens_  = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
    function qn2w_p($n,$o,$t){if($n==0)return '';if($n<20)return $o[$n].' ';if($n<100)return $t[(int)($n/10)].($n%10?' '.$o[$n%10]:'').' ';if($n<1000)return $o[(int)($n/100)].' Hundred '.qn2w_p($n%100,$o,$t);if($n<100000)return qn2w_p((int)($n/1000),$o,$t).'Thousand '.qn2w_p($n%1000,$o,$t);if($n<10000000)return qn2w_p((int)($n/100000),$o,$t).'Lakh '.qn2w_p($n%100000,$o,$t);return qn2w_p((int)($n/10000000),$o,$t).'Crore '.qn2w_p($n%10000000,$o,$t);}
    $words = 'Rupees '.trim(qn2w_p($rupees,$ones_,$tens_));
    if($paise > 0) $words .= ' and '.trim(qn2w_p($paise,$ones_,$tens_)).' Paise';
    $words .= ' Only';

    $bizAddress = collect([$biz->address_line1,$biz->address_line2,$biz->city,$biz->state,$biz->pincode])->filter()->implode(', ');
@endphp

{{-- ══ CUSTOMER + BILL META — top two-column section ══ --}}
<div class="top-section">
    <div class="cust-block">
        <div class="cust-head">Customer Details :</div>
        <div class="cust-name">
            {{ $quotation->customer ? 'Mr./Ms. '.$quotation->customer->name : 'Walk-in Customer' }}
        </div>
        <div class="cust-line">
            @if($quotation->customer?->address){{ $quotation->customer->address }}<br>@endif
            @if($quotation->customer?->city || $quotation->customer?->state)
                {{ $quotation->customer?->city }}@if($quotation->customer?->state), {{ strtoupper($quotation->customer->state) }}@endif<br>
            @endif
            @if($quotation->customer?->phone){{ $quotation->customer->phone }}@endif
        </div>
    </div>
    <div class="bill-meta">
        @if($biz->gstin)
        <div class="bm-row"><span class="bm-lbl">GSTIN</span><span class="bm-val">{{ $biz->gstin }}</span></div>
        @endif
        <div class="bm-row"><span class="bm-lbl">EST BILL NO</span><span class="bm-val">{{ $quotation->quotation_no }}</span></div>
        <div class="bm-row"><span class="bm-lbl">BILL DATE</span><span class="bm-val">{{ $quotation->quotation_date->format($biz->date_format ?? 'd-M-Y') }}</span></div>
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
<div class="sec-bar">Estimation</div>

{{-- ══ ITEMS TABLE ══ --}}
<table class="items-table">
    <thead>
        <tr>
            <th style="width:28px;">S.NO</th>
            <th style="width:48px;">HSN</th>
            <th class="tl">DESCRIPTION</th>
            <th style="width:32px;">PCS</th>
            <th style="width:60px;">GRS.WT<br><span style="font-size:7pt;font-weight:400;">(IN GRAMS)</span></th>
            <th style="width:60px;">NET.WT<br><span style="font-size:7pt;font-weight:400;">(IN GRAMS)</span></th>
            <th style="width:40px;">MC</th>
            <th style="width:48px;">RATE</th>
            <th style="width:68px;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $item)
        @php
            $grossWt = (float)($item->gross_weight ?? 0);
            $netWt   = (float)($item->net_weight ?: $item->gross_weight);
            $mcAmt   = (float)($item->making_charge ?? 0);
            $mcRate  = (float)($item->making_charge_rate ?? 0);
            $mcType  = $item->making_charge_type ?? 'per_gram';
            $wastW   = (float)($item->wastage_weight ?? 0);
            $wastA   = (float)($item->wastage_amount ?? 0);
            $pcs     = (int)($item->pieces ?? 1);
        @endphp
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $item->hsn_code ?? '71131910' }}</td>
            <td class="tl">
                <div class="item-name">{{ strtoupper($item->productMaster?->product_name ?? $item->product_name) }}</div>
                @if($item->metal_type || $item->purity)
                <div class="item-sub">{{ strtoupper($item->metal_type ?? '') }}@if($item->purity) {{ $item->purity }}@endif</div>
                @endif
                @if($item->huid_number)<div class="item-huid">HUID &nbsp;{{ $item->huid_number }}</div>@endif
                @if($wastW > 0)<div class="item-sub">Wst : {{ number_format($wastW,3) }}g / {{ $sym }}{{ number_format($wastA,2) }}</div>@endif
            </td>
            <td>{{ $pcs }}</td>
            <td>{{ number_format($grossWt,3) }}</td>
            <td>{{ number_format($netWt,3) }}</td>
            <td>
                {{ number_format($mcAmt,2) }}
                @if($mcRate > 0)<div style="font-size:7pt;color:#555;">{{ $mcType==='per_gram'?$mcRate.'/g':$mcRate.'/pc' }}</div>@endif
            </td>
            <td>
                @if(($item->daily_rate_used ?? 0) > 0){{ number_format($item->daily_rate_used,0) }}@else &mdash;@endif
            </td>
            <td class="tr">{{ number_format($item->total,2) }}</td>
        </tr>
        @endforeach
        {{-- Total row --}}
        <tr class="total-row">
            <td colspan="2" style="font-weight:900;text-align:left;padding-left:8px;">Total</td>
            <td class="tl"></td>
            <td>{{ $items->sum(fn($x)=>(int)($x->pieces??1)) }}</td>
            <td>{{ number_format($items->sum(fn($x)=>(float)($x->gross_weight??0)),3) }}</td>
            <td>{{ number_format($tNet,3) }}</td>
            <td>{{ number_format($tMC,2) }}</td>
            <td>&mdash;</td>
            <td class="tr">{{ number_format($items->sum('total'),2) }}</td>
        </tr>
    </tbody>
</table>

{{-- ══ TOTALS — right-aligned like invoice ══ --}}
<div class="totals-wrap">
    <div class="totals-left"></div>
    <div class="totals-right">
        <div class="t-row">
            <span class="t-lbl">Sub Total</span>
            <span class="t-val">{{ number_format($items->sum('total'),2) }}</span>
        </div>
        @if(($quotation->discount_amount ?? 0) > 0)
        <div class="t-row">
            <span class="t-lbl">Discount</span>
            <span class="t-val" style="color:#c00;">- {{ $sym }}{{ number_format($quotation->discount_amount,2) }}</span>
        </div>
        @endif
        @if(($quotation->cgst_amount ?? 0) > 0)
        <div class="t-row">
            <span class="t-lbl">CGST @ {{ $quotation->cgst_percent ?? 1.5 }}%</span>
            <span class="t-val">{{ number_format($quotation->cgst_amount,2) }}</span>
        </div>
        @endif
        @if(($quotation->sgst_amount ?? 0) > 0)
        <div class="t-row">
            <span class="t-lbl">SGST @ {{ $quotation->sgst_percent ?? 1.5 }}%</span>
            <span class="t-val">{{ number_format($quotation->sgst_amount,2) }}</span>
        </div>
        @endif
        @if(($quotation->igst_amount ?? 0) > 0)
        <div class="t-row">
            <span class="t-lbl">IGST @ {{ $quotation->igst_percent ?? 3 }}%</span>
            <span class="t-val">{{ number_format($quotation->igst_amount,2) }}</span>
        </div>
        @endif
        <div class="t-row">
            <span class="t-lbl">Total Amount {{ $sym }}</span>
            <span class="t-val">{{ number_format($quotation->total_amount,2) }}</span>
        </div>
        @if(($quotation->round_off ?? 0) != 0)
        <div class="t-row">
            <span class="t-lbl">Roundoff</span>
            <span class="t-val">{{ number_format($quotation->round_off,2) }}</span>
        </div>
        @endif
    </div>
</div>

{{-- ══ GRAND TOTAL full-width ══ --}}
<div class="grand-full">
    <span>GRAND TOTAL &nbsp; {{ $sym }}</span>
    <span class="g-val">{{ number_format($quotation->total_amount,2) }}</span>
</div>

{{-- ══ AMOUNT IN WORDS ══ --}}
<div class="words-row">
    ( {{ $words }} )
</div>

{{-- ══ SIGNATURES ══ --}}
<div class="sig-section">
    {{-- Salesman + Terms --}}
    <div class="sig-box">
        <div class="sig-title">Salesman Signature</div>
        <div class="terms-text">
            1. Price including of Hallmark Charges ₹35/pcs.<br>
            2. Customer Can Get The Purity of Hallmark Jewellery / Artefacts
            Verified From any of The BIS Recognised A &amp; H Centre.
        </div>
    </div>
    {{-- Customer --}}
    <div class="sig-box">
        <div class="sig-title">Customer Signature</div>
        <div class="sig-line"></div>
        <div class="sig-auth">Authorised Signatory</div>
    </div>
    {{-- For MSK + Bank --}}
    <div class="sig-box">
        <div class="sig-title">For {{ $biz->business_name ?? 'MSK Thanga Maligai' }}</div>
        <div class="sig-bank">
            @if($biz->bank_name ?? false)
            Bank Details : {{ $biz->bank_name }}<br>
            @endif
            @if($biz->bank_branch ?? false)
            Branch: {{ $biz->bank_branch }}<br>
            @endif
            @if($biz->bank_account_no ?? false)
            A/C NO: {{ $biz->bank_account_no }}<br>
            @endif
            @if($biz->bank_ifsc ?? false)
            IFSC: {{ $biz->bank_ifsc }}
            @endif
        </div>
        <div class="sig-line"></div>
        <div class="sig-auth">Authorised Signatory</div>
    </div>
</div>

{{-- BOTTOM GAP for letterhead footer --}}
<div class="lh-bottom"></div>

</body>
</html>