@extends('layouts.auth')

@section('title', 'Reset Password | InternLink')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-xl-5">
        <div class="card auth-card p-4">
            <div class="card-body">
                <div class="mb-4 text-center">
                    <h3 class="text-white">Reset Password</h3>
                    <p class="text-white-50">Set a new password for your account.</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
n                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="mb-3">
                        <label class="form-label text-white-75">Email Address</label>
                        <input type="email" name="email" value="{{ old('email', $email) }}" class="form-control" required />
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-white-75">New Password</label>
                        <input type="password" name="password" class="form-control" required />
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-white-75">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required />
                    </div>

                    <button type="submit" class="btn btn-info btn-round w-100">Reset Password</button>
                </form>

                <div class="text-center text-white-50 mt-4">
                    Remembered your password? <a href="{{ url('/login') }}" class="text-white">Back to sign in</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
