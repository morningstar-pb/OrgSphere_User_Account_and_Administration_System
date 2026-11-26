<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Report - {{ config('app.name') }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #212529; margin: 32px; }
        h1 { margin-bottom: 4px; }
        .meta { color: #6c757d; font-size: 12px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #adb5bd; padding: 6px; text-align: left; }
        th { background: #f1f3f5; }
        .toolbar { margin-bottom: 16px; }
        @media print { .toolbar { display: none; } body { margin: 12px; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>
    <h1>User Report</h1>
    <div class="meta">
        {{ config('app.name') }} | Generated {{ now()->format('M d, Y h:i:s A') }}
    </div>
    <table>
        <thead>
            <tr>
                <th>Full Name</th><th>Username</th><th>Email</th><th>Department</th><th>Role</th><th>Status</th><th>Created</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $user)
                <tr>
                    <td>{{ $user->name ?? 'N/A' }}</td>
                    <td>{{ $user->username }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->department ?? 'N/A' }}</td>
                    <td>{{ ucfirst($user->role) }}</td>
                    <td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                    <td>{{ $user->created_at?->format('Y-m-d') }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No matching records.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
