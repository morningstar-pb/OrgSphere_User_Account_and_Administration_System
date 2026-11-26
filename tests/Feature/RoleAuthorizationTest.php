<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_cannot_access_backup_management(): void
    {
        $this->actingAs($this->verifiedUser('manager'))
            ->get(route('admin.backups'))
            ->assertForbidden();
    }

    public function test_manager_cannot_create_users(): void
    {
        $this->actingAs($this->verifiedUser('manager'))
            ->postJson(route('admin.users.store'), [])
            ->assertForbidden();
    }

    public function test_manager_cannot_access_reports(): void
    {
        $this->actingAs($this->verifiedUser('manager'))
            ->get(route('admin.reports.index'))
            ->assertForbidden();
    }

    public function test_manager_cannot_access_system_settings(): void
    {
        $this->actingAs($this->verifiedUser('manager'))
            ->get(route('admin.settings.index'))
            ->assertForbidden();
    }

    public function test_manager_cannot_view_error_logs(): void
    {
        $this->actingAs($this->verifiedUser('manager'))
            ->get(route('admin.logs.errors'))
            ->assertForbidden();
    }

    public function test_admin_can_access_system_settings(): void
    {
        $this->actingAs($this->verifiedUser('admin'))
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('System Branding')
            ->assertSee('Google Authenticator 2FA');
    }

    public function test_staff_cannot_access_admin_user_management(): void
    {
        $this->actingAs($this->verifiedUser('staff'))
            ->get(route('admin.users'))
            ->assertForbidden();
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->actingAs($this->verifiedUser('guest'))
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    private function verifiedUser(string $role): User
    {
        $user = new User(['role' => $role]);
        $user->email_verified_at = now();

        return $user;
    }
}
