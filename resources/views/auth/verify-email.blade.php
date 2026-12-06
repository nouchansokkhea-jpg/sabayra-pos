<x-guest-layout>
    <div class="bg-white rounded-[28px] shadow-2xl shadow-navy-950/60 p-8 sm:p-10 border border-slate-100">
        <div class="text-center mb-6">
            <a href="{{ route('home') }}" class="inline-flex flex-col items-center group">
                <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-14 h-14 rounded-2xl object-contain mb-2 shadow-md shadow-brand-500/20 group-hover:scale-105 transition" />
                <span class="text-2xl font-black tracking-tight text-slate-900">SABAYRA</span>
            </a>
        </div>

        <div class="mb-5 text-center space-y-2">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-50 border border-brand-200 text-[11px] font-bold text-brand-700">
                <x-icon name="mail" size="xs" />
                <span>{{ __('Email Verification Required') }}</span>
            </div>
            <h1 class="text-xl font-black text-slate-900 tracking-tight">{{ __('Verify Your Email') }}</h1>
            <p class="text-xs text-slate-600 leading-relaxed">
                {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
            </p>
        </div>

        @if (session('status') == 'verification-link-sent')
            <x-alert type="success" class="mb-5">
                {{ __('A new verification link has been sent to the email address you provided during registration.') }}
            </x-alert>
        @endif

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto flex-1">
                @csrf
                <x-primary-button class="w-full justify-center py-3">
                    <x-icon name="mail" size="sm" />
                    <span>{{ __('Resend Verification Email') }}</span>
                </x-primary-button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="sb-btn-ghost text-xs text-slate-500 hover:text-slate-800">
                    <x-icon name="log-out" size="xs" />
                    <span>{{ __('Log Out') }}</span>
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
