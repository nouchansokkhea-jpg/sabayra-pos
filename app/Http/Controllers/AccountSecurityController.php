<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Security\SessionManagementService;
use App\Services\Security\TwoFactorAuthenticationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountSecurityController extends Controller
{
    public function __construct(
        public TwoFactorAuthenticationService $twoFactorService,
        public SessionManagementService $sessionService
    ) {
    }

    /**
     * Render personal 2FA & active device session management (available to Super Admins and users without a tenant).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $sessionState = $this->sessionService->getActiveSessions($user, $request);

        return view('account.security', [
            'user' => $user,
            'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            'twoFactorPendingSetup' => $user->hasPendingTwoFactorSetup(),
            'twoFactorSetupPayload' => $this->twoFactorService->getPendingSetupPayload($user),
            'twoFactorRecoveryCodesPlain' => session('two_factor_recovery_codes_plain'),
            'remainingRecoveryCodesCount' => is_array($user->two_factor_recovery_codes)
                ? count($user->two_factor_recovery_codes)
                : 0,
            'sessionManagementSupported' => $sessionState['supported'],
            'activeSessions' => $sessionState['sessions'],
        ]);
    }

    /**
     * Initiate TOTP 2FA setup.
     */
    public function setupTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('account.security.index')
                ->with('status', 'Two-Factor Authentication is already active on your account.');
        }

        $this->twoFactorService->beginSetup($user);

        return redirect()->route('account.security.index')
            ->with('status', 'Scan the QR code below and enter the 6-digit authenticator code to activate 2FA.');
    }

    /**
     * Confirm TOTP code and activate 2FA.
     */
    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $result = $this->twoFactorService->confirmSetup($user, $validated['code']);

        if (! $result['ok']) {
            return redirect()->route('account.security.index')
                ->withErrors(['code' => $result['error'] ?? 'Invalid verification code.']);
        }

        return redirect()->route('account.security.index')
            ->with('status', 'Two-Factor Authentication is now active. Store your recovery codes in a safe place.')
            ->with('two_factor_recovery_codes_plain', $result['recovery_codes'] ?? []);
    }

    /**
     * Cancel pending 2FA setup.
     */
    public function cancelTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->twoFactorService->cancelSetup($user);

        return redirect()->route('account.security.index')
            ->with('status', 'Pending Two-Factor Authentication setup canceled.');
    }

    /**
     * Regenerate backup recovery codes.
     */
    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password:web'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('account.security.index')
                ->withErrors(['current_password' => 'Enable Two-Factor Authentication first.']);
        }

        $codes = $this->twoFactorService->regenerateRecoveryCodes($user);

        return redirect()->route('account.security.index')
            ->with('status', 'New backup recovery codes generated. Previous codes are now invalid.')
            ->with('two_factor_recovery_codes_plain', $codes);
    }

    /**
     * Disable 2FA (blocked when mandatory Super Admin MFA policy is active).
     */
    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password:web'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->isSuperAdmin() && config('security.require_super_admin_mfa', false)) {
            return redirect()->route('account.security.index')
                ->withErrors(['current_password' => 'Multi-Factor Authentication cannot be disabled for Super Administrators under active security policy.']);
        }

        $this->twoFactorService->disable($user);

        return redirect()->route('account.security.index')
            ->with('status', 'Two-Factor Authentication has been disabled.');
    }

    /**
     * Revoke all other active sessions across devices.
     */
    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password:web'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $revoked = $this->sessionService->revokeOtherSessions($user, $request);

        return redirect()->route('account.security.index')
            ->with('status', "Signed out {$revoked} other session(s) across your devices.");
    }
}
