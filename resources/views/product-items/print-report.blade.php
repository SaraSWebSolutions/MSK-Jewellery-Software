{{-- resources/views/product-items/print-report.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Weight Report - {{ $shopName ?? 'MSK Thangamaligai' }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Noto+Serif:wght@400;600;700&family=Noto+Sans:wght@400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Noto Sans', Arial, sans-serif;
            font-size: 11px;
            color: #111;
            background: #fff;
        }

        /* ── PRINT TRIGGER PAGE ── */
        .screen-only {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: #f0f4f8;
            padding: 20px;
        }
        .screen-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,.10);
            padding: 32px 36px;
            max-width: 520px;
            width: 100%;
        }
        .screen-card h2 {
            font-family: 'Noto Serif', serif;
            font-size: 20px;
            color: #1a3558;
            margin-bottom: 6px;
        }
        .screen-card p {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 20px;
        }
        .filter-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            flex: 1;
            min-width: 140px;
        }
        .filter-group label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #64748b;
        }
        .filter-group input,
        .filter-group select {
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 8px 10px;
            font-size: 13px;
            font-family: inherit;
            color: #1e293b;
            outline: none;
        }
        .filter-group input:focus,
        .filter-group select:focus {
            border-color: #1a3558;
        }
        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #1a3558;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 10px 22px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            justify-content: center;
            margin-top: 8px;
            transition: background .2s;
        }
        .btn-print:hover { background: #25527e; }

        /* ── PRINT AREA ── */
        .print-area { display: none; }

        @media print {
            .screen-only { display: none !important; }
            .print-area { display: block !important; }
            body { font-size: 10.5pt; }
            @page {
                size: A4;
                margin: 12mm 10mm;
            }
        }

        /* ── REPORT STYLES ── */
        .report-wrap {
            width: 100%;
            max-width: 780px;
            margin: 0 auto;
            padding: 0;
        }

        /* Header */
        .rpt-header {
            text-align: center;
            border-bottom: 2.5px solid #1a3558;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .rpt-shop-name {
            font-family: 'Noto Serif', serif;
            font-size: 17pt;
            font-weight: 700;
            color: #1a3558;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .rpt-shop-address {
            font-size: 9.5pt;
            color: #334155;
            margin-top: 2px;
            line-height: 1.4;
        }
        .rpt-shop-contact {
            font-size: 9pt;
            color: #64748b;
            margin-top: 2px;
        }

        /* Report title */
        .rpt-title-bar {
            background: #1a3558;
            color: #fff;
            text-align: center;
            padding: 5px 0;
            font-size: 10.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: 8px;
        }

        /* Meta info */
        .rpt-meta {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 4px;
            font-size: 9pt;
            color: #334155;
            margin-bottom: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 7px 12px;
            background: #f8fafc;
        }
        .rpt-meta-item strong { font-weight: 600; color: #1a3558; }

        /* Summary strip */
        .rpt-summary {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
        }
        .rpt-sum-box {
            flex: 1;
            border: 1px solid #bfdbfe;
            background: #eff6ff;
            border-radius: 6px;
            padding: 6px 10px;
            text-align: center;
        }
        .rpt-sum-box.gold-box { border-color: #fde68a; background: #fffbeb; }
        .rpt-sum-box.silver-box { border-color: #cbd5e1; background: #f8fafc; }
        .rpt-sum-box.total-box { border-color: #bbf7d0; background: #f0fdf4; }
        .sum-label { font-size: 8pt; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #64748b; margin-bottom: 3px; }
        .gold-box .sum-label { color: #92400e; }
        .silver-box .sum-label { color: #334155; }
        .total-box .sum-label { color: #065f46; }
        .sum-value { font-size: 12pt; font-weight: 800; color: #1d4ed8; }
        .gold-box .sum-value { color: #92400e; }
        .silver-box .sum-value { color: #1e293b; }
        .total-box .sum-value { color: #059669; }
        .sum-sub { font-size: 7.5pt; color: #94a3b8; margin-top: 1px; }

        /* Section heading */
        .rpt-section {
            margin-bottom: 12px;
        }
        .rpt-section-title {
            background: linear-gradient(90deg, #fef3c7, #fff);
            border-left: 4px solid #d97706;
            padding: 5px 10px;
            font-size: 9.5pt;
            font-weight: 700;
            color: #92400e;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-bottom: 0;
        }
        .rpt-section-title.silver-section {
            background: linear-gradient(90deg, #e2e8f0, #fff);
            border-left-color: #475569;
            color: #334155;
        }

        /* Table */
        .rpt-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
        }
        .rpt-table thead tr {
            background: #1a3558;
            color: #fff;
        }
        .rpt-table thead th {
            padding: 6px 9px;
            text-align: left;
            font-size: 8.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .rpt-table thead th.text-right { text-align: right; }
        .rpt-table thead th.text-center { text-align: center; }

        .rpt-table tbody tr { border-bottom: 1px solid #f1f5f9; }
        .rpt-table tbody tr:nth-child(even) { background: #fafbfd; }
        .rpt-table tbody td {
            padding: 5px 9px;
            vertical-align: middle;
            color: #1e293b;
        }
        .rpt-table tbody td.text-right { text-align: right; font-variant-numeric: tabular-nums; }
        .rpt-table tbody td.text-center { text-align: center; }
        .rpt-table tbody td.num { font-family: 'Courier New', monospace; font-size: 9pt; }

        /* Category row */
        .cat-name { font-weight: 600; font-size: 9.5pt; }
        .cat-count { font-size: 8.5pt; color: #64748b; }
        .wt-value { font-family: 'Courier New', monospace; font-size: 9pt; }

        /* Sub-total row */
        .rpt-table tfoot tr.subtotal {
            background: #fef3c7;
            font-weight: 700;
        }
        .rpt-table tfoot tr.subtotal td { padding: 5px 9px; font-size: 9pt; }

        /* Grand total row */
        .rpt-table tfoot tr.grand-total {
            background: #1a3558;
            color: #fff;
            font-weight: 700;
        }
        .rpt-table tfoot tr.grand-total td { padding: 6px 9px; font-size: 9.5pt; }

        /* OJ Section */
        .rpt-section-title.oj-section {
            background: linear-gradient(90deg, #ffedd5, #fff);
            border-left-color: #c2410c;
            color: #9a3412;
        }

        /* Divider */
        .rpt-divider {
            border: none;
            border-top: 1px dashed #cbd5e1;
            margin: 10px 0;
        }

        /* Footer */
        .rpt-footer {
            margin-top: 14px;
            border-top: 1.5px solid #1a3558;
            padding-top: 8px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 8.5pt;
            color: #64748b;
        }
        .rpt-footer .gen-info { font-size: 8pt; }
        .rpt-footer .sign-block { text-align: center; }
        .sign-line { border-top: 1px solid #334155; width: 140px; padding-top: 4px; font-size: 8pt; color: #334155; font-weight: 600; margin-top: 28px; }

        /* Note */
        .rpt-note {
            font-size: 8pt;
            color: #94a3b8;
            text-align: center;
            margin-top: 8px;
            font-style: italic;
        }

        /* Stone type note */
        .stone-note {
            font-size: 8.5pt;
            color: #64748b;
            border: 1px dashed #e2e8f0;
            border-radius: 4px;
            padding: 4px 10px;
            margin-bottom: 10px;
            background: #f8fafc;
        }
    </style>
</head>
<body>

{{-- ════════════════════════════════════════════════
     SCREEN: Filter & Print Button
     ════════════════════════════════════════════════ --}}
<div class="screen-only">
    <div class="screen-card">
        <h2>📋 Stock Weight Report</h2>
        <p>Select the date range to generate the printable report.</p>

        <div class="filter-row">
            <div class="filter-group">
                <label>From Date</label>
                <input type="date" id="sc_from" value="{{ request('from', date('Y-m-d')) }}">
            </div>
            <div class="filter-group">
                <label>To Date</label>
                <input type="date" id="sc_to" value="{{ request('to', date('Y-m-d')) }}">
            </div>
        </div>
        <div class="filter-row">
            <div class="filter-group">
                <label>Stone Type</label>
                <select id="sc_stone">
                    <option value="NO">Entry Basis And Including Inspection Stock - NO</option>
                    <option value="YES">Including Stone Weight</option>
                    <option value="EXCLUDE">Excluding Stone Weight</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Weight Basis</label>
                <select id="sc_basis">
                    <option value="Gross">Gross Weight</option>
                    <option value="Net">Net Weight</option>
                </select>
            </div>
        </div>

        <div style="margin-bottom:10px;font-size:12px;color:#64748b">
            <strong>Quick:</strong>
            <button onclick="setDate('today')" style="margin-left:8px;padding:3px 10px;border:1px solid #e2e8f0;border-radius:5px;background:#f8fafc;cursor:pointer;font-size:11px">Today</button>
            <button onclick="setDate('yesterday')" style="margin-left:6px;padding:3px 10px;border:1px solid #e2e8f0;border-radius:5px;background:#f8fafc;cursor:pointer;font-size:11px">Yesterday</button>
            <button onclick="setDate('month')" style="margin-left:6px;padding:3px 10px;border:1px solid #e2e8f0;border-radius:5px;background:#f8fafc;cursor:pointer;font-size:11px">This Month</button>
        </div>

        <button class="btn-print" onclick="buildAndPrint()">
            🖨️ Generate & Print Report
        </button>
    </div>
</div>

{{-- ════════════════════════════════════════════════
     PRINT AREA
     ════════════════════════════════════════════════ --}}
<div class="print-area" id="printArea">
<div class="report-wrap">

    {{-- HEADER --}}
    <div class="rpt-header">
        <div class="rpt-shop-name">{{ $shopName ?? config('app.shop_name', 'MSK Thangamaligai') }}</div>
        <div class="rpt-shop-address">
            {{ $shopAddress ?? '59, Nagaikadai Bazhar, Vivekanandhar Salai, Ramanathapuram 623501' }}
        </div>
        <div class="rpt-shop-contact">
            @if(!empty($shopPhone)) Ph: {{ $shopPhone }} &nbsp;|&nbsp; @endif
            @if(!empty($shopGst)) GSTIN: {{ $shopGst }} @endif
        </div>
    </div>

    {{-- TITLE BAR --}}
    <div class="rpt-title-bar" id="rpt_title_bar">
        Wise Stock (Weight) Report
    </div>

    {{-- META --}}
    <div class="rpt-meta">
        <div class="rpt-meta-item"><strong>Period:</strong> <span id="rpt_period">-</span></div>
        <div class="rpt-meta-item"><strong>Stone Type:</strong> <span id="rpt_stone">-</span></div>
        <div class="rpt-meta-item"><strong>Weight Basis:</strong> <span id="rpt_basis">-</span></div>
        <div class="rpt-meta-item"><strong>Branch:</strong> For Branch</div>
        <div class="rpt-meta-item"><strong>Generated On:</strong> <span id="rpt_generated">-</span></div>
        <div class="rpt-meta-item"><strong>By:</strong> {{ auth()->user()->name ?? 'Super User' }}</div>
    </div>

    {{-- SUMMARY BOXES --}}
    <div class="rpt-summary">
        <div class="rpt-sum-box gold-box">
            <div class="sum-label">Gold Total</div>
            <div class="sum-value" id="sum_gold_close">0.000g</div>
            <div class="sum-sub">Closing Weight</div>
        </div>
        <div class="rpt-sum-box silver-box">
            <div class="sum-label">Silver Total</div>
            <div class="sum-value" id="sum_silver_close">0.000g</div>
            <div class="sum-sub">Closing Weight</div>
        </div>
        <div class="rpt-sum-box total-box">
            <div class="sum-label">Grand Total</div>
            <div class="sum-value" id="sum_grand_close">0.000g</div>
            <div class="sum-sub">All Metals Combined</div>
        </div>
    </div>

    {{-- STONE TYPE NOTE --}}
    <div class="stone-note">
        Stone Type :- <span id="rpt_stone2">Entry Basis And Including Inspection Stock - NO</span> &nbsp;|&nbsp; For Weight Basis ( <span id="rpt_basis2">Gross</span> )
    </div>

    {{-- ── GOLD SECTION ── --}}
    <div class="rpt-section">
        <div class="rpt-section-title">🥇 Gold</div>
        <table class="rpt-table">
            <thead>
                <tr>
                    <th style="width:32px">#</th>
                    <th>Category</th>
                    <th class="text-center">Pieces</th>
                    <th class="text-right">Opening Weight</th>
                    <th class="text-right">Receipt Weight</th>
                    <th class="text-right">Issue Weight</th>
                    <th class="text-right">Closing Weight</th>
                </tr>
            </thead>
            <tbody id="gold_tbody">
                <tr><td colspan="7" style="text-align:center;padding:12px;color:#94a3b8">No gold stock found</td></tr>
            </tbody>
            <tfoot id="gold_tfoot"></tfoot>
        </table>
    </div>

    <hr class="rpt-divider">

    {{-- ── SILVER SECTION ── --}}
    <div class="rpt-section">
        <div class="rpt-section-title silver-section">🥈 Silver</div>
        <table class="rpt-table">
            <thead>
                <tr>
                    <th style="width:32px">#</th>
                    <th>Category</th>
                    <th class="text-center">Pieces</th>
                    <th class="text-right">Opening Weight</th>
                    <th class="text-right">Receipt Weight</th>
                    <th class="text-right">Issue Weight</th>
                    <th class="text-right">Closing Weight</th>
                </tr>
            </thead>
            <tbody id="silver_tbody">
                <tr><td colspan="7" style="text-align:center;padding:12px;color:#94a3b8">No silver stock found</td></tr>
            </tbody>
            <tfoot id="silver_tfoot"></tfoot>
        </table>
    </div>

    <hr class="rpt-divider">

    {{-- ── OLD JEWELLERY SECTION ── --}}
    <div class="rpt-section">
        <div class="rpt-section-title oj-section">♻️ Old Jewellery</div>
        <table class="rpt-table">
            <thead>
                <tr>
                    <th style="width:32px">#</th>
                    <th>Type</th>
                    <th class="text-center">Pieces</th>
                    <th class="text-right">Gross Weight</th>
                    <th class="text-right">Net Weight</th>
                    <th class="text-right">Exchange Value</th>
                    <th class="text-right">Status</th>
                </tr>
            </thead>
            <tbody id="oj_tbody">
                <tr><td colspan="7" style="text-align:center;padding:12px;color:#94a3b8">No old jewellery found</td></tr>
            </tbody>
            <tfoot id="oj_tfoot"></tfoot>
        </table>
    </div>

    {{-- FOOTER --}}
    <div class="rpt-footer">
        <div class="gen-info">
            Report Generated On :- <span id="rpt_gen_footer">-</span> &nbsp;|&nbsp; By :- {{ auth()->user()->name ?? 'VIGNESH' }} ({{ auth()->user()->role ?? 'Super User' }})
        </div>
        <div class="sign-block">
            <div class="sign-line">Authorised Signatory</div>
        </div>
    </div>

    <div class="rpt-note">This is a computer-generated report. No signature required if generated electronically.</div>

</div>
</div>

{{-- Pass server data to JS --}}
<script>
const SERVER_STOCK   = @json($allStockItems ?? []);
const SERVER_OJ      = @json($oldJewelleryItems ?? []);
const SERVER_OJ_BAGS = @json($oldJewelleryBags ?? []);

function fmtW(n){ return parseFloat(n||0).toFixed(3); }
function fmtWg(n){ return fmtW(n)+'g'; }
function pad2(n){ return String(n).padStart(2,'0'); }

function nowFull(){
    const d=new Date();
    return `${pad2(d.getDate())}-${d.toLocaleString('en',{month:'short'})}-${d.getFullYear()} ${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())} ${d.getHours()>=12?'PM':'AM'}`;
}
function fmtDateDisplay(str){
    if(!str) return '-';
    const d=new Date(str);
    return `${pad2(d.getDate())}-${d.toLocaleString('en',{month:'short'})}-${d.getFullYear()}`;
}

function setDate(range){
    const now=new Date(), pad=n=>String(n).padStart(2,'0');
    const iso=d=>`${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;
    const today=iso(now);
    if(range==='today'){ document.getElementById('sc_from').value=today; document.getElementById('sc_to').value=today; }
    else if(range==='yesterday'){ const y=new Date(now); y.setDate(now.getDate()-1); const yIso=iso(y); document.getElementById('sc_from').value=yIso; document.getElementById('sc_to').value=yIso; }
    else if(range==='month'){ document.getElementById('sc_from').value=`${now.getFullYear()}-${pad(now.getMonth()+1)}-01`; document.getElementById('sc_to').value=today; }
}

function buildAndPrint(){
    const from   = document.getElementById('sc_from').value;
    const to     = document.getElementById('sc_to').value;
    const stone  = document.getElementById('sc_stone').value;
    const basis  = document.getElementById('sc_basis').value;
    const now    = nowFull();

    // ── Period label
    let periodLabel = '';
    if(from && to && from===to) periodLabel = fmtDateDisplay(from);
    else if(from && to) periodLabel = `${fmtDateDisplay(from)} to ${fmtDateDisplay(to)}`;
    else if(from) periodLabel = `From ${fmtDateDisplay(from)}`;
    else if(to) periodLabel = `Up to ${fmtDateDisplay(to)}`;
    else periodLabel = 'All Dates';

    // Update meta spans
    document.getElementById('rpt_period').textContent    = periodLabel;
    document.getElementById('rpt_stone').textContent     = stone==='NO'?'Entry Basis - NO':stone==='YES'?'Including Stone':'Excluding Stone';
    document.getElementById('rpt_basis').textContent     = basis;
    document.getElementById('rpt_stone2').textContent    = stone==='NO'?'Entry Basis And Including Inspection Stock - NO':stone;
    document.getElementById('rpt_basis2').textContent    = basis;
    document.getElementById('rpt_generated').textContent = now;
    document.getElementById('rpt_gen_footer').textContent= now;

    const weightKey = basis==='Net' ? 'net_weight' : 'gross_weight';

    // ── Filter stock items by date
    const filtered = SERVER_STOCK.filter(i=>{
        const d = i.created_date_raw || '';
        if(from && d < from) return false;
        if(to   && d > to)   return false;
        return true;
    });

    // Items BEFORE the period (opening stock)
    const beforePeriod = SERVER_STOCK.filter(i=>{
        const d = i.created_date_raw || '';
        if(!from) return false;
        return d < from;
    });

    // ── Group by metal → category
    function buildMetalSection(metal, tbodyId, tfootId){
        const metalItems = filtered.filter(i=>(i.metal_type||'').toLowerCase()===metal.toLowerCase());
        const beforeMetal = beforePeriod.filter(i=>(i.metal_type||'').toLowerCase()===metal.toLowerCase());

        // Group by category
        const catMap = {};
        metalItems.forEach(i=>{
            const k = i.category_name||'Uncategorized';
            if(!catMap[k]) catMap[k]={ name:k, items:[], before:[] };
            catMap[k].items.push(i);
        });
        // Map before items to categories
        beforeMetal.forEach(i=>{
            const k = i.category_name||'Uncategorized';
            if(!catMap[k]) catMap[k]={ name:k, items:[], before:[] };
            catMap[k].before.push(i);
        });

        const groups = Object.values(catMap).sort((a,b)=>a.name.localeCompare(b.name));
        let rows='', totOpen=0, totReceipt=0, totIssue=0, totClose=0, totPcs=0;

        groups.forEach((g,idx)=>{
            const openWt = g.before.filter(i=>i.status==='in_stock').reduce((a,i)=>a+(parseFloat(i[weightKey])||0),0);
            const receiptWt = g.items.reduce((a,i)=>a+(parseFloat(i[weightKey])||0),0);
            const issueWt  = g.items.filter(i=>i.status==='sold').reduce((a,i)=>a+(parseFloat(i[weightKey])||0),0);
            const closeWt  = openWt + receiptWt - issueWt;
            const pcs = g.items.length;
            totOpen    += openWt;
            totReceipt += receiptWt;
            totIssue   += issueWt;
            totClose   += closeWt;
            totPcs     += pcs;

            const catLabel = g.name.toUpperCase() + (pcs>0?` - (${pcs})`:'');
            rows+=`<tr>
                <td style="color:#94a3b8">${idx+1}</td>
                <td class="cat-name">${catLabel}</td>
                <td class="text-center">${pcs}</td>
                <td class="text-right wt-value">${fmtW(openWt)}</td>
                <td class="text-right wt-value">${fmtW(receiptWt)}</td>
                <td class="text-right wt-value">${fmtW(issueWt)}</td>
                <td class="text-right wt-value"><strong>${fmtW(closeWt)}</strong></td>
            </tr>`;
        });

        document.getElementById(tbodyId).innerHTML = rows || `<tr><td colspan="7" style="text-align:center;padding:10px;color:#94a3b8">No ${metal} stock in selected period</td></tr>`;
        document.getElementById(tfootId).innerHTML = groups.length ? `
            <tr class="subtotal">
                <td colspan="2" style="font-weight:700">${metal.toUpperCase()} - TOTAL</td>
                <td class="text-center">${totPcs}</td>
                <td class="text-right wt-value">${fmtW(totOpen)}</td>
                <td class="text-right wt-value">${fmtW(totReceipt)}</td>
                <td class="text-right wt-value">${fmtW(totIssue)}</td>
                <td class="text-right wt-value">${fmtW(totClose)}</td>
            </tr>` : '';

        return { open: totOpen, receipt: totReceipt, issue: totIssue, close: totClose, pcs: totPcs };
    }

    const goldData   = buildMetalSection('gold',   'gold_tbody',   'gold_tfoot');
    const silverData = buildMetalSection('silver', 'silver_tbody', 'silver_tfoot');

    // Summary boxes
    document.getElementById('sum_gold_close').textContent   = fmtWg(goldData.close);
    document.getElementById('sum_silver_close').textContent = fmtWg(silverData.close);
    document.getElementById('sum_grand_close').textContent  = fmtWg(goldData.close + silverData.close);

    // ── Old Jewellery
    const ojFiltered = SERVER_OJ.filter(i=>{
        const d = i.created_date_raw||'';
        if(from && d < from) return false;
        if(to   && d > to)   return false;
        return true;
    });

    if(ojFiltered.length===0){
        document.getElementById('oj_tbody').innerHTML = '<tr><td colspan="7" style="text-align:center;padding:10px;color:#94a3b8">No old jewellery in selected period</td></tr>';
        document.getElementById('oj_tfoot').innerHTML='';
    } else {
        // Group by metal_type
        const ojMap={};
        ojFiltered.forEach(i=>{
            const k=i.metal_type||'Unknown';
            if(!ojMap[k]) ojMap[k]=[];
            ojMap[k].push(i);
        });
        let ojRows='', ojTotGross=0, ojTotNet=0, ojTotExch=0, ojTotPcs=0;
        Object.entries(ojMap).sort().forEach(([metal,items],idx)=>{
            const gw=items.reduce((a,i)=>a+(parseFloat(i.gross_weight)||0),0);
            const nw=items.reduce((a,i)=>a+(parseFloat(i.net_weight)||0),0);
            const ev=items.reduce((a,i)=>a+(parseFloat(i.exchange_value)||0),0);
            const status=[...new Set(items.map(i=>i.status))].join(', ');
            ojTotGross+=gw; ojTotNet+=nw; ojTotExch+=ev; ojTotPcs+=items.length;
            ojRows+=`<tr>
                <td style="color:#94a3b8">${idx+1}</td>
                <td class="cat-name">${metal.toUpperCase()} OLD JEWELLERY - (${items.length})</td>
                <td class="text-center">${items.length}</td>
                <td class="text-right wt-value">${fmtW(gw)}</td>
                <td class="text-right wt-value">${fmtW(nw)}</td>
                <td class="text-right">₹${parseFloat(ev).toLocaleString('en-IN',{minimumFractionDigits:2})}</td>
                <td class="text-center"><span style="font-size:8.5pt;color:#64748b">${status}</span></td>
            </tr>`;
        });
        document.getElementById('oj_tbody').innerHTML=ojRows;
        document.getElementById('oj_tfoot').innerHTML=`
            <tr class="subtotal">
                <td colspan="2" style="font-weight:700">OLD JEWELLERY TOTAL</td>
                <td class="text-center">${ojTotPcs}</td>
                <td class="text-right wt-value">${fmtW(ojTotGross)}</td>
                <td class="text-right wt-value">${fmtW(ojTotNet)}</td>
                <td class="text-right">₹${ojTotExch.toLocaleString('en-IN',{minimumFractionDigits:2})}</td>
                <td></td>
            </tr>`;
    }

    // Grand total row (append to gold tfoot)
    const grandClose = goldData.close + silverData.close;
    const grandOpen  = goldData.open  + silverData.open;
    const grandRcpt  = goldData.receipt + silverData.receipt;
    const grandIss   = goldData.issue + silverData.issue;
    const grandPcs   = goldData.pcs + silverData.pcs;

    // Add to silver tfoot
    document.getElementById('silver_tfoot').innerHTML += `
        <tr class="grand-total">
            <td colspan="2">GRAND TOTAL (Gold + Silver)</td>
            <td class="text-center">${grandPcs}</td>
            <td class="text-right wt-value">${fmtW(grandOpen)}</td>
            <td class="text-right wt-value">${fmtW(grandRcpt)}</td>
            <td class="text-right wt-value">${fmtW(grandIss)}</td>
            <td class="text-right wt-value">${fmtW(grandClose)}</td>
        </tr>`;

    // ── Print
    setTimeout(()=>window.print(), 100);
}
</script>

</body>
</html>