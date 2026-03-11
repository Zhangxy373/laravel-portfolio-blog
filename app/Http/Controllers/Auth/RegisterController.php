<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Blacklist;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function showRegistrationForm(string $locale)
    {
        return view('pages.auth.register', compact('locale'));
    }

    public function register(Request $request, string $locale)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        if (Blacklist::isBlacklisted('ip', $request->ip())) {
            return back()->withErrors(['email' => __('Registration from your IP is not allowed.')]);
        }

        $emailDomain = explode('@', $request->email)[1] ?? '';
        if (Blacklist::isBlacklisted('email_domain', $emailDomain)) {
            return back()->withErrors(['email' => __('Registration with this email domain is not allowed.')]);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user',
            'status' => 'active',
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('verification.notice', ['locale' => $locale]);
    }
}
