@extends('layouts.auth')

@section('title', 'Supervisor Login | InternLink')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-xl-5">
        <div class="card auth-card p-4">
            <div class="card-body">
                <div class="mb-4 text-center">
                    <h3 class="fw-bold">Supervisor Sign In</h3>
                    <p class="text-muted">Review trainees, verify hours, and manage company profile details.</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.role', ['role' => 'supervisor']) }}">
                    @csrf

                    <div class="mb-3">
                        <label class="text-white-50">Email Address</label>
                        <input type="email" name="email" class="form-control"
                               value="{{ old('email') }}"
                               placeholder="Enter your email" required>
                    </div>

                    <div class="mb-3">
                        <label class="text-white-50">Password</label>
                        <input type="password" name="password" class="form-control"
                               placeholder="Enter your password" required>
                    </div>
                    <div class="text-end mb-3">
                        <a href="{{ url('/forgot-password') }}" class="text-white-50">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn btn-warning btn-round w-100">
                        Sign In as Supervisor
                    </button>
                </form>

                <div class="text-center text-muted mt-4">
                    New to InternLink? <a href="{{ url('/register/supervisor') }}" class="fw-semibold">Create an account</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection