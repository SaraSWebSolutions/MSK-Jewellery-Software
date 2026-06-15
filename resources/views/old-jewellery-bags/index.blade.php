{{-- resources/views/old-jewellery-bags/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Old Jewellery Bags')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Old Jewellery Bags</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Old Jewellery Bags</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            {{-- Status Filter --}}
            <div class="dropdown">
                <a class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3"
                   data-bs-toggle="dropdown" style="height:34px;border-radius:8px;font-size:13px;">
                    <i class="feather-filter fs-13"></i> <span id="statusFilterLabel">All Status</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:200px;border-radius:10px;">
                    <a class="dropdown-item rounded bag-status-filter active-filter" data-s="all">All Status</a>
                    <a class="dropdown-item rounded bag-status-filter" data-s="open">🟢 Open</a>
                    <a class="dropdown-item rounded bag-status-filter" data-s="sealed">🔵 Sealed</a>
                    <a class="dropdown-item rounded bag-status-filter" data-s="sent_for_melting">🟡 Sent for Melting</a>
                    <a class="dropdown-item rounded bag-status-filter" data-s="melted">🔴 Melted</a>
                </div>
            </div>
            {{-- Metal Filter --}}
            <div class="dropdown">
                <a class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3"
                   data-bs-toggle="dropdown" style="height:34px;border-radius:8px;font-size:13px;">
                    <i class="feather-layers fs-13"></i> <span id="metalFilterLabel">All Metals</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:160px;border-radius:10px;">
                    <a class="dropdown-item rounded bag-metal-filter active-filter-metal" data-m="all">All Metals</a>
                    <a class="dropdown-item rounded bag-metal-filter" data-m="gold">🟡 Gold</a>
                    <a class="dropdown-item rounded bag-metal-filter" data-m="silver">⚪ Silver</a>
                    <a class="dropdown-item rounded bag-metal-filter" data-m="platinum">🔘 Platinum</a>
                    <a class="dropdown-item rounded bag-metal-filter" data-m="mixed">🔀 Mixed</a>
                </div>
            </div>
            <a href="{{ route('old-jewellery-bags.create') }}"
               class="btn btn-primary btn-sm d-flex align-items-center gap-1 px-3"
               style="height:34px;border-radius:8px;font-size:13px;white-space:nowrap;">
                <i class="feather-plus fs-13"></i> New Bag
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- Summary Cards --}}
    <div class="row mb-4">
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Bags</p>
                <h4 class="fw-bold mb-0">{{ $totalBags }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Open</p>
                <h4 class="fw-bold mb-0 text-success">{{ $openBags }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Sealed</p>
                <h4 class="fw-bold mb-0 text-primary">{{ $sealedBags }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Sent/Melted</p>
                <h4 class="fw-bold mb-0 text-warning">{{ $sentBags + $meltedBags }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Net Wt</p>
                <h4 class="fw-bold mb-0 text-warning" style="font-size:15px;">{{ number_format($totalWeight,3) }}g</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Unbagged Items</p>
                <h4 class="fw-bold mb-0 text-danger">{{ $unbaggedCount }}</h4>
                @if($unbaggedCount > 0)
                <a href="{{ route('old-jewellery-bags.create') }}" class="fs-11 text-primary">+ Create bag</a>
                @endif
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card stretch stretch-full">
        <div class="card-header d-flex align-items-center justify-content-between gap-3 py-3">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fs-12">Show</span>
                <select id="perPageSelect" class="form-select form-select-sm" style="width:70px;">
                    <option value="10">10</option><option value="25">25</option><option value="50">50</option>
                </select>
                <span class="text-muted fs-12">entries</span>
            </div>
            <div class="input-group" style="max-width:280px;">
                <span class="input-group-text"><i class="feather-search"></i></span>
                <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search bag no, description...">
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Bag No</th>
                            <th>Metal</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Gross Wt</th>
                            <th class="text-end">Value</th>
                            <th>Supplier</th>
                            <th>Challan No</th>
                            <th>Created</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="bagTableBody">
                        @forelse($bags as $i => $bag)
                        @php $sb = $bag->statusBadge; @endphp
                        <tr class="bag-row"
                            data-status="{{ $bag->status }}"
                            data-metal="{{ $bag->metal_type }}"
                            data-search="{{ strtolower($bag->bag_no . ' ' . $bag->description . ' ' . ($bag->supplier?->name ?? '') . ' ' . ($bag->challan_no ?? '')) }}">
                            <td class="text-muted fs-12">{{ $i + 1 }}</td>
                            <td>
                                <a href="{{ route('old-jewellery-bags.show', $bag) }}" class="fw-bold text-primary">
                                    {{ $bag->bag_no }}
                                </a>
                                @if($bag->description)
                                <div class="fs-11 text-muted text-truncate" style="max-width:160px">{{ $bag->description }}</div>
                                @endif
                            </td>
                            <td>
                                @php $mIcons = ['gold'=>'🟡','silver'=>'⚪','platinum'=>'🔘','mixed'=>'🔀']; @endphp
                                <span class="badge bg-soft-warning text-warning">
                                    {{ $mIcons[$bag->metal_type] ?? '' }} {{ ucfirst($bag->metal_type) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-soft-primary text-primary">{{ $bag->items_count ?? $bag->item_count }}</span>
                            </td>
                            <td class="text-end fw-bold text-success fs-12">{{ number_format($bag->total_gross_weight, 3) }}g</td>
                            <td class="text-end fw-semibold fs-12 text-primary">₹{{ number_format($bag->total_exchange_value, 0) }}</td>
                            <td class="fs-12">
                                @if($bag->supplier)
                                <span class="text-dark fw-semibold">{{ $bag->supplier->name }}</span>
                                @if($bag->sent_date)
                                <div class="fs-11 text-muted">{{ $bag->sent_date->format('d M Y') }}</div>
                                @endif
                                @else
                                <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="fs-12 text-muted">
                                @if($bag->challan_no)
                                <span class="badge bg-soft-info text-info">{{ $bag->challan_no }}</span>
                                @else —
                                @endif
                            </td>
                            <td class="fs-12 text-muted">{{ $bag->created_at->format('d M Y') }}</td>
                            <td class="text-center">
                                <span class="badge {{ $sb[0] }} {{ $sb[1] }}">{{ $sb[2] }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="hstack gap-1 justify-content-end">
                                    <a href="{{ route('old-jewellery-bags.show', $bag) }}"
                                       class="avatar-text avatar-md" title="View">
                                        <i class="feather feather-eye"></i>
                                    </a>
                                    @if($bag->status === 'open')
                                    <a href="javascript:void(0);"
                                       class="avatar-text avatar-md text-success"
                                       title="Seal Bag" onclick="openSealModal({{ $bag->id }}, '{{ $bag->bag_no }}')">
                                        <i class="feather feather-lock"></i>
                                    </a>
                                    @endif
                                    @if($bag->status === 'sealed')
                                    <a href="javascript:void(0);"
                                       class="avatar-text avatar-md text-warning"
                                       title="Reopen Bag" onclick="reopenBag({{ $bag->id }}, '{{ $bag->bag_no }}')">
                                        <i class="feather feather-unlock"></i>
                                    </a>
                                    <a href="javascript:void(0);"
                                       class="avatar-text avatar-md text-danger"
                                       title="Send for Melting"
                                       onclick="openAssignModal({{ $bag->id }}, '{{ $bag->bag_no }}', {{ $bag->total_gross_weight }}, {{ $bag->total_exchange_value }}, {{ $bag->item_count }})">
                                        <i class="feather feather-send"></i>
                                    </a>
                                    @endif
                                    @if(in_array($bag->status, ['sent_for_melting', 'melted']))
                                    <a href="{{ route('old-jewellery-bags.challan-pdf', $bag) }}"
                                       class="avatar-text avatar-md text-info"
                                       title="Download Challan" target="_blank">
                                        <i class="feather feather-file-text"></i>
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="11" class="text-center py-5 text-muted">
                            <i class="feather-package d-block mb-2" style="font-size:36px;opacity:.2"></i>
                            <span class="fs-14">No bags created yet</span>
                            <div class="mt-2"><a href="{{ route('old-jewellery-bags.create') }}" class="btn btn-primary btn-sm">Create First Bag</a></div>
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer d-flex align-items-center justify-content-between py-3">
            <div class="text-muted fs-12">
                Showing <span id="showFrom">1</span> to <span id="showTo">10</span>
                of <span id="totalRows">{{ $bags->count() }}</span> entries
            </div>
            <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
        </div>
    </div>
</div>



@endsection
{{-- Seal Modal --}}
<div class="modal fade" id="sealModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="feather-lock me-2 text-primary"></i>Seal Bag</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted fs-13 mb-3">You are sealing bag <strong id="sealBagNo"></strong>. Once sealed, no items can be added or removed.</p>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-12">Sealed By (Name)</label>
                    <input type="text" id="sealByName" class="form-control" placeholder="Staff name...">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-12">Notes</label>
                    <textarea id="sealNotes" class="form-control" rows="2" placeholder="Any seal notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary fw-semibold" onclick="confirmSeal()">
                    <i class="feather-lock me-1"></i> Seal Bag
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Assign Supplier / Send for Melting Modal --}}
<div class="modal fade" id="assignSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1a3558,#25527e);color:#fff;border-radius:12px 12px 0 0;">
                <h5 class="modal-title fw-bold">
                    <i class="feather-send me-2 text-warning"></i>
                    Send Bag for Melting
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">

                {{-- Bag Summary Banner --}}
                <div class="rounded-3 p-3 mb-4" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="fs-11 text-muted text-uppercase fw-semibold">Bag No</div>
                            <div class="fw-bold text-dark" id="asBagNo">—</div>
                        </div>
                        <div class="col-4">
                            <div class="fs-11 text-muted text-uppercase fw-semibold">Total Items</div>
                            <div class="fw-bold text-primary" id="asItems">—</div>
                        </div>
                        <div class="col-4">
                            <div class="fs-11 text-muted text-uppercase fw-semibold">Gross Weight</div>
                            <div class="fw-bold text-success" id="asGross">—</div>
                        </div>
                    </div>
                    <hr class="my-2">
                    <div class="text-center">
                        <div class="fs-11 text-muted text-uppercase fw-semibold">Exchange Value</div>
                        <div class="fw-bold text-warning fs-18" id="asValue">—</div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-12">Select Supplier (Melting Vendor) <span class="text-danger">*</span></label>
                        <select id="asSupplier" class="form-select">
                            <option value="">— Choose Supplier —</option>
                            @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}"
                                    data-phone="{{ $sup->phone }}"
                                    data-gstin="{{ $sup->gstin ?? '' }}"
                                    data-address="{{ trim(($sup->address ?? '') . ', ' . ($sup->city ?? '') . ', ' . ($sup->state ?? '')) }}">
                                {{ $sup->name }}
                                @if($sup->code) ({{ $sup->code }}) @endif
                            </option>
                            @endforeach
                        </select>
                        {{-- Supplier quick-info --}}
                        <div id="supplierInfo" class="mt-2 d-none rounded-2 p-2 fs-12 text-muted" style="background:#f8fafc;border:1px solid #e2e8f0;">
                            <span id="supPhone"></span> &nbsp;·&nbsp; <span id="supGstin"></span><br>
                            <span id="supAddress"></span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-12">Sent By (Name)</label>
                        <input type="text" id="asSentBy" class="form-control" placeholder="Staff name...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-12">Expected Purity (%)</label>
                        <input type="number" id="asExpectedPurity" class="form-control" placeholder="e.g. 97.5" min="0" max="100" step="0.01">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-12">Melting Notes</label>
                        <textarea id="asMeltingNotes" class="form-control" rows="2" placeholder="Any special instructions or notes..."></textarea>
                    </div>
                </div>

                <div class="alert alert-warning mt-3 fs-12 mb-0">
                    <i class="feather-alert-triangle me-2"></i>
                    After saving, a <strong>Delivery Challan</strong> will be generated automatically. The bag status will change to <strong>Sent for Melting</strong>.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning fw-semibold" onclick="confirmAssignSupplier()">
                    <i class="feather-send me-1"></i> Send for Melting & Generate Challan
                </button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(130%);transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.t-ok{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.t-err{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.active-filter{background:#eff6ff;color:#1d4ed8;font-weight:600;}
.active-filter-metal{background:#eff6ff;color:#1d4ed8;font-weight:600;}
</style>
@endpush

@push('scripts')
<script>
var currentPage = 1, filterStatus = 'all', filterMetal = 'all';

function doFilter() {
    var search  = document.getElementById('searchInput').value.toLowerCase().trim();
    var perPage = parseInt(document.getElementById('perPageSelect').value);
    var allRows = Array.from(document.querySelectorAll('.bag-row'));
    var filtered = allRows.filter(function(row) {
        return (filterStatus === 'all' || row.dataset.status === filterStatus)
            && (filterMetal  === 'all' || row.dataset.metal  === filterMetal)
            && (!search || (row.dataset.search || '').includes(search));
    });
    allRows.forEach(function(r){ r.style.display = 'none'; });
    var total = filtered.length, totalPages = Math.max(1, Math.ceil(total / perPage));
    if (currentPage > totalPages) currentPage = 1;
    var start = (currentPage - 1) * perPage, end = Math.min(start + perPage, total);
    filtered.slice(start, end).forEach(function(r){ r.style.display = ''; });
    document.getElementById('showFrom').textContent  = total ? start + 1 : 0;
    document.getElementById('showTo').textContent    = end;
    document.getElementById('totalRows').textContent = total;
    renderPages(totalPages);
}
function renderPages(total) {
    var ul = document.getElementById('paginationLinks'); ul.innerHTML = '';
    function li(html, dis, act, cb) {
        var el = document.createElement('li');
        el.className = 'page-item'+(dis?' disabled':'')+(act?' active':'');
        el.innerHTML = '<a class="page-link" href="#">'+html+'</a>';
        if (!dis && cb) el.querySelector('a').addEventListener('click', function(e){e.preventDefault();cb();});
        return el;
    }
    ul.appendChild(li('«', currentPage===1,false,function(){currentPage--;doFilter();}));
    for(var i=1;i<=total;i++){(function(pg){ul.appendChild(li(pg,false,pg===currentPage,function(){currentPage=pg;doFilter();}));})(i);}
    ul.appendChild(li('»', currentPage===total,false,function(){currentPage++;doFilter();}));
}
document.querySelectorAll('.bag-status-filter').forEach(function(el){
    el.addEventListener('click', function(){
        document.querySelectorAll('.bag-status-filter').forEach(function(x){x.classList.remove('active-filter');});
        this.classList.add('active-filter');
        filterStatus = this.dataset.s;
        document.getElementById('statusFilterLabel').textContent = this.textContent.trim();
        currentPage=1; doFilter();
    });
});
document.querySelectorAll('.bag-metal-filter').forEach(function(el){
    el.addEventListener('click', function(){
        document.querySelectorAll('.bag-metal-filter').forEach(function(x){x.classList.remove('active-filter-metal');});
        this.classList.add('active-filter-metal');
        filterMetal = this.dataset.m;
        document.getElementById('metalFilterLabel').textContent = this.textContent.trim();
        currentPage=1; doFilter();
    });
});
document.getElementById('searchInput').addEventListener('input', function(){currentPage=1;doFilter();});
document.getElementById('perPageSelect').addEventListener('change', function(){currentPage=1;doFilter();});

// ── Seal Modal ─────────────────────────────────────────────────────────────
var sealBagId = null;
function openSealModal(id, no) {
    sealBagId = id;
    document.getElementById('sealBagNo').textContent = no;
    document.getElementById('sealByName').value = '';
    document.getElementById('sealNotes').value  = '';
    new bootstrap.Modal(document.getElementById('sealModal')).show();
}
function confirmSeal() {
    if (!sealBagId) return;
    fetch('/old-jewellery-bags/' + sealBagId + '/seal', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body: JSON.stringify({sealed_by_name: document.getElementById('sealByName').value, seal_notes: document.getElementById('sealNotes').value})
    }).then(r=>r.json()).then(function(d){
        if(d.status==='success'){showToast(d.message,'ok');setTimeout(()=>location.reload(),1500);}
        else showToast(d.message,'err');
    });
}
function reopenBag(id, no) {
    if (!confirm('Reopen bag ' + no + '?')) return;
    fetch('/old-jewellery-bags/' + id + '/reopen', {
        method:'POST', headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'}
    }).then(r=>r.json()).then(function(d){
        if(d.status==='success'){showToast(d.message,'ok');setTimeout(()=>location.reload(),1500);}
        else showToast(d.message,'err');
    });
}

// ── Assign Supplier Modal ──────────────────────────────────────────────────
var assignBagId = null;
function openAssignModal(id, no, gross, value, items) {
    assignBagId = id;
    document.getElementById('asBagNo').textContent  = no;
    document.getElementById('asItems').textContent  = items + ' items';
    document.getElementById('asGross').textContent  = parseFloat(gross).toFixed(3) + 'g';
    document.getElementById('asValue').textContent  = '₹' + parseFloat(value).toLocaleString('en-IN', {minimumFractionDigits:2});
    document.getElementById('asSupplier').value = '';
    document.getElementById('asSentBy').value = '';
    document.getElementById('asExpectedPurity').value = '';
    document.getElementById('asMeltingNotes').value = '';
    document.getElementById('supplierInfo').classList.add('d-none');
    new bootstrap.Modal(document.getElementById('assignSupplierModal')).show();
}

document.getElementById('asSupplier').addEventListener('change', function() {
    var opt = this.options[this.selectedIndex];
    if (!opt || !opt.value) { document.getElementById('supplierInfo').classList.add('d-none'); return; }
    document.getElementById('supPhone').textContent   = opt.dataset.phone   || '';
    document.getElementById('supGstin').textContent   = opt.dataset.gstin   ? 'GSTIN: ' + opt.dataset.gstin : '';
    document.getElementById('supAddress').textContent = opt.dataset.address || '';
    document.getElementById('supplierInfo').classList.remove('d-none');
});

function confirmAssignSupplier() {
    var supplierId = document.getElementById('asSupplier').value;
    if (!supplierId) { showToast('Please select a supplier!', 'err'); return; }

    fetch('/old-jewellery-bags/' + assignBagId + '/assign-supplier', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body: JSON.stringify({
            supplier_id:     supplierId,
            sent_by_name:    document.getElementById('asSentBy').value,
            expected_purity: document.getElementById('asExpectedPurity').value,
            melting_notes:   document.getElementById('asMeltingNotes').value,
        })
    }).then(r=>r.json()).then(function(d){
        if (d.status === 'success') {
            showToast(d.message + ' Redirecting...', 'ok');
            bootstrap.Modal.getInstance(document.getElementById('assignSupplierModal')).hide();
            setTimeout(function(){ window.location.href = d.redirect; }, 1600);
        } else {
            showToast(d.message, 'err');
        }
    }).catch(function(){ showToast('Network error. Try again.', 'err'); });
}

// ── Toast ──────────────────────────────────────────────────────────────────
var toastT = null;
function showToast(msg, type) {
    var el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = msg;
    document.getElementById('toastIcon').textContent    = type==='ok'?'✅':'❌';
    el.className = 'ajax-toast '+(type==='ok'?'t-ok':'t-err'); el.classList.add('show');
    clearTimeout(toastT); toastT = setTimeout(()=>el.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

document.addEventListener('DOMContentLoaded', doFilter);
</script>
@endpush