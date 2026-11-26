<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        // Generate Math CAPTCHA numbers
        $num1 = rand(1, 10);
        $num2 = rand(1, 10);
        session(['math_captcha_result' => $num1 + $num2]);

        return view('auth.login', compact('num1', 'num2'));
    }

    public function login(Request $request)
    {
        $rules = [
            'username' => 'required|string',
            'password' => 'required|string',
        ];
        if (config('security.captcha_enabled', true)) {
            $rules['captcha_answer'] = 'required|numeric';
        }
        $request->validate($rules);

        $expectedCaptcha = session('math_captcha_result');
        if (config('security.captcha_enabled', true) &&
            (! $expectedCaptcha || (int) $request->captcha_answer !== (int) $expectedCaptcha)) {
            return back()->withErrors(['captcha_answer' => 'Incorrect Math CAPTCHA answer. Please try again.'])->withInput();
        }

        $user = User::where('username', $request->username)->first();

        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            return back()->withErrors([
                'username' => 'Your account is locked until '.$user->locked_until->format('h:i A').'.',
            ])->withInput();
        }

        if ($user && $user->locked_until && ! $user->locked_until->isFuture()) {
            $user->locked_until = null;
            $user->failed_login_attempts = 0;
            $user->save();
        }

        if (! $user || ! Hash::check($request->password, $user->password)) {
            AuditTrail::create([
                'user_id' => $user ? $user->id : null,
                'action_type' => 'Failed Login',
                'description' => 'Failed login attempt for username: '.$request->username,
                'ip_address' => $request->ip(),
            ]);

            if ($user) {
                $user->failed_login_attempts = ($user->failed_login_attempts ?? 0) + 1;

                if ($user->failed_login_attempts >= 5) {
                    $user->locked_until = now()->addMinutes(5);
                    $user->save();

                    AuditTrail::create([
                        'user_id' => $user->id,
                        'action_type' => 'Security',
                        'description' => 'Account locked for 5 minutes after 5 failed login attempts.',
                        'ip_address' => $request->ip(),
                    ]);

                    return back()->withErrors([
                        'username' => 'Your account is locked for 5 minutes due to multiple failed login attempts.',
                    ])->withInput();
                }

                $user->save();
            }

            return back()->withErrors(['username' => 'Invalid credentials provided.'])->withInput();
        }

        // Check if account is active
        if (! $user->is_active) {
            return back()->withErrors(['username' => 'Your account has been deactivated. Please contact an administrator.']);
        }

        session()->forget([
            'auth_user_id',
            'email_otp_hash',
            'email_otp_user_id',
            'email_otp_expires_at',
        ]);

        // Check if 2FA is enabled
        if (
            config('security.two_factor_enabled', true)
            && $user->is_2fa_enabled
            && ! empty($user->google2fa_secret)
        ) {
            session(['auth_user_id' => $user->id]);

            return redirect()->route('2fa.verify');
        }

        // Log user in if 2FA is not enabled
        $user->failed_login_attempts = 0;
        $user->locked_until = null;
        $user->save();

        Auth::login($user, $request->boolean('remember'));
        session(['2fa_verified' => true]);

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => 'Login',
            'description' => 'User successfully logged in.',
            'ip_address' => $request->ip(),
        ]);

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended('/dashboard');
    }

    public function showRegister()
    {
        // Generate Math CAPTCHA numbers for register view
        $num1 = rand(1, 10);
        $num2 = rand(1, 10);
        session(['math_captcha_result' => $num1 + $num2]);

        return view('auth.register', compact('num1', 'num2'));
    }

    public function register(Request $request)
    {
        $rules = [
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'department' => 'required|string|max:255', // Added validation for department input
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ];
        if (config('security.captcha_enabled', true)) {
            $rules['captcha_answer'] = 'required|numeric';
        }
        $request->validate($rules);

        $expectedCaptcha = session('math_captcha_result');
        if (config('security.captcha_enabled', true) &&
            (! $expectedCaptcha || (int) $request->captcha_answer !== (int) $expectedCaptcha)) {
            return back()->withErrors(['captcha_answer' => 'Incorrect Math CAPTCHA answer. Please try again.'])->withInput();
        }

        if (config('mail.default') !== 'smtp') {
            return back()
                ->withErrors(['email' => 'Email verification is unavailable. Please contact an administrator.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        $user = User::create([
            'name' => $request->name, // Satisfies database 'name' column constraint
            'username' => $request->username,
            'email' => $request->email,
            'department' => $request->department, // Saves department input to database
            'password' => Hash::make($request->password),
            'role' => 'guest',
            'is_active' => true,
        ]);

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => 'Register',
            'description' => 'New user registered: '.$user->username,
            'ip_address' => $request->ip(),
        ]);

        event(new Registered($user));
        Auth::login($user);

        return redirect()->route('verification.notice')
            ->with('status', 'Registration successful. Check your email to verify your account.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditTrail::create([
                'user_id' => Auth::id(),
                'action_type' => 'Logout',
                'description' => 'User logged out.',
                'ip_address' => $request->ip(),
            ]);
        }

        // Force logout and fully clear and flush session data
        Auth::guard('web')->logout();

        $request->session()->flush();
        $request->session()->regenerate(true);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Return with explicit cache-busting headers directly on the redirect response
        return redirect('/login')
            ->with('success', 'You have been successfully logged out.')
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 26 Jul 1997 05:00:00 GMT');
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('profile_picture')) {
            if ($user->profile_picture && file_exists(public_path('storage/'.$user->profile_picture))) {
                @unlink(public_path('storage/'.$user->profile_picture));
            }

            $path = $request->file('profile_picture')->store('profile_pictures', 'public');
            $user->profile_picture = $path;
            $user->save();

            AuditTrail::create([
                'user_id' => $user->id,
                'action_type' => 'Profile Updated',
                'description' => 'User updated their profile picture.',
                'ip_address' => $request->ip(),
            ]);
        }

        return back()->with('success', 'Profile picture updated successfully!');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $status = PasswordBroker::sendResetLink($request->only('email'));

        if ($status === PasswordBroker::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ]);

        $status = PasswordBroker::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                ]);
                $user->remember_token = Str::random(60);
                $user->save();

                event(new PasswordReset($user));

                AuditTrail::create([
                    'user_id' => $user->id,
                    'action_type' => 'Security',
                    'description' => 'Password reset completed successfully.',
                    'ip_address' => request()->ip(),
                ]);
            }
        );

        if ($status === PasswordBroker::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', __($status));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
