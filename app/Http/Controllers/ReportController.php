<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'role' => 'nullable|in:admin,manager,staff,guest',
            'department' => 'nullable|string|max:255',
            'is_active' => 'nullable|in:0,1',
            'action_type' => 'nullable|string|max:100',
            'search' => 'nullable|string|max:255',
        ]);

        $usersQuery = $this->applyUserFilters(User::query(), $validated);
        $auditQuery = $this->applyAuditFilters(
            AuditTrail::query()->with('user'),
            $validated
        );

        $users = $usersQuery->orderBy('name')->paginate(15, ['*'], 'users_page')
            ->appends($request->query());
        $auditTrails = $auditQuery->orderByDesc('created_at')->paginate(15, ['*'], 'audit_page')
            ->appends($request->query());

        $departments = User::query()
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');
        $actionTypes = AuditTrail::query()
            ->distinct()
            ->orderBy('action_type')
            ->pluck('action_type');

        return view('admin.reports.index', compact(
            'users',
            'auditTrails',
            'departments',
            'actionTypes'
        ));
    }

    public function exportUsers(Request $request): StreamedResponse
    {
        $validated = $this->validateUserFilters($request);
        $users = $this->applyUserFilters(User::query(), $validated)
            ->orderBy('name')
            ->get();

        $this->logExport('User Report CSV', $request);

        $filename = 'user-report-'.now()->format('Y-m-d_H-i-s').'.csv';

        return response()->streamDownload(function () use ($users) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Full Name', 'Username', 'Email', 'Department', 'Role', 'Status', 'Created At']);

            foreach ($users as $user) {
                fputcsv($output, [
                    $this->csvSafe($user->name),
                    $this->csvSafe($user->username),
                    $this->csvSafe($user->email),
                    $this->csvSafe($user->department),
                    $this->csvSafe($user->role),
                    $user->is_active ? 'Active' : 'Inactive',
                    $user->created_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportAudit(Request $request): StreamedResponse
    {
        $validated = $this->validateAuditFilters($request);
        $auditTrails = $this->applyAuditFilters(AuditTrail::query()->with('user'), $validated)
            ->orderByDesc('created_at')
            ->get();

        $this->logExport('Audit Trail Report CSV', $request);

        $filename = 'audit-trail-report-'.now()->format('Y-m-d_H-i-s').'.csv';

        return response()->streamDownload(function () use ($auditTrails) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Timestamp', 'Full Name', 'Username', 'Department', 'Action Type', 'Description', 'IP Address']);

            foreach ($auditTrails as $log) {
                fputcsv($output, [
                    $log->created_at?->format('Y-m-d H:i:s'),
                    $this->csvSafe($log->user?->name),
                    $this->csvSafe($log->user?->username),
                    $this->csvSafe($log->user?->department),
                    $this->csvSafe($log->action_type),
                    $this->csvSafe($log->description),
                    $this->csvSafe($log->ip_address),
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printUsers(Request $request)
    {
        $validated = $this->validateUserFilters($request);
        $users = $this->applyUserFilters(User::query(), $validated)
            ->orderBy('name')
            ->get();

        $this->logExport('User Report Print/PDF', $request);

        return view('admin.reports.print-users', compact('users', 'validated'));
    }

    public function printAudit(Request $request)
    {
        $validated = $this->validateAuditFilters($request);
        $auditTrails = $this->applyAuditFilters(AuditTrail::query()->with('user'), $validated)
            ->orderByDesc('created_at')
            ->get();

        $this->logExport('Audit Trail Report Print/PDF', $request);

        return view('admin.reports.print-audit', compact('auditTrails', 'validated'));
    }

    private function validateUserFilters(Request $request): array
    {
        return $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'role' => 'nullable|in:admin,manager,staff,guest',
            'department' => 'nullable|string|max:255',
            'is_active' => 'nullable|in:0,1',
            'search' => 'nullable|string|max:255',
        ]);
    }

    private function validateAuditFilters(Request $request): array
    {
        return $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'action_type' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:255',
            'search' => 'nullable|string|max:255',
        ]);
    }

    private function applyUserFilters($query, array $validated)
    {
        if (! empty($validated['from'])) {
            $query->whereDate('created_at', '>=', $validated['from']);
        }
        if (! empty($validated['to'])) {
            $query->whereDate('created_at', '<=', $validated['to']);
        }
        if (! empty($validated['role'])) {
            $query->where('role', $validated['role']);
        }
        if (! empty($validated['department'])) {
            $query->where('department', $validated['department']);
        }
        if (isset($validated['is_active']) && $validated['is_active'] !== '') {
            $query->where('is_active', (bool) $validated['is_active']);
        }
        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($innerQuery) use ($search) {
                $innerQuery->where('name', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $query;
    }

    private function applyAuditFilters($query, array $validated)
    {
        if (! empty($validated['from'])) {
            $query->whereDate('created_at', '>=', $validated['from']);
        }
        if (! empty($validated['to'])) {
            $query->whereDate('created_at', '<=', $validated['to']);
        }
        if (! empty($validated['action_type'])) {
            $query->where('action_type', $validated['action_type']);
        }
        if (! empty($validated['department'])) {
            $query->whereHas('user', function ($userQuery) use ($validated) {
                $userQuery->where('department', $validated['department']);
            });
        }
        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($innerQuery) use ($search) {
                $innerQuery->where('description', 'like', '%'.$search.'%')
                    ->orWhere('ip_address', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('username', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
            });
        }

        return $query;
    }

    private function csvSafe(?string $value): string
    {
        $value = (string) $value;
        $trimmed = ltrim($value);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function logExport(string $description, Request $request): void
    {
        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Report Export',
            'description' => $description.' generated.',
            'ip_address' => $request->ip(),
        ]);
    }
}
