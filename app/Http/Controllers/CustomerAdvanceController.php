<?php

namespace App\Http\Controllers;

use App\Models\CustomerAdvance;
use App\Models\CustomerAdvancePayment;
use App\Models\Contact;
use App\Models\BusinessLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerAdvanceController extends Controller
{
    private function voucherRules(): array
    {
        return [
            'contact_id'           => 'required|exists:contacts,id',
            'business_location_id' => 'nullable|exists:business_locations,id',
            'notes'                => 'nullable|string',
            'status'               => 'nullable|in:pending,partially_used,used,cancelled',
        ];
    }

    private function paymentRules(): array
    {
        return [
            'payment_date'   => 'required|date',
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank_transfer,cheque,upi,card,other',
            'cheque_no'      => 'nullable|string|max:50',
            'bank_name'      => 'nullable|string|max:100',
            'reference_no'   => 'nullable|string|max:100',
            'notes'          => 'nullable|string',
        ];
    }

    // ── Index ─────────────────────────────────────────────────────────
    public function index()
    {
        $advances  = CustomerAdvance::with(['contact', 'businessLocation', 'createdBy', 'payments'])->latest()->get();
        $customers = Contact::whereIn('type', ['customer', 'both'])->where('status', 'active')->orderBy('name')->get(['id', 'name', 'phone', 'code']);
        $locations = BusinessLocation::where('status', 'active')->get();
        return view('customer_advances.index', compact('advances', 'customers', 'locations'));
    }

    // ── Store Voucher + first payment ─────────────────────────────────
    public function store(Request $request)
    {
        $request->validate(array_merge($this->voucherRules(), $this->paymentRules()));

        $contact = Contact::findOrFail($request->contact_id);
        if (!in_array($contact->type, ['customer', 'both'])) {
            return response()->json(['status' => 'error', 'message' => 'Selected contact is not a customer.'], 422);
        }

        DB::beginTransaction();
        try {
            $advance = CustomerAdvance::create([
                'voucher_no'           => CustomerAdvance::generateVoucherNo(),
                'contact_id'           => $request->contact_id,
                'total_amount'         => 0,
                'used_amount'          => 0,
                'business_location_id' => $request->business_location_id,
                'notes'                => $request->notes,
                'status'               => 'pending',
                'created_by'           => auth()->id(),
            ]);

            $payment = CustomerAdvancePayment::create([
                'advance_id'     => $advance->id,
                'payment_date'   => $request->payment_date,
                'amount'         => $request->amount,
                'payment_method' => $request->payment_method,
                'cheque_no'      => $request->cheque_no,
                'bank_name'      => $request->bank_name,
                'reference_no'   => $request->reference_no,
                'notes'          => $request->payment_notes,
                'created_by'     => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status'     => 'success',
                'message'    => "Voucher {$advance->voucher_no} created! 🎉",
                'advance'    => $advance->fresh(['contact', 'payments']),
                'payment_id' => $payment->id,
                'print_url'  => route('customer-advances.payments.receipt', [
                    'customerAdvance' => $advance->id,
                    'payment'         => $payment->id,
                ]),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ── Show ──────────────────────────────────────────────────────────
    public function show(CustomerAdvance $customerAdvance)
    {
        $customerAdvance->load(['contact', 'businessLocation', 'createdBy', 'payments.createdBy']);
        return view('customer_advances.view', compact('customerAdvance'));
    }

    // ── Update Voucher ────────────────────────────────────────────────
    public function update(Request $request, CustomerAdvance $customerAdvance)
    {
        $request->validate($this->voucherRules());
        $customerAdvance->update($request->only(['contact_id', 'business_location_id', 'notes', 'status']));
        return response()->json(['status' => 'success', 'message' => 'Voucher updated! ✅']);
    }

    // ── Destroy Voucher ───────────────────────────────────────────────
    public function destroy(CustomerAdvance $customerAdvance)
    {
        if ($customerAdvance->used_amount > 0) {
            return response()->json(['status' => 'error', 'message' => 'Cannot delete a voucher used in sales.'], 422);
        }
        $customerAdvance->delete();
        return response()->json(['status' => 'success', 'message' => 'Voucher deleted!']);
    }

    // ── Store Payment ─────────────────────────────────────────────────
    public function storePayment(Request $request, CustomerAdvance $customerAdvance)
    {
        $request->validate($this->paymentRules());

        if ($customerAdvance->status === 'cancelled') {
            return response()->json(['status' => 'error', 'message' => 'Cannot add payment to a cancelled voucher.'], 422);
        }

        DB::beginTransaction();
        try {
            $payment = CustomerAdvancePayment::create([
                'advance_id'     => $customerAdvance->id,
                'payment_date'   => $request->payment_date,
                'amount'         => $request->amount,
                'payment_method' => $request->payment_method,
                'cheque_no'      => $request->cheque_no,
                'bank_name'      => $request->bank_name,
                'reference_no'   => $request->reference_no,
                'notes'          => $request->notes,
                'created_by'     => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status'    => 'success',
                'message'   => '₹' . number_format($payment->amount, 2) . ' payment added! ✅',
                'payment'   => $payment->load('createdBy'),
                'advance'   => $customerAdvance->fresh(),
                'print_url' => route('customer-advances.payments.receipt', [
                    'customerAdvance' => $customerAdvance->id,
                    'payment'         => $payment->id,
                ]),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ── Update Payment ────────────────────────────────────────────────
    public function updatePayment(Request $request, CustomerAdvance $customerAdvance, CustomerAdvancePayment $payment)
    {
        $request->validate($this->paymentRules());
        $payment->update($request->only(['payment_date', 'amount', 'payment_method', 'cheque_no', 'bank_name', 'reference_no', 'notes']));

        return response()->json([
            'status'    => 'success',
            'message'   => 'Payment updated! ✅',
            'payment'   => $payment->fresh('createdBy'),
            'advance'   => $customerAdvance->fresh(),
            'print_url' => route('customer-advances.payments.receipt', [
                'customerAdvance' => $customerAdvance->id,
                'payment'         => $payment->id,
            ]),
        ]);
    }

    // ── Delete Payment ────────────────────────────────────────────────
    public function destroyPayment(CustomerAdvance $customerAdvance, CustomerAdvancePayment $payment)
    {
        if ($payment->advance_id !== $customerAdvance->id) {
            return response()->json(['status' => 'error', 'message' => 'Payment not found.'], 404);
        }
        $payment->delete();
        return response()->json([
            'status'  => 'success',
            'message' => 'Payment deleted!',
            'advance' => $customerAdvance->fresh(),
        ]);
    }

    // ── Print Receipt  ← NEW ──────────────────────────────────────────
    public function printReceipt(CustomerAdvance $customerAdvance, CustomerAdvancePayment $payment)
    {
        $customerAdvance->load(['contact', 'businessLocation', 'payments']);
        $payment->load('createdBy');

        $advance          = $customerAdvance;
        $contact          = $customerAdvance->contact;
        $businessLocation = $customerAdvance->businessLocation;

        // Which number payment is this on this voucher?
        $allIds         = $customerAdvance->payments->sortBy('id')->pluck('id')->values();
        $paymentNumber  = $allIds->search($payment->id) + 1;
        $totalPayments  = $allIds->count();

        return view('customer_advances.receipt', compact(
            'advance', 'payment', 'contact',
            'businessLocation', 'paymentNumber', 'totalPayments'
        ));
    }

    // ── Helpers ───────────────────────────────────────────────────────
    public function nextVoucherNo()
    {
        return response()->json(['voucher_no' => CustomerAdvance::generateVoucherNo()]);
    }

    public function getCustomers()
    {
        return response()->json(
            Contact::whereIn('type', ['customer', 'both'])
                ->where('status', 'active')->orderBy('name')
                ->get(['id', 'name', 'phone', 'code'])
        );
    }
}