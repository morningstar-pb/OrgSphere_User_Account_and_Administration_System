@extends('layouts.app')

@section('title', 'Verify 2FA - ' . config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm p-4">
            <div class="text-center mb-4">
                <div class="bg-dark text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 55px; height: 55px;">
                    <i class="fas fa-shield-alt fa-lg text-info"></i>
                </div>
                <h3 class="fw-bold">Two-Factor Authentication</h3>
                <p class="text-muted small">Use Google Authenticator or request a one-time code by email.</p>
            </div>

            @if(session('status'))
                <div class="alert alert-success py-2 small">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger py-2 small">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('2fa.verify.submit') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="method" class="form-label small fw-bold">Verification method</label>
                    <select id="method" name="method" class="form-select">
                        <option value="authenticator" @selected(old('method', 'authenticator') === 'authenticator')>Google Authenticator</option>
                        <option value="email" @selected(old('method') === 'email')>Email one-time code</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="code" class="form-label small fw-bold">Six-digit verification code</label>
                    <input id="code" type="text" name="code" class="form-control text-center fs-4 tracking-widest"
                           placeholder="000000" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" required autofocus autocomplete="one-time-code">
                </div>

                <button type="submit" class="btn btn-dark w-100 py-2 mb-3 fw-bold shadow-sm">
                    <i class="fas fa-check-circle me-1"></i> Verify Code
                </button>
            </form>

            <form action="{{ route('2fa.email.send') }}" method="POST" class="border-top pt-3">
                @csrf
                <p class="text-muted small mb-2">Prefer email? Send a one-time code to the email address on your account.</p>
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="fas fa-envelope me-1"></i> Send Email Code
                </button>
            </form>
        </div>
    </div>
</div>
@endsection