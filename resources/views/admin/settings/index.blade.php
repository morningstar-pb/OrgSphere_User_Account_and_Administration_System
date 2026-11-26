@extends('layouts.app')

@section('title', 'System Settings - ' . config('app.name'))

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-sliders-h me-2 text-info"></i>System Settings</h2>
            <p class="text-muted small mb-0">Manage application branding, security, email, and backups.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">Back to dashboard</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header fw-bold"><i class="fas fa-paint-brush me-2"></i>System Branding</div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="system_name" class="form-label">System name</label>
                    <input id="system_name" name="system_name" class="form-control @error('system_name') is-invalid @enderror"
                           value="{{ old('system_name', $settings['system_name'] ?? config('app.name')) }}" required maxlength="100">
                    @error('system_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Used in page titles, the navigation bar, and email sender name unless overridden.</div>
                </div>
                <div class="mb-3">
                    <label for="system_logo" class="form-label">Upload logo</label>
                    <input id="system_logo" type="file" name="system_logo" class="form-control @error('system_logo') is-invalid @enderror"
                           accept="image/png,image/jpeg,image/webp">
                    @error('system_logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">PNG, JPG, or WebP; maximum 2 MB. Leave blank to keep the current logo.</div>
                </div>
                <div class="p-3 bg-body-tertiary rounded">
                    <div class="small text-muted mb-2">Current logo preview</div>
                    <img src="{{ config('branding.logo_url', $defaultLogo) }}" alt="Current system logo" style="max-height: 100px; max-width: 220px;">
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header fw-bold"><i class="fas fa-shield-alt me-2"></i>Security</div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="captcha_enabled" class="form-label">Math CAPTCHA</label>
                    <select id="captcha_enabled" name="captcha_enabled" class="form-select">
                        <option value="1" @selected(old('captcha_enabled', $settings['captcha_enabled'] ?? '1') === '1')>Enabled</option>
                        <option value="0" @selected(old('captcha_enabled', $settings['captcha_enabled'] ?? '1') === '0')>Disabled</option>
                    </select>
                </div>
                <div>
                    <label for="two_factor_enabled" class="form-label">Google Authenticator 2FA</label>
                    <select id="two_factor_enabled" name="two_factor_enabled" class="form-select">
                        <option value="1" @selected(old('two_factor_enabled', $settings['two_factor_enabled'] ?? '1') === '1')>Enabled</option>
                        <option value="0" @selected(old('two_factor_enabled', $settings['two_factor_enabled'] ?? '1') === '0')>Disabled</option>
                    </select>
                    <div class="form-text">When enabled, users can opt in from Profile Settings. Disabling 2FA stops new challenges and setup for all users.</div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header fw-bold"><i class="fas fa-envelope me-2"></i>Email (SMTP)</div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="email_enabled" class="form-label">Outgoing email</label>
                    <select id="email_enabled" name="email_enabled" class="form-select">
                        <option value="1" @selected(old('email_enabled', $settings['email_enabled'] ?? (config('mail.default') === 'smtp' ? '1' : '0')) === '1')>Enabled</option>
                        <option value="0" @selected(old('email_enabled', $settings['email_enabled'] ?? (config('mail.default') === 'smtp' ? '1' : '0')) === '0')>Disabled (mail is logged locally)</option>
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="mail_host" class="form-label">SMTP host</label>
                        <input id="mail_host" name="mail_host" class="form-control" value="{{ old('mail_host', $settings['mail_host'] ?? config('mail.mailers.smtp.host')) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="mail_port" class="form-label">SMTP port</label>
                        <input id="mail_port" type="number" name="mail_port" min="1" max="65535" class="form-control" value="{{ old('mail_port', $settings['mail_port'] ?? config('mail.mailers.smtp.port', 587)) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="mail_username" class="form-label">SMTP login</label>
                        <input id="mail_username" name="mail_username" class="form-control" value="{{ old('mail_username', $settings['mail_username'] ?? config('mail.mailers.smtp.username')) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="mail_password" class="form-label">SMTP key / password</label>
                        <div class="input-group">
                            <input id="mail_password" type="password" name="mail_password" class="form-control" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="mail_password" aria-controls="mail_password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text">
                            @if($smtpPasswordConfigured)
                                A credential is configured. Leave blank to keep it.
                            @else
                                Required to send SMTP mail. Stored encrypted; never displayed.
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="mail_from_address" class="form-label">Verified sender email</label>
                        <input id="mail_from_address" type="email" name="mail_from_address" class="form-control" value="{{ old('mail_from_address', $settings['mail_from_address'] ?? config('mail.from.address')) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="mail_from_name" class="form-label">Sender name</label>
                        <input id="mail_from_name" name="mail_from_name" class="form-control" value="{{ old('mail_from_name', $settings['mail_from_name'] ?? config('mail.from.name', config('app.name'))) }}">
                    </div>
                </div>
                <div class="form-text mt-2">Use the SMTP credentials and verified sender address from your email provider. Credentials are stored encrypted in the settings table.</div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header fw-bold"><i class="fas fa-database me-2"></i>Automatic Backups</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="backup_enabled" class="form-label">Scheduled backups</label>
                        <select id="backup_enabled" name="backup_enabled" class="form-select">
                            <option value="1" @selected(old('backup_enabled', $settings['backup_enabled'] ?? '1') === '1')>Enabled</option>
                            <option value="0" @selected(old('backup_enabled', $settings['backup_enabled'] ?? '1') === '0')>Disabled</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="backup_frequency" class="form-label">Frequency</label>
                        <select id="backup_frequency" name="backup_frequency" class="form-select">
                            <option value="daily" @selected(old('backup_frequency', $settings['backup_frequency'] ?? 'daily') === 'daily')>Daily</option>
                            <option value="weekly" @selected(old('backup_frequency', $settings['backup_frequency'] ?? 'daily') === 'weekly')>Weekly</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="backup_retention_days" class="form-label">Keep backups for (days)</label>
                        <input id="backup_retention_days" type="number" name="backup_retention_days" min="1" max="365"
                               class="form-control" value="{{ old('backup_retention_days', $settings['backup_retention_days'] ?? '30') }}" required>
                    </div>
                </div>
                <div class="form-text mt-2">The scheduler must be running for automatic backups. For local development, run <code>php artisan schedule:work</code>; on a server, configure the operating system scheduler. Manual backups remain available separately.</div>
            </div>
        </div>

        <div class="d-flex justify-content-end mb-5">
            <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-1"></i> Save Settings</button>
        </div>
    </form>
</div>
@endsection
