<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                Account Security &amp; Multi-Factor Authentication
            </h2>
            @if ($user->isSuperAdmin())
                <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">
                    &larr; Super Admin Console
                </a>
            @else
                <a href="{{ route('business.dashboard') }}" class="px-3.5 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold hover:bg-orange-500 transition">
                    &larr; Merchant Workspace
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error') || $errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-semibold">
                {{ session('error') ?? $errors->first() }}
            </div>
        @endif

        <!-- Two-Factor Authentication Card -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6 space-y-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Two-Factor Authentication (TOTP)</h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">Protect your account with Google Authenticator, Authy, or 1Password.</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $twoFactorEnabled ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $twoFactorEnabled ? 'Active' : 'Not Enabled' }}
                </span>
            </div>

            @if (is_array($twoFactorRecoveryCodesPlain) && count($twoFactorRecoveryCodesPlain) > 0)
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-2">
                    <p class="text-xs font-bold text-amber-900">Save your single-use recovery codes immediately (shown once):</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 font-mono text-xs font-bold text-slate-900">
                        @foreach ($twoFactorRecoveryCodesPlain as $code)
                            <div class="px-2.5 py-1.5 rounded bg-white border border-amber-200 text-center">{{ $code }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (! $twoFactorEnabled && ! $twoFactorPendingSetup)
                <form method="POST" action="{{ route('account.security.2fa.setup') }}">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-bold transition">
                        Set Up Authenticator App
                    </button>
                </form>
            @elseif ($twoFactorPendingSetup && $twoFactorSetupPayload)
                <div class="space-y-4">
                    <div class="p-4 bg-white rounded-xl border border-slate-200 inline-block">
                        {!! $twoFactorSetupPayload['qr_svg'] !!}
                    </div>
                    <p class="text-xs font-mono text-slate-700 dark:text-slate-300">
                        Setup Key: <strong>{{ $twoFactorSetupPayload['secret'] }}</strong>
                    </p>
                    <form method="POST" action="{{ route('account.security.2fa.confirm') }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="text" name="code" inputmode="numeric" maxlength="6" required placeholder="6-digit code"
                               class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm px-3.5 py-2 font-mono w-40">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">
                            Confirm &amp; Activate
                        </button>
                    </form>
                    <form method="POST" action="{{ route('account.security.2fa.cancel') }}">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-slate-700">Cancel pending setup</button>
                    </form>
                </div>
            @else
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    Remaining unused recovery codes: <strong>{{ $remainingRecoveryCodesCount }}</strong>
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <form method="POST" action="{{ route('account.security.2fa.recovery-codes') }}" class="space-y-2">
                        @csrf
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Confirm Password to Regenerate Codes</label>
                        <div class="flex gap-2">
                            <input type="password" name="current_password" required placeholder="Current password"
                                   class="flex-1 min-w-0 rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-xs px-3 py-2">
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold shrink-0">Regenerate</button>
                        </div>
                    </form>

                    @if (! ($user->isSuperAdmin() && config('security.require_super_admin_mfa')))
                        <form method="POST" action="{{ route('account.security.2fa.disable') }}" class="space-y-2">
                            @csrf
                            @method('DELETE')
                            <label class="block text-xs font-bold text-rose-700 dark:text-rose-400">Confirm Password to Disable 2FA</label>
                            <div class="flex gap-2">
                                <input type="password" name="current_password" required placeholder="Current password"
                                       class="flex-1 min-w-0 rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-xs px-3 py-2">
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold shrink-0">Disable</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <!-- Active Device Sessions -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6 space-y-4 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Active Device Sessions</h3>
            <form method="POST" action="{{ route('account.security.sessions.revoke-others') }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="password" name="current_password" required placeholder="Current password"
                       class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-xs px-3 py-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                    Sign Out Other Devices
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
