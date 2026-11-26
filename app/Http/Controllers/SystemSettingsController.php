<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemSettingsController extends Controller
{
    public function index(): View
    {
        $settings = SystemSetting::query()->pluck('value', 'key')->all();

        return view('admin.settings.index', [
            'settings' => $settings,
            'defaultLogo' => asset('images/system-logo.png'),
            'smtpPasswordConfigured' => ! empty($settings['mail_password'])
                || ! empty(config('mail.mailers.smtp.password')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $savedMailPassword = SystemSetting::query()->where('key', 'mail_password')->value('value');
        $mailPasswordConfigured = filled($savedMailPassword)
            || filled(config('mail.mailers.smtp.password'));

        $validated = $request->validate([
            'system_name' => 'required|string|max:100',
            'system_logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'captcha_enabled' => ['required', Rule::in(['0', '1'])],
            'email_enabled' => ['required', Rule::in(['0', '1'])],
            'mail_host' => 'required_if:email_enabled,1|nullable|string|max:255',
            'mail_port' => 'required_if:email_enabled,1|nullable|integer|between:1,65535',
            'mail_username' => 'required_if:email_enabled,1|nullable|string|max:255',
            'mail_password' => [
                'nullable',
                Rule::requiredIf(
                    fn (): bool => $request->input('email_enabled') === '1' && ! $mailPasswordConfigured
                ),
                'string',
                'max:4096',
            ],
            'mail_from_address' => 'required_if:email_enabled,1|nullable|email|max:255',
            'mail_from_name' => 'required_if:email_enabled,1|nullable|string|max:100',
            'two_factor_enabled' => ['required', Rule::in(['0', '1'])],
            'backup_enabled' => ['required', Rule::in(['0', '1'])],
            'backup_frequency' => ['required', Rule::in(['daily', 'weekly'])],
            'backup_retention_days' => 'required|integer|between:1,365',
        ]);

        $oldLogo = SystemSetting::query()->where('key', 'system_logo')->value('value');
        if ($request->hasFile('system_logo')) {
            $newLogo = $request->file('system_logo')->store('system', 'public');
            if ($oldLogo && ! str_starts_with($oldLogo, 'images/')) {
                Storage::disk('public')->delete($oldLogo);
            }
            $validated['system_logo'] = $newLogo;
        }

        $passwordProvided = filled($validated['mail_password'] ?? null);
        foreach ([
            'system_name',
            'system_logo',
            'captcha_enabled',
            'email_enabled',
            'mail_host',
            'mail_port',
            'mail_username',
            'mail_from_address',
            'mail_from_name',
            'two_factor_enabled',
            'backup_enabled',
            'backup_frequency',
            'backup_retention_days',
        ] as $key) {
            if (array_key_exists($key, $validated)) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $validated[$key]]
                );
            }
        }

        if ($passwordProvided) {
            SystemSetting::query()->updateOrCreate(
                ['key' => 'mail_password'],
                ['value' => Crypt::encryptString($validated['mail_password'])]
            );
        }

        config([
            'app.name' => $validated['system_name'],
            'branding.logo_url' => $this->logoUrl($validated['system_logo'] ?? $oldLogo),
        ]);

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action_type' => 'System Settings',
            'description' => 'Updated system settings.',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'System settings saved successfully.');
    }

    private function logoUrl(?string $logoPath): string
    {
        if (! $logoPath || str_starts_with($logoPath, 'images/')) {
            return asset($logoPath ?: 'images/system-logo.png');
        }

        return asset('storage/'.$logoPath);
    }
}
