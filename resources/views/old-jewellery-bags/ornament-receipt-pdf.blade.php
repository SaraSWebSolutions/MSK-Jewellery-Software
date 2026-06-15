{{-- resources/views/old-jewellery-bags/ornament-receipt-pdf.blade.php --}}
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family: Arial, sans-serif; font-size:11px; color:#111; padding:20px; }

    .company-name   { font-size:15px; font-weight:bold; letter-spacing:1px; }
    .company-addr   { font-size:10px; line-height:1.6; margin-top:2px; }

    .divider        { border-top:1.5px solid #111; margin:6px 0; }

    .bill-section   { display:table; width:100%; margin-top:6px; }
    .bill-left      { display:table-cell; width:55%; vertical-align:top; font-size:10px; line-height:1.7; }
    .bill-right     { display:table-cell; width:45%; vertical-align:top; text-align:right; font-size:10px; }

    .doc-title      { text-align:center; font-size:13px; font-weight:bold;
                      text-decoration:underline; margin:10px 0 8px; letter-spacing:1px; }

    table.items     { width:100%; border-collapse:collapse; }
    table.items th,
    table.items td  { border:1px solid #333; padding:4px 5px; font-size:10px; }
    table.items th  { font-weight:bold; font-style:italic; background:#f0f0f0; }
    table.items td.num { text-align:right; }
    table.items td.ctr { text-align:center; }
    .totals-row td  { font-weight:bold; background:#f9f9f9; }

    .tax-section    { display:table; width:100%; margin-top:8px; }
    .tax-left       { display:table-cell; width:55%; vertical-align:bottom; font-size:10px; }
    .tax-right      { display:table-cell; width:45%; vertical-align:top; }

    table.tax-table { width:100%; border-collapse:collapse; font-size:10px; }
    table.tax-table td { padding:3px 6px; }
    table.tax-table td:last-child { text-align:right; font-weight:bold; }
    .tax-total-row td { border-top:1.5px solid #111; font-weight:bold; font-size:11px; }

    .words-line     { font-size:10px; font-style:italic; }

    .sign-section   { display:table; width:100%; margin-top:30px; }
    .sign-cell      { display:table-cell; width:33%; text-align:center; font-size:10px; }
    .sign-line      { border-top:1px solid #333; margin-top:28px; padding-top:3px; }
</style>
</head>
<body>

@php
    $bag      = $oldJewelleryBag;
    $supplier = $bag->ormSupplier;

    $company = [
        'name'  => config('app.store_name',    'MSK THANGAMALIGAI'),
        'addr'  => config('app.store_address', '59, NAGAIKADAI BAZHAR, VIVEKANANDAR SALAI'),
        'city'  => config('app.store_city',    'RAMANATHAPURAM-623501'),
        'state' => config('app.store_state',   'STATE : TAMIL NADU'),
        'phone' => config('app.store_phone',   ''),
        'gstin' => config('app.store_gstin',   ''),
    ];

    $receiptDate   = $bag->orm_receipt_date
        ? \Carbon\Carbon::parse($bag->orm_receipt_date)->format('d-M-Y')
        : date('d-M-Y');
    $partyBillDate = $bag->orm_party_bill_date
        ? \Carbon\Carbon::parse($bag->orm_party_bill_date)->format('d-M-Y')
        : '';

    // orm_gross_weight & orm_net_weight = Rate value (Net÷92×100)
    // orm_rate = same Rate value
    // orm_mc_total = Rate × MC/gm
    $grossWt  = (float)$bag->orm_gross_weight;  // Rate value
    $netWt    = (float)$bag->orm_net_weight;    // Rate value
    $rate     = (float)$bag->orm_rate;          // Rate value (Net÷92×100)
    $mcPerGm  = (float)$bag->orm_mc_per_gram;
    $mcTotal  = (float)$bag->orm_mc_total;
    $otherChg = (float)$bag->orm_other_charge;
    $amount   = (float)$bag->orm_amount;
    $cgstPct  = (float)$bag->orm_cgst_pct;
    $cgstAmt  = (float)$bag->orm_cgst_amount;
    $sgstPct  = (float)$bag->orm_sgst_pct;
    $sgstAmt  = (float)$bag->orm_sgst_amount;
    $tdsPct   = (float)$bag->orm_tds_pct;
    $tdsAmt   = (float)$bag->orm_tds_amount;
    $grand    = (float)$bag->orm_grand_total;
    $subTotal = $amount + $cgstAmt + $sgstAmt;

    // Amount in words
    function ormNumToWords(float $num): string {
        $ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine',
                 'Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen',
                 'Seventeen','Eighteen','Nineteen'];
        $tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
        if ($num == 0) return 'Zero';
        $n = (int)$num; $frac = round(($num - $n) * 100);
        $w = '';
        if ($n >= 10000000) { $w .= ormNumToWords((int)floor($n/10000000)).' Crore '; $n %= 10000000; }
        if ($n >= 100000)   { $w .= ormNumToWords((int)floor($n/100000)).' Lakh ';   $n %= 100000; }
        if ($n >= 1000)     { $w .= ormNumToWords((int)floor($n/1000)).' Thousand '; $n %= 1000; }
        if ($n >= 100)      { $w .= $ones[(int)floor($n/100)].' Hundred ';            $n %= 100; }
        if ($n >= 20)       { $w .= $tens[(int)floor($n/10)].' ';                     $n %= 10; }
        if ($n > 0)         { $w .= $ones[$n].' '; }
        if ($frac > 0)      { $w .= '& '.ormNumToWords($frac).' Paise '; }
        return trim($w);
    }
    $amountWords = '( Rupees ' . ormNumToWords($grand) . ' Only )';
@endphp

{{-- COMPANY HEADER --}}
<div style="display:table;width:100%;">
    <div style="display:table-cell;width:70%;vertical-align:top;">
        <div class="company-name">{{ $company['name'] }}</div>
        <div class="company-addr">
            {{ $company['addr'] }}<br>
            {{ $company['city'] }}<br>
            {{ $company['state'] }}<br>
            @if($company['phone'])Phone No : {{ $company['phone'] }}@endif
        </div>
    </div>
    <div style="display:table-cell;width:30%;vertical-align:top;text-align:right;">
        @if($company['gstin'])
        <div style="font-size:10px;font-weight:bold;margin-top:4px;">
            GSTIN : {{ $company['gstin'] }}
        </div>
        @endif
    </div>
</div>

<div class="divider"></div>

{{-- BILL TO + GRNO --}}
<div class="bill-section">
    <div class="bill-left">
        @if($supplier)
        <strong>Mr./Ms. {{ strtoupper($supplier->name) }}</strong><br>
        @if($supplier->address){{ $supplier->address }}<br>@endif
        @if($supplier->city){{ strtoupper($supplier->city) }}<br>@endif
        @if($supplier->state){{ strtoupper($supplier->state) }}@if($supplier->pincode)-{{ $supplier->pincode }}@endif<br>@endif
        @if($supplier->gstin)<strong>GSTIN : {{ $supplier->gstin }}</strong><br>@endif
        @endif
        Party BillNo&nbsp;&nbsp;: {{ $bag->orm_party_bill_no ?? '' }}<br>
        Party BillDate : {{ $partyBillDate }}
    </div>
    <div class="bill-right">
        <div style="margin-bottom:4px;">GRNO : <strong>{{ $bag->orm_receipt_no }}</strong></div>
        <div>DATE &nbsp;&nbsp;: <strong>{{ $receiptDate }}</strong></div>
    </div>
</div>

<div class="doc-title">ORNAMENT RECEIPT MANUFACTURING</div>

{{-- ITEMS TABLE --}}
<table class="items">
    <thead>
        <tr>
            <th style="width:155px;"><em>Item Name - Hsncode</em></th>
            <th style="width:30px;">PCS</th>
            <th style="width:58px;">Grs.Wt</th>
            <th style="width:75px;">Net.Wt</th>
            <th style="width:58px;">Rate</th>
            <th style="width:58px;">MC/gm</th>
            <th style="width:58px;">MC.</th>
            <th style="width:45px;">O.charge</th>
            <th style="width:65px;">Amount</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>
                {{ $bag->orm_item_name }}<br>
                <span style="font-size:9px;color:#555;">{{ $bag->orm_hsn_code }}</span>
            </td>
            <td class="ctr">{{ $bag->orm_pcs ?? 1 }}</td>

            {{-- Gross Wt = Rate value --}}
            <td class="num">{{ number_format($grossWt, 3) }}</td>

            {{-- Net Wt = Rate value, with Rs.rate shown below --}}
            <td class="num">
                {{ number_format($netWt, 3) }}<br>
                <span style="font-size:9px;color:#555;">Rs.{{ number_format($rate, 4) }}</span>
            </td>

            {{-- Rate column = Rate value (Net÷92×100) --}}
            <td class="num">00</td>

            {{-- MC/gm --}}
            <td class="num">@Rs.{{ number_format($mcPerGm, 2) }}</td>

            {{-- MC Total = Rate × MC/gm --}}
            <td class="num">{{ number_format($mcTotal, 2) }}</td>

            {{-- Other Charge --}}
            <td class="num">{{ number_format($otherChg, 1) }}</td>

            {{-- Amount = MC Total + Other Charge --}}
            <td class="num">{{ number_format($amount, 2) }}</td>
        </tr>
        {{-- spacing row --}}
        <tr>
            <td colspan="9" style="height:12px;border-left:1px solid #333;border-right:1px solid #333;">&nbsp;</td>
        </tr>
    </tbody>
    <tfoot>
        <tr class="totals-row">
            <td colspan="2"><strong>TOTAL</strong></td>
            <td class="num">{{ number_format($grossWt, 3) }}</td>
            <td class="num">{{ number_format($netWt, 3) }}</td>
            <td colspan="2" class="num">{{ number_format($mcTotal, 2) }}</td>
            <td class="num">{{ number_format($mcTotal, 2) }}</td>
            <td class="num"></td>
            <td class="num">{{ number_format($amount, 2) }}</td>
        </tr>
    </tfoot>
</table>

{{-- TAX SECTION --}}
<div class="tax-section">
    <div class="tax-left">
        <div class="words-line">
            {{ $amountWords }}
        </div>
    </div>
    <div class="tax-right">
        <table class="tax-table">
            <tr>
                <td>CGST</td>
                <td>{{ number_format($cgstPct, 3) }} %</td>
                <td>{{ number_format($cgstAmt, 2) }}</td>
            </tr>
            <tr>
                <td>SGST</td>
                <td>{{ number_format($sgstPct, 3) }} %</td>
                <td>{{ number_format($sgstAmt, 2) }}</td>
            </tr>
            <tr>
                <td>Amount</td>
                <td>Rs.</td>
                <td>{{ number_format($subTotal, 2) }}</td>
            </tr>
            <tr>
                <td>TDS</td>
                <td>{{ number_format($tdsPct, 1) }}%</td>
                <td>{{ number_format($tdsAmt, 2) }}</td>
            </tr>
            <tr class="tax-total-row">
                <td>TOTAL</td>
                <td></td>
                <td style="font-size:12px;">{{ number_format($grand, 2) }}</td>
            </tr>
        </table>
    </div>
</div>

<div class="divider" style="margin-top:10px;"></div>

{{-- SIGNATURES --}}
<div class="sign-section">
    <div class="sign-cell">
        <div class="sign-line">Receiver's Sign</div>
    </div>
    <div class="sign-cell">
        <div class="sign-line">Prepared By</div>
    </div>
    <div class="sign-cell">
        <div class="sign-line">Authorised Sign</div>
    </div>
</div>

</body>
</html>