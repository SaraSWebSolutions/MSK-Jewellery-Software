{{-- resources/views/old-jewellery-bags/show.blade.php --}}
@extends('layouts.app')
@section('title', 'Bag ' . $oldJewelleryBag->bag_no)

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

@php
    $bag    = $oldJewelleryBag;
    $sb     = $bag->statusBadge;
    $mIcons = ['gold'=>'🟡','silver'=>'⚪','platinum'=>'🔘','mixed'=>'🔀'];
    $hsnMap        = ['gold'=>'710812','silver'=>'711011','platinum'=>'711019','mixed'=>'711190'];
    $hsnRefineMap  = ['gold'=>'710813','silver'=>'711011','platinum'=>'711019','mixed'=>'711190'];
    $hsn           = $hsnMap[$bag->metal_type] ?? '710812';
    $hsnRefine     = $hsnRefineMap[$bag->metal_type] ?? '710813';

    // ── Determine which path and build full timeline steps ──────────
    $hasRefining    = !empty($bag->refining_challan_no) || in_array($bag->status, ['sent_for_refining','refined','mfg_challan_sent','ornament_received','completed']);
    $hasMelting     = !empty($bag->melted_date);
    $hasMfgChallan  = !empty($bag->mfg_challan_no);
    $hasOrmReceipt  = !empty($bag->orm_receipt_no);

    // Build steps array based on path taken
    if ($hasMelting && $hasRefining) {
        // Path: Open → Sealed → Melted → Sent for Refining → Refined → Mfg → Ornament
        $steps = [
            ['open',             'feather-package',      'Bag Created',       $bag->created_at?->format('d M Y'),       '#3b82f6'],
            ['sealed',           'feather-lock',         'Sealed',            $bag->sealed_date?->format('d M Y'),      '#6366f1'],
            ['melted',           'feather-zap',          'Melted',            $bag->melted_date?->format('d M Y'),      '#f59e0b'],
            ['sent_for_refining','feather-droplet',      'Sent for Refining', $bag->refining_sent_date?->format('d M Y'),'#0891b2'],
            ['refined',          'feather-check-circle', 'Refined',           $bag->refined_date?->format('d M Y'),     '#10b981'],
            ['mfg',              'feather-tool',         'Mfg Challan',       $bag->mfg_challan_date?->format('d M Y'), '#7c3aed'],
            ['ornament',         'feather-star',         'Ornament',          $bag->orm_receipt_date?->format('d M Y'), '#059669'],
        ];
        $statusOrder = ['open'=>0,'sealed'=>1,'melted'=>2,'sent_for_refining'=>3,'refined'=>4,'mfg_challan_sent'=>5,'ornament_received'=>6,'completed'=>6];
    } elseif ($hasRefining) {
        // Path: Open → Sealed → Sent for Refining → Refined → Mfg → Ornament
        $steps = [
            ['open',             'feather-package',      'Bag Created',       $bag->created_at?->format('d M Y'),       '#3b82f6'],
            ['sealed',           'feather-lock',         'Sealed',            $bag->sealed_date?->format('d M Y'),      '#6366f1'],
            ['sent_for_refining','feather-droplet',      'Sent for Refining', $bag->refining_sent_date?->format('d M Y'),'#0891b2'],
            ['refined',          'feather-check-circle', 'Refined',           $bag->refined_date?->format('d M Y'),     '#10b981'],
            ['mfg',              'feather-tool',         'Mfg Challan',       $bag->mfg_challan_date?->format('d M Y'), '#7c3aed'],
            ['ornament',         'feather-star',         'Ornament',          $bag->orm_receipt_date?->format('d M Y'), '#059669'],
        ];
        $statusOrder = ['open'=>0,'sealed'=>1,'sent_for_refining'=>2,'refined'=>3,'mfg_challan_sent'=>4,'ornament_received'=>5,'completed'=>5];
    } else {
        // Path: Open → Sealed → Sent for Melting → Melted
        $steps = [
            ['open',            'feather-package',      'Bag Created',      $bag->created_at?->format('d M Y'),   '#3b82f6'],
            ['sealed',          'feather-lock',         'Sealed',           $bag->sealed_date?->format('d M Y'),  '#6366f1'],
            ['sent_for_melting','feather-send',         'Sent for Melting', $bag->sent_date?->format('d M Y'),    '#f59e0b'],
            ['melted',          'feather-check-circle', 'Melted',           $bag->melted_date?->format('d M Y'),  '#10b981'],
        ];
        $statusOrder = ['open'=>0,'sealed'=>1,'sent_for_melting'=>2,'melted'=>3];
    }

    // Map virtual 'mfg' and 'ornament' steps to real statuses
    $currentStatusKey = $bag->status;
    if ($hasMfgChallan && !$hasOrmReceipt) $currentStatusKey = 'mfg_challan_sent';
    if ($hasOrmReceipt) $currentStatusKey = 'ornament_received';

    $currentOrder = $statusOrder[$currentStatusKey] ?? $statusOrder[$bag->status] ?? 0;
    $totalSteps   = count($steps) - 1;
    $pct          = $totalSteps > 0 ? round($currentOrder / $totalSteps * 100) . '%' : '0%';

    // Weight journey stages
    $journey = $bag->weightJourney;
