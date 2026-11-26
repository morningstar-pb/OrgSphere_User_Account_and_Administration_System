<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset your password</title>
</head>
<body style="margin:0; padding:32px 16px; background:#f3f4f6; color:#212529; font-family:Arial,sans-serif;">
    <div style="max-width:620px; margin:0 auto;">
        <div style="text-align:center; padding:16px 0 24px;">
            <img src="{{ $logoUrl }}" alt="{{ $systemName }}" style="max-width:180px; max-height:100px; width:auto;">
        </div>
        <div style="background:#ffffff; border-radius:8px; padding:32px;">
            <h1 style="font-size:22px; margin:0 0 20px;">Reset your password</h1>
            <p style="line-height:1.6;">We received a request to reset the password for your {{ $systemName }} account.</p>
            <p style="text-align:center; margin:28px 0;">
                <a href="{{ $url }}" style="display:inline-block; padding:12px 24px; border-radius:5px; background:#212529; color:#ffffff; text-decoration:none; font-weight:bold;">Reset Password</a>
            </p>
            <p style="line-height:1.6;">This link will expire in {{ $expiresInMinutes }} minutes. If you did not request a password reset, you can ignore this email.</p>
            <p style="line-height:1.6; margin-bottom:0;">Regards,<br>{{ $systemName }}</p>
        </div>
        <p style="text-align:center; color:#6c757d; font-size:12px; margin-top:20px;">&copy; {{ date('Y') }} {{ $systemName }}</p>
    </div>
</body>
</html>
