<?php

namespace App\Http\Controllers;

use App\Models\BusinessLocation;
use Illuminate\Http\Request;

class BusinessLocationController extends Controller
{
    public function index()
    {
        $locations = BusinessLocation::latest()->get();
        return view('business_locations.index', compact('locations'));
    }

    public function create()
    {
        return view('business_locations.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'code'    => 'required|string|unique:business_locations,code',
            'email'   => 'nullable|email',
            'phone'   => 'nullable|string|max:20',
            'mobile'  => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city'    => 'nullable|string',
            'state'   => 'nullable|string',
            'pincode' => 'nullable|string',
            'gstin'   => 'nullable|string',
            'status'  => 'required|in:active,inactive',
            'is_default' => 'nullable|boolean',
        ]);

        // If this is default, unset others
        if ($request->boolean('is_default')) {
            BusinessLocation::where('is_default', true)->update(['is_default' => false]);
        }

        BusinessLocation::create($request->all());

        return response()->json([
            'status'   => 'success',
            'message'  => 'Business location created successfully! 🎉',
            'redirect' => route('business-locations.index'),
        ]);
    }

    public function show(BusinessLocation $businessLocation)
    {
        $businessLocation->load('users');
        return view('business_locations.view', compact('businessLocation'));
    }

    public function edit(BusinessLocation $businessLocation)
    {
        return view('business_locations.edit', compact('businessLocation'));
    }

    public function update(Request $request, BusinessLocation $businessLocation)
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'code'    => 'required|string|unique:business_locations,code,' . $businessLocation->id,
            'email'   => 'nullable|email',
            'phone'   => 'nullable|string|max:20',
            'mobile'  => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city'    => 'nullable|string',
            'state'   => 'nullable|string',
            'pincode' => 'nullable|string',
            'gstin'   => 'nullable|string',
            'status'  => 'required|in:active,inactive',
            'is_default' => 'nullable|boolean',
        ]);

        if ($request->boolean('is_default')) {
            BusinessLocation::where('id', '!=', $businessLocation->id)
                            ->where('is_default', true)
                            ->update(['is_default' => false]);
        }

        $businessLocation->update($request->all());

        return response()->json([
            'status'   => 'success',
            'message'  => 'Business location updated successfully! ✅',
            'redirect' => route('business-locations.index'),
        ]);
    }

    public function destroy(BusinessLocation $businessLocation)
    {
        if ($businessLocation->is_default) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot delete default location!',
            ], 403);
        }

        $businessLocation->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Location deleted successfully!',
        ]);
    }
}