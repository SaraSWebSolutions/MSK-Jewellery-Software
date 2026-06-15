{{-- resources/views/tag-management/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Tag Management')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Tag Management</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Tag Management</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2 align-items-center">
            <span class="badge bg-soft-warning text-warning fs-12 px-3 py-2" id="selectedBadge" style="display:none!important">
                <span id="selectedCount">0</span> selected
            </span>
            <button type="button" class="btn btn-primary fw-semibold" id="reprintSelectedBtn"
                    style="display:none" onclick="reprintSelected()">
                <i class="feather-printer me-2"></i>Reprint Selected
            </button>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- ── SUMMARY CARDS ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="tm-stat-card">
                <div class="tm-stat-icon" style="background:#eff6ff;color:#3b82f6">
                    <i class="feather-tag"></i>
                </div>
                <div>
                    <div class="tm-stat-lbl">Total Tags (Non-Sold)</div>
                    <div class="tm-stat-val">{{ number_format($stats->total) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="tm-stat-card">
                <div class="tm-stat-icon" style="background:#f0fdf4;color:#10b981">
                    <i class="feather-check-circle"></i>
                </div>
                <div>
                    <div class="tm-stat-lbl">In Stock</div>
                    <div class="tm-stat-val" style="color:#059669">{{ number_format($stats->in_stock_count) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="tm-stat-card">
                <div class="tm-stat-icon" style="background:#fff7ed;color:#f59e0b">
                    <i class="feather-activity"></i>
                </div>
                <div>
                    <div class="tm-stat-lbl">Total Gross Wt</div>
                    <div class="tm-stat-val">{{ number_format($stats->total_gross_wt, 3) }}g</div>
                </div>
            </div>
        </div>
        {{-- <div class="col-6 col-md-3">
            <div class="tm-stat-card">
                <div class="tm-stat-icon" style="background:#fdf4ff;color:#a855f7">
                    <i class="feather-dollar-sign"></i>
                </div>
                <div>
                    <div class="tm-stat-lbl">Total Cost Value</div>
                    <div class="tm-stat-val fs-16">₹{{ number_format($stats->total_cost_val, 0) }}</div>
                </div>
            </div>
        </div> --}}
    </div>

    {{-- ── FILTER BAR ── --}}
    <form method="GET" action="{{ route('tag-management.index') }}" id="filterForm">
        <div class="card mb-3 border-0 shadow-sm">
            <div class="card-body py-2 px-3">
                <div class="d-flex flex-wrap gap-2 align-items-center">

                   {{-- Search --}}
<div class="input-group input-group-sm" style="max-width:280px;">
    <span class="input-group-text bg-transparent border-end-0">
        <i class="feather-search fs-13 text-muted"></i>
    </span>
    <input type="text" name="q" class="form-control form-control-sm border-start-0 ps-0"
           placeholder="Tag / product / HUID / weight..."  {{-- ✅ updated hint --}}
           value="{{ request('q') }}" autocomplete="off">
</div>

                    {{-- Status --}}
                    <select name="status" class="form-select form-select-sm" style="max-width:150px"
                            onchange="this.form.submit()">
                        <option value="all"      {{ request('status','all') === 'all'      ? 'selected' : '' }}>All Statuses</option>
                        <option value="in_stock" {{ request('status') === 'in_stock'       ? 'selected' : '' }}>In Stock</option>
                        <option value="returned" {{ request('status') === 'returned'       ? 'selected' : '' }}>Returned</option>
                        <option value="damaged"  {{ request('status') === 'damaged'        ? 'selected' : '' }}>Damaged</option>
                    </select>

                    {{-- Metal --}}
                    <select name="metal" class="form-select form-select-sm" style="max-width:140px"
                            onchange="this.form.submit()">
                        <option value="">All Metals</option>
                        @foreach($metals as $metal)
                        <option value="{{ $metal }}" {{ request('metal') === $metal ? 'selected' : '' }}>
                            {{ ucfirst($metal) }}
                        </option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="feather-filter me-1"></i>Filter
                    </button>

                    @if(request()->hasAny(['q','status','metal']))
                    <a href="{{ route('tag-management.index') }}" class="btn btn-sm btn-light">
                        <i class="feather-x me-1"></i>Clear
                    </a>
                    @endif

                    <span class="ms-auto text-muted fs-12">
                        {{ $items->total() }} record(s)
                    </span>
                </div>
            </div>
        </div>
    </form>

    {{-- ── TABLE ── --}}
    <form id="reprintForm" method="POST" action="{{ route('tag-management.reprint') }}" target="_blank">
        @csrf
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-hover tm-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:42px;">
                                    <div class="form-check mb-0">
                                        <input type="checkbox" class="form-check-input" id="selectAll"
                                               onchange="toggleSelectAll(this)">
                                    </div>
                                </th>
                                <th style="width:5%">#</th>
                                <th>Tag No</th>
                                <th>Product</th>
                                <th>Metal / Purity</th>
                                <th>Gross Wt</th>
                                <th>HUID</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
   @php $rowNum = $items->firstItem(); @endphp

@forelse($grouped as $item)
@php
    $split    = $item->purchaseSplit;
    $siblings = null;
    $isGroup  = false;

    // If this item belongs to a multi-piece split, load all siblings
    if ($split && (int)($split->pieces ?? 1) > 1) {
        $siblings = \App\Models\StockItem::with(['productType','productSubType','productMaster'])
            ->where('purchase_split_id', $split->id)
            ->whereNotIn('status', ['sold'])
            ->get();
        $isGroup = $siblings->count() > 1;
    }

    // Display values — use split totals if grouped
    $displayTagNo   = $isGroup ? ($split->tag_no ?? $item->tag_no) : $item->tag_no;
    $displayGrossWt = $isGroup ? (float)($split->weight ?? $item->gross_weight) : (float)$item->gross_weight;
    $displayNetWt   = $isGroup ? (float)($split->net_weight ?? $item->net_weight) : (float)$item->net_weight;
    $displayHuid    = $isGroup
        ? $siblings->pluck('huid_number')->filter()->implode(', ')
        : ($item->huid_number ?? '');
    $displayPieces  = $isGroup ? $siblings->count() : 1;
    $allIds         = $isGroup ? $siblings->pluck('id')->toArray() : [$item->id];
    $firstId        = $item->id; // used for edit

    $metalColors = [
        'gold'     => ['bg'=>'#fef3c7','color'=>'#92400e'],
        'silver'   => ['bg'=>'#f1f5f9','color'=>'#475569'],
        'platinum' => ['bg'=>'#ede9fe','color'=>'#6d28d9'],
    ];
    $mc = $metalColors[strtolower($item->metal_type ?? '')] ?? ['bg'=>'#f3f4f6','color'=>'#6b7280'];

    $statusMap = [
        'in_stock' => ['bg'=>'#d1fae5','color'=>'#065f46','label'=>'In Stock'],
        'returned' => ['bg'=>'#fff7ed','color'=>'#92400e','label'=>'Returned'],
        'damaged'  => ['bg'=>'#fee2e2','color'=>'#991b1b','label'=>'Damaged'],
    ];
    $sc = $statusMap[$item->status] ?? ['bg'=>'#f3f4f6','color'=>'#374151','label'=>ucfirst($item->status)];
@endphp

<tr class="tm-row">
    <td>
        <div class="form-check mb-0">
            @foreach($allIds as $aid)
            <input type="checkbox" name="ids[]" value="{{ $aid }}"
                   class="form-check-input row-check"
                   onchange="updateSelectedCount()">
            @endforeach
        </div>
    </td>
    <td class="text-muted fs-13">{{ $rowNum++ }}</td>

    {{-- Tag No --}}
    <td>
        <span class="tm-tag-badge">{{ $displayTagNo }}</span>
        @if($isGroup)
        <div class="mt-1">
            <span class="badge fs-10 px-2 py-1"
                  style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">
                <i class="feather-layers me-1" style="font-size:9px"></i>
                {{ $displayPieces }} pcs · grouped
            </span>
        </div>
        @endif
    </td>

    {{-- Product --}}
    <td>
        <div class="fw-semibold fs-13">
            {{ $item->productMaster?->product_name ?? $item->product_name }}
        </div>
        <div class="fs-11 text-muted">
            {{ optional($item->productType)->type_name ?? '—' }}
        </div>
        @if($item->productSubType)
        <span class="badge mt-1"
              style="background:#fdf4ff;color:#7c3aed;border:1px solid #e9d5ff;font-size:10px;">
            {{ $item->productSubType->sub_type_name }}
            @if($item->productSubType->sub_type_code)
                ({{ $item->productSubType->sub_type_code }})
            @endif
        </span>
        @endif
    </td>

    {{-- Metal / Purity --}}
    <td>
        <span class="badge px-2 py-1 fs-11"
              style="background:{{ $mc['bg'] }};color:{{ $mc['color'] }}">
            {{ ucfirst($item->metal_type) }}
        </span>
        <div class="fs-11 text-muted mt-1">{{ $item->purity }}</div>
    </td>

    {{-- Gross Weight — shows TOTAL for grouped --}}
    <td>
        <span class="fw-semibold fs-13">{{ number_format($displayGrossWt, 3) }}</span>
        <span class="text-muted fs-11"> g</span>
        @if($isGroup)
        <div class="fs-11 text-muted">
            {{ $displayPieces }} × {{ number_format($item->gross_weight, 3) }}g
        </div>
        @elseif($displayNetWt && $displayNetWt != $displayGrossWt)
        <div class="fs-11 text-muted">Net: {{ number_format($displayNetWt, 3) }}g</div>
        @endif
    </td>

    {{-- HUID — shows combined for grouped --}}
    <td>
        @if($displayHuid)
            @if($isGroup)
                {{-- Show each HUID on its own line --}}
                @foreach($siblings as $sib)
                    @if($sib->huid_number)
                    <div>
                        <span class="tm-huid-badge" style="font-size:10px;">
                            {{ $sib->huid_number }}
                        </span>
                    </div>
                    @endif
                @endforeach
            @else
                <span class="tm-huid-badge">{{ $displayHuid }}</span>
            @endif
        @else
            <span class="text-muted fs-12">—</span>
        @endif
    </td>

    {{-- Status --}}
    <td>
        <span class="badge px-2 py-1 fs-11"
              style="background:{{ $sc['bg'] }};color:{{ $sc['color'] }};font-weight:600">
            {{ $sc['label'] }}
        </span>
    </td>

    {{-- Actions --}}
   <td class="text-end">
        <div class="d-flex align-items-center justify-content-end gap-2 flex-wrap">
            <button type="button" class="btn btn-sm tm-btn-edit"
                    onclick="openEditCanvas({{ $firstId }})" title="Edit">
                <i class="feather-edit-3 fs-12"></i> Edit
            </button>
            <a href="{{ route('tag-management.reprint.single', $item) }}"
               target="_blank" class="btn btn-sm tm-btn-reprint" title="Reprint">
                <i class="feather-printer fs-12"></i> Reprint
            </a>
            <button type="button" class="btn btn-sm tm-btn-pool"
                    onclick="openConvertPool({{ $firstId }})"
                    title="Convert to Non-HUID Ornament Pool">
                <i class="feather-shuffle fs-12"></i> Non-HUID
            </button>
        </div>
    </td>
</tr>

@empty
<tr>
    <td colspan="9" class="text-center py-5 text-muted">
        <i class="feather-tag d-block mb-2" style="font-size:36px;opacity:.2"></i>
        <p class="mb-1 fs-14">No non-sold stock items found.</p>
    </td>
</tr>
@endforelse
</tbody>
                    </table>
                </div>

                {{-- Pagination --}}
              {{-- Pagination --}}
@if($items->hasPages())
<div class="px-3 py-2 border-top d-flex align-items-center justify-content-between">
    <div class="text-muted fs-12">
        Showing {{ $items->firstItem() }} to {{ $items->lastItem() }}
        of {{ $items->total() }} results
    </div>
    <ul class="pagination pagination-sm mb-0" style="gap:2px;">

        {{-- Prev --}}
        <li class="page-item {{ $items->onFirstPage() ? 'disabled' : '' }}">
            <a class="page-link"
               href="{{ $items->previousPageUrl() }}"
               style="border-radius:6px;font-size:12px;padding:4px 10px;">
                «
            </a>
        </li>

        {{-- Page numbers --}}
        @php
            $current  = $items->currentPage();
            $last     = $items->lastPage();
            $window   = 2;
            $start    = max(1, $current - $window);
            $end      = min($last, $current + $window);
        @endphp

        {{-- First page + ellipsis --}}
        @if($start > 1)
            <li class="page-item">
                <a class="page-link" href="{{ $items->url(1) }}"
                   style="border-radius:6px;font-size:12px;padding:4px 10px;">1</a>
            </li>
            @if($start > 2)
            <li class="page-item disabled">
                <span class="page-link"
                      style="border-radius:6px;font-size:12px;padding:4px 8px;">…</span>
            </li>
            @endif
        @endif

        {{-- Window pages --}}
        @for($p = $start; $p <= $end; $p++)
            <li class="page-item {{ $p == $current ? 'active' : '' }}">
                <a class="page-link" href="{{ $items->url($p) }}"
                   style="border-radius:6px;font-size:12px;padding:4px 10px;
                          {{ $p == $current ? 'background:#1a3558;border-color:#1a3558;color:#fff;' : '' }}">
                    {{ $p }}
                </a>
            </li>
        @endfor

        {{-- Last page + ellipsis --}}
        @if($end < $last)
            @if($end < $last - 1)
            <li class="page-item disabled">
                <span class="page-link"
                      style="border-radius:6px;font-size:12px;padding:4px 8px;">…</span>
            </li>
            @endif
            <li class="page-item">
                <a class="page-link" href="{{ $items->url($last) }}"
                   style="border-radius:6px;font-size:12px;padding:4px 10px;">{{ $last }}</a>
            </li>
        @endif

        {{-- Next --}}
        <li class="page-item {{ !$items->hasMorePages() ? 'disabled' : '' }}">
            <a class="page-link"
               href="{{ $items->nextPageUrl() }}"
               style="border-radius:6px;font-size:12px;padding:4px 10px;">
                »
            </a>
        </li>

    </ul>
</div>
@endif

            </div>
        </div>
    </form>

</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="editTagCanvas"
     data-bs-backdrop="true" style="width:min(520px,100vw);">
    <div class="offcanvas-header py-3 border-0"
         style="background:linear-gradient(135deg,#1e3a5f,#2d5986);">
        <div>
            <h6 class="fw-bold text-white mb-0"><i class="feather-edit-3 me-2"></i>Edit Tag</h6>
            <div class="fs-11 text-white opacity-70 mt-1" id="editSubtitle">—</div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto"
                data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body p-4" style="overflow-y:auto;">
        <input type="hidden" id="edit_id">

        {{-- ── Purity (always shown) ── --}}
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Purity</label>
            <input type="text" id="edit_purity" class="form-control"
                   placeholder="22K, 18K...">
        </div>

        {{-- ── SINGLE item: HUID field ── --}}
        <div class="mb-3" id="edit_huid_single_wrap">
            <label class="form-label fw-semibold fs-12">HUID No</label>
            <input type="text" id="edit_huid" class="form-control"
                   placeholder="X4SYXD"
                   oninput="this.value=this.value.toUpperCase()">
        </div>

        {{-- ── SINGLE item: Gross Weight ── --}}
        <div class="row g-3 mb-3" id="edit_single_weight_wrap">
            <div class="col-6">
                <label class="form-label fw-semibold fs-12">
                    Gross Weight (g) <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <input type="number" id="edit_gross_weight" class="form-control"
                           step="0.001" min="0.001" oninput="editRecalc()">
                    <span class="input-group-text">g</span>
                </div>
                <div class="mt-1 fs-11" id="edit_weight_hint" style="display:none;">
                    Bulk remaining:
                    <span id="edit_remaining_wt" class="fw-semibold text-primary"></span>g
                    &nbsp;·&nbsp; Max allowed:
                    <span id="edit_max_wt" class="fw-semibold text-success"></span>g
                </div>
            </div>
            <div class="col-6">
                <label class="form-label fw-semibold fs-12">Wastage %</label>
                <div class="input-group">
                    <input type="number" id="edit_wastage" class="form-control"
                           step="0.001" min="0" max="50" value="0" oninput="editRecalc()">
                    <span class="input-group-text">%</span>
                </div>
            </div>
        </div>

        {{-- ── GROUPED item: per-sibling weight + HUID ── --}}
        <div id="edit_siblings_wrap" style="display:none;" class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-label fw-semibold fs-12 mb-0">
                    <i class="feather-layers me-1 text-primary"></i>
                    Pieces — Weight &amp; HUID
                </label>
                <span class="fs-11 text-muted">
                    Total: <strong class="text-success" id="edit_siblings_total">0.000g</strong>
                </span>
            </div>

            <div id="edit_siblings_list">
                {{-- Filled dynamically by JS --}}
            </div>

            {{-- Group total summary --}}
            <div class="mt-2 p-2 rounded fs-12"
                 style="background:#f0fdf4;border:1px solid #86efac;">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">New Group Total</span>
                    <span class="fw-bold" id="edit_group_total_display">0.000g</span>
                </div>
                <div class="d-flex justify-content-between mt-1">
                    <span class="text-muted">Original Total</span>
                    <span class="fw-semibold text-muted" id="edit_group_original_display">0.000g</span>
                </div>
                <div class="d-flex justify-content-between mt-1">
                    <span class="text-muted">Bulk Remaining</span>
                    <span class="fw-semibold text-primary" id="edit_group_remaining_display">0.000g</span>
                </div>
            </div>

            {{-- Wastage for grouped --}}
            <div class="mt-3">
                <label class="form-label fw-semibold fs-12">Wastage %</label>
                <div class="input-group input-group-sm" style="max-width:160px;">
                    <input type="number" id="edit_wastage_group" class="form-control"
                           step="0.001" min="0" max="50" value="0"
                           oninput="
                               document.getElementById('edit_wastage').value = this.value;
                               editRecalc();
                           ">
                    <span class="input-group-text">%</span>
                </div>
            </div>
        </div>

        {{-- ── Making Charge ── --}}
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Making Charge</label>
            <div class="d-flex gap-2 mb-2">
                <button type="button" id="editMcBtnG" class="edit-mc-pill active"
                        onclick="editSetMcType('per_gram')">₹/gram</button>
                <button type="button" id="editMcBtnP" class="edit-mc-pill"
                        onclick="editSetMcType('per_piece')">₹/piece</button>
            </div>
            <input type="hidden" id="edit_mc_type" value="per_gram">
            <div class="input-group">
                <span class="input-group-text">₹</span>
                <input type="number" id="edit_mc_rate" class="form-control"
                       step="0.01" min="0" placeholder="0.00" oninput="editRecalc()">
            </div>
        </div>

        {{-- ── Size ── --}}
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Size</label>
            <input type="text" id="edit_size" class="form-control"
                   placeholder="16, M, Free Size">
        </div>

        {{-- ── Reference No ── --}}
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Reference No</label>
            <input type="text" id="edit_reference_no" class="form-control"
                   placeholder="e.g. REF-001" maxlength="100">
        </div>

        {{-- ── Product Type + Sub Type ── --}}
        <div class="row g-3 mb-3">
            <div class="col-6">
                <label class="form-label fw-semibold fs-12">Product Type</label>
                <select id="edit_product_type_id" class="s2-select w-100">
                    <option value="">— Select —</option>
                    @foreach(\App\Models\ProductType::orderBy('sort_order')->get() as $pt)
                    <option value="{{ $pt->id }}">{{ $pt->type_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6">
                <label class="form-label fw-semibold fs-12">Product Sub Type</label>
                <select id="edit_product_sub_type_id" class="s2-select w-100">
                    <option value="">— Select —</option>
                </select>
                <div class="mt-1 fs-11 text-muted" id="edit_sub_type_code_display"
                     style="display:none;">
                    Code: <span id="edit_sub_type_code_val" class="fw-semibold text-primary"></span>
                </div>
            </div>
        </div>

        {{-- ── Product Master + Counter ── --}}
        <div class="row g-3 mb-3">
            <div class="col-6">
                <label class="form-label fw-semibold fs-12">Product Master</label>
                <select id="edit_product_master_id" class="s2-select w-100">
                    <option value="">— None —</option>
                    @foreach(\App\Models\ProductMaster::orderBy('product_name')->get() as $pm)
                    <option value="{{ $pm->id }}"
                            data-type="{{ $pm->product_type_id }}"
                            data-subtype="{{ $pm->product_sub_type_id }}">
                        {{ $pm->product_name }}
                        @if($pm->product_code) ({{ $pm->product_code }}) @endif
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6">
                <label class="form-label fw-semibold fs-12">Rack / Counter</label>
                <select id="edit_counter_id" class="s2-select w-100">
                    <option value="">— None —</option>
                    @foreach(\App\Models\Counter::orderBy('sort_order')->get() as $c)
                    <option value="{{ $c->id }}">
                        {{ $c->counter_name }} ({{ $c->counter_code }})
                    </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- ── Design Type + Status ── --}}
        <div class="row g-3 mb-3">
            <div class="col-6">
                <label class="form-label fw-semibold fs-12">Design Type</label>
                <select id="edit_design_type_id" class="s2-select w-100">
                    <option value="">— None —</option>
                    @foreach(\App\Models\DesignType::orderBy('sort_order')->get() as $d)
                    <option value="{{ $d->id }}">{{ $d->design_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6">
                <label class="form-label fw-semibold fs-12">Status</label>
                <select id="edit_status" class="s2-select w-100">
                    <option value="in_stock">In Stock</option>
                    <option value="returned">Returned</option>
                    <option value="damaged">Damaged</option>
                </select>
            </div>
        </div>

        {{-- ── Cost Preview ── --}}
        <div class="rounded-3 p-3 mb-3"
             style="background:#f0fdf4;border:1px solid #86efac;font-size:12px;">
            <div class="fw-semibold text-success mb-2">💰 Cost Preview</div>
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Metal Cost</span>
                <span class="fw-bold" id="edit_metal_display">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Making</span>
                <span class="fw-bold" id="edit_making_display">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between border-top pt-2 mt-1">
                <span class="fw-bold">Total</span>
                <span class="fw-bold text-success" id="edit_total_display">₹0.00</span>
            </div>
        </div>

        {{-- ── Reason for Edit ── --}}
        <div class="mb-4">
            <label class="form-label fw-semibold fs-12">Reason for Edit</label>
            <input type="text" id="edit_note" class="form-control"
                   placeholder="e.g. HUID correction, weight re-measured...">
        </div>
    </div>

    <div class="border-top px-4 py-3 d-flex gap-2" style="background:#fff;">
        <button type="button" class="btn btn-light fw-semibold"
                data-bs-dismiss="offcanvas">Cancel</button>
        <button type="button" class="btn btn-primary fw-bold flex-grow-1"
                id="editSaveBtn" onclick="saveTagEdit()" style="height:46px;">
            <span class="spinner-border spinner-border-sm me-2 d-none" id="editSpinner"></span>
            <i class="feather-save me-2" id="editBtnIcon"></i>
            Save Changes
        </button>
    </div>
</div>





<div class="offcanvas offcanvas-end" tabindex="-1" id="convertPoolCanvas"
     data-bs-backdrop="true" style="width:min(480px,100vw);">
 
    {{-- Header --}}
    <div class="offcanvas-header py-3 border-0"
         style="background:linear-gradient(135deg,#78350f,#d97706);">
        <div>
            <h6 class="fw-bold text-white mb-0">
                <i class="feather-shuffle me-2"></i>Convert to Non-HUID
            </h6>
            <div class="fs-11 text-white opacity-75 mt-1" id="cpModalSubtitle">
                Move tag weight to Ornament Pool
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto"
                data-bs-dismiss="offcanvas"></button>
    </div>
 
    {{-- Body --}}
    <div class="offcanvas-body p-4" style="overflow-y:auto;">
 
        {{-- Loading state --}}
        <div id="cpLoadingState" class="text-center py-5">
            <div class="spinner-border text-warning" style="width:2.2rem;height:2.2rem;"></div>
            <div class="mt-2 text-muted fs-13">Loading tag details…</div>
        </div>
 
        {{-- Content (hidden until loaded) --}}
        <div id="cpContent" style="display:none;">
 
            {{-- Tag summary card --}}
            <div class="rounded-3 p-3 mb-3"
                 style="background:#fffbeb;border:1.5px solid #fde68a;">
                <div class="fs-11 fw-semibold text-muted text-uppercase mb-2"
                     style="letter-spacing:.06em;">Tag Details</div>
                <div class="row g-2 fs-13">
                    <div class="col-6">
                        <span class="text-muted fs-11">Tag No</span>
                        <div class="fw-bold font-monospace" id="cp_tag_no">—</div>
                    </div>
                    <div class="col-6">
                        <span class="text-muted fs-11">Product</span>
                        <div class="fw-semibold" id="cp_product_name">—</div>
                    </div>
                    <div class="col-4">
                        <span class="text-muted fs-11">Metal</span>
                        <div class="fw-semibold" id="cp_metal_type">—</div>
                    </div>
                    <div class="col-4">
                        <span class="text-muted fs-11">Purity</span>
                        <div class="fw-semibold" id="cp_purity">—</div>
                    </div>
                    <div class="col-4">
                        <span class="text-muted fs-11">Weight</span>
                        <div class="fw-bold" id="cp_weight" style="color:#b45309;">—</div>
                    </div>
                    <div class="col-12" id="cp_huid_row">
                        <span class="text-muted fs-11">HUID</span>
                        <div class="fs-12 fw-semibold font-monospace"
                             id="cp_huid_no" style="color:#92400e;">—</div>
                    </div>
                    <div class="col-12" id="cp_group_badge_row" style="display:none;">
                        <span class="badge fs-11 px-2 py-1 mt-1"
                              style="background:#dbeafe;color:#1d4ed8;border:1px solid #93c5fd;">
                            <i class="feather-layers me-1" style="font-size:9px"></i>
                            <span id="cp_pieces">0</span> pcs · grouped split
                        </span>
                    </div>
                </div>
            </div>
 
            {{-- Warning banner --}}
            <div class="rounded-3 p-3 mb-3 d-flex gap-2"
                 style="background:#fee2e2;border:1px solid #fca5a5;">
                <i class="feather-alert-triangle text-danger mt-1 flex-shrink-0"></i>
                <div class="fs-12 text-danger">
                    <strong>This action is permanent.</strong>
                    The tag and its stock item(s) will be <strong>deleted</strong>
                    and the weight added to the Ornament Pool.
                    Bulk purchase remaining weight will be restored.
                </div>
            </div>
 
            {{-- MRP Product selector --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-12">
                    MRP Product (Ornament Pool)
                    <span class="text-danger">*</span>
                </label>
                <select id="cp_product_master_id" class="cp-select2 w-100">
                    <option value="">— Select MRP Product —</option>
                </select>
                <div class="mt-1 fs-11 text-muted">
                    Only products with <code>ornament_type = mrp</code> are listed.
                    Same-metal matches are <strong style="color:#b45309;">highlighted</strong>.
                </div>
            </div>
 
            {{-- Notes --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-12">Notes (optional)</label>
                <input type="text" id="cp_notes" class="form-control"
                       placeholder="e.g. Customer returned, sent to karigar…"
                       maxlength="500">
            </div>
 
        </div>{{-- /cpContent --}}
 
    </div>{{-- /offcanvas-body --}}
 
    {{-- Footer --}}
    <div class="border-top px-4 py-3 d-flex gap-2" id="cpFooter"
         style="background:#fff;display:none!important;">
        <button type="button" class="btn btn-light fw-semibold"
                data-bs-dismiss="offcanvas">Cancel</button>
        <button type="button" class="btn btn-danger fw-bold flex-grow-1"
                id="cpConfirmBtn" onclick="confirmConvertToPool()"
                style="height:46px;border-radius:10px;">
            <span class="spinner-border spinner-border-sm me-2 d-none" id="cpSpinner"></span>
            <i class="feather-shuffle me-2" id="cpBtnIcon"></i>
            Confirm Convert to Pool
        </button>
    </div>
 
</div>

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
<style>
/* ── Toast ──────────────────────────────────────────────── */
.ajax-toast { position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1); }
.ajax-toast.show { transform:translateX(0); }
.ajax-toast.toast-success { background:#d1fae5;border-left:4px solid #10b981;color:#065f46; }
.ajax-toast.toast-error   { background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b; }
.ajax-toast .toast-close  { margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6; }

/* ── Stat Cards ─────────────────────────────────────────── */
.tm-stat-card { background:#fff;border:1px solid #f0f0f0;border-radius:12px;padding:14px 16px;display:flex;align-items:center;gap:12px;box-shadow:0 1px 6px rgba(0,0,0,.05);height:100%; }
.tm-stat-icon { width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0; }
.tm-stat-lbl  { font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;margin-bottom:2px; }
.tm-stat-val  { font-size:22px;font-weight:700;color:#111827;line-height:1.1; }

/* ── Table ──────────────────────────────────────────────── */
.tm-table thead th { font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;background:#fafafa;border-bottom:1px solid #f3f4f6;padding:10px 14px;white-space:nowrap; }
.tm-table tbody td { padding:12px 14px;vertical-align:middle;font-size:13px;border-bottom:1px solid #f9fafb;color:#374151; }
.tm-table tbody tr:last-child td { border-bottom:none; }
.tm-table tbody tr.tm-row:hover td { background:#f9fafb; }

/* ── Tag / HUID badges ──────────────────────────────────── */
.tm-tag-badge  { background:#f0fdf4;border:1px solid #86efac;color:#15803d;border-radius:6px;padding:3px 10px;font-size:11px;font-weight:700;font-family:'Courier New',monospace; }
.tm-huid-badge { background:#fef3c7;border:1px solid #fde68a;color:#92400e;border-radius:4px;padding:2px 8px;font-size:11px;font-weight:700;font-family:'Courier New',monospace; }

/* ── Buttons ────────────────────────────────────────────── */
.tm-btn-reprint { font-size:12px;padding:5px 12px;border:1px solid #e5e7eb;border-radius:7px;background:#fff;color:#374151;display:inline-flex;align-items:center;gap:4px;transition:all .15s ease;text-decoration:none; }
.tm-btn-reprint:hover { background:#1a3558;border-color:#1a3558;color:#fff;text-decoration:none; }
.tm-btn-edit { font-size:12px;padding:5px 12px;border:1px solid #e5e7eb;border-radius:7px;background:#fff;color:#374151;display:inline-flex;align-items:center;gap:4px;transition:all .15s; }
.tm-btn-edit:hover { background:#7c3aed;border-color:#7c3aed;color:#fff; }
.edit-mc-pill { padding:5px 14px;border-radius:20px;font-size:12px;font-weight:600;cursor:pointer;border:1.5px solid #dee2e6;background:#fff;color:#6c757d;transition:all .18s; }
.edit-mc-pill.active { background:#7c3aed;border-color:#7c3aed;color:#fff; }

/* ── Child rows ─────────────────────────────────────────── */
.tm-child-row td { background:#fafbff!important;padding:7px 14px!important;border-bottom:1px solid #f0f0f0!important; }
.tm-child-row:last-child td { border-bottom:1px solid #f3f4f6!important; }

/* ── Select2 purple theme ───────────────────────────────── */
.select2-container { z-index: 99999 !important; }
.select2-container--default .select2-selection--single {
    height:38px; border:1px solid #dee2e6; border-radius:8px;
    display:flex; align-items:center; padding:0 8px;
    font-size:13px; background:#fff;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height:36px; color:#374151; padding-left:4px; padding-right:28px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height:36px; right:6px;
}
.select2-container--default .select2-selection--single .select2-selection__clear {
    font-size:16px; margin-right:4px; color:#9ca3af;
}
.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open  .select2-selection--single {
    border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,.12); outline:none;
}
.select2-dropdown {
    border:1px solid #e5e7eb; border-radius:10px;
    box-shadow:0 8px 24px rgba(0,0,0,.12); font-size:13px;
    overflow:hidden;
}
.select2-container--default .select2-search--dropdown .select2-search__field {
    border:1px solid #e5e7eb; border-radius:6px;
    padding:6px 10px; font-size:13px; outline:none;
}
.select2-container--default .select2-search--dropdown .select2-search__field:focus {
    border-color:#7c3aed;
}
.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background:#7c3aed; color:#fff;
}
.select2-container--default .select2-results__option[aria-selected=true] {
    background:#ede9fe; color:#6d28d9;
}
.select2-results__option { padding:8px 12px; }

/* Fix width inside offcanvas columns */
.select2-container { width: 100% !important; }

.tm-btn-pool {
    font-size:11px;padding:4px 10px;
    border:1px solid #fde68a;border-radius:7px;
    background:#fffbeb;color:#92400e;
    display:inline-flex;align-items:center;gap:4px;
    transition:all .15s;
}
.tm-btn-pool:hover { background:#d97706;border-color:#d97706;color:#fff; }
/* ── Fix pagination size ── */
.pagination .page-link {
    font-size: 12px !important;
    padding: 4px 10px !important;
    line-height: 1.4 !important;
    min-width: 30px;
    text-align: center;
}
.pagination .page-item.active .page-link {
    background-color: #1a3558 !important;
    border-color: #1a3558 !important;
}

</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
/* ═══════════════════════════════════════════════════════════
   TOAST
═══════════════════════════════════════════════════════════ */
let toastTimer = null;
function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast show ' + (t === 'success' ? 'toast-success' : 'toast-error');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

/* ═══════════════════════════════════════════════════════════
   BULK SELECT / REPRINT
═══════════════════════════════════════════════════════════ */
function toggleSelectAll(cb) {
    document.querySelectorAll('.row-check').forEach(c => c.checked = cb.checked);
    updateSelectedCount();
}
function updateSelectedCount() {
    const checked = document.querySelectorAll('.row-check:checked').length;
    const total   = document.querySelectorAll('.row-check').length;
    document.getElementById('selectedCount').textContent = checked;
    document.getElementById('selectedBadge').style
        .setProperty('display', checked > 0 ? 'inline-flex' : 'none', 'important');
    document.getElementById('reprintSelectedBtn').style.display =
        checked > 0 ? 'inline-flex' : 'none';
    document.getElementById('selectAll').indeterminate = checked > 0 && checked < total;
    document.getElementById('selectAll').checked = checked === total && total > 0;
}
function reprintSelected() {
    if (!document.querySelectorAll('.row-check:checked').length) {
        showToast('Select at least one item first.', 'error'); return;
    }
    document.getElementById('reprintForm').submit();
}

/* ═══════════════════════════════════════════════════════════
   SELECT2 HELPERS
═══════════════════════════════════════════════════════════ */
function s2Init($el) {
    if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy');
    $el.select2({
        dropdownParent : $('#editTagCanvas'),
        width          : '100%',
        allowClear     : true,
        placeholder    : '— Select —',
    });
}
function s2Set(id, val) {
    $('#' + id).val(val || '').trigger('change.select2');
}
function s2Get(id) {
    return $('#' + id).val() || null;
}

function initAllSelect2() {
    $('#editTagCanvas .s2-select').each(function () { s2Init($(this)); });
    $('#edit_product_type_id').off('change.s2tag').on('change.s2tag', function () {
        loadSubTypes($(this).val());
    });
}
document.getElementById('editTagCanvas')
    .addEventListener('shown.bs.offcanvas', initAllSelect2);

/* ═══════════════════════════════════════════════════════════
   SUB-TYPE HELPERS
═══════════════════════════════════════════════════════════ */
function updateSubTypeCode(selectEl) {
    const code    = selectEl?.options[selectEl.selectedIndex]?.dataset?.code ?? '';
    const display = document.getElementById('edit_sub_type_code_display');
    document.getElementById('edit_sub_type_code_val').textContent = code;
    display.style.display = code ? 'block' : 'none';
}

function populateSubTypes(subTypes, selectedId = null) {
    const $sel = $('#edit_product_sub_type_id');
    if ($sel.hasClass('select2-hidden-accessible')) $sel.select2('destroy');
    $sel.empty().append(new Option('— Select —', ''));
    (subTypes || []).forEach(st => {
        const label = st.sub_type_name + (st.sub_type_code ? ` (${st.sub_type_code})` : '');
        const opt   = new Option(label, st.id, false, String(st.id) === String(selectedId));
        opt.dataset.code = st.sub_type_code ?? '';
        $sel.append(opt);
    });
    s2Init($sel);
    $sel.off('change.code').on('change.code', function () { updateSubTypeCode(this); });
    if (selectedId) $sel.val(String(selectedId)).trigger('change.select2');
    updateSubTypeCode($sel[0]);
}

function loadSubTypes(typeId, selectedId = null) {
    const $sel = $('#edit_product_sub_type_id');
    if (!typeId) { populateSubTypes([], null); return; }
    if ($sel.hasClass('select2-hidden-accessible')) $sel.select2('destroy');
    $sel.empty().append(new Option('— Loading… —', '')).prop('disabled', true);
    fetch(`/tag-management/sub-types?type_id=${typeId}`, {
        headers: {
            'Accept'      : 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        }
    })
    .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
    .then(data => {
        $sel.prop('disabled', false);
        populateSubTypes(data.sub_types || [], selectedId);
    })
    .catch(() => {
        $sel.prop('disabled', false);
        populateSubTypes([], null);
        showToast('Could not load sub types.', 'error');
    });
}

/* ═══════════════════════════════════════════════════════════
   GLOBAL STATE
═══════════════════════════════════════════════════════════ */
let editRatePerGram     = 0;
let editOriginalWeight  = 0;
let editRemainingWeight = 0;
let editIsGroup         = false;
let editSiblingsData    = [];

/* ═══════════════════════════════════════════════════════════
   OPEN EDIT CANVAS
═══════════════════════════════════════════════════════════ */
function openEditCanvas(id) {
    fetch(`/tag-management/${id}/edit`, {
        headers: {
            'Accept'      : 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        }
    })
    .then(r => r.json())
    .then(({ item }) => {

        /* ── Store global state ── */
        editRatePerGram     = item.rate_per_gram         || 0;
        editOriginalWeight  = item.original_gross_weight || item.gross_weight || 0;
        editRemainingWeight = item.remaining_weight      || 0;
        editIsGroup         = item.is_group              || false;
        editSiblingsData    = item.siblings              || [];

        /* ── Hidden ID ── */
        document.getElementById('edit_id').value = item.id;

        /* ── Header subtitle ── */
        if (item.is_group) {
            document.getElementById('editSubtitle').innerHTML =
                `${item.tag_no} &nbsp;·&nbsp;
                 <span style="color:#86efac">${item.group_pieces} pcs</span>
                 &nbsp;·&nbsp; Total:
                 <strong style="color:#fde68a">
                     ${parseFloat(item.group_total_weight).toFixed(3)}g
                 </strong>`;
        } else {
            document.getElementById('editSubtitle').textContent = item.tag_no;
        }

        /* ── Common fields ── */
        document.getElementById('edit_purity').value       = item.purity             ?? '';
        document.getElementById('edit_mc_rate').value      = item.making_charge_rate ?? 0;
        document.getElementById('edit_size').value         = item.size               ?? '';
        document.getElementById('edit_reference_no').value = item.reference_no      ?? '';
        document.getElementById('edit_note').value         = '';

        /* ── Toggle grouped vs single UI ── */
        if (item.is_group) {
            /* Show siblings section, hide single weight/HUID */
            document.getElementById('edit_huid_single_wrap').style.display   = 'none';
            document.getElementById('edit_single_weight_wrap').style.display = 'none';
            document.getElementById('edit_siblings_wrap').style.display      = 'block';
            document.getElementById('edit_weight_hint').style.display        = 'none';

            /* Set wastage in group field */
            document.getElementById('edit_wastage').value       = item.wastage_percent ?? 0;
            document.getElementById('edit_wastage_group').value = item.wastage_percent ?? 0;

            /* Original total + remaining for display */
            document.getElementById('edit_group_original_display').textContent =
                parseFloat(item.group_total_weight).toFixed(3) + 'g';
            document.getElementById('edit_group_remaining_display').textContent =
                parseFloat(item.remaining_weight || 0).toFixed(3) + 'g';

            /* Build sibling rows */
            buildSiblingRows(item.siblings);

        } else {
            /* Show single HUID + weight, hide siblings */
            document.getElementById('edit_huid_single_wrap').style.display   = 'block';
            document.getElementById('edit_single_weight_wrap').style.display = 'flex';
            document.getElementById('edit_siblings_wrap').style.display      = 'none';

            document.getElementById('edit_huid').value          = item.huid_number     ?? '';
            document.getElementById('edit_gross_weight').value  = item.gross_weight    ?? '';
            document.getElementById('edit_wastage').value       = item.wastage_percent ?? 0;

            /* Weight hint */
            const maxAllowed = editOriginalWeight + editRemainingWeight;
            document.getElementById('edit_remaining_wt').textContent =
                parseFloat(editRemainingWeight).toFixed(3);
            document.getElementById('edit_max_wt').textContent =
                parseFloat(maxAllowed).toFixed(3);
            document.getElementById('edit_weight_hint').style.display = 'block';
        }

        editSetMcType(item.making_charge_type || 'per_gram');
        editRecalc();

        /* ── Show offcanvas ── */
        new bootstrap.Offcanvas(document.getElementById('editTagCanvas')).show();

        /* ── Set Select2 values after offcanvas shown ── */
        setTimeout(() => {
            s2Set('edit_product_type_id',   item.product_type_id);
            s2Set('edit_product_master_id', item.product_master_id);
            s2Set('edit_counter_id',        item.counter_id);
            s2Set('edit_design_type_id',    item.design_type_id);
            s2Set('edit_status',            item.status ?? 'in_stock');
            populateSubTypes(item.sub_types || [], item.product_sub_type_id);
        }, 200);
    })
    .catch(() => showToast('Could not load tag.', 'error'));
}

/* ═══════════════════════════════════════════════════════════
   BUILD SIBLING ROWS
═══════════════════════════════════════════════════════════ */
function buildSiblingRows(siblings) {
    const list = document.getElementById('edit_siblings_list');
    list.innerHTML = '';

    (siblings || []).forEach((sib, i) => {
        const isCurrent = sib.is_current;
        const div = document.createElement('div');
        div.className = 'mb-2 p-2 rounded';
        div.style.cssText = isCurrent
            ? 'background:#eff6ff;border:1.5px solid #93c5fd;'
            : 'background:#f9fafb;border:1px solid #e5e7eb;';

        div.innerHTML = `
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge fs-10 px-2 py-1"
                      style="background:${isCurrent ? '#dbeafe' : '#f3f4f6'};
                             color:${isCurrent ? '#1d4ed8' : '#6b7280'};
                             border:1px solid ${isCurrent ? '#93c5fd' : '#e5e7eb'};">
                    Piece ${sib.piece_no}
                    ${isCurrent
                        ? '<span style="font-size:9px;opacity:.8"> · this</span>'
                        : ''}
                </span>
                <span class="text-muted fs-11 fw-semibold">${sib.tag_no}</span>
            </div>
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-11 mb-1 text-muted">
                        Weight (g)
                    </label>
                    <div class="input-group input-group-sm">
                        <input type="number"
                               class="form-control sibling-weight-input"
                               id="sib_weight_${i}"
                               data-sib-index="${i}"
                               data-sib-id="${sib.id}"
                               value="${parseFloat(sib.gross_weight).toFixed(3)}"
                               step="0.001" min="0.001"
                               oninput="updateSiblingTotal()">
                        <span class="input-group-text">g</span>
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-11 mb-1 text-muted">
                        HUID
                    </label>
                    <input type="text"
                           class="form-control form-control-sm sibling-huid-input"
                           id="sib_huid_${i}"
                           data-sib-index="${i}"
                           data-sib-id="${sib.id}"
                           value="${sib.huid_number || ''}"
                           placeholder="XXXXXX"
                           maxlength="20"
                           oninput="this.value=this.value.toUpperCase()">
                </div>
            </div>`;

        list.appendChild(div);
    });

    updateSiblingTotal();
}

/* ═══════════════════════════════════════════════════════════
   SIBLING TOTAL RECALC
═══════════════════════════════════════════════════════════ */
function updateSiblingTotal() {
    const inputs = document.querySelectorAll('.sibling-weight-input');
    let total = 0;
    inputs.forEach(inp => { total += parseFloat(inp.value) || 0; });

    const fmt  = total.toFixed(3) + 'g';
    const orig = parseFloat(
        (document.getElementById('edit_group_original_display')?.textContent || '0')
    ) || 0;
    const maxAllowed = orig + editRemainingWeight;
    const overLimit  = total > maxAllowed + 0.0005;

    document.getElementById('edit_siblings_total').textContent      = fmt;
    document.getElementById('edit_group_total_display').textContent = fmt;

    const totEl = document.getElementById('edit_group_total_display');
    totEl.style.color = overLimit ? '#ef4444' : '#059669';

    if (overLimit) {
        totEl.title = `Exceeds max allowed (${maxAllowed.toFixed(3)}g)`;
    } else {
        totEl.title = '';
    }

    editRecalc();
}

/* ═══════════════════════════════════════════════════════════
   MAKING CHARGE TYPE TOGGLE
═══════════════════════════════════════════════════════════ */
function editSetMcType(type) {
    document.getElementById('edit_mc_type').value = type;
    document.getElementById('editMcBtnG').classList.toggle('active', type === 'per_gram');
    document.getElementById('editMcBtnP').classList.toggle('active', type === 'per_piece');
    editRecalc();
}

/* ═══════════════════════════════════════════════════════════
   COST RECALC
═══════════════════════════════════════════════════════════ */
function editRecalc() {
    let grossWt = 0;

    if (editIsGroup) {
        /* For grouped: sum all sibling weights */
        document.querySelectorAll('.sibling-weight-input')
            .forEach(inp => { grossWt += parseFloat(inp.value) || 0; });
    } else {
        grossWt = parseFloat(document.getElementById('edit_gross_weight').value) || 0;
    }

    const mcType    = document.getElementById('edit_mc_type').value;
    const mcRate    = parseFloat(document.getElementById('edit_mc_rate').value) || 0;
    const metalCost = parseFloat((grossWt * editRatePerGram).toFixed(2));
    const mcAmt     = mcType === 'per_gram'
        ? parseFloat((grossWt * mcRate).toFixed(2))
        : parseFloat(mcRate.toFixed(2));

    const fmt = v => '₹' + v.toLocaleString('en-IN', { minimumFractionDigits: 2 });
    document.getElementById('edit_metal_display').textContent  = fmt(metalCost);
    document.getElementById('edit_making_display').textContent = fmt(mcAmt);
    document.getElementById('edit_total_display').textContent  = fmt(metalCost + mcAmt);

    /* Weight validation for single items */
    if (!editIsGroup) {
        const maxAllowed = editOriginalWeight + editRemainingWeight;
        document.getElementById('edit_gross_weight')
            .classList.toggle('is-invalid', grossWt > maxAllowed && maxAllowed > 0);
    }
}

/* ═══════════════════════════════════════════════════════════
   SAVE TAG EDIT
═══════════════════════════════════════════════════════════ */
function saveTagEdit() {
    const id  = document.getElementById('edit_id').value;
    const btn = document.getElementById('editSaveBtn');
    const sp  = document.getElementById('editSpinner');
    const ic  = document.getElementById('editBtnIcon');

    /* ── Validate grouped total ── */
    if (editIsGroup) {
        const inputs = document.querySelectorAll('.sibling-weight-input');
        let total = 0;
        inputs.forEach(inp => { total += parseFloat(inp.value) || 0; });

        const orig       = parseFloat(
            (document.getElementById('edit_group_original_display')?.textContent || '0')
        ) || 0;
        const maxAllowed = orig + editRemainingWeight;

        if (total > maxAllowed + 0.0005) {
            showToast(
                `Total weight (${total.toFixed(3)}g) exceeds max allowed (${maxAllowed.toFixed(3)}g).`,
                'error'
            );
            return;
        }

        let hasError = false;
        inputs.forEach((inp, i) => {
            const val = parseFloat(inp.value) || 0;
            if (val <= 0) {
                inp.classList.add('is-invalid');
                hasError = true;
            } else {
                inp.classList.remove('is-invalid');
            }
        });
        if (hasError) {
            showToast('All piece weights must be greater than 0.', 'error');
            return;
        }
    }

    btn.disabled = true;
    sp.classList.remove('d-none');
    ic.classList.add('d-none');

    /* ── Build siblings payload ── */
    let siblingsPayload = null;
    if (editIsGroup) {
        const weightInputs = document.querySelectorAll('.sibling-weight-input');
        const huidInputs   = document.querySelectorAll('.sibling-huid-input');

        siblingsPayload = editSiblingsData.map((sib, i) => ({
            id           : sib.id,
            gross_weight : parseFloat(weightInputs[i]?.value) || sib.gross_weight,
            huid_number  : (huidInputs[i]?.value || '').trim().toUpperCase() || null,
        }));
    }

    /* ── Payload ── */
    const payload = {
        purity              : document.getElementById('edit_purity').value.trim()       || null,
        huid_number         : editIsGroup
                                ? null
                                : (document.getElementById('edit_huid').value.trim()   || null),
        gross_weight        : editIsGroup
                                ? (parseFloat(
                                      document.querySelector('.sibling-weight-input')?.value
                                   ) || 0)
                                : document.getElementById('edit_gross_weight').value,
        wastage_percent     : document.getElementById('edit_wastage').value,
        making_charge_type  : document.getElementById('edit_mc_type').value,
        making_charge_rate  : document.getElementById('edit_mc_rate').value,
        size                : document.getElementById('edit_size').value.trim()         || null,
        reference_no        : document.getElementById('edit_reference_no').value.trim() || null,
        note                : document.getElementById('edit_note').value.trim()         || null,
        product_type_id     : s2Get('edit_product_type_id'),
        product_sub_type_id : s2Get('edit_product_sub_type_id'),
        product_master_id   : s2Get('edit_product_master_id'),
        counter_id          : s2Get('edit_counter_id'),
        design_type_id      : s2Get('edit_design_type_id'),
        status              : s2Get('edit_status'),
        siblings            : siblingsPayload,
    };

    fetch(`/tag-management/${id}`, {
        method : 'PUT',
        headers: {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : document.querySelector('meta[name="csrf-token"]').content,
            'Accept'       : 'application/json',
        },
        body: JSON.stringify(payload),
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        sp.classList.add('d-none');
        ic.classList.remove('d-none');
        if (data.status === 'success') {
            showToast(data.message, 'success');
            bootstrap.Offcanvas.getInstance(
                document.getElementById('editTagCanvas')
            )?.hide();
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast(data.message || 'Error saving changes.', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        sp.classList.add('d-none');
        ic.classList.remove('d-none');
        showToast('Network error.', 'error');
    });
}
</script>





<script>
/* ═══════════════════════════════════════════════════════════
   CONVERT TO NON-HUID / ORNAMENT POOL  (offcanvas)
═══════════════════════════════════════════════════════════ */
let cpCurrentItemId = null;
 
function openConvertPool(id) {
    cpCurrentItemId = id;
 
    // Reset UI to loading state
    document.getElementById('cpLoadingState').style.display = 'block';
    document.getElementById('cpContent').style.display      = 'none';
    document.getElementById('cpFooter').style.setProperty('display', 'none', 'important');
 
    // Destroy previous Select2 if any
    const $cpSel = $('#cp_product_master_id');
    if ($cpSel.hasClass('select2-hidden-accessible')) $cpSel.select2('destroy');
 
    // Open offcanvas
    new bootstrap.Offcanvas(document.getElementById('convertPoolCanvas')).show();
 
    // Fetch tag info from server
    fetch(`/tag-management/${id}/convert-pool-info`, {
        headers: {
            'Accept'      : 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        }
    })
    .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
    .then(({ tag, mrp_products }) => {
 
        // ── Fill tag summary ──────────────────────────────────────────
        document.getElementById('cp_tag_no').textContent       = tag.tag_no;
        document.getElementById('cp_product_name').textContent = tag.product_name;
        document.getElementById('cp_metal_type').textContent   =
            (tag.metal_type || '—').charAt(0).toUpperCase() + (tag.metal_type || '').slice(1);
        document.getElementById('cp_purity').textContent       = tag.purity  || '—';
        document.getElementById('cp_weight').textContent       =
            parseFloat(tag.gross_weight).toFixed(3) + ' g';
        document.getElementById('cp_pieces').textContent       = tag.pieces;
        document.getElementById('cpModalSubtitle').textContent =
            `Tag: ${tag.tag_no}  ·  ${parseFloat(tag.gross_weight).toFixed(3)}g → Pool`;
 
        // HUID row visibility
        if (tag.huid_number) {
            document.getElementById('cp_huid_no').textContent   = tag.huid_number;
            document.getElementById('cp_huid_row').style.display = 'block';
        } else {
            document.getElementById('cp_huid_row').style.display = 'none';
        }
 
        // Group badge
        document.getElementById('cp_group_badge_row').style.display =
            tag.is_group ? 'block' : 'none';
 
        // Default note
        document.getElementById('cp_notes').value = `Converted from tag ${tag.tag_no}`;
 
        // ── Populate MRP product Select2 ──────────────────────────────
        $cpSel.empty().append(new Option('— Select MRP Product —', ''));
 
        const metalLower = (tag.metal_type || '').toLowerCase();
        mrp_products.forEach(p => {
            const isMatch = p.metal_type && p.metal_type.toLowerCase() === metalLower;
            const opt     = new Option(p.label, p.id);
            if (isMatch) opt.setAttribute('data-match', '1');
            $cpSel.append(opt);
        });
 
        $cpSel.select2({
            dropdownParent : $('#convertPoolCanvas'),
            width          : '100%',
            allowClear     : true,
            placeholder    : '— Select MRP Product —',
            templateResult : function(data) {
                if (!data.id) return data.text;
                const span = document.createElement('span');
                span.textContent = data.text;
                if (data.element && data.element.getAttribute('data-match') === '1') {
                    span.style.cssText = 'font-weight:700;color:#b45309;';
                }
                return span;
            },
        });
 
        // ── Show content + footer ─────────────────────────────────────
        document.getElementById('cpLoadingState').style.display = 'none';
        document.getElementById('cpContent').style.display      = 'block';
        document.getElementById('cpFooter').style.removeProperty('display');
    })
    .catch(err => {
        console.error(err);
        showToast('Could not load tag details.', 'error');
        bootstrap.Offcanvas.getInstance(
            document.getElementById('convertPoolCanvas')
        )?.hide();
    });
}
 
function confirmConvertToPool() {
    const productMasterId = $('#cp_product_master_id').val();
    if (!productMasterId) {
        showToast('Please select an MRP product first.', 'error');
        return;
    }
 
    const btn = document.getElementById('cpConfirmBtn');
    const sp  = document.getElementById('cpSpinner');
    const ic  = document.getElementById('cpBtnIcon');
 
    btn.disabled = true;
    sp.classList.remove('d-none');
    ic.classList.add('d-none');
 
    fetch(`/tag-management/${cpCurrentItemId}/convert-to-pool`, {
        method : 'POST',
        headers: {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : document.querySelector('meta[name="csrf-token"]').content,
            'Accept'       : 'application/json',
        },
        body: JSON.stringify({
            product_master_id : productMasterId,
            notes             : document.getElementById('cp_notes').value.trim() || null,
        }),
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        sp.classList.add('d-none');
        ic.classList.remove('d-none');
 
        if (data.status === 'success') {
            bootstrap.Offcanvas.getInstance(
                document.getElementById('convertPoolCanvas')
            )?.hide();
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1400);
        } else {
            showToast(data.message || 'Conversion failed.', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        sp.classList.add('d-none');
        ic.classList.remove('d-none');
        showToast('Network error. Please try again.', 'error');
    });
}
</script>

@endpush