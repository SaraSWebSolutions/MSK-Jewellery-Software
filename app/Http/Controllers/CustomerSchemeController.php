<?php
// app/Http/Controllers/CustomerSchemeController.php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\DailyRate;
use App\Models\GoldScheme;
use App\Models\CustomerScheme;
use App\Models\CustomerSchemePayment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class CustomerSchemeController extends Controller
{
    // ─────────────────────────────────────────────────────────
    //  INDEX
    // ─────────────────────────────────────────────────────────
    public function index()
    {
        $enrollments = CustomerScheme::with(['customer', 'scheme'])
            ->orderByDesc('created_at')
            ->get();

        $stats = [
            'total'          => $enrollments->count(),
            'active'         => $enrollments->where('status', 'active')->count(),
            'completed'      => $enrollments->where('status', 'completed')->count(),
            'overdue'        => $enrollments->filter(fn($e) => $e->is_overdue)->count(),
            'total_collected'=> $enrollments->sum('total_paid_amount'),
        ];

        $schemes   = GoldScheme::active()->ordered()->get();
        $customers = Contact::where('type', 'customer')
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->get();

        return view('customer_schemes.index', compact('enrollments', 'stats', 'schemes', 'customers'));
    }

    // ─────────────────────────────────────────────────────────
    //  GET SCHEME INFO  (AJAX)
    // ─────────────────────────────────────────────────────────
    public function schemeInfo(GoldScheme $goldScheme)
    {
        return response()->json([
            'status' => 'success',
            'scheme' => [
                'id'                      => $goldScheme->id,
                'scheme_name'             => $goldScheme->scheme_name,
                'scheme_type_label'       => $goldScheme->scheme_type_label,
                'min_installment'         => $goldScheme->min_installment,
                'max_installment'         => $goldScheme->max_installment,
                'installment_step'        => $goldScheme->installment_step,
                'duration_months'         => $goldScheme->duration_months,
                'bonus_months'            => $goldScheme->bonus_months,
                'total_months'            => $goldScheme->total_months,
                'payment_mode'            => $goldScheme->payment_mode,
                'payment_mode_label'      => $goldScheme->payment_mode_label,
                'accumulation_mode'       => $goldScheme->accumulation_mode,
                'accumulation_mode_label' => $goldScheme->accumulation_mode_label,
                'gold_purity'             => $goldScheme->gold_purity,
                'cash_account_label'      => $goldScheme->cash_account_label,
                'wastage_discount_pct'    => $goldScheme->wastage_discount_pct,
                'making_discount_pct'     => $goldScheme->making_discount_pct,
                'bonus_type_label'        => $goldScheme->bonus_type_label,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────
    //  GET GOLD RATE FOR DATE  (AJAX)
    // ─────────────────────────────────────────────────────────
    public function goldRateForDate(Request $request)
    {
        $request->validate([
            'purity' => 'required|string',
            'date'   => 'required|date',
        ]);

        $rate = DailyRate::getRateForDate($request->purity, $request->date);

        if (!$rate) {
            return response()->json([
                'status'  => 'not_found',
                'message' => "No gold rate found for {$request->purity} on or before {$request->date}. Please update daily rates first.",
                'rate'    => null,
            ]);
        }

        return response()->json([
            'status'         => 'success',
            'rate'           => $rate->rate,
            'effective_date' => $rate->effective_date->format('d M Y'),
            'purity'         => $rate->purity,
            'is_exact'       => $rate->effective_date->toDateString() === Carbon::parse($request->date)->toDateString(),
        ]);
    }

    // ─────────────────────────────────────────────────────────
    //  STORE ENROLLMENT
    // ─────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'contact_id'         => 'required|exists:contacts,id',
            'gold_scheme_id'     => 'required|exists:gold_schemes,id',
            'installment_amount' => 'required|numeric|min:1',
            'start_date'         => 'required|date',
            'payment_mode'       => 'required|in:monthly,weekly,daily,anytime',
            'notes'              => 'nullable|string',
        ]);

        $scheme = GoldScheme::findOrFail($request->gold_scheme_id);
        $start  = Carbon::parse($request->start_date);

        $enrollment = CustomerScheme::create([
            'contact_id'         => $request->contact_id,
            'gold_scheme_id'     => $request->gold_scheme_id,
            'installment_amount' => $request->installment_amount,
            'payment_mode'       => $request->payment_mode,
            'duration_months'    => $scheme->duration_months,
            'bonus_months'       => $scheme->bonus_months,
            'total_months'       => $scheme->total_months,
            'start_date'         => $start,
            'expected_end_date'  => $this->calcEndDate($start, $request->payment_mode, $scheme->duration_months),
            'next_due_date'      => $start,
            'accumulation_mode'  => $scheme->accumulation_mode,
            'gold_purity'        => $scheme->gold_purity,
            'cash_account_label' => $scheme->cash_account_label,
            'status'             => 'active',
            'notes'              => $request->notes,
        ]);

        return response()->json([
            'status'     => 'success',
            'message'    => 'Customer enrolled successfully! 🎉',
            'enrollment' => $this->rowData($enrollment->load(['customer', 'scheme'])),
        ]);
    }

    // ─────────────────────────────────────────────────────────
    //  SHOW DETAIL PAGE
    // ─────────────────────────────────────────────────────────
    public function show(CustomerScheme $customerScheme)
    {
        $customerScheme->load([
            'customer',
            'scheme',
            'payments' => fn($q) => $q->orderByDesc('payment_date')->orderByDesc('id'),
            'createdBy',
        ]);

        $todayRate = null;
        if ($customerScheme->gold_purity) {
            $todayRate = DailyRate::getTodayRate($customerScheme->gold_purity);
        }

        return view('customer_schemes.show', compact('customerScheme', 'todayRate'));
    }

    // ─────────────────────────────────────────────────────────
    //  RECORD PAYMENT  (AJAX)
    //  ✅ Validates payment_mode restrictions + min installment
    // ─────────────────────────────────────────────────────────
    public function recordPayment(Request $request, CustomerScheme $customerScheme)
    {
        $request->validate([
            'amount_paid'    => 'required|numeric|min:1',
            'payment_date'   => 'required|date',
            'payment_method' => 'required|in:cash,upi,card,bank_transfer,cheque,other',
            'reference_no'   => 'nullable|string|max:100',
            'notes'          => 'nullable|string',
        ]);

        // ── Guard: enrollment must be active ────────────────
        if ($customerScheme->status !== 'active') {
            return response()->json([
                'status'  => 'error',
                'message' => 'This enrollment is not active.',
            ], 422);
        }

        $payDate   = Carbon::parse($request->payment_date);
        $scheme    = $customerScheme->scheme; // GoldScheme model
        $mode      = $customerScheme->payment_mode;

        // ── Guard: Minimum installment amount ───────────────
        $minInstallment = $scheme ? (float) $scheme->min_installment : 0;
        if ($minInstallment > 0 && (float) $request->amount_paid < $minInstallment) {
            return response()->json([
                'status'  => 'error',
                'message' => "Minimum installment amount is ₹" . number_format($minInstallment, 2) . ". You entered ₹" . number_format($request->amount_paid, 2) . ".",
            ], 422);
        }

        // ── Guard: Max installment amount ───────────────────
        $maxInstallment = $scheme ? (float) $scheme->max_installment : 0;
        if ($maxInstallment > 0 && (float) $request->amount_paid > $maxInstallment) {
            return response()->json([
                'status'  => 'error',
                'message' => "Maximum installment amount is ₹" . number_format($maxInstallment, 2) . ". You entered ₹" . number_format($request->amount_paid, 2) . ".",
            ], 422);
        }

        // ── Guard: Payment frequency restriction ─────────────
        // Prevent duplicate payments within the same period
        $lastPayment = $customerScheme->payments()
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->first();

        if ($lastPayment) {
            $lastPayDate = Carbon::parse($lastPayment->payment_date);

            switch ($mode) {
                case 'monthly':
                    // Only ONE payment allowed per calendar month
                    if (
                        $lastPayDate->year  === $payDate->year &&
                        $lastPayDate->month === $payDate->month
                    ) {
                        return response()->json([
                            'status'  => 'error',
                            'message' => "⚠️ Payment already recorded for " . $payDate->format('F Y') . ". This scheme allows only ONE payment per month. Last payment was on " . $lastPayDate->format('d M Y') . ".",
                        ], 422);
                    }
                    break;

                case 'weekly':
                    // Only ONE payment allowed per calendar week
                    if (
                        $lastPayDate->year        === $payDate->year &&
                        $lastPayDate->weekOfYear  === $payDate->weekOfYear
                    ) {
                        return response()->json([
                            'status'  => 'error',
                            'message' => "⚠️ Payment already recorded this week. This scheme allows only ONE payment per week. Last payment was on " . $lastPayDate->format('d M Y') . ".",
                        ], 422);
                    }
                    break;

                case 'daily':
                    // Only ONE payment allowed per calendar day
                    if ($lastPayDate->toDateString() === $payDate->toDateString()) {
                        return response()->json([
                            'status'  => 'error',
                            'message' => "⚠️ Payment already recorded on " . $payDate->format('d M Y') . ". This scheme allows only ONE payment per day.",
                        ], 422);
                    }
                    break;

                case 'anytime':
                    // No frequency restriction — allow multiple payments any time
                    break;
            }
        }

        // ── Guard: Payment date cannot be before last payment ─
        if ($lastPayment) {
            $lastPayDate = Carbon::parse($lastPayment->payment_date);
            if ($payDate->lt($lastPayDate)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Payment date (" . $payDate->format('d M Y') . ") cannot be before the last recorded payment date (" . $lastPayDate->format('d M Y') . ").",
                ], 422);
            }
        }

        // ── Calculate late days ──────────────────────────────
        $dueDate  = $customerScheme->next_due_date;
        $isLate   = $dueDate && $payDate->gt($dueDate);
        $lateDays = $isLate ? (int) $dueDate->diffInDays($payDate) : 0;
        $installNo = $customerScheme->total_paid_count + 1;

        // ── Auto-fetch gold rate ─────────────────────────────
        $goldRate    = null;
        $gramsCredit = 0;
        $cashCredit  = 0;

        if ($customerScheme->accumulates_gold && $customerScheme->gold_purity) {
            $rateRecord = DailyRate::getRateForDate($customerScheme->gold_purity, $payDate);
            if (!$rateRecord) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "No gold rate found for {$customerScheme->gold_purity} on {$payDate->format('d M Y')}. Please update daily rates first.",
                ], 422);
            }
            $goldRate    = $rateRecord->rate;
            $gramsCredit = round($request->amount_paid / $goldRate, 4);
        }

        if ($customerScheme->accumulates_cash) {
            $cashCredit = $request->amount_paid;
        }

        // ── Create payment record ────────────────────────────
        $payment = CustomerSchemePayment::create([
            'customer_scheme_id'  => $customerScheme->id,
            'contact_id'          => $customerScheme->contact_id,
            'installment_no'      => $installNo,
            'payment_date'        => $payDate,
            'due_date'            => $dueDate,
            'amount_paid'         => $request->amount_paid,
            'payment_method'      => $request->payment_method,
            'reference_no'        => $request->reference_no,
            'gold_rate_per_gram'  => $goldRate,
            'gold_grams_credited' => $gramsCredit,
            'cash_credited'       => $cashCredit,
            'is_late'             => $isLate,
            'late_days'           => $lateDays,
            'status'              => 'paid',
            'notes'               => $request->notes,
            'collected_by'        => auth()->id(),
        ]);

        // ── Update enrollment totals ─────────────────────────
        $newPaidCount  = $customerScheme->total_paid_count + 1;
        $newPaidAmount = $customerScheme->total_paid_amount + $request->amount_paid;
        $newGoldGm     = $customerScheme->gold_accumulated_gm + $gramsCredit;
        $newCash       = $customerScheme->cash_accumulated + $cashCredit;
        $nextDue       = $this->calcNextDue($payDate, $mode);
        $newStatus     = $newPaidCount >= $customerScheme->total_months ? 'completed' : 'active';

        $customerScheme->update([
            'total_paid_count'    => $newPaidCount,
            'total_paid_amount'   => $newPaidAmount,
            'gold_accumulated_gm' => $newGoldGm,
            'cash_accumulated'    => $newCash,
            'next_due_date'       => $newStatus === 'completed' ? null : $nextDue,
            'status'              => $newStatus,
            'actual_end_date'     => $newStatus === 'completed' ? $payDate : null,
        ]);

        return response()->json([
            'status'          => 'success',
            'message'         => $newStatus === 'completed'
                ? '🎉 All installments completed!'
                : "Payment #{$installNo} recorded successfully!",
            'payment'         => [
                'id'                  => $payment->id,
                'receipt_no'          => $payment->receipt_no,
                'installment_no'      => $payment->installment_no,
                'payment_date'        => $payDate->format('d M Y'),
                'amount_paid'         => $payment->amount_paid,
                'payment_method'      => $payment->payment_method_label,
                'gold_rate_per_gram'  => $goldRate,
                'gold_grams_credited' => $gramsCredit,
                'cash_credited'       => $cashCredit,
                'is_late'             => $isLate,
                'late_days'           => $lateDays,
                'status_badge_class'  => $payment->status_badge_class,
                'notes'               => $request->notes,
            ],
            'enrollment'      => $this->rowData($customerScheme->fresh()->load(['customer','scheme'])),
            'new_status'      => $newStatus,
        ]);
    }

    // ─────────────────────────────────────────────────────────
    //  CLOSE EARLY
    // ─────────────────────────────────────────────────────────
    public function closeEarly(Request $request, CustomerScheme $customerScheme)
    {
        $request->validate([
            'closure_reason' => 'required|string',
            'penalty_amount' => 'nullable|numeric|min:0',
        ]);

        $customerScheme->update([
            'status'          => 'closed_early',
            'closure_reason'  => $request->closure_reason,
            'penalty_amount'  => $request->penalty_amount ?? 0,
            'actual_end_date' => today(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Enrollment closed early.',
        ]);
    }

    // ─────────────────────────────────────────────────────────
    //  DELETE
    // ─────────────────────────────────────────────────────────
    public function destroy(CustomerScheme $customerScheme)
    {
        if ($customerScheme->total_paid_count > 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot delete enrollment with payments recorded.',
            ], 422);
        }
        $customerScheme->delete();
        return response()->json(['status' => 'success', 'message' => 'Enrollment deleted.']);
    }

    // ─────────────────────────────────────────────────────────
    //  PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────
    private function calcEndDate(Carbon $start, string $mode, int $durationMonths): Carbon
    {
        return match($mode) {
            'weekly' => $start->copy()->addWeeks($durationMonths * 4),
            'daily'  => $start->copy()->addDays($durationMonths * 30),
            default  => $start->copy()->addMonths($durationMonths),
        };
    }

    private function calcNextDue(Carbon $payDate, string $mode): Carbon
    {
        return match($mode) {
            'weekly'  => $payDate->copy()->addWeek(),
            'daily'   => $payDate->copy()->addDay(),
            default   => $payDate->copy()->addMonth(),
        };
    }

    private function rowData(CustomerScheme $e): array
    {
        return [
            'id'                     => $e->id,
            'enrollment_no'          => $e->enrollment_no,
            'customer_name'          => $e->customer->name ?? '—',
            'customer_code'          => $e->customer->code ?? '—',
            'customer_phone'         => $e->customer->phone ?? '—',
            'scheme_name'            => $e->scheme->scheme_name ?? '—',
            'scheme_type_label'      => $e->scheme->scheme_type_label ?? '—',
            'type_color'             => $e->scheme->type_color ?? '#6b7280',
            'installment_amount'     => $e->installment_amount,
            'payment_mode'           => $e->payment_mode,
            'duration_months'        => $e->duration_months,
            'bonus_months'           => $e->bonus_months,
            'total_months'           => $e->total_months,
            'total_paid_count'       => $e->total_paid_count,
            'total_paid_amount'      => $e->total_paid_amount,
            'remaining_installments' => $e->remaining_installments,
            'progress_percent'       => $e->progress_percent,
            'gold_accumulated_gm'    => $e->gold_accumulated_gm,
            'cash_accumulated'       => $e->cash_accumulated,
            'accumulation_mode'      => $e->accumulation_mode,
            'start_date'             => $e->start_date?->format('d M Y'),
            'next_due_date'          => $e->next_due_date?->format('d M Y'),
            'expected_end_date'      => $e->expected_end_date?->format('d M Y'),
            'is_overdue'             => $e->is_overdue,
            'status'                 => $e->status,
            'status_label'           => $e->status_label,
            'status_badge_class'     => $e->status_badge_class,
        ];
    }

    public function receipt(CustomerScheme $customerScheme, Request $request)
{
    $customerScheme->load([
        'customer',
        'scheme',
        'payments' => fn($q) => $q->orderBy('installment_no'),
        'createdBy',
    ]);

    // Allow forced print for any status (e.g. ?force=1 from show page)
    $allowedStatuses = ['completed', 'closed_early'];
    if (!in_array($customerScheme->status, $allowedStatuses) && !$request->boolean('force')) {
        return redirect()
            ->route('customer_schemes.show', $customerScheme)
            ->with('error', 'Receipt is only available for completed or closed enrollments.');
    }

    // Get today's gold rate for current value calculation
    $todayRate = null;
    if ($customerScheme->gold_purity) {
        $todayRate = \App\Models\DailyRate::getTodayRate($customerScheme->gold_purity);
    }

    $singlePayment = $request->integer('pay_id')
    ? $customerScheme->payments->firstWhere('id', $request->integer('pay_id'))
    : null;

 return view('customer_schemes.receipt', compact('customerScheme', 'todayRate', 'singlePayment'))
    ->with('enrollment', $customerScheme); // alias for cleaner blade variable
}

