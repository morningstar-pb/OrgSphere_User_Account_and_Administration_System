<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\JsonResponse;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('created_at', 'desc')->paginate(10);

        return view('users.index', compact('users'));
    }

    // Return just the table partial for AJAX reload
    public function table()
    {
        $users = User::orderBy('created_at', 'desc')->paginate(10);

        return view('users._table', compact('users'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'department' => 'nullable|string|max:255',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'role' => ['required', Rule::in(['admin', 'manager', 'staff', 'guest'])],
            'is_active' => 'sometimes|boolean',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'department' => $validated['department'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Transaction',
            'description' => 'Created user: '.$user->username,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'User created successfully.',
            'user' => $user->only(['id', 'name', 'username', 'email', 'department', 'role', 'is_active']),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user->only([
            'id',
            'name',
            'username',
            'email',
            'department',
            'role',
            'is_active',
        ]));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'department' => 'nullable|string|max:255',
            'password' => ['nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'role' => ['required', Rule::in(['admin', 'manager', 'staff', 'guest'])],
            'is_active' => 'required|boolean',
        ]);

        if ($user->id === Auth::id() && $validated['role'] !== 'admin') {
            return response()->json(['message' => 'You cannot remove your own admin role.'], 422);
        }

        if ($user->id === Auth::id() && ! $request->boolean('is_active')) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
        }

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'department' => $validated['department'] ?? null,
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Transaction',
            'description' => 'Updated user: '.$user->username,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => $user->only(['id', 'name', 'username', 'email', 'department', 'role', 'is_active']),
        ]);
    }

    public function destroy(User $user)
    {
        // Prevent deleting active accounts
        if ($user->is_active) {
            return response()->json(['success' => false, 'message' => 'Cannot delete an active account. Deactivate it first.'], 422);
        }

        // Prevent deleting yourself
        if ($user->id === Auth::id()) {
            return response()->json(['success' => false, 'message' => 'You cannot delete your own account.'], 422);
        }

        $username = $user->username;
        $user->delete();

        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Transaction',
            'description' => 'Deleted user: '.$username,
            'ip_address' => request()->ip(),
        ]);

        return response()->json(['success' => true, 'message' => 'User deleted successfully.']);
    }
}
