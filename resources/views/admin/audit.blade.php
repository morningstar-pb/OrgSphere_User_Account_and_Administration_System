@extends('layouts.app')

@section('title', 'Audit Trail Log - ' . config('app.name'))

@section('content')
<div class="container py-4">
    <div class="row mb-4">
        <div class="col-md-12 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold"><i class="fas fa-history me-2 text-info"></i>System Audit Trail Log</h2>
                <p class="text-muted small mb-0">Track administrative activities, security actions, and user changes across the system.</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="{{ route('admin.audit') }}" method="GET" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <label for="action_type" class="form-label small fw-semibold">Filter by Action Type</label>
                    <select name="action_type" id="action_type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Action Types</option>
                        <option value="Toggle User Status" {{ request('action_type') === 'Toggle User Status' ? 'selected' : '' }}>Toggle User Status</option>
                        <option value="Update Role" {{ request('action_type') === 'Update Role' ? 'selected' : '' }}>Update Role</option>
                        <option value="Delete User" {{ request('action_type') === 'Delete User' ? 'selected' : '' }}>Delete User</option>
                        <option value="Create Backup" {{ request('action_type') === 'Create Backup' ? 'selected' : '' }}>Create Backup</option>
                        <option value="Download Backup" {{ request('action_type') === 'Download Backup' ? 'selected' : '' }}>Download Backup</option>
                        <option value="Delete Backup" {{ request('action_type') === 'Delete Backup' ? 'selected' : '' }}>Delete Backup</option>
                    </select>
                </div>
                @if(request()->filled('action_type'))
                    <div class="col-md-2 align-self-end">
                        <a href="{{ route('admin.audit') }}" class="btn btn-sm btn-link text-decoration-none">Clear Filter</a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <!-- Audit Log Table -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Department</th>
                            <th>Action Type</th>
                            <th>Description</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($auditTrails as $log)
                            <tr>
                                <td class="small text-muted">{{ $log->created_at->format('M d, Y h:i:s A') }}</td>
                                
                                <!-- Full Name with Avatar -->
                                <td>
                                    @if($log->user)
                                        <div class="d-flex align-items-center">
                                            @if($log->user->profile_picture)
                                                <img src="{{ asset('storage/' . $log->user->profile_picture) }}" alt="Avatar" class="rounded-circle me-2" width="28" height="28" style="object-fit: cover;">
                                            @else
                                                <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center me-2" style="width: 28px; height: 28px; font-size: 11px;">
                                                    {{ strtoupper(substr($log->user->name ?? $log->user->username, 0, 1)) }}
                                                </div>
                                            @endif
                                            <span class="fw-bold">{{ $log->user->name ?? 'N/A' }}</span>
                                        </div>
                                    @else
                                        <span class="text-muted fst-italic">System / Deleted User</span>
                                    @endif
                                </td>

                                <td>{{ $log->user->username ?? 'N/A' }}</td>

                                <!-- Department -->
                                <td>
                                    @if($log->user && $log->user->department)
                                        <span class="badge bg-secondary">{{ $log->user->department }}</span>
                                    @else
                                        <span class="badge bg-light text-dark">N/A</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="badge bg-info text-dark">{{ $log->action_type }}</span>
                                </td>
                                <td>{{ $log->description }}</td>
                                <td><code>{{ $log->ip_address }}</code></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No audit logs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $auditTrails->appends(request()->query())->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>
@endsection