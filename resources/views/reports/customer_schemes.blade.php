{{-- resources/views/reports/customer_schemes.blade.php --}}
@extends('layouts.app')
@section('title', 'Customer Scheme Report')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{--P:#905cc1;--PD:#6d3fa0;--PL:#f4eefb;--PM:#c4a0e8;
     --G:#f59e0b;--GN:#10b981;--B:#3b82f6;--R:#f87171;
     --bg:#f4f2f9;--card:#fff;--txt:#1c1830;--sub:#6b5f8a;--bdr:#e8e1f5;
     --rad:14px;--sh:0 2px 16px rgba(144,92,193,.08);}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}

/* ── Header ── */
.rp-head{background:linear-gradient(135deg,#1c1830 0%,#2e1a52 60%,#3d2070 100%);
    border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;
    border:1px solid rgba(144,92,193,.3);box-shadow:0 6px 32px rgba(144,92,193,.2);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:var(--PM);}

/* ── Filter Bar ── */
.fbar{background:var(--card);border-radius:var(--rad);padding:16px 20px;
    box-shadow:var(--sh);border:1px solid var(--bdr);margin-bottom:18px;}
.frow{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.flabel{font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);margin-bottom:5px;}
.f-inp,.f-sel{border:1.5px solid var(--bdr);border-radius:9px;padding:7px 12px;
    font-size:13px;background:var(--bg);color:var(--txt);font-family:'Outfit',sans-serif;}
.f-inp:focus,.f-sel:focus{border-color:var(--P);outline:none;box-shadow:0 0 0 3px rgba(144,92,193,.12);}
.ppills{display:flex;flex-wrap:wrap;gap:5px;}
.pp{padding:6px 14px;border-radius:30px;font-size:12px;font-weight:600;
    border:1.5px solid var(--bdr);background:var(--bg);color:var(--sub);
    cursor:pointer;transition:all .15s;white-space:nowrap;}
.pp:hover{background:var(--PL);border-color:var(--PM);color:var(--PD);}
.pp.on{background:var(--P);border-color:var(--P);color:#fff;}
.btn-f{background:var(--P);color:#fff;border:none;border-radius:9px;
    padding:8px 20px;font-size:13px;font-weight:700;cursor:pointer;}
.btn-f:hover{background:var(--PD);}
.btn-ex{background:#10b981;color:#fff;border:none;border-radius:9px;
    padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-ex:hover{background:#059669;color:#fff;}
.crow{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;}
.d-inp{border:1.5px solid var(--bdr);border-radius:9px;padding:6px 11px;
    font-size:13px;background:var(--bg);color:var(--txt);max-width:148px;}
.stoggle{display:flex;border:1.5px solid var(--bdr);border-radius:9px;overflow:hidden;background:var(--bg);}
.stoggle button{padding:7px 14px;font-size:12px;font-weight:600;border:none;
    background:transparent;color:var(--sub);cursor:pointer;transition:all .15s;}
.stoggle button.on{background:var(--P);color:#fff;}

/* ── View Toggle ── */
.vtoggle{display:flex;background:var(--bg);border:1.5px solid var(--bdr);border-radius:10px;overflow:hidden;margin-bottom:18px;}
.vt-btn{flex:1;padding:10px 20px;font-size:13px;font-weight:700;border:none;
    background:transparent;color:var(--sub);cursor:pointer;transition:all .2s;
    display:flex;align-items:center;justify-content:center;gap:6px;}
.vt-btn.on{background:var(--P);color:#fff;}
.vt-btn:hover:not(.on){background:var(--PL);color:var(--PD);}

/* ── KPI Grid ── */
.sgrid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1100px){.sgrid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.sgrid{grid-template-columns:repeat(2,1fr)}}
.sc{border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);
    border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-p{background:linear-gradient(135deg,#f4eefb,#eaddf6);border-color:#d9bff0;}.sc-p::after{background:var(--P);}
.sc-g{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-g::after{background:var(--G);}
.sc-n{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-n::after{background:var(--GN);}
.sc-b{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-b::after{background:var(--B);}
.sc-r{background:linear-gradient(135deg,#fff1f2,#fee2e2);border-color:#fecaca;}.sc-r::after{background:var(--R);}
.sc-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:11px;}
.sc-p .sc-ico{background:rgba(144,92,193,.15);color:var(--P);}
.sc-g .sc-ico{background:rgba(245,158,11,.15);color:#d97706;}
.sc-n .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-b .sc-ico{background:rgba(59,130,246,.15);color:#2563eb;}
.sc-r .sc-ico{background:rgba(248,113,113,.15);color:#dc2626;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:4px;}

/* ── Overdue banner ── */
.overdue-bar{background:#fff7ed;border:1px solid #fed7aa;border-radius:var(--rad);
    padding:12px 18px;margin-bottom:18px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;}

/* ── Breakdown cards ── */
.break-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;}
@media(max-width:768px){.break-grid{grid-template-columns:1fr}}
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-p{background:var(--PL);color:var(--P)}.i-g{background:#fef3c7;color:#d97706}
.i-n{background:#d1fae5;color:#059669}.i-b{background:#dbeafe;color:#2563eb}
.i-r{background:#fee2e2;color:#dc2626}
.br{display:flex;justify-content:space-between;align-items:center;padding:10px 18px;border-bottom:1px solid var(--bdr);}
.br:last-child{border:none}
.br-pill{font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px;}
.empty-state{padding:40px;text-align:center;color:var(--sub);}

/* ── Status badges ── */
.sb{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.sb-active{background:#d1fae5;color:#065f46}
.sb-completed{background:#dbeafe;color:#1e40af}
.sb-closed{background:#fef3c7;color:#92400e}
.sb-defaulted{background:#fee2e2;color:#991b1b}
.sb-hold{background:#f1f5f9;color:#475569}

/* ── Payment method badges ── */
.pm{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.pm-cash{background:#d1fae5;color:#065f46}
.pm-upi{background:var(--PL);color:var(--PD)}
.pm-card{background:#dbeafe;color:#1e40af}
.pm-bank{background:#fef3c7;color:#92400e}
.pm-cheque{background:#f1f5f9;color:#475569}

/* ── Table ── */
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#faf8ff;}
.late-tag{display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;
    padding:2px 7px;border-radius:10px;background:#fee2e2;color:#991b1b;margin-left:4px;}

/* ── Progress bar ── */
.prog-wrap{height:6px;background:#f0f0f0;border-radius:4px;overflow:hidden;margin-top:4px;width:80px;}
.prog-fill{height:100%;border-radius:4px;background:var(--P);}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Customer Scheme Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">🥇 Customer Scheme Report</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp;
                @if($view === 'payments')
                    {{ $totalPayments }} payments &nbsp;·&nbsp; ₹{{ number_format($totalAmountCollected, 0) }} collected
                @else
                    {{ $totalEnrollments }} enrollments &nbsp;·&nbsp; {{ $activeCount }} active
                @endif
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- ── Overdue Warning (Enrollments view) ── --}}
@if($view === 'enrollments' && $overdueCount > 0)
<div class="overdue-bar">
    <div style="width:36px;height:36px;border-radius:9px;background:#fed7aa;display:flex;align-items:center;justify-content:center;color:#c2410c;font-size:15px;flex-shrink:0;">
        <i class="feather-alert-triangle"></i>
    </div>
    <div class="flex-grow-1">
        <div style="font-weight:700;color:#c2410c;font-size:13px;">⚠️ {{ $overdueCount }} Overdue Enrollment(s)</div>
        <div style="font-size:12px;color:#ea580c;">Some active enrollments have missed their next due date. Follow up required.</div>
    </div>
</div>
@endif

{{-- ── Filter Bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.customer-schemes') }}" id="schemeForm">
        <input type="hidden" name="view" value="{{ $view }}">

        <div class="ppills mb-3">
            @foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week',
                      'last_week'=>'Last Week','this_month'=>'This Month','last_month'=>'Last Month',
                      'this_year'=>'This Year','last_year'=>'Last Year','custom'=>'📅 Custom'] as $k=>$l)
            <button type="button" class="pp {{ $period === $k ? 'on' : '' }}" onclick="setPeriod('{{ $k }}')">{{ $l }}</button>
            @endforeach
        </div>
        <input type="hidden" name="period" id="periodInput" value="{{ $period }}">
        <div id="crow" class="{{ $period === 'custom' ? '' : 'd-none' }} crow mb-3">
            <input type="date" name="date_from" class="d-inp" value="{{ $dateFrom ?? $from }}" onchange="this.form.submit()">
            <span style="color:var(--sub)">→</span>
            <input type="date" name="date_to" class="d-inp" value="{{ $dateTo ?? $to }}" onchange="this.form.submit()">
        </div>
        <div class="frow">
            {{-- Scheme filter --}}
            <div>
                <div class="flabel">Scheme</div>
                <select name="scheme_id" class="f-sel" onchange="this.form.submit()">
                    <option value="all" {{ $schemeId === 'all' ? 'selected' : '' }}>All Schemes</option>
                    @foreach($availableSchemes as $gs)
                    <option value="{{ $gs->id }}" {{ $schemeId == $gs->id ? 'selected' : '' }}>{{ $gs->scheme_name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Status filter (Enrollments only) --}}
            @if($view === 'enrollments')
            <div>
                <div class="flabel">Status</div>
                <select name="status" class="f-sel" onchange="this.form.submit()">
                    <option value="all"         {{ $status === 'all'         ? 'selected' : '' }}>All Status</option>
                    <option value="active"      {{ $status === 'active'      ? 'selected' : '' }}>Active</option>
                    <option value="completed"   {{ $status === 'completed'   ? 'selected' : '' }}>Completed</option>
                    <option value="closed_early"{{ $status === 'closed_early'? 'selected' : '' }}>Closed Early</option>
                    <option value="defaulted"   {{ $status === 'defaulted'   ? 'selected' : '' }}>Defaulted</option>
                    <option value="on_hold"     {{ $status === 'on_hold'     ? 'selected' : '' }}>On Hold</option>
                </select>
            </div>
            @endif

            {{-- Payment Method filter (Payments only) --}}
            @if($view === 'payments')
            <div>
                <div class="flabel">Payment Method</div>
                <select name="pay_method" class="f-sel" onchange="this.form.submit()">
                    <option value="all"           {{ $payMethod === 'all'           ? 'selected' : '' }}>All Methods</option>
                    <option value="cash"          {{ $payMethod === 'cash'          ? 'selected' : '' }}>Cash</option>
                    <option value="upi"           {{ $payMethod === 'upi'           ? 'selected' : '' }}>UPI</option>
                    <option value="card"          {{ $payMethod === 'card'          ? 'selected' : '' }}>Card</option>
                    <option value="bank_transfer" {{ $payMethod === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="cheque"        {{ $payMethod === 'cheque'        ? 'selected' : '' }}>Cheque</option>
                </select>
            </div>
            @endif

            {{-- Search By --}}
            <div>
                <div class="flabel">Search By</div>
                <div class="stoggle">
                    <button type="button" id="btn-enrollment"
                        class="{{ $searchBy === 'enrollment' ? 'on' : '' }}"
                        onclick="setSearchBy('enrollment')">
                        {{ $view === 'payments' ? 'Receipt / Enroll No' : 'Enrollment No' }}
                    </button>
                    <button type="button" id="btn-customer"
                        class="{{ $searchBy === 'customer' ? 'on' : '' }}"
                        onclick="setSearchBy('customer')">Customer</button>
                </div>
                <input type="hidden" name="search_by" id="searchByInput" value="{{ $searchBy }}">
            </div>
            <div class="flex-grow-1">
                <div class="flabel">Search</div>
                <input type="text" name="search" class="f-inp w-100"
                       placeholder="{{ $searchBy === 'customer' ? 'Customer name or phone…' : ($view === 'payments' ? 'Receipt or enrollment no…' : 'Enrollment no…') }}"
                       value="{{ $search }}">
            </div>
            <button type="submit" class="btn-f">
                <i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:5px;"></i>Search
            </button>
        </div>
    </form>
</div>

{{-- ── View Toggle ── --}}
<div class="vtoggle">
    <button class="vt-btn {{ $view === 'enrollments' ? 'on' : '' }}"
        onclick="switchView('enrollments')">
        <i class="feather-users"></i> Enrollments ({{ $totalEnrollments }})
    </button>
    <button class="vt-btn {{ $view === 'payments' ? 'on' : '' }}"
        onclick="switchView('payments')">
        <i class="feather-credit-card"></i> Payments ({{ $totalPayments }})
    </button>
</div>


{{-- ═══════════════════════════════════════════
     ENROLLMENTS VIEW
═══════════════════════════════════════════ --}}
@if($view === 'enrollments')

{{-- ── Enrollment KPI Cards ── --}}
<div class="sgrid">
    <div class="sc sc-p">
        <div class="sc-ico"><i class="feather-users"></i></div>
        <div class="sc-lbl">Total Enrollments</div>
        <div class="sc-val">{{ $totalEnrollments }}</div>
        <div class="sc-sub">{{ $activeCount }} active</div>
    </div>
    <div class="sc sc-n">
        <div class="sc-ico"><i class="feather-dollar-sign"></i></div>
        <div class="sc-lbl">Total Paid Amount</div>
        <div class="sc-val">₹{{ number_format($totalPaidAmount, 2) }}</div>
        <div class="sc-sub">{{ $completedCount }} completed</div>
    </div>
    <div class="sc sc-g">
        <div class="sc-ico"><i class="feather-zap"></i></div>
        <div class="sc-lbl">Gold Accumulated</div>
        <div class="sc-val">{{ number_format($totalGoldAccum, 3) }} g</div>
        <div class="sc-sub">Across all enrollments</div>
    </div>
    <div class="sc sc-b">
        <div class="sc-ico"><i class="feather-briefcase"></i></div>
        <div class="sc-lbl">Cash Accumulated</div>
        <div class="sc-val">₹{{ number_format($totalCashAccum, 2) }}</div>
        <div class="sc-sub">Cash-mode schemes</div>
    </div>
    <div class="sc sc-r">
        <div class="sc-ico"><i class="feather-alert-circle"></i></div>
        <div class="sc-lbl">Overdue</div>
        <div class="sc-val">{{ $overdueCount }}</div>
        <div class="sc-sub">{{ $defaultedCount }} defaulted</div>
    </div>
</div>

{{-- ── Breakdown: Status + Scheme ── --}}
<div class="break-grid">
    {{-- Status Breakdown --}}
    <div class="dc">
        <div class="dh">
            <div class="dt"><div class="di i-p"><i class="feather-pie-chart"></i></div> Status Breakdown</div>
        </div>
        @forelse($statusBreak as $sb)
        @php
            $sbCls = match($sb['status']) {
                'active'       => 'sb-active',
                'completed'    => 'sb-completed',
                'closed_early' => 'sb-closed',
                'defaulted'    => 'sb-defaulted',
                default        => 'sb-hold',
            };
            $sbLabel = match($sb['status']) {
                'active'       => 'Active',
                'completed'    => 'Completed',
                'closed_early' => 'Closed Early',
                'defaulted'    => 'Defaulted',
                'on_hold'      => 'On Hold',
                default        => ucfirst($sb['status']),
            };
        @endphp
        <div class="br">
            <div>
                <span class="sb {{ $sbCls }}">{{ $sbLabel }}</span>
                <span style="font-size:11px;color:var(--sub);margin-left:6px;">
                    {{ $sb['count'] }} enrollments
                    @if($sb['gold_gm'] > 0) &nbsp;·&nbsp; {{ $sb['gold_gm'] }}g gold @endif
                </span>
            </div>
            <span style="font-weight:800;color:var(--txt);">₹{{ number_format($sb['paid_amount'], 2) }}</span>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>

    {{-- Scheme Breakdown --}}
    <div class="dc">
        <div class="dh">
            <div class="dt"><div class="di i-g"><i class="feather-layers"></i></div> Scheme Breakdown</div>
        </div>
        @forelse($schemeBreak as $sb)
        <div class="br">
            <div>
                <span class="br-pill mp-g">{{ $sb['scheme'] }}</span>
                <span style="font-size:11px;color:var(--sub);margin-left:6px;">
                    {{ $sb['count'] }} enrollments
                    @if($sb['gold_gm'] > 0) &nbsp;·&nbsp; {{ $sb['gold_gm'] }}g gold @endif
                </span>
            </div>
            <span style="font-weight:800;color:var(--txt);">₹{{ number_format($sb['paid_amount'], 2) }}</span>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>
</div>

{{-- ── Enrollments Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-p"><i class="feather-list"></i></div>
            All Enrollments ({{ $totalEnrollments }})
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
            <i class="feather-download"></i> Export
        </a>
    </div>

    @if($enrollments->isEmpty())
    <div class="empty-state">
        <i class="feather-users" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No enrollments found
    </div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Enrollment No</th>
                    <th>Customer</th>
                    <th>Scheme</th>
                    <th>Start Date</th>
                    <th class="text-center">Installment</th>
                    <th class="text-center">Progress</th>
                    <th class="text-end">Paid Amt</th>
                    <th class="text-center">Gold (g)</th>
                    <th>Next Due</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($enrollments as $i => $e)
                @php
                    $sbCls = match($e->status) {
                        'active'       => 'sb-active',
                        'completed'    => 'sb-completed',
                        'closed_early' => 'sb-closed',
                        'defaulted'    => 'sb-defaulted',
                        default        => 'sb-hold',
                    };
                    $isOverdue = $e->is_overdue;
                @endphp
                <tr style="{{ $isOverdue ? 'background:#fff7ed;' : '' }}">
                    <td style="color:var(--sub);font-size:12px;">{{ $i + 1 }}</td>
                    <td>
                        <span style="font-weight:700;color:var(--P);">{{ $e->enrollment_no }}</span>
                    </td>
                    <td>
                        <div style="font-weight:600;">{{ $e->customer?->name ?? '—' }}</div>
                        @if($e->customer?->phone)
                        <div style="font-size:11px;color:var(--sub);">{{ $e->customer->phone }}</div>
                        @endif
                    </td>
                    <td style="font-size:12px;font-weight:600;">{{ $e->scheme?->name ?? '—' }}</td>
                    <td style="color:var(--sub);font-size:12px;">{{ $e->start_date?->format('d M Y') }}</td>
                    <td class="text-center" style="font-weight:700;">₹{{ number_format($e->installment_amount, 2) }}</td>
                    <td class="text-center">
                        <div style="font-size:11px;color:var(--sub);">{{ $e->total_paid_count }} / {{ $e->total_months }}</div>
                        <div class="prog-wrap">
                            <div class="prog-fill" style="width:{{ $e->progress_percent }}%;"></div>
                        </div>
                        <div style="font-size:10px;font-weight:700;color:var(--P);">{{ $e->progress_percent }}%</div>
                    </td>
                    <td class="text-end" style="font-weight:800;color:var(--GN);">
                        ₹{{ number_format($e->total_paid_amount, 2) }}
                    </td>
                    <td class="text-center" style="font-size:12px;font-weight:700;color:#d97706;">
                        {{ $e->gold_accumulated_gm > 0 ? number_format($e->gold_accumulated_gm, 3) . 'g' : '—' }}
                    </td>
                    <td style="font-size:12px;">
                        @if($e->next_due_date)
                            <span style="color:{{ $isOverdue ? '#dc2626' : 'var(--sub)' }};font-weight:{{ $isOverdue ? '700' : '400' }};">
                                {{ $e->next_due_date->format('d M Y') }}
                                @if($isOverdue)<span class="late-tag">Overdue</span>@endif
                            </span>
                        @else
                            <span style="color:var(--sub);">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="sb {{ $sbCls }}">{{ $e->status_label }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="6" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--PD);">
                        TOTAL ({{ $totalEnrollments }})
                    </td>
                    <td class="text-center" style="font-weight:700;padding:12px 14px;color:var(--PD);">
                        —
                    </td>
                    <td class="text-end" style="font-weight:900;color:var(--P);font-size:15px;padding:12px 14px;">
                        ₹{{ number_format($totalPaidAmount, 2) }}
                    </td>
                    <td class="text-center" style="font-weight:800;color:#d97706;padding:12px 14px;">
                        {{ number_format($totalGoldAccum, 3) }}g
                    </td>
                    <td colspan="2" style="padding:12px 14px;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>

@endif {{-- end enrollments view --}}


{{-- ═══════════════════════════════════════════
     PAYMENTS VIEW
═══════════════════════════════════════════ --}}
@if($view === 'payments')

{{-- ── Payment KPI Cards ── --}}
<div class="sgrid">
    <div class="sc sc-p">
        <div class="sc-ico"><i class="feather-credit-card"></i></div>
        <div class="sc-lbl">Total Payments</div>
        <div class="sc-val">{{ $totalPayments }}</div>
        <div class="sc-sub">Avg ₹{{ number_format($avgPaymentAmt, 0) }} / payment</div>
    </div>
    <div class="sc sc-n">
        <div class="sc-ico"><i class="feather-dollar-sign"></i></div>
        <div class="sc-lbl">Amount Collected</div>
        <div class="sc-val">₹{{ number_format($totalAmountCollected, 2) }}</div>
        <div class="sc-sub">Incl. late fees</div>
    </div>
    <div class="sc sc-g">
        <div class="sc-ico"><i class="feather-zap"></i></div>
        <div class="sc-lbl">Gold Credited</div>
        <div class="sc-val">{{ number_format($totalGoldCredited, 3) }} g</div>
        <div class="sc-sub">This period</div>
    </div>
    <div class="sc sc-b">
        <div class="sc-ico"><i class="feather-briefcase"></i></div>
        <div class="sc-lbl">Cash Credited</div>
        <div class="sc-val">₹{{ number_format($totalCashCredited, 2) }}</div>
        <div class="sc-sub">Cash-mode schemes</div>
    </div>
    <div class="sc sc-r">
        <div class="sc-ico"><i class="feather-clock"></i></div>
        <div class="sc-lbl">Late Fees</div>
        <div class="sc-val">₹{{ number_format($totalLateFees, 2) }}</div>
        <div class="sc-sub">{{ $latePaymentsCount }} late payments</div>
    </div>
</div>

{{-- ── Payment Method Breakdown ── --}}
@php
    $pmColors = [
        'cash'          => ['#059669','#d1fae5','#065f46','💵'],
        'upi'           => ['#7c3aed','#ede9fe','#4c1d95','📱'],
        'card'          => ['#2563eb','#dbeafe','#1e40af','💳'],
        'bank_transfer' => ['#d97706','#fef3c7','#92400e','🏦'],
        'cheque'        => ['#475569','#f1f5f9','#1e293b','📄'],
    ];
@endphp
@if($payMethodBreak->isNotEmpty())
<div style="margin-bottom:10px;">
    <div style="font-size:13px;font-weight:700;color:var(--sub);text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px;">
        💳 Payment Method Breakdown
    </div>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:18px;">
    @foreach($payMethodBreak as $pm)
    @php
        [$barColor, $bgColor, $textColor, $emoji] = $pmColors[$pm['method']] ?? ['#6b7280','#f3f4f6','#374151','💰'];
        $pct = $totalAmountCollected > 0 ? min(100, round(($pm['amount'] / $totalAmountCollected) * 100, 1)) : 0;
    @endphp
    <div style="background:var(--card);border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);border:1.5px solid {{ $bgColor }};">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
            <span style="font-size:22px;">{{ $emoji }}</span>
            <span style="font-size:10px;font-weight:700;padding:3px 9px;border-radius:20px;background:{{ $bgColor }};color:{{ $textColor }};">{{ $pct }}%</span>
        </div>
        <div style="font-size:11px;font-weight:700;color:var(--sub);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;">
            {{ ucwords(str_replace('_',' ',$pm['method'])) }}
        </div>
        <div style="font-size:22px;font-weight:900;color:{{ $barColor }};margin-bottom:8px;">
            ₹{{ number_format($pm['amount'], 2) }}
        </div>
        <div style="height:5px;background:#f0f0f0;border-radius:4px;overflow:hidden;">
            <div style="width:{{ $pct }}%;height:100%;background:{{ $barColor }};border-radius:4px;"></div>
        </div>
        <div style="font-size:11px;color:var(--sub);margin-top:6px;">{{ $pm['count'] }} payments</div>
    </div>
    @endforeach
</div>
@endif

{{-- ── Payments Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-b"><i class="feather-list"></i></div>
            All Payments ({{ $totalPayments }})
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
            <i class="feather-download"></i> Export
        </a>
    </div>

    @if($payments->isEmpty())
    <div class="empty-state">
        <i class="feather-credit-card" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No payments found
    </div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Receipt No</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Enrollment No</th>
                    <th>Scheme</th>
                    <th class="text-center">Installment #</th>
                    <th>Method</th>
                    <th class="text-end">Amount</th>
                    <th class="text-center">Gold (g)</th>
                    <th class="text-end">Late Fee</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payments as $i => $p)
                @php
                    $pmCls = match($p->payment_method) {
                        'cash'          => 'pm-cash',
                        'upi'           => 'pm-upi',
                        'card'          => 'pm-card',
                        'bank_transfer' => 'pm-bank',
                        'cheque'        => 'pm-cheque',
                        default         => 'pm-bank',
                    };
                    $pmIcon = match($p->payment_method) {
                        'cash'          => '💵',
                        'upi'           => '📱',
                        'card'          => '💳',
                        'bank_transfer' => '🏦',
                        'cheque'        => '📄',
                        default         => '💰',
                    };
                @endphp
                <tr style="{{ $p->is_late ? 'background:#fff7ed;' : '' }}">
                    <td style="color:var(--sub);font-size:12px;">{{ $i + 1 }}</td>
                    <td style="font-weight:700;color:var(--P);">{{ $p->receipt_no }}</td>
                    <td style="color:var(--sub);font-size:12px;">{{ $p->payment_date?->format('d M Y') }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $p->customer?->name ?? '—' }}</div>
                        @if($p->customer?->phone)
                        <div style="font-size:11px;color:var(--sub);">{{ $p->customer->phone }}</div>
                        @endif
                    </td>
                    <td style="font-size:12px;font-weight:600;color:var(--sub);">
                        {{ $p->customerScheme?->enrollment_no ?? '—' }}
                    </td>
                    <td style="font-size:12px;">{{ $p->customerScheme?->scheme?->name ?? '—' }}</td>
                    <td class="text-center" style="font-weight:700;">
                        #{{ $p->installment_no }}
                        @if($p->is_late)
                        <span class="late-tag">{{ $p->late_days }}d late</span>
                        @endif
                    </td>
                    <td>
                        <span class="pm {{ $pmCls }}">{{ $pmIcon }} {{ $p->payment_method_label }}</span>
                    </td>
                    <td class="text-end" style="font-weight:800;color:var(--GN);">
                        ₹{{ number_format($p->amount_paid, 2) }}
                    </td>
                    <td class="text-center" style="font-size:12px;font-weight:700;color:#d97706;">
                        {{ ($p->gold_grams_credited ?? 0) > 0 ? number_format($p->gold_grams_credited, 3) . 'g' : '—' }}
                    </td>
                    <td class="text-end" style="font-size:12px;color:var(--R);">
                        {{ ($p->late_fee ?? 0) > 0 ? '₹'.number_format($p->late_fee, 2) : '—' }}
                    </td>
                    <td>
                        <span class="sb {{ match($p->status) {
                            'paid'      => 'sb-active',
                            'pending'   => 'sb-closed',
                            'refunded'  => 'sb-completed',
                            default     => 'sb-hold',
                        } }}">{{ ucfirst($p->status) }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="7" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--PD);">
                        TOTAL ({{ $totalPayments }})
                    </td>
                    <td style="padding:12px 14px;"></td>
                    <td class="text-end" style="font-weight:900;color:var(--P);font-size:15px;padding:12px 14px;">
                        ₹{{ number_format($totalAmountCollected, 2) }}
                    </td>
                    <td class="text-center" style="font-weight:800;color:#d97706;padding:12px 14px;">
                        {{ number_format($totalGoldCredited, 3) }}g
                    </td>
                    <td class="text-end" style="font-weight:700;color:var(--R);padding:12px 14px;">
                        ₹{{ number_format($totalLateFees, 2) }}
                    </td>
                    <td style="padding:12px 14px;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>

@endif {{-- end payments view --}}

</div>
@endsection

@push('scripts')
<script>
function setPeriod(k) {
    document.getElementById('periodInput').value = k;
    document.getElementById('crow').classList.toggle('d-none', k !== 'custom');
    document.querySelectorAll('.pp').forEach(b => b.classList.remove('on'));
    event.target.classList.add('on');
    if (k !== 'custom') document.getElementById('schemeForm').submit();
}
function setSearchBy(v) {
    document.getElementById('searchByInput').value = v;
    document.getElementById('btn-enrollment').classList.toggle('on', v === 'enrollment');
    document.getElementById('btn-customer').classList.toggle('on', v === 'customer');
    document.getElementById('schemeForm').submit();
}
function switchView(v) {
    const url = new URL(window.location.href);
    url.searchParams.set('view', v);
    window.location.href = url.toString();
}
</script>
@endpush