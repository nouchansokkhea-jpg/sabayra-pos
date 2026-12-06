<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request without leaking account existence or reset tokens.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = mb_strtolower(trim((string) $validated['email']));
        $user = User::where('email', $email)->where('status', 'active')->first();

        if ($user) {
            try {
                Password::sendResetLink(['email' => $user->email]);
            } catch (\Throwable $mailException) {
                Log::error('Password reset email dispatch failed', [
                    'user_id' => $user->id,
                    'exception' => $mailException::class,
                ]);
            }
        }

        return back()->with(
            'status',
            'If an active account exists for that email address, a password reset link has been sent.'
        );
    }
}
