@extends('layouts.app')

@section('title', 'Application Error Logs - ' . config('app.name'))

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-triangle-exclamation me-2 text-danger"></i>Application Error Logs</h2>
            <p class="text-muted small mb-0">Recent error, critical, alert, and emergency entries from application log files.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">Back to dashboard</a>
    </div>

    <div class="alert alert-warning" role="alert">
        Log messages can contain sensitive diagnostic details. This page is restricted to administrators and shows a limited number of recent entries.
    </div>

    @if($logFiles)
        <form method="GET" action="{{ route('admin.logs.errors') }}" class="row g-2 align-items-end mb-4">
            <div class="col-md-6">
                <label for="file" class="form-label">Log file</label>
                <select id="file" name="file" class="form-select">
                    @foreach($logFiles as $fileName => $filePath)
                        <option value="{{ $fileName }}" @selected($selectedFile === $fileName)>{{ $fileName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">View log</button>
            </div>
        </form>

        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Timestamp</th>
                            <th scope="col">Severity</th>
                            <th scope="col">Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entries as $entry)
                            <tr>
                                <td class="text-nowrap">{{ $entry['timestamp'] }}</td>
                                <td><span class="badge bg-danger">{{ $entry['level'] }}</span></td>
                                <td class="text-break">{{ $entry['message'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No recent error-level entries found in this log file.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-muted">Showing up to 100 matching entries from the last 2,000 lines or 512 KB of the selected file.</div>
        </div>
    @else
        <div class="card shadow-sm border-0">
            <div class="card-body text-center text-muted py-5">No application log files were found in the logs directory.</div>
        </div>
    @endif
</div>
@endsection
