@extends('layouts.app')
@section('title', 'Daily Rates')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- PAGE HEADER --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Daily Rates</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Daily Rates</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            {{-- Filter --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end" style="min-width:200px;">
                    <p class="dropdown-header fs-11 text-muted text-uppercase fw-semibold mb-1">Status</p>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="all">
                        <span class="wd-7 ht-7 bg-secondary rounded-circle d-inline-block me-3"></span>All
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="active">
                        <span class="wd-7 ht-7 bg-success rounded-circle d-inline-block me-3"></span>Active
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="inactive">
                        <span class="wd-7 ht-7 bg-danger rounded-circle d-inline-block me-3"></span>Inactive
                    </a>
                    <div class="dropdown-divider"></div>
                    <p class="dropdown-header fs-11 text-muted text-uppercase fw-semibold mb-1">Metal</p>
                    @foreach(['gold','silver','platinum','palladium','diamond'] as $m)
                    <a href="javascript:void(0);" class="dropdown-item filter-metal" data-metal="{{ $m }}">
                        {{ ucfirst($m) }}
                    </a>
                    @endforeach
                    <a href="javascript:void(0);" class="dropdown-item filter-metal" data-metal="all">All Metals</a>
                </div>
            </div>

            {{-- Export --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown">
                    <i class="feather-paperclip"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <a href="javascript:void(0);" class="dropdown-item" onclick="exportCSV()">
                        <i class="bi bi-filetype-csv me-3"></i>CSV
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="javascript:void(0);" class="dropdown-item" onclick="window.print()">
                        <i class="bi bi-printer me-3"></i>Print
                    </a>
                </div>
            </div>

            @can('create daily-rates')
            <a href="{{ route('daily-rates.create') }}" class="btn btn-primary">
                <i class="feather-plus me-2"></i>Add Rate
            </a>
            @endcan
        </div>
    </div>
</div>

{{-- MAIN CONTENT --}}
<div class="main-content">
    <div class="row">
        <div class="col-lg-12">
            <div class="card stretch stretch-full">

                <div class="card-header d-flex align-items-center justify-content-between gap-3 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fs-12">Show</span>
                        <select id="perPageSelect" class="form-select form-select-sm" style="width:70px;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="text-muted fs-12">entries</span>
                    </div>
                    <div class="input-group" style="max-width:260px;">
                        <span class="input-group-text"><i class="feather-search"></i></span>
                        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search rates...">
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th class="wd-30">
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input" id="checkAll">
                                            <label class="custom-control-label" for="checkAll"></label>
                                        </div>
                                    </th>
                                    <th>#</th>
                                    <th>Metal</th>
                                    <th>Purity</th>
                                    <th>Rate</th>
                                    <th>Rate Per</th>
                                    <th>Currency</th>
                                    <th>Effective Date</th>
                                    <th>Source</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="rateTableBody">
                                @forelse($dailyRates as $i => $rate)
                                <tr class="rate-row"
                                    id="rate-row-{{ $rate->id }}"
                                    data-status="{{ $rate->status }}"
                                    data-metal="{{ strtolower($rate->metal) }}">

                                    <td>
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input checkbox" id="check_{{ $rate->id }}">
                                            <label class="custom-control-label" for="check_{{ $rate->id }}"></label>
                                        </div>
                                    </td>

                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>

                                    <td>
                                        <a href="{{ route('daily-rates.show', $rate) }}" class="hstack gap-3">
                                            <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
                                                 style="width:36px;height:36px;border-radius:10px;font-size:16px;flex-shrink:0;
                                                        background:{{ $rate->avatar_color }};">
                                                {{ $rate->metal_icon }}
                                            </div>
                                            <span class="fw-semibold">{{ ucfirst($rate->metal) }}</span>
                                        </a>
                                    </td>

                                    <td>
                                        <span class="badge bg-soft-warning text-warning fw-semibold">{{ $rate->purity }}</span>
                                    </td>

                                    <td>
                                        <span class="fw-bold text-dark fs-13">
                                            {{ $rate->currency }} {{ number_format($rate->rate, 2) }}
                                        </span>
                                    </td>

                                    <td class="text-muted fs-12 text-capitalize">/ {{ $rate->rate_per }}</td>

                                    <td>
                                        <span class="badge bg-soft-info text-info">{{ $rate->currency }}</span>
                                    </td>

                                    <td class="text-muted fs-12">
                                        <i class="feather-calendar me-1 text-primary fs-11"></i>
                                        {{ $rate->effective_date->format('d M Y') }}
                                    </td>

                                    <td class="text-muted fs-12">{{ $rate->source ?: '—' }}</td>

                                    <td>
                                        <a href="javascript:void(0);" onclick="toggleStatus({{ $rate->id }}, this)" title="Click to toggle">
                                            @if($rate->status === 'active')
                                                <span class="badge bg-soft-success text-success status-badge">Active</span>
                                            @else
                                                <span class="badge bg-soft-danger text-danger status-badge">Inactive</span>
                                            @endif
                                        </a>
                                    </td>

                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="{{ route('daily-rates.show', $rate) }}" class="avatar-text avatar-md" title="View">
                                                <i class="feather feather-eye"></i>
                                            </a>
                                            @can('edit daily-rates')
                                            <a href="{{ route('daily-rates.edit', $rate) }}" class="avatar-text avatar-md" title="Edit">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            @endcan
                                            @can('delete daily-rates')
                                            <a href="javascript:void(0);" class="avatar-text avatar-md text-danger"
                                               onclick="deleteRate({{ $rate->id }})" title="Delete">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="feather-trending-up fs-30 d-block mb-2"></i>
                                        No daily rates found.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex align-items-center justify-content-between py-3">
                    <div class="text-muted fs-12">
                        Showing <span id="showFrom">1</span> to <span id="showTo">10</span>
                        of <span id="totalRows">{{ $dailyRates->count() }}</span> entries
                    </div>
                    <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                </div>

            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,0.15);transform:translateX(120%);transition:transform 0.4s cubic-bezier(0.34,1.56,0.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
</style>
@endpush

@push('scripts')
<script>
let toastTimer = null;
function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast ' + (t === 'success' ? 'toast-success' : 'toast-error');
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

function deleteRate(id) {
    if (!confirm('Are you sure you want to delete this rate?')) return;
    fetch(`/daily-rates/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
    }).then(r => r.json()).then(data => {
        if (data.status === 'success') {
            document.getElementById(`rate-row-${id}`)?.remove();
            showToast(data.message, 'success');
            filterAndPaginate();
        } else showToast(data.message, 'error');
    }).catch(() => showToast('Something went wrong!', 'error'));
}

function toggleStatus(id, el) {
    fetch(`/daily-rates/${id}/toggle-status`, {
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
    }).then(r => r.json()).then(data => {
        if (data.status === 'success') {
            const badge = el.querySelector('.status-badge');
            const row   = document.getElementById(`rate-row-${id}`);
            if (data.new_status === 'active') {
                badge.className = 'badge bg-soft-success text-success status-badge';
                badge.textContent = 'Active';
                row.dataset.status = 'active';
            } else {
                badge.className = 'badge bg-soft-danger text-danger status-badge';
                badge.textContent = 'Inactive';
                row.dataset.status = 'inactive';
            }
            showToast(data.message, 'success');
        }
    }).catch(() => showToast('Something went wrong!', 'error'));
}

document.getElementById('checkAll').addEventListener('change', function () {
    document.querySelectorAll('.checkbox').forEach(cb => cb.checked = this.checked);
});

let currentPage = 1, activeStatus = 'all', activeMetal = 'all';
function getAllRows() { return Array.from(document.querySelectorAll('.rate-row')); }

function filterAndPaginate() {
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPageSelect').value);
    const allRows = getAllRows();
    const filtered = allRows.filter(row => {
        const matchSearch = !search || row.textContent.toLowerCase().includes(search);
        const matchStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
        const matchMetal  = activeMetal === 'all'  || row.dataset.metal  === activeMetal;
        return matchSearch && matchStatus && matchMetal;
    });
    allRows.forEach(row => row.style.display = 'none');
    const total = filtered.length, totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = 1;
    const start = (currentPage - 1) * perPage, end = Math.min(start + perPage, total);
    filtered.forEach((row, i) => row.style.display = (i >= start && i < end) ? '' : 'none');
    const nd = document.getElementById('noDataRow');
    if (nd) nd.style.display = total === 0 ? '' : 'none';
    document.getElementById('showFrom').textContent  = total === 0 ? 0 : start + 1;
    document.getElementById('showTo').textContent    = end;
    document.getElementById('totalRows').textContent = total;
    renderPagination(totalPages);
}

function renderPagination(totalPages) {
    const ul = document.getElementById('paginationLinks');
    ul.innerHTML = '';
    const prev = document.createElement('li');
    prev.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
    prev.innerHTML = `<a class="page-link" href="javascript:void(0);">«</a>`;
    prev.addEventListener('click', () => { if (currentPage > 1) { currentPage--; filterAndPaginate(); } });
    ul.appendChild(prev);
    for (let i = 1; i <= totalPages; i++) {
        const li = document.createElement('li');
        li.className = `page-item ${i === currentPage ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="javascript:void(0);">${i}</a>`;
        li.addEventListener('click', () => { currentPage = i; filterAndPaginate(); });
        ul.appendChild(li);
    }
    const next = document.createElement('li');
    next.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
    next.innerHTML = `<a class="page-link" href="javascript:void(0);">»</a>`;
    next.addEventListener('click', () => { if (currentPage < totalPages) { currentPage++; filterAndPaginate(); } });
    ul.appendChild(next);
}

document.getElementById('searchInput').addEventListener('input', () => { currentPage = 1; filterAndPaginate(); });
document.getElementById('perPageSelect').addEventListener('change', () => { currentPage = 1; filterAndPaginate(); });
document.querySelectorAll('.filter-status').forEach(el => el.addEventListener('click', function () {
    activeStatus = this.dataset.status; currentPage = 1; filterAndPaginate();
}));
document.querySelectorAll('.filter-metal').forEach(el => el.addEventListener('click', function () {
    activeMetal = this.dataset.metal; currentPage = 1; filterAndPaginate();
}));

function exportCSV() {
    const rows = getAllRows().filter(r => r.style.display !== 'none');
    let csv = 'Metal,Purity,Rate,Rate Per,Currency,Effective Date,Source,Status\n';
    rows.forEach(row => {
        const c = row.querySelectorAll('td');
        csv += [c[2]?.textContent.trim(), c[3]?.textContent.trim(), c[4]?.textContent.trim(),
                c[5]?.textContent.trim(), c[6]?.textContent.trim(), c[7]?.textContent.trim(),
                c[8]?.textContent.trim(), c[9]?.textContent.trim()]
            .map(v => `"${(v || '').replace(/\s+/g, ' ').trim()}"`)
            .join(',') + '\n';
    });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'daily_rates.csv';
    a.click();
}

document.addEventListener('DOMContentLoaded', () => filterAndPaginate());
</script>
@endpush