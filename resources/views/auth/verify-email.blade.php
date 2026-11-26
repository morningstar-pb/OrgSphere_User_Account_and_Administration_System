@extends('layouts.app')

@section('title', 'Verify Email - ' . config('app.name'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 p-4">
                <div class="text-center mb-4">
                    <div class="bg-info text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;">
                        <i class="fas fa-envelope fa-lg"></i>
                    </div>
                    <h1 class="h3 fw-bold">Verify your email</h1>
                    <p class="text-muted mb-0">We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Verify your address to finish setting up your account.</p>
                </div>

                @if(session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary w-100">Resend verification email</button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="text-center mt-3">
                    @csrf
                    <button type="submit" class="btn btn-link text-decoration-none">Sign out</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
