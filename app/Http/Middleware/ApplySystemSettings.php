<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ApplySystemSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = Schema::hasTable('system_settings')
            ? SystemSetting::query()->pluck('value', 'key')->all()
            : [];
        $logoPath = $settings['system_logo'] ?? 'images/system-logo.png';
        $logoUrl = str_starts_with($logoPath, 'images/')
            ? asset($logoPath)
            : asset('storage/'.$logoPath);

        config([
            'app.name' => $settings['system_name'] ?? config('app.name'),
            'branding.logo_url' => $logoUrl,
            'security.captcha_enabled' => ($settings['captcha_enabled'] ?? '1') === '1',
            'security.two_factor_enabled' => ($settings['two_factor_enabled'] ?? '1') === '1',
        ]);

        if (($settings['email_enabled'] ?? null) === '1') {
            $mailConfig = [
                'mail.default' => 'smtp',
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.scheme' => 'smtp',
                'mail.mailers.smtp.host' => $settings['mail_host'] ?? config('mail.mailers.smtp.host'),
                'mail.mailers.smtp.port' => (int) ($settings['mail_port'] ?? config('mail.mailers.smtp.port')),
                'mail.mailers.smtp.username' => $settings['mail_username'] ?? config('mail.mailers.smtp.username'),
                'mail.from.address' => $settings['mail_from_address'] ?? config('mail.from.address'),
                'mail.from.name' => $settings['mail_from_name'] ?? config('app.name'),
            ];

            if (! empty($settings['mail_password'])) {
                $mailConfig['mail.mailers.smtp.password'] = Crypt::decryptString($settings['mail_password']);
            }

            config($mailConfig);
        } elseif (($settings['email_enabled'] ?? null) === '0') {
            config(['mail.default' => 'log']);
        }

        View::share('systemSettings', $settings);

        return $next($request);
    }
}
