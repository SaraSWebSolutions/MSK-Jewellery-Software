{{-- resources/views/units/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Units')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Units</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Units</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            {{-- Filter --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end" style="min-width:180px;">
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
                    <p class="dropdown-header fs-11 text-muted text-uppercase fw-semibold mb-1">Unit Type</p>
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="all">All Types</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="weight">Weight</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="count">Count / Piece</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="length">Length</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="carat">Carat</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="other">Other</a>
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

            @can('create units')
            <a href="{{ route('units.create') }}" class="btn btn-primary">
                <i class="feather-plus me-2"></i> Add Unit
            </a>
            @endcan
        </div>
    </div>
</div>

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
                        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search units...">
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
                                    <th>Unit Name</th>
                                    <th>Unit Code</th>
                                    <th>Unit Type</th>
                                    <th>Description</th>
                                    <th>Sort Order</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="unitTableBody">
                                @forelse($units as $i => $unit)
                                <tr class="unit-row"
                                    id="unit-row-{{ $unit->id }}"
                                    data-status="{{ $unit->status }}"
                                    data-type="{{ $unit->unit_type }}">
                                    <td>
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input checkbox" id="check_{{ $unit->id }}">
                                            <label class="custom-control-label" for="check_{{ $unit->id }}"></label>
                                        </div>
                                    </td>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>
                                    <td>
                                        <a href="{{ route('units.show', $unit) }}" class="hstack gap-3">
                                            <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
                                                 style="width:36px;height:36px;border-radius:10px;font-size:15px;flex-shrink:0;
                                                        background:{{ match($unit->unit_type) {
                                                            'weight' => '#f59e0b',
                                                            'count'  => '#10b981',
                                                            'length' => '#3b82f6',
                                                            'volume' => '#06b6d4',
                                                            'carat'  => '#8b5cf6',
                                                            default  => '#6b7280'
                                                        } }};">
                                                {{ strtoupper(substr($unit->unit_name, 0, 1)) }}
                                            </div>
                                            <span class="fw-semibold">{{ $unit->unit_name }}</span>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-dark text-dark fw-semibold">{{ strtoupper($unit->unit_code) }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $typeColors = [
                                                'weight' => ['bg-soft-warning','text-warning'],
                                                'count'  => ['bg-soft-success','text-success'],
                                                'length' => ['bg-soft-primary','text-primary'],
                                                'volume' => ['bg-soft-info','text-info'],
                                                'carat'  => ['bg-soft-primary','text-primary'],
                                                'other'  => ['bg-soft-secondary','text-secondary'],
                                            ];
                                            $tc = $typeColors[$unit->unit_type] ?? ['bg-soft-secondary','text-secondary'];
                                        @endphp
                                        <span class="badge {{ $tc[0] }} {{ $tc[1] }}">{{ $unit->unit_type_label }}</span>
                                    </td>
                                    <td class="text-muted fs-12">
                                        {{ $unit->description ? Str::limit($unit->description, 50) : '—' }}
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-secondary text-secondary">{{ $unit->sort_order }}</span>
                                    </td>
                                    <td>
                                        <a href="javascript:void(0);" onclick="toggleStatus({{ $unit->id }}, this)" title="Click to toggle">
                                            @if($unit->status === 'active')
                                                <span class="badge bg-soft-success text-success status-badge">Active</span>
                                            @else
                                                <span class="badge bg-soft-danger text-danger status-badge">Inactive</span>
                                            @endif
                                        </a>
                                    </td>
                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="{{ route('units.show', $unit) }}" class="avatar-text avatar-md" title="View">
                                                <i class="feather feather-eye"></i>
                                            </a>
                                            @can('edit units')
                                            <a href="{{ route('units.edit', $unit) }}" class="avatar-text avatar-md" title="Edit">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            @endcan
                                            @can('delete units')
                                            <a href="javascript:void(0);" class="avatar-text avatar-md text-danger"
                                               onclick="deleteUnit({{ $unit->id }})" title="Delete">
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
                                        No units found.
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
                        of <span id="totalRows">{{ $units->count() }}</span> entries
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
.ajax-toast { position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,0.15);transform:translateX(120%);transition:transform 0.4s cubic-bezier(0.34,1.56,0.64,1); }
.ajax-toast.show { transform:translateX(0); }
.ajax-toast.toast-success { background:#d1fae5;border-left:4px solid #10b981;color:#065f46; }
.ajax-toast.toast-error   { background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b; }
.ajax-toast .toast-close  { margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6; }
</style>
@endpush

@push('scripts')
<script>
let toastTimer=null;
function showToast(m,t='success'){const el=document.getElementById('ajaxToast');document.getElementById('toastMessage').textContent=m;document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';el.className='ajax-toast '+(t==='success'?'toast-success':'toast-error');el.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),4000);}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

function deleteUnit(id){
    if(!confirm('Are you sure you want to delete this unit?'))return;
    fetch(`/units/${id}`,{method:'DELETE',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'}})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){document.getElementById(`unit-row-${id}`)?.remove();showToast(data.message,'success');filterAndPaginate();}
        else showToast(data.message,'error');
    }).catch(()=>showToast('Something went wrong!','error'));
}

function toggleStatus(id,el){
    fetch(`/units/${id}/toggle-status`,{method:'PATCH',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'}})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){
            const badge=el.querySelector('.status-badge');
            const row=document.getElementById(`unit-row-${id}`);
            if(data.new_status==='active'){badge.className='badge bg-soft-success text-success status-badge';badge.textContent='Active';row.dataset.status='active';}
            else{badge.className='badge bg-soft-danger text-danger status-badge';badge.textContent='Inactive';row.dataset.status='inactive';}
            showToast(data.message,'success');
        }
    }).catch(()=>showToast('Something went wrong!','error'));
}

document.getElementById('checkAll').addEventListener('change',function(){document.querySelectorAll('.checkbox').forEach(cb=>cb.checked=this.checked);});

let currentPage=1,activeStatus='all',activeType='all';
function getAllRows(){return Array.from(document.querySelectorAll('.unit-row'));}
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
function exportCSV(){
    const rows=getAllRows().filter(r=>r.style.display!=='none');
    let csv='Unit Name,Unit Code,Unit Type,Description,Sort Order,Status\n';
    rows.forEach(row=>{const cells=row.querySelectorAll('td');csv+=[cells[2]?.textContent.trim(),cells[3]?.textContent.trim(),cells[4]?.textContent.trim(),cells[5]?.textContent.trim(),cells[6]?.textContent.trim(),cells[7]?.textContent.trim()].map(v=>`"${v}"`).join(',')+'\n';});
    const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='units.csv';a.click();
}
document.addEventListener('DOMContentLoaded',()=>filterAndPaginate());
</script>
@endpush