{{-- resources/views/sales/returns/tags.blade.php --}}
{{-- Same tag design as purchases/tags.blade.php — for restocked return items --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Tags — {{ $return->return_no }}</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #e8edf2; padding: 20px; }

        /* ── TOOLBAR ── */
        .toolbar {
            display: flex; align-items: center; justify-content: space-between;
            background: #1a2940; color: #fff; padding: 12px 20px;
            border-radius: 10px; margin-bottom: 14px; flex-wrap: wrap; gap: 10px;
        }
        .toolbar h5 { font-size: 15px; font-weight: 700; margin: 0; }
        .toolbar .sub { font-size: 11px; opacity: .7; margin-top: 2px; }
        .tbtn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 16px; border-radius: 7px; font-size: 12px;
            font-weight: 600; cursor: pointer; border: none; text-decoration: none;
        }
        .tbtn-print  { background: #10b981; color: #fff; }
        .tbtn-back   { background: rgba(255,255,255,.15); color: #fff; }
        .tbtn-print:hover { background: #059669; color: #fff; }
        .tbtn-back:hover  { background: rgba(255,255,255,.28); color: #fff; }

        /* ── INFO BANNER ── */
        .info-banner {
            background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px;
            padding: 9px 14px; margin-bottom: 12px; font-size: 12px; color: #92400e;
            display: flex; align-items: center; gap: 10px;
        }

        /* ── SUMMARY BAR ── */
        .summary {
            background: #fff; border: 1px solid #dde3ea; border-radius: 8px;
            padding: 10px 16px; margin-bottom: 18px;
            display: flex; flex-wrap: wrap; gap: 20px;
        }
        .s-item { display: flex; flex-direction: column; gap: 1px; }
        .s-lbl { font-size: 9px; color: #94a3b8; text-transform: uppercase; font-weight: 700; letter-spacing: .4px; }
        .s-val { font-size: 13px; font-weight: 800; color: #1e293b; }

        /* ── LABELS GRID ── */
        .labels-grid {
            display: flex; flex-direction: column;
            gap: 6px; align-items: flex-start;
        }

        /* ── STICKER — 100mm × 15mm ── */
        .sticker {
            display: flex; align-items: stretch;
            width: 340px; height: 58px;
            border: 1.5px solid #222;
            border-radius: 5px;
            background: #fff;
            overflow: hidden;
            page-break-inside: avoid; break-inside: avoid;
            font-family: Arial, sans-serif;
        }

        /* ① QR */
        .sticker-qr {
            display: flex; align-items: center; justify-content: center;
            padding: 3px 4px;
            background: #fff; flex-shrink: 0; width: 58px;
            border-right: 1px solid #ccc;
        }
        .sticker-qr canvas, .sticker-qr img {
            width: 50px !important; height: 50px !important; display: block;
        }

        /* ② Middle */
        .sticker-mid {
            flex: 1; padding: 4px 7px;
            display: flex; flex-direction: column; justify-content: center;
            border-right: 1px solid #ccc;
            min-width: 0; overflow: hidden; gap: 1px;
        }
        .sm-shop     { font-size: 12px; font-weight: 900; color: #000; letter-spacing: .2px; line-height: 1; }
        .sm-product  { font-size: 9px; font-weight: 700; color: #000; line-height: 1.1; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sm-typename { font-size: 8.5px; font-weight: 600; color: #333; line-height: 1.1; font-family: 'Courier New', monospace; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sm-tagno    { font-size: 8px; font-weight: 600; color: #444; line-height: 1.1; font-family: 'Courier New', monospace; }

        /* ③ Right */
        .sticker-right {
            padding: 4px 6px; display: flex; flex-direction: column;
            justify-content: center; gap: 2px;
            flex-shrink: 0; width: 125px;
        }
        .sr-wt      { display: flex; align-items: baseline; gap: 1px; line-height: 1; }
        .sr-wt-lbl  { font-size: 11px; font-weight: 900; color: #000; }
        .sr-wt-val  { font-size: 17px; font-weight: 900; color: #000; letter-spacing: -.5px; font-family: Arial, sans-serif; line-height: 1; }
        .sr-huid-wrap { display: flex; align-items: center; gap: 3px; }
        .sr-huid-lbl  { font-size: 6px; font-weight: 900; color: #666; writing-mode: vertical-rl; transform: rotate(180deg); letter-spacing: .8px; flex-shrink: 0; line-height: 1; }
        .sr-huid-val  { font-size: 11px; font-weight: 900; font-family: 'Courier New', monospace; letter-spacing: 2px; color: #000; line-height: 1; }
        .sr-huid-none { font-size: 8px; color: #bbb; font-style: italic; }
        .sr-pcs       { font-size: 9px; font-weight: 600; color: #333; line-height: 1; }

        /* ④ Right vertical strip */
        .sticker-design {
            width: 16px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            border-left: 1px solid #ccc;
            background: #f5f5f5;
        }
        .sticker-design span {
            font-size: 7px; font-weight: 800; color: #333;
            writing-mode: vertical-rl; transform: rotate(180deg);
            letter-spacing: .6px; white-space: nowrap;
        }
        .sticker-design-rtn {
            width: 16px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            border-left: 1px solid #ccc;
            background: #fef9c3;  /* light yellow to visually distinguish returned items */
        }
        .sticker-design-rtn span {
            font-size: 6px; font-weight: 900; color: #854d0e;
            writing-mode: vertical-rl; transform: rotate(180deg);
            letter-spacing: .6px; white-space: nowrap;
        }

        /* ── PRINT ── */
        @media print {
            body { background: #fff; padding: 3mm; }
            .toolbar, .summary, .info-banner { display: none !important; }
            .labels-grid { gap: 3mm; }

            .sticker {
                width: 100mm; height: 15mm;
                border: 1px solid #000; border-radius: 2px;
            }
            .sticker-qr { width: 15mm; padding: 1px 2px; }
            .sticker-qr canvas, .sticker-qr img { width: 13mm !important; height: 13mm !important; }

            .sticker-mid  { padding: 2px 4px; gap: 0.5px; }
            .sm-shop      { font-size: 7pt; }
            .sm-product   { font-size: 5.5pt; }
            .sm-typename  { font-size: 5pt; }
            .sm-tagno     { font-size: 5pt; }

            .sticker-right  { width: 40mm; padding: 2px 5px; gap: 1px; }
            .sr-wt-lbl      { font-size: 7pt; }
            .sr-wt-val      { font-size: 12pt; }
            .sr-huid-val    { font-size: 6.5pt; letter-spacing: 1px; }
            .sr-huid-lbl    { font-size: 4pt; }
            .sr-pcs         { font-size: 5pt; }

            .sticker-design       { width: 8px; }
            .sticker-design span  { font-size: 4pt; }
            .sticker-design-rtn       { width: 8px; background: #fef9c3 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .sticker-design-rtn span  { font-size: 4pt; }
        }
    </style>
</head>
<body>

{{-- ── TOOLBAR ── --}}
<div class="toolbar">
    <div>
        <h5>🏷️ Return Tags — {{ $return->return_no }}</h5>
        <div class="sub">
            {{ $tagRows->count() }} restocked item(s) &nbsp;·&nbsp;
            {{ $return->customer->name ?? 'Walk-in' }} &nbsp;·&nbsp;
            {{ $return->return_date->format('d M Y') }}
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="{{ route('sale-returns.show', $return) }}" class="tbtn tbtn-back">← Back to Return</a>
        <button onclick="window.print()" class="tbtn tbtn-print">🖨️ Print Tags</button>
    </div>
</div>

{{-- ── INFO BANNER ── --}}
<div class="info-banner">
    ♻️ These tags are for <strong>{{ $tagRows->count() }} returned item(s)</strong> that have been restocked.
    Print and re-attach to the items before putting them back in display.
</div>

{{-- ── BLOCKED ITEMS WARNING ── --}}
@if(isset($blockedItems) && $blockedItems->count() > 0)
<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:10px 16px;margin-bottom:12px;font-size:12px;color:#991b1b;">
    🚫 <strong>{{ $blockedItems->count() }} item(s) already re-sold</strong> — tags blocked for:
    @foreach($blockedItems as $bi)
        <span style="background:#fee2e2;border:1px solid #fca5a5;border-radius:4px;padding:1px 7px;margin-left:4px;font-family:monospace;font-weight:700;">{{ $bi->tag_no }}</span>
    @endforeach
</div>
@endif

{{-- ── SUMMARY ── --}}
<div class="summary">
    <div class="s-item">
        <span class="s-lbl">Return No</span>
        <span class="s-val">{{ $return->return_no }}</span>
    </div>
    <div class="s-item">
        <span class="s-lbl">Return Date</span>
        <span class="s-val">{{ $return->return_date->format('d M Y') }}</span>
    </div>
    <div class="s-item">
        <span class="s-lbl">Items</span>
        <span class="s-val">{{ $tagRows->count() }}</span>
    </div>
    <div class="s-item">
        <span class="s-lbl">Total Gross Wt</span>
        <span class="s-val">{{ number_format($tagRows->sum('gross_weight'), 3) }} g</span>
    </div>
    <div class="s-item">
        <span class="s-lbl">Original Invoice</span>
        <span class="s-val">{{ $return->sale->invoice_no ?? '—' }}</span>
    </div>
</div>

{{-- ── LABELS ── --}}
<div class="labels-grid">

@forelse($tagRows as $row)
@php
    $uid = 'qr_rtn_' . $row->stock_item_id . '_' . $loop->index;
    $qrPayload = $row->db_tag_no;  // QR encodes plain tag number only — scannable by any reader
@endphp

<div class="sticker">

    {{-- ① QR CODE --}}
    <div class="sticker-qr" id="{{ $uid }}"></div>

    {{-- ② MIDDLE --}}
    <div class="sticker-mid">
        <div class="sm-shop">MSK</div>
        <div class="sm-product">{{ strtoupper($row->product_name ?? $row->product_type) }}</div>
        <div class="sm-typename">{{ $row->product_type }}</div>
        <div class="sm-tagno">{{ $row->display_tag_no }}</div>
    </div>

    {{-- ③ RIGHT: Weight / HUID / pcs --}}
    <div class="sticker-right">
        <div class="sr-wt">
            <span class="sr-wt-lbl">Wt:</span>
            <span class="sr-wt-val">{{ number_format($row->gross_weight, 3) }}</span>
        </div>
        <div class="sr-huid-wrap">
            @if($row->huid_number)
                <span class="sr-huid-lbl">HUID</span>
                <span class="sr-huid-val">{{ $row->huid_number }}</span>
            @else
                <span class="sr-huid-none">No HUID</span>
            @endif
        </div>
        <div class="sr-pcs">pcs : {{ $row->pieces }}</div>
    </div>

    {{-- ④ FAR RIGHT — yellow strip to mark as returned/restocked --}}
    <div class="sticker-design-rtn">
        <span>RTN</span>
    </div>

</div>

<script>
(function(){
    var el = document.getElementById('{{ $uid }}');
    if (!el) return;
    new QRCode(el, {
        text: {{ Js::from($qrPayload) }},
        width: 50, height: 50,
        colorDark: '#000000', colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.L
    });
})();
</script>

@empty
<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:30px;text-align:center;color:#999;">
    No restocked items found for this return.<br>
    <small>Items with "Restock" unchecked are not included.</small>
</div>
@endforelse

</div>
</body>
</html>