<?php

namespace App\Http\Controllers;

use App\Models\CustomerLedger;
use App\Models\Contact;
use App\Models\BusinessLocation;
use Illuminate\Http\Request;

class CustomerLedgerController extends Controller
{
    // ── List: All customers with outstanding balance ──────────────────
    public function index(Request $request)
    {
        $customers = Contact::whereIn('type', ['customer', 'both'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'code']);

        // Build summary per customer (only those who have ledger entries)
        $summaries = CustomerLedger::selectRaw('
                contact_id,
                SUM(debit)  as total_debit,
                SUM(credit) as total_credit,
                SUM(debit) - SUM(credit) as balance,
                MAX(transaction_date) as last_txn_date,
                COUNT(*) as txn_count
            ')
            ->groupBy('contact_id')
            ->with('contact:id,name,phone,code')
            ->get()
            ->keyBy('contact_id');

        $locations = BusinessLocation::where('status', 'active')->get();

        return view('customer_ledger.index', compact('customers', 'summaries', 'locations'));
    }

    // ── Statement: Individual customer ledger ─────────────────────────
    public function show(Request $request, int $contactId)
    {
        $contact = Contact::findOrFail($contactId);

        $query = CustomerLedger::forContact($contactId)->orderBy('transaction_date')->orderBy('id');

        // Date filter
        if ($request->filled('from') && $request->filled('to')) {
            $query->forDateRange($request->from, $request->to);
        }

        // Type filter
        if ($request->filled('type')) {
            $query->where('transaction_type', $request->type);
        }

        $entries = $query->with('createdBy')->get();

        // Summary stats
        $totalDebit  = $entries->sum('debit');
        $totalCredit = $entries->sum('credit');
        $balance     = $totalDebit - $totalCredit;

        // Opening balance (entries BEFORE date range, if filtered)
        $openingBalance = 0;
        if ($request->filled('from')) {
            $prev = CustomerLedger::forContact($contactId)
                ->where('transaction_date', '<', $request->from)
                ->selectRaw('SUM(debit) - SUM(credit) as bal')
                ->value('bal');
            $openingBalance = (float) $prev;
        }

        $customers = Contact::whereIn('type', ['customer', 'both'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'code']);

        return view('customer_ledger.show', compact(
            'contact', 'entries', 'totalDebit', 'totalCredit',
            'balance', 'openingBalance', 'customers'
        ));
    }

    // ── Print Statement ───────────────────────────────────────────────
    public function print(Request $request, int $contactId)
    {
        $contact = Contact::findOrFail($contactId);

        $query = CustomerLedger::forContact($contactId)->orderBy('transaction_date')->orderBy('id');
        if ($request->filled('from') && $request->filled('to')) {
            $query->forDateRange($request->from, $request->to);
        }

        $entries = $query->get();
        $totalDebit  = $entries->sum('debit');
        $totalCredit = $entries->sum('credit');
        $balance     = $totalDebit - $totalCredit;
        $fromDate    = $request->from ?? $entries->min('transaction_date');
        $toDate      = $request->to   ?? $entries->max('transaction_date');

        return view('customer_ledger.print', compact(
            'contact', 'entries', 'totalDebit', 'totalCredit', 'balance', 'fromDate', 'toDate'
        ));
    }

    // ── Manual Entry (Debit / Credit) ─────────────────────────────────
    public function storeManual(Request $request)
    {
        $request->validate([
            'contact_id'       => 'required|exists:contacts,id',
            'transaction_type' => 'required|in:manual_debit,manual_credit',
            'transaction_date' => 'required|date',
            'amount'           => 'required|numeric|min:0.01',
            'description'      => 'nullable|string|max:255',
            'notes'            => 'nullable|string',
        ]);

        $isDebit = $request->transaction_type === 'manual_debit';

        CustomerLedger::create([
            'contact_id'       => $request->contact_id,
            'transaction_type' => $request->transaction_type,
            'transaction_date' => $request->transaction_date,
            'description'      => $request->description ?? ($isDebit ? 'Manual Debit' : 'Manual Credit'),
            'debit'            => $isDebit ? $request->amount : 0,
            'credit'           => $isDebit ? 0 : $request->amount,
            'payment_method'   => $request->payment_method,
            'notes'            => $request->notes,
            'created_by'       => auth()->id(),
        ]);

        CustomerLedger::recalculateRunningBalance($request->contact_id);

        return response()->json(['status' => 'success', 'message' => 'Entry added successfully! ✅']);
    }

    // ── Delete Manual Entry ───────────────────────────────────────────
    public function destroyManual(int $id)
    {
        $entry = CustomerLedger::findOrFail($id);

        if (!in_array($entry->transaction_type, ['manual_debit', 'manual_credit'])) {
            return response()->json(['status' => 'error', 'message' => 'Only manual entries can be deleted.'], 422);
        }

        $contactId = $entry->contact_id;
        $entry->delete();
        CustomerLedger::recalculateRunningBalance($contactId);

        return response()->json(['status' => 'success', 'message' => 'Entry deleted!']);
    }

    // ── API: Customer balance for a contact ───────────────────────────
    public function balance(int $contactId)
    {
        $summary = CustomerLedger::summaryFor($contactId);
        return response()->json($summary);
    }

    // ── API: Search customers for Select2 ────────────────────────────
    public function getCustomers(Request $request)
    {
        $customers = Contact::whereIn('type', ['customer', 'both'])
            ->where('status', 'active')
            ->when($request->filled('q'), fn($q) =>
                $q->where(function($query) use ($request) {
                    $query->where('name', 'like', '%'.$request->q.'%')
                          ->orWhere('phone', 'like', '%'.$request->q.'%')
                          ->orWhere('code', 'like', '%'.$request->q.'%');
                })
            )
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'phone', 'code']);

        return response()->json($customers);
    }
}