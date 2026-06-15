<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Account Statement — {{ $contact->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1f2937; background: #fff; }
        .page { padding: 30px 36px; max-width: 900px; margin: 0 auto; }

        /* Header */
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #3b82f6; padding-bottom: 16px; margin-bottom: 20px; }
        .brand-name { font-size: 22px; font-weight: 800; color: #1e40af; letter-spacing: .5px; }
        .brand-sub { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .doc-title { text-align: right; }
        .doc-title h2 { font-size: 18px; font-weight: 700; color: #1f2937; }
        .doc-title p { font-size: 11px; color: #6b7280; margin-top: 3px; }

        /* Customer Info */
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; background: #f8fafc; border-radius: 8px; padding: 14px 18px; }
        .info-label { font-size: 10px; text-transform: uppercase; color: #9ca3af; font-weight: 600; letter-spacing: .4px; }
        .info-value { font-size: 13px; font-weight: 600; color: #1f2937; margin-top: 2px; }

        /* Summary boxes */
        .summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 20px; }
        .sum-box { padding: 12px 14px; border-radius: 8px; text-align: center; }
        .sum-box.debit  { background: #fef2f2; border: 1px solid #fecaca; }
        .sum-box.credit { background: #f0fdf4; border: 1px solid #bbf7d0; }
        .sum-box.balance { background: #eff6ff; border: 1px solid #bfdbfe; }
        .sum-label { font-size: 10px; text-transform: uppercase; color: #6b7280; font-weight: 600; }
        .sum-value { font-size: 18px; font-weight: 800; margin-top: 4px; }
        .sum-value.dr { color: #dc2626; }
        .sum-value.cr { color: #16a34a; }
        .sum-value.bal { color: #1d4ed8; }

        /* Table */
        table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        thead tr { background: #1e40af; color: #fff; }
        thead th { padding: 9px 10px; text-align: left; font-weight: 600; white-space: nowrap; }
        thead th.num { text-align: right; }
        tbody tr { border-bottom: 1px solid #f1f5f9; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        td { padding: 8px 10px; vertical-align: middle; }
        td.num { text-align: right; font-weight: 600; }
        td.debit-val { color: #dc2626; text-align: right; font-weight: 600; }
        td.credit-val { color: #16a34a; text-align: right; font-weight: 600; }
        td.bal-val { text-align: right; font-weight: 700; }
        td.bal-dr { color: #dc2626; }
        td.bal-cr { color: #16a34a; }
        td.muted { color: #9ca3af; }

        /* Badge */
        .badge { display: inline-block; padding: 2px 8px; border-radius: 20px; font-size: 10px; font-weight: 600; }
        .badge-sale    { background: #fee2e2; color: #dc2626; }
        .badge-adv     { background: #d1fae5; color: #059669; }
        .badge-scheme  { background: #dbeafe; color: #2563eb; }
        .badge-return  { background: #fef3c7; color: #d97706; }
        .badge-manual  { background: #f3f4f6; color: #6b7280; }

        /* Footer totals */
        tfoot tr { background: #1e40af; color: #fff; }
        tfoot td { padding: 10px 10px; font-weight: 700; font-size: 12px; }
        tfoot td.num { text-align: right; }

        /* Page footer */
        .print-footer { margin-top: 28px; border-top: 1px solid #e5e7eb; padding-top: 14px; display: flex; justify-content: space-between; font-size: 10px; color: #9ca3af; }

        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="page">

    {{-- Print button --}}
    <div class="no-print" style="text-align:right;margin-bottom:16px;">
        <button onclick="window.print()" style="padding:8px 20px;background:#3b82f6;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;">
            🖨️ Print / Save PDF
        </button>
    </div>

    {{-- Header --}}
    <div class="header">
        <div>
            <div class="brand-name">MSK Jewellery</div>
            <div class="brand-sub">Fine Gold & Diamond Jewellery</div>
        </div>
        <div class="doc-title">
            <h2>Account Statement</h2>
            <p>
                @if($fromDate && $toDate)
                    {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} –
                    {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}
                @else
                    All Transactions
                @endif
            </p>
            <p>Printed: {{ now()->format('d M Y, h:i A') }}</p>
        </div>
    </div>

    {{-- Customer Info --}}
    <div class="info-grid">
        <div>
            <div class="info-label">Customer Name</div>
            <div class="info-value">{{ $contact->name }}</div>
        </div>
        <div>
            <div class="info-label">Mobile Number</div>
            <div class="info-value">{{ $contact->phone ?? '—' }}</div>
        </div>
        <div>
            <div class="info-label">Customer Code</div>
            <div class="info-value">{{ $contact->code ?? '—' }}</div>
        </div>
        <div>
            <div class="info-label">Total Entries</div>
            <div class="info-value">{{ $entries->count() }} transactions</div>
        </div>
    </div>

    {{-- Summary --}}
    <div class="summary">
        <div class="sum-box debit">
            <div class="sum-label">Total Debit (Dr)</div>
            <div class="sum-value dr">₹{{ number_format($totalDebit, 2) }}</div>
        </div>
        <div class="sum-box credit">
            <div class="sum-label">Total Credit (Cr)</div>
            <div class="sum-value cr">₹{{ number_format($totalCredit, 2) }}</div>
        </div>
        <div class="sum-box balance">
            <div class="sum-label">Net Balance</div>
            <div class="sum-value bal">
                ₹{{ number_format(abs($balance), 2) }}
                {{ $balance > 0 ? 'Dr' : ($balance < 0 ? 'Cr' : '') }}
            </div>
        </div>
    </div>

    {{-- Ledger Table --}}
    <table>
        <thead>
            <tr>
                <th style="width:30px;">#</th>
                <th>Date</th>
                <th>Ref No</th>
                <th>Type</th>
                <th>Description</th>
                <th class="num">Debit (Dr)</th>
                <th class="num">Credit (Cr)</th>
                <th class="num">Balance</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $entry)
            <tr>
                <td class="muted">{{ $loop->iteration }}</td>
                <td>{{ $entry->transaction_date->format('d M Y') }}</td>
                <td>
                    @if($entry->reference_no)
                        <span style="font-weight:600;color:#2563eb;">{{ $entry->reference_no }}</span>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
                <td>
                    @php
                        $bc = match($entry->transaction_type) {
                            'sale'            => 'badge-sale',
                            'advance_payment','advance_used' => 'badge-adv',
                            'scheme_payment'  => 'badge-scheme',
                            'sale_return'     => 'badge-return',
                            default           => 'badge-manual',
                        };
                    @endphp
                    <span class="badge {{ $bc }}">{{ $entry->transaction_label }}</span>
                </td>
                <td>{{ $entry->description ?? '—' }}</td>
                <td class="debit-val">{{ $entry->debit > 0 ? '₹'.number_format($entry->debit,2) : '—' }}</td>
                <td class="credit-val">{{ $entry->credit > 0 ? '₹'.number_format($entry->credit,2) : '—' }}</td>
                <td class="bal-val {{ $entry->running_balance > 0 ? 'bal-dr' : ($entry->running_balance < 0 ? 'bal-cr' : 'muted') }}">
                    ₹{{ number_format(abs($entry->running_balance), 2) }}
                    <span style="font-size:9px;">{{ $entry->running_balance > 0 ? 'Dr' : ($entry->running_balance < 0 ? 'Cr' : '') }}</span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center;padding:24px;color:#9ca3af;">No transactions found.</td>
            </tr>
            @endforelse
        </tbody>
        @if($entries->count())
        <tfoot>
            <tr>
                <td colspan="5">TOTALS</td>
                <td class="num">₹{{ number_format($totalDebit, 2) }}</td>
                <td class="num">₹{{ number_format($totalCredit, 2) }}</td>
                <td class="num">
                    ₹{{ number_format(abs($balance), 2) }}
                    {{ $balance > 0 ? 'Dr' : ($balance < 0 ? 'Cr' : '') }}
                </td>
            </tr>
        </tfoot>
        @endif
    </table>

    {{-- Page Footer --}}
    <div class="print-footer">
        <span>MSK Jewellery — Customer Account Statement</span>
        <span>Generated on {{ now()->format('d M Y \a\t h:i A') }}</span>
    </div>

</div>
</body>
</html>