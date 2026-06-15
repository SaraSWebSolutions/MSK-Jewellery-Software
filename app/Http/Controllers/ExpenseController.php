<?php
// app/Http/Controllers/ExpenseController.php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ExpenseController extends Controller
{
    private function rules(bool $isUpdate = false): array
    {
        return [
            'expense_category_id' => 'required|exists:expense_categories,id',
            'title'               => 'required|string|max:200',
            'amount'              => 'required|numeric|min:0.01',
            'expense_date'        => 'required|date',
            'payment_method'      => 'required|in:cash,bank_transfer,cheque,upi,card,other',
            'reference_no'        => 'nullable|string|max:100',
            'cheque_no'           => 'nullable|string|max:50',
            'bank_name'           => 'nullable|string|max:100',
            'vendor_name'         => 'nullable|string|max:150',
            'description'         => 'nullable|string',
            'status'              => 'nullable|in:pending,approved,rejected,paid',
            'notes'               => 'nullable|string',
        ];
    }

    // ── Index ─────────────────────────────────────────────────────────
    public function index()
    {
        $expenses   = Expense::with(['category', 'createdBy'])->latest('expense_date')->latest('id')->get();
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();

        // Stats
        $thisMonth     = now()->startOfMonth()->toDateString();
        $thisMonthEnd  = now()->endOfMonth()->toDateString();
        $totalThisMonth = Expense::whereBetween('expense_date', [$thisMonth, $thisMonthEnd])
                            ->whereNotIn('status', ['rejected'])->sum('amount');
        $totalAllTime   = Expense::whereNotIn('status', ['rejected'])->sum('amount');
        $pendingCount   = Expense::where('status', 'pending')->count();
        $todayTotal     = Expense::whereDate('expense_date', today())
                            ->whereNotIn('status', ['rejected'])->sum('amount');

        return view('expenses.index', compact(
            'expenses', 'categories',
            'totalThisMonth', 'totalAllTime', 'pendingCount', 'todayTotal'
        ));
    }

    // ── Store ─────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate($this->rules());

        DB::beginTransaction();
        try {
            $expense = Expense::create([
                'expense_category_id' => $request->expense_category_id,
                'title'               => $request->title,
                'amount'              => $request->amount,
                'expense_date'        => $request->expense_date,
                'payment_method'      => $request->payment_method,
                'reference_no'        => $request->reference_no,
                'cheque_no'           => $request->cheque_no,
                'bank_name'           => $request->bank_name,
                'vendor_name'         => $request->vendor_name,
                'description'         => $request->description,
                'status'              => $request->status ?? 'paid',
                'notes'               => $request->notes,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => "Expense {$expense->expense_no} recorded! 🎉",
                'expense' => $expense->load('category', 'createdBy'),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ── Update ────────────────────────────────────────────────────────
    public function update(Request $request, Expense $expense)
    {
        $request->validate($this->rules(true));

        $expense->update([
            'expense_category_id' => $request->expense_category_id,
            'title'               => $request->title,
            'amount'              => $request->amount,
            'expense_date'        => $request->expense_date,
            'payment_method'      => $request->payment_method,
            'reference_no'        => $request->reference_no,
            'cheque_no'           => $request->cheque_no,
            'bank_name'           => $request->bank_name,
            'vendor_name'         => $request->vendor_name,
            'description'         => $request->description,
            'status'              => $request->status ?? $expense->status,
            'notes'               => $request->notes,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Expense updated! ✅',
            'expense' => $expense->fresh(['category', 'createdBy']),
        ]);
    }

    // ── Destroy ───────────────────────────────────────────────────────
    public function destroy(Expense $expense)
    {
        $expense->delete();
        return response()->json(['status' => 'success', 'message' => 'Expense deleted!']);
    }

    // ── Next Expense No ───────────────────────────────────────────────
    public function nextExpenseNo()
    {
        return response()->json(['expense_no' => Expense::generateExpenseNo()]);
    }

    // ══════════════════════════════════════════════════════════════════
    // CATEGORY CRUD
    // ══════════════════════════════════════════════════════════════════

    public function categoriesIndex()
    {
        $categories = ExpenseCategory::withCount('expenses')->latest()->get();
        return view('expenses.categories', compact('categories'));
    }

    public function categoryStore(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:100|unique:expense_categories,name',
            'color'       => 'required|string|max:7',
            'icon'        => 'required|string|max:50',
            'description' => 'nullable|string',
        ]);

        $cat = ExpenseCategory::create($request->only('name', 'color', 'icon', 'description'));
        return response()->json(['status' => 'success', 'message' => "Category '{$cat->name}' created!", 'category' => $cat]);
    }

    public function categoryUpdate(Request $request, ExpenseCategory $expenseCategory)
    {
        $request->validate([
            'name'        => 'required|string|max:100|unique:expense_categories,name,' . $expenseCategory->id,
            'color'       => 'required|string|max:7',
            'icon'        => 'required|string|max:50',
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ]);

        $expenseCategory->update($request->only('name', 'color', 'icon', 'description', 'is_active'));
        return response()->json(['status' => 'success', 'message' => 'Category updated!', 'category' => $expenseCategory->fresh()]);
    }

    public function categoryDestroy(ExpenseCategory $expenseCategory)
    {
        if ($expenseCategory->expenses()->count() > 0) {
            return response()->json(['status' => 'error', 'message' => 'Cannot delete category with existing expenses.'], 422);
        }
        $expenseCategory->delete();
        return response()->json(['status' => 'success', 'message' => 'Category deleted!']);
    }
}