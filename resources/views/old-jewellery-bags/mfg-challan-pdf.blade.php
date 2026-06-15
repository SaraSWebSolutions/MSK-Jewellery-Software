{{-- resources/views/old-jewellery-bags/mfg-challan-pdf.blade.php --}}
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: Arial, sans-serif; font-size: 11px; color: #111; padding: 18px; }

    .company-header { text-align: center; margin-bottom: 10px; }
    .company-name   { font-size: 16px; font-weight: bold; letter-spacing: 1px; }
    .company-addr   { font-size: 10px; line-height: 1.6; }

    .divider        { border-top: 1.5px solid #111; margin: 7px 0; }
    .divider-thin   { border-top: 1px solid #ccc; margin: 5px 0; }

    .doc-title      { text-align: center; font-size: 12px; font-weight: bold;
                      border: 1.5px solid #111; padding: 4px 0; margin: 8px 0; letter-spacing: 1px; }

    .two-col        { display: table; width: 100%; }
    .two-col-left   { display: table-cell; width: 55%; vertical-align: top; }
    .two-col-right  { display: table-cell; width: 45%; vertical-align: top; text-align: right; }

    .bill-to-box    { border: 1px solid #111; padding: 7px 8px; font-size: 10px;
                      line-height: 1.7; min-height: 70px; }
    .bill-to-label  { font-size: 9px; font-weight: bold; color: #555; margin-bottom: 3px; }
    .bill-detail    { font-size: 10px; line-height: 1.8; }
    .bill-detail td { padding: 1px 4px; }
    .bill-detail td:first-child { color: #555; width: 80px; }

    table.items     { width: 100%; border-collapse: collapse; margin-top: 8px; }
    table.items th,
    table.items td  { border: 1px solid #111; padding: 4px 5px; font-size: 10px; }
    table.items th  { background: #f5f5f5; font-weight: bold; text-align: center; }
    table.items td.num { text-align: right; }
    table.items td.ctr { text-align: center; }

    .totals-row td  { font-weight: bold; background: #f9f9f9; }

    .summary-table  { width: 100%; margin-top: 5px; }
    .summary-table td { font-size: 10px; padding: 2px 0; }
    .summary-table .lbl { color: #555; width: 120px; }
    .summary-table .val { font-weight: bold; text-align: right; }

    .amount-words   { font-size: 10px; margin-top: 6px; }
    .amount-words strong { font-weight: bold; }

    .remarks-box    { border: 1px solid #ccc; padding: 6px 8px; font-size: 10px;
                      margin-top: 8px; line-height: 1.6; background: #fafafa; }

    .notice-box     { border: 1.5px solid #111; padding: 6px 10px; font-size: 9px;
                      text-align: center; line-height: 1.6; margin-top: 8px; }

    .sign-section   { display: table; width: 100%; margin-top: 20px; }
    .sign-left      { display: table-cell; width: 50%; vertical-align: bottom; font-size: 10px; }
    .sign-right     { display: table-cell; width: 50%; vertical-align: bottom;
                      text-align: right; font-size: 10px; }
    .sign-line      { border-top: 1px solid #111; margin-top: 30px; padding-top: 3px; }

    .not-for-sale   { border: 2px solid #111; padding: 4px 10px; display: inline-block;
                      font-size: 10px; font-weight: bold; text-align: center; margin-top: 5px; }
    .eway-box       { border: 1px solid #111; padding: 6px 8px; font-size: 9px;
                      line-height: 1.6; margin-top: 8px; }

    @php
        $bag      = $oldJewelleryBag;
        $supplier = $bag->mfgChallanSupplier;
        $grossWt  = $bag->refined_weight ?? $bag->melted_weight ?? $bag->total_gross_weight;
        $netWt    = $grossWt;
        $lossWt   = 0.00;
        $purity   = $bag->refining_actual_purity ?? $bag->actual_purity ?? $bag->expected_purity ?? 0;
        $amount   = $bag->refining_receipt_amount ?? $bag->receipt_amount ?? $bag->total_exchange_value;
        $hsn      = $bag->metal_type === 'gold' ? '710813' : ($bag->metal_type === 'silver' ? '711011' : '711019');
        $desc     = strtoupper($bag->metal_type) . ' BAR';
        $remarks  = $bag->mfg_challan_remarks ?: 'Alloy should be added by dealer as per order purity';

        // Company info — adjust to your store details
        $company = [
            'name'    => config('app.store_name', 'MSK THANGAMALIGAI'),
            'addr'    => config('app.store_address', '59, NAGAIKADAI BAZHAR, VIVEKANANDAR SALAI'),
            'city'    => config('app.store_city', 'RAMANATHAPURAM-623501'),
            'state'   => config('app.store_state', 'State : TAMIL NADU'),
            'phone'   => config('app.store_phone', ''),
            'gstin'   => config('app.store_gstin', ''),
        ];

        // Amount in words helper
        function numToWords(float $num): string {
            $ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine',
                     'Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen',
                     'Seventeen','Eighteen','Nineteen'];
            $tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
            if ($num == 0) return 'Zero';
            $intPart  = (int) $num;
            $fracPart = round(($num - $intPart) * 100);
            $words = '';
            if ($intPart >= 10000000) { $words .= numToWords(floor($intPart/10000000)).' Crore '; $intPart %= 10000000; }
            if ($intPart >= 100000)  { $words .= numToWords(floor($intPart/100000)).' Lakh ';  $intPart %= 100000; }
            if ($intPart >= 1000)    { $words .= numToWords(floor($intPart/1000)).' Thousand '; $intPart %= 1000; }
            if ($intPart >= 100)     { $words .= $ones[floor($intPart/100)].' Hundred '; $intPart %= 100; }
            if ($intPart >= 20)      { $words .= $tens[floor($intPart/10)].' '; $intPart %= 10; }
            if ($intPart > 0)        { $words .= $ones[$intPart].' '; }
            if ($fracPart > 0)       { $words .= 'and '.$fracPart.'/100 '; }
            return trim($words);
        }
        $amountWords = numToWords((float)$amount) . ' Only';
    @endphp
</style>
</head>
<body>

{{-- COMPANY HEADER --}}
<div class="company-header">
    <div class="company-name">{{ $company['name'] }}</div>
    <div class="company-addr">
        {{ $company['addr'] }}<br>
        {{ $company['city'] }}<br>
        {{ $company['state'] }}<br>
        @if($company['phone']) Phone No : {{ $company['phone'] }}<br> @endif
        @if($company['gstin']) GSTIN : {{ $company['gstin'] }} @endif
    </div>
</div>

<div class="divider"></div>

{{-- BILL TO + BILL DETAILS --}}
<div class="two-col" style="margin-top:6px;">
    <div class="two-col-left">
        <div class="bill-to-label">BILL TO</div>
        <div class="bill-to-box">
            @if($supplier)
            <strong>{{ strtoupper($supplier->name) }}</strong><br>
            @if($supplier->address) {{ $supplier->address }}<br> @endif
            @if($supplier->city || $supplier->state) {{ $supplier->city }} {{ $supplier->state }}<br> @endif
            @if($supplier->gstin) GSTIN : {{ $supplier->gstin }} @endif
            @else
            <em style="color:#999;">Supplier not found</em>
            @endif
        </div>
    </div>
    <div class="two-col-right">
        <table class="bill-detail" style="margin-left:auto;">
            <tr>
                <td>BILL NO</td>
                <td>: <strong>{{ $bag->mfg_challan_no }}</strong></td>
            </tr>
            <tr>
                <td>DATE</td>
                <td>: {{ $bag->mfg_challan_date?->format('d-M-Y') ?? date('d-M-Y') }}</td>
            </tr>
            /* <tr>
                <td>BAG NO</td>
                <td>: {{ $bag->bag_no }}</td>
            </tr> */
            @if($bag->refining_challan_no)
            <tr>
                <td>REF CHALLAN</td>
                <td>: {{ $bag->refining_challan_no }}</td>
            </tr>
            @endif
        </table>
    </div>
</div>

<div class="doc-title">DELIVERY CHALLAN FOR MANUFACTURING</div>

{{-- ITEMS TABLE --}}
<table class="items">
    <thead>
        <tr>
            <th style="width:50px;">HSN</th>
            <th>DESCRIPTION</th>
            <th style="width:55px;">PURITY</th>
            <th style="width:65px;">GROSS.WT</th>
            <th style="width:65px;">NET.WT</th>
            <th style="width:55px;">LOSS.WT</th>
            <th style="width:75px;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="ctr">{{ $hsn }}</td>
            <td>
                <strong>{{ $desc }}</strong><br>
                <span style="font-size:9px;color:#555;">{{ ucfirst($bag->metal_type) }} Ornaments</span>
            </td>
            <td class="ctr">{{ number_format((float)$purity, 1) }}</td>
            <td class="num">{{ number_format($grossWt, 3) }}<br><span style="font-size:9px;color:#555;">Wastage:</span></td>
            <td class="num">{{ number_format($netWt, 3) }}</td>
            <td class="num">{{ number_format($lossWt, 2) }}</td>
            <td class="num">{{ number_format($amount, 2) }}</td>
        </tr>
        {{-- Padding rows for spacing --}}
        <tr><td colspan="7" style="height:12px;border-left:1px solid #111;border-right:1px solid #111;">&nbsp;</td></tr>
    </tbody>
    <tfoot>
        <tr class="totals-row">
            <td colspan="3" class="ctr">TOTAL</td>
            <td class="num">{{ number_format($grossWt, 3) }}</td>
            <td class="num">{{ number_format($netWt, 3) }}</td>
            <td class="num">{{ number_format($lossWt, 2) }}</td>
            <td class="num" style="font-size:11px;">{{ number_format($amount, 2) }}</td>
        </tr>
    </tfoot>
</table>

{{-- SUMMARY ROW --}}
<table style="width:100%;margin-top:4px;">
    <tr>
        <td style="width:50%;font-size:10px;vertical-align:top;">
            <strong>Remarks:</strong> {{ $remarks }}
        </td>
        <td style="width:50%;text-align:right;font-size:11px;vertical-align:top;">
            <table style="margin-left:auto;">
                <tr>
                    <td style="padding:1px 8px;color:#555;font-size:10px;">TOTAL</td>
                    <td style="padding:1px 4px;font-size:10px;">Rs.</td>
                    <td style="padding:1px 0;font-weight:bold;font-size:12px;">{{ number_format($amount, 2) }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<div class="divider-thin"></div>

{{-- AMOUNT IN WORDS --}}
<div class="amount-words">
    <strong>Amount in Words:</strong> {{ $amountWords }}
</div>

{{-- TWO BOTTOM BOXES --}}
<table style="width:100%;margin-top:8px;">
    <tr>
        <td style="width:48%;vertical-align:top;">
            <div class="not-for-sale">
                This is sending for MANUFACTURING purpose.<br>
                ***NOT FOR SALE***
            </div>
        </td>
        <td style="width:4%;"></td>
        <td style="width:48%;vertical-align:top;">
            <div class="eway-box">
                NO E-WAY BILL IS REQUIRED TO BE GENERATED AS
                THE GOODS COVERED UNDER THIS INVOICE ARE
                EXEMPTED AS PER SERIAL No. 150/151 TO THE
                ANNEXTURE TO RULE 138(14) OF THE CGST RULES 2017
            </div>
        </td>
    </tr>
</table>

{{-- SIGNATURES --}}
<div class="sign-section" style="margin-top:18px;">
    <div class="sign-left">
      
        <div class="sign-line">Receiver</div>
    </div>
    <div class="sign-right">
        <div>Authorized Sign.</div>
      
    </div>
</div>

</body>
</html>