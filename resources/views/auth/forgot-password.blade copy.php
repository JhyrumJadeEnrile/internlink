@extends('layouts.auth')

@section('title', 'Forgot Password | InternLink')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-xl-5">
        <div class="card auth-card p-4">
            <div class="card-body">
                <div class="mb-4 text-center">
                    <h3 class="text-white">Forgot Password</h3>
                    <p class="text-white-50">Reset your InternLink access by email. Choose your role and we’ll send recovery instructions.</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-white-75">Account Type</label>
                        <select class="form-control" name="role" required>
                            <option value="student">Student</option>
                            <option value="coordinator">OJT Coordinator</option>
                            <option value="supervisor">Workplace Supervisor</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white-75">Email Address</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com" required />
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-info btn-round w-100">Send Password Reset Link</button>
                </form>

                <div class="text-center text-white-50 mt-4">
                    Remembered your password? <a href="{{ url('/login') }}" class="text-white">Back to sign in</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection