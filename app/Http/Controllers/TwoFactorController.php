<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function showEnable(Request $request): View|RedirectResponse
    {
        abort_unless(config('security.two_factor_enabled', true), 404);

        $user = Auth::user();
        if ($user->is_2fa_enabled) {
            return redirect()->route('profile.edit')
                ->with('success', 'Google Authenticator 2FA is already enabled.');
        }

        $google2fa = new Google2FA;

        $secret = $request->session()->get('pending_2fa_secret');
        if (! is_string($secret)) {
            $secret = $user->google2fa_secret ?: $google2fa->generateSecretKey();
            $request->session()->put('pending_2fa_secret', $secret);
        }

        // Generate provisioning URL for Google Authenticator
        $g2faUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        // Generate native local SVG QR code (No external API calls needed)
        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);
        $qrCodeSvg = $writer->writeString($g2faUrl);

        return view('auth.enable-2fa', compact('qrCodeSvg', 'secret'));
    }

    public function enable2fa(Request $request): RedirectResponse
    {
        abort_unless(config('security.two_factor_enabled', true), 404);

        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = Auth::user();
        $secret = $request->session()->get('pending_2fa_secret');
        if (! is_string($secret)) {
            return redirect()->route('2fa.enable')
                ->withErrors(['code' => 'Start the authenticator setup before submitting a code.']);
        }

        $google2fa = new Google2FA;

        $valid = $google2fa->verifyKey($secret, $request->code);

        if (! $valid) {
            return back()->withErrors(['code' => 'Invalid verification code. Please try again.']);
        }

        $user->google2fa_secret = $secret;
        $user->is_2fa_enabled = true;
        $user->save();
        $request->session()->forget('pending_2fa_secret');

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => '2FA Enabled',
            'description' => 'User enabled Google Authenticator 2FA.',
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('dashboard')->with('success', 'Google Authenticator 2FA successfully enabled!');
    }

    public function disable2fa(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user = Auth::user();
        $user->is_2fa_enabled = false;
        $user->google2fa_secret = null;
        $user->save();
        $request->session()->forget('pending_2fa_secret');

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => '2FA Disabled',
            'description' => 'User disabled Google Authenticator 2FA.',
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('profile.edit')->with('success', 'Two-factor authentication has been disabled.');
    }

    public function showVerify(): View|RedirectResponse
    {
        abort_unless(config('security.two_factor_enabled', true), 404);

        $user = $this->pendingTwoFactorUser();
        if (! $user || ! $user->is_active || ! $user->is_2fa_enabled || empty($user->google2fa_secret)) {
            $this->clearPendingTwoFactor();

            return redirect()->route('login');
        }

        return view('auth.verify-2fa');
    }

    public function sendEmailOtp(Request $request): RedirectResponse
    {
        abort_unless(config('security.two_factor_enabled', true), 404);

        $user = $this->pendingTwoFactorUser();
        if (! $user || ! $user->is_active || ! $user->is_2fa_enabled || empty($user->google2fa_secret)) {
            $this->clearPendingTwoFactor();

            return redirect()->route('login');
        }

        if (config('mail.default') !== 'smtp' || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return back()
                ->withInput(['method' => 'email'])
                ->withErrors(['email_otp' => 'Email verification is unavailable. Contact an administrator.']);
        }

        $cooldownKey = 'login-email-otp-cooldown:'.$user->getKey();
        if (RateLimiter::increment($cooldownKey, 60) > 1) {
            $seconds = RateLimiter::availableIn($cooldownKey);

            return back()
                ->withInput(['method' => 'email'])
                ->withErrors(['email_otp' => 'Please wait '.$seconds.' seconds before requesting another code.']);
        }

        $sendLimitKey = 'login-email-otp:'.$user->getKey();
        if (RateLimiter::increment($sendLimitKey, 300) > 3) {
            $seconds = RateLimiter::availableIn($sendLimitKey);

            return back()
                ->withInput(['method' => 'email'])
                ->withErrors(['email_otp' => 'Too many codes were requested. Try again in '.$seconds.' seconds.']);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $request->session()->put([
            'email_otp_hash' => Hash::make($code),
            'email_otp_user_id' => $user->getKey(),
            'email_otp_expires_at' => now()->addMinutes(5)->timestamp,
        ]);

        $user->notify(new LoginOtpNotification($code));

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => 'Security',
            'description' => 'Email verification code sent for 2FA login.',
            'ip_address' => $request->ip(),
        ]);

        return back()
            ->withInput(['method' => 'email'])
            ->with('status', 'A verification code has been emailed to the address on your account.');
    }

    public function verify2fa(Request $request): RedirectResponse
    {
        abort_unless(config('security.two_factor_enabled', true), 404);

        $validator = Validator::make($request->all(), [
            'code' => ['required', 'digits:6'],
            'method' => ['sometimes', Rule::in(['authenticator', 'email'])],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput($request->only('method'));
        }

        $user = $this->pendingTwoFactorUser();
        if (! $user || ! $user->is_active || ! $user->is_2fa_enabled || empty($user->google2fa_secret)) {
            $this->clearPendingTwoFactor();

            return redirect()->route('login');
        }

        $verificationKey = 'two-factor-verification:'.$user->getKey();
        if (RateLimiter::increment($verificationKey, 300) > 5) {
            return back()->withErrors([
                'code' => 'Too many verification attempts. Wait five minutes before trying again.',
            ]);
        }

        $method = $validator->validated()['method'] ?? 'authenticator';
        if ($method === 'email') {
            $valid = $this->verifyEmailOtp($user, $validator->validated()['code']);
        } else {
            $google2fa = new Google2FA;
            $valid = $google2fa->verifyKey($user->google2fa_secret, $validator->validated()['code']);
        }

        if (! $valid) {
            return back()->withErrors([
                'code' => 'Invalid or expired verification code. Check the code or request a new email code.',
            ]);
        }

        RateLimiter::clear($verificationKey);
        $user->failed_login_attempts = 0;
        $user->locked_until = null;
        $user->save();
        Auth::login($user);
        $request->session()->regenerate();
        $this->clearPendingTwoFactor();
        $request->session()->put('2fa_verified', true);

        AuditTrail::create([
            'user_id' => $user->id,
            'action_type' => 'Access',
            'description' => 'User successfully logged in with 2FA verification.',
            'ip_address' => $request->ip(),
        ]);

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended('/dashboard');
    }

    private function pendingTwoFactorUser(): ?User
    {
        $userId = session('auth_user_id');
        if (! is_int($userId) && ! (is_string($userId) && ctype_digit($userId))) {
            return null;
        }

        return User::query()->find($userId);
    }

    private function verifyEmailOtp(User $user, string $code): bool
    {
        $hash = session('email_otp_hash');
        $expiresAt = session('email_otp_expires_at');
        $otpUserId = session('email_otp_user_id');

        if (
            ! is_string($hash)
            || ! is_numeric($expiresAt)
            || (int) $expiresAt <= now()->timestamp
            || (string) $otpUserId !== (string) $user->getKey()
        ) {
            session()->forget(['email_otp_hash', 'email_otp_user_id', 'email_otp_expires_at']);

            return false;
        }

        if (! Hash::check($code, $hash)) {
            return false;
        }

        session()->forget(['email_otp_hash', 'email_otp_user_id', 'email_otp_expires_at']);

        return true;
    }

    private function clearPendingTwoFactor(): void
    {
        session()->forget([
            'auth_user_id',
            'email_otp_hash',
            'email_otp_user_id',
            'email_otp_expires_at',
        ]);
    }
}