@endphp

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">{{ $bag->bag_no }}</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('old-jewellery-bags.index') }}">OJ Bags</a></li>
            <li class="breadcrumb-item">{{ $bag->bag_no }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge {{ $sb[0] }} {{ $sb[1] }} px-3 py-2 fs-12">{{ $sb[2] }}</span>

            @if($bag->status === 'open')
            <button type="button" class="btn btn-success btn-sm" onclick="openOffcanvas('sealCanvas')">
                <i class="feather-lock me-1"></i> Seal Bag
            </button>
            @endif

            @if($bag->status === 'sealed')
            <button type="button" class="btn btn-warning btn-sm" onclick="reopenBag()">
                <i class="feather-unlock me-1"></i> Reopen
            </button>
            <button type="button" class="btn btn-danger btn-sm" onclick="openOffcanvas('assignSupplierCanvas')">
                <i class="feather-send me-1"></i> Send for Melting
            </button>
            <button type="button" class="btn btn-info btn-sm" onclick="openOffcanvas('refiningCanvas')">
                <i class="feather-droplet me-1"></i> Send for Refining
            </button>
            @endif

            @if($bag->status === 'sent_for_refining')
            <button type="button" class="btn btn-info btn-sm fw-bold" onclick="openOffcanvas('refiningReceiptCanvas')">
                <i class="feather-edit-2 me-1"></i> Enter Refining Receipt
            </button>
            <a href="{{ route('old-jewellery-bags.refining-challan-pdf', $bag) }}" class="btn btn-outline-info btn-sm" target="_blank">
                <i class="feather-file-text me-1"></i> Refining Challan
            </a>
            @if($bag->melted_date)
            <a href="{{ route('old-jewellery-bags.challan-pdf', $bag) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                <i class="feather-file-text me-1"></i> Melting Challan
            </a>
            <a href="{{ route('old-jewellery-bags.receipt-pdf', $bag) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                <i class="feather-printer me-1"></i> Melting Receipt
            </a>
            @endif
            @endif

            @if($bag->status === 'refined')
            <a href="{{ route('old-jewellery-bags.refining-challan-pdf', $bag) }}" class="btn btn-outline-info btn-sm" target="_blank">
                <i class="feather-file-text me-1"></i> Refining Challan
            </a>
            <a href="{{ route('old-jewellery-bags.refining-receipt-pdf', $bag) }}" class="btn btn-outline-success btn-sm" target="_blank">
                <i class="feather-printer me-1"></i> Refining Receipt
            </a>
            @if(!$bag->mfg_challan_no)
            <button type="button" class="btn btn-sm fw-bold" style="background:#7c3aed;color:#fff;border:none;" onclick="openOffcanvas('mfgChallanCanvas')">
                <i class="feather-tool me-1"></i> Mfg Challan
            </button>
            @else
            <a href="{{ route('old-jewellery-bags.mfg-challan-pdf', $bag) }}" class="btn btn-sm fw-bold" style="background:#7c3aed;color:#fff;border:none;" target="_blank">
                <i class="feather-download me-1"></i> Mfg Challan PDF
            </a>
            @endif
            @if($bag->mfg_challan_no && !$bag->orm_receipt_no)
            <button type="button" class="btn btn-sm fw-bold" style="background:#059669;color:#fff;border:none;" onclick="openOffcanvas('ormReceiptCanvas')">
                <i class="feather-clipboard me-1"></i> Ornament Receipt
            </button>
            @endif
            @if($bag->orm_receipt_no)
            <a href="{{ route('old-jewellery-bags.ornament-receipt-pdf', $bag) }}" class="btn btn-sm fw-bold" style="background:#059669;color:#fff;border:none;" target="_blank">
                <i class="feather-download me-1"></i> Ornament Receipt PDF
            </a>
            @endif
            @if($bag->melted_date)
            <a href="{{ route('old-jewellery-bags.challan-pdf', $bag) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                <i class="feather-file-text me-1"></i> Melting Challan
            </a>
            <a href="{{ route('old-jewellery-bags.receipt-pdf', $bag) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                <i class="feather-printer me-1"></i> Melting Receipt
            </a>
            @endif
            @endif

            @if($bag->status === 'sent_for_melting')
            <button type="button" class="btn btn-danger btn-sm fw-bold" onclick="openOffcanvas('meltingReceiptCanvas')">
                <i class="feather-edit-2 me-1"></i> Enter Melting Receipt
            </button>
            <a href="{{ route('old-jewellery-bags.challan-pdf', $bag) }}" class="btn btn-outline-info btn-sm" target="_blank">
                <i class="feather-file-text me-1"></i> Delivery Challan
            </a>
            @endif

            @if($bag->status === 'melted')
            <a href="{{ route('old-jewellery-bags.challan-pdf', $bag) }}" class="btn btn-outline-info btn-sm" target="_blank">
                <i class="feather-file-text me-1"></i> Delivery Challan
            </a>
            <a href="{{ route('old-jewellery-bags.receipt-pdf', $bag) }}" class="btn btn-outline-success btn-sm" target="_blank">
                <i class="feather-printer me-1"></i> Receipt Voucher
            </a>
            <button type="button" class="btn btn-info btn-sm fw-bold" onclick="openOffcanvas('refiningCanvas')">
                <i class="feather-droplet me-1"></i> Send for Refining
            </button>
            @endif

            <a href="{{ route('old-jewellery-bags.index') }}" class="btn btn-light-brand btn-sm">
                <i class="feather-arrow-left me-2"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- ═══════════════════════════════════════════════════════════
         STATUS TIMELINE — Dynamic steps + animated progress bar
    ════════════════════════════════════════════════════════════ --}}
    <div class="card mb-3">
        <div class="card-body py-3 px-4">
            <div class="d-flex align-items-center justify-content-between position-relative" style="overflow-x:auto;padding-bottom:4px;">
                {{-- Progress track --}}
                <div style="position:absolute;top:22px;left:calc({{ 100/count($steps)/2 }}%);right:calc({{ 100/count($steps)/2 }}%);height:3px;background:#e5e7eb;z-index:0;border-radius:2px;">
                    <div style="width:{{ $pct }};height:100%;background:linear-gradient(90deg,#10b981,#3b82f6,#7c3aed);border-radius:2px;transition:width .6s ease;"></div>
                </div>

                @foreach($steps as $idx => $step)
                @php
                    // Compute done/active for each step
                    $stepDone   = false;
                    $stepActive = false;

                    if ($step[0] === 'mfg') {
                        $stepDone   = $hasMfgChallan && $hasOrmReceipt;
                        $stepActive = $hasMfgChallan && !$hasOrmReceipt;
                    } elseif ($step[0] === 'ornament') {
                        $stepDone   = $hasOrmReceipt;
                        $stepActive = false;
                    } else {
                        $stepDone   = $idx < $currentOrder;
                        $stepActive = $idx === $currentOrder;
                    }

                    $iconBg     = $stepDone ? '#10b981' : ($stepActive ? $step[4] : '#e5e7eb');
                    $iconColor  = ($stepDone || $stepActive) ? '#fff' : '#9ca3af';
                    $iconBorder = $stepDone ? '#10b981' : ($stepActive ? $step[4] : '#e5e7eb');
                    $shadow     = $stepActive ? "0 0 0 5px rgba(59,130,246,.15),0 2px 8px rgba(0,0,0,.1)" : 'none';
                    $labelColor = ($stepDone || $stepActive) ? '#111827' : '#9ca3af';
                @endphp
                <div class="text-center position-relative" style="z-index:1;min-width:72px;flex:1;">
                    <div class="mx-auto d-flex align-items-center justify-content-center rounded-circle mb-2"
                         style="width:44px;height:44px;font-size:16px;
                                background:{{ $iconBg }};color:{{ $iconColor }};
                                border:3px solid {{ $iconBorder }};
                                box-shadow:{{ $shadow }};
                                transition:all .3s;">
                        @if($stepDone)
                            <i class="feather-check" style="font-size:16px;"></i>
                        @else
                            <i class="{{ $step[1] }}" style="font-size:15px;"></i>
                        @endif
                    </div>
                    <div class="fw-semibold" style="font-size:11px;color:{{ $labelColor }};line-height:1.3;">{{ $step[2] }}</div>
                    @if($step[3])
                        <div style="font-size:10px;color:#9ca3af;margin-top:2px;">{{ $step[3] }}</div>
                    @elseif($stepActive && $step[0] !== 'open')
                        <div style="font-size:10px;color:{{ $step[4] }};margin-top:2px;font-weight:600;">In Progress</div>
                    @else
                        <div style="font-size:10px;color:#d1d5db;margin-top:2px;">—</div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════
         WEIGHT JOURNEY TRACKER
         Shows the weight at each stage with loss arrows
    ════════════════════════════════════════════════════════════ --}}
    @if(count($journey) > 1)
    <div class="card mb-3" style="background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 100%);border:1px solid #e2e8f0;">
        <div class="card-body py-3 px-4">
            <div class="d-flex align-items-center mb-3 gap-2">
                <i class="feather-activity text-primary" style="font-size:16px;"></i>
                <span class="fw-bold fs-13" style="color:#1e293b;">Weight Journey Tracker</span>
                <span class="badge bg-soft-primary text-primary ms-1 fs-10">{{ count($journey) }} stages</span>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-0" style="overflow-x:auto;">
                @foreach($journey as $ji => $stage)
                {{-- Stage box --}}
                <div class="wj-stage" style="border-color:{{ $stage['color'] }}20;--stage-color:{{ $stage['color'] }}">
                    <div class="wj-stage-header" style="background:{{ $stage['color'] }}15;border-bottom:1px solid {{ $stage['color'] }}20;">
                        <i class="{{ $stage['icon'] }}" style="color:{{ $stage['color'] }};font-size:13px;"></i>
                        <span class="fw-bold fs-11" style="color:{{ $stage['color'] }};">{{ $stage['label'] }}</span>
                    </div>
                    <div class="wj-stage-body">
                        <div class="wj-weight-row">
                            <span class="wj-wlabel">Gross</span>
                            <span class="wj-wval text-primary">{{ number_format($stage['gross'], 3) }}g</span>
                        </div>
                        <div class="wj-weight-row">
                            <span class="wj-wlabel">Net</span>
                            <span class="wj-wval fw-bold text-success">{{ number_format($stage['net'], 3) }}g</span>
                        </div>
                        @if($stage['loss'] !== null && $stage['loss'] > 0)
                        <div class="wj-loss-row">
                            <span style="color:#ef4444;font-size:10px;">▼ Loss: {{ number_format($stage['loss'], 3) }}g
                                @if($stage['loss_pct']) ({{ $stage['loss_pct'] }}%) @endif
                            </span>
                        </div>
                        @endif
                        @if($stage['date'])
                        <div class="wj-date">{{ $stage['date'] }}</div>
                        @endif
                    </div>
                </div>

                {{-- Arrow connector between stages --}}
                @if(!$loop->last)
                @php
                    $nextStage = $journey[$ji + 1];
                    $netDiff   = $nextStage['net'] - $stage['net'];
                    $diffPct   = $stage['net'] > 0 ? round(abs($netDiff) / $stage['net'] * 100, 2) : 0;
                @endphp
                <div class="wj-arrow">
                    <div class="wj-arrow-line">
                        <svg width="36" height="24" viewBox="0 0 36 24" fill="none">
                            <path d="M2 12 H28 M22 6 L28 12 L22 18" stroke="#94a3b8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    @if($netDiff < 0)
                    <div class="wj-arrow-loss">-{{ $diffPct }}%</div>
                    @endif
                </div>
                @endif
                @endforeach

                {{-- Final summary box --}}
                @php
                    $firstStage = $journey[0];
                    $lastStage  = $journey[count($journey)-1];
                    $totalLoss  = $firstStage['gross'] - $lastStage['net'];
                    $totalLossPct = $firstStage['gross'] > 0 ? round($totalLoss / $firstStage['gross'] * 100, 2) : 0;
                    $retained = 100 - $totalLossPct;
                @endphp
                <div class="wj-summary ms-2">
                    <div class="wj-summary-title">Total</div>
                    <div class="wj-summary-row">
                        <span>Start</span>
                        <strong class="text-primary">{{ number_format($firstStage['gross'], 3) }}g</strong>
                    </div>
                    <div class="wj-summary-row">
                        <span>Final</span>
                        <strong class="text-success">{{ number_format($lastStage['net'], 3) }}g</strong>
                    </div>
                    <div class="wj-summary-row">
                        <span>Total Loss</span>
                        <strong class="text-danger">{{ number_format($totalLoss, 3) }}g</strong>
                    </div>
                    <div class="wj-summary-pct" style="background:{{ $retained >= 80 ? '#dcfce7' : ($retained >= 60 ? '#fef9c3' : '#fee2e2') }};color:{{ $retained >= 80 ? '#166534' : ($retained >= 60 ? '#92400e' : '#991b1b') }}">
                        {{ $retained }}% Retained
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- TOP SUMMARY CARDS --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card h-100" style="background:linear-gradient(135deg,#1a3558 0%,#25527e 100%);border:none;">
                <div class="card-body py-4 text-white">
                    <div class="row g-4">
                        <div class="col-auto d-flex align-items-center">
                            <div class="text-center px-3">
                                <div style="font-size:48px;line-height:1">{{ $mIcons[$bag->metal_type] ?? '🔘' }}</div>
                                <div class="fs-12 opacity-60 mt-1">{{ ucfirst($bag->metal_type) }}</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="fs-11 opacity-60 mb-1">Bag Number</div>
                            <div class="fw-bold fs-22">{{ $bag->bag_no }}</div>
                            @if($bag->description)<div class="fs-13 opacity-70 mt-1">{{ $bag->description }}</div>@endif
                            <div class="mt-2 d-flex flex-wrap gap-3">
                                <div>
                                    <div class="fs-10 opacity-50 text-uppercase">Created</div>
                                    <div class="fs-13 fw-semibold">{{ $bag->created_at->format('d M Y') }}</div>
                                </div>
                                @if($bag->sealed_date)
                                <div>
                                    <div class="fs-10 opacity-50 text-uppercase">Sealed</div>
                                    <div class="fs-13 fw-semibold">{{ $bag->sealed_date->format('d M Y') }}</div>
                                </div>
                                @endif
                                @if($bag->supplier)
                                <div>
                                    <div class="fs-10 opacity-50 text-uppercase">Supplier</div>
                                    <div class="fs-13 fw-semibold">{{ $bag->supplier->name }}</div>
                                </div>
                                @endif
                                @if($bag->challan_no)
                                <div>
                                    <div class="fs-10 opacity-50 text-uppercase">Challan No</div>
                                    <div class="fs-13 fw-semibold">{{ $bag->challan_no }}</div>
                                </div>
                                @endif
                                @if($bag->melted_date)
                                <div>
                                    <div class="fs-10 opacity-50 text-uppercase">Melted On</div>
                                    <div class="fs-13 fw-semibold text-warning">{{ $bag->melted_date->format('d M Y') }}</div>
                                </div>
                                @endif
                                @if($bag->mfg_challan_no)
                                <div>
                                    <div class="fs-10 opacity-50 text-uppercase">Mfg Challan</div>
                                    <div class="fs-13 fw-semibold" style="color:#c4b5fd;">{{ $bag->mfg_challan_no }}</div>
                                </div>
                                @endif
                                @if($bag->orm_receipt_no)
                                <div>
                                    <div class="fs-10 opacity-50 text-uppercase">Ornament Receipt</div>
                                    <div class="fs-13 fw-semibold text-success">{{ $bag->orm_receipt_no }}</div>
                                </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="rounded p-2 text-center" style="background:rgba(255,255,255,0.08)">
                                        <div class="fs-10 opacity-50 text-uppercase">Items</div>
                                        <div class="fw-bold fs-24">{{ $bag->item_count }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded p-2 text-center" style="background:rgba(255,255,255,0.08)">
                                        <div class="fs-10 opacity-50 text-uppercase">Gross Wt</div>
                                        <div class="fw-bold fs-16">{{ number_format($bag->total_gross_weight,3) }}g</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded p-2 text-center" style="background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.3)">
                                        <div class="fs-10 opacity-50 text-uppercase">Net Wt</div>
                                        <div class="fw-bold fs-18 text-success">{{ number_format($bag->total_net_weight,3) }}g</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded p-2 text-center" style="background:rgba(251,191,36,0.15);border:1px solid rgba(251,191,36,0.3)">
                                        <div class="fs-10 opacity-50 text-uppercase">Exchange Value</div>
                                        <div class="fw-bold fs-14 text-warning">₹{{ number_format($bag->total_exchange_value,2) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="feather-info me-2 text-primary"></i>
                        @if(in_array($bag->status, ['melted','refined'])) Processing Result
                        @elseif($bag->orm_receipt_no) Ornament Summary
                        @else Bag Info @endif
                    </h6>
                </div>
                <div class="card-body">
                    @if($bag->orm_receipt_no)
                    {{-- Final ornament result --}}
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Ornament Net Wt</div>
                                <div class="fw-bold fs-16 text-success">{{ number_format($bag->orm_net_weight,3) }}g</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#eff6ff;border:1px solid #bfdbfe;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Grand Total</div>
                                <div class="fw-bold fs-16 text-primary">₹{{ number_format($bag->orm_grand_total,2) }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#fdf4ff;border:1px solid #e9d5ff;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">MC/gram</div>
                                <div class="fw-bold fs-16" style="color:#7c3aed;">₹{{ number_format($bag->orm_mc_per_gram,2) }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#fff7ed;border:1px solid #fed7aa;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">MC Total</div>
                                <div class="fw-bold fs-16 text-warning">₹{{ number_format($bag->orm_mc_total,2) }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="fs-12 text-muted"><strong>Receipt:</strong> {{ $bag->orm_receipt_no }}</div>
                    @if($bag->orm_item_name)
                    <div class="fs-12 text-muted mt-1"><strong>Item:</strong> {{ $bag->orm_item_name }}</div>
                    @endif

                    @elseif($bag->refined_weight)
                    {{-- Refining result --}}
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Refined Weight</div>
                                <div class="fw-bold fs-16 text-success">{{ number_format($bag->refined_weight,3) }}g</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#fff7ed;border:1px solid #fed7aa;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Refining Loss%</div>
                                <div class="fw-bold fs-16 text-warning">{{ number_format($bag->refining_loss_pct ?? 0,2) }}%</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#eff6ff;border:1px solid #bfdbfe;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Purity</div>
                                <div class="fw-bold fs-16 text-primary">{{ $bag->refining_actual_purity ? number_format($bag->refining_actual_purity,3) : '—' }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#fdf4ff;border:1px solid #e9d5ff;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">M.CHG</div>
                                <div class="fw-bold fs-14" style="color:#7c3aed;">₹{{ number_format($bag->refining_mchg_amount ?? 0,2) }}</div>
                            </div>
                        </div>
                    </div>
                    @if($bag->mfg_challan_no)
                    <div class="alert alert-soft-purple py-2 px-3 mb-0 fs-12" style="background:#fdf4ff;border:1px solid #e9d5ff;color:#7c3aed;">
                        <i class="feather-tool me-1"></i> Mfg Challan: <strong>{{ $bag->mfg_challan_no }}</strong>
                    </div>
                    @endif

                    @elseif($bag->melted_weight)
                    {{-- Melting result --}}
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Melted Weight</div>
                                <div class="fw-bold fs-16 text-success">{{ number_format($bag->melted_weight,3) }}g</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#fff7ed;border:1px solid #fed7aa;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Wastage</div>
                                <div class="fw-bold fs-16 text-warning">{{ number_format($bag->melting_loss ?? 0,3) }}g</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#fef2f2;border:1px solid #fecaca;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Loss %</div>
                                <div class="fw-bold fs-16 text-danger">{{ number_format($bag->melting_loss_percent ?? 0,2) }}%</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded p-2 text-center" style="background:#eff6ff;border:1px solid #bfdbfe;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold">Purity</div>
                                <div class="fw-bold fs-16 text-primary">{{ $bag->actual_purity ? number_format($bag->actual_purity,3) : '—' }}</div>
                            </div>
                        </div>
                    </div>
                    @if($bag->melt_remarks)
                    <div class="fs-12 text-muted"><strong>Remarks:</strong> {{ $bag->melt_remarks }}</div>
                    @endif

                    @else
                    {{-- Status info --}}
                    <div class="mb-3">
                        <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Status</div>
                        <span class="badge {{ $sb[0] }} {{ $sb[1] }} px-3 py-2">{{ $sb[2] }}</span>
                    </div>
                    <div class="mb-3">
                        <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Created By</div>
                        <div class="fs-13 fw-semibold">{{ $bag->createdBy?->name ?? '—' }}</div>
                    </div>
                    @if($bag->sealed_by_name)
                    <div class="mb-3">
                        <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Sealed By</div>
                        <div class="fs-13 fw-semibold">{{ $bag->sealed_by_name }}</div>
                    </div>
                    @endif
                    @if($bag->status === 'open')
                    <div class="alert alert-success py-2 px-3 mb-0 fs-12">
                        <i class="feather-package me-1"></i> Bag is open. Add or remove items freely.
                    </div>
                    @elseif($bag->status === 'sealed')
                    <div class="alert alert-primary py-2 px-3 mb-0 fs-12">
                        <i class="feather-lock me-1"></i> Sealed. Ready to send for melting or refining.
                    </div>
                    @elseif($bag->status === 'sent_for_melting')
                    <div class="alert alert-warning py-2 px-3 mb-0 fs-12">
                        <i class="feather-send me-1"></i> Sent to <strong>{{ $bag->supplier?->name }}</strong>.<br>Waiting for melting receipt.
                    </div>
                    @elseif($bag->status === 'sent_for_refining')
                    <div class="alert alert-info py-2 px-3 mb-0 fs-12">
                        <i class="feather-droplet me-1"></i> Sent to <strong>{{ $bag->refiningSupplier?->name }}</strong>.<br>Waiting for refining receipt.
                    </div>
                    @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ITEMS TABLE --}}
    <div class="card stretch stretch-full mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="fw-bold mb-0">
                <i class="feather-layers me-2 text-warning"></i>Items in this Bag
                <span class="badge bg-soft-warning text-warning ms-2">{{ $bag->items->count() }} items</span>
            </h6>
            @if($bag->canAddItems())
            <button type="button" class="btn btn-sm btn-outline-warning" onclick="openOffcanvas('addItemCanvas')">
                <i class="feather-plus me-1"></i> Add More Items
            </button>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr style="font-size:12px">
                            <th class="text-center" style="width:40px">#</th>
                            <th>Item No</th>
                            <th>Description</th>
                            <th>Metal / Purity</th>
                            <th>Condition</th>
                            <th class="text-end">Gross Wt</th>
                            <th class="text-end">Dust Wt</th>
                            <th class="text-end">Net Wt</th>
                            <th class="text-end">Rate</th>
                            <th class="text-end">Exch. Value</th>
                            <th>Invoice / Customer</th>
                            @if($bag->canAddItems())<th style="width:40px"></th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bag->items as $i => $item)
                        @php
                            $condBadge = match($item->condition) {
                                'good'    => ['bg-soft-success','text-success','Good'],
                                'fair'    => ['bg-soft-warning','text-warning','Fair'],
                                'melting' => ['bg-soft-danger','text-danger','For Melting'],
                                'broken'  => ['bg-soft-secondary','text-secondary','Broken'],
                                default   => ['bg-soft-secondary','text-secondary',$item->condition ?? '—'],
                            };
                        @endphp
                        <tr id="item_row_{{ $item->id }}">
                            <td class="text-center"><div class="row-num-badge">{{ $i+1 }}</div></td>
                            <td><span class="badge bg-soft-warning text-warning fs-11" style="font-family:monospace">{{ $item->item_no }}</span></td>
                            <td>
                                <div class="fw-semibold fs-13">{{ $item->description ?: '—' }}</div>
                                @if($item->notes)<div class="fs-11 text-muted">{{ $item->notes }}</div>@endif
                            </td>
                            <td>
                                <span class="badge bg-soft-warning text-warning fs-10">{{ ucfirst($item->metal_type) }}</span>
                                <div class="fs-11 text-muted mt-1">{{ $item->purity }}</div>
                            </td>
                            <td><span class="badge {{ $condBadge[0] }} {{ $condBadge[1] }} fs-10">{{ $condBadge[2] }}</span></td>
                            <td class="text-end fs-12">{{ number_format($item->gross_weight,3) }}g</td>
                            <td class="text-end fs-12 text-muted">{{ number_format($item->dust_weight ?? 0,3) }}g</td>
                            <td class="text-end fw-bold text-success fs-12">{{ number_format($item->net_weight,3) }}g</td>
                            <td class="text-end fs-12">{{ $item->exchange_rate > 0 ? '₹'.number_format($item->exchange_rate,0) : '—' }}</td>
                            <td class="text-end fw-bold text-primary fs-13">₹{{ number_format($item->exchange_value,2) }}</td>
                            <td>
                                <div class="fw-semibold fs-12">{{ $item->salesTransaction?->invoice_no ?? '—' }}</div>
                                <div class="fs-11 text-muted">{{ $item->salesTransaction?->customer?->name ?? 'Walk-in' }}</div>
                            </td>
                            @if($bag->canAddItems())
                            <td><button type="button" class="btn-rm" title="Remove" onclick="removeItem({{ $item->id }})">✕</button></td>
                            @endif
                        </tr>
                        @empty
                        <tr><td colspan="12" class="text-center py-4 text-muted">No items in this bag.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="5" class="text-end text-muted fs-12 pe-3">TOTALS →</td>
                            <td class="text-end text-primary">{{ number_format($bag->total_gross_weight,3) }}g</td>
                            <td class="text-end text-muted">{{ number_format($bag->total_dust_weight,3) }}g</td>
                            <td class="text-end text-success">{{ number_format($bag->total_net_weight,3) }}g</td>
                            <td>—</td>
                            <td class="text-end text-primary fs-14">₹{{ number_format($bag->total_exchange_value,2) }}</td>
                            <td colspan="{{ $bag->canAddItems() ? 2 : 1 }}"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- ═══════════════════════════════════════════════════════════
     OFF-CANVAS PANELS (all existing ones preserved)
════════════════════════════════════════════════════════════ --}}
<div class="oc-backdrop" id="ocBackdrop" onclick="closeAllOffcanvas()"></div>

{{-- SEAL BAG --}}
<div class="oc-panel" id="sealCanvas">
    <div class="oc-header">
        <div class="oc-header-icon" style="background:#dbeafe;"><i class="feather-lock" style="color:#2563eb;"></i></div>
        <div><div class="oc-title">Seal Bag</div><div class="oc-subtitle">{{ $bag->bag_no }}</div></div>
        <button class="oc-close" onclick="closeOffcanvas('sealCanvas')">✕</button>
    </div>
    <div class="oc-body">
        <div class="oc-alert oc-alert-info mb-3"><i class="feather-info me-1"></i> Once sealed, no items can be added or removed.</div>
        <div class="oc-field">
            <label class="oc-label">Sealed By</label>
            <input type="text" id="sealByName" class="oc-input" placeholder="Staff name...">
        </div>
        <div class="oc-field">
            <label class="oc-label">Seal Notes</label>
            <textarea id="sealNotes" class="oc-input" rows="3" placeholder="Optional notes..."></textarea>
        </div>
    </div>
    <div class="oc-footer">
        <button type="button" class="oc-btn oc-btn-ghost" onclick="closeOffcanvas('sealCanvas')">Cancel</button>
        <button type="button" class="oc-btn oc-btn-primary" onclick="confirmSeal()"><i class="feather-lock me-1"></i> Seal Bag</button>
    </div>
</div>

{{-- MELTING RECEIPT --}}
@if($bag->status === 'sent_for_melting')
<div class="oc-panel" id="meltingReceiptCanvas">
    <div class="oc-header">
        <div class="oc-header-icon" style="background:#fee2e2;"><i class="feather-edit-2" style="color:#dc2626;"></i></div>
        <div><div class="oc-title">Enter Melting Receipt</div><div class="oc-subtitle">{{ $bag->bag_no }}</div></div>
        <button class="oc-close" onclick="closeOffcanvas('meltingReceiptCanvas')">✕</button>
    </div>
    <div class="oc-body">
        <div class="oc-chips-row mb-3">
            <div class="oc-chip"><div class="oc-chip-label">Bag No</div><div class="oc-chip-val">{{ $bag->bag_no }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Gross Wt</div><div class="oc-chip-val text-primary">{{ number_format($bag->total_gross_weight,3) }}g</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Metal</div><div class="oc-chip-val">{{ ucfirst($bag->metal_type) }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Supplier</div><div class="oc-chip-val text-truncate">{{ $bag->supplier?->name ?? '—' }}</div></div>
        </div>
        <div class="oc-section-title">Receipt Details</div>
        <div class="oc-field">
            <label class="oc-label">Description <span class="text-danger">*</span></label>
            <input type="text" id="mr_description" class="oc-input" value="{{ strtoupper($bag->metal_type) }} MELTING BIT">
        </div>
        <div class="row g-2">
            <div class="col-6">
                <div class="oc-field"><label class="oc-label">HSN Code</label><input type="text" id="mr_hsn" class="oc-input" value="{{ $hsn }}"></div>
            </div>
            <div class="col-6">
                <div class="oc-field"><label class="oc-label">Purity <span class="text-danger">*</span></label><input type="number" id="mr_purity" class="oc-input" value="{{ $bag->expected_purity ?? '' }}" placeholder="97.139" step="0.001"></div>
            </div>
            <div class="col-6">
                <div class="oc-field"><label class="oc-label">Gross Wt (g)</label><input type="number" id="mr_gross" class="oc-input oc-readonly" value="{{ $bag->total_gross_weight }}" readonly></div>
            </div>
            <div class="col-6">
                <div class="oc-field"><label class="oc-label">Wastage (g) <span class="text-danger">*</span></label><input type="number" id="mr_wastage" class="oc-input" placeholder="4.100" step="0.001" min="0" oninput="calcMeltedNet()"></div>
            </div>
            <div class="col-6">
                <div class="oc-field"><label class="oc-label">Net Wt (g) <span class="oc-auto-badge">auto</span></label><input type="number" id="mr_net" class="oc-input oc-readonly oc-success" readonly></div>
            </div>
            <div class="col-6">
                <div class="oc-field"><label class="oc-label">M.CHG (₹)</label><input type="number" id="mr_mchg" class="oc-input" placeholder="0.00" step="0.01" value="0"></div>
            </div>
            <div class="col-12">
                <div class="oc-field"><label class="oc-label">Amount (₹)</label><input type="number" id="mr_amount" class="oc-input oc-primary fw-bold" value="{{ $bag->total_exchange_value }}" step="0.01"></div>
            </div>
            <div class="col-12">
                <div class="oc-field"><label class="oc-label">Remarks</label><input type="text" id="mr_remarks" class="oc-input" placeholder="Any remarks..."></div>
            </div>
        </div>
        <div class="oc-preview-strip mt-3">
            <div class="oc-preview-row"><span class="text-muted">Gross Weight</span><strong id="pv_gross">{{ number_format($bag->total_gross_weight,3) }}g</strong></div>
            <div class="oc-preview-row"><span class="text-muted">Wastage</span><strong id="pv_wastage" class="text-warning">—</strong></div>
            <div class="oc-preview-row"><span class="text-muted">Net Weight</span><strong id="pv_net" class="text-success">—</strong></div>
            <div class="oc-preview-row"><span class="text-muted">M.CHG</span><strong id="pv_mchg">₹0.00</strong></div>
        </div>
        <div class="oc-alert oc-alert-warning mt-3"><i class="feather-alert-circle me-1"></i> After saving, status → <strong>Melted</strong>.</div>
    </div>
    <div class="oc-footer">
        <button type="button" class="oc-btn oc-btn-ghost" onclick="closeOffcanvas('meltingReceiptCanvas')">Cancel</button>
        <button type="button" class="oc-btn oc-btn-danger" onclick="confirmMeltingReceipt()"><i class="feather-check-circle me-1"></i> Save Receipt</button>
    </div>
</div>
@endif

{{-- ASSIGN SUPPLIER (Send for Melting) --}}
@if($bag->status === 'sealed')
<div class="oc-panel" id="assignSupplierCanvas">
    <div class="oc-header">
        <div class="oc-header-icon" style="background:#fef9c3;"><i class="feather-send" style="color:#ca8a04;"></i></div>
        <div><div class="oc-title">Send for Melting</div><div class="oc-subtitle">{{ $bag->bag_no }}</div></div>
        <button class="oc-close" onclick="closeOffcanvas('assignSupplierCanvas')">✕</button>
    </div>
    <div class="oc-body">
        <div class="oc-field">
            <label class="oc-label">Select Supplier <span class="text-danger">*</span></label>
            <select id="asSupplier" class="oc-input oc-select">
                <option value="">— Choose Supplier —</option>
                @foreach($suppliers as $sup)
                <option value="{{ $sup->id }}" data-phone="{{ $sup->phone }}" data-gstin="{{ $sup->gstin ?? '' }}"
                        data-address="{{ trim(($sup->address ?? '').' '.($sup->city ?? '').' '.($sup->state ?? '')) }}">
                    {{ $sup->name }} @if($sup->code)({{ $sup->code }})@endif
                </option>
                @endforeach
            </select>
            <div id="supplierInfo" class="oc-supplier-info d-none mt-2">
                <span id="supPhone"></span> · <span id="supGstin"></span><br><span id="supAddress"></span>
            </div>
        </div>
        <div class="oc-field"><label class="oc-label">Sent By</label><input type="text" id="asSentBy" class="oc-input" placeholder="Staff name..."></div>
        <div class="oc-field"><label class="oc-label">Expected Purity (%)</label><input type="number" id="asExpectedPurity" class="oc-input" placeholder="97.5" step="0.001"></div>
        <div class="oc-field"><label class="oc-label">Notes</label><textarea id="asMeltingNotes" class="oc-input" rows="3" placeholder="Optional notes..."></textarea></div>
    </div>
    <div class="oc-footer">
        <button type="button" class="oc-btn oc-btn-ghost" onclick="closeOffcanvas('assignSupplierCanvas')">Cancel</button>
        <button type="button" class="oc-btn oc-btn-warning" onclick="confirmAssignSupplier()"><i class="feather-send me-1"></i> Send for Melting</button>
    </div>
</div>
@endif

{{-- SEND FOR REFINING --}}
@if(in_array($bag->status, ['sealed','melted']))
@php $rfGrossWt = $bag->status === 'melted' ? ($bag->melted_weight ?? $bag->total_gross_weight) : $bag->total_gross_weight; @endphp
<div class="oc-panel" id="refiningCanvas">
    <div class="oc-header">
        <div class="oc-header-icon" style="background:#cffafe;"><i class="feather-droplet" style="color:#0891b2;"></i></div>
        <div><div class="oc-title">Send for Refining</div><div class="oc-subtitle">{{ $bag->bag_no }}</div></div>
        <button class="oc-close" onclick="closeOffcanvas('refiningCanvas')">✕</button>
    </div>
    <div class="oc-body">
        <div class="oc-chips-row mb-3">
            <div class="oc-chip"><div class="oc-chip-label">Bag No</div><div class="oc-chip-val">{{ $bag->bag_no }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Items</div><div class="oc-chip-val text-primary">{{ $bag->item_count }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">{{ $bag->status==='melted'?'Melted Wt':'Gross Wt' }}</div><div class="oc-chip-val text-success">{{ number_format($rfGrossWt,3) }}g</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Value</div><div class="oc-chip-val text-warning">₹{{ number_format($bag->total_exchange_value,0) }}</div></div>
        </div>
        <div class="oc-field">
            <label class="oc-label">Refining Supplier <span class="text-danger">*</span></label>
            <select id="rfSupplier" class="oc-input oc-select">
                <option value="">— Choose Supplier —</option>
                @foreach($suppliers as $sup)
                <option value="{{ $sup->id }}" data-phone="{{ $sup->phone }}" data-gstin="{{ $sup->gstin ?? '' }}"
                        data-address="{{ trim(($sup->address ?? '').' '.($sup->city ?? '').' '.($sup->state ?? '')) }}">
                    {{ $sup->name }} @if($sup->code)({{ $sup->code }})@endif
                </option>
                @endforeach
            </select>
            <div id="rfSupplierInfo" class="oc-supplier-info d-none mt-2">
                <span id="rfSupPhone"></span> · <span id="rfSupGstin"></span><br><span id="rfSupAddress"></span>
            </div>
        </div>
        <div class="oc-field"><label class="oc-label">Description</label><input type="text" id="rfDescription" class="oc-input" value="{{ strtoupper($bag->metal_type) }} MELTING BIT"></div>
        <div class="row g-2">
            <div class="col-6"><div class="oc-field"><label class="oc-label">HSN Code</label><input type="text" id="rfHsn" class="oc-input" value="{{ $hsnRefine }}"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Expected Purity (%)</label><input type="number" id="rfExpectedPurity" class="oc-input" value="{{ $bag->actual_purity ?? $bag->expected_purity ?? '' }}" step="0.001"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Sent By</label><input type="text" id="rfSentBy" class="oc-input" placeholder="Staff name..."></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Notes</label><input type="text" id="rfNotes" class="oc-input" placeholder="Any notes..."></div></div>
        </div>
        <input type="hidden" id="rfGrossWt" value="{{ $rfGrossWt }}">
        <div class="oc-alert oc-alert-info mt-3"><i class="feather-info me-1"></i> Status → <strong>Sent for Refining</strong>.</div>
    </div>
    <div class="oc-footer">
        <button type="button" class="oc-btn oc-btn-ghost" onclick="closeOffcanvas('refiningCanvas')">Cancel</button>
        <button type="button" class="oc-btn oc-btn-info" onclick="confirmSendForRefining()"><i class="feather-droplet me-1"></i> Send for Refining</button>
    </div>
</div>
@endif

{{-- REFINING RECEIPT --}}
@if($bag->status === 'sent_for_refining')
<div class="oc-panel oc-panel-wide" id="refiningReceiptCanvas">
    <div class="oc-header">
        <div class="oc-header-icon" style="background:#cffafe;"><i class="feather-edit-2" style="color:#0891b2;"></i></div>
        <div><div class="oc-title">Enter Refining Receipt</div><div class="oc-subtitle">{{ $bag->bag_no }}</div></div>
        <button class="oc-close" onclick="closeOffcanvas('refiningReceiptCanvas')">✕</button>
    </div>
    <div class="oc-body">
        <div class="oc-chips-row mb-3" style="grid-template-columns:repeat(2,1fr);">
            <div class="oc-chip"><div class="oc-chip-label">Bag No</div><div class="oc-chip-val">{{ $bag->bag_no }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Gross Wt</div><div class="oc-chip-val text-info">{{ number_format($bag->refining_gross_weight ?? $bag->melted_weight ?? $bag->total_gross_weight, 3) }}g</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Challan No</div><div class="oc-chip-val fs-11">{{ $bag->refining_challan_no ?? '—' }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Supplier</div>
                @php $rrSupplierName = $bag->refiningSupplier?->name ?? \App\Models\Contact::find($bag->refining_supplier_id)?->name ?? '—'; @endphp
                <div class="oc-chip-val text-primary" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $rrSupplierName }}">{{ $rrSupplierName }}</div>
            </div>
        </div>
        <div class="oc-section-title">Weight & Purity</div>
        <div class="row g-2">
            <div class="col-6"><div class="oc-field"><label class="oc-label">Purity <span class="text-danger">*</span></label><input type="number" id="rr_purity" class="oc-input" value="{{ $bag->refining_expected_purity ?? '' }}" step="0.001" placeholder="e.g. 97.000"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Gross Wt (g)</label><input type="number" id="rr_gross" class="oc-input oc-readonly" value="{{ $bag->refining_gross_weight ?? $bag->melted_weight ?? $bag->total_gross_weight }}" readonly></div></div>
            <div class="col-12">
                <div class="oc-field">
                    <label class="oc-label" style="color:#b45309;">Loss % <span style="font-size:9px;background:#fef3c7;color:#b45309;padding:1px 6px;border-radius:10px;font-weight:600;text-transform:uppercase;vertical-align:middle;">type % → auto fills weights</span></label>
                    <div style="position:relative;">
                        <input type="number" id="rr_loss_pct" class="oc-input" placeholder="e.g. 16.00" step="0.01" min="0" max="100" oninput="calcFromLossPct()" style="border-color:#f59e0b;padding-right:38px;font-weight:700;font-size:14px;">
                        <span style="position:absolute;right:11px;top:50%;transform:translateY(-50%);font-size:13px;color:#b45309;font-weight:700;pointer-events:none;">%</span>
                    </div>
                </div>
            </div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Loss Weight (g) <span class="oc-auto-badge" style="background:#fef3c7;color:#b45309;">auto</span></label><input type="number" id="rr_wastage" class="oc-input oc-readonly" placeholder="auto" step="0.001" readonly style="background:#fff7ed;color:#c2410c;font-weight:700;"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Refined Wt (g) <span class="oc-auto-badge">auto</span></label><input type="number" id="rr_refined" class="oc-input oc-readonly oc-success" readonly placeholder="auto"></div></div>
        </div>
        <div class="oc-section-title mt-2">Charges & Amounts</div>
        <div class="row g-2">
            <div class="col-6"><div class="oc-field"><label class="oc-label">Rate/gram (₹) <span class="text-danger">*</span></label><input type="number" id="rr_rate_per_gram" class="oc-input" placeholder="2941" step="0.01" value="0" oninput="calcRefinedMchg()"><div class="oc-hint">Refined Wt × Rate = M.CHG</div></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">M.CHG Total (₹) <span class="oc-auto-badge">auto</span></label><input type="number" id="rr_mchg" class="oc-input oc-readonly" readonly></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Base Amount (₹)</label><input type="number" id="rr_base_amount" class="oc-input fw-bold" value="{{ $bag->total_exchange_value }}" step="0.01" oninput="calcRefiningGrandTotal()"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Grand Total (₹)</label><input type="number" id="rr_amount" class="oc-input oc-readonly oc-success fw-bold" readonly></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">SGST @9% on M.CHG (₹)</label><input type="number" id="rr_sgst" class="oc-input oc-readonly" readonly></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">CGST @9% on M.CHG (₹)</label><input type="number" id="rr_cgst" class="oc-input oc-readonly" readonly></div></div>
            <div class="col-12"><div class="oc-field"><label class="oc-label">Remarks</label><input type="text" id="rr_remarks" class="oc-input" placeholder="Any notes..."></div></div>
        </div>
        <div class="oc-calc-strip mt-3">
            <div class="oc-section-title mb-2" style="color:#166534;">Live Summary</div>
            <div class="oc-calc-row"><span>Gross Weight</span><strong id="disp_gross_wt">{{ number_format($bag->refining_gross_weight ?? $bag->melted_weight ?? $bag->total_gross_weight, 3) }}g</strong></div>
            <div class="oc-calc-row"><span>Loss %</span><strong id="disp_loss_pct" class="text-warning">0.00%</strong></div>
            <div class="oc-calc-row"><span>Loss Weight</span><strong id="disp_loss_wt" class="text-danger">0.000g</strong></div>
            <div class="oc-calc-row"><span>Refined Weight</span><strong id="disp_refined_wt">0.000g</strong></div>
            <div class="oc-calc-row"><span>Rate/gram</span><strong id="disp_rate">₹0.00</strong></div>
            <div class="oc-calc-row"><span>Base Amount</span><strong id="disp_base">₹0.00</strong></div>
            <div class="oc-calc-row"><span>M.CHG Total</span><strong id="disp_mchg">₹0.00</strong></div>
            <div class="oc-calc-row"><span>SGST @9%</span><span id="disp_sgst">₹0.00</span></div>
            <div class="oc-calc-row"><span>CGST @9%</span><span id="disp_cgst">₹0.00</span></div>
            <div class="oc-calc-total"><span>GRAND TOTAL</span><strong id="disp_grand" class="text-success fs-15">₹0.00</strong></div>
        </div>
        <div class="oc-alert oc-alert-info mt-3"><i class="feather-alert-circle me-1"></i> After saving, status → <strong>Refined</strong>.</div>
    </div>
    <div class="oc-footer">
        <button type="button" class="oc-btn oc-btn-ghost" onclick="closeOffcanvas('refiningReceiptCanvas')">Cancel</button>
        <button type="button" class="oc-btn oc-btn-info" onclick="confirmRefiningReceipt()"><i class="feather-check-circle me-1"></i> Save Refining Receipt</button>
    </div>
</div>
@endif

{{-- ADD ITEMS --}}
@if($bag->canAddItems())
<div class="oc-panel oc-panel-wide" id="addItemCanvas">
    <div class="oc-header">
        <div class="oc-header-icon" style="background:#fef9c3;"><i class="feather-plus-circle" style="color:#ca8a04;"></i></div>
        <div><div class="oc-title">Add Items</div><div class="oc-subtitle">{{ $bag->bag_no }}</div></div>
        <button class="oc-close" onclick="closeOffcanvas('addItemCanvas')">✕</button>
    </div>
    <div class="oc-body">
        <div class="oc-search-wrap mb-3">
            <i class="feather-search oc-search-icon"></i>
            <input type="text" id="addItemSearch" class="oc-input oc-search-input" placeholder="Search invoice, customer, description..." oninput="debounceAddSearch(this.value)">
        </div>
        <div id="addItemResults" class="row g-2" style="max-height:calc(100vh - 280px);overflow-y:auto;">
            <div class="col-12 text-center py-4 text-muted fs-13">
                <i class="feather-search d-block mb-2" style="font-size:28px;opacity:.3;"></i>
                Type to search unbagged items...
            </div>
        </div>
    </div>
    <div class="oc-footer justify-content-between">
        <span class="fs-12 text-muted"><span id="addSelectedCount">0</span> item(s) selected</span>
        <div class="d-flex gap-2">
            <button type="button" class="oc-btn oc-btn-ghost" onclick="closeOffcanvas('addItemCanvas')">Cancel</button>
            <button type="button" class="oc-btn oc-btn-warning" onclick="confirmAddItems()"><i class="feather-plus me-1"></i> Add to Bag</button>
        </div>
    </div>
</div>
@endif

{{-- MFG CHALLAN --}}
@if(in_array($bag->status, ['refined', 'melted']))
@php
    $mfgGrossWt = $bag->refined_weight ?? $bag->melted_weight ?? $bag->total_gross_weight;
    $mfgNetWt   = $mfgGrossWt;
    $mfgAmount  = $bag->refining_receipt_amount ?? $bag->receipt_amount ?? $bag->total_exchange_value;
    $mfgPurity  = $bag->refining_actual_purity ?? $bag->actual_purity ?? $bag->expected_purity ?? '';
@endphp
<div class="oc-panel oc-panel-wide" id="mfgChallanCanvas">
    <div class="oc-header">
        <div class="oc-header-icon" style="background:#ede9fe;"><i class="feather-tool" style="color:#7c3aed;"></i></div>
        <div><div class="oc-title">Delivery Challan for Manufacturing</div><div class="oc-subtitle">{{ $bag->bag_no }}</div></div>
        <button class="oc-close" onclick="closeOffcanvas('mfgChallanCanvas')">✕</button>
    </div>
    <div class="oc-body">
        <div class="oc-chips-row mb-3" style="grid-template-columns:repeat(2,1fr);">
            <div class="oc-chip"><div class="oc-chip-label">Bag No</div><div class="oc-chip-val">{{ $bag->bag_no }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Refined Wt</div><div class="oc-chip-val text-success">{{ number_format($mfgGrossWt, 3) }}g</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Purity</div><div class="oc-chip-val text-primary">{{ $mfgPurity ? number_format($mfgPurity, 3) : '—' }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Amount</div><div class="oc-chip-val text-warning">₹{{ number_format($mfgAmount, 2) }}</div></div>
        </div>
        @if($bag->mfg_challan_no)
        <div class="oc-alert oc-alert-info mb-3"><i class="feather-check-circle me-1"></i> Challan already generated: <strong>{{ $bag->mfg_challan_no }}</strong> on {{ $bag->mfg_challan_date?->format('d M Y') }}. Re-submitting will overwrite.</div>
        @endif
        <div class="oc-section-title">Challan Details</div>
        <div class="oc-field">
            <label class="oc-label">Send To (Supplier / Manufacturer) <span class="text-danger">*</span></label>
            <select id="mc_supplier" class="oc-input oc-select" onchange="mcSupplierChange()">
                <option value="">— Choose Supplier —</option>
                @foreach($suppliers as $sup)
                <option value="{{ $sup->id }}" data-name="{{ $sup->name }}" data-phone="{{ $sup->phone ?? '' }}" data-gstin="{{ $sup->gstin ?? '' }}"
                        data-address="{{ trim(($sup->address ?? '').' '.($sup->city ?? '').' '.($sup->state ?? '')) }}"
                        {{ $bag->mfg_challan_supplier_id == $sup->id ? 'selected' : '' }}>
                    {{ $sup->name }} @if($sup->code)({{ $sup->code }})@endif
                </option>
                @endforeach
            </select>
            <div id="mcSupplierInfo" class="oc-supplier-info d-none mt-2">
                <span id="mcSupPhone"></span> · <span id="mcSupGstin"></span><br><span id="mcSupAddress"></span>
            </div>
        </div>
        <div class="row g-2">
            <div class="col-6"><div class="oc-field"><label class="oc-label">HSN Code</label><input type="text" id="mc_hsn" class="oc-input" value="{{ $bag->metal_type === 'gold' ? '710813' : ($bag->metal_type === 'silver' ? '711011' : '711019') }}"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Description</label><input type="text" id="mc_description" class="oc-input" value="{{ strtoupper($bag->metal_type) }} BAR"></div></div>
            <div class="col-4"><div class="oc-field"><label class="oc-label">Purity</label><input type="number" id="mc_purity" class="oc-input" value="{{ $mfgPurity }}" step="0.001"></div></div>
            <div class="col-4"><div class="oc-field"><label class="oc-label">Gross Wt (g)</label><input type="number" id="mc_gross" class="oc-input oc-readonly" value="{{ $mfgGrossWt }}" readonly></div></div>
            <div class="col-4"><div class="oc-field"><label class="oc-label">Net Wt (g)</label><input type="number" id="mc_net" class="oc-input oc-readonly oc-success" value="{{ $mfgNetWt }}" readonly></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Amount (₹)</label><input type="number" id="mc_amount" class="oc-input fw-bold oc-primary" value="{{ $mfgAmount }}" step="0.01"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Sent By</label><input type="text" id="mc_sent_by" class="oc-input" value="{{ $bag->mfg_challan_sent_by ?? '' }}" placeholder="Staff name..."></div></div>
            <div class="col-12"><div class="oc-field"><label class="oc-label">Remarks</label><input type="text" id="mc_remarks" class="oc-input" value="{{ $bag->mfg_challan_remarks ?? 'Alloy should be added by dealer as per order purity' }}" placeholder="Remarks..."></div></div>
        </div>
        <div class="oc-alert oc-alert-info mt-3"><i class="feather-info me-1"></i> This generates a <strong>Delivery Challan for Manufacturing</strong> PDF. This is <strong>NOT FOR SALE</strong>.</div>
    </div>
    <div class="oc-footer">
        <button type="button" class="oc-btn oc-btn-ghost" onclick="closeOffcanvas('mfgChallanCanvas')">Cancel</button>
        <button type="button" class="oc-btn" style="background:#7c3aed;color:#fff;" onclick="confirmMfgChallan()"><i class="feather-file-text me-1"></i> Generate & Download</button>
    </div>
</div>
@endif

{{-- ORNAMENT RECEIPT OFF-CANVAS (paste in show.blade.php) --}}
@if($bag->status === 'refined' && $bag->mfg_challan_no)
@php
    $ormOriginalNetWt = $bag->refined_weight ?? $bag->melted_weight ?? $bag->total_gross_weight;
    $ormRate          = $ormOriginalNetWt > 0 ? round($ormOriginalNetWt / 92 * 100, 4) : 0;
    $ormNetWt         = $ormRate;
    $ormGrossWt       = $ormRate;
    $ormAmount        = $bag->refining_receipt_amount ?? $bag->total_exchange_value;
@endphp
<div class="oc-panel oc-panel-wide" id="ormReceiptCanvas">
    <div class="oc-header">
        <div class="oc-header-icon" style="background:#d1fae5;"><i class="feather-clipboard" style="color:#059669;"></i></div>
        <div><div class="oc-title">Ornament Receipt Manufacturing</div><div class="oc-subtitle">{{ $bag->bag_no }}</div></div>
        <button class="oc-close" onclick="closeOffcanvas('ormReceiptCanvas')">x</button>
    </div>
    <div class="oc-body">
        <div class="oc-chips-row mb-3" style="grid-template-columns:repeat(2,1fr);">
            <div class="oc-chip"><div class="oc-chip-label">Mfg Challan</div><div class="oc-chip-val text-primary">{{ $bag->mfg_challan_no }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Net Wt (Mfg)</div><div class="oc-chip-val text-success">{{ number_format($ormNetWt, 3) }}g</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Auto Rate</div><div class="oc-chip-val text-warning">{{ number_format($ormRate, 4) }}</div></div>
            <div class="oc-chip"><div class="oc-chip-label">Metal</div><div class="oc-chip-val">{{ ucfirst($bag->metal_type) }}</div></div>
        </div>

        <div class="oc-section-title">Receipt Details</div>
        <div class="oc-field">
            <label class="oc-label">Supplier (Bill From) <span class="text-danger">*</span></label>
            <select id="orm_supplier" class="oc-input oc-select" onchange="ormSupplierChange()">
                <option value="">Choose Supplier</option>
                @foreach($suppliers as $sup)
                <option value="{{ $sup->id }}"
                        data-phone="{{ $sup->phone ?? '' }}"
                        data-gstin="{{ $sup->gstin ?? '' }}"
                        data-address="{{ trim(($sup->address ?? '').' '.($sup->city ?? '').' '.($sup->state ?? '')) }}"
                        {{ $bag->mfg_challan_supplier_id == $sup->id ? 'selected' : '' }}>
                    {{ $sup->name }} @if($sup->code)({{ $sup->code }})@endif
                </option>
                @endforeach
            </select>
            <div id="ormSupplierInfo" class="oc-supplier-info d-none mt-2">
                <span id="ormSupPhone"></span> - <span id="ormSupGstin"></span><br><span id="ormSupAddress"></span>
            </div>
        </div>

        <div class="row g-2">
            <div class="col-6"><div class="oc-field"><label class="oc-label">Party Bill No</label><input type="text" id="orm_party_bill_no" class="oc-input" placeholder="Supplier bill no..."></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Party Bill Date</label><input type="date" id="orm_party_bill_date" class="oc-input"></div></div>
        </div>

        <div class="oc-section-title mt-1">Item Details</div>
        <div class="row g-2">

            {{-- METAL TYPE DROPDOWN --}}
            <div class="col-6">
                <div class="oc-field">
                    <label class="oc-label">Metal Type <span class="text-danger">*</span></label>
                    <select id="orm_metal_type" class="oc-input oc-select" onchange="ormMetalTypeChange()">
                        <option value="gold"     {{ $bag->metal_type==='gold'     ? 'selected':'' }}>Gold Ornaments</option>
                        <option value="silver"   {{ $bag->metal_type==='silver'   ? 'selected':'' }}>Silver Ornaments</option>
                        <option value="platinum" {{ $bag->metal_type==='platinum' ? 'selected':'' }}>Platinum</option>
                        <option value="diamond"  {{ $bag->metal_type==='diamond'  ? 'selected':'' }}>Diamond</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>

            {{-- PURITY DROPDOWN --}}
            <div class="col-6">
                <div class="oc-field">
                    <label class="oc-label">Purity <span class="text-danger">*</span></label>
                    <select id="orm_purity" class="oc-input oc-select" onchange="ormPurityChange()">
                        <option value="">Select Purity</option>
                        <optgroup label="Gold">
                            <option value="24KT">24KT (99.9%)</option>
                            <option value="22KT" selected>22KT (91.6%)</option>
                            <option value="18KT">18KT (75%)</option>
                            <option value="14KT">14KT (58.5%)</option>
                        </optgroup>
                        <optgroup label="Silver">
                            <option value="999">999 Fine</option>
                            <option value="925">925 Sterling</option>
                            <option value="800">800</option>
                        </optgroup>
                        <optgroup label="Other">
                            <option value="950">Platinum 950</option>
                            <option value="Other">Other</option>
                        </optgroup>
                    </select>
                </div>
            </div>

            {{-- Item Name — auto filled from metal type, still editable --}}
            <div class="col-8">
                <div class="oc-field">
                    <label class="oc-label">Item Name <span class="text-danger">*</span> <span class="oc-auto-badge">auto</span></label>
                    <input type="text" id="orm_item_name" class="oc-input"
                           value="{{ $bag->metal_type === 'gold' ? '22CT GOLD ORNAMENTS' : strtoupper($bag->metal_type).' ORNAMENTS' }}"
                           placeholder="Item name...">
                </div>
            </div>

            <div class="col-4"><div class="oc-field"><label class="oc-label">HSN Code <span class="text-danger">*</span></label><input type="text" id="orm_hsn_code" class="oc-input" value="711319"></div></div>
            <div class="col-3"><div class="oc-field"><label class="oc-label">PCS</label><input type="number" id="orm_pcs" class="oc-input" value="1" min="1"></div></div>
            <div class="col-4"><div class="oc-field"><label class="oc-label">Gross Wt (g)</label><input type="number" id="orm_gross_weight" class="oc-input oc-readonly" value="{{ $ormGrossWt }}" readonly></div></div>
            <div class="col-5"><div class="oc-field"><label class="oc-label">Net Wt (g)</label><input type="number" id="orm_net_weight" class="oc-input oc-readonly oc-success" value="{{ $ormNetWt }}" readonly></div></div>
        </div>

        <div class="oc-section-title mt-1">Rate & Making Charges</div>
        <div class="row g-2">
            <div class="col-6"><div class="oc-field"><label class="oc-label">Rate <span class="oc-auto-badge" style="background:#fef3c7;color:#b45309;">Net/92x100</span></label><input type="number" id="orm_rate" class="oc-input oc-readonly" value="{{ $ormRate }}" step="0.0001" readonly style="background:#fff7ed;color:#c2410c;font-weight:700;"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">MC/gram (Rs) <span class="text-danger">*</span></label><input type="number" id="orm_mc_per_gram" class="oc-input" placeholder="120.00" step="0.01" oninput="calcOrmTotals()"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">MC Total (Rs) <span class="oc-auto-badge">auto</span></label><input type="number" id="orm_mc_total" class="oc-input oc-readonly" readonly></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">Other Charge (Rs)</label><input type="number" id="orm_other_charge" class="oc-input" value="0" step="0.01" oninput="calcOrmTotals()"></div></div>
            <div class="col-12"><div class="oc-field"><label class="oc-label">Amount (Rs) <span class="oc-auto-badge">auto</span></label><input type="number" id="orm_amount" class="oc-input oc-readonly oc-primary fw-bold" readonly></div></div>
        </div>

        <div class="oc-section-title mt-1">Tax & Deductions</div>
        <div class="row g-2">
            <div class="col-6"><div class="oc-field"><label class="oc-label">CGST %</label><input type="number" id="orm_cgst_pct" class="oc-input" value="2.5" step="0.01" oninput="calcOrmTotals()"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">CGST Amount <span class="oc-auto-badge">auto</span></label><input type="number" id="orm_cgst_amount" class="oc-input oc-readonly" readonly></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">SGST %</label><input type="number" id="orm_sgst_pct" class="oc-input" value="2.5" step="0.01" oninput="calcOrmTotals()"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">SGST Amount <span class="oc-auto-badge">auto</span></label><input type="number" id="orm_sgst_amount" class="oc-input oc-readonly" readonly></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">TDS %</label><input type="number" id="orm_tds_pct" class="oc-input" value="2.0" step="0.01" oninput="calcOrmTotals()"></div></div>
            <div class="col-6"><div class="oc-field"><label class="oc-label">TDS Amount <span class="oc-auto-badge">auto</span></label><input type="number" id="orm_tds_amount" class="oc-input oc-readonly" readonly></div></div>
            <div class="col-12"><div class="oc-field"><label class="oc-label">Grand Total <span class="oc-auto-badge">auto</span></label><input type="number" id="orm_grand_total" class="oc-input oc-readonly oc-success fw-bold" readonly></div></div>
            <div class="col-12"><div class="oc-field"><label class="oc-label">Remarks</label><input type="text" id="orm_remarks" class="oc-input" placeholder="Any notes..."></div></div>
        </div>

        <div class="oc-calc-strip mt-3">
            <div class="oc-section-title mb-2" style="color:#166534;">Live Summary</div>
            <div class="oc-calc-row"><span>Net Weight</span><strong id="disp_orm_net">{{ number_format($ormNetWt,3) }}g</strong></div>
            <div class="oc-calc-row"><span>Rate (Net/92x100)</span><strong id="disp_orm_rate" class="text-warning">{{ number_format($ormRate,4) }}</strong></div>
            <div class="oc-calc-row"><span>MC/gram</span><strong id="disp_orm_mcpg">Rs 0.00</strong></div>
            <div class="oc-calc-row"><span>MC Total</span><strong id="disp_orm_mc">Rs 0.00</strong></div>
            <div class="oc-calc-row"><span>Other Charge</span><span id="disp_orm_oc">Rs 0.00</span></div>
            <div class="oc-calc-row"><span>Amount (MC+OC)</span><strong id="disp_orm_amt">Rs 0.00</strong></div>
            <div class="oc-calc-row"><span>CGST</span><span id="disp_orm_cgst">Rs 0.00</span></div>
            <div class="oc-calc-row"><span>SGST</span><span id="disp_orm_sgst">Rs 0.00</span></div>
            <div class="oc-calc-row"><span>TDS (deducted)</span><span id="disp_orm_tds" class="text-danger">-Rs 0.00</span></div>
            <div class="oc-calc-total"><span>GRAND TOTAL</span><strong id="disp_orm_grand" class="text-success fs-15">Rs 0.00</strong></div>
        </div>
    </div>
    <div class="oc-footer">
        <button type="button" class="oc-btn oc-btn-ghost" onclick="closeOffcanvas('ormReceiptCanvas')">Cancel</button>
        <button type="button" class="oc-btn" style="background:#059669;color:#fff;" onclick="confirmOrmReceipt()">
            <i class="feather-check-circle me-1"></i> Save & Download
        </button>
    </div>
</div>
@endif

@endsection

@push('styles')
<style>
/* ═══════════════════════════════════════════════════
   TOAST
═══════════════════════════════════════════════════ */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:99999;min-width:280px;max-width:380px;border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:10px;font-size:13px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.12);transform:translateX(130%);transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.t-ok{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.t-err{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}

/* ═══════════════════════════════════════════════════
   TABLE STYLES
═══════════════════════════════════════════════════ */
.row-num-badge{width:24px;height:24px;background:#fde68a;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#92400e;margin:auto}
.btn-rm{width:24px;height:24px;background:#fee2e2;border:none;border-radius:50%;color:#b91c1c;cursor:pointer;font-size:11px;display:flex;align-items:center;justify-content:center}
.btn-rm:hover{background:#fecaca}

/* ═══════════════════════════════════════════════════
   WEIGHT JOURNEY TRACKER
═══════════════════════════════════════════════════ */
.wj-stage{
    border:1.5px solid var(--stage-color,#e2e8f0);
    border-radius:10px;overflow:hidden;
    min-width:120px;flex-shrink:0;
    background:#fff;
}
.wj-stage-header{
    display:flex;align-items:center;gap:6px;
    padding:6px 10px;font-size:11px;
}
.wj-stage-body{padding:8px 10px;}
.wj-weight-row{
    display:flex;justify-content:space-between;align-items:center;
    padding:2px 0;border-bottom:1px dashed #f1f5f9;
}
.wj-weight-row:last-of-type{border-bottom:none;}
.wj-wlabel{font-size:10px;color:#94a3b8;text-transform:uppercase;font-weight:600;}
.wj-wval{font-size:11px;font-weight:700;}
.wj-loss-row{margin-top:4px;padding-top:4px;border-top:1px dashed #fecaca;}
.wj-date{font-size:9px;color:#9ca3af;margin-top:5px;text-align:right;}
.wj-arrow{
    display:flex;flex-direction:column;align-items:center;
    padding:0 2px;flex-shrink:0;
}
.wj-arrow-loss{
    font-size:9px;font-weight:700;color:#ef4444;
    background:#fef2f2;border-radius:6px;padding:1px 5px;
    margin-top:2px;white-space:nowrap;
}
.wj-summary{
    border:1.5px solid #bbf7d0;border-radius:10px;
    padding:8px 12px;background:#f0fdf4;min-width:110px;flex-shrink:0;
}
.wj-summary-title{font-size:10px;font-weight:700;text-transform:uppercase;color:#16a34a;margin-bottom:6px;letter-spacing:.5px;}
.wj-summary-row{display:flex;justify-content:space-between;align-items:center;font-size:11px;padding:2px 0;}
.wj-summary-pct{
    margin-top:6px;padding:3px 8px;border-radius:20px;
    font-size:11px;font-weight:700;text-align:center;
}

/* ═══════════════════════════════════════════════════
   ADD ITEM CARDS
═══════════════════════════════════════════════════ */
.add-item-card{border:2px solid #e5e7eb;border-radius:8px;padding:10px;cursor:pointer;transition:all .15s;background:#fff;user-select:none}
.add-item-card:hover{border-color:#f59e0b;background:#fffbeb}
.add-item-card.selected{border-color:#10b981;background:#f0fdf4}
.add-item-check{display:inline-block;width:16px;height:16px;border-radius:50%;background:#e5e7eb;vertical-align:middle;margin-right:5px;text-align:center;line-height:16px;font-size:9px;color:transparent;transition:all .15s}
.add-item-card.selected .add-item-check{background:#10b981;color:#fff}

/* ═══════════════════════════════════════════════════
   OFF-CANVAS
═══════════════════════════════════════════════════ */
.oc-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.45);backdrop-filter:blur(2px);z-index:1040;opacity:0;pointer-events:none;transition:opacity .3s ease;}
.oc-backdrop.active{opacity:1;pointer-events:all;}
.oc-panel{position:fixed;top:0;right:0;height:100vh;width:420px;background:#fff;z-index:1050;display:flex;flex-direction:column;box-shadow:-8px 0 40px rgba(15,23,42,.15);transform:translateX(100%);transition:transform .35s cubic-bezier(.4,0,.2,1);border-left:1px solid #e2e8f0;}
.oc-panel.oc-panel-wide{width:520px;}
.oc-panel.oc-open{transform:translateX(0);}
@media(max-width:560px){.oc-panel,.oc-panel.oc-panel-wide{width:100vw;}}
.oc-header{display:flex;align-items:center;gap:12px;padding:18px 20px;border-bottom:1px solid #f1f5f9;background:#fff;flex-shrink:0;}
.oc-header-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.oc-title{font-size:15px;font-weight:700;color:#0f172a;line-height:1.2;}
.oc-subtitle{font-size:12px;color:#64748b;margin-top:2px;}
.oc-close{margin-left:auto;width:32px;height:32px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;cursor:pointer;font-size:14px;color:#64748b;display:flex;align-items:center;justify-content:center;transition:all .15s;flex-shrink:0;}
.oc-close:hover{background:#fee2e2;border-color:#fca5a5;color:#dc2626;}
.oc-body{flex:1;overflow-y:auto;padding:20px;scrollbar-width:thin;scrollbar-color:#e2e8f0 transparent;}
.oc-body::-webkit-scrollbar{width:4px;}
.oc-body::-webkit-scrollbar-thumb{background:#e2e8f0;border-radius:4px;}
.oc-footer{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid #f1f5f9;background:#f8fafc;flex-shrink:0;}
.oc-field{margin-bottom:12px;}
.oc-label{display:block;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:#64748b;margin-bottom:5px;}
.oc-input{width:100%;border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 11px;font-size:13px;color:#0f172a;background:#fff;outline:none;transition:border-color .15s,box-shadow .15s;font-family:inherit;}
.oc-input:focus{border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.12);}
.oc-input.oc-readonly{background:#f8fafc;color:#475569;cursor:default;}
.oc-input.oc-success{background:#f0fdf4;color:#16a34a;font-weight:700;}
.oc-input.oc-primary{color:#1d4ed8;}
.oc-select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 10px center;padding-right:30px;}
.oc-hint{font-size:10px;color:#94a3b8;margin-top:3px;}
.oc-auto-badge{font-size:9px;background:#dcfce7;color:#16a34a;padding:1px 5px;border-radius:10px;font-weight:600;text-transform:uppercase;vertical-align:middle;}
.oc-section-title{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#94a3b8;margin-bottom:10px;padding-bottom:6px;border-bottom:1px solid #f1f5f9;}
.oc-chips-row{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;}
.oc-chip{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:7px 8px;text-align:center;}
.oc-chip-label{font-size:9px;text-transform:uppercase;font-weight:600;color:#94a3b8;margin-bottom:2px;}
.oc-chip-val{font-size:12px;font-weight:700;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.oc-alert{border-radius:8px;padding:9px 12px;font-size:12px;line-height:1.5;}
.oc-alert-info{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;}
.oc-alert-warning{background:#fffbeb;border:1px solid #fde68a;color:#92400e;}
.oc-supplier-info{background:#f8fafc;border:1px solid #e2e8f0;border-radius:7px;padding:8px 10px;font-size:12px;color:#64748b;line-height:1.6;}
.oc-preview-strip{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 14px;}
.oc-preview-row{display:flex;justify-content:space-between;align-items:center;font-size:12px;padding:3px 0;}
.oc-preview-row+.oc-preview-row{border-top:1px dashed #fde68a;}
.oc-calc-strip{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px 14px;}
.oc-calc-row{display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#374151;padding:4px 0;}
.oc-calc-row+.oc-calc-row{border-top:1px dashed #bbf7d0;}
.oc-calc-total{display:flex;justify-content:space-between;align-items:center;font-size:13px;font-weight:700;margin-top:8px;padding-top:8px;border-top:2px solid #86efac;}
.oc-search-wrap{position:relative;}
.oc-search-icon{position:absolute;left:10px;top:50%;transform:translateY(-50%);font-size:14px;color:#94a3b8;pointer-events:none;}
.oc-search-input{padding-left:34px !important;}
.oc-btn{display:inline-flex;align-items:center;padding:8px 16px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;border:none;outline:none;transition:all .15s;white-space:nowrap;}
.oc-btn-ghost{background:#f1f5f9;color:#475569;}
.oc-btn-ghost:hover{background:#e2e8f0;}
.oc-btn-primary{background:#2563eb;color:#fff;}
.oc-btn-primary:hover{background:#1d4ed8;}
.oc-btn-danger{background:#dc2626;color:#fff;}
.oc-btn-danger:hover{background:#b91c1c;}
.oc-btn-warning{background:#d97706;color:#fff;}
.oc-btn-warning:hover{background:#b45309;}
.oc-btn-info{background:#0891b2;color:#fff;}
.oc-btn-info:hover{background:#0e7490;}
</style>
@endpush

@push('scripts')
<script>
var BAG_ID    = {{ $bag->id }};
var BAG_GROSS = {{ $bag->total_gross_weight }};

// ══════════════════════════════════════════════════════
// OFF-CANVAS HELPERS
// ══════════════════════════════════════════════════════
function openOffcanvas(id) {
    closeAllOffcanvas();
    var panel = document.getElementById(id);
    if (!panel) return;
    document.getElementById('ocBackdrop').classList.add('active');
    panel.classList.add('oc-open');
    document.body.style.overflow = 'hidden';
    if (id === 'meltingReceiptCanvas') calcMeltedNet();
    if (id === 'refiningReceiptCanvas') { calcRefinedNet(); calcRefinedMchg(); calcRefiningGrandTotal(); }
}
function closeOffcanvas(id) {
    var panel = document.getElementById(id);
    if (panel) panel.classList.remove('oc-open');
    document.getElementById('ocBackdrop').classList.remove('active');
    document.body.style.overflow = '';
}
function closeAllOffcanvas() {
    document.querySelectorAll('.oc-panel').forEach(function(p){ p.classList.remove('oc-open'); });
    document.getElementById('ocBackdrop').classList.remove('active');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeAllOffcanvas(); });

// ══════════════════════════════════════════════════════
// MELTING RECEIPT
// ══════════════════════════════════════════════════════
function calcMeltedNet(){
    var gross   = parseFloat(document.getElementById('mr_gross').value) || 0;
    var wastage = parseFloat(document.getElementById('mr_wastage').value) || 0;
    var net     = Math.max(0, gross - wastage);
    document.getElementById('mr_net').value           = net.toFixed(3);
    document.getElementById('pv_wastage').textContent = wastage.toFixed(3) + 'g';
    document.getElementById('pv_net').textContent     = net.toFixed(3) + 'g';
    document.getElementById('pv_mchg').textContent    = '₹' + (parseFloat(document.getElementById('mr_mchg').value) || 0).toFixed(2);
}
['mr_purity','mr_mchg','mr_amount'].forEach(function(id){
    var el = document.getElementById(id);
    if (el) el.addEventListener('input', calcMeltedNet);
});

function confirmMeltingReceipt(){
    var wastage = parseFloat(document.getElementById('mr_wastage').value);
    var purity  = document.getElementById('mr_purity').value;
    if (isNaN(wastage) || wastage < 0) { showToast('Please enter valid wastage weight.', 'err'); return; }
    if (!purity) { showToast('Please enter purity.', 'err'); return; }
    fetch('{{ route("old-jewellery-bags.melting-receipt",$bag) }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({
            description:    document.getElementById('mr_description').value,
            hsn_code:       document.getElementById('mr_hsn').value,
            actual_purity:  purity,
            wastage_weight: wastage,
            melted_weight:  parseFloat(document.getElementById('mr_net').value) || 0,
            mchg_amount:    parseFloat(document.getElementById('mr_mchg').value) || 0,
            receipt_amount: parseFloat(document.getElementById('mr_amount').value) || 0,
            melt_remarks:   document.getElementById('mr_remarks').value
        })
    }).then(r => r.json()).then(function(d){
        if (d.status === 'success') {
            closeOffcanvas('meltingReceiptCanvas');
            showToast(d.message, 'ok');
            setTimeout(() => window.location.href = d.redirect, 1200);
        } else showToast(d.message || 'Error.', 'err');
    }).catch(() => showToast('Network error.', 'err'));
}

// ══════════════════════════════════════════════════════
// ASSIGN SUPPLIER (Send for Melting)
// ══════════════════════════════════════════════════════
(function(){
    var el = document.getElementById('asSupplier');
    if (!el) return;
    el.addEventListener('change', function(){
        var opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) { document.getElementById('supplierInfo').classList.add('d-none'); return; }
        document.getElementById('supPhone').textContent   = opt.dataset.phone || '';
        document.getElementById('supGstin').textContent   = opt.dataset.gstin ? 'GSTIN: ' + opt.dataset.gstin : '';
        document.getElementById('supAddress').textContent = opt.dataset.address || '';
        document.getElementById('supplierInfo').classList.remove('d-none');
    });
})();

function confirmAssignSupplier(){
    var supplierId = document.getElementById('asSupplier').value;
    if (!supplierId) { showToast('Please select a supplier!', 'err'); return; }
    fetch('{{ route("old-jewellery-bags.assign-supplier",$bag) }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({
            supplier_id:     supplierId,
            sent_by_name:    document.getElementById('asSentBy').value,
            expected_purity: document.getElementById('asExpectedPurity').value,
            melting_notes:   document.getElementById('asMeltingNotes').value
        })
    }).then(r => r.json()).then(function(d){
        if (d.status === 'success') { closeOffcanvas('assignSupplierCanvas'); showToast(d.message, 'ok'); setTimeout(() => location.reload(), 1200); }
        else showToast(d.message, 'err');
    });
}

// ══════════════════════════════════════════════════════
// SEAL BAG
// ══════════════════════════════════════════════════════
function confirmSeal(){
    fetch('{{ route("old-jewellery-bags.seal",$bag) }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({ sealed_by_name: document.getElementById('sealByName').value, seal_notes: document.getElementById('sealNotes').value })
    }).then(r => r.json()).then(function(d){
        if (d.status === 'success') { closeOffcanvas('sealCanvas'); showToast(d.message, 'ok'); setTimeout(() => location.reload(), 1200); }
        else showToast(d.message, 'err');
    });
}

// ══════════════════════════════════════════════════════
// REOPEN BAG
// ══════════════════════════════════════════════════════
function reopenBag(){
    if (!confirm('Reopen this bag?')) return;
    fetch('{{ route("old-jewellery-bags.reopen",$bag) }}', {
        method:'POST',
        headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'}
    }).then(r => r.json()).then(function(d){
        if (d.status === 'success') { showToast(d.message, 'ok'); setTimeout(() => location.reload(), 1500); }
        else showToast(d.message, 'err');
    });
}

// ══════════════════════════════════════════════════════
// REMOVE ITEM
// ══════════════════════════════════════════════════════
function removeItem(itemId){
    if (!confirm('Remove this item?')) return;
    fetch('{{ route("old-jewellery-bags.remove-item",$bag) }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({item_id: itemId})
    }).then(r => r.json()).then(function(d){
        if (d.status === 'success') { showToast(d.message, 'ok'); document.getElementById('item_row_' + itemId)?.remove(); }
        else showToast(d.message, 'err');
    });
}

// ══════════════════════════════════════════════════════
// ADD ITEMS
// ══════════════════════════════════════════════════════
var addSelectedIds = new Set(), addSearchTimer = null;
function debounceAddSearch(val){
    clearTimeout(addSearchTimer);
    if (!val.trim()) {
        document.getElementById('addItemResults').innerHTML = '<div class="col-12 text-center py-4 text-muted fs-13"><i class="feather-search d-block mb-2" style="font-size:28px;opacity:.3;"></i>Type to search...</div>';
        return;
    }
    addSearchTimer = setTimeout(function(){ searchUnbagged(val); }, 250);
}
function searchUnbagged(q){
    fetch('{{ route("old-jewellery-bags.search-unbagged") }}?q=' + encodeURIComponent(q) + '&bag_id={{ $bag->id }}', {
        headers:{'Accept':'application/json'}
    }).then(r => r.json()).then(renderAddResults);
}
function renderAddResults(items){
    var c = document.getElementById('addItemResults');
    if (!items.length) { c.innerHTML = '<div class="col-12 text-center py-3 text-muted fs-13">No matching items.</div>'; return; }
    c.innerHTML = items.map(function(item){
        var sel = addSelectedIds.has(item.id);
        return `<div class="col-12"><div class="add-item-card ${sel ? 'selected' : ''}" onclick="toggleAddItem(${item.id},this)">
            <div class="d-flex align-items-start gap-2 mb-1">
                <span class="add-item-check" id="acheck_${item.id}">${sel ? '✓' : ''}</span>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="fw-semibold fs-12 text-truncate">${item.description}</div>
                    <div class="fs-11 text-muted">${item.metal_type} · ${item.purity} · <span class="text-primary">${item.invoice_no}</span></div>
                </div>
            </div>
            <div class="d-flex justify-content-between fs-11">
                <span>Gross: <strong>${item.gross_weight.toFixed(3)}g</strong></span>
                <span>Net: <strong class="text-success">${item.net_weight.toFixed(3)}g</strong></span>
                <span>₹<strong>${Math.round(item.exchange_value).toLocaleString('en-IN')}</strong></span>
            </div>
        </div></div>`;
    }).join('');
}
function toggleAddItem(id, card){
    if (addSelectedIds.has(id)) { addSelectedIds.delete(id); card.classList.remove('selected'); }
    else { addSelectedIds.add(id); card.classList.add('selected'); }
    document.getElementById('addSelectedCount').textContent = addSelectedIds.size;
}
function confirmAddItems(){
    if (addSelectedIds.size === 0) { showToast('Select at least one item.', 'err'); return; }
    fetch('{{ route("old-jewellery-bags.add-items",$bag) }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({item_ids: Array.from(addSelectedIds)})
    }).then(r => r.json()).then(function(d){
        if (d.status === 'success') { showToast(d.message, 'ok'); setTimeout(() => location.reload(), 1500); }
        else showToast(d.message, 'err');
    });
}

// ══════════════════════════════════════════════════════
// REFINING — SEND
// ══════════════════════════════════════════════════════
(function(){
    var el = document.getElementById('rfSupplier');
    if (!el) return;
    el.addEventListener('change', function(){
        var opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) { document.getElementById('rfSupplierInfo').classList.add('d-none'); return; }
        document.getElementById('rfSupPhone').textContent   = opt.dataset.phone || '';
        document.getElementById('rfSupGstin').textContent   = opt.dataset.gstin ? 'GSTIN: ' + opt.dataset.gstin : '';
        document.getElementById('rfSupAddress').textContent = opt.dataset.address || '';
        document.getElementById('rfSupplierInfo').classList.remove('d-none');
    });
})();

function confirmSendForRefining(){
    var supplierId = document.getElementById('rfSupplier').value;
    if (!supplierId) { showToast('Please select a refining supplier!', 'err'); return; }
    fetch('{{ route("old-jewellery-bags.assign-refining",$bag) }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({
            refining_supplier_id:     supplierId,
            refining_sent_by:         document.getElementById('rfSentBy').value,
            refining_expected_purity: document.getElementById('rfExpectedPurity').value,
            refining_notes:           document.getElementById('rfNotes').value,
            refining_description:     document.getElementById('rfDescription').value,
            refining_hsn:             document.getElementById('rfHsn').value
        })
    }).then(r => r.json()).then(function(d){
        if (d.status === 'success') { closeOffcanvas('refiningCanvas'); showToast(d.message, 'ok'); setTimeout(() => location.reload(), 1200); }
        else showToast(d.message, 'err');
    }).catch(() => showToast('Network error.', 'err'));
}

// ══════════════════════════════════════════════════════
// REFINING RECEIPT CALCULATIONS
// ══════════════════════════════════════════════════════

// ★ KEY FUNCTION: Loss% typed → auto fill Loss Weight & Refined Weight
function calcFromLossPct() {
    var gross   = parseFloat(document.getElementById('rr_gross').value) || 0;
    var lossPct = parseFloat(document.getElementById('rr_loss_pct').value);

    if (!isNaN(lossPct) && lossPct >= 0 && lossPct <= 100 && gross > 0) {
        var lossWt   = Math.round((gross * lossPct / 100) * 1000) / 1000;
        var refinedWt = Math.round((gross - lossWt) * 1000) / 1000;

      document.getElementById('rr_wastage').value             = refinedWt.toFixed(3);   // loss field gets refined calc
document.getElementById('rr_refined').value             = lossWt.toFixed(3);      // refined field gets loss calc
document.getElementById('disp_loss_pct').textContent    = lossPct.toFixed(2) + '%';
document.getElementById('disp_loss_wt').textContent     = refinedWt.toFixed(3) + 'g';
document.getElementById('disp_refined_wt').textContent  = lossWt.toFixed(3) + 'g';
    } else {
        document.getElementById('rr_wastage').value             = '';
        document.getElementById('rr_refined').value             = '';
        document.getElementById('disp_loss_pct').textContent    = '0.00%';
        document.getElementById('disp_loss_wt').textContent     = '0.000g';
        document.getElementById('disp_refined_wt').textContent  = '0.000g';
    }
    calcRefinedMchg();
}

function calcRefinedNet() {
    // kept for compatibility — now driven by loss %
    calcFromLossPct();
}

function calcRefinedMchg() {
    var refined  = parseFloat(document.getElementById('rr_refined').value) || 0;
    var ratePerG = parseFloat(document.getElementById('rr_rate_per_gram').value) || 0;
    var mchg     = Math.round(refined * ratePerG * 100) / 100;

    document.getElementById('rr_mchg').value              = mchg.toFixed(2);
    document.getElementById('disp_rate').textContent      = '₹' + ratePerG.toLocaleString('en-IN', {minimumFractionDigits:2});
    calcRefiningGrandTotal();
}

function calcRefiningGrandTotal() {
    var base  = parseFloat(document.getElementById('rr_base_amount').value) || 0;
    var mchg  = parseFloat(document.getElementById('rr_mchg').value) || 0;
    var sgst  = Math.round(mchg * 9 / 100 * 100) / 100;
    var cgst  = Math.round(mchg * 9 / 100 * 100) / 100;
    var grand = base + mchg + sgst + cgst;

    document.getElementById('rr_sgst').value   = sgst.toFixed(2);
    document.getElementById('rr_cgst').value   = cgst.toFixed(2);
    document.getElementById('rr_amount').value = grand.toFixed(2);

    var fmt = function(n){ return '₹' + n.toLocaleString('en-IN', {minimumFractionDigits:2}); };
    document.getElementById('disp_base').textContent  = fmt(base);
    document.getElementById('disp_mchg').textContent  = fmt(mchg);
    document.getElementById('disp_sgst').textContent  = fmt(sgst);
    document.getElementById('disp_cgst').textContent  = fmt(cgst);
    document.getElementById('disp_grand').textContent = fmt(grand);
}

function confirmRefiningReceipt() {
    var purity  = document.getElementById('rr_purity').value;
    var lossPct = document.getElementById('rr_loss_pct').value;
    var wastage = parseFloat(document.getElementById('rr_wastage').value);
    var refined = parseFloat(document.getElementById('rr_refined').value);

    if (!purity || isNaN(parseFloat(purity))) {
        showToast('Please enter purity.', 'err'); return;
    }
    if (!lossPct || isNaN(parseFloat(lossPct))) {
        showToast('Please enter Loss % to calculate weights.', 'err'); return;
    }
    if (isNaN(refined) || refined <= 0) {
        showToast('Refined weight is 0 — check Loss %.', 'err'); return;
    }

    fetch('{{ route("old-jewellery-bags.mark-refined",$bag) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept':       'application/json'
        },
        body: JSON.stringify({
            actual_purity:  purity,
             loss_pct:       parseFloat(lossPct) || 0, 
            wastage_weight: isNaN(wastage) ? 0 : wastage,
            refined_weight: refined,
            rate_per_gram:  parseFloat(document.getElementById('rr_rate_per_gram').value) || 0,
            mchg_amount:    parseFloat(document.getElementById('rr_mchg').value) || 0,
            base_amount:    parseFloat(document.getElementById('rr_base_amount').value) || 0,
            sgst_amount:    parseFloat(document.getElementById('rr_sgst').value) || 0,
            cgst_amount:    parseFloat(document.getElementById('rr_cgst').value) || 0,
            receipt_amount: parseFloat(document.getElementById('rr_amount').value) || 0,
            melt_remarks:   document.getElementById('rr_remarks').value
        })
    }).then(r => r.json()).then(function(d) {
        if (d.status === 'success') {
            closeOffcanvas('refiningReceiptCanvas');
            showToast(d.message, 'ok');
            setTimeout(() => location.reload(), 1200);
        } else showToast(d.message || 'Error.', 'err');
    }).catch(() => showToast('Network error.', 'err'));
}

// ══════════════════════════════════════════════════════
// MFG CHALLAN
// ══════════════════════════════════════════════════════
function mcSupplierChange() {
    var sel = document.getElementById('mc_supplier');
    var opt = sel.options[sel.selectedIndex];
    var info = document.getElementById('mcSupplierInfo');
    if (!opt || !opt.value) { info.classList.add('d-none'); return; }
    document.getElementById('mcSupPhone').textContent   = opt.dataset.phone || '';
    document.getElementById('mcSupGstin').textContent   = opt.dataset.gstin ? 'GSTIN: ' + opt.dataset.gstin : '';
    document.getElementById('mcSupAddress').textContent = opt.dataset.address || '';
    info.classList.remove('d-none');
}
function confirmMfgChallan() {
    var supplierId = document.getElementById('mc_supplier').value;
    if (!supplierId) { showToast('Please select a supplier!', 'err'); return; }
    fetch('{{ route("old-jewellery-bags.mfg-challan", $bag) }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({
            mfg_supplier_id: supplierId,
            mfg_sent_by:     document.getElementById('mc_sent_by').value,
            mfg_remarks:     document.getElementById('mc_remarks').value,
        })
    }).then(r => r.json()).then(function(d){
        if (d.status === 'success') {
            closeOffcanvas('mfgChallanCanvas');
            showToast(d.message, 'ok');
            setTimeout(function(){ window.open(d.redirect, '_blank'); location.reload(); }, 800);
        } else showToast(d.message || 'Error.', 'err');
    }).catch(() => showToast('Network error.', 'err'));
}
(function(){ var sel = document.getElementById('mc_supplier'); if (sel && sel.value) mcSupplierChange(); })();

// ══════════════════════════════════════════════════════
// ORNAMENT RECEIPT JS — Replace existing orm JS section
// ══════════════════════════════════════════════════════

// Metal type → auto item name
var ORM_ITEM_NAMES = {
    gold:     '22CT GOLD ORNAMENTS',
    silver:   'SILVER ORNAMENTS',
    platinum: 'PLATINUM ORNAMENTS',
    diamond:  'DIAMOND ORNAMENTS',
    other:    'ORNAMENTS',
};

// Metal type → default purity
var ORM_DEFAULT_PURITY = {
    gold:     '22KT',
    silver:   '925',
    platinum: '950',
    diamond:  '',
    other:    '',
};

// Purity → HSN
var ORM_HSN_MAP = {
    '24KT': '711319', '22KT': '711319', '18KT': '711319', '14KT': '711319',
    '999':  '711419', '925':  '711419', '800':  '711419',
    '950':  '711519', 'Other':'711319',
};

function ormMetalTypeChange() {
    var metal    = document.getElementById('orm_metal_type').value;
    var nameEl   = document.getElementById('orm_item_name');
    var purityEl = document.getElementById('orm_purity');

    // Auto-fill item name
    nameEl.value = ORM_ITEM_NAMES[metal] || 'ORNAMENTS';

    // Set default purity
    var def = ORM_DEFAULT_PURITY[metal] || '';
    if (def && purityEl) {
        purityEl.value = def;
        ormPurityChange();
    }
}

function ormPurityChange() {
    var purity = document.getElementById('orm_purity').value;
    var hsnEl  = document.getElementById('orm_hsn_code');
    if (hsnEl && ORM_HSN_MAP[purity]) hsnEl.value = ORM_HSN_MAP[purity];
}

function ormSupplierChange() {
    var sel  = document.getElementById('orm_supplier');
    var opt  = sel.options[sel.selectedIndex];
    var info = document.getElementById('ormSupplierInfo');
    if (!opt || !opt.value) { info.classList.add('d-none'); return; }
    document.getElementById('ormSupPhone').textContent   = opt.dataset.phone || '';
    document.getElementById('ormSupGstin').textContent   = opt.dataset.gstin ? 'GSTIN: ' + opt.dataset.gstin : '';
    document.getElementById('ormSupAddress').textContent = opt.dataset.address || '';
    info.classList.remove('d-none');
}

function calcOrmTotals() {
    var rate      = parseFloat(document.getElementById('orm_rate').value) || 0;
    var mcPerGram = parseFloat(document.getElementById('orm_mc_per_gram').value) || 0;
    var otherChg  = parseFloat(document.getElementById('orm_other_charge').value) || 0;
    var cgstPct   = parseFloat(document.getElementById('orm_cgst_pct').value) || 0;
    var sgstPct   = parseFloat(document.getElementById('orm_sgst_pct').value) || 0;
    var tdsPct    = parseFloat(document.getElementById('orm_tds_pct').value) || 0;

    var mcTotal   = Math.round(rate * mcPerGram * 100) / 100;
    var amount    = Math.round((mcTotal + otherChg) * 100) / 100;
    var cgstAmt   = Math.round(mcTotal * cgstPct / 100 * 100) / 100;
    var sgstAmt   = Math.round(mcTotal * sgstPct / 100 * 100) / 100;
    var tdsAmt    = Math.round(amount  * tdsPct  / 100 * 100) / 100;
    var grandTotal = Math.round((amount + cgstAmt + sgstAmt - tdsAmt) * 100) / 100;

    document.getElementById('orm_mc_total').value    = mcTotal.toFixed(2);
    document.getElementById('orm_amount').value      = amount.toFixed(2);
    document.getElementById('orm_cgst_amount').value = cgstAmt.toFixed(2);
    document.getElementById('orm_sgst_amount').value = sgstAmt.toFixed(2);
    document.getElementById('orm_tds_amount').value  = tdsAmt.toFixed(2);
    document.getElementById('orm_grand_total').value = grandTotal.toFixed(2);

    var fmt = function(n){ return 'Rs ' + n.toLocaleString('en-IN', {minimumFractionDigits:2}); };
    document.getElementById('disp_orm_mcpg').textContent  = fmt(mcPerGram);
    document.getElementById('disp_orm_mc').textContent    = fmt(mcTotal);
    document.getElementById('disp_orm_oc').textContent    = fmt(otherChg);
    document.getElementById('disp_orm_amt').textContent   = fmt(amount);
    document.getElementById('disp_orm_cgst').textContent  = fmt(cgstAmt);
    document.getElementById('disp_orm_sgst').textContent  = fmt(sgstAmt);
    document.getElementById('disp_orm_tds').textContent   = '-' + fmt(tdsAmt);
    document.getElementById('disp_orm_grand').textContent = fmt(grandTotal);
}

function confirmOrmReceipt() {
    var supplierId = document.getElementById('orm_supplier').value;
    var itemName   = document.getElementById('orm_item_name').value;
    var metalType  = document.getElementById('orm_metal_type').value;
    var purity     = document.getElementById('orm_purity').value;
    var mcPerGram  = document.getElementById('orm_mc_per_gram').value;

    if (!supplierId)  { showToast('Please select a supplier!', 'err'); return; }
    if (!itemName)    { showToast('Please enter item name.', 'err'); return; }
    if (!metalType)   { showToast('Please select metal type.', 'err'); return; }
    if (!purity)      { showToast('Please select purity.', 'err'); return; }
    if (!mcPerGram || parseFloat(mcPerGram) <= 0) { showToast('Please enter MC/gram rate.', 'err'); return; }

    fetch('{{ route("old-jewellery-bags.ornament-receipt", $bag) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            orm_supplier_id:     supplierId,
            orm_item_name:       itemName,
            orm_metal_type:      metalType,    // for BulkPurchase
            orm_purity:          purity,        // for BulkPurchase
            orm_hsn_code:        document.getElementById('orm_hsn_code').value,
            orm_pcs:             document.getElementById('orm_pcs').value,
            orm_gross_weight:    document.getElementById('orm_gross_weight').value,
            orm_net_weight:      document.getElementById('orm_net_weight').value,
            orm_rate:            document.getElementById('orm_rate').value,
            orm_mc_per_gram:     mcPerGram,
            orm_mc_total:        document.getElementById('orm_mc_total').value,
            orm_other_charge:    document.getElementById('orm_other_charge').value,
            orm_amount:          document.getElementById('orm_amount').value,
            orm_cgst_pct:        document.getElementById('orm_cgst_pct').value,
            orm_cgst_amount:     document.getElementById('orm_cgst_amount').value,
            orm_sgst_pct:        document.getElementById('orm_sgst_pct').value,
            orm_sgst_amount:     document.getElementById('orm_sgst_amount').value,
            orm_tds_pct:         document.getElementById('orm_tds_pct').value,
            orm_tds_amount:      document.getElementById('orm_tds_amount').value,
            orm_grand_total:     document.getElementById('orm_grand_total').value,
            orm_party_bill_no:   document.getElementById('orm_party_bill_no').value,
            orm_party_bill_date: document.getElementById('orm_party_bill_date').value,
            orm_remarks:         document.getElementById('orm_remarks').value,
        })
    })
    .then(r => r.json())
    .then(function(d) {
        if (d.status === 'success') {
            closeOffcanvas('ormReceiptCanvas');
            showToast(d.message, 'ok');
          setTimeout(function() {
    window.open(d.redirect, '_blank');
    window.location.href = '{{ route("purchases.index") }}';
}, 800);
        } else {
            showToast(d.message || 'Error.', 'err');
        }
    })
    .catch(() => showToast('Network error.', 'err'));
}

// Auto-trigger supplier info if pre-selected
(function(){
    var sel = document.getElementById('orm_supplier');
    if (sel && sel.value) ormSupplierChange();
})();
// ══════════════════════════════════════════════════════
// TOAST
// ══════════════════════════════════════════════════════
var toastT = null;
function showToast(msg, type){
    var el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = msg;
    document.getElementById('toastIcon').textContent    = type === 'ok' ? '✅' : '❌';
    el.className = 'ajax-toast ' + (type === 'ok' ? 't-ok' : 't-err');
    el.classList.add('show');
    clearTimeout(toastT);
    toastT = setTimeout(function(){ el.classList.remove('show'); }, 4500);
}
function hideToast(){ document.getElementById('ajaxToast').classList.remove('show'); }
</script>
@endpush