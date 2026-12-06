<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Security\SecurityActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();
        $newHash = Hash::make($validated['password']);

        $user->forceFill([
            'password' => $newHash,
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();

        if ($request->hasSession()) {
            $request->session()->put('sabayra_pw_hash_' . $user->getAuthIdentifier(), $newHash);
        }

        app(\App\Services\Security\SessionManagementService::class)->revokeOtherSessions($user, $request);
        app(SecurityActivityService::class)->record($user, 'password_changed', $request);

        return back()->with('status', 'password-updated');
    }
}
