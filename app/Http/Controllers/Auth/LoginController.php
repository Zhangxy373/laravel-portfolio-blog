<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm(string $locale)
    {
        return view('pages.auth.login', compact('locale'));
    }

    public function login(Request $request, string $locale)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $throttleKey = 'login:' . $request->ip();
        
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            SecurityEvent::log(
                SecurityEvent::TYPE_BRUTE_FORCE,
                SecurityEvent::SEVERITY_HIGH,
                ['email' => $request->email]
            );

            throw ValidationException::withMessages([
                'email' => [__('Too many login attempts. Please try again later.')],
            ]);
        }

        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            
            $request->session()->regenerate();
            
            $user = Auth::user();
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            return redirect()->intended(route('home', ['locale' => $locale]));
        }

        RateLimiter::hit($throttleKey, 60);
        
        SecurityEvent::log(
            SecurityEvent::TYPE_LOGIN_FAILED,
            SecurityEvent::SEVERITY_INFO,
            ['email' => $request->email]
        );

        throw ValidationException::withMessages([
            'email' => [__('These credentials do not match our records.')],
        ]);
    }

    public function logout(Request $request, string $locale)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home', ['locale' => $locale]);
    }
}
