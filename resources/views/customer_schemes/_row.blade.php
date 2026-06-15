{{-- resources/views/customer_schemes/_row.blade.php --}}
<tr class="enr-row"
    id="enr-row-{{ $enr->id }}"
    data-status="{{ $enr->status }}">

    <td class="text-muted fs-12">{{ $i + 1 }}</td>

    <td>
        <a href="{{ route('customer_schemes.show', $enr) }}" class="fw-semibold text-primary">
            {{ $enr->enrollment_no }}
        </a>
        <div class="fs-11 text-muted">{{ $enr->start_date->format('d M Y') }}</div>
    </td>

    <td>
        <div class="fw-semibold">{{ $enr->customer->name }}</div>
        <div class="fs-11 text-muted">{{ $enr->customer->code }} · {{ $enr->customer->phone }}</div>
    </td>

    <td>
        <div class="hstack gap-2">
            <div style="width:32px;height:32px;border-radius:8px;background:{{ $enr->scheme->type_color }};
                        display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:11px;flex-shrink:0;">
                {{ strtoupper(substr($enr->scheme->scheme_name,0,2)) }}
            </div>
            <div>
                <div class="fw-semibold" style="font-size:13px;">{{ $enr->scheme->scheme_name }}</div>
                <div class="fs-11 text-muted">{{ $enr->scheme->scheme_type_label }}</div>
            </div>
        </div>
    </td>

    <td>
        <span class="fw-semibold">₹{{ number_format($enr->installment_amount, 2) }}</span>
        <div class="fs-11 text-muted">{{ ucfirst($enr->payment_mode) }}</div>
    </td>

    <td style="min-width:160px;">
        <div style="display:flex;align-items:center;gap:8px;">
            <div style="flex:1;height:6px;background:#e5e7eb;border-radius:4px;overflow:hidden;">
                <div style="height:100%;width:{{ $enr->progress_percent }}%;border-radius:4px;transition:width .3s;
                    background:{{ $enr->status==='completed'?'#10b981':($enr->is_overdue?'#ef4444':'#7c3aed') }};"></div>
            </div>
            <span class="fs-11 text-muted">{{ $enr->total_paid_count }}/{{ $enr->total_months }}</span>
        </div>
        <div class="fs-11 text-muted mt-1">₹{{ number_format($enr->total_paid_amount, 0) }} paid</div>
    </td>

    <td>
        @if($enr->accumulation_mode === 'none')
            <span class="text-muted fs-12">—</span>
        @else
            @if($enr->accumulates_gold)
            <div class="fs-11">🪙 {{ number_format($enr->gold_accumulated_gm, 4) }} gm</div>
            @endif
            @if($enr->accumulates_cash)
            <div class="fs-11">💰 ₹{{ number_format($enr->cash_accumulated, 2) }}</div>
            @endif
        @endif
    </td>

    <td>
        @if($enr->status === 'active')
            @if($enr->is_overdue)
            <span class="badge bg-soft-danger text-danger">
                <i class="feather-alert-circle me-1"></i>Overdue
            </span>
            <div class="fs-11 text-muted">{{ $enr->next_due_date?->format('d M Y') }}</div>
            @else
            <span class="fw-semibold fs-12">{{ $enr->next_due_date?->format('d M Y') ?? '—' }}</span>
            @endif
        @else
            <span class="text-muted fs-12">—</span>
        @endif
    </td>

    <td>
        <span class="badge {{ $enr->status_badge_class }}">{{ $enr->status_label }}</span>
    </td>

    <td>
        <div class="hstack gap-1 justify-content-end">
            <a href="{{ route('customer_schemes.show', $enr) }}" class="avatar-text avatar-md" title="View Details">
                <i class="feather feather-eye"></i>
            </a>
            {{-- @if($enr->status === 'active')
            <a href="{{ route('customer_schemes.show', $enr) }}" class="avatar-text avatar-md text-success" title="Record Payment">
                <i class="feather feather-dollar-sign"></i>
            </a>
            @endif --}}
            @if(in_array($enr->status, ['completed','closed_early']))
            <a href="{{ route('customer_schemes.receipt', $enr) }}" target="_blank"
               class="avatar-text avatar-md text-primary" title="Print Receipt">
                <i class="feather feather-printer"></i>
            </a>
            @endif
            @if($enr->total_paid_count === 0)
            <button class="avatar-text avatar-md text-danger" onclick="deleteEnrollment({{ $enr->id }})" title="Delete">
                <i class="feather feather-trash-2"></i>
            </button>
            @endif
        </div>
    </td>

</tr>