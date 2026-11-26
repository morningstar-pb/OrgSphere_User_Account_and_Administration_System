@extends('layouts.app')

@section('title', 'Database Backups - ' . config('app.name'))

@section('content')
<div class="container py-4">
    <div class="row mb-4">
        <div class="col-md-12 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold"><i class="fas fa-database me-2 text-info"></i>System Backups</h2>
                <p class="text-muted small mb-0">Backups include the database and uploaded files, which may contain private data. The .env file and source code are not included; keep your environment configuration secure and separate.</p>
            </div>
            <div>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm me-2">
                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                </a>
                <form action="{{ route('admin.backups.create') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                        <i class="fas fa-plus-circle me-1"></i> Create New Backup
                    </button>
                </form>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-1"></i> {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Backup List Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-body-tertiary d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 fw-bold"><i class="fas fa-file-archive me-2 text-secondary"></i>Existing Backup Files</h5>
            <span class="badge bg-secondary">{{ count($backups) }} Files</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>File Name</th>
                            <th>Size</th>
                            <th>Date Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($backups as $index => $backup)
                            <tr>
                                <td class="fw-bold">{{ $index + 1 }}</td>
                                <td>
                                    <i class="far fa-file-alt text-primary me-2"></i>
                                    <span class="fw-semibold">{{ $backup['filename'] }}</span>
                                </td>
                                <td><span class="badge bg-secondary">{{ $backup['size'] }}</span></td>
                                <td class="small text-muted">{{ $backup['created_at'] }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.backups.download', $backup['filename']) }}" class="btn btn-sm btn-outline-success me-1" title="Download Backup">
                                        <i class="fas fa-download"></i> Download
                                    </a>

                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#confirmBackupModal" 
                                            data-action-url="{{ route('admin.backups.delete', $backup['filename']) }}" 
                                            data-filename="{{ $backup['filename'] }}"
                                            title="Delete Backup">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No system backups found. Click "Create New Backup" above to generate one.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Delete Backup Modal -->
<div class="modal fade" id="confirmBackupModal" tabindex="-1" aria-labelledby="confirmBackupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="confirmBackupForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="confirmBackupModalLabel">Confirm Backup Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Are you sure you want to permanently delete <strong id="deleteBackupFilename"></strong>? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm text-white">Yes, Delete Backup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const confirmModal = document.getElementById('confirmBackupModal');
        confirmModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const url = button.getAttribute('data-action-url');
            const filename = button.getAttribute('data-filename');

            document.getElementById('confirmBackupForm').setAttribute('action', url);
            document.getElementById('deleteBackupFilename').textContent = filename;
        });
    });
</script>
@endsection