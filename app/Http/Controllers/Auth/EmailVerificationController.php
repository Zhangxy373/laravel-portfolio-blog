<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function notice(string $locale)
    {
        return auth()->user()->hasVerifiedEmail()
            ? redirect()->route('home', ['locale' => $locale])
            : view('pages.auth.verify-email', compact('locale'));
    }

    public function verify(EmailVerificationRequest $request, string $locale)
    {
        $request->fulfill();

        return redirect()->route('home', ['locale' => $locale])
            ->with('success', __('Email verified successfully.'));
    }

    public function resend(Request $request, string $locale)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home', ['locale' => $locale]);
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', __('Verification link sent!'));
    }
}
