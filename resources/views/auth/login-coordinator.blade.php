@extends('layouts.auth')

@section('title', 'OJT Coordinator Login | InternLink')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-xl-5">
        <div class="card auth-card p-4">
            <div class="card-body">
                <div class="mb-4 text-center">
                    <h3 class="fw-bold">Coordinator Sign In</h3>
                    <p class="text-muted">Manage student placements, approvals, and performance.</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.role', ['role' => 'coordinator']) }}">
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

                    <button type="submit" class="btn btn-success btn-round w-100">
                        Sign In as Coordinator
                    </button>
                </form>

                <div class="text-center text-muted mt-4">
                    Need an account? <a href="{{ url('/register/coordinator') }}" class="fw-semibold">Register here</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection