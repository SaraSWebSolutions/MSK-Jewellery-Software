{{-- resources/views/design-types/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Design Types')

@section('content')

{{-- ── Toast ── --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ════════════════════════════════════════════════════════
     CREATE / EDIT MODAL
════════════════════════════════════════════════════════ --}}


{{-- ════════════════════════════════════════════════════════
     PAGE HEADER
════════════════════════════════════════════════════════ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Design Types</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Masters</li>
            <li class="breadcrumb-item">Design Types</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            {{-- Filter --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Filter">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:200px;">
                    <p class="fs-11 text-muted text-uppercase fw-bold mb-2 px-2">Status</p>
                    <a href="javascript:void(0);" class="dropdown-item rounded filter-status" data-status="all">
                        <span class="wd-7 ht-7 bg-secondary rounded-circle d-inline-block me-2"></span> All
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item rounded filter-status" data-status="active">
                        <span class="wd-7 ht-7 bg-success rounded-circle d-inline-block me-2"></span> Active
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item rounded filter-status" data-status="inactive">
                        <span class="wd-7 ht-7 bg-danger rounded-circle d-inline-block me-2"></span> Inactive
                    </a>
                    <div class="dropdown-divider"></div>
                    <p class="fs-11 text-muted text-uppercase fw-bold mb-2 px-2">Category</p>
                    <a href="javascript:void(0);" class="dropdown-item rounded filter-cat" data-cat="all">All Categories</a>
                    @foreach($categories as $val => $label)
                    <a href="javascript:void(0);" class="dropdown-item rounded filter-cat" data-cat="{{ $val }}">{{ $label }}</a>
                    @endforeach
                    <div class="dropdown-divider"></div>
                    <p class="fs-11 text-muted text-uppercase fw-bold mb-2 px-2">Metal Type</p>
                    <a href="javascript:void(0);" class="dropdown-item rounded filter-metal" data-metal="all">All Metals</a>
                    @foreach($metalTypes as $val => $label)
                    <a href="javascript:void(0);" class="dropdown-item rounded filter-metal" data-metal="{{ $val }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            {{-- Export --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" title="Export">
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

            {{-- Add Button --}}
            <button class="btn btn-primary" onclick="openCreateModal()">
                <i class="feather-plus me-2"></i> Add Design Type
            </button>

        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════
     STATS CARDS
════════════════════════════════════════════════════════ --}}
<div class="main-content">
    <div class="row mb-4">
        <div class="col-6 col-md-3 mb-3">
            <div class="card text-center p-3" style="border-top:3px solid #3b82f6;">
                <div class="fs-24 fw-bold text-primary" id="statTotal">{{ $designTypes->count() }}</div>
                <div class="fs-12 text-muted">Total</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="card text-center p-3" style="border-top:3px solid #10b981;">
                <div class="fs-24 fw-bold text-success" id="statActive">{{ $designTypes->where('status','active')->count() }}</div>
                <div class="fs-12 text-muted">Active</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="card text-center p-3" style="border-top:3px solid #f59e0b;">
                <div class="fs-24 fw-bold text-warning" id="statCategories">{{ $designTypes->pluck('category')->unique()->count() }}</div>
                <div class="fs-12 text-muted">Categories</div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="card text-center p-3" style="border-top:3px solid #ef4444;">
                <div class="fs-24 fw-bold text-danger" id="statInactive">{{ $designTypes->where('status','inactive')->count() }}</div>
                <div class="fs-12 text-muted">Inactive</div>
            </div>
        </div>
    </div>

    {{-- ── Table Card ── --}}
    <div class="row">
        <div class="col-12">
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
                    <div class="input-group" style="max-width:280px;">
                        <span class="input-group-text"><i class="feather-search"></i></span>
                        <input type="text" id="searchInput" class="form-control form-control-sm"
                               placeholder="Search design types...">
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="width:40px;">
                                        <input type="checkbox" id="checkAll" class="form-check-input">
                                    </th>
                                    <th style="width:44px;">#</th>
                                    <th>Design Name</th>
                                    <th>Code</th>
                                    <th>Category</th>
                                    <th>Metal</th>
                                    <th>Description</th>
                                    <th style="width:70px;">Order</th>
                                    <th style="width:90px;">Status</th>
                                    <th class="text-end pe-3" style="width:110px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="dtTableBody">

                                @forelse($designTypes as $i => $dt)
                                @php
                                    $catColors = [
                                        'general'  => '#6b7280','necklace' => '#f59e0b','ring' => '#3b82f6',
                                        'bangle'   => '#10b981','earring'  => '#ec4899','bracelet' => '#06b6d4',
                                        'pendant'  => '#8b5cf6','chain'    => '#f97316','other' => '#64748b',
                                    ];
                                    $cc = $catColors[$dt->category] ?? '#6b7280';
                                @endphp
                                <tr class="dt-row"
                                    id="dt-row-{{ $dt->id }}"
                                    data-status="{{ $dt->status }}"
                                    data-cat="{{ $dt->category }}"
                                    data-metal="{{ $dt->metal_type ?? 'all' }}">

                                    <td class="ps-3">
                                        <input type="checkbox" class="form-check-input row-check">
                                    </td>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>

                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div style="width:38px;height:38px;border-radius:10px;
                                                        background:{{ $cc }}22;border:2px solid {{ $cc }};
                                                        display:flex;align-items:center;justify-content:center;
                                                        font-size:16px;font-weight:800;color:{{ $cc }};flex-shrink:0;">
                                                {{ strtoupper(substr($dt->design_name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="fw-semibold">{{ $dt->design_name }}</div>
                                                <div class="fs-11 text-muted">Added {{ $dt->created_at?->format('d M Y') }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge bg-soft-dark text-dark fw-bold" style="font-family:monospace;letter-spacing:1px;">
                                            {{ strtoupper($dt->design_code) }}
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge" style="background:{{ $cc }}22;color:{{ $cc }};border:1px solid {{ $cc }}44;">
                                            {{ $dt->category_label }}
                                        </span>
                                    </td>

                                    <td>
                                        @if($dt->metal_type && $dt->metal_type !== 'all')
                                        @php
                                            $mc = ['gold'=>'#f59e0b','silver'=>'#6b7280','platinum'=>'#8b5cf6','diamond'=>'#06b6d4','other'=>'#10b981'][$dt->metal_type] ?? '#6b7280';
                                        @endphp
                                        <span class="badge" style="background:{{ $mc }}22;color:{{ $mc }};border:1px solid {{ $mc }}44;">
                                            {{ $dt->metal_type_label }}
                                        </span>
                                        @else
                                        <span class="text-muted fs-12">All</span>
                                        @endif
                                    </td>

                                    <td class="text-muted fs-12" style="max-width:200px;">
                                        {{ $dt->description ? Str::limit($dt->description, 45) : '—' }}
                                    </td>

                                    <td class="text-center">
                                        <span class="badge bg-soft-secondary text-secondary">{{ $dt->sort_order }}</span>
                                    </td>

                                    <td>
                                        <a href="javascript:void(0);"
                                           onclick="toggleStatus({{ $dt->id }}, this)"
                                           title="Click to toggle status">
                                            <span class="badge status-badge
                                                {{ $dt->status === 'active' ? 'bg-soft-success text-success' : 'bg-soft-danger text-danger' }}">
                                                {{ ucfirst($dt->status) }}
                                            </span>
                                        </a>
                                    </td>

                                    <td class="text-end pe-3">
                                        <div class="hstack gap-1 justify-content-end">
                                            <button class="avatar-text avatar-sm" title="Edit"
                                                    onclick="openEditModal({{ $dt->id }})">
                                                <i class="feather feather-edit-3" style="font-size:14px"></i>
                                            </button>
                                            <button class="avatar-text avatar-sm text-danger" title="Delete"
                                                    onclick="deleteRow({{ $dt->id }})">
                                                <i class="feather feather-trash-2" style="font-size:14px"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <i class="feather-layers d-block mb-2" style="font-size:36px;opacity:.3"></i>
                                        No design types found.
                                        <br>
                                        <button class="btn btn-sm btn-primary mt-3" onclick="openCreateModal()">
                                            <i class="feather-plus me-1"></i> Add First Design Type
                                        </button>
                                    </td>
                                </tr>
                                @endforelse

                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex align-items-center justify-content-between py-3">
                    <div class="text-muted fs-12">
                        Showing <span id="showFrom">1</span>–<span id="showTo">10</span>
                        of <span id="totalRows">{{ $designTypes->count() }}</span> entries
                    </div>
                    <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
<div class="modal fade" id="dtModal" tabindex="-1" aria-labelledby="dtModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header py-3" style="background:linear-gradient(135deg,#1e3a5f,#2d5986);">
                <div>
                    <h5 class="modal-title fw-bold text-white mb-0" id="dtModalLabel">
                        <i class="feather-layers me-2"></i>
                        <span id="modalTitleText">Add Design Type</span>
                    </h5>
                    <p class="text-white opacity-75 fs-12 mb-0 mt-1" id="modalSubtitle">
                        Fill in the details to add a new design type
                    </p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form id="dtForm" novalidate>
                <input type="hidden" id="editId" value="">
                <input type="hidden" id="formMethod" value="POST">

                <div class="modal-body p-4">
                    <div class="row g-3">

                        {{-- Design Name --}}
                        <div class="col-lg-8">
                            <label class="form-label fw-semibold">
                                Design Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-layers"></i></div>
                                <input type="text" id="f_design_name" class="form-control"
                                       placeholder="e.g. Kundan Work"
                                       oninput="autoSuggestCode()">
                            </div>
                            <div class="field-error" id="err_design_name"></div>
                        </div>

                        {{-- Design Code --}}
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold">
                                Design Code <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-hash"></i></div>
                                <input type="text" id="f_design_code" class="form-control text-uppercase fw-bold"
                                       placeholder="e.g. KND" maxlength="10"
                                       oninput="this.value=this.value.toUpperCase()">
                                <button type="button" class="btn btn-outline-secondary btn-sm px-2"
                                        title="Auto-generate code" onclick="autoSuggestCode(true)">
                                    <i class="feather-refresh-cw" style="font-size:12px"></i>
                                </button>
                            </div>
                            <div class="field-error" id="err_design_code"></div>
                        </div>

                        {{-- Category --}}
                        <div class="col-lg-6">
                            <label class="form-label fw-semibold">
                                Category <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-grid"></i></div>
                                <select id="f_category" class="form-control">
                                    <option value="">— Select Category —</option>
                                    @foreach($categories as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field-error" id="err_category"></div>
                        </div>

                        {{-- Metal Type --}}
                        <div class="col-lg-6">
                            <label class="form-label fw-semibold">Metal Type</label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-circle"></i></div>
                                <select id="f_metal_type" class="form-control">
                                    @foreach($metalTypes as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field-error" id="err_metal_type"></div>
                        </div>

                        {{-- Sort Order + Status --}}
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold">Sort Order</label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-sort-desc"></i></div>
                                <input type="number" id="f_sort_order" class="form-control"
                                       value="0" min="0" placeholder="0">
                            </div>
                            <small class="text-muted fs-11">Lower = shown first</small>
                        </div>

                        <div class="col-lg-4">
                            <label class="form-label fw-semibold">
                                Status <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                                <select id="f_status" class="form-control">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>

                        {{-- Description --}}
                        <div class="col-lg-12">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea id="f_description" class="form-control" rows="2"
                                      placeholder="Optional notes about this design type..."></textarea>
                            <div class="field-error" id="err_description"></div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer py-2 px-4 bg-light">
                    <button type="button" class="btn btn-light-brand" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="modalSubmitBtn">
                        <span class="spinner-border spinner-border-sm me-2 d-none" id="modalSpinner"></span>
                        <i class="feather-save me-2" id="modalBtnIcon"></i>
                        <span id="modalBtnText">Save Design Type</span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

@push('styles')
<style>
/* ── Toast ── */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
/* ── Field errors ── */
.field-error{font-size:11px;color:#ef4444;margin-top:3px;display:none}
.field-error.show{display:block}
.form-control.input-error,.form-select.input-error{border-color:#ef4444!important}
/* ── Table ── */
.dt-row:hover{background:#f8fafc}
.avatar-text.avatar-sm{width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;background:#f1f5f9;border:none;cursor:pointer;transition:background .15s}
.avatar-text.avatar-sm:hover{background:#e2e8f0}
.avatar-text.avatar-sm.text-danger:hover{background:#fee2e2}
</style>
@endpush

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
let toastTimer = null, currentPage = 1, activeStatus = 'all', activeCat = 'all', activeMetal = 'all';
let modal, suggestDebounce;

// ── Toast ────────────────────────────────────────────────────────────────────
function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent    = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast ' + (t === 'success' ? 'toast-success' : 'toast-error');
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4500);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

// ── Modal helpers ────────────────────────────────────────────────────────────
function clearModalErrors() {
    document.querySelectorAll('#dtForm .field-error').forEach(el => { el.textContent = ''; el.classList.remove('show'); });
    document.querySelectorAll('#dtForm .input-error').forEach(el => el.classList.remove('input-error'));
}

function resetForm() {
    document.getElementById('f_design_name').value  = '';
    document.getElementById('f_design_code').value  = '';
    document.getElementById('f_category').value     = '';
    document.getElementById('f_metal_type').value   = 'all';
    document.getElementById('f_sort_order').value   = '0';
    document.getElementById('f_status').value       = 'active';
    document.getElementById('f_description').value  = '';
    document.getElementById('editId').value          = '';
    clearModalErrors();
}

function openCreateModal() {
    resetForm();
    document.getElementById('modalTitleText').textContent  = 'Add Design Type';
    document.getElementById('modalSubtitle').textContent   = 'Fill in the details to add a new design type';
    document.getElementById('modalBtnText').textContent    = 'Save Design Type';
    document.getElementById('modalBtnIcon').className      = 'feather-plus me-2';
    document.getElementById('formMethod').value            = 'POST';
    modal = new bootstrap.Modal(document.getElementById('dtModal'));
    modal.show();
    setTimeout(() => document.getElementById('f_design_name').focus(), 300);
}

function openEditModal(id) {
    resetForm();
    document.getElementById('modalTitleText').textContent  = 'Edit Design Type';
    document.getElementById('modalSubtitle').textContent   = 'Update the details below';
    document.getElementById('modalBtnText').textContent    = 'Update Design Type';
    document.getElementById('modalBtnIcon').className      = 'feather-save me-2';
    document.getElementById('formMethod').value            = 'PUT';
    document.getElementById('editId').value                = id;

    // Fetch current data
    fetch(`{{ url('masters/design-types') }}/${id}`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }
    })
    .then(r => r.json())
    .then(({ data }) => {
        document.getElementById('f_design_name').value  = data.design_name  || '';
        document.getElementById('f_design_code').value  = data.design_code  || '';
        document.getElementById('f_category').value     = data.category     || '';
        document.getElementById('f_metal_type').value   = data.metal_type   || 'all';
        document.getElementById('f_sort_order').value   = data.sort_order   ?? 0;
        document.getElementById('f_status').value       = data.status       || 'active';
        document.getElementById('f_description').value  = data.description  || '';
        modal = new bootstrap.Modal(document.getElementById('dtModal'));
        modal.show();
    })
    .catch(() => showToast('Could not load data. Try again.', 'error'));
}

// ── Auto-suggest code from name ──────────────────────────────────────────────
function autoSuggestCode(force = false) {
    const name     = document.getElementById('f_design_name').value.trim();
    const codeEl   = document.getElementById('f_design_code');
    const isCreate = !document.getElementById('editId').value;
    if (!isCreate && !force) return; // don't overwrite during edit unless forced
    if (!name && !force) return;

    clearTimeout(suggestDebounce);
    suggestDebounce = setTimeout(() => {
        fetch(`{{ route('masters.design-types.suggest-code') }}?name=${encodeURIComponent(name)}`, {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }
        })
        .then(r => r.json())
        .then(d => { if (d.code) codeEl.value = d.code; })
        .catch(() => {});
    }, 400);
}

// ── Form submit ──────────────────────────────────────────────────────────────
document.getElementById('dtForm').addEventListener('submit', function (e) {
    e.preventDefault();
    clearModalErrors();

    const id     = document.getElementById('editId').value;
    const method = document.getElementById('formMethod').value;
    const url    = id
        ? `{{ url('masters/design-types') }}/${id}`
        : `{{ route('masters.design-types.store') }}`;

    const payload = {
        design_name:  document.getElementById('f_design_name').value.trim(),
        design_code:  document.getElementById('f_design_code').value.trim().toUpperCase(),
        category:     document.getElementById('f_category').value,
        metal_type:   document.getElementById('f_metal_type').value || null,
        sort_order:   document.getElementById('f_sort_order').value,
        status:       document.getElementById('f_status').value,
        description:  document.getElementById('f_description').value.trim(),
        _method:      method === 'PUT' ? 'PUT' : undefined,
    };

    const btn     = document.getElementById('modalSubmitBtn');
    const spinner = document.getElementById('modalSpinner');
    const btnText = document.getElementById('modalBtnText');
    const btnIcon = document.getElementById('modalBtnIcon');
    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.className = '';
    btnText.textContent = 'Saving...';

    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify(payload),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.className = id ? 'feather-save me-2' : 'feather-plus me-2';
        btnText.textContent = id ? 'Update Design Type' : 'Save Design Type';

        if (data.status === 'success') {
            bootstrap.Modal.getInstance(document.getElementById('dtModal'))?.hide();
            showToast(data.message, 'success');
            id ? updateRowInTable(data.row) : insertRowInTable(data.row);
            updateStats();
            filterAndPaginate();
        } else if (data.errors) {
            Object.keys(data.errors).forEach(field => {
                const el  = document.getElementById(`f_${field}`);
                const err = document.getElementById(`err_${field}`);
                el?.classList.add('input-error');
                if (err) { err.textContent = data.errors[field][0]; err.classList.add('show'); }
            });
            showToast('Please fix the errors.', 'error');
        } else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.className = id ? 'feather-save me-2' : 'feather-plus me-2';
        btnText.textContent = id ? 'Update Design Type' : 'Save Design Type';
        showToast('Network error. Try again.', 'error');
    });
});

// ── Toggle status ────────────────────────────────────────────────────────────
function toggleStatus(id, el) {
    fetch(`{{ url('masters/design-types') }}/${id}/toggle-status`, {
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            const badge = el.querySelector('.status-badge');
            const row   = document.getElementById(`dt-row-${id}`);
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
            updateStats();
        }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}

// ── Delete ───────────────────────────────────────────────────────────────────
function deleteRow(id) {
    if (!confirm('Delete this design type? This cannot be undone.')) return;
    fetch(`{{ url('masters/design-types') }}/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            document.getElementById(`dt-row-${id}`)?.remove();
            showToast(data.message, 'success');
            updateStats();
            filterAndPaginate();
        } else {
            showToast(data.message || 'Cannot delete!', 'error');
        }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}

// ── Build row HTML ────────────────────────────────────────────────────────────
const CAT_COLORS = {
    general:'#6b7280',necklace:'#f59e0b',ring:'#3b82f6',bangle:'#10b981',
    earring:'#ec4899',bracelet:'#06b6d4',pendant:'#8b5cf6',chain:'#f97316',other:'#64748b'
};
const METAL_COLORS = {
    gold:'#f59e0b',silver:'#6b7280',platinum:'#8b5cf6',diamond:'#06b6d4',other:'#10b981'
};

function buildRow(d) {
    const cc = CAT_COLORS[d.category] || '#6b7280';
    const mc = METAL_COLORS[d.metal_type] || null;
    const rows = document.querySelectorAll('.dt-row').length + 1;
    return `
    <tr class="dt-row" id="dt-row-${d.id}"
        data-status="${d.status}" data-cat="${d.category}" data-metal="${d.metal_type || 'all'}">
        <td class="ps-3"><input type="checkbox" class="form-check-input row-check"></td>
        <td class="text-muted fs-12">${rows}</td>
        <td>
            <div class="d-flex align-items-center gap-2">
                <div style="width:38px;height:38px;border-radius:10px;background:${cc}22;border:2px solid ${cc};
                            display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:800;color:${cc};flex-shrink:0;">
                    ${d.design_name.charAt(0).toUpperCase()}
                </div>
                <div>
                    <div class="fw-semibold">${d.design_name}</div>
                    <div class="fs-11 text-muted">Added ${d.created_at_fmt}</div>
                </div>
            </div>
        </td>
        <td><span class="badge bg-soft-dark text-dark fw-bold" style="font-family:monospace;letter-spacing:1px;">${d.design_code}</span></td>
        <td><span class="badge" style="background:${cc}22;color:${cc};border:1px solid ${cc}44;">${d.category_label}</span></td>
        <td>${mc
            ? `<span class="badge" style="background:${mc}22;color:${mc};border:1px solid ${mc}44;">${d.metal_type_label}</span>`
            : `<span class="text-muted fs-12">All</span>`}</td>
        <td class="text-muted fs-12" style="max-width:200px;">${d.description ? d.description.substring(0,45) + (d.description.length>45?'…':'') : '—'}</td>
        <td class="text-center"><span class="badge bg-soft-secondary text-secondary">${d.sort_order}</span></td>
        <td>
            <a href="javascript:void(0);" onclick="toggleStatus(${d.id}, this)" title="Click to toggle status">
                <span class="badge status-badge ${d.status === 'active' ? 'bg-soft-success text-success' : 'bg-soft-danger text-danger'}">
                    ${d.status.charAt(0).toUpperCase() + d.status.slice(1)}
                </span>
            </a>
        </td>
        <td class="text-end pe-3">
            <div class="hstack gap-1 justify-content-end">
                <button class="avatar-text avatar-sm" title="Edit" onclick="openEditModal(${d.id})">
                    <i class="feather feather-edit-3" style="font-size:14px"></i>
                </button>
                <button class="avatar-text avatar-sm text-danger" title="Delete" onclick="deleteRow(${d.id})">
                    <i class="feather feather-trash-2" style="font-size:14px"></i>
                </button>
            </div>
        </td>
    </tr>`;
}

function insertRowInTable(d) {
    const nd = document.getElementById('noDataRow');
    if (nd) nd.remove();
    document.getElementById('dtTableBody').insertAdjacentHTML('beforeend', buildRow(d));
}

function updateRowInTable(d) {
    const existing = document.getElementById(`dt-row-${d.id}`);
    if (existing) {
        const tmp = document.createElement('tbody');
        tmp.innerHTML = buildRow(d);
        existing.replaceWith(tmp.firstElementChild);
    }
}

// ── Stats update ─────────────────────────────────────────────────────────────
function updateStats() {
    const rows    = document.querySelectorAll('.dt-row');
    const active  = Array.from(rows).filter(r => r.dataset.status === 'active').length;
    const cats    = new Set(Array.from(rows).map(r => r.dataset.cat)).size;
    document.getElementById('statTotal').textContent      = rows.length;
    document.getElementById('statActive').textContent     = active;
    document.getElementById('statInactive').textContent   = rows.length - active;
    document.getElementById('statCategories').textContent = cats;
}

// ── Pagination & filter ──────────────────────────────────────────────────────
function filterAndPaginate() {
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPageSelect').value);
    const allRows = Array.from(document.querySelectorAll('.dt-row'));

    const filtered = allRows.filter(row => {
        const matchSearch = !search || row.textContent.toLowerCase().includes(search);
        const matchStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
        const matchCat    = activeCat === 'all'    || row.dataset.cat === activeCat;
        const matchMetal  = activeMetal === 'all'  || row.dataset.metal === activeMetal;
        return matchSearch && matchStatus && matchCat && matchMetal;
    });

    allRows.forEach(r => r.style.display = 'none');
    const total      = filtered.length;
    const totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = 1;
    const start = (currentPage - 1) * perPage;
    const end   = Math.min(start + perPage, total);
    filtered.forEach((r, i) => r.style.display = (i >= start && i < end) ? '' : 'none');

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

// ── Event listeners ──────────────────────────────────────────────────────────
document.getElementById('searchInput').addEventListener('input', () => { currentPage = 1; filterAndPaginate(); });
document.getElementById('perPageSelect').addEventListener('change', () => { currentPage = 1; filterAndPaginate(); });
document.querySelectorAll('.filter-status').forEach(el => el.addEventListener('click', function () { activeStatus = this.dataset.status; currentPage = 1; filterAndPaginate(); }));
document.querySelectorAll('.filter-cat').forEach(el => el.addEventListener('click', function () { activeCat = this.dataset.cat; currentPage = 1; filterAndPaginate(); }));
document.querySelectorAll('.filter-metal').forEach(el => el.addEventListener('click', function () { activeMetal = this.dataset.metal; currentPage = 1; filterAndPaginate(); }));
document.getElementById('checkAll').addEventListener('change', function () { document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked); });

// ── Export CSV ───────────────────────────────────────────────────────────────
function exportCSV() {
    const rows = Array.from(document.querySelectorAll('.dt-row')).filter(r => r.style.display !== 'none');
    let csv = 'Design Name,Code,Category,Metal Type,Description,Sort Order,Status\n';
    rows.forEach(row => {
        const c = row.querySelectorAll('td');
        csv += [c[2]?.textContent.trim(), c[3]?.textContent.trim(), c[4]?.textContent.trim(),
                c[5]?.textContent.trim(), c[6]?.textContent.trim(), c[7]?.textContent.trim(),
                c[8]?.textContent.trim()]
            .map(v => `"${(v || '').replace(/"/g, '""')}"`)
            .join(',') + '\n';
    });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'design_types.csv';
    a.click();
}

document.addEventListener('DOMContentLoaded', () => filterAndPaginate());
</script>
@endpush