// ─────────────────────────────────────────────────────────
//  CLOSE FULL (Force complete the entire scheme at once)
// ─────────────────────────────────────────────────────────
// public function closeFull(Request $request, CustomerScheme $customerScheme)
// {
//     $request->validate([
//         'closure_notes'     => 'nullable|string',
//         'settlement_amount' => 'nullable|numeric|min:0',
//         'close_date'        => 'required|date',
//     ]);

//     if ($customerScheme->status !== 'active') {
//         return response()->json([
//             'status'  => 'error',
//             'message' => 'This enrollment is not active.',
//         ], 422);
//     }

//     $closeDate = Carbon::parse($request->close_date);

//     $customerScheme->update([
//         'status'          => 'completed',
//         'closure_reason'  => $request->closure_notes ?? 'Closed in full by admin.',
//         'penalty_amount'  => 0,
//         'actual_end_date' => $closeDate,
//         // Mark all remaining installments as done
//         'total_paid_count' => $customerScheme->total_months,
//         'next_due_date'    => null,
//     ]);

//     return response()->json([
//         'status'  => 'success',
//         'message' => '🎉 Scheme closed in full successfully!',
//     ]);
// }

public function closeFull(Request $request, CustomerScheme $customerScheme)
{
    $request->validate([
        'closure_notes'     => 'nullable|string',
        'settlement_amount' => 'required|numeric|min:1',
        'close_date'        => 'required|date',
        'payment_method'    => 'required|in:cash,upi,card,bank_transfer,cheque,other',
        'reference_no'      => 'nullable|string|max:100',
    ]);
 
    if ($customerScheme->status !== 'active') {
        return response()->json([
            'status'  => 'error',
            'message' => 'This enrollment is not active.',
        ], 422);
    }
 
    $closeDate      = Carbon::parse($request->close_date);
    $paidCount      = $customerScheme->total_paid_count;
    $totalMonths    = $customerScheme->total_months;        // e.g. 12 (11 + 1 bonus)
    $durationMonths = $customerScheme->duration_months;     // e.g. 11 (customer pays)
    $instAmt        = (float) $customerScheme->installment_amount;
 
    // Months customer still needs to pay (excluding already paid and bonus months)
    $remainingCustomer = max(0, $durationMonths - $paidCount);
 
    // Split settlement amount across remaining customer months
    $perInstallment = $remainingCustomer > 0
        ? round($request->settlement_amount / $remainingCustomer, 2)
        : 0;
 
    $totalCash = 0;
 
    // ── Step 1: Individual records for each remaining CUSTOMER month ──
    for ($i = $paidCount + 1; $i <= $durationMonths; $i++) {
        // Last installment absorbs any rounding difference
        $thisAmt = ($i === $durationMonths && $remainingCustomer > 1)
            ? round($request->settlement_amount - ($perInstallment * ($remainingCustomer - 1)), 2)
            : $perInstallment;
 
        $cashCredit = $customerScheme->accumulates_cash ? $thisAmt : 0;
        $totalCash += $cashCredit;
 
        CustomerSchemePayment::create([
            'customer_scheme_id'  => $customerScheme->id,
            'contact_id'          => $customerScheme->contact_id,
            'installment_no'      => $i,
            'payment_date'        => $closeDate,
            'due_date'            => $customerScheme->next_due_date,
            'amount_paid'         => $thisAmt,
            'payment_method'      => $request->payment_method,
            'reference_no'        => $request->reference_no,
            'gold_rate_per_gram'  => null,
            'gold_grams_credited' => 0,
            'cash_credited'       => $cashCredit,
            'is_late'             => false,
            'late_days'           => 0,
            'status'              => 'paid',
            'notes'               => 'Single-shot full closure. ' . ($request->closure_notes ?? ''),
            'collected_by'        => auth()->id(),
        ]);
    }
 
    // ── Step 2: FREE bonus month records (₹0 from customer, store credit) ──
    for ($i = $durationMonths + 1; $i <= $totalMonths; $i++) {
        $cashCredit = $customerScheme->accumulates_cash ? $instAmt : 0;
        $totalCash += $cashCredit;
 
        CustomerSchemePayment::create([
            'customer_scheme_id'  => $customerScheme->id,
            'contact_id'          => $customerScheme->contact_id,
            'installment_no'      => $i,
            'payment_date'        => $closeDate,
            'due_date'            => null,
            'amount_paid'         => $instAmt,   // bonus value credited by store
            'payment_method'      => 'other',
            'reference_no'        => 'BONUS',
            'gold_rate_per_gram'  => null,
            'gold_grams_credited' => 0,
            'cash_credited'       => $cashCredit,
            'is_late'             => false,
            'late_days'           => 0,
            'status'              => 'paid',
            'notes'               => 'Bonus month — credited by store.',
            'collected_by'        => auth()->id(),
        ]);
    }
 
    // ── Step 3: Mark enrollment completed ──
    $customerScheme->update([
        'status'              => 'completed',
        'closure_reason'      => $request->closure_notes ?? 'Closed in full (single shot).',
        'penalty_amount'      => 0,
        'actual_end_date'     => $closeDate,
        'total_paid_count'    => $totalMonths,
        'total_paid_amount'   => $customerScheme->total_paid_amount + $request->settlement_amount,
        'gold_accumulated_gm' => $customerScheme->gold_accumulated_gm,
        'cash_accumulated'    => $customerScheme->cash_accumulated + $totalCash,
        'next_due_date'       => null,
    ]);
 
    return response()->json([
        'status'  => 'success',
        'message' => '🎉 Scheme closed in full! All installments marked complete.',
    ]);
}

}