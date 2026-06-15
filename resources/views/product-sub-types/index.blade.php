{{-- resources/views/product-sub-types/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Product Sub Types')

@section('content')

{{-- Toast --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- Page Header --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Product Sub Types</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Product Sub Types</li>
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
                        <span class="wd-7 ht-7 bg-secondary rounded-circle d-inline-block me-3"></span> All
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="active">
                        <span class="wd-7 ht-7 bg-success rounded-circle d-inline-block me-3"></span> Active
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="inactive">
                        <span class="wd-7 ht-7 bg-danger rounded-circle d-inline-block me-3"></span> Inactive
                    </a>
                    <div class="dropdown-divider"></div>
                    <p class="dropdown-header fs-11 text-muted text-uppercase fw-semibold mb-1">Product Type</p>
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="all">All Types</a>
                    @foreach($productTypes as $pt)
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="{{ $pt->id }}">{{ $pt->type_name }}</a>
                    @endforeach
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

            {{-- Add Button → opens offcanvas --}}
            @can('create product-sub-types')
            <button type="button" class="btn btn-primary" onclick="openCreateCanvas()">
                <i class="feather-plus me-2"></i> Add Sub Type
            </button>
            @endcan

        </div>
    </div>
</div>

{{-- Main Table --}}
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
                        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search sub types...">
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
                                    <th>Sub Type Name</th>
                                    <th>Sub Type Code</th>
                                    <th>Product Type</th>
                                    <th>Description</th>
                                    <th>Sort Order</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="subTypeTableBody">
                                @forelse($subTypes as $i => $sub)
                                <tr class="sub-row"
                                    id="sub-row-{{ $sub->id }}"
                                    data-status="{{ $sub->status }}"
                                    data-type="{{ $sub->type_id }}">
                                    <td>
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input checkbox" id="check_{{ $sub->id }}">
                                            <label class="custom-control-label" for="check_{{ $sub->id }}"></label>
                                        </div>
                                    </td>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>
                                    <td>
                                        <a href="{{ route('product-sub-types.show', $sub) }}" class="hstack gap-3">
                                            <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
                                                 style="width:36px;height:36px;border-radius:10px;font-size:15px;flex-shrink:0;
                                                        background:{{ match($sub->productType?->category?->metal_type ?? 'other') {
                                                            'gold'     => '#f59e0b',
                                                            'silver'   => '#6b7280',
                                                            'diamond'  => '#06b6d4',
                                                            'platinum' => '#8b5cf6',
                                                            default    => '#10b981'
                                                        } }};">
                                                {{ strtoupper(substr($sub->sub_type_name, 0, 1)) }}
                                            </div>
                                            <span class="fw-semibold">{{ $sub->sub_type_name }}</span>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-dark text-dark fw-semibold">{{ strtoupper($sub->sub_type_code) }}</span>
                                    </td>
                                    <td>
                                        @if($sub->productType)
                                            <span class="badge bg-soft-primary text-primary">{{ $sub->productType->type_name }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-muted fs-12">
                                        {{ $sub->description ? Str::limit($sub->description, 50) : '—' }}
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-secondary text-secondary">{{ $sub->sort_order }}</span>
                                    </td>
                                    <td>
                                        <a href="javascript:void(0);" onclick="toggleStatus({{ $sub->id }}, this)" title="Click to toggle">
                                            @if($sub->status === 'active')
                                                <span class="badge bg-soft-success text-success status-badge">Active</span>
                                            @else
                                                <span class="badge bg-soft-danger text-danger status-badge">Inactive</span>
                                            @endif
                                        </a>
                                    </td>
                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="{{ route('product-sub-types.show', $sub) }}" class="avatar-text avatar-md" title="View">
                                                <i class="feather feather-eye"></i>
                                            </a>
                                            @can('edit product-sub-types')
                                            <a href="javascript:void(0);" class="avatar-text avatar-md" title="Edit"
                                               onclick="openEditCanvas({{ $sub->id }})">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            @endcan
                                            @can('delete product-sub-types')
                                            <a href="javascript:void(0);" class="avatar-text avatar-md text-danger"
                                               onclick="deleteSubType({{ $sub->id }})" title="Delete">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="feather-layers fs-30 d-block mb-2"></i>
                                        No product sub types found.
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
                        of <span id="totalRows">{{ $subTypes->count() }}</span> entries
                    </div>
                    <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     OFFCANVAS — RIGHT SIDE (Create + Edit share same panel)
════════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="subTypeOffcanvas" style="width:440px;"
     data-bs-backdrop="true" data-bs-scroll="false">

    <div class="offcanvas-header border-bottom py-3">
        <h6 class="offcanvas-title fw-bold" id="offcanvasTitle">Add Product Sub Type</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body">

        <form id="subTypeForm" novalidate>
            <input type="hidden" id="formMode" value="create">
            <input type="hidden" id="editId"   value="">

            {{-- Sub Type Name --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Sub Type Name <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-layers"></i></div>
                    <input type="text" id="sub_type_name" class="form-control"
                           placeholder="e.g. Solitaire Ring">
                </div>
                <div class="field-error" id="sub_type_nameError"></div>
            </div>

            {{-- Sub Type Code --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Sub Type Code <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-hash"></i></div>
                    <input type="text" id="sub_type_code" class="form-control"
                           placeholder="e.g. SOL-RNG">
                </div>
                <div class="field-error" id="sub_type_codeError"></div>
            </div>

            {{-- Product Type --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Product Type <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-copy"></i></div>
                    <select id="type_id" class="form-control">
                        <option value="">-- Select Product Type --</option>
                        @foreach($productTypes as $pt)
                            <option value="{{ $pt->id }}">{{ $pt->type_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field-error" id="type_idError"></div>
            </div>

            {{-- Sort Order --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">Sort Order</label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-sort-desc"></i></div>
                    <input type="number" id="sort_order" class="form-control"
                           placeholder="0" value="0" min="0">
                </div>
                <small class="text-muted fs-11">Lower number = shown first</small>
                <div class="field-error" id="sort_orderError"></div>
            </div>

            {{-- Status --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Status <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                    <select id="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="field-error" id="statusError"></div>
            </div>

            {{-- Description --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">Description</label>
                <textarea id="description" class="form-control" rows="3"
                          placeholder="Optional description..."></textarea>
                <div class="field-error" id="descriptionError"></div>
            </div>

            <hr>

            <div class="d-flex gap-2 justify-content-end">
                <button type="button" class="btn btn-light-brand" data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                    <i class="feather-plus me-2" id="btnIcon"></i>
                    <span id="btnText">Add Sub Type</span>
                </button>
            </div>

        </form>
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none}
.field-error.show{display:block}
.form-control.input-error{border-color:#ef4444!important}
</style>
@endpush

@push('scripts')
<script>
// ── Toast ─────────────────────────────────────────────────────────────────────
let toastTimer=null;
function showToast(m,t='success'){const el=document.getElementById('ajaxToast');document.getElementById('toastMessage').textContent=m;document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';el.className='ajax-toast '+(t==='success'?'toast-success':'toast-error');el.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),4000);}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

// ── Field errors ──────────────────────────────────────────────────────────────
function clearErrors(){document.querySelectorAll('.field-error').forEach(e=>{e.textContent='';e.classList.remove('show');});document.querySelectorAll('.form-control').forEach(e=>e.classList.remove('input-error'));}
function showFieldError(fId,eId,msg){document.getElementById(fId)?.classList.add('input-error');const e=document.getElementById(eId);if(e){e.textContent=msg;e.classList.add('show');}}

// ── Offcanvas helpers ─────────────────────────────────────────────────────────
const offcanvasEl = document.getElementById('subTypeOffcanvas');
const bsOffcanvas = new bootstrap.Offcanvas(offcanvasEl);

function resetForm(){
    clearErrors();
    ['sub_type_name','sub_type_code','description'].forEach(id=>document.getElementById(id).value='');
    document.getElementById('type_id').value='';
    document.getElementById('sort_order').value='0';
    document.getElementById('status').value='active';
    document.getElementById('editId').value='';
    setBtnState('create');
}

function setBtnState(mode){
    document.getElementById('formMode').value=mode;
    document.getElementById('offcanvasTitle').textContent=mode==='create'?'Add Product Sub Type':'Edit Product Sub Type';
    document.getElementById('btnText').textContent=mode==='create'?'Add Sub Type':'Update Sub Type';
    document.getElementById('btnIcon').className=mode==='create'?'feather-plus me-2':'feather-save me-2';
}

function openCreateCanvas(){resetForm();bsOffcanvas.show();}

function openEditCanvas(id){
    resetForm();
    setBtnState('edit');
    document.getElementById('editId').value=id;

    fetch(`/product-sub-types/${id}/edit`,{headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf()}})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){
            const s=data.subType;
            document.getElementById('sub_type_name').value=s.sub_type_name;
            document.getElementById('sub_type_code').value=s.sub_type_code;
            document.getElementById('type_id').value=s.type_id;
            document.getElementById('sort_order').value=s.sort_order;
            document.getElementById('status').value=s.status;
            document.getElementById('description').value=s.description??'';
            bsOffcanvas.show();
        }
    }).catch(()=>showToast('Failed to load data.','error'));
}

// ── CSRF ──────────────────────────────────────────────────────────────────────
function csrf(){return document.querySelector('meta[name="csrf-token"]').content;}

// ── Form Submit ───────────────────────────────────────────────────────────────
document.getElementById('subTypeForm').addEventListener('submit',function(e){
    e.preventDefault();
    clearErrors();

    const mode=document.getElementById('formMode').value;
    const editId=document.getElementById('editId').value;
    const btn=document.getElementById('submitBtn');
    const spinner=document.getElementById('btnSpinner');
    const btnText=document.getElementById('btnText');
    const btnIcon=document.getElementById('btnIcon');

    btn.disabled=true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent='Saving...';

    const payload={
        type_id:       document.getElementById('type_id').value,
        sub_type_name: document.getElementById('sub_type_name').value.trim(),
        sub_type_code: document.getElementById('sub_type_code').value.trim(),
        sort_order:    document.getElementById('sort_order').value,
        status:        document.getElementById('status').value,
        description:   document.getElementById('description').value.trim(),
    };

    const url   = mode==='create'? '/product-sub-types' : `/product-sub-types/${editId}`;
    const method= mode==='create'? 'POST' : 'PUT';

    fetch(url,{method,headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf()},body:JSON.stringify(payload)})
    .then(r=>r.json().then(d=>({status:r.status,data:d})))
    .then(({status,data})=>{
        btn.disabled=false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent=mode==='create'?'Add Sub Type':'Update Sub Type';

        if(data.status==='success'){
            bsOffcanvas.hide();
            showToast(data.message,'success');
            if(mode==='create') addRowToTable(data.subType);
            else                updateRowInTable(data.subType);
            filterAndPaginate();
        }else if(data.errors){
            Object.keys(data.errors).forEach(f=>showFieldError(f,f+'Error',data.errors[f][0]));
            showToast('Please fix the errors below.','error');
        }else{
            showToast(data.message||'Something went wrong!','error');
        }
    }).catch(()=>{
        btn.disabled=false;spinner.classList.add('d-none');btnIcon.classList.remove('d-none');
        btnText.textContent=mode==='create'?'Add Sub Type':'Update Sub Type';
        showToast('Something went wrong.','error');
    });
});

// ── DOM row helpers ───────────────────────────────────────────────────────────
function avatarColor(metalType){return{gold:'#f59e0b',silver:'#6b7280',diamond:'#06b6d4',platinum:'#8b5cf6'}[metalType]||'#10b981';}

function buildRow(s,index){
    const statusBadge=s.status==='active'
        ?`<span class="badge bg-soft-success text-success status-badge">Active</span>`
        :`<span class="badge bg-soft-danger text-danger status-badge">Inactive</span>`;
    const typeBadge=s.product_type
        ?`<span class="badge bg-soft-primary text-primary">${s.product_type.type_name}</span>`
        :`<span class="text-muted">—</span>`;
    const desc=s.description?s.description.substring(0,50):('—');

    return `
    <tr class="sub-row" id="sub-row-${s.id}" data-status="${s.status}" data-type="${s.type_id}">
        <td><div class="custom-control custom-checkbox ms-1">
            <input type="checkbox" class="custom-control-input checkbox" id="check_${s.id}">
            <label class="custom-control-label" for="check_${s.id}"></label>
        </div></td>
        <td class="text-muted fs-12">${index}</td>
        <td>
            <a href="/product-sub-types/${s.id}" class="hstack gap-3">
                <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
                     style="width:36px;height:36px;border-radius:10px;font-size:15px;flex-shrink:0;background:${avatarColor(s.product_type?.category?.metal_type)};">
                    ${s.sub_type_name.charAt(0).toUpperCase()}
                </div>
                <span class="fw-semibold">${s.sub_type_name}</span>
            </a>
        </td>
        <td><span class="badge bg-soft-dark text-dark fw-semibold">${s.sub_type_code.toUpperCase()}</span></td>
        <td>${typeBadge}</td>
        <td class="text-muted fs-12">${desc}</td>
        <td><span class="badge bg-soft-secondary text-secondary">${s.sort_order}</span></td>
        <td><a href="javascript:void(0);" onclick="toggleStatus(${s.id},this)" title="Click to toggle">${statusBadge}</a></td>
        <td>
            <div class="hstack gap-2 justify-content-end">
                <a href="/product-sub-types/${s.id}" class="avatar-text avatar-md" title="View"><i class="feather feather-eye"></i></a>
                <a href="javascript:void(0);" class="avatar-text avatar-md" title="Edit" onclick="openEditCanvas(${s.id})"><i class="feather feather-edit-3"></i></a>
                <a href="javascript:void(0);" class="avatar-text avatar-md text-danger" onclick="deleteSubType(${s.id})" title="Delete"><i class="feather feather-trash-2"></i></a>
            </div>
        </td>
    </tr>`;
}

function addRowToTable(s){
    const nd=document.getElementById('noDataRow');if(nd)nd.remove();
    const tbody=document.getElementById('subTypeTableBody');
    const rowCount=tbody.querySelectorAll('.sub-row').length;
    tbody.insertAdjacentHTML('beforeend',buildRow(s,rowCount+1));
}

function updateRowInTable(s){
    const row=document.getElementById(`sub-row-${s.id}`);
    if(!row)return;
    const index=row.querySelector('td:nth-child(2)').textContent;
    row.outerHTML=buildRow(s,index);
}

// ── Delete ────────────────────────────────────────────────────────────────────
function deleteSubType(id){
    if(!confirm('Are you sure you want to delete this product sub type?'))return;
    fetch(`/product-sub-types/${id}`,{method:'DELETE',headers:{'X-CSRF-TOKEN':csrf(),'Accept':'application/json'}})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){document.getElementById(`sub-row-${id}`)?.remove();showToast(data.message,'success');filterAndPaginate();}
        else showToast(data.message,'error');
    }).catch(()=>showToast('Something went wrong!','error'));
}

// ── Toggle Status ─────────────────────────────────────────────────────────────
function toggleStatus(id,el){
    fetch(`/product-sub-types/${id}/toggle-status`,{method:'PATCH',headers:{'X-CSRF-TOKEN':csrf(),'Accept':'application/json'}})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){
            const badge=el.querySelector('.status-badge');
            const row=document.getElementById(`sub-row-${id}`);
            if(data.new_status==='active'){badge.className='badge bg-soft-success text-success status-badge';badge.textContent='Active';row.dataset.status='active';}
            else{badge.className='badge bg-soft-danger text-danger status-badge';badge.textContent='Inactive';row.dataset.status='inactive';}
            showToast(data.message,'success');
        }
    }).catch(()=>showToast('Something went wrong!','error'));
}

// ── Check All ─────────────────────────────────────────────────────────────────
document.getElementById('checkAll').addEventListener('change',function(){document.querySelectorAll('.checkbox').forEach(cb=>cb.checked=this.checked);});

// ── Filter & Paginate ─────────────────────────────────────────────────────────
let currentPage=1,activeStatus='all',activeType='all';
function getAllRows(){return Array.from(document.querySelectorAll('.sub-row'));}
function filterAndPaginate(){
    const search=document.getElementById('searchInput').value.toLowerCase();
    const perPage=parseInt(document.getElementById('perPageSelect').value);
    const allRows=getAllRows();
    const filtered=allRows.filter(row=>{
        const matchSearch=!search||row.textContent.toLowerCase().includes(search);
        const matchStatus=activeStatus==='all'||row.dataset.status===activeStatus;
        const matchType=activeType==='all'||row.dataset.type===activeType;
        return matchSearch&&matchStatus&&matchType;
    });
    allRows.forEach(row=>row.style.display='none');
    const total=filtered.length,totalPages=Math.ceil(total/perPage)||1;
    if(currentPage>totalPages)currentPage=1;
    const start=(currentPage-1)*perPage,end=Math.min(start+perPage,total);
    filtered.forEach((row,i)=>row.style.display=(i>=start&&i<end)?'':'none');
    const nd=document.getElementById('noDataRow');if(nd)nd.style.display=total===0?'':'none';
    document.getElementById('showFrom').textContent=total===0?0:start+1;
    document.getElementById('showTo').textContent=end;
    document.getElementById('totalRows').textContent=total;
    renderPagination(totalPages);
}
function renderPagination(totalPages){
    const ul=document.getElementById('paginationLinks');ul.innerHTML='';
    const prev=document.createElement('li');prev.className=`page-item ${currentPage===1?'disabled':''}`;prev.innerHTML=`<a class="page-link" href="javascript:void(0);">«</a>`;prev.addEventListener('click',()=>{if(currentPage>1){currentPage--;filterAndPaginate();}});ul.appendChild(prev);
    for(let i=1;i<=totalPages;i++){const li=document.createElement('li');li.className=`page-item ${i===currentPage?'active':''}`;li.innerHTML=`<a class="page-link" href="javascript:void(0);">${i}</a>`;li.addEventListener('click',()=>{currentPage=i;filterAndPaginate();});ul.appendChild(li);}
    const next=document.createElement('li');next.className=`page-item ${currentPage===totalPages?'disabled':''}`;next.innerHTML=`<a class="page-link" href="javascript:void(0);">»</a>`;next.addEventListener('click',()=>{if(currentPage<totalPages){currentPage++;filterAndPaginate();}});ul.appendChild(next);
}
document.getElementById('searchInput').addEventListener('input',()=>{currentPage=1;filterAndPaginate();});
document.getElementById('perPageSelect').addEventListener('change',()=>{currentPage=1;filterAndPaginate();});
document.querySelectorAll('.filter-status').forEach(el=>el.addEventListener('click',function(){activeStatus=this.dataset.status;currentPage=1;filterAndPaginate();}));
document.querySelectorAll('.filter-type').forEach(el=>el.addEventListener('click',function(){activeType=this.dataset.type;currentPage=1;filterAndPaginate();}));

// ── Export CSV ────────────────────────────────────────────────────────────────
function exportCSV(){
    const rows=getAllRows().filter(r=>r.style.display!=='none');
    let csv='Sub Type Name,Sub Type Code,Product Type,Description,Sort Order,Status\n';
    rows.forEach(row=>{const cells=row.querySelectorAll('td');csv+=[cells[2]?.textContent.trim(),cells[3]?.textContent.trim(),cells[4]?.textContent.trim(),cells[5]?.textContent.trim(),cells[6]?.textContent.trim(),cells[7]?.textContent.trim()].map(v=>`"${v}"`).join(',')+'\n';});
    const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='product-sub-types.csv';a.click();
}

document.addEventListener('DOMContentLoaded',()=>filterAndPaginate());
</script>
@endpush