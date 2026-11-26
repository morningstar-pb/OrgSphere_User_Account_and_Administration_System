@extends('layouts.app')

@section('title', 'Reports Management - ' . config('app.name'))

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-file-alt me-2 text-info"></i>Reports Management</h2>
            <p class="text-muted small mb-0">Filter system users and audit activity, then export the selected records.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Admin Dashboard
        </a>
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#userReports" type="button" role="tab">User Report</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#auditReports" type="button" role="tab">Audit Trail Report</button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="userReports" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3">
                        <div class="col-md-2">
                            <label for="from" class="form-label small">From date</label>
                            <input id="from" type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label for="to" class="form-label small">To date</label>
                            <input id="to" type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label for="role" class="form-label small">Role</label>
                            <select id="role" name="role" class="form-select form-select-sm">
                                <option value="">All roles</option>
                                @foreach(['admin', 'manager', 'staff', 'guest'] as $role)
                                    <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="department" class="form-label small">Department</label>
                            <select id="department" name="department" class="form-select form-select-sm">
                                <option value="">All departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department }}" @selected(request('department') === $department)>{{ $department }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="is_active" class="form-label small">Status</label>
                            <select id="is_active" name="is_active" class="form-select form-select-sm">
                                <option value="">All statuses</option>
                                <option value="1" @selected(request('is_active') === '1')>Active</option>
                                <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="search" class="form-label small">Search</label>
                            <input id="search" type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name or email">
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter me-1"></i> Apply Filters</button>
                            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                        </div>
                    </form>

                    <hr>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.reports.users.csv', request()->query()) }}" class="btn btn-success btn-sm">
                            <i class="fas fa-file-csv me-1"></i> Export CSV
                        </a>
                        <a href="{{ route('admin.reports.users.print', request()->query()) }}" target="_blank" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf me-1"></i> Print / Save PDF
                        </a>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                <tr>
                                    <td>{{ $user->name ?? 'N/A' }}</td>
                                    <td>{{ $user->username }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>{{ $user->department ?? 'N/A' }}</td>
                                    <td><span class="badge bg-secondary">{{ ucfirst($user->role) }}</span></td>
                                    <td><span class="badge {{ $user->is_active ? 'bg-success' : 'bg-danger' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td>
                                    <td class="small">{{ $user->created_at?->format('M d, Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No users match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex justify-content-center">{{ $users->links('pagination::bootstrap-5') }}</div>
            </div>
        </div>

        <div class="tab-pane fade" id="auditReports" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3">
                        <input type="hidden" name="tab" value="audit">
                        <div class="col-md-3">
                            <label for="auditFrom" class="form-label small">From date</label>
                            <input id="auditFrom" type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label for="auditTo" class="form-label small">To date</label>
                            <input id="auditTo" type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label for="actionType" class="form-label small">Action type</label>
                            <select id="actionType" name="action_type" class="form-select form-select-sm">
                                <option value="">All actions</option>
                                @foreach($actionTypes as $actionType)
                                    <option value="{{ $actionType }}" @selected(request('action_type') === $actionType)>{{ $actionType }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="auditSearch" class="form-label small">Search</label>
                            <input id="auditSearch" type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name or description">
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter me-1"></i> Apply Filters</button>
                            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                        </div>
                    </form>
                    <hr>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.reports.audit.csv', request()->query()) }}" class="btn btn-success btn-sm">
                            <i class="fas fa-file-csv me-1"></i> Export CSV
                        </a>
                        <a href="{{ route('admin.reports.audit.print', request()->query()) }}" target="_blank" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf me-1"></i> Print / Save PDF
                        </a>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Department</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($auditTrails as $log)
                                <tr>
                                    <td class="small">{{ $log->created_at?->format('M d, Y h:i:s A') }}</td>
                                    <td>{{ $log->user?->name ?? $log->user?->username ?? 'System' }}</td>
                                    <td>{{ $log->user?->department ?? 'N/A' }}</td>
                                    <td><span class="badge bg-info text-dark">{{ $log->action_type }}</span></td>
                                    <td>{{ $log->description }}</td>
                                    <td><code>{{ $log->ip_address ?? 'N/A' }}</code></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No audit events match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex justify-content-center">{{ $auditTrails->links('pagination::bootstrap-5') }}</div>
            </div>
        </div>
    </div>
</div>

@if(request('tab') === 'audit')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const auditTab = document.querySelector('[data-bs-target="#auditReports"]');
        if (auditTab) {
            bootstrap.Tab.getOrCreateInstance(auditTab).show();
        }
    });
</script>
@endif
@endsection
