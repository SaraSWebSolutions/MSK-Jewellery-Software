<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\BusinessLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    // ✅ Index
    public function index()
    {
        $users = User::with(['roles', 'businessLocation'])->latest()->get();
        return view('users.index', compact('users'));
    }

    // ✅ Create
    public function create()
    {
        $roles     = Role::all();
        $locations = BusinessLocation::where('status', 'active')->get();
        return view('users.create', compact('roles', 'locations'));
    }

    // ✅ Store
    public function store(Request $request)
    {
        $request->validate([
            'name'                 => 'required|string|max:255',
            'email'                => 'nullable|email|unique:users,email',
            'phone'                => 'nullable|string|max:20',
            'password'             => 'required|min:6|confirmed',
            'role'                 => 'required|exists:roles,name',
            'status'               => 'required|in:active,inactive',
            'business_location_id' => 'nullable|exists:business_locations,id',
        ]);

        $user = User::create([
            'name'                 => $request->name,
            'email'                => $request->email,
            'phone'                => $request->phone,
            'password'             => Hash::make($request->password),
            'status'               => $request->status,
            'business_location_id' => $request->business_location_id ?: null,
        ]);

        $user->assignRole($request->role);

        return response()->json([
            'status'   => 'success',
            'message'  => 'User created successfully! 🎉',
            'redirect' => route('users.index'),
        ]);
    }

    // ✅ Show
    public function show(User $user)
    {
        $user->load(['roles', 'businessLocation']);
        return view('users.view', compact('user'));
    }

    // ✅ Edit
    public function edit(User $user)
    {
        $roles     = Role::all();
        $locations = BusinessLocation::where('status', 'active')->get();
        return view('users.edit', compact('user', 'roles', 'locations'));
    }

    // ✅ Update
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name'                 => 'required|string|max:255',
            'email'                => 'nullable|email|unique:users,email,' . $user->id,
            'phone'                => 'nullable|string|max:20',
            'password'             => 'nullable|min:6|confirmed',
            'role'                 => 'required|exists:roles,name',
            'status'               => 'required|in:active,inactive',
            'business_location_id' => 'nullable|exists:business_locations,id',
        ]);

        $user->update([
            'name'                 => $request->name,
            'email'                => $request->email,
            'phone'                => $request->phone,
            'status'               => $request->status,
            'business_location_id' => $request->business_location_id ?: null,
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        $user->syncRoles($request->role);

        return response()->json([
            'status'   => 'success',
            'message'  => 'User updated successfully! ✅',
            'redirect' => route('users.index'),
        ]);
    }

    // ✅ Delete
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You cannot delete yourself!',
            ], 403);
        }

        $user->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'User deleted successfully!',
        ]);
    }
}