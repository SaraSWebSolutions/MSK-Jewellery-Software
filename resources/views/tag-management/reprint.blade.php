<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reprint Tags</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500;700&display=swap" rel="stylesheet">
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
        .tbtn-print { background: #10b981; color: #fff; }
        .tbtn-back  { background: rgba(255,255,255,.15); color: #fff; }
        .tbtn-print:hover { background: #059669; color: #fff; }
        .tbtn-back:hover  { background: rgba(255,255,255,.28); color: #fff; }

        /* ── LABELS GRID ── */
        .labels-grid {
            display: flex;
            flex-direction: column;
            gap: 6px;
            align-items: flex-start;
        }

        /* ── STICKER ── */
        .sticker {
            display: flex;
            align-items: stretch;
            width: 300px;
            height: 70px;
            border-radius: 4px;
            background: #fff;
            overflow: hidden;
            page-break-inside: avoid;
            break-inside: avoid;
            font-family: Arial, sans-serif;
        }

        /* LEFT — blank punch-hole zone */
        .sticker-blank {
            width: 38px;
            flex-shrink: 0;
            background: #fff;
            border-right: 1px solid #ddd;
        }

        /* QR CODE */
        .sticker-qr {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2px 3px;
            background: #fff;
            flex-shrink: 0;
            width: 56px;
        }
        .sticker-qr canvas,
        .sticker-qr img { width: 50px !important; height: 50px !important; display: block; }

        /* MIDDLE — ✅ CHANGED: flex: 1 → flex: 0 0 90px */
        .sticker-mid {
            flex: 0 0 90px;
            padding: 4px 8px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-left: 1px solid #ddd;
            min-width: 0;
            overflow: hidden;
        }
        .sm-top     { display: flex; flex-direction: column; gap: 1px; }
        .sm-shop    { font-size: 13px; font-weight: 900; color: #000; line-height: 1; }
        .sm-product { font-size: 9px; font-weight: 700; color: #000; line-height: 1.2; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sm-subtype { font-size: 7.5px; font-weight: 700; color: #7c3aed; line-height: 1.1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sm-tagno   { font-size: 9px; font-weight: 600; color: #333; font-family: 'Courier New', monospace; line-height: 1.2; }
        .sm-bottom  { display: block; justify-content: space-between; }
        .sm-ref     { font-size: 9px; font-weight: 800; color: #000; }
        .sm-size    { font-size: 8.5px; font-weight: 700; color: #1d4ed8; }

        /* RIGHT — ✅ CHANGED: width 120px → 140px, padding: 4px 8px → 4px 4px 4px 2px */
        .sticker-right {
            width: 140px;
            flex-shrink: 0;
            border-left: 1px solid #ddd;
            padding: 4px 4px 4px 2px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .sr-wt      { display: flex; align-items: baseline; gap: 0; line-height: 1; }
        .sr-wt-lbl  { font-size: 11px; font-weight: 900; color: #000; }
        .sr-wt-val  { font-size: 20px; font-weight: 900; color: #000; letter-spacing: -0.8px; line-height: 1; }
        .sr-huid-wrap { display: flex; align-items: center; gap: 3px; position: relative; top: -15px }
        .sr-huid-lbl  {
            font-size: 6px; font-weight: 900; color: #000;
            writing-mode: vertical-rl; transform: rotate(180deg);
            letter-spacing: .8px; flex-shrink: 0; line-height: 1;
        }
        .sr-huid-val  { font-size: 11px; font-weight: 900; font-family: 'Courier New', monospace; letter-spacing: 1.5px; color: #000; line-height: 1; }
        .sr-huid-none { font-size: 8px; color: #bbb; font-style: italic; }
        .sr-pcs       { font-size: 8px; font-weight: 600; color: #333; line-height: 1; }

        /* ── PRINT ── */
        @media print {
            body { background: #fff; padding: 0; margin: 0; }
            .toolbar { display: none !important; }
            .labels-grid { gap: 2mm; }
            @page { size: 92mm auto; margin: 1mm; }

.sticker {
    width: 80mm;
    height: 20mm;
    font-family: 'Roboto', sans-serif;
    font-size: 11px;

    /* 🔥 CRITICAL FIX */
    -webkit-font-smoothing: none;
    -moz-osx-font-smoothing: grayscale;
    text-rendering: optimizeLegibility;
}

.sticker {
    font-family: 'Roboto Mono', monospace !important;
}

/* Apply to ALL text */
.sticker * {
    font-family: 'Roboto Mono', monospace !important;
    letter-spacing: 0.5px; /* important for clarity */
}

            .sticker-blank  { width: 3mm; }
            .sticker-qr     { width: 15mm; padding: 1mm; }
            .sticker-qr canvas,
            .sticker-qr img { width: 12mm !important; height: 13mm !important; }

            .sticker-mid    { padding: 1px 3px; line-height: 1.2; }

            .sm-shop    { font-size: 11pt; font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sm-product { font-size: 9pt;  font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sm-subtype { font-size: 8pt;  font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sm-tagno   { font-size: 10pt; font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sm-ref     { font-size: 8.5pt; font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sm-size    { font-size: 8.5pt; font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }

            .sticker-right  { width: 32mm; padding: 1px 3px 1px 1px; line-height: 1.3; }
            .sr-wt-lbl  { font-size: 11pt; font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sr-wt-val  { font-size: 11pt; font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sr-huid-lbl{ font-size: 9pt;  font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sr-huid-val{ font-size: 9pt;  font-weight: 900; color: #000; letter-spacing: 0.3px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sr-huid-none{ font-size: 8pt; font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sr-pcs     { font-size: 8pt;  font-weight: 900; color: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>

{{-- ── TOOLBAR ── --}}
<div class="toolbar">
    <div>
        <h5>🏷️ Reprint Tags</h5>
        <div class="sub">{{ $tagRows->count() }} label(s)</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ url()->previous() }}" class="tbtn tbtn-back">← Back</a>
        <button onclick="window.print()" class="tbtn tbtn-print">🖨️ Print Tags</button>
    </div>
</div>

{{-- ── LABELS ── --}}
<div class="labels-grid">
    @foreach($tagRows as $row)
    @php
        $uid       = 'qr_' . $row->stock_item_id . '_' . $loop->index;
        $qrPayload = preg_replace('/-\d{2}$/', '', $row->db_tag_no);
    @endphp

    <div class="sticker">

        {{-- ① BLANK LEFT --}}
        <div class="sticker-blank"></div>

        {{-- ② QR CODE --}}

<div>
        <div class="sticker-qr" id="{{ $uid }}"></div>
 <div class="sm-tagno" style="margin-left: 9px">{{ $row->display_tag_no }}</div>

</div>
        {{-- ③ MIDDLE --}}
        <div class="sticker-mid">
            <div class="sm-top">
                <div class="sm-shop" style="font-size: 17px">MSK</div>
                <div class="sm-product" style="font-size: 14px">{{ strtoupper($row->product_name ?? $row->product_type) }}</div>
                @if(!empty($row->sub_type_code))
                <div class="sm-subtype" style="font-size: 13px">{{ $row->sub_type_code }}</div>
                @endif
               
                <div class="sm-bottom">
                    @if($row->reference_no ?? null)
                        <div class="sm-ref">{{ $row->reference_no }}</div>
                    @else
                        <div></div>
                    @endif
                    @if($row->size ?? null)
                        <div class="sm-size">S:{{ $row->size }}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ④ RIGHT --}}
        <div class="sticker-right">
            <div class="sr-wt">
                <span class="sr-wt-lbl" style="font-size: 20px">Wt:</span>
                <span class="sr-wt-val" style="font-size: 20px">{{ number_format($row->gross_weight, 3) }}</span>
            </div>

             @if(!empty($row->purity))
    <div style="font-size: 14px; font-weight: 900; color: #000; line-height: 1;">
        {{ $row->purity }}
    </div>
    @endif
            <div class="sr-huid-wrap" style="margin-bottom: -25px">
                @if($row->huid_number)
                    <span class="sr-huid-lbl">HUID</span>
                    <span class="sr-huid-val">{{ $row->huid_number }}</span>
                @else
                    <span class="sr-huid-none"></span>
                @endif
            </div>
            
                <span class="sr-pcs" style="font-size: 15px">pcs : {{ $row->pieces }}</span>
        </div>

    </div>

    <script>
    (function(){
        var el = document.getElementById('{{ $uid }}');
        if (!el) return;
        new QRCode(el, {
            text: {{ Js::from($qrPayload) }},
            width: 50,
            height: 50,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.L
        });
    })();
    </script>

    @endforeach
</div>

</body>
</html>