@extends('layouts.app')

@section('title', 'Dashboard - ' . config('app.name'))

@section('content')
<div class="container-xxl py-4">
    <div class="row justify-content-center">
        <div class="col-12">
            
            <!-- Welcome Banner -->
            <div class="card dashboard-hero text-white p-4 p-lg-5 mb-4">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <p class="text-white-50 text-uppercase small fw-semibold mb-2">Your workspace</p>
                        <h1 class="h2 fw-bold mb-2">Welcome back, {{ Auth::user()->name ?? Auth::user()->username }}!</h1>
                        <p class="text-white-50 mb-0">{{ config('app.name') }} <span aria-hidden="true">&middot;</span> Your account overview</p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <span class="badge rounded-pill bg-light text-primary px-3 py-2 fw-bold text-uppercase"> {{ Auth::user()->role }}</span>
                    </div>
                </div>
            </div>

            <!-- Profile Management Card (Avatar & Upload) -->
            <div class="card mb-4">
                <div class="card-header bg-body-tertiary py-3">
                    <h2 class="h5 mb-0 fw-bold"><i class="fas fa-user-circle me-2 text-primary"></i>Profile picture</h2>
                </div>
                <div class="card-body">
                    
                    <!-- Flash Message Notification -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="row align-items-center">
                        <!-- Current Profile Picture Preview -->
                        <div class="col-md-4 text-center mb-3 mb-md-0">
                            @if(!empty(auth()->user()->profile_picture) && Storage::disk('public')->exists(auth()->user()->profile_picture))
                                <img src="{{ asset('storage/' . auth()->user()->profile_picture) }}" 
                                     alt="Profile Picture" 
                                     class="rounded-circle img-thumbnail shadow" 
                                     style="width: 140px; height: 140px; object-fit: cover;">
                            @else
                                <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name ?? auth()->user()->username) }}&size=140" 
                                     alt="Default Avatar" 
                                     class="rounded-circle img-thumbnail shadow" 
                                     style="width: 140px; height: 140px; object-fit: cover;">
                            @endif
                        </div>

                        <!-- Upload Form -->
                        <div class="col-md-8">
                            <h3 class="h5 fw-bold mb-1">{{ auth()->user()->name ?? auth()->user()->username }}</h3>
                            <p class="text-muted small mb-3">Email: {{ auth()->user()->email }} | Username: {{ auth()->user()->username }}</p>

                            <form action="{{ route('profile.picture.update') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                
                                <div class="mb-3">
                                    <label for="profile_picture" class="form-label fw-semibold small">Choose New Picture (JPEG, PNG, JPG, GIF - Max 2MB)</label>
                                    <input type="file" name="profile_picture" id="profile_picture" class="form-control form-control-sm @error('profile_picture') is-invalid @enderror" accept="image/*" required>
                                    @error('profile_picture')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-upload me-1"></i> Upload Profile Picture
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Security & Management Modules (With Added Quick Card) -->
            <h2 class="h4 dashboard-section-title fw-bold mb-3"><i class="fas fa-th-large me-2 text-primary"></i>Security &amp; management</h2>
            <div class="row g-4">
                
                <!-- Added: Account Summary / Quick Info Card -->
                <div class="col-md-4">
                    <div class="card dashboard-module-card h-100 border-top border-primary border-4">
                        <div class="card-body text-center p-4">
                            <div class="text-primary mb-3"><i class="fas fa-id-badge fa-2x"></i></div>
                            <h3 class="h5 fw-bold">Account status</h3>
                            <p class="text-muted small">Your account is active, protected, and audit-logged.</p>
                            <span class="badge bg-success mt-2">Active Session</span>
                        </div>
                    </div>
                </div>

                @if(config('security.two_factor_enabled', true))
                <!-- 2FA Security Card -->
                <div class="col-md-4">
                    <div class="card dashboard-module-card h-100 border-top border-info border-4">
                        <div class="card-body text-center p-4">
                            <div class="text-info mb-3"><i class="fas fa-shield-alt fa-2x"></i></div>
                            <h3 class="h5 fw-bold">Two-factor security</h3>
                            <p class="text-muted small">Manage your Google Authenticator protection settings.</p>
                            <a href="{{ route('2fa.enable') }}" class="btn btn-outline-primary w-100 mt-2">Manage 2FA</a>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Admin Console Card (Conditional for Admins) -->
                @if(in_array(Auth::user()->role, ['admin', 'manager'], true))
                    <div class="col-md-4">
                        <div class="card dashboard-module-card h-100 border-top border-warning border-4">
                            <div class="card-body text-center p-4">
                                <div class="text-warning mb-3"><i class="fas fa-user-shield fa-2x"></i></div>
                                <h3 class="h5 fw-bold">Management console</h3>
                                <p class="text-muted small">Access user management and audit history.</p>
                                <a href="{{ route('admin.dashboard') }}" class="btn btn-warning w-100 mt-2 text-dark">Open console</a>
                            </div>
                        </div>
                    </div>
                @endif

            </div>

            <!-- Quality Dashboard Charts -->
            @if(in_array(Auth::user()->role, ['admin', 'manager'], true))
            <h2 class="h4 dashboard-section-title fw-bold mt-5 mb-3">
                <i class="fas fa-chart-area me-2"></i>System Overview
            </h2>
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="card dashboard-chart-card h-100">
                        <div class="card-header bg-body-tertiary fw-bold">Users by role</div>
                        <div class="card-body"><canvas id="usersByRoleChart" role="img" aria-label="Bar chart showing users by role"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card dashboard-chart-card h-100">
                        <div class="card-header bg-body-tertiary fw-bold">Active vs inactive users</div>
                        <div class="card-body"><canvas id="activeUsersChart" role="img" aria-label="Pie chart showing active and inactive users"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card dashboard-chart-card h-100">
                        <div class="card-header bg-body-tertiary fw-bold">Audit activity · last 7 days</div>
                        <div class="card-body"><canvas id="auditLineChart" role="img" aria-label="Line chart showing audit activity over the last seven days"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card dashboard-chart-card h-100">
                        <div class="card-header bg-body-tertiary fw-bold">Audit events by type</div>
                        <div class="card-body"><canvas id="auditDoughnutChart" role="img" aria-label="Doughnut chart showing audit events by type"></canvas></div>
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    const chartColors = ['#2563eb', '#16a36a', '#f59e0b', '#e34b5f', '#805ad5', '#0891b2'];
    const usersByRole = @json($usersByRole);
    const auditByType = @json($auditByType);
    const dailyAudit = @json($dailyAudit);
    const chartTextColor = getComputedStyle(document.documentElement).getPropertyValue('--bs-body-color').trim();
    const chartGridColor = getComputedStyle(document.documentElement).getPropertyValue('--portal-border').trim();
    const chartLegend = { labels: { color: chartTextColor, usePointStyle: true, padding: 18 } };
    const chartScales = {
        x: { ticks: { color: chartTextColor }, grid: { color: chartGridColor } },
        y: { beginAtZero: true, ticks: { color: chartTextColor, precision: 0 }, grid: { color: chartGridColor } }
    };

    if (document.getElementById('usersByRoleChart')) {
        new Chart(document.getElementById('usersByRoleChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(usersByRole),
                datasets: [{
                    label: 'Users',
                    data: Object.values(usersByRole),
                    backgroundColor: chartColors,
                    borderRadius: 7,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: chartScales
            }
        });

        new Chart(document.getElementById('activeUsersChart'), {
            type: 'pie',
            data: {
                labels: ['Active', 'Inactive'],
                datasets: [{
                    data: [{{ $activeUsers }}, {{ $inactiveUsers }}],
                    backgroundColor: ['#16a36a', '#e34b5f'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: chartLegend } }
        });

        new Chart(document.getElementById('auditLineChart'), {
            type: 'line',
            data: {
                labels: Object.keys(dailyAudit),
                datasets: [{
                    label: 'Audit events',
                    data: Object.values(dailyAudit),
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.12)',
                    pointBackgroundColor: '#2563eb',
                    pointRadius: 3,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: chartLegend }, scales: chartScales }
        });

        new Chart(document.getElementById('auditDoughnutChart'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(auditByType),
                datasets: [{
                    data: Object.values(auditByType),
                    backgroundColor: chartColors,
                    borderWidth: 0,
                    hoverOffset: 5
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: chartLegend } }
        });
    }
</script>
@endsection