<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_is_accessible(): void
    {
        $this->get(route('password.request'))->assertOk();
    }

    public function test_password_reset_link_is_sent_for_existing_user(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'security@example.com',
        ]);

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_password_reset_updates_password_and_remember_token(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => 'Current-Password1!',
        ]);
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'New-Password1!',
            'password_confirmation' => 'New-Password1!',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('New-Password1!', $user->password));
        $this->assertNotNull($user->remember_token);
    }

    public function test_registration_requires_email_verification_before_app_access(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);

        $this->withSession(['math_captcha_result' => 10])
            ->post(route('register.submit'), [
                'name' => 'New Member',
                'username' => 'new-member',
                'email' => 'new-member@example.com',
                'department' => 'IT',
                'password' => 'Valid-Password1!',
                'password_confirmation' => 'Valid-Password1!',
                'captcha_answer' => 10,
            ])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status');

        $user = User::query()->where('email', 'new-member@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);
        $this->assertFalse($user->is_2fa_enabled);
        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verify your email')
            ->assertSee('Resend verification email');
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_valid_verification_link_unlocks_the_account(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_unsigned_verification_link_does_not_verify_the_account(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)
            ->get(route('verification.verify', [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]))
            ->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_unverified_user_can_resend_verification_email(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_user_cannot_resend_when_email_delivery_is_disabled(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_registration_fails_when_email_delivery_is_disabled(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);

        $this->withSession(['math_captcha_result' => 10])
            ->post(route('register.submit'), [
                'name' => 'New Member',
                'username' => 'new-member',
                'email' => 'new-member@example.com',
                'department' => 'IT',
                'password' => 'Valid-Password1!',
                'password_confirmation' => 'Valid-Password1!',
                'captcha_answer' => 10,
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'new-member@example.com']);
        Notification::assertNothingSent();
    }

    public function test_account_locks_after_five_failed_logins(): void
    {
        $user = User::factory()->create([
            'username' => 'locked-user',
            'password' => Hash::make('Correct-Password1!'),
        ]);

        $this->withSession(['math_captcha_result' => 10]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'username' => 'locked-user',
                'password' => 'Wrong-Password1!',
                'captcha_answer' => 10,
            ]);
        }

        $user->refresh();

        $this->assertSame(5, $user->failed_login_attempts);
        $this->assertTrue($user->locked_until->isFuture());

        $this->post('/login', [
            'username' => 'locked-user',
            'password' => 'Correct-Password1!',
            'captcha_answer' => 10,
        ])->assertSessionHasErrors('username');
    }
}
