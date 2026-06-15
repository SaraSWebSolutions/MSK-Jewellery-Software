<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\BusinessLocation;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::with(['businessLocation'])->latest()->get();
        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        $locations = BusinessLocation::where('status', 'active')->get();
        $code      = Supplier::generateCode();
        return view('suppliers.create', compact('locations', 'code'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'                 => 'required|string|max:255',
            'code'                 => 'nullable|string|unique:suppliers,code',
            'company_name'         => 'nullable|string|max:255',
            'email'                => 'nullable|email|unique:suppliers,email',
            'phone'                => 'nullable|string|max:20',
            'whatsapp'             => 'nullable|string|max:20',
            'date_of_birth'        => 'nullable|date',
            'gender'               => 'nullable|in:male,female,other',
            'address'              => 'nullable|string',
            'city'                 => 'nullable|string|max:100',
            'state'                => 'nullable|string|max:100',
            'country'              => 'nullable|string|max:100',
            'pincode'              => 'nullable|string|max:20',
            'gstin'                => 'nullable|string|max:20',
            'pan'                  => 'nullable|string|max:20',
            'bank_name'            => 'nullable|string|max:255',
            'bank_account'         => 'nullable|string|max:50',
            'bank_ifsc'            => 'nullable|string|max:20',
            'credit_limit'         => 'nullable|numeric|min:0',
            'opening_balance'      => 'nullable|numeric',
            'notes'                => 'nullable|string',
            'status'               => 'required|in:active,inactive',
            'business_location_id' => 'nullable|exists:business_locations,id',
        ]);

        Supplier::create([
            ...$request->only([
                'name', 'code', 'company_name', 'email', 'phone', 'whatsapp',
                'date_of_birth', 'gender', 'address', 'city', 'state',
                'country', 'pincode', 'gstin', 'pan', 'bank_name',
                'bank_account', 'bank_ifsc', 'credit_limit',
                'opening_balance', 'notes', 'status', 'business_location_id',
            ]),
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Supplier created successfully! 🎉',
            'redirect' => route('suppliers.index'),
        ]);
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['businessLocation', 'createdBy']);
        return view('suppliers.view', compact('supplier'));
    }

    public function edit(Supplier $supplier)
    {
        $locations = BusinessLocation::where('status', 'active')->get();
        return view('suppliers.edit', compact('supplier', 'locations'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'name'                 => 'required|string|max:255',
            'code'                 => 'nullable|string|unique:suppliers,code,' . $supplier->id,
            'company_name'         => 'nullable|string|max:255',
            'email'                => 'nullable|email|unique:suppliers,email,' . $supplier->id,
            'phone'                => 'nullable|string|max:20',
            'whatsapp'             => 'nullable|string|max:20',
            'date_of_birth'        => 'nullable|date',
            'gender'               => 'nullable|in:male,female,other',
            'address'              => 'nullable|string',
            'city'                 => 'nullable|string|max:100',
            'state'                => 'nullable|string|max:100',
            'country'              => 'nullable|string|max:100',
            'pincode'              => 'nullable|string|max:20',
            'gstin'                => 'nullable|string|max:20',
            'pan'                  => 'nullable|string|max:20',
            'bank_name'            => 'nullable|string|max:255',
            'bank_account'         => 'nullable|string|max:50',
            'bank_ifsc'            => 'nullable|string|max:20',
            'credit_limit'         => 'nullable|numeric|min:0',
            'opening_balance'      => 'nullable|numeric',
            'notes'                => 'nullable|string',
            'status'               => 'required|in:active,inactive',
            'business_location_id' => 'nullable|exists:business_locations,id',
        ]);

        $supplier->update($request->only([
            'name', 'code', 'company_name', 'email', 'phone', 'whatsapp',
            'date_of_birth', 'gender', 'address', 'city', 'state',
            'country', 'pincode', 'gstin', 'pan', 'bank_name',
            'bank_account', 'bank_ifsc', 'credit_limit',
            'opening_balance', 'notes', 'status', 'business_location_id',
        ]));

        return response()->json([
            'status'   => 'success',
            'message'  => 'Supplier updated successfully! ✅',
            'redirect' => route('suppliers.index'),
        ]);
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();
        return response()->json([
            'status'  => 'success',
            'message' => 'Supplier deleted successfully!',
        ]);
    }
}