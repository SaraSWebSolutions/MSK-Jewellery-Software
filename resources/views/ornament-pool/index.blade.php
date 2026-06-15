{{-- resources/views/ornament-pool/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Ornament Pool')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══════════════════════════════════════════════════════════════════════════ --}}
{{-- OFFCANVAS — Use Ornament Pool                                             --}}
{{-- ══════════════════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="usePoolCanvas"
     aria-labelledby="usePoolCanvasLabel" style="width:480px">

    <div class="offcanvas-header py-3"
         style="background:linear-gradient(135deg,#1a3558,#25527e);border-bottom:none">
        <div>
            <h6 class="offcanvas-title text-white fw-bold mb-0" id="usePoolCanvasLabel">
                <i class="feather-shopping-bag me-2 text-warning"></i>
                Use Ornament Pool
            </h6>
            <div class="fs-11 text-white opacity-60 mt-1" id="canvasSubtitle">
                Create a new purchase from pool weight
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>

    {{-- Pool + Product Strip --}}
    <div id="canvasPoolStatus" class="px-3 py-2 d-none"
         style="background:#f0fdf4;border-bottom:2px solid #86efac">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <div id="canvasPoolBadge"
                     class="rounded-circle d-flex align-items-center justify-content-center
                            fw-bold text-white fs-13"
                     style="width:32px;height:32px"></div>
                <div>
                    <div class="fw-semibold fs-13" id="canvasPoolName">—</div>
                    <div class="fs-11 text-muted" id="canvasPoolPurity"></div>
                </div>
            </div>
            <div class="text-end">
                <div class="fs-11 text-muted" id="canvasAvailLabel">Available</div>
                <div class="fw-bold text-success fs-16" id="canvasAvail">0.000g</div>
            </div>
        </div>

        {{-- Product highlight strip (shown when a specific product is selected) --}}
        <div id="canvasProductStrip" class="d-none mt-2 rounded px-2 py-1"
             style="background:#eff6ff;border:1px solid #bfdbfe">
            <div class="d-flex align-items-center justify-content-between">
                <div class="fs-11 fw-semibold text-primary">
                    <i class="feather-tag me-1" style="font-size:10px"></i>
                    Product: <span id="canvasProductName">—</span>
                </div>
                <div class="fs-11 text-muted">
                    Balance: <strong class="text-primary" id="canvasProductStock">0.000g</strong>
                </div>
            </div>
            <div class="fs-11 text-muted mt-1">
                <i class="feather-info me-1" style="font-size:10px"></i>
                Total pool available: <strong id="canvasPoolAvailSub">0.000g</strong>
            </div>
        </div>
    </div>

    <div class="offcanvas-body" style="overflow-y:auto">

        <div class="alert mb-3" style="background:#fffbeb;border:1px solid #fde68a;
             border-radius:8px;padding:10px 14px;font-size:12px">
            <i class="feather-info me-1 text-warning"></i>
            This creates a new <strong>Bulk Purchase</strong> from pool weight.
            After saving you'll go directly to the <strong>Split page</strong>.
        </div>

        <input type="hidden" id="oc_product_master_id" value="">

        <div class="row g-3">

            {{-- Supplier --}}
            <div class="col-12">
                <label class="form-label fw-semibold fs-13">
                    Supplier <span class="text-danger">*</span>
                </label>
                <select id="oc_contact_id" class="form-select" style="width:100%">
                    <option value="">-- Select Supplier --</option>
                    @foreach($suppliers as $s)
                    <option value="{{ $s->id }}">
                        {{ $s->name }}{{ $s->phone ? ' ('.$s->phone.')' : '' }}
                    </option>
                    @endforeach
                </select>
                <div class="field-error" id="oc_contact_idError"></div>
            </div>

            {{-- Weight --}}
            <div class="col-6">
                <label class="form-label fw-semibold fs-13">
                    Weight to Use (g) <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <input type="number" id="oc_weight_used" class="form-control fw-bold"
                           step="0.001" min="0.001" placeholder="0.000"
                           oninput="calcOcEstimate()">
                    <span class="input-group-text fw-bold">g</span>
                </div>
                <div class="fs-11 text-muted mt-1">
                    Max: <strong class="text-success" id="oc_max_label">—</strong>
                </div>
                <div class="field-error" id="oc_weight_usedError"></div>
            </div>

            {{-- Rate --}}
            <div class="col-6">
                <label class="form-label fw-semibold fs-13">
                    Rate / gram (₹) <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text fw-bold">₹</span>
                    <input type="number" id="oc_rate_per_gram" class="form-control fw-bold"
                           step="0.01" min="0.01" placeholder="0.00"
                           oninput="calcOcEstimate()">
                </div>
                <div class="field-error" id="oc_rate_per_gramError"></div>
            </div>

            {{-- Date --}}
            <div class="col-12">
                <label class="form-label fw-semibold fs-13">
                    Date <span class="text-danger">*</span>
                </label>
                <input type="date" id="oc_usage_date" class="form-control"
                       value="{{ date('Y-m-d') }}">
                <div class="field-error" id="oc_usage_dateError"></div>
            </div>

            {{-- Notes --}}
            <div class="col-12">
                <label class="form-label fw-semibold fs-13">Notes (optional)</label>
                <input type="text" id="oc_notes" class="form-control fs-13"
                       placeholder="Any notes about this usage...">
            </div>

        </div>

        {{-- Live Estimate --}}
        <div id="oc_estimateBox" class="d-none mt-3 rounded p-3"
             style="background:linear-gradient(135deg,#1a3558,#25527e)">
            <div class="row text-white text-center">
                <div class="col-4">
                    <div class="fs-11 opacity-60 text-uppercase mb-1">Metal Value</div>
                    <div class="fw-bold fs-14" id="oc_est_metal">₹0.00</div>
                </div>
                <div class="col-4">
                    <div class="fs-11 opacity-60 text-uppercase mb-1">GST (3%)</div>
                    <div class="fw-bold fs-14 text-warning" id="oc_est_gst">₹0.00</div>
                </div>
                <div class="col-4">
                    <div class="fs-11 opacity-60 text-uppercase mb-1">Total</div>
                    <div class="fw-bold text-success fs-16" id="oc_est_total">₹0.00</div>
                </div>
            </div>
            <div class="text-center mt-2 fs-11 text-white opacity-60">
                After saving → Split page opens to tag products
            </div>
        </div>

    </div>

    {{-- Footer --}}
    <div class="offcanvas-footer px-3 py-3 d-flex gap-2 justify-content-end"
         style="border-top:1px solid #e2e8f0">
        <button type="button" class="btn btn-light-brand"
                data-bs-dismiss="offcanvas">Cancel</button>
        <button type="button" class="btn btn-success fw-bold px-4"
                id="oc_submitBtn" onclick="submitOcUse()">
            <span class="spinner-border spinner-border-sm me-2 d-none" id="oc_spinner"></span>
            <i class="feather-arrow-right-circle me-2" id="oc_btnIcon"></i>
            <span id="oc_btnText">Create Purchase & Go to Split</span>
        </button>
    </div>
</div>
{{-- /offcanvas --}}

{{-- PAGE HEADER --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Ornament Pool</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Ornament Pool</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('purchases.index') }}" class="btn btn-light-brand">
            <i class="feather-shopping-bag me-2"></i>Purchases
        </a>
    </div>
</div>

{{-- MAIN CONTENT --}}
<div class="main-content">

    {{-- Summary Banner --}}
    <div class="row g-3 mb-4">
        @php
            $totalGold   = $pools->where('metal_type','gold')->sum('available_weight');
            $totalSilver = $pools->where('metal_type','silver')->sum('available_weight');
        @endphp
        <div class="col-md-4">
            <div class="card" style="background:linear-gradient(135deg,#92400e,#d97706);border:none;">
                <div class="card-body py-3 text-white text-center">
                    <div class="fs-11 opacity-75 text-uppercase fw-semibold mb-1">Gold Available</div>
                    <div class="fw-bold" style="font-size:36px;line-height:1.1">{{ number_format($totalGold,3) }}g</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card" style="background:linear-gradient(135deg,#374151,#6b7280);border:none;">
                <div class="card-body py-3 text-white text-center">
                    <div class="fs-11 opacity-75 text-uppercase fw-semibold mb-1">Silver Available</div>
                    <div class="fw-bold" style="font-size:36px;line-height:1.1">{{ number_format($totalSilver,3) }}g</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card" style="background:linear-gradient(135deg,#1a3558,#25527e);border:none;">
                <div class="card-body py-3 text-white text-center">
                    <div class="fs-11 opacity-75 text-uppercase fw-semibold mb-1">Total Pools</div>
                    <div class="fw-bold" style="font-size:36px;line-height:1.1">{{ $pools->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    @forelse($pools as $pool)
    @php
        $color   = $pool->color;
        $usedPct = $pool->total_weight > 0
                    ? round(($pool->used_weight / $pool->total_weight) * 100, 1)
                    : 0;

        // ══════════════════════════════════════════════════════════════
        // ★ FIXED BALANCE CALCULATION
        //
        // Problem was: old code only subtracted product-specific usages
        // from product-specific entries. But "Use Entire Pool" clicks
        // create usages with product_master_id = NULL, which reduced the
        // pool's available_weight but were never deducted from named
        // product balances → named products showed inflated balances.
        //
        // Fix: Use pool->productBalance($id) which computes:
        //   entered_for_product - used_for_product - sold_for_product
        // Then cap the sum so it never exceeds pool->available_weight.
        // ══════════════════════════════════════════════════════════════

        // Get all distinct product_master_ids from entries for this pool
        $distinctProductIds = $pool->entries
            ->pluck('product_master_id')
            ->unique()
            ->values();

        // Build product groups using the accurate productBalance() helper
        $rawProductGroups = collect();

        foreach ($distinctProductIds as $pmId) {
            // Get all entries for this product
            $productEntries = $pool->entries->filter(
                fn($e) => ($e->product_master_id ?? null) == $pmId
            );

            // Use productBalance() — this is the REAL balance:
            // entered - used - sold, capped at pool available
            $realBalance = $pool->productBalance($pmId ? (int)$pmId : null);

            // Entered weight (raw, before deductions) — for display only
            $enteredWeight = (float)$productEntries->sum('weight');

            // Used weight for this product specifically — for display only
            $productUsedWeight = (float)$pool->usages
                ->filter(fn($u) => ($u->product_master_id ?? null) == $pmId)
                ->sum('weight_used');

            $firstEntry = $productEntries->first();

            $rawProductGroups->push([
                'product_master_id' => $pmId ? (int)$pmId : null,
                'product_name'      => $pmId
                                        ? ($firstEntry->productMaster?->product_name ?? 'Unknown')
                                        : '(No Product Master)',
                'product_code'      => $firstEntry?->productMaster?->product_code ?? '—',
                'entered_weight'    => $enteredWeight,
                'used_weight'       => $productUsedWeight,
                'total_weight'      => $realBalance,   // ★ REAL balance from helper
                'total_pieces'      => (int) $productEntries->sum('pieces'),
'sold_pieces'       => $pool->productSoldPieces($pmId ? (int)$pmId : null),
'stock_pieces'      => max(0, (int)$productEntries->sum('pieces') - $pool->productSoldPieces($pmId ? (int)$pmId : null)),

                'entry_count'       => $productEntries->count(),
                'last_entry_date'   => $productEntries->max('entry_date'),
            ]);
        }

        // Filter out exhausted products and sort by balance descending
        $productStockGroups = $rawProductGroups
            ->filter(fn($grp) => $grp['total_weight'] > 0.0005)
            ->sortByDesc('total_weight')
            ->values();

    @endphp

    <div class="card stretch stretch-full mb-4" style="border-left:4px solid {{ $color }}">

        {{-- Card Header --}}
        <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2"
             style="background:{{ $color }}14">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white"
                     style="width:42px;height:42px;background:{{ $color }};font-size:16px;">
                    {{ strtoupper(substr($pool->metal_type,0,1)) }}
                </div>
                <div>
                    <div class="fw-bold fs-15">{{ ucfirst($pool->metal_type) }} Ornament Pool</div>
                    @if($pool->purity)
                    <span class="badge" style="background:{{ $color }}22;color:{{ $color }};font-size:11px">
                        {{ $pool->purity }}
                    </span>
                    @endif
                </div>
                <span class="badge {{ $pool->status === 'active' ? 'bg-soft-success text-success' : 'bg-soft-secondary text-secondary' }}">
                    {{ ucfirst($pool->status) }}
                </span>
            </div>

            @if((float)$pool->available_weight > 0)
            <button type="button"
                    class="btn btn-outline-success fw-bold px-3 btn-use-pool"
                    data-pool-id="{{ $pool->id }}"
                    data-pool-name="{{ ucfirst($pool->metal_type) }} Ornament Pool"
                    data-pool-purity="{{ $pool->purity ?? '' }}"
                    data-pool-available="{{ number_format($pool->available_weight, 3, '.', '') }}"
                    data-pool-color="{{ $color }}"
                    data-pool-metal="{{ strtoupper(substr($pool->metal_type,0,1)) }}"
                    data-use-url="{{ route('ornament-pool.use.store', $pool) }}"
                    data-product-master-id=""
                    data-product-name=""
                    data-product-remaining=""
                    data-bs-toggle="offcanvas"
                    data-bs-target="#usePoolCanvas">
                <i class="feather-arrow-right-circle me-1"></i>
                Use Entire Pool
            </button>
            @else
            <span class="badge bg-soft-secondary text-secondary px-3 py-2">Pool Empty</span>
            @endif
        </div>

        <div class="card-body">

            {{-- Weight Stats --}}
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="rounded p-3 text-center h-100" style="background:#f8fafc;border:1px solid #e2e8f0">
                        <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Added</div>
                        <div class="fw-bold fs-20 text-primary">{{ number_format($pool->total_weight,3) }}g</div>
                        <div class="fs-11 text-muted mt-1">from all purchases</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="rounded p-3 text-center h-100" style="background:#fff5f5;border:1px solid #fecaca">
                        <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Used</div>
                        <div class="fw-bold fs-20 text-danger">{{ number_format($pool->used_weight,3) }}g</div>
                        <div class="fs-11 text-muted mt-1">converted to purchases</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="rounded p-3 text-center h-100" style="background:#f0fdf4;border:2px solid #86efac">
                        <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Available</div>
                        <div class="fw-bold text-success" style="font-size:28px;line-height:1.1">
                            {{ number_format($pool->available_weight,3) }}g
                        </div>
                        <div class="fs-11 text-muted mt-1">ready to use</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="rounded p-3 h-100" style="background:#f8fafc;border:1px solid #e2e8f0">
                        <div class="fs-11 text-muted text-uppercase fw-semibold mb-2">Usage Progress</div>
                        <div class="progress mb-2" style="height:8px;border-radius:4px">
                            <div class="progress-bar" style="width:{{ $usedPct }}%;background:{{ $color }}"></div>
                        </div>
                        <div class="d-flex justify-content-between fs-11 text-muted">
                            <span>{{ $usedPct }}% used</span>
                            <span>{{ 100 - $usedPct }}% left</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ★ PRODUCT-WISE STOCK BREAKDOWN --}}
            @if($productStockGroups->count() > 0)
            <div class="mb-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="fw-semibold fs-13" style="color:{{ $color }}">
                        <i class="feather-layers me-1"></i>
                        Product-wise Stock Breakdown
                        <span class="badge ms-1"
                              style="background:{{ $color }}22;color:{{ $color }};font-size:10px">
                            {{ $productStockGroups->count() }} product(s)
                        </span>
                    </div>
                    <span class="fs-11 text-muted">
                        Pool Available:
                        <strong style="color:{{ $color }}">{{ number_format($pool->available_weight,3) }}g</strong>
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered mb-0"
                           style="font-size:12px;border-color:#e2e8f0">
                        <thead style="background:{{ $color }}18">
                            <tr>
                                <th style="color:{{ $color }};font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0;width:36px">#</th>
                                <th style="color:{{ $color }};font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0">Product</th>
                                <th style="color:{{ $color }};font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0;text-align:center">Entries</th>
                                <th style="color:{{ $color }};font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0;text-align:center">Pcs</th>
                                <th style="color:{{ $color }};font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0;text-align:right">Entered (g)</th>
                                <th style="color:#dc2626;font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0;text-align:right">Used (g)</th>
                                <th style="color:#16a34a;font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0;text-align:right;background:#f0fdf4">
                                    Balance (g) ★
                                </th>
                                <th style="color:{{ $color }};font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0">Last Entry</th>
                                <th style="color:{{ $color }};font-size:11px;text-transform:uppercase;
                                           letter-spacing:.4px;padding:8px 12px;font-weight:700;
                                           border-color:#e2e8f0;text-align:center;width:130px">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($productStockGroups as $si => $grp)
                            @php
                                $isHighest = $si === 0;
                                $hasStock  = $grp['total_weight'] > 0;
                            @endphp
                            <tr style="{{ $isHighest ? 'background:' . $color . '06' : '' }}">

                                {{-- # --}}
                                <td style="padding:10px 12px;border-color:#e2e8f0;vertical-align:middle">
                                    <span style="display:inline-flex;align-items:center;
                                                 justify-content:center;width:22px;height:22px;
                                                 border-radius:50%;background:{{ $color }}22;
                                                 color:{{ $color }};font-size:10px;font-weight:700">
                                        {{ $si + 1 }}
                                    </span>
                                </td>

                                {{-- Product Name --}}
                                <td style="padding:10px 12px;border-color:#e2e8f0;vertical-align:middle">
                                    <div class="fw-bold" style="color:#1e293b;font-size:13px">
                                        @if($grp['product_master_id'])
                                            {{ $grp['product_name'] }}
                                            @if($isHighest)
                                                <span class="badge ms-1"
                                                      style="background:{{ $color }};color:#fff;font-size:9px">
                                                    HIGHEST
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-muted fst-italic fs-12">No Product Assigned</span>
                                        @endif
                                    </div>
                                    @if($grp['product_code'] !== '—' && $grp['product_master_id'])
                                        <div style="font-size:10px;color:#94a3b8;margin-top:1px">
                                            Code: {{ $grp['product_code'] }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Entries --}}
                                <td style="padding:10px 12px;border-color:#e2e8f0;
                                           vertical-align:middle;text-align:center">
                                    <span class="badge bg-soft-primary text-primary">
                                        {{ $grp['entry_count'] }}
                                    </span>
                                </td>

                                {{-- Pieces --}}
                                <td style="padding:10px 12px;border-color:#e2e8f0;
                                           vertical-align:middle;text-align:center">
                                   <span class="fw-bold" style="color:#059669;font-size:14px">
    {{ number_format($grp['stock_pieces']) }}
</span>
@if($grp['sold_pieces'] > 0)
<div style="font-size:10px;color:#dc2626;margin-top:2px">
    {{ $grp['sold_pieces'] }} sold
</div>
@endif
                                </td>

                                {{-- Entered Weight --}}
                                <td style="padding:10px 12px;border-color:#e2e8f0;
                                           vertical-align:middle;text-align:right">
                                    <span class="fw-semibold" style="color:#374151">
                                        {{ number_format($grp['entered_weight'],3) }}g
                                    </span>
                                </td>

                                {{-- Used Weight --}}
                                <td style="padding:10px 12px;border-color:#e2e8f0;
                                           vertical-align:middle;text-align:right">
                                    @if($grp['used_weight'] > 0)
                                        <span class="fw-semibold text-danger">
                                            −{{ number_format($grp['used_weight'],3) }}g
                                        </span>
                                    @else
                                        <span class="text-muted fs-11">—</span>
                                    @endif
                                </td>

                                {{-- ★ Balance — from productBalance() helper, always accurate --}}
                                <td style="padding:10px 12px;border-color:#e2e8f0;
                                           vertical-align:middle;text-align:right;background:#f0fdf418">
                                    <span class="fw-bold fs-14 text-success">
                                        {{ number_format($grp['total_weight'],3) }}g
                                    </span>
                                </td>

                                {{-- Last Entry Date --}}
                                <td style="padding:10px 12px;border-color:#e2e8f0;
                                           vertical-align:middle;color:#64748b;font-size:11px">
                                    @if($grp['last_entry_date'])
                                        {{ \Carbon\Carbon::parse($grp['last_entry_date'])->format('d M Y') }}
                                    @else —
                                    @endif
                                </td>

                                {{-- ★ PER-PRODUCT USE BUTTON
                                       data-product-remaining = real balance from productBalance()
                                ★ --}}
                                <td style="padding:8px 10px;border-color:#e2e8f0;
                                           vertical-align:middle;text-align:center">
                                    @if($hasStock && (float)$pool->available_weight > 0)
                                    <button type="button"
                                            class="btn btn-success btn-sm fw-semibold btn-use-pool"
                                            style="font-size:11px;padding:4px 10px;white-space:nowrap"
                                            data-pool-id="{{ $pool->id }}"
                                            data-pool-name="{{ ucfirst($pool->metal_type) }} Ornament Pool"
                                            data-pool-purity="{{ $pool->purity ?? '' }}"
                                            data-pool-available="{{ number_format($pool->available_weight, 3, '.', '') }}"
                                            data-pool-color="{{ $color }}"
                                            data-pool-metal="{{ strtoupper(substr($pool->metal_type,0,1)) }}"
                                            data-use-url="{{ route('ornament-pool.use.store', $pool) }}"
                                            data-product-master-id="{{ $grp['product_master_id'] ?? '' }}"
                                            data-product-name="{{ $grp['product_name'] }}"
                                            {{-- ★ Pass REAL balance from productBalance() helper --}}
                                            data-product-remaining="{{ number_format($grp['total_weight'], 3, '.', '') }}"
                                            data-bs-toggle="offcanvas"
                                            data-bs-target="#usePoolCanvas">
                                        <i class="feather-arrow-right-circle me-1"
                                           style="font-size:10px"></i>
                                        Use
                                    </button>
                                    @else
                                    <span class="badge bg-soft-secondary text-secondary"
                                          style="font-size:10px">Empty</span>
                                    @endif
                                </td>

                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot style="background:#f8fafc">
                            <tr>
                                <td colspan="4"
                                    style="padding:8px 12px;border-color:#e2e8f0;
                                           text-align:right;font-size:12px;font-weight:700;color:#374151">
                                    Grand Total:
                                </td>
                                <td style="padding:8px 12px;border-color:#e2e8f0;text-align:right;
                                           font-size:13px;font-weight:700;color:#374151">
                                    {{ number_format($productStockGroups->sum('entered_weight'),3) }}g
                                </td>
                                <td style="padding:8px 12px;border-color:#e2e8f0;text-align:right;
                                           font-size:13px;font-weight:700;color:#dc2626">
                                    @if($productStockGroups->sum('used_weight') > 0)
                                        −{{ number_format($productStockGroups->sum('used_weight'),3) }}g
                                    @else —
                                    @endif
                                </td>
                                <td style="padding:8px 12px;border-color:#e2e8f0;text-align:right;
                                           font-size:14px;font-weight:800;color:#16a34a;background:#f0fdf418">
                                    {{ number_format($productStockGroups->sum('total_weight'),3) }}g
                                </td>
                                <td colspan="2"
                                    style="padding:8px 12px;border-color:#e2e8f0;
                                           font-size:11px;color:#94a3b8">
                                    {{ $productStockGroups->sum('total_pieces') }} pcs
                                    · {{ $productStockGroups->sum('entry_count') }} entries
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endif
            {{-- /Product-wise Stock Breakdown --}}

            {{-- Entry & Usage History --}}
            <div class="row g-4">

                {{-- Weight Added History --}}
                <div class="col-md-6">
                    <div class="fw-semibold fs-13 mb-2" style="color:{{ $color }}">
                        <i class="feather-plus-circle me-1"></i>Weight Added History
                        <span class="badge bg-soft-primary text-primary ms-1">
                            {{ $pool->entries->count() }} entries
                        </span>
                    </div>
                    @if($pool->entries->count())
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0" style="font-size:12px">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th><th>Purchase</th>
                                    <th>Product</th><th>Weight</th><th>Rate/g</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pool->entries->sortByDesc('created_at') as $entry)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($entry->entry_date)->format('d M Y') }}</td>
                                    <td>
                                        <a href="{{ route('purchases.show', $entry->bulk_purchase_id) }}"
                                           class="text-primary fw-semibold">
                                            {{ $entry->purchase->purchase_no ?? '—' }}
                                        </a>
                                    </td>
                                    <td>
                                        @if($entry->productMaster)
                                            <span class="badge"
                                                  style="background:{{ $color }}18;color:{{ $color }};
                                                         font-size:10px;font-weight:700">
                                                {{ $entry->productMaster->product_name }}
                                            </span>
                                        @else
                                            <span class="text-muted fs-11">—</span>
                                        @endif
                                    </td>
                                    <td class="fw-bold text-success">+{{ number_format($entry->weight,3) }}g</td>
                                    <td class="text-muted">₹{{ number_format($entry->rate_per_gram,2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-muted fs-13 py-3 text-center">
                        <i class="feather-inbox d-block mb-1" style="font-size:24px;opacity:.3"></i>
                        No entries yet
                    </div>
                    @endif
                </div>

                {{-- Weight Used History --}}
                <div class="col-md-6">
                    <div class="fw-semibold fs-13 mb-2 text-danger">
                        <i class="feather-arrow-right-circle me-1"></i>Weight Used History
                        <span class="badge bg-soft-danger text-danger ms-1">
                            {{ $pool->usages->count() }} usages
                        </span>
                    </div>
                    @if($pool->usages->count())
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0" style="font-size:12px">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th><th>Purchase</th><th>Product</th>
                                    <th>Supplier</th><th>Weight</th><th>Rate/g</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pool->usages->sortByDesc('created_at') as $usage)
                                <tr>
                                    <td>{{ $usage->usage_date->format('d M Y') }}</td>
                                    <td>
                                        <a href="{{ route('purchases.show', $usage->bulk_purchase_id) }}"
                                           class="text-primary fw-semibold">
                                            {{ $usage->purchase->purchase_no ?? '—' }}
                                        </a>
                                    </td>
                                    <td>
                                        @if($usage->productMaster ?? null)
                                            <span class="badge"
                                                  style="background:#fee2e218;color:#dc2626;
                                                         font-size:10px;font-weight:700;
                                                         border:1px solid #fecaca">
                                                {{ $usage->productMaster->product_name }}
                                            </span>
                                        @else
                                            <span class="text-muted fs-11">—</span>
                                        @endif
                                    </td>
                                    <td class="text-muted">{{ $usage->supplier->name ?? '—' }}</td>
                                    <td class="fw-bold text-danger">
                                        −{{ number_format($usage->weight_used,3) }}g
                                    </td>
                                    <td class="text-muted">₹{{ number_format($usage->rate_per_gram,2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-muted fs-13 py-3 text-center">
                        <i class="feather-inbox d-block mb-1" style="font-size:24px;opacity:.3"></i>
                        Not used yet
                    </div>
                    @endif
                </div>

            </div>{{-- /row g-4 --}}

            {{-- Sales History --}}
            <div class="mt-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="fw-semibold fs-13" style="color:{{ $color }}">
                        <i class="feather-shopping-bag me-1"></i>Sales History from this Pool
                        <span class="badge bg-soft-success text-success ms-1">
                            {{ $pool->saleItems->count() }} sold
                        </span>
                    </div>
                    @if($pool->saleItems->count())
                    <span class="fs-12 text-muted">
                        Total sold:
                        <strong class="text-danger">
                            {{ number_format($pool->saleItems->sum('gross_weight'),3) }}g
                        </strong>
                    </span>
                    @endif
                </div>

                @if($pool->saleItems->isEmpty())
                <div class="text-muted fs-13 py-3 text-center"
                     style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px">
                    <i class="feather-shopping-bag d-block mb-1" style="font-size:24px;opacity:.3"></i>
                    No sales from this pool yet
                </div>
                @else
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0" style="font-size:12px">
                        <thead class="table-light">
                            <tr>
                                <th>#</th><th>Invoice</th><th>Date</th><th>Customer</th>
                                <th>Product</th><th>Gross Wt</th><th>Net Wt</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pool->saleItems->sortByDesc('created_at') as $si => $item)
                            <tr>
                                <td class="text-muted">{{ $si + 1 }}</td>
                                <td>
                                    @if($item->salesTransaction)
                                        <a href="{{ route('sales.show', $item->salesTransaction->id) }}"
                                           class="fw-semibold text-primary">
                                            {{ $item->salesTransaction->invoice_no }}
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted">
                                    {{ $item->salesTransaction?->sale_date?->format('d M Y') ?? '—' }}
                                </td>
                                <td>
                                    @if($item->salesTransaction?->customer)
                                        <div class="fw-semibold">
                                            {{ $item->salesTransaction->customer->name }}
                                        </div>
                                        @if($item->salesTransaction->customer->phone)
                                            <div class="text-muted fs-11">
                                                {{ $item->salesTransaction->customer->phone }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-muted">Walk-in</span>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $item->product_name }}</td>
                                <td class="fw-bold text-danger">
                                    −{{ number_format($item->gross_weight,3) }}g
                                </td>
                                <td class="text-muted">{{ number_format($item->net_weight,3) }}g</td>
                                <td class="text-end">
                                    @if($item->salesTransaction?->total_amount)
                                        <span class="fw-semibold">
                                            ₹{{ number_format($item->salesTransaction->total_amount) }}
                                        </span>
                                        <span class="badge ms-1
                                            {{ $item->salesTransaction->payment_type === 'credit'
                                                ? 'bg-soft-danger text-danger'
                                                : 'bg-soft-success text-success' }}">
                                            {{ ucfirst($item->salesTransaction->payment_type) }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="5" class="text-end fw-semibold fs-12">Total Sold:</td>
                                <td class="fw-bold text-danger">
                                    −{{ number_format($pool->saleItems->sum('gross_weight'),3) }}g
                                </td>
                                <td colspan="2" class="text-muted fs-11">
                                    {{ $pool->saleItems->count() }} item(s)
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @endif
            </div>

        </div>{{-- /card-body --}}
    </div>{{-- /card --}}

    @empty
    <div class="card">
        <div class="card-body text-center py-5 text-muted">
            <i class="feather-box d-block mb-3" style="font-size:48px;opacity:.2"></i>
            <div class="fs-15 fw-semibold mb-1">No Ornament Pools Yet</div>
            <div class="fs-13">When you split a purchase using the
                <strong>Gold Ornaments</strong> or <strong>Silver Ornaments</strong>
                category, weight will appear here.
            </div>
        </div>
    </div>
    @endforelse

</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;
    border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;
    font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);
    transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error  {background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close {margin-left:auto;background:none;border:none;cursor:pointer;
    font-size:16px;color:inherit;opacity:.6}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none}
.field-error.show{display:block}
.form-control.input-error,.form-select.input-error{border-color:#ef4444!important}
.offcanvas-footer{background:#fff;border-top:1px solid #e2e8f0}
.select2-container--default .select2-selection--single{
    height:38px!important;border:1px solid #dee2e6!important;border-radius:6px!important;
    padding:0!important;font-size:14px;display:flex!important;align-items:center!important}
.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:normal!important;color:#212529!important;padding:0 36px 0 12px!important;
    width:100%!important;white-space:nowrap!important;overflow:hidden!important;
    text-overflow:ellipsis!important;display:block!important}
.select2-container--default .select2-selection--single .select2-selection__arrow{
    height:100%!important;top:0!important;right:6px!important;
    display:flex!important;align-items:center!important}
.select2-dropdown{border:1px solid #dee2e6!important;border-radius:6px!important;
    box-shadow:0 4px 16px rgba(0,0,0,.1)!important;font-size:13px}
.select2-container--default .select2-results__option--highlighted[aria-selected]{
    background:#e8f0fe!important;color:#1a3558!important}
.select2-container--default .select2-results__option[aria-selected=true]{
    background:#f1f5f9!important;color:#1a3558!important;font-weight:600}
.select2-search--dropdown .select2-search__field{border:1px solid #dee2e6!important;
    border-radius:4px!important;padding:6px 8px!important;font-size:13px}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
// ── State ─────────────────────────────────────────────────────────────────
let activePoolId          = null;
let activePoolMax         = 0;   // whole pool available (hard cap)
let activeProductMax      = 0;   // product balance (for prefill & validation)
let activeUseUrl          = '';
let activeProductMasterId = '';
let toastTimer            = null;

function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast show ' + (t === 'success' ? 'toast-success' : 'toast-error');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 5000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

$(document).ready(function () {
    $('#oc_contact_id').select2({
        dropdownParent: $('#usePoolCanvas'),
        placeholder   : '-- Select Supplier --',
        allowClear    : true,
        width         : '100%',
    });
});

// ── Populate offcanvas when any "Use" button is clicked ───────────────────
document.querySelectorAll('.btn-use-pool').forEach(btn => {
    btn.addEventListener('click', function () {
        activePoolId          = this.dataset.poolId;
        activePoolMax         = parseFloat(this.dataset.poolAvailable);
        activeUseUrl          = this.dataset.useUrl;
        activeProductMasterId = this.dataset.productMasterId || '';

        const color            = this.dataset.poolColor;
        const metal            = this.dataset.poolMetal;
        const name             = this.dataset.poolName;
        const purity           = this.dataset.poolPurity;
        const poolAvail        = parseFloat(this.dataset.poolAvailable).toFixed(3);
        const productName      = this.dataset.productName      || '';
        // ★ data-product-remaining = REAL balance from productBalance() helper
        const productRemaining = this.dataset.productRemaining || '';

        // Pool badge
        document.getElementById('canvasPoolBadge').textContent      = metal;
        document.getElementById('canvasPoolBadge').style.background = color;
        document.getElementById('canvasPoolName').textContent        = name;
        document.getElementById('canvasPoolPurity').textContent      = purity || '';
        document.getElementById('canvasPoolStatus').classList.remove('d-none');
        document.getElementById('canvasPoolStatus').style.borderBottomColor = color;

        const productStrip = document.getElementById('canvasProductStrip');
        const availLabel   = document.getElementById('canvasAvailLabel');
        const availVal     = document.getElementById('canvasAvail');
        const maxLabel     = document.getElementById('oc_max_label');

        if (activeProductMasterId && productName && productRemaining !== '') {
            // ★ PRODUCT-SPECIFIC mode — use the real balance
            activeProductMax = parseFloat(productRemaining);

            availLabel.textContent = 'Product Balance';
            availVal.textContent   = activeProductMax.toFixed(3) + 'g';

            document.getElementById('canvasProductName').textContent  = productName;
            document.getElementById('canvasProductStock').textContent = activeProductMax.toFixed(3) + 'g';
            document.getElementById('canvasPoolAvailSub').textContent = poolAvail + 'g';
            productStrip.classList.remove('d-none');

            maxLabel.textContent = activeProductMax.toFixed(3) + 'g';

            // Pre-fill weight with the product's real balance
            document.getElementById('oc_weight_used').value = activeProductMax.toFixed(3);
            document.getElementById('oc_weight_used').max   = activeProductMax;

        } else {
            // ★ WHOLE POOL mode
            activeProductMax = activePoolMax;

            availLabel.textContent = 'Available';
            availVal.textContent   = poolAvail + 'g';

            productStrip.classList.add('d-none');
            maxLabel.textContent = poolAvail + 'g';

            document.getElementById('oc_weight_used').value = '';
            document.getElementById('oc_weight_used').max   = activePoolMax;
        }

        document.getElementById('canvasSubtitle').textContent =
            productName
                ? `Product: ${productName} · Balance: ${activeProductMax.toFixed(3)}g`
                : `Available: ${poolAvail}g · ${name}`;

        document.getElementById('oc_product_master_id').value = activeProductMasterId;
        document.getElementById('oc_rate_per_gram').value     = '';
        document.getElementById('oc_usage_date').value        = '{{ date("Y-m-d") }}';
        document.getElementById('oc_notes').value             = '';
        $('#oc_contact_id').val(null).trigger('change');
        document.getElementById('oc_estimateBox').classList.add('d-none');
        clearOcErrors();
        resetOcBtn();
        calcOcEstimate();
    });
});

function fmt(n) {
    return '₹' + parseFloat(n || 0).toLocaleString('en-IN',
        { minimumFractionDigits:2, maximumFractionDigits:2 });
}
function calcOcEstimate() {
    const wt   = parseFloat(document.getElementById('oc_weight_used').value)   || 0;
    const rate = parseFloat(document.getElementById('oc_rate_per_gram').value) || 0;
    if (wt <= 0 || rate <= 0) {
        document.getElementById('oc_estimateBox').classList.add('d-none'); return;
    }
    const metal = wt * rate;
    const gst   = metal * 0.03;
    document.getElementById('oc_est_metal').textContent = fmt(metal);
    document.getElementById('oc_est_gst').textContent   = fmt(gst);
    document.getElementById('oc_est_total').textContent  = fmt(metal + gst);
    document.getElementById('oc_estimateBox').classList.remove('d-none');
}
function clearOcErrors() {
    document.querySelectorAll('#usePoolCanvas .field-error').forEach(el => {
        el.textContent = ''; el.classList.remove('show');
    });
    document.querySelectorAll('#usePoolCanvas .input-error').forEach(el =>
        el.classList.remove('input-error'));
    $('#oc_contact_id').next('.select2-container')
        .find('.select2-selection').css('border-color','');
}
function setOcError(fieldId, msg) {
    const field = document.getElementById(fieldId);
    if (field) field.classList.add('input-error');
    const err = document.getElementById(fieldId + 'Error');
    if (err) { err.textContent = msg; err.classList.add('show'); }
}
function resetOcBtn() {
    document.getElementById('oc_submitBtn').disabled = false;
    document.getElementById('oc_spinner').classList.add('d-none');
    document.getElementById('oc_btnIcon').classList.remove('d-none');
    document.getElementById('oc_btnText').textContent = 'Create Purchase & Go to Split';
}

// ── Submit ────────────────────────────────────────────────────────────────
function submitOcUse() {
    clearOcErrors();
    const contactId       = document.getElementById('oc_contact_id').value;
    const weightUsed      = document.getElementById('oc_weight_used').value;
    const rate            = document.getElementById('oc_rate_per_gram').value;
    const usageDate       = document.getElementById('oc_usage_date').value;
    const notes           = document.getElementById('oc_notes').value.trim();
    const productMasterId = document.getElementById('oc_product_master_id').value || null;

    let valid = true;
    if (!contactId) {
        $('#oc_contact_id').next('.select2-container')
            .find('.select2-selection--single').css('border-color','#ef4444');
        setOcError('oc_contact_id','Please select a supplier.'); valid = false;
    }
    if (!weightUsed || parseFloat(weightUsed) <= 0) {
        setOcError('oc_weight_used','Enter weight to use.'); valid = false;
    } else if (parseFloat(weightUsed) > activeProductMax + 0.0005) {
        // ★ Validate against real product balance (or pool max if no product)
        const maxLabel = activeProductMasterId
            ? `product balance is ${activeProductMax.toFixed(3)}g`
            : `pool available is ${activeProductMax.toFixed(3)}g`;
        setOcError('oc_weight_used', `Max ${maxLabel}.`); valid = false;
    }
    if (!rate || parseFloat(rate) <= 0) {
        setOcError('oc_rate_per_gram','Enter rate per gram.'); valid = false;
    }
    if (!usageDate) { setOcError('oc_usage_date','Select date.'); valid = false; }
    if (!valid) return;

    const btn = document.getElementById('oc_submitBtn');
    btn.disabled = true;
    document.getElementById('oc_spinner').classList.remove('d-none');
    document.getElementById('oc_btnIcon').classList.add('d-none');
    document.getElementById('oc_btnText').textContent = 'Creating Purchase...';

    fetch(activeUseUrl, {
        method : 'POST',
        headers: {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : document.querySelector('meta[name="csrf-token"]').content,
            'Accept'       : 'application/json',
        },
        body: JSON.stringify({
            contact_id        : contactId,
            weight_used       : weightUsed,
            rate_per_gram     : rate,
            usage_date        : usageDate,
            notes,
            product_master_id : productMasterId,
        }),
    })
    .then(res => res.json().then(data => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.status === 'success') {
            showToast(data.message, 'success');
            const oc = bootstrap.Offcanvas.getInstance(
                document.getElementById('usePoolCanvas'));
            if (oc) oc.hide();
            setTimeout(() => window.location.href = data.redirect, 1000);
        } else {
            resetOcBtn();
            if (data.errors) {
                const map = {
                    contact_id    : 'oc_contact_id',
                    weight_used   : 'oc_weight_used',
                    rate_per_gram : 'oc_rate_per_gram',
                    usage_date    : 'oc_usage_date',
                };
                Object.entries(data.errors).forEach(([key, msgs]) => {
                    if (map[key]) setOcError(map[key], msgs[0]);
                });
            } else {
                showToast(data.message || 'Something went wrong!','error');
            }
        }
    })
    .catch(() => { resetOcBtn(); showToast('Network error. Try again.','error'); });
}

@if(session('success')) showToast("{{ session('success') }}", 'success'); @endif
@if(session('error'))   showToast("{{ session('error') }}", 'error');   @endif
</script>
@endpush