@extends('layouts.app')

@section('title', 'Sign In - ' . config('app.name'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm p-4 dark-card">
                <div class="text-center mb-4">
                    <div class="bg-dark text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                        <i class="fas fa-sign-in-alt fa-lg"></i>
                    </div>
                    <h3 class="fw-bold">Sign In</h3>
                    <p class="text-muted small">Access your {{ config('app.name') }} account</p>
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
                <form action="/login" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-user text-secondary"></i></span>
                            <input type="text" name="username" class="form-control" value="{{ old('username') }}" placeholder="Enter username" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-lock text-secondary"></i></span>
                            <input id="login-password" type="password" name="password" class="form-control" placeholder="Enter password" required autocomplete="current-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="login-password" aria-controls="login-password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    @if(config('security.captcha_enabled', true))
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Math CAPTCHA: What is {{ $num1 }} + {{ $num2 }}?</label>
                        <div class="input-group">
                            <span class="input-group-text dark-input-group-text"><i class="fas fa-calculator text-secondary"></i></span>
                            <input type="number" name="captcha_answer" class="form-control" placeholder="Answer" required>
                        </div>
                    </div>
                    @endif

                    <div class="mb-3 form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label small" for="remember">Remember Me</label>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 py-2 fw-bold text-white shadow-sm">
                        <i class="fas fa-sign-in-alt me-1"></i> Login
                    </button>
                </form>

                <div class="text-center mt-3 small">
                    <span class="text-muted">Don't have an account?</span> <a href="{{ route('register') }}" class="text-decoration-none fw-bold">Register here</a>
                    <div class="mt-2">
                        <a href="{{ route('password.request') }}" class="text-decoration-none">Forgot your password?</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection