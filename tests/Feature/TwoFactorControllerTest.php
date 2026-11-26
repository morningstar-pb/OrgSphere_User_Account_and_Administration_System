<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_complete_login_with_a_one_time_email_code(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);

        $user = User::factory()->create([
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
            'is_2fa_enabled' => true,
        ]);

        $this->withSession(['math_captcha_result' => 10])
            ->post(route('login.submit'), [
                'username' => $user->username,
                'password' => 'password',
                'captcha_answer' => 10,
            ])
            ->assertRedirect(route('2fa.verify'))
            ->assertSessionHas('auth_user_id', $user->id);

        $this->post(route('2fa.email.send'))->assertSessionHas('status');

        $code = null;
        Notification::assertSentTo(
            $user,
            LoginOtpNotification::class,
            function (LoginOtpNotification $notification, array $channels) use (&$code): bool {
                $code = $notification->code;

                return in_array('mail', $channels, true);
            }
        );

        $this->assertIsString($code);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotSame($code, session('email_otp_hash'));
        $this->assertTrue(Hash::check($code, session('email_otp_hash')));

        $this->post(route('2fa.verify.submit'), [
            'method' => 'email',
            'code' => $code,
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('2fa_verified', true)
            ->assertSessionMissing('email_otp_hash')
            ->assertSessionMissing('auth_user_id');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $user->id,
            'action_type' => 'Access',
        ]);
    }

    public function test_email_code_cannot_be_requested_when_email_delivery_is_disabled(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);

        $user = User::factory()->create([
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
            'is_2fa_enabled' => true,
        ]);

        $this->withSession(['auth_user_id' => $user->id])
            ->post(route('2fa.email.send'))
            ->assertSessionHasErrors('email_otp')
            ->assertSessionMissing('email_otp_hash');

        Notification::assertNothingSent();
    }

    public function test_google_authenticator_code_still_works_without_a_selected_method(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();
        $user = User::factory()->create([
            'google2fa_secret' => $secret,
            'is_2fa_enabled' => true,
        ]);
        $code = $google2fa->getCurrentOtp($secret);

        $this->withSession(['auth_user_id' => $user->id])
            ->post(route('2fa.verify.submit'), ['code' => $code])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_expired_email_code_is_rejected_and_removed_from_session(): void
    {
        $user = User::factory()->create([
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
            'is_2fa_enabled' => true,
        ]);

        $this->withSession([
            'auth_user_id' => $user->id,
            'email_otp_hash' => Hash::make('123456'),
            'email_otp_user_id' => $user->id,
            'email_otp_expires_at' => now()->subMinute()->timestamp,
        ])->post(route('2fa.verify.submit'), [
            'method' => 'email',
            'code' => '123456',
        ])
            ->assertSessionHasErrors('code')
            ->assertSessionMissing('email_otp_hash');

        $this->assertGuest();
    }

    public function test_email_code_cannot_be_used_for_another_pending_user(): void
    {
        $pendingUser = User::factory()->create([
            'google2fa_secret' => 'PENDINGUSERSECRET',
            'is_2fa_enabled' => true,
        ]);
        $codeOwner = User::factory()->create([
            'google2fa_secret' => 'CODEOWNERSECRET',
            'is_2fa_enabled' => true,
        ]);

        $this->withSession([
            'auth_user_id' => $pendingUser->id,
            'email_otp_hash' => Hash::make('123456'),
            'email_otp_user_id' => $codeOwner->id,
            'email_otp_expires_at' => now()->addMinutes(5)->timestamp,
        ])->post(route('2fa.verify.submit'), [
            'method' => 'email',
            'code' => '123456',
        ])
            ->assertSessionHasErrors('code')
            ->assertSessionMissing('email_otp_hash');

        $this->assertGuest();
    }

    public function test_email_code_resend_is_rate_limited(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);

        $user = User::factory()->create([
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
            'is_2fa_enabled' => true,
        ]);
        RateLimiter::clear('login-email-otp-cooldown:'.$user->id);
        RateLimiter::clear('login-email-otp:'.$user->id);

        $this->withSession(['auth_user_id' => $user->id])
            ->post(route('2fa.email.send'))
            ->assertSessionHas('status');

        $this->post(route('2fa.email.send'))
            ->assertSessionHasErrors('email_otp');

        Notification::assertSentToOnce($user, LoginOtpNotification::class);
    }

    public function test_email_code_verification_is_rate_limited(): void
    {
        $user = User::factory()->create([
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
            'is_2fa_enabled' => true,
        ]);
        RateLimiter::clear('two-factor-verification:'.$user->id);

        $this->withSession([
            'auth_user_id' => $user->id,
            'email_otp_hash' => Hash::make('123456'),
            'email_otp_user_id' => $user->id,
            'email_otp_expires_at' => now()->addMinutes(5)->timestamp,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('2fa.verify.submit'), [
                'method' => 'email',
                'code' => '000000',
            ])->assertSessionHasErrors('code');
        }

        $this->post(route('2fa.verify.submit'), [
            'method' => 'email',
            'code' => '000000',
        ])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertArrayNotHasKey('code', session('_old_input', []));
    }

    public function test_authenticator_secret_does_not_require_2fa_until_user_enables_it(): void
    {
        $user = User::factory()->create([
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
            'is_2fa_enabled' => false,
        ]);

        $this->withSession(['math_captcha_result' => 10])
            ->post(route('login.submit'), [
                'username' => $user->username,
                'password' => 'password',
                'captcha_answer' => 10,
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_enable_authenticator_after_confirming_a_valid_code(): void
    {
        $user = User::factory()->create();
        $google2fa = new Google2FA;

        $this->actingAs($user)->get(route('2fa.enable'))->assertOk();
        $secret = session('pending_2fa_secret');
        $this->assertIsString($secret);

        $this->post(route('2fa.enable.submit'), [
            'code' => $google2fa->getCurrentOtp($secret),
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_2fa_enabled' => true,
            'google2fa_secret' => $secret,
        ]);
    }

    public function test_invalid_authenticator_code_does_not_enable_2fa(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('2fa.enable'))->assertOk();
        $this->post(route('2fa.enable.submit'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_2fa_enabled' => false,
            'google2fa_secret' => null,
        ]);
    }

    public function test_user_can_disable_authenticator_after_confirming_password(): void
    {
        $user = User::factory()->create([
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
            'is_2fa_enabled' => true,
        ]);

        $this->actingAs($user)
            ->post(route('2fa.disable'), ['current_password' => 'password'])
            ->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_2fa_enabled' => false,
            'google2fa_secret' => null,
        ]);
    }

    public function test_user_cannot_disable_authenticator_with_an_incorrect_password(): void
    {
        $user = User::factory()->create([
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
            'is_2fa_enabled' => true,
        ]);

        $this->actingAs($user)
            ->post(route('2fa.disable'), ['current_password' => 'wrong-password'])
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_2fa_enabled' => true,
            'google2fa_secret' => 'TESTAUTHENTICATORSECRET',
        ]);
    }
}
