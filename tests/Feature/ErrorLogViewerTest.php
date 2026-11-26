<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ErrorLogViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_recent_error_entries_without_stack_traces(): void
    {
        $logFileName = 'laravel-test-'.uniqid().'.log';
        $logPath = storage_path('logs/'.$logFileName);
        File::put($logPath, implode(PHP_EOL, [
            '[2026-11-24 04:00:00] testing.ERROR: Sample <script>alert("x")</script>',
            'Stack trace details should not appear in the viewer.',
            '[2026-11-24 04:00:01] testing.INFO: Informational message',
        ]));

        try {
            $admin = User::factory()->create(['role' => 'admin']);

            $this->actingAs($admin)
                ->get(route('admin.logs.errors', ['file' => $logFileName]))
                ->assertOk()
                ->assertSee('&lt;script&gt;alert', false)
                ->assertDontSee('<script>alert', false)
                ->assertDontSee('Stack trace details should not appear')
                ->assertDontSee('Informational message');
        } finally {
            File::delete($logPath);
        }
    }

    public function test_admin_cannot_select_a_file_outside_the_logs_directory(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.logs.errors', ['file' => '..\\.env']))
            ->assertSessionHasErrors('file');
    }
}
