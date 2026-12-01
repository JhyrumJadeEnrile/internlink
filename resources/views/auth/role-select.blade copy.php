@extends('layouts.auth')

@section('title', 'InternLink | Sign In')

@section('content')
<div style="position:relative;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:48px 24px;overflow:hidden;">

    <div style="position:absolute;width:90px;height:90px;top:30px;left:30px;border-radius:50%;background:#2f80ed;opacity:0.10;"></div>
    <div style="position:absolute;width:60px;height:60px;bottom:60px;right:60px;border-radius:50%;background:#2f80ed;opacity:0.10;"></div>
    <div style="position:absolute;width:40px;height:40px;top:120px;right:120px;border-radius:50%;background:#2f80ed;opacity:0.10;"></div>

    <div style="display:flex;align-items:center;gap:14px;background:rgba(255,255,255,0.9);border:1.5px solid #cfe3f8;border-radius:18px;padding:10px 24px 10px 10px;margin-bottom:14px;position:relative;z-index:1;box-shadow:0 12px 30px rgba(47,128,237,0.10);">
        <div style="width:46px;height:46px;background:linear-gradient(180deg,#4ea3ff,#2f80ed);border-radius:12px;position:relative;display:flex;align-items:center;justify-content:center;border:2px solid #dfefff;flex-shrink:0;">
            <div style="display:flex;gap:6px;">
                <div style="width:8px;height:8px;border-radius:50%;background:#fff;box-shadow:0 0 6px #fff;"></div>
                <div style="width:8px;height:8px;border-radius:50%;background:#fff;box-shadow:0 0 6px #fff;"></div>
            </div>
        </div>
        <span style="color:#173b68;font-size:23px;font-weight:700;letter-spacing:0.5px;line-height:1;display:flex;align-items:center;height:46px;">
            Intern<span style="color:#2f80ed;">Link</span>
        </span>
    </div>
    <p style="color:#7890aa;font-size:13px;margin-bottom:36px;text-align:center;position:relative;z-index:1;line-height:1.5;max-width:640px;">
        Access your OJT dashboard with a professional, role-based sign-in experience.
    </p>

    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;width:100%;max-width:780px;position:relative;z-index:1;">

        {{-- Student --}}
        <div style="background:#ffffff;border:1.5px solid #e5f1ff;border-radius:16px;padding:18px;display:flex;flex-direction:column;gap:16px;text-align:center;align-items:center;box-shadow:0 10px 24px rgba(47,128,237,0.07);">
            <div style="width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:2px solid #9bc9ff;background:#e8f4ff;">
                <i class="fas fa-user-graduate" style="color:#2f80ed;font-size:17px;"></i>
            </div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;width:100%;">
                <span style="font-size:10px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;padding:3px 10px;border-radius:20px;background:#e8f4ff;color:#2f80ed;">Student</span>
                <p style="color:#7890aa;font-size:11.5px;line-height:1.55;text-align:center;min-height:34px;display:flex;align-items:center;justify-content:center;">
                    Track hours, submit logs, and view assignments.
                </p>
            </div>
            <div style="width:100%;">
                <a href="{{ url('/login/student') }}" style="display:block;width:100%;padding:9px;border-radius:10px;border:none;font-size:13px;font-weight:600;text-align:center;text-decoration:none;background:#2f80ed;color:#fff;">
                    Log in
                </a>
                <a href="{{ url('/register/student') }}" style="display:block;width:100%;padding:7px;border-radius:10px;border:1px solid #cfe3f8;background:transparent;font-size:11.5px;color:#7890aa;text-align:center;text-decoration:none;margin-top:7px;">
                    Register
                </a>
            </div>
        </div>

        {{-- Coordinator --}}
        <div style="background:#ffffff;border:1.5px solid #e5f1ff;border-radius:16px;padding:18px;display:flex;flex-direction:column;gap:16px;text-align:center;align-items:center;box-shadow:0 10px 24px rgba(47,128,237,0.07);">
            <div style="width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:2px solid #9bc9ff;background:#e8f4ff;">
                <i class="fas fa-chalkboard-teacher" style="color:#2f80ed;font-size:17px;"></i>
            </div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;width:100%;">
                <span style="font-size:10px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;padding:3px 10px;border-radius:20px;background:#e8f4ff;color:#2f80ed;">Coordinator</span>
                <p style="color:#7890aa;font-size:11.5px;line-height:1.55;text-align:center;min-height:34px;display:flex;align-items:center;justify-content:center;">
                    Approve student logs and assign tasks.
                </p>
            </div>
            <div style="width:100%;">
                <a href="{{ url('/login/coordinator') }}" style="display:block;width:100%;padding:9px;border-radius:10px;border:none;font-size:13px;font-weight:600;text-align:center;text-decoration:none;background:#2f80ed;color:#fff;">
                    Log in
                </a>
                <a href="{{ url('/register/coordinator') }}" style="display:block;width:100%;padding:7px;border-radius:10px;border:1px solid #cfe3f8;background:transparent;font-size:11.5px;color:#7890aa;text-align:center;text-decoration:none;margin-top:7px;">
                    Register
                </a>
            </div>
        </div>

        {{-- Supervisor --}}
        <div style="background:#ffffff;border:1.5px solid #e5f1ff;border-radius:16px;padding:18px;display:flex;flex-direction:column;gap:16px;text-align:center;align-items:center;box-shadow:0 10px 24px rgba(47,128,237,0.07);">
            <div style="width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:2px solid #9bc9ff;background:#e8f4ff;">
                <i class="fas fa-briefcase" style="color:#2f80ed;font-size:17px;"></i>
            </div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;width:100%;">
                <span style="font-size:10px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;padding:3px 10px;border-radius:20px;background:#e8f4ff;color:#2f80ed;">Supervisor</span>
                <p style="color:#7890aa;font-size:11.5px;line-height:1.55;text-align:center;min-height:34px;display:flex;align-items:center;justify-content:center;">
                    Verify hours and review placement.
                </p>
            </div>
            <div style="width:100%;">
                <a href="{{ url('/login/supervisor') }}" style="display:block;width:100%;padding:9px;border-radius:10px;border:none;font-size:13px;font-weight:600;text-align:center;text-decoration:none;background:#2f80ed;color:#fff;">
                    Log in
                </a>
                <a href="{{ url('/register/supervisor') }}" style="display:block;width:100%;padding:7px;border-radius:10px;border:1px solid #cfe3f8;background:transparent;font-size:11.5px;color:#7890aa;text-align:center;text-decoration:none;margin-top:7px;">
                    Register
                </a>
            </div>
        </div>

        {{-- Admin --}}
        <div style="background:#ffffff;border:1.5px solid #e5f1ff;border-radius:16px;padding:18px;display:flex;flex-direction:column;gap:16px;text-align:center;align-items:center;box-shadow:0 10px 24px rgba(47,128,237,0.07);">
            <div style="width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:2px solid #9bc9ff;background:#e8f4ff;">
                <i class="fas fa-user-shield" style="color:#2f80ed;font-size:17px;"></i>
            </div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;width:100%;">
                <span style="font-size:10px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;padding:3px 10px;border-radius:20px;background:#e8f4ff;color:#2f80ed;">Admin</span>
                <p style="color:#7890aa;font-size:11.5px;line-height:1.55;text-align:center;min-height:34px;display:flex;align-items:center;justify-content:center;">
                    Manage links and configure accounts.
                </p>
            </div>
            <div style="width:100%;">
                <a href="{{ url('/login/admin') }}" style="display:block;width:100%;padding:9px;border-radius:10px;border:none;font-size:13px;font-weight:600;text-align:center;text-decoration:none;background:#2f80ed;color:#fff;">
                    Log in
                </a>
                <p style="color:#9fb0c7;font-size:10.5px;text-align:center;margin-top:9px;line-height:1.4;">
                    Contact your administrator to register
                </p>
            </div>
        </div>

    </div>

    {{-- Footer --}}
    <p style="color:#7890aa;font-size:12px;margin-top:30px;text-align:center;position:relative;z-index:1;">
        Forgot your password?
        <a href="{{ url('/forgot-password') }}" style="color:#2f80ed;text-decoration:underline;">Reset it here</a>
    </p>

</div>
@endsection