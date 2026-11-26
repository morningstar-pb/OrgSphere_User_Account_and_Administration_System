<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_profile_settings(): void
    {
        $user = new User([
            'name' => 'Test User',
            'username' => 'test-user',
            'email' => 'test@example.com',
            'role' => 'guest',
        ]);
        $user->email_verified_at = now();

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profile Information')
            ->assertSee('Change Password')
            ->assertSee('Two-Factor Authentication')
            ->assertSee('Set up Google Authenticator');
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = new User([
            'password' => Hash::make('Current-Password1!'),
            'role' => 'guest',
        ]);
        $user->email_verified_at = now();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'Incorrect-Password1!',
                'password' => 'New-Password1!',
                'password_confirmation' => 'New-Password1!',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_changing_email_requires_verification_of_the_new_address(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $user = User::factory()->create([
            'name' => 'Test User',
            'username' => 'test-user',
            'email' => 'old@example.com',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Test User',
                'username' => 'test-user',
                'email' => 'new@example.com',
                'department' => 'IT',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'new@example.com',
            'email_verified_at' => null,
        ]);
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_email_change_is_rejected_when_email_delivery_is_disabled(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);
        $user = User::factory()->create([
            'name' => 'Test User',
            'username' => 'test-user',
            'email' => 'old@example.com',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Test User',
                'username' => 'test-user',
                'email' => 'new@example.com',
                'department' => 'IT',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'old@example.com',
        ]);
        Notification::assertNothingSent();
    }
}
