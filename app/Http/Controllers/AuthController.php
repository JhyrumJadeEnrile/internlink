<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(string $role)
    {
        return view("auth.login-$role");
    }

    public function login(Request $request, string $role)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // The role is part of the lookup, so a student can't sign in on the coordinator form.
        if (Auth::attempt([...$credentials, 'role' => $role])) {
            $request->session()->regenerate();

            return redirect('/'.$role);
        }

        return back()
            ->withErrors(['email' => "Invalid credentials, or this account is not a $role account."])
            ->onlyInput('email');
    }

    public function showRegisterSelect()
    {
        return view('auth.register-select');
    }

    public function showRegister(string $role)
    {
        return view("auth.register-$role", [
            'programs' => in_array($role, ['student', 'coordinator'], true)
                ? Program::query()->orderBy('sort_order')->get()
                : collect(),
        ]);
    }

    public function register(Request $request, string $role)
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($role === 'student') {
            $rules['program_id'] = ['required', 'integer', 'exists:programs,id'];
        } elseif ($role === 'coordinator') {
            $rules['program_ids'] = ['required', 'array', 'min:1'];
            $rules['program_ids.*'] = ['required', 'integer', 'distinct:strict', 'exists:programs,id'];
        }
        if ($role === 'supervisor') {
            $rules['company_name'] = ['required', 'string', 'max:255'];
            $rules['department'] = ['required', 'string', 'max:100'];
        }

        $data = $request->validate($rules);

        DB::transaction(function () use ($data, $role): void {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $role,
                'department' => $data['department'] ?? null,
                'company_name' => $data['company_name'] ?? null,
                'program_id' => $data['program_id'] ?? null,
            ]);

            if ($role === 'coordinator') {
                $user->programs()->sync($data['program_ids']);
            }
        });

        return redirect("/login/$role");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
