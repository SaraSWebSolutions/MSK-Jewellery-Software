@extends('layouts.app')
@section('title', 'Activity Logs')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- Detail offcanvas --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="logDetailCanvas" style="width:min(520px,100vw);">
    <div class="offcanvas-header py-3"
         style="background:linear-gradient(135deg,#1e3a5f,#2d5986);">
        <div>
            <h6 class="fw-bold text-white mb-0"><i class="feather-clock me-2"></i>Log Detail</h6>
            <div class="fs-11 text-white opacity-70 mt-1" id="logDetailSubtitle"></div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto"
                data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-4" id="logDetailBody">
        <div class="text-center py-5 text-muted">Loading...</div>
    </div>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Activity Logs</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Activity Logs</li>
        </ul>
    </div>
</div>

<div class="main-content">

    {{-- ── Summary Cards ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2">
            <div class="log-stat-card">
                <div class="log-stat-num">{{ number_format($summary->total) }}</div>
                <div class="log-stat-lbl">Total</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="log-stat-card" style="border-top:3px solid #10b981;">
                <div class="log-stat-num" style="color:#059669;">{{ number_format($summary->today_count) }}</div>
                <div class="log-stat-lbl">Today</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="log-stat-card" style="border-top:3px solid #3b82f6;">
                <div class="log-stat-num" style="color:#1d4ed8;">{{ number_format($summary->created_count) }}</div>
                <div class="log-stat-lbl">Created</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="log-stat-card" style="border-top:3px solid #7c3aed;">
                <div class="log-stat-num" style="color:#7c3aed;">{{ number_format($summary->edited_count) }}</div>
                <div class="log-stat-lbl">Edited</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="log-stat-card" style="border-top:3px solid #ef4444;">
                <div class="log-stat-num" style="color:#dc2626;">{{ number_format($summary->deleted_count) }}</div>
                <div class="log-stat-lbl">Deleted</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="log-stat-card" style="border-top:3px solid #f59e0b;">
                <div class="log-stat-num" style="color:#d97706;">{{ number_format($summary->payment_count) }}</div>
                <div class="log-stat-lbl">Payments</div>
            </div>
        </div>
    </div>

    {{-- ── Filters ── --}}
    <form method="GET" action="{{ route('activity-logs.index') }}">
        <div class="card mb-3 border-0 shadow-sm">
            <div class="card-body py-2 px-3">
                <div class="d-flex flex-wrap gap-2 align-items-center">

                    <div class="input-group input-group-sm" style="max-width:240px;">
                        <span class="input-group-text bg-transparent border-end-0">
                            <i class="feather-search fs-13 text-muted"></i>
                        </span>
                        <input type="text" name="q" class="form-control border-start-0 ps-0"
                               placeholder="Record / user / note..."
                               value="{{ request('q') }}">
                    </div>

                    <select name="module" class="form-select form-select-sm" style="max-width:140px"
                            onchange="this.form.submit()">
                        <option value="all" {{ request('module','all') === 'all' ? 'selected' : '' }}>All Modules</option>
                        @foreach(['created'=>'Created','edited'=>'Edited','deleted'=>'Deleted','payment'=>'Payment','split'=>'Split','status_change'=>'Status Change'] as $v=>$l)
                        <option value="{{ $v }}" {{ request('module') === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>

                    <select name="action" class="form-select form-select-sm" style="max-width:140px"
                            onchange="this.form.submit()">
                        <option value="all" {{ request('action','all') === 'all' ? 'selected' : '' }}>All Actions</option>
                        @foreach(['created'=>'Created','edited'=>'Edited','deleted'=>'Deleted','payment'=>'Payment','split'=>'Split','status_change'=>'Status Change'] as $v=>$l)
                        <option value="{{ $v }}" {{ request('action') === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>

                    <select name="user_id" class="form-select form-select-sm" style="max-width:160px"
                            onchange="this.form.submit()">
                        <option value="all" {{ request('user_id','all') === 'all' ? 'selected' : '' }}>All Users</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>

                    <input type="date" name="date_from" class="form-control form-control-sm"
                           style="max-width:140px;" value="{{ request('date_from') }}">
                    <input type="date" name="date_to" class="form-control form-control-sm"
                           style="max-width:140px;" value="{{ request('date_to') }}">

                    {{-- Per page --}}
                    <select name="per_page" class="form-select form-select-sm" style="max-width:110px"
                            onchange="this.form.submit()">
                        @foreach([25, 50, 100, 200] as $pp)
                        <option value="{{ $pp }}" {{ request('per_page', 50) == $pp ? 'selected' : '' }}>
                            {{ $pp }} / page
                        </option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="feather-filter me-1"></i>Filter
                    </button>

                    @if(request()->hasAny(['q','module','action','user_id','date_from','date_to']))
                    <a href="{{ route('activity-logs.index') }}" class="btn btn-sm btn-light">
                        <i class="feather-x me-1"></i>Clear
                    </a>
                    @endif

                    <span class="ms-auto text-muted fs-12">
                        {{ number_format($logs->total()) }} record(s)
                    </span>
                </div>
            </div>
        </div>
    </form>

    {{-- ── Table ── --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:13px;">
                    <thead>
                        <tr style="background:#f8fafc;">
                            <th class="log-th">#</th>
                            <th class="log-th">Date & Time</th>
                            <th class="log-th">Module</th>
                            <th class="log-th">Action</th>
                            <th class="log-th">Record</th>
                            <th class="log-th">User</th>
                            <th class="log-th">Note</th>
                            <th class="log-th">Changes</th>
                            <th class="log-th text-end">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $i => $log)
                        @php
                            $ac = $log->action_color;
                            $mc = $log->module_color;
                            $logDate = $log->created_at->format('d M Y');
                            $logTime = $log->created_at->format('g:i:s A');

                            // ✅ FIX: Helper to safely convert any value to a display string.
                            // Quotation logs (and others) may store arrays as field values
                            // (e.g. items, tags, products). Casting them directly to string
                            // causes: htmlspecialchars(): Argument #1 must be of type string, array given
                            $safeStr = function($val, $limit = 15): string {
                                if (is_null($val))   return '—';
                                if (is_array($val))  return '[' . count($val) . ' item' . (count($val) !== 1 ? 's' : '') . ']';
                                if (is_bool($val))   return $val ? 'true' : 'false';
                                return \Str::limit((string) $val, $limit);
                            };
                        @endphp
                        <tr>
                            <td class="log-td text-muted">{{ $logs->firstItem() + $i }}</td>

                            <td class="log-td" style="white-space:nowrap;">
                                <div class="fw-semibold fs-13">{{ $logDate }}</div>
                                <div class="fs-11 text-muted">{{ $logTime }}</div>
                            </td>

                            <td class="log-td">
                                <span class="log-badge"
                                      style="background:{{ $mc[0] }};color:{{ $mc[1] }};">
                                    {{ ucfirst($log->module) }}
                                </span>
                            </td>

                            <td class="log-td">
                                <span class="log-badge"
                                      style="background:{{ $ac[0] }};color:{{ $ac[1] }};">
                                    {{ ucfirst(str_replace('_', ' ', $log->action)) }}
                                </span>
                            </td>

                            <td class="log-td">
                                <span class="log-record-badge">{{ $log->record_label }}</span>
                            </td>

                            <td class="log-td">
                                <div class="fw-semibold">{{ $log->user_name ?? '—' }}</div>
                                <div class="fs-11 text-muted">{{ $log->ip_address ?? '' }}</div>
                            </td>

                            <td class="log-td" style="max-width:160px;">
                                <span class="text-muted fs-12" style="word-break:break-word;">
                                    {{ $log->note ?? '—' }}
                                </span>
                            </td>

                            <td class="log-td" style="max-width:260px;">
                                @if($log->old_values || $log->new_values)
                                @php
                                    $fields = array_keys(array_merge($log->old_values ?? [], $log->new_values ?? []));
                                    $show   = array_slice($fields, 0, 3);
                                    $extra  = count($fields) - count($show);
                                @endphp
                                <div style="font-size:11px;">
                                    @foreach($show as $field)
                                    @php
                                        $oldVal = $log->old_values[$field] ?? null;
                                        $newVal = $log->new_values[$field] ?? null;
                                        $oldStr = $safeStr($oldVal);
                                        $newStr = $safeStr($newVal);
                                    @endphp
                                    <div style="display:flex;align-items:center;gap:4px;margin-bottom:3px;flex-wrap:wrap;">
                                        <span class="log-field-chip">{{ str_replace('_', ' ', $field) }}</span>
                                        @if(isset($log->old_values[$field]))
                                        <span class="log-old-chip" title="{{ $oldStr }}">{{ $oldStr }}</span>
                                        <span style="color:#94a3b8;font-size:10px;">→</span>
                                        @endif
                                        @if(isset($log->new_values[$field]))
                                        <span class="log-new-chip" title="{{ $newStr }}">{{ $newStr }}</span>
                                        @endif
                                    </div>
                                    @endforeach
                                    @if($extra > 0)
                                    <span class="log-badge"
                                          style="background:#f1f5f9;color:#64748b;cursor:pointer;"
                                          onclick="viewLogDetail({{ $log->id }})">
                                        +{{ $extra }} more
                                    </span>
                                    @endif
                                </div>
                                @else
                                <span class="text-muted fs-12">—</span>
                                @endif
                            </td>

                            <td class="log-td text-end">
                                <button onclick="viewLogDetail({{ $log->id }})"
                                        class="btn btn-sm"
                                        style="font-size:11px;padding:4px 10px;
                                               border:1px solid #e5e7eb;border-radius:6px;
                                               background:#fff;color:#374151;">
                                    <i class="feather-eye fs-11"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="feather-clock d-block mb-2" style="font-size:36px;opacity:.2;"></i>
                                No activity logs found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ── Pagination ── --}}
            @if($logs->hasPages())
            <div class="px-4 py-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">

                <div class="text-muted fs-12">
                    Showing
                    <strong>{{ number_format($logs->firstItem()) }}</strong>
                    –
                    <strong>{{ number_format($logs->lastItem()) }}</strong>
                    of
                    <strong>{{ number_format($logs->total()) }}</strong>
                    records
                    &nbsp;·&nbsp;
                    Page <strong>{{ $logs->currentPage() }}</strong> of <strong>{{ $logs->lastPage() }}</strong>
                </div>

                <div class="d-flex align-items-center gap-1 flex-wrap">

                    @if($logs->currentPage() > 1)
                    <a href="{{ $logs->url(1) }}" class="log-pg-btn" title="First page">
                        <i class="feather-chevrons-left"></i>
                    </a>
                    @endif

                    @if($logs->onFirstPage())
                    <button class="log-pg-btn" disabled><i class="feather-chevron-left"></i></button>
                    @else
                    <a href="{{ $logs->previousPageUrl() }}" class="log-pg-btn">
                        <i class="feather-chevron-left"></i>
                    </a>
                    @endif

                    @php
                        $current = $logs->currentPage();
                        $last    = $logs->lastPage();
                        $window  = 2;
                        $pages   = [];
                        $pages[] = 1;
                        if ($current - $window > 2) $pages[] = '...';
                        for ($p = max(2, $current - $window); $p <= min($last - 1, $current + $window); $p++) {
                            $pages[] = $p;
                        }
                        if ($current + $window < $last - 1) $pages[] = '...';
                        if ($last > 1) $pages[] = $last;
                    @endphp

                    @foreach($pages as $page)
                        @if($page === '...')
                            <span class="log-pg-dots">…</span>
                        @elseif($page === $current)
                            <button class="log-pg-btn log-pg-active">{{ $page }}</button>
                        @else
                            <a href="{{ $logs->url($page) }}" class="log-pg-btn">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}" class="log-pg-btn">
                        <i class="feather-chevron-right"></i>
                    </a>
                    @else
                    <button class="log-pg-btn" disabled><i class="feather-chevron-right"></i></button>
                    @endif

                    @if($logs->currentPage() < $logs->lastPage())
                    <a href="{{ $logs->url($logs->lastPage()) }}" class="log-pg-btn" title="Last page">
                        <i class="feather-chevrons-right"></i>
                    </a>
                    @endif

                </div>
            </div>
            @endif

        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
.log-stat-card{background:#fff;border:1px solid #f0f0f0;border-radius:10px;padding:14px 16px;text-align:center;box-shadow:0 1px 4px rgba(0,0,0,.04);}
.log-stat-num{font-size:24px;font-weight:800;color:#111827;line-height:1.1;}
.log-stat-lbl{font-size:11px;font-weight:600;text-transform:uppercase;color:#9ca3af;margin-top:3px;}
.log-th{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;background:#fafafa;border-bottom:1px solid #f3f4f6;padding:10px 14px;white-space:nowrap;}
.log-td{padding:11px 14px;vertical-align:middle;border-bottom:1px solid #f9fafb;}
.log-badge{display:inline-block;border-radius:12px;padding:2px 10px;font-size:11px;font-weight:700;}
.log-record-badge{font-family:monospace;font-weight:700;font-size:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:4px;padding:2px 8px;}
.log-field-chip{background:#f1f5f9;color:#64748b;border-radius:4px;padding:1px 5px;font-size:10px;font-weight:600;white-space:nowrap;}
.log-old-chip{background:#fee2e2;color:#991b1b;border-radius:4px;padding:1px 5px;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;}
.log-new-chip{background:#d1fae5;color:#065f46;border-radius:4px;padding:1px 5px;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;}
.log-pg-btn{min-width:34px;height:34px;padding:0 10px;border-radius:8px;border:1.5px solid #e5e7eb;background:#fff;color:#374151;font-size:13px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;text-decoration:none;transition:all .15s;line-height:1;}
.log-pg-btn:hover:not([disabled]){background:#7c3aed;border-color:#7c3aed;color:#fff;text-decoration:none;}
.log-pg-btn[disabled]{opacity:.38;cursor:not-allowed;background:#f9fafb;pointer-events:none;}
.log-pg-active{background:#7c3aed !important;border-color:#7c3aed !important;color:#fff !important;box-shadow:0 2px 8px rgba(124,58,237,.35);pointer-events:none;}
.log-pg-dots{min-width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;color:#9ca3af;font-size:15px;font-weight:700;user-select:none;}
</style>
@endpush

@push('scripts')
<script>
let toastTimer = null;
function showToast(m, t='success'){
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast show ' + (t === 'success' ? 'toast-success' : 'toast-error');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4000);
}
function hideToast(){ document.getElementById('ajaxToast').classList.remove('show'); }

function viewLogDetail(id) {
    const body = document.getElementById('logDetailBody');
    body.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading...</div>';
    new bootstrap.Offcanvas(document.getElementById('logDetailCanvas')).show();

    fetch(`/activity-logs/${id}`, { headers: { 'Accept': 'application/json' } })
    .then(r => r.json())
    .then(({ log }) => {
        document.getElementById('logDetailSubtitle').textContent =
            log.module.toUpperCase() + ' · ' + log.record_label + ' · ' + log.created_at;

        // ✅ Safe render — handles arrays, nulls, booleans in field values
        const safeVal = (v) => {
            if (v === null || v === undefined) return '—';
            if (Array.isArray(v))  return `[${v.length} item${v.length !== 1 ? 's' : ''}]`;
            if (typeof v === 'object') return JSON.stringify(v).substring(0, 80) + '…';
            if (typeof v === 'boolean') return v ? 'true' : 'false';
            return String(v);
        };

        const renderFields = (vals) => {
            if (!vals) return '<span class="text-muted fs-12">—</span>';
            return Object.entries(vals).map(([k, v]) =>
                `<div class="d-flex justify-content-between align-items-start py-2 border-bottom gap-3" style="font-size:12px;">
                    <span style="color:#64748b;font-weight:600;min-width:140px;flex-shrink:0;">${k.replace(/_/g,' ')}</span>
                    <span class="fw-semibold text-end" style="word-break:break-word;">${safeVal(v)}</span>
                </div>`
            ).join('');
        };

        body.innerHTML = `
            <div class="mb-4">
                <div class="d-flex gap-2 mb-3 flex-wrap">
                    <span class="log-badge" style="background:#dbeafe;color:#1e40af;">${log.module}</span>
                    <span class="log-badge" style="background:#d1fae5;color:#065f46;">${log.action}</span>
                </div>
                <table style="width:100%;font-size:12px;">
                    <tr><td style="color:#9ca3af;padding:4px 0;width:120px;">Record</td>
                        <td class="fw-semibold">${log.record_label}</td></tr>
                    <tr><td style="color:#9ca3af;padding:4px 0;">Date & Time</td>
                        <td class="fw-semibold">${log.created_at}</td></tr>
                    <tr><td style="color:#9ca3af;padding:4px 0;">User</td>
                        <td class="fw-semibold">${log.user_name ?? '—'}</td></tr>
                    <tr><td style="color:#9ca3af;padding:4px 0;">IP Address</td>
                        <td class="fw-semibold">${log.ip_address ?? '—'}</td></tr>
                    ${log.note ? `<tr><td style="color:#9ca3af;padding:4px 0;">Note</td>
                        <td class="fw-semibold">${log.note}</td></tr>` : ''}
                </table>
            </div>
            ${log.old_values ? `
            <div class="mb-3">
                <div class="fw-bold fs-12 mb-2" style="color:#dc2626;">🔴 Before (Old Values)</div>
                <div style="background:#fef2f2;border-radius:8px;padding:8px 12px;">
                    ${renderFields(log.old_values)}
                </div>
            </div>` : ''}
            ${log.new_values ? `
            <div class="mb-3">
                <div class="fw-bold fs-12 mb-2" style="color:#059669;">🟢 After (New Values)</div>
                <div style="background:#f0fdf4;border-radius:8px;padding:8px 12px;">
                    ${renderFields(log.new_values)}
                </div>
            </div>` : ''}
        `;
    })
    .catch(() => {
        body.innerHTML = '<div class="text-danger text-center py-4">Failed to load detail.</div>';
    });
}
</script>
@endpush