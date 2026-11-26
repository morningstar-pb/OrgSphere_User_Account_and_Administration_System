@extends('layouts.app')

@section('title', 'Reset Password - ' . config('app.name'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm p-4">
                <h3 class="fw-bold mb-3">Reset Password</h3>

                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $email) }}" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">New Password</label>
                        <div class="input-group">
                            <input id="reset-password" type="password" name="password" class="form-control" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="reset-password" aria-controls="reset-password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text">At least 8 characters, including uppercase and lowercase letters, a number, and a symbol.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Confirm Password</label>
                        <div class="input-group">
                            <input id="reset-password-confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="reset-password-confirmation" aria-controls="reset-password-confirmation" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-dark w-100">Reset Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
