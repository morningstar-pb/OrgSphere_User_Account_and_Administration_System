<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Trail Report - {{ config('app.name') }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #212529; margin: 32px; }
        h1 { margin-bottom: 4px; }
        .meta { color: #6c757d; font-size: 12px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border: 1px solid #adb5bd; padding: 5px; text-align: left; vertical-align: top; }
        th { background: #f1f3f5; }
        .toolbar { margin-bottom: 16px; }
        @media print { .toolbar { display: none; } body { margin: 12px; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>
    <h1>Audit Trail Report</h1>
    <div class="meta">
        {{ config('app.name') }} | Generated {{ now()->format('M d, Y h:i:s A') }}
    </div>
    <table>
        <thead>
            <tr>
                <th>Timestamp</th><th>User</th><th>Department</th><th>Action</th><th>Description</th><th>IP Address</th>
            </tr>
        </thead>
        <tbody>
            @forelse($auditTrails as $log)
                <tr>
                    <td>{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? $log->user?->username ?? 'System' }}</td>
                    <td>{{ $log->user?->department ?? 'N/A' }}</td>
                    <td>{{ $log->action_type }}</td>
                    <td>{{ $log->description }}</td>
                    <td>{{ $log->ip_address ?? 'N/A' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No matching records.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
