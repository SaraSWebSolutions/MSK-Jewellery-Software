{{-- resources/views/old-jewellery/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Old Jewellery Stock')

@section('content')

{{-- ══ TOAST ══ --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══════════════════════════════════════════════════════════
     OFFCANVAS — Add / Edit Old Jewellery Item
══════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="ojCanvas" style="width:540px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i id="canvasIcon" class="feather-plus-circle me-2 text-warning"></i>
                <span id="canvasTitle">Add Old Jewellery</span>
            </h5>
            <small class="text-muted">Item No:
                <span id="itemNoPreview" class="fw-semibold text-warning">—</span>
            </small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body">
        <form id="ojForm" novalidate>
            @csrf
            <input type="hidden" id="editItemId" value="">

            {{-- Description --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-tag"></i></div>
                    <input type="text" id="description" class="form-control"
                           placeholder="e.g. Gold Necklace, Silver Ring...">
                </div>
                <div class="field-error" id="descriptionError"></div>
            </div>

            {{-- Metal Type + Purity --}}
            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Metal Type <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-text"><i class="feather-layers"></i></div>
                        <select id="metal_type" class="form-control">
                            <option value="gold">🥇 Gold</option>
                            <option value="silver">🥈 Silver</option>
                            <option value="platinum">💎 Platinum</option>
                            <option value="other">🔩 Other</option>
                        </select>
                    </div>
                    <div class="field-error" id="metal_typeError"></div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Purity <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-text"><i class="feather-percent"></i></div>
                        <input type="text" id="purity" class="form-control"
                               placeholder="e.g. 22K, 916, 999">
                    </div>
                    <div class="field-error" id="purityError"></div>
                </div>
            </div>

            {{-- Weights --}}
            <div class="card border-0 mb-3" style="background:rgba(234,179,8,.06);border-left:3px solid #eab308!important;">
                <div class="card-body py-3">
                    <div class="fs-12 fw-semibold text-warning mb-3 text-uppercase">⚖️ Weight Details</div>
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="form-label fw-semibold fs-12">Gross Wt (g) <span class="text-danger">*</span></label>
                            <input type="number" id="gross_weight" class="form-control form-control-sm"
                                   placeholder="0.000" min="0.001" step="0.001">
                            <div class="field-error" id="gross_weightError"></div>
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold fs-12">Dust Wt (g)</label>
                            <input type="number" id="dust_weight" class="form-control form-control-sm"
                                   placeholder="0.000" min="0" step="0.001" value="0">
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold fs-12">Net Wt (g) <span class="text-danger">*</span></label>
                            <input type="number" id="net_weight" class="form-control form-control-sm"
                                   placeholder="0.000" min="0.001" step="0.001" readonly
                                   style="background:rgba(234,179,8,.1);font-weight:600;">
                            <div class="field-error" id="net_weightError"></div>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-muted">
                            <i class="feather-info me-1"></i>Net Weight = Gross Weight − Dust Weight (auto-calculated)
                        </small>
                    </div>
                </div>
            </div>

            {{-- Exchange Rate + Value --}}
            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Exchange Rate (₹/g)</label>
                    <div class="input-group">
                        <div class="input-group-text">₹</div>
                        <input type="number" id="exchange_rate" class="form-control"
                               placeholder="0.00" min="0" step="0.01">
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Exchange Value (₹)</label>
                    <div class="input-group">
                        <div class="input-group-text">₹</div>
                        <input type="number" id="exchange_value" class="form-control"
                               placeholder="0.00" min="0" step="0.01"
                               style="background:rgba(99,102,241,.06);font-weight:600;">
                    </div>
                </div>
            </div>

            {{-- Condition + Status --}}
            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Condition</label>
                    <div class="input-group">
                        <div class="input-group-text"><i class="feather-star"></i></div>
                        <select id="condition" class="form-control">
                            <option value="good">✅ Good</option>
                            <option value="fair" selected>🟡 Fair</option>
                            <option value="poor">🔴 Poor</option>
                            <option value="scrap">⚠️ Scrap</option>
                        </select>
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <div class="input-group">
                        <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                        <select id="status" class="form-control">
                            <option value="received">📥 Received</option>
                            <option value="in_store">🏪 In Store</option>
                            <option value="melted">🔥 Melted</option>
                            <option value="returned">↩️ Returned</option>
                            <option value="sold">💰 Sold</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Received By --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">Received By</label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-user"></i></div>
                    <select id="received_by" class="form-control">
                        <option value="">— Select Staff —</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Melting Fields (shown when status = melted) --}}
            <div id="meltingFields" style="display:none;">
                <div class="card border-0 mb-3" style="background:rgba(239,68,68,.06);border-left:3px solid #ef4444!important;">
                    <div class="card-body py-3">
                        <div class="fs-12 fw-semibold text-danger mb-3 text-uppercase">🔥 Melting Details</div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold fs-12">Melting Date</label>
                                <input type="date" id="melting_date" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold fs-12">Melted Weight (g)</label>
                                <input type="number" id="melted_weight" class="form-control form-control-sm"
                                       placeholder="0.000" min="0" step="0.001">
                            </div>
                        </div>
                        <div class="mt-2">
                            <label class="form-label fw-semibold fs-12">Melting Notes</label>
                            <textarea id="melting_notes" class="form-control form-control-sm" rows="2"
                                      placeholder="Melting notes..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Notes</label>
                <textarea id="notes" class="form-control" rows="2"
                          placeholder="Additional notes about this item..."></textarea>
            </div>

            {{-- Live Summary Card --}}
            <div id="summaryCard" class="card border-0 mb-4"
                 style="display:none;background:rgba(234,179,8,.06);border-left:3px solid #eab308!important;">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between mb-1">
                        <span class="text-muted fs-12">Metal / Purity</span>
                        <span class="fw-semibold fs-13" id="sumMetal">—</span>
                    </div>
                    <div class="hstack justify-content-between mb-1">
                        <span class="text-muted fs-12">Net Weight</span>
                        <span class="fw-bold text-warning fs-18" id="sumNet">0.000 g</span>
                    </div>
                    <div class="hstack justify-content-between mb-1">
                        <span class="text-muted fs-12">Exchange Rate</span>
                        <span class="fw-semibold fs-12" id="sumRate">₹0.00/g</span>
                    </div>
                    <div class="hstack justify-content-between">
                        <span class="text-muted fs-12">Exchange Value</span>
                        <span class="fw-bold text-primary fs-14" id="sumValue">₹0.00</span>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-warning flex-fill text-white" id="submitOjBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="ojSpinner"></span>
                    <i class="feather-save me-2" id="ojBtnIcon"></i>
                    <span id="ojBtnText">Save Item</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ PAGE HEADER ══ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Old Jewellery Stock</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Old Jewellery</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            {{-- Filter --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Filter">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end" style="min-width:200px;">
                    <div class="px-3 py-2 text-muted fs-11 fw-semibold text-uppercase">Filter by Metal</div>
                    <a href="javascript:void(0);" class="dropdown-item filter-metal active" data-metal="all">All Metals</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-metal" data-metal="gold">🥇 Gold</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-metal" data-metal="silver">🥈 Silver</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-metal" data-metal="platinum">💎 Platinum</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-metal" data-metal="other">🔩 Other</a>
                    <div class="dropdown-divider"></div>
                    <div class="px-3 py-2 text-muted fs-11 fw-semibold text-uppercase">Filter by Status</div>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="all">All Status</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="received">📥 Received</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="in_store">🏪 In Store</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="melted">🔥 Melted</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="returned">↩️ Returned</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="sold">💰 Sold</a>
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

            <button class="btn btn-warning text-white" onclick="openAddCanvas()">
                <i class="feather-plus me-2"></i>Add Old Jewellery
            </button>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- ══ STATS ══ --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Total Items</div>
                            <div class="fs-18 fw-bold text-warning">{{ $totalItems }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(234,179,8,.1);display:flex;align-items:center;justify-content:center;color:#eab308;">
                            <i class="feather-package"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Total Net Weight</div>
                            <div class="fs-18 fw-bold">{{ number_format($totalNetWeight, 3) }} g</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(249,115,22,.1);display:flex;align-items:center;justify-content:center;color:#f97316;">
                            <i class="feather-layers"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Pending Melt</div>
                            <div class="fs-18 fw-bold text-danger">{{ $pendingMelt }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;color:#ef4444;">
                            <i class="feather-clock"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Total Value</div>
                            <div class="fs-18 fw-bold text-primary">₹{{ number_format($totalValue, 2) }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(99,102,241,.1);display:flex;align-items:center;justify-content:center;color:#6366f1;">
                            <i class="feather-trending-up"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══ TABLE ══ --}}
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
                        <input type="text" id="searchInput" class="form-control form-control-sm"
                               placeholder="Search items...">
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
                                    <th>Item No</th>
                                    <th>Description</th>
                                    <th>Metal / Purity</th>
                                    <th>Gross Wt</th>
                                    <th>Dust Wt</th>
                                    <th class="text-end">Net Wt</th>
                                    <th class="text-end">Rate</th>
                                    <th class="text-end">Value</th>
                                    <th>Condition</th>
                                    <th>Status</th>
                                    <th>Received By</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ojTableBody">
                                @forelse($items as $item)
                                <tr class="oj-row"
                                    id="oj-row-{{ $item->id }}"
                                    data-id="{{ $item->id }}"
                                    data-item_no="{{ $item->item_no }}"
                                    data-description="{{ $item->description }}"
                                    data-metal="{{ $item->metal_type }}"
                                    data-metal_type="{{ $item->metal_type }}"
                                    data-purity="{{ $item->purity }}"
                                    data-gross_weight="{{ $item->gross_weight }}"
                                    data-dust_weight="{{ $item->dust_weight }}"
                                    data-net_weight="{{ $item->net_weight }}"
                                    data-exchange_rate="{{ $item->exchange_rate }}"
                                    data-exchange_value="{{ $item->exchange_value }}"
                                    data-condition="{{ $item->condition }}"
                                    data-status="{{ $item->status }}"
                                    data-received_by="{{ $item->received_by }}"
                                    data-melting_date="{{ $item->melting_date?->format('Y-m-d') }}"
                                    data-melted_weight="{{ $item->melted_weight }}"
                                    data-melting_notes="{{ $item->melting_notes }}"
                                    data-notes="{{ $item->notes }}">

                                    <td>
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input checkbox" id="chk_{{ $item->id }}">
                                            <label class="custom-control-label" for="chk_{{ $item->id }}"></label>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge bg-soft-warning text-warning fw-semibold">
                                            {{ $item->item_no }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="fw-semibold fs-13">{{ $item->description }}</div>
                                        @if($item->notes)
                                        <div class="text-muted fs-11 text-truncate" style="max-width:150px;">{{ $item->notes }}</div>
                                        @endif
                                    </td>

                                    <td>
                                        @php
                                            $metalColor = match($item->metal_type) {
                                                'gold'     => ['bg' => 'rgba(234,179,8,.15)', 'c' => '#ca8a04'],
                                                'silver'   => ['bg' => 'rgba(148,163,184,.2)', 'c' => '#64748b'],
                                                'platinum' => ['bg' => 'rgba(99,102,241,.15)', 'c' => '#4f46e5'],
                                                default    => ['bg' => 'rgba(107,114,128,.15)', 'c' => '#6b7280'],
                                            };
                                            $metalEmoji = match($item->metal_type) {
                                                'gold'     => '🥇',
                                                'silver'   => '🥈',
                                                'platinum' => '💎',
                                                default    => '🔩',
                                            };
                                        @endphp
                                        <span class="badge fw-semibold"
                                              style="background:{{ $metalColor['bg'] }};color:{{ $metalColor['c'] }};">
                                            {{ $metalEmoji }} {{ ucfirst($item->metal_type) }}
                                        </span>
                                        <div class="fs-11 text-muted mt-1">{{ $item->purity }}</div>
                                    </td>

                                    <td class="fs-13">{{ number_format($item->gross_weight, 3) }} g</td>
                                    <td class="fs-13 text-muted">{{ number_format($item->dust_weight, 3) }} g</td>

                                    <td class="text-end fw-bold fs-13">
                                        {{ number_format($item->net_weight, 3) }} g
                                    </td>

                                    <td class="text-end fs-12 text-muted">
                                        {{ $item->exchange_rate ? '₹'.number_format($item->exchange_rate, 2) : '—' }}
                                    </td>

                                    <td class="text-end fw-bold text-primary fs-13">
                                        {{ $item->exchange_value ? '₹'.number_format($item->exchange_value, 2) : '—' }}
                                    </td>

                                    <td>
                                        @php
                                            $condBadge = match($item->condition) {
                                                'good'  => ['cls' => 'success', 'lbl' => '✅ Good'],
                                                'fair'  => ['cls' => 'warning', 'lbl' => '🟡 Fair'],
                                                'poor'  => ['cls' => 'danger',  'lbl' => '🔴 Poor'],
                                                'scrap' => ['cls' => 'secondary','lbl' => '⚠️ Scrap'],
                                                default => ['cls' => 'secondary','lbl' => ucfirst($item->condition ?? '—')],
                                            };
                                        @endphp
                                        <span class="badge bg-soft-{{ $condBadge['cls'] }} text-{{ $condBadge['cls'] }} fs-11">
                                            {{ $condBadge['lbl'] }}
                                        </span>
                                    </td>

                                    <td>
                                        @php
                                            $stBadge = match($item->status) {
                                                'received' => ['cls' => 'info',      'lbl' => '📥 Received'],
                                                'in_store' => ['cls' => 'primary',   'lbl' => '🏪 In Store'],
                                                'melted'   => ['cls' => 'danger',    'lbl' => '🔥 Melted'],
                                                'returned' => ['cls' => 'secondary', 'lbl' => '↩️ Returned'],
                                                'sold'     => ['cls' => 'success',   'lbl' => '💰 Sold'],
                                                default    => ['cls' => 'secondary', 'lbl' => ucfirst($item->status ?? '—')],
                                            };
                                        @endphp
                                        <span class="badge bg-soft-{{ $stBadge['cls'] }} text-{{ $stBadge['cls'] }}">
                                            {{ $stBadge['lbl'] }}
                                        </span>
                                    </td>

                                    <td class="fs-12 text-muted">{{ $item->receivedBy?->name ?? '—' }}</td>

                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md" title="Edit"
                                               onclick="openEditCanvas(this)"
                                               data-row="oj-row-{{ $item->id }}">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md text-danger" title="Delete"
                                               onclick="deleteItem({{ $item->id }})">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="13" class="text-center py-5 text-muted">
                                        <i class="feather-package fs-30 d-block mb-2 opacity-50"></i>
                                        No old jewellery items found. Click <strong>Add Old Jewellery</strong> to get started.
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
                        of <span id="totalRows">{{ $items->count() }}</span> entries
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
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none;}
.field-error.show{display:block;}
.form-control.input-error{border-color:#ef4444!important;}
.offcanvas-end{box-shadow:-8px 0 32px rgba(0,0,0,.12);}
.oj-row td{vertical-align:middle;}
</style>
@endpush

@push('scripts')
<script>
const CSRF   = document.querySelector('meta[name="csrf-token"]').content;
let isEditMode = false;

/* ── Toast ── */
let toastTimer;
function showToast(msg, type = 'success') {
    const t = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = msg;
    t.className = 'ajax-toast ' + (type === 'success' ? 'toast-success' : 'toast-error');
    document.getElementById('toastIcon').textContent = type === 'success' ? '✅' : '❌';
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

/* ── Field errors ── */
function clearErrors() {
    document.querySelectorAll('.field-error').forEach(e => { e.textContent = ''; e.classList.remove('show'); });
    document.querySelectorAll('.form-control').forEach(e => e.classList.remove('input-error'));
}
function showFieldError(fId, eId, msg) {
    document.getElementById(fId)?.classList.add('input-error');
    const e = document.getElementById(eId);
    if (e) { e.textContent = msg; e.classList.add('show'); }
}

/* ── Auto-calc net weight ── */
function calcNet() {
    const gross = parseFloat(document.getElementById('gross_weight').value) || 0;
    const dust  = parseFloat(document.getElementById('dust_weight').value)  || 0;
    const net   = Math.max(0, gross - dust);
    document.getElementById('net_weight').value = net.toFixed(3);
    calcValue();
    updateSummary();
}

/* ── Auto-calc exchange value ── */
function calcValue() {
    const net  = parseFloat(document.getElementById('net_weight').value)   || 0;
    const rate = parseFloat(document.getElementById('exchange_rate').value) || 0;
    if (net > 0 && rate > 0) {
        document.getElementById('exchange_value').value = (net * rate).toFixed(2);
    }
    updateSummary();
}

document.getElementById('gross_weight').addEventListener('input', calcNet);
document.getElementById('dust_weight').addEventListener('input', calcNet);
document.getElementById('exchange_rate').addEventListener('input', calcValue);
document.getElementById('exchange_value').addEventListener('input', updateSummary);
document.getElementById('metal_type').addEventListener('change', updateSummary);
document.getElementById('purity').addEventListener('input', updateSummary);

/* ── Melting fields toggle ── */
document.getElementById('status').addEventListener('change', function () {
    document.getElementById('meltingFields').style.display = this.value === 'melted' ? 'block' : 'none';
});

/* ── Live summary ── */
function updateSummary() {
    const metal = document.getElementById('metal_type');
    const net   = document.getElementById('net_weight').value;
    const rate  = document.getElementById('exchange_rate').value;
    const val   = document.getElementById('exchange_value').value;
    const pur   = document.getElementById('purity').value;
    const card  = document.getElementById('summaryCard');
    if (net && parseFloat(net) > 0) {
        card.style.display = 'block';
        document.getElementById('sumMetal').textContent = metal.options[metal.selectedIndex]?.text + (pur ? ` · ${pur}` : '');
        document.getElementById('sumNet').textContent   = parseFloat(net).toFixed(3) + ' g';
        document.getElementById('sumRate').textContent  = rate ? '₹' + parseFloat(rate).toFixed(2) + '/g' : '—';
        document.getElementById('sumValue').textContent = val  ? '₹' + parseFloat(val).toFixed(2) : '—';
    } else {
        card.style.display = 'none';
    }
}

/* ── Reset form ── */
function resetForm() {
    document.getElementById('ojForm').reset();
    document.getElementById('editItemId').value = '';
    document.getElementById('net_weight').value = '';
    document.getElementById('meltingFields').style.display = 'none';
    document.getElementById('summaryCard').style.display = 'none';
    clearErrors();
}

/* ── Open ADD ── */
function openAddCanvas() {
    isEditMode = false;
    resetForm();
    document.getElementById('canvasIcon').className  = 'feather-plus-circle me-2 text-warning';
    document.getElementById('canvasTitle').textContent = 'Add Old Jewellery';
    document.getElementById('ojBtnText').textContent   = 'Save Item';

    fetch("{{ route('old-jewellery.next-item-no') }}")
        .then(r => r.json())
        .then(d => document.getElementById('itemNoPreview').textContent = d.item_no)
        .catch(() => {});

    new bootstrap.Offcanvas(document.getElementById('ojCanvas')).show();
}

/* ── Open EDIT ── */
function openEditCanvas(btn) {
    isEditMode = true;
    resetForm();
    const row = document.getElementById(btn.dataset.row);
    const d   = row.dataset;

    document.getElementById('canvasIcon').className   = 'feather-edit-3 me-2 text-primary';
    document.getElementById('canvasTitle').textContent = 'Edit Item';
    document.getElementById('ojBtnText').textContent   = 'Update Item';
    document.getElementById('itemNoPreview').textContent = d.item_no;
    document.getElementById('editItemId').value = d.id;

    document.getElementById('description').value   = d.description;
    document.getElementById('metal_type').value    = d.metal_type;
    document.getElementById('purity').value        = d.purity;
    document.getElementById('gross_weight').value  = d.gross_weight;
    document.getElementById('dust_weight').value   = d.dust_weight;
    document.getElementById('net_weight').value    = d.net_weight;
    document.getElementById('exchange_rate').value = d.exchange_rate || '';
    document.getElementById('exchange_value').value= d.exchange_value || '';
    document.getElementById('condition').value     = d.condition || 'fair';
    document.getElementById('status').value        = d.status;
    document.getElementById('received_by').value   = d.received_by || '';
    document.getElementById('melting_date').value  = d.melting_date || '';
    document.getElementById('melted_weight').value = d.melted_weight || '';
    document.getElementById('melting_notes').value = d.melting_notes || '';
    document.getElementById('notes').value         = d.notes || '';

    if (d.status === 'melted') {
        document.getElementById('meltingFields').style.display = 'block';
    }

    updateSummary();
    new bootstrap.Offcanvas(document.getElementById('ojCanvas')).show();
}

/* ── Submit ── */
document.getElementById('ojForm').addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();
    const editId  = document.getElementById('editItemId').value;
    const btn     = document.getElementById('submitOjBtn');
    const spinner = document.getElementById('ojSpinner');
    const icon    = document.getElementById('ojBtnIcon');
    const txt     = document.getElementById('ojBtnText');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    icon.classList.add('d-none');
    txt.textContent = 'Saving...';

    const payload = {
        description:          document.getElementById('description').value,
        metal_type:           document.getElementById('metal_type').value,
        purity:               document.getElementById('purity').value,
        gross_weight:         document.getElementById('gross_weight').value,
        dust_weight:          document.getElementById('dust_weight').value,
        net_weight:           document.getElementById('net_weight').value,
        exchange_rate:        document.getElementById('exchange_rate').value,
        exchange_value:       document.getElementById('exchange_value').value,
        condition:            document.getElementById('condition').value,
        status:               document.getElementById('status').value,
        received_by:          document.getElementById('received_by').value,
        melting_date:         document.getElementById('melting_date').value,
        melted_weight:        document.getElementById('melted_weight').value,
        melting_notes:        document.getElementById('melting_notes').value,
        notes:                document.getElementById('notes').value,
        _token: CSRF,
    };

    const url    = isEditMode ? `/old-jewellery/${editId}` : "{{ route('old-jewellery.store') }}";
    const method = isEditMode ? 'PUT' : 'POST';

    fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json',
        },
        body: JSON.stringify(payload),
    })
    .then(r => r.json().then(d => ({ ok: r.ok, d })))
    .then(({ ok, d }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        txt.textContent = isEditMode ? 'Update Item' : 'Save Item';

        if (d.status === 'success') {
            showToast(d.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('ojCanvas'))?.hide();
            setTimeout(() => location.reload(), 1200);
        } else if (d.errors) {
            Object.keys(d.errors).forEach(f => showFieldError(f, f + 'Error', d.errors[f][0]));
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(d.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        txt.textContent = isEditMode ? 'Update Item' : 'Save Item';
        showToast('Something went wrong.', 'error');
    });
});

/* ── Delete ── */
function deleteItem(id) {
    if (!confirm('Delete this old jewellery item?')) return;
    fetch(`/old-jewellery/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    })
    .then(r => r.json())
    .then(d => {
        if (d.status === 'success') {
            document.getElementById(`oj-row-${id}`)?.remove();
            showToast(d.message, 'success');
            filterAndPaginate();
        } else { showToast(d.message, 'error'); }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}

/* ── Checkbox all ── */
document.getElementById('checkAll').addEventListener('change', function () {
    document.querySelectorAll('.checkbox').forEach(c => c.checked = this.checked);
});

/* ── Filter + Paginate ── */
let currentPage = 1, activeMetal = 'all', activeStatus = 'all';

function getAllRows() { return Array.from(document.querySelectorAll('.oj-row')); }

function filterAndPaginate() {
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPageSelect').value);
    const rows    = getAllRows();

    const filtered = rows.filter(r => {
        const matchSearch = !search || r.textContent.toLowerCase().includes(search);
        const matchMetal  = activeMetal === 'all'   || r.dataset.metal  === activeMetal;
        const matchStatus = activeStatus === 'all'  || r.dataset.status === activeStatus;
        return matchSearch && matchMetal && matchStatus;
    });

    rows.forEach(r => r.style.display = 'none');
    const total      = filtered.length;
    const totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = 1;
    const start = (currentPage - 1) * perPage;
    const end   = Math.min(start + perPage, total);
    filtered.forEach((r, i) => r.style.display = (i >= start && i < end) ? '' : 'none');

    const no = document.getElementById('noDataRow');
    if (no) no.style.display = total === 0 ? '' : 'none';

    document.getElementById('showFrom').textContent  = total ? start + 1 : 0;
    document.getElementById('showTo').textContent    = end;
    document.getElementById('totalRows').textContent = total;
    renderPagination(totalPages);
}

function renderPagination(tp) {
    const ul = document.getElementById('paginationLinks');
    ul.innerHTML = '';
    const mk = (lbl, pg, dis) => {
        const li = document.createElement('li');
        li.className = `page-item ${dis ? 'disabled' : ''} ${lbl === currentPage ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#">${lbl}</a>`;
        li.addEventListener('click', e => {
            e.preventDefault();
            if (!dis) { currentPage = pg; filterAndPaginate(); }
        });
        ul.appendChild(li);
    };
    mk('«', currentPage - 1, currentPage === 1);
    for (let i = 1; i <= tp; i++) mk(i, i, false);
    mk('»', currentPage + 1, currentPage === tp);
}

document.getElementById('searchInput').addEventListener('input', () => { currentPage = 1; filterAndPaginate(); });
document.getElementById('perPageSelect').addEventListener('change', () => { currentPage = 1; filterAndPaginate(); });

document.querySelectorAll('.filter-metal').forEach(el => {
    el.addEventListener('click', function () { activeMetal = this.dataset.metal; currentPage = 1; filterAndPaginate(); });
});
document.querySelectorAll('.filter-status').forEach(el => {
    el.addEventListener('click', function () { activeStatus = this.dataset.status; currentPage = 1; filterAndPaginate(); });
});

/* ── CSV Export ── */
function exportCSV() {
    const rows = getAllRows().filter(r => r.style.display !== 'none');
    let csv = 'Item No,Description,Metal,Purity,Gross Wt,Dust Wt,Net Wt,Exchange Rate,Exchange Value,Condition,Status,Received By\n';
    rows.forEach(r => {
        const c = r.querySelectorAll('td');
        csv += [c[1]?.textContent.trim(), c[2]?.textContent.trim(), c[3]?.textContent.trim(),
                '', c[4]?.textContent.trim(), c[5]?.textContent.trim(), c[6]?.textContent.trim(),
                c[7]?.textContent.trim(), c[8]?.textContent.trim(), c[9]?.textContent.trim(),
                c[10]?.textContent.trim(), c[11]?.textContent.trim()]
               .map(v => `"${(v||'').replace(/\n/g,' ').replace(/"/g,'""')}"`).join(',') + '\n';
    });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'old-jewellery.csv';
    a.click();
}

document.addEventListener('DOMContentLoaded', () => filterAndPaginate());
</script>
@endpush