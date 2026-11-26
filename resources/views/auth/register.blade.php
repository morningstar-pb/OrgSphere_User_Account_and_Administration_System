@extends('layouts.app')

@section('title', 'Register - ' . config('app.name'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm p-4 dark-card">
                <div class="text-center mb-4">
                    <div class="bg-info text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                        <i class="fas fa-user-plus fa-lg"></i>
                    </div>
                    <h3 class="fw-bold">Create Account</h3>
                    <p class="text-muted small">Register a new {{ config('app.name') }} account</p>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Using a relative path ensures the form uses HTTPS correctly through ngrok -->
                <form action="/register" method="POST">
                    @csrf

                    <!-- Full Name Field Restored -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-id-card text-secondary"></i></span>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Enter your full name" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-user text-secondary"></i></span>
                            <input type="text" name="username" class="form-control" value="{{ old('username') }}" placeholder="Choose a username" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-envelope text-secondary"></i></span>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="Enter your email" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Department / College</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-building text-secondary"></i></span>
                            <input type="text" name="department" class="form-control" value="{{ old('department') }}" placeholder="e.g. College of Computer Studies" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-lock text-secondary"></i></span>
                            <input id="register-password" type="password" name="password" class="form-control" placeholder="Create a strong password" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="register-password" aria-controls="register-password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text">At least 8 characters, including uppercase and lowercase letters, a number, and a symbol.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-lock text-secondary"></i></span>
                            <input id="register-password-confirmation" type="password" name="password_confirmation" class="form-control" placeholder="Confirm password" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="register-password-confirmation" aria-controls="register-password-confirmation" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    @if(config('security.captcha_enabled', true))
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Math CAPTCHA: What is {{ $num1 }} + {{ $num2 }}?</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-calculator text-secondary"></i></span>
                            <input type="number" name="captcha_answer" class="form-control" placeholder="Answer" required>
                        </div>
                    </div>
                    @endif

                    <button type="submit" class="btn btn-info w-100 py-2 fw-bold text-white shadow-sm">
                        <i class="fas fa-envelope-circle-check me-1"></i> Register & Verify Email
                    </button>
                </form>

                <div class="text-center mt-3 small">
                    <span class="text-muted">Already have an account?</span> <a href="{{ route('login') }}" class="text-decoration-none fw-bold">Sign in here</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection