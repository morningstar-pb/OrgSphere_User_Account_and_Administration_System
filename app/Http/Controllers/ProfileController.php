<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', ['user' => Auth::user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'department' => 'nullable|string|max:255',
        ]);

        $emailChanged = $user->email !== $validated['email'];
        if ($emailChanged && config('mail.default') !== 'smtp') {
            return back()
                ->withErrors(['email' => 'Email verification is unavailable. Please contact an administrator.'])
                ->withInput();
        }

        $user->fill($validated);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => 'Transaction',
            'description' => 'Updated profile information.',
            'ip_address' => $request->ip(),
        ]);

        $message = $emailChanged
            ? 'Profile updated. Verify your new email address to continue using the system.'
            : 'Profile information updated successfully.';

        return back()->with('success', $message);
    }

    public function changePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ]);

        $user->password = Hash::make($validated['password']);
        $user->failed_login_attempts = 0;
        $user->locked_until = null;
        $user->save();

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => 'Security',
            'description' => 'Changed account password.',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Password changed successfully.');
    }

    public function updatePicture(Request $request)
    {
        $request->validate([
            'profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = Auth::user();

        // Delete old picture if not default
        if ($user->profile_picture !== 'default.png') {
            $oldPath = public_path('profile_pictures/'.$user->profile_picture);
            if (file_exists($oldPath)) {
                unlink($oldPath);
            }
        }

        $file = $request->file('profile_picture');
        $filename = 'user_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
        $file->move(public_path('profile_pictures'), $filename);

        $user->update(['profile_picture' => $filename]);

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => 'Transaction',
            'description' => 'Updated profile picture',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Profile picture updated successfully.');
    }

    public function toggleTheme(Request $request)
    {
        $user = Auth::user();
        $newTheme = $user->theme === 'light' ? 'dark' : 'light';
        $user->update(['theme' => $newTheme]);

        return response()->json(['success' => true, 'theme' => $newTheme]);
    }
}
