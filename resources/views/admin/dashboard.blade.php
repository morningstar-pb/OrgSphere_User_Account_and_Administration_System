@extends('layouts.app')

@section('title', 'Admin Dashboard - ' . config('app.name'))

@section('content')
<div class="container py-4">
    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-md-12">
            <h2 class="fw-bold"><i class="fas fa-tachometer-alt me-2 text-info"></i>Admin Dashboard</h2>
            <p class="text-muted small">Welcome back, {{ Auth::user()->name ?? Auth::user()->username }}! System overview and quick management console.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white h-100">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Total Users</h6>
                        <h2 class="display-6 fw-bold mb-0">{{ $totalUsers }}</h2>
                    </div>
                    <i class="fas fa-users fa-3x opacity-50"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white h-100">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Active Session</h6>
                        <h2 class="h3 fw-bold mb-0">Secure</h2>
                    </div>
                    <i class="fas fa-shield-alt fa-3x opacity-50"></i>
                </div>
            </div>
        </div>

        @if(Auth::user()->role === 'admin')
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-secondary text-white h-100">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">System Backups</h6>
                        <div class="d-flex gap-2 mt-2">
                            <a href="{{ route('admin.backups') }}" class="btn btn-sm btn-light fw-semibold">Manage Backups</a>
                            <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-light fw-semibold">Reports</a>
                            <a href="{{ route('admin.logs.errors') }}" class="btn btn-sm btn-light fw-semibold">Error Logs</a>
                        </div>
                    </div>
                    <i class="fas fa-database fa-3x opacity-50"></i>
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Recent Users Overview Table -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-body-tertiary d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 fw-bold">
                <i class="fas fa-user-cog me-2 text-primary"></i>Recent Users Management
            </h5>
            <a href="{{ route('admin.users') }}" class="btn btn-sm btn-info text-white fw-semibold">
                View All Users
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentUsers as $index => $user)
                            <tr>
                                <td class="fw-bold">{{ $recentUsers->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if($user->profile_picture)
                                            <img src="{{ asset('storage/' . $user->profile_picture) }}" alt="Avatar" class="rounded-circle me-2" width="30" height="30" style="object-fit: cover;">
                                        @else
                                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px; font-size: 12px;">
                                                {{ strtoupper(substr($user->name ?? $user->username, 0, 1)) }}
                                            </div>
                                        @endif
                                        <span class="fw-bold">{{ $user->name ?? 'N/A' }}</span>
                                    </div>
                                </td>
                                <td>{{ $user->username }}</td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    <span class="badge bg-secondary">{{ $user->department ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    @if(Auth::user()->role === 'admin')
                                    <form action="{{ route('admin.users.role', $user->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                            <option value="manager" {{ $user->role === 'manager' ? 'selected' : '' }}>Manager</option>
                                            <option value="staff" {{ $user->role === 'staff' ? 'selected' : '' }}>Staff</option>
                                            <option value="guest" {{ $user->role === 'guest' ? 'selected' : '' }}>Guest</option>
                                            <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>Admin</option>
                                        </select>
                                    </form>
                                    @else
                                        <span class="badge bg-secondary">{{ ucfirst($user->role) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($user->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Deactivated</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($user->id !== Auth::id() && (Auth::user()->role === 'admin' || in_array($user->role, ['staff', 'guest'], true)))
                                    <button type="button" class="btn btn-sm {{ $user->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#confirmDashboardModal" 
                                            data-action-url="{{ route('admin.users.toggle', $user->id) }}" 
                                            data-action-method="PATCH"
                                            data-action-title="{{ $user->is_active ? 'Deactivate User Account' : 'Activate User Account' }}"
                                            data-action-message="Are you sure you want to {{ $user->is_active ? 'deactivate' : 'activate' }} user <strong>{{ $user->username }}</strong>?"
                                            data-btn-class="{{ $user->is_active ? 'btn-warning' : 'btn-success' }}"
                                            data-btn-text="{{ $user->is_active ? 'Yes, Deactivate' : 'Yes, Activate' }}"
                                            title="{{ $user->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="fas {{ $user->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                                    </button>
                                    @endif

                                    @if(Auth::user()->role === 'admin')
                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#confirmDashboardModal" 
                                            data-action-url="{{ route('admin.users.destroy', $user->id) }}" 
                                            data-action-method="DELETE"
                                            data-action-title="Delete User Account"
                                            data-action-message="Are you sure you want to permanently delete user <strong>{{ $user->username }}</strong>? This action cannot be undone."
                                            data-btn-class="btn-danger"
                                            data-btn-text="Yes, Delete"
                                            title="Delete User">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No recent users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-center mt-3">
                {{ $recentUsers->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <!-- Audit Trail Widget (With Full Name & Department) -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-body-tertiary d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 fw-bold">
                <i class="fas fa-history me-2 text-secondary"></i>System Activity History (Audit Trail)
            </h5>
            <a href="{{ route('admin.audit') }}" class="btn btn-sm btn-outline-secondary">
                View Full Audit Log
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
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
                                <td colspan="7" class="text-center text-muted py-4">No recent activity logged.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Quick Actions -->
<div class="modal fade" id="confirmDashboardModal" tabindex="-1" aria-labelledby="confirmDashboardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="confirmDashboardForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="confirmDashboardMethod" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="confirmDashboardModalLabel">Confirm Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="confirmDashboardText" class="mb-0">Are you sure you want to perform this action?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="confirmDashboardBtn" class="btn btn-sm text-white">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const confirmModal = document.getElementById('confirmDashboardModal');
        confirmModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            
            const url = button.getAttribute('data-action-url');
            const method = button.getAttribute('data-action-method');
            const title = button.getAttribute('data-action-title');
            const message = button.getAttribute('data-action-message');
            const btnClass = button.getAttribute('data-btn-class');
            const btnText = button.getAttribute('data-btn-text');

            const form = document.getElementById('confirmDashboardForm');
            const methodInput = document.getElementById('confirmDashboardMethod');
            const modalTitle = document.getElementById('confirmDashboardModalLabel');
            const modalText = document.getElementById('confirmDashboardText');
            const confirmBtn = document.getElementById('confirmDashboardBtn');

            form.setAttribute('action', url);
            methodInput.value = method;
            modalTitle.textContent = title;
            modalText.innerHTML = message;
            confirmBtn.className = 'btn btn-sm ' + btnClass;
            confirmBtn.textContent = btnText;
        });
    });
</script>
@endsection