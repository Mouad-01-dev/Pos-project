<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('welcome', ['openLogin' => true]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        // Accept either an email address or a username (the existing users table uses the name column).
        $field = filter_var($data['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
        $credentials = [
            $field => $data['email'],
            'password' => $data['password'],
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (! $user->is_active) {
                Auth::logout();

                throw ValidationException::withMessages(['email' => __('auth.inactive')]);
            }

            $request->session()->regenerate();
            ActivityLog::record('auth.login', 'authentification', 'Connexion de '.$user->email);

            return redirect()->intended($user->dashboardRoute());
        }

        throw ValidationException::withMessages(['email' => __('auth.failed')]);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $role = Role::where('slug', Role::CLIENT)->firstOrFail();

        $user = User::create([
            'role_id' => $role->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'is_active' => true,
        ]);

        Client::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record('auth.register', 'authentification', 'Nouveau client : '.$user->email);

        return redirect()->route('client.dashboard');
    }

    public function logout(Request $request)
    {
        ActivityLog::record('auth.logout', 'authentification', 'Déconnexion');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }
}
