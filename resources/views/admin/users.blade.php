@extends('layouts.app')

@section('title', 'Manage Users - ' . config('app.name'))

@section('content')
<div class="container py-4">
    <div class="row mb-4">
        <div class="col-md-12 d-flex justify-content-between align-items-start">
            <h2 class="fw-bold"><i class="fas fa-users-cog me-2 text-info"></i>User Management</h2>
            @if(Auth::user()->role === 'admin')
                <button type="button" class="btn btn-primary" id="createUserButton" data-bs-toggle="modal" data-bs-target="#userModal">
                    <i class="fas fa-user-plus me-1"></i> Add User
                </button>
            @endif
        </div>
    </div>
    <p class="text-muted small">Manage user accounts, toggle activation status, update roles, or delete users separated by system access level.</p>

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

    <div id="ajaxFeedback" aria-live="polite"></div>
    <div id="users-management-list">
    @if(Auth::user()->role === 'admin')
    <!-- ADMINISTRATORS SECTION -->
    <div class="card shadow-sm border-0 mb-5">
        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Administrator Accounts</h5>
            <span class="badge bg-dark text-white">{{ $admins->total() }} Admins</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admins as $index => $admin)
                            <tr>
                                <td class="fw-bold">{{ $admins->firstItem() + $index }}</td>
                                
                                <!-- Full Name with Avatar -->
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if($admin->profile_picture)
                                            <img src="{{ asset('storage/' . $admin->profile_picture) }}" alt="Avatar" class="rounded-circle me-2" width="30" height="30" style="object-fit: cover;">
                                        @else
                                            <div class="rounded-circle bg-warning text-dark fw-bold d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px; font-size: 12px;">
                                                {{ strtoupper(substr($admin->name ?? $admin->username, 0, 1)) }}
                                            </div>
                                        @endif
                                        <span class="fw-bold">{{ $admin->name ?? 'N/A' }}</span>
                                    </div>
                                </td>

                                <td>{{ $admin->username }}</td>
                                <td>{{ $admin->email }}</td>
                                <td><span class="badge bg-secondary">{{ $admin->department ?? 'N/A' }}</span></td>

                                <!-- Role Form -->
                                <td>
                                    <form action="{{ route('admin.users.role', $admin->id) }}" method="POST" class="d-inline" data-ajax-role>
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                            <option value="manager" {{ $admin->role === 'manager' ? 'selected' : '' }}>Manager</option>
                                            <option value="staff" {{ $admin->role === 'staff' ? 'selected' : '' }}>Staff</option>
                                            <option value="guest" {{ $admin->role === 'guest' ? 'selected' : '' }}>Guest</option>
                                            <option value="admin" {{ $admin->role === 'admin' ? 'selected' : '' }}>Admin</option>
                                        </select>
                                    </form>
                                </td>

                                <!-- Status Badge -->
                                <td>
                                    @if($admin->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Deactivated</span>
                                    @endif
                                </td>

                                <td class="small text-muted">{{ $admin->created_at->format('M d, Y h:i A') }}</td>

                                <td class="text-end">
                                    @if($admin->id !== Auth::id())
                                    <button type="button" class="btn btn-sm btn-outline-primary edit-user-button"
                                            data-show-url="{{ route('admin.users.show', $admin->id) }}"
                                            data-update-url="{{ route('admin.users.update', $admin->id) }}"
                                            title="Edit user">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm {{ $admin->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#confirmActionModal" 
                                            data-action-url="{{ route('admin.users.toggle', $admin->id) }}" 
                                            data-action-method="PATCH"
                                            data-action-title="Deactivate Admin Account"
                                            data-action-message="Are you sure you want to deactivate admin {{ $admin->username }}?"
                                            data-btn-class="btn-warning"
                                            data-btn-text="Yes, Deactivate"
                                            title="Toggle Status">
                                        <i class="fas {{ $admin->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                                    </button>

                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#confirmActionModal" 
                                            data-action-url="{{ route('admin.users.destroy', $admin->id) }}" 
                                            data-action-method="DELETE"
                                            data-action-title="Delete Admin Account"
                                            data-action-message="Are you sure you want to permanently delete admin {{ $admin->username }}? This action cannot be undone."
                                            data-btn-class="btn-danger"
                                            data-btn-text="Yes, Delete"
                                            title="Delete Admin">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">No administrators found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Admins Pagination -->
            <div class="d-flex justify-content-center mt-3">
                {{ $admins->appends(['user_page' => $regularUsers->currentPage()])->links() }}
            </div>
        </div>
    </div>
    @endif

    <!-- REGULAR USERS SECTION -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0"><i class="fas fa-users me-2"></i>Regular User Accounts</h5>
            <span class="badge bg-light text-dark">{{ $regularUsers->total() }} Users</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($regularUsers as $index => $user)
                            <tr>
                                <td class="fw-bold">{{ $regularUsers->firstItem() + $index }}</td>
                                
                                <!-- Full Name with Avatar -->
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
                                <td><span class="badge bg-secondary">{{ $user->department ?? 'N/A' }}</span></td>

                                <!-- Role Form -->
                                <td>
                                    @if(Auth::user()->role === 'admin')
                                    <form action="{{ route('admin.users.role', $user->id) }}" method="POST" class="d-inline" data-ajax-role>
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

                                <!-- Status Badge -->
                                <td>
                                    @if($user->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Deactivated</span>
                                    @endif
                                </td>

                                <td class="small text-muted">{{ $user->created_at->format('M d, Y h:i A') }}</td>

                                <td class="text-end">
                                    @if($user->id !== Auth::id() && (Auth::user()->role === 'admin' || in_array($user->role, ['staff', 'guest'], true)))
                                    @if(Auth::user()->role === 'admin')
                                    <button type="button" class="btn btn-sm btn-outline-primary edit-user-button"
                                            data-show-url="{{ route('admin.users.show', $user->id) }}"
                                            data-update-url="{{ route('admin.users.update', $user->id) }}"
                                            title="Edit user">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    @endif
                                    <button type="button" class="btn btn-sm {{ $user->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#confirmActionModal" 
                                            data-action-url="{{ route('admin.users.toggle', $user->id) }}" 
                                            data-action-method="PATCH"
                                            data-action-title="{{ $user->is_active ? 'Deactivate User Account' : 'Activate User Account' }}"
                                            data-action-message="Are you sure you want to {{ $user->is_active ? 'deactivate' : 'activate' }} user {{ $user->username }}?"
                                            data-btn-class="{{ $user->is_active ? 'btn-warning' : 'btn-success' }}"
                                            data-btn-text="{{ $user->is_active ? 'Yes, Deactivate' : 'Yes, Activate' }}"
                                            title="{{ $user->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="fas {{ $user->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                                    </button>
                                    @endif

                                    @if(Auth::user()->role === 'admin')
                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#confirmActionModal" 
                                            data-action-url="{{ route('admin.users.destroy', $user->id) }}" 
                                            data-action-method="DELETE"
                                            data-action-title="Delete User Account"
                                            data-action-message="Are you sure you want to permanently delete user {{ $user->username }}? This action cannot be undone."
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
                                <td colspan="9" class="text-center text-muted py-4">No regular users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Users Pagination -->
            <div class="d-flex justify-content-center mt-3">
                {{ $regularUsers->appends(['admin_page' => $admins->currentPage()])->links() }}
            </div>
            </div>
        </div>
    </div>
</div>

@if(Auth::user()->role === 'admin')
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="userForm" method="POST" action="{{ route('admin.users.store') }}" data-store-url="{{ route('admin.users.store') }}">
                @csrf
                <input type="hidden" name="_method" id="userFormMethod" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="userModalTitle">Add User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="userFormFeedback" aria-live="polite"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="userName" class="form-label">Full name</label>
                            <input id="userName" name="name" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="userUsername" class="form-label">Username</label>
                            <input id="userUsername" name="username" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="userEmail" class="form-label">Email</label>
                            <input id="userEmail" type="email" name="email" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="userDepartment" class="form-label">Department</label>
                            <input id="userDepartment" name="department" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="userRole" class="form-label">Role</label>
                            <select id="userRole" name="role" class="form-select" required>
                                <option value="guest">Guest</option>
                                <option value="staff">Staff</option>
                                <option value="manager">Manager</option>
                                <option value="admin">Admin</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6 d-flex align-items-center pt-4">
                            <input type="hidden" name="is_active" value="0">
                            <input id="userIsActive" type="checkbox" name="is_active" value="1" class="form-check-input me-2" checked>
                            <label for="userIsActive" class="form-check-label">Account active</label>
                        </div>
                        <div class="col-md-6">
                            <label for="userPassword" class="form-label">Password</label>
                            <div class="input-group">
                                <input id="userPassword" type="password" name="password" class="form-control" required autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button" data-password-toggle="userPassword" aria-controls="userPassword" aria-label="Show password" aria-pressed="false" title="Show password">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="form-text">At least 8 characters, including uppercase, lowercase, a number, and a symbol. Leave blank when editing to keep the current password.</div>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="userPasswordConfirmation" class="form-label">Confirm password</label>
                            <div class="input-group">
                                <input id="userPasswordConfirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button" data-password-toggle="userPasswordConfirmation" aria-controls="userPasswordConfirmation" aria-label="Show password" aria-pressed="false" title="Show password">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveUserButton">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Universal Confirmation Modal -->
<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-labelledby="confirmActionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="confirmActionForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="confirmActionMethod" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="confirmActionModalLabel">Confirm Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="confirmActionText" class="mb-0">Are you sure you want to perform this action?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="confirmActionBtn" class="btn btn-sm text-white">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    $(function () {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            }
        });

        function showFeedback(message, type) {
            const alert = $('<div>', {
                class: 'alert alert-' + type + ' alert-dismissible fade show',
                role: 'alert'
            }).text(message);
            alert.append($('<button>', {
                type: 'button',
                class: 'btn-close',
                'data-bs-dismiss': 'alert',
                'aria-label': 'Close'
            }));
            $('#ajaxFeedback').empty().append(alert);
        }

        function clearValidation(form) {
            form.find('.is-invalid').removeClass('is-invalid');
            form.find('.invalid-feedback').text('');
            form.find('#userFormFeedback').empty();
        }

        function showFormFeedback(form, message, type) {
            const feedback = form.find('#userFormFeedback');
            const alert = $('<div>', { class: 'alert alert-' + type }).text(message);

            if (feedback.length) {
                feedback.empty().append(alert);
                return;
            }

            showFeedback(message, type);
        }

        function showRequestError(xhr, form) {
            const response = xhr.responseJSON || {};
            if (xhr.status === 422 && response.errors) {
                let firstError = null;
                Object.keys(response.errors).forEach(function (field) {
                    firstError = firstError || response.errors[field][0];
                    const input = form.find('[name]').filter(function () {
                        return this.name === field;
                    }).first();
                    input.addClass('is-invalid');
                    input.siblings('.invalid-feedback').first().text(response.errors[field][0]);
                });
                showFormFeedback(form, firstError || 'Please correct the highlighted fields.', 'danger');
                return;
            }

            showFormFeedback(form, response.message || 'The request could not be completed. Please try again.', 'danger');
        }

        function refreshUserList(url) {
            return $.get(url || window.location.href).done(function (html) {
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const updatedList = parsed.getElementById('users-management-list');
                const currentList = document.getElementById('users-management-list');

                if (!updatedList || !currentList) {
                    showFeedback('Could not refresh the user list. Reload the page to see the latest data.', 'danger');
                    return;
                }

                currentList.replaceWith(updatedList);
            }).fail(function () {
                showFeedback('Could not refresh the user list. Reload the page to see the latest data.', 'danger');
            });
        }

        $('#createUserButton').on('click', function () {
            const form = $('#userForm');
            form[0].reset();
            form.attr('action', form.data('store-url'));
            $('#userFormMethod').val('POST');
            $('#userModalTitle').text('Add User');
            $('#saveUserButton').text('Create User');
            $('#userPassword, #userPasswordConfirmation').prop('required', true);
            $('#userIsActive').prop('checked', true);
            clearValidation(form);
        });

        $(document).on('click', '.edit-user-button', function () {
            const button = $(this);
            const form = $('#userForm');
            clearValidation(form);
            $('#userModalTitle').text('Edit User');
            $('#saveUserButton').text('Save Changes');
            $('#userPassword, #userPasswordConfirmation').prop('required', false).val('');
            form.attr('action', button.data('update-url'));
            $('#userFormMethod').val('PUT');

            $.get(button.data('show-url')).done(function (user) {
                $('#userName').val(user.name);
                $('#userUsername').val(user.username);
                $('#userEmail').val(user.email);
                $('#userDepartment').val(user.department);
                $('#userRole').val(user.role);
                $('#userIsActive').prop('checked', Boolean(user.is_active));
                bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal')).show();
            }).fail(function (xhr) {
                showRequestError(xhr, form);
            });
        });

        $('#userForm').on('submit', function (event) {
            event.preventDefault();
            const form = $(this);
            clearValidation(form);

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                dataType: 'json'
            }).done(function (response) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal')).hide();
                showFeedback(response.message, 'success');

                const listUrl = new URL(window.location.href);
                listUrl.searchParams.delete('admin_page');
                listUrl.searchParams.delete('user_page');
                refreshUserList(listUrl.toString());
            }).fail(function (xhr) {
                showRequestError(xhr, form);
            });
        });

        $(document).on('submit', '[data-ajax-role]', function (event) {
            event.preventDefault();
            const form = $(this);

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                dataType: 'json'
            }).done(function (response) {
                showFeedback(response.message, 'success');
                refreshUserList();
            }).fail(function (xhr) {
                showRequestError(xhr, form);
            });
        });

        $(document).on('submit', '#confirmActionForm', function (event) {
            event.preventDefault();
            const form = $(this);

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                dataType: 'json'
            }).done(function (response) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('confirmActionModal')).hide();
                showFeedback(response.message, 'success');
                refreshUserList();
            }).fail(function (xhr) {
                showRequestError(xhr, form);
            });
        });

        $(document).on('click', '#users-management-list .pagination a', function (event) {
            event.preventDefault();
            window.history.pushState({}, '', this.href);
            refreshUserList(this.href);
        });

        window.addEventListener('popstate', function () {
            refreshUserList(window.location.href);
        });

        const confirmModal = document.getElementById('confirmActionModal');
        if (confirmModal) {
            confirmModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) {
                return;
            }
            
            const url = button.getAttribute('data-action-url');
            const method = button.getAttribute('data-action-method');
            const title = button.getAttribute('data-action-title');
            const message = button.getAttribute('data-action-message');
            const btnClass = button.getAttribute('data-btn-class');
            const btnText = button.getAttribute('data-btn-text');

            const form = document.getElementById('confirmActionForm');
            const methodInput = document.getElementById('confirmActionMethod');
            const modalTitle = document.getElementById('confirmActionModalLabel');
            const modalText = document.getElementById('confirmActionText');
            const confirmBtn = document.getElementById('confirmActionBtn');

            form.setAttribute('action', url);
            methodInput.value = method;
            modalTitle.textContent = title;
            modalText.textContent = message;
            confirmBtn.className = 'btn btn-sm ' + btnClass;
            confirmBtn.textContent = btnText;
        });
        }
    });
</script>
@endsection