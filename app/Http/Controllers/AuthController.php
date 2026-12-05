<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Одне загальне повідомлення: не розкриваємо, що саме хибне (UI-01).
        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Невірна електронна пошта або пароль.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('requests.index'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    /** FR-01: реєструється лише клієнт; роль з форми не приймається. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            // NIST SP 800-63B-4: від 15 символів, без довільних вимог до класів символів
            'password' => ['required', 'confirmed', Password::min(15)->max(128)],
        ], [
            'email.unique' => 'Користувач із такою електронною поштою вже існує.',
            'password.min' => 'Пароль має містити щонайменше 15 символів.',
            'password.confirmed' => 'Підтвердження пароля не збігається.',
        ]);

        $user = new User($data);
        $user->role = User::CLIENT;
        $user->is_active = true;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('requests.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
