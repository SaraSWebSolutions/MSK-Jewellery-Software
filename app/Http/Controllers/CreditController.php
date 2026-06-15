<?php
// ════════════════════════════════════════════════════════════════════════
// app/Http/Controllers/CreditController.php
// ════════════════════════════════════════════════════════════════════════
namespace App\Http\Controllers;

use App\Models\CustomerCredit;
use App\Models\CreditPayment;
use App\Models\SalesTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ActivityLog;

class CreditController extends Controller
{
    // ══════════════════════════════════════════════
    // INDEX — /credits
    // ══════════════════════════════════════════════
    public function index(Request $request)
    {
        $query = CustomerCredit::with(['contact', 'sale', 'payments'])
            ->orderByDesc('created_at');

        // Optional status filter from query string
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Optional search by customer name / credit no / invoice no
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('credit_no', 'like', "%{$s}%")
                  ->orWhereHas('contact', fn($c) => $c->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('sale',    fn($c) => $c->where('invoice_no', 'like', "%{$s}%"));
            });
        }

        $credits = $query->get();

        // ── Summary stats ──────────────────────────────────────────────
        $allCredits       = CustomerCredit::with('payments')->get();
        $totalOutstanding = $allCredits->whereIn('status', ['open', 'partial', 'overdue'])->sum('balance_amount');
        $overdueCount     = $allCredits->where('status', 'overdue')->count();
        $partialCount     = $allCredits->where('status', 'partial')->count();
        $openCount        = $allCredits->where('status', 'open')->count();
        $paidCount        = $allCredits->where('status', 'paid')->count();

        return view('credits.index', compact(
            'credits', 'totalOutstanding', 'overdueCount',
            'partialCount', 'openCount', 'paidCount'
        ));
    }

    // ══════════════════════════════════════════════
    // SHOW — /credits/{credit}
    // Full detail page with payment history + collect form
    // ══════════════════════════════════════════════
    public function show(CustomerCredit $credit)
    {
        $credit->load([
            'contact',
            'sale.items.productMaster',
            'sale.oldJewelleryItems',
            'payments' => fn($q) => $q->orderByDesc('payment_date'),
            'createdBy',
        ]);

        $sale = $credit->sale;

        // ── Recalculate display amounts using source-of-truth formula ──
        // paid_amount  = sale.paid_amount (upfront, READ ONLY)
        //              + SUM(credit_payments.amount_paid)
        // balance_due  = sale.total_amount - paid_amount
        $originalPaid      = round((float)($sale?->paid_amount ?? 0), 2);
        $creditPaymentsSum = round($credit->payments->sum('amount_paid'), 2);
        $totalPaid         = round($originalPaid + $creditPaymentsSum, 2);
        $balanceDue        = round(max(0, (float)($sale?->total_amount ?? $credit->credit_amount) - $totalPaid), 2);

        // Override for DISPLAY ONLY — NOT saved to DB
        $credit->paid_amount    = $totalPaid;
        $credit->balance_amount = $balanceDue;
        $credit->credit_amount  = (float)($sale?->total_amount ?? $credit->credit_amount);

        $isOverdue  = $credit->isOverdue();
        $pct        = $credit->credit_amount > 0
                        ? min(100, ($totalPaid / $credit->credit_amount) * 100)
                        : 0;

        return view('credits.show', compact(
            'credit', 'sale', 'originalPaid', 'creditPaymentsSum',
            'totalPaid', 'balanceDue', 'isOverdue', 'pct'
        ));
    }

    // ══════════════════════════════════════════════
    // COLLECT PAYMENT — POST /credits/{credit}/pay
    // ══════════════════════════════════════════════
    public function collectPaymentold(Request $request, CustomerCredit $credit)
    {
        // ── Calculate real balance before validation ───────────────────
        $sale = SalesTransaction::find($credit->sales_transaction_id);

        $originalPaid      = round((float)($sale?->paid_amount ?? 0), 2);
        $creditPaymentsSum = round(
            CreditPayment::where('customer_credit_id', $credit->id)->sum('amount_paid'),
            2
        );
        $totalPaid   = round($originalPaid + $creditPaymentsSum, 2);
        $realBalance = round(max(0, (float)($sale?->total_amount ?? $credit->credit_amount) - $totalPaid), 2);

        $request->validate([
            'amount_paid'    => 'required|numeric|min:0.01|max:' . $realBalance,
            'payment_method' => 'required|in:cash,card,gpay,upi,bank,cheque',
            'reference_no'   => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:500',
            'payment_date'   => 'required|date',
        ]);

        if (in_array($credit->status, ['paid', 'written_off'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This credit is already ' . $credit->status . '.',
            ], 422);
        }

        DB::transaction(function () use ($request, $credit, $sale, $originalPaid) {

            // 1. Record the payment
            CreditPayment::create([
                'customer_credit_id' => $credit->id,
                'contact_id'         => $credit->contact_id,
                'receipt_no'         => CreditPayment::generateReceiptNo(),
                'payment_date'       => $request->payment_date,
                'amount_paid'        => $request->amount_paid,
                'payment_method'     => $request->payment_method,
                'reference_no'       => $request->reference_no ?? null,
                'notes'              => $request->notes ?? null,
                'created_by'         => auth()->id(),
            ]);

            // 2. Recalculate using correct formula
            $newCreditPaymentsSum = round(
                CreditPayment::where('customer_credit_id', $credit->id)->sum('amount_paid'),
                2
            );
            $newTotalPaid  = round($originalPaid + $newCreditPaymentsSum, 2);
            $saleTotal     = (float)($sale?->total_amount ?? $credit->credit_amount);
            $newBalanceDue = round(max(0, $saleTotal - $newTotalPaid), 2);

            $newStatus = $newBalanceDue <= 0
                ? 'paid'
                : ($newCreditPaymentsSum > 0 ? 'partial' : 'open');

            // 3. Update customer_credits ONLY — NEVER touch sales_transactions
            $credit->update([
                'paid_amount'    => $newTotalPaid,
                'balance_amount' => $newBalanceDue,
                'status'         => $newStatus,
            ]);
        });

        $credit->refresh();

        
        return response()->json([
            'status'         => 'success',
            'message'        => 'Payment of ₹' . number_format($request->amount_paid, 2)
                                . ' recorded. Balance: ₹' . number_format($credit->balance_amount, 2),
            'balance_amount' => $credit->balance_amount,
            'credit_status'  => $credit->status,
        ]);
    }


    public function collectPayment(Request $request, CustomerCredit $credit)
    {
        // ── Calculate real balance before validation ───────────────────
        $sale = SalesTransaction::find($credit->sales_transaction_id);

        $originalPaid      = round((float)($sale?->paid_amount ?? 0), 2);
        $creditPaymentsSum = round(
            CreditPayment::where('customer_credit_id', $credit->id)->sum('amount_paid'),
            2
        );
        $totalPaid   = round($originalPaid + $creditPaymentsSum, 2);
        $realBalance = round(max(0, (float)($sale?->total_amount ?? $credit->credit_amount) - $totalPaid), 2);

        $request->validate([
            'amount_paid'    => 'required|numeric|min:0.01|max:' . $realBalance,
            'payment_method' => 'required|in:cash,card,gpay,upi,bank,cheque',
            'reference_no'   => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:500',
            'payment_date'   => 'required|date',
        ]);

        if (in_array($credit->status, ['paid', 'written_off'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This credit is already ' . $credit->status . '.',
            ], 422);
        }

        // ── Snapshot BEFORE ───────────────────────────────────────────
        $balanceBefore = $realBalance;
        $statusBefore  = $credit->status;

        DB::transaction(function () use ($request, $credit, $sale, $originalPaid) {

            // 1. Record the payment
            CreditPayment::create([
                'customer_credit_id' => $credit->id,
                'contact_id'         => $credit->contact_id,
                'receipt_no'         => CreditPayment::generateReceiptNo(),
                'payment_date'       => $request->payment_date,
                'amount_paid'        => $request->amount_paid,
                'payment_method'     => $request->payment_method,
                'reference_no'       => $request->reference_no ?? null,
                'notes'              => $request->notes ?? null,
                'created_by'         => auth()->id(),
            ]);

            // 2. Recalculate using correct formula
            $newCreditPaymentsSum = round(
                CreditPayment::where('customer_credit_id', $credit->id)->sum('amount_paid'),
                2
            );
            $newTotalPaid  = round($originalPaid + $newCreditPaymentsSum, 2);
            $saleTotal     = (float)($sale?->total_amount ?? $credit->credit_amount);
            $newBalanceDue = round(max(0, $saleTotal - $newTotalPaid), 2);

            $newStatus = $newBalanceDue <= 0
                ? 'paid'
                : ($newCreditPaymentsSum > 0 ? 'partial' : 'open');

            // 3. Update customer_credits ONLY — NEVER touch sales_transactions
            $credit->update([
                'paid_amount'    => $newTotalPaid,
                'balance_amount' => $newBalanceDue,
                'status'         => $newStatus,
            ]);
        });

        $credit->refresh();

        // ── Activity Log ──────────────────────────────────────────────
        ActivityLog::log(
            module      : 'sale',
            action      : 'payment',
            recordId    : $sale?->id ?? $credit->id,
            recordLabel : $sale?->invoice_no ?? $credit->credit_no,
            oldValues   : [
                'balance_amount' => '₹' . number_format($balanceBefore),
                'credit_status'  => ucfirst($statusBefore),
            ],
            newValues   : [
                'amount_paid'    => '₹' . number_format($request->amount_paid),
                'payment_method' => ucfirst($request->payment_method),
                'payment_date'   => $request->payment_date,
                'balance_after'  => '₹' . number_format($credit->balance_amount),
                'credit_status'  => ucfirst($credit->status),
                'reference_no'   => $request->reference_no ?? '—',
            ],
            note        : 'Credit payment ₹' . number_format($request->amount_paid)
                          . ' · Balance: ₹' . number_format($credit->balance_amount)
                          . ($credit->contact?->name ? ' · ' . $credit->contact->name : '')
                          . ($sale?->invoice_no ? ' · Invoice: ' . $sale->invoice_no : '')
        );

        return response()->json([
            'status'         => 'success',
            'message'        => 'Payment of ₹' . number_format($request->amount_paid, 2)
                                . ' recorded. Balance: ₹' . number_format($credit->balance_amount, 2),
            'balance_amount' => $credit->balance_amount,
            'credit_status'  => $credit->status,
        ]);
    }

    // ══════════════════════════════════════════════
    // PAYMENT HISTORY — GET /credits/{credit}/history
    // Returns JSON for the history modal on index page
    // ══════════════════════════════════════════════
  public function history(CustomerCredit $credit)
{
    $sale = $credit->sale;

    $originalPaid      = round((float)($sale?->paid_amount ?? 0), 2);
    $creditPaymentsSum = round($credit->payments()->sum('amount_paid'), 2);
    $totalPaid         = round($originalPaid + $creditPaymentsSum, 2);
    $balanceDue        = round(max(0, (float)($sale?->total_amount ?? $credit->credit_amount) - $totalPaid), 2);

    $payments = $credit->payments()
        ->orderBy('payment_date')
        ->get()
        ->map(fn($p) => [
            'id'                 => $p->id,
            'receipt_no'         => $p->receipt_no,
            'payment_date'       => $p->payment_date->format('d M Y'),
            'payment_date_raw'   => $p->payment_date->format('Y-m-d'),
            'amount_paid'        => $p->amount_paid,
            'payment_method'     => ucfirst($p->payment_method),
            'payment_method_raw' => $p->payment_method,
            'reference_no'       => $p->reference_no,
            'notes'              => $p->notes,
        ]);

    return response()->json([
        'payments' => $payments,
        'summary'  => [
            'credit_amount'  => (float)($sale?->total_amount ?? $credit->credit_amount),
            'paid_amount'    => $totalPaid,
            'balance_amount' => $balanceDue,
        ],
    ]);
}

    // ══════════════════════════════════════════════
    // PRINT RECEIPT — GET /credits/receipt/{payment}
    // ══════════════════════════════════════════════
    public function printReceipt(CreditPayment $payment)
    {
        $payment->load([
            'customerCredit',
            'customerCredit.contact',
            'customerCredit.sale',
        ]);

        return view('credits.receipt', compact('payment'));
    }
}