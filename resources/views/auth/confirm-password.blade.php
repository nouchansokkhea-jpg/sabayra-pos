<x-guest-layout>
    <div class="bg-white rounded-[28px] shadow-2xl shadow-navy-950/60 p-8 sm:p-10 border border-slate-100">
        <div class="text-center mb-6">
            <a href="{{ route('home') }}" class="inline-flex flex-col items-center group">
                <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-14 h-14 rounded-2xl object-contain mb-2 shadow-md shadow-brand-500/20 group-hover:scale-105 transition" />
                <span class="text-2xl font-black tracking-tight text-slate-900">SABAYRA</span>
            </a>
        </div>

        <div class="mb-5 text-center space-y-1.5">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-50 border border-brand-200 text-[11px] font-bold text-brand-700">
                <x-icon name="shield-check" size="xs" />
                <span>{{ __('Security Verification') }}</span>
            </div>
            <h1 class="text-xl font-black text-slate-900 tracking-tight">{{ __('Confirm Your Password') }}</h1>
            <p class="text-xs text-slate-500 leading-relaxed">
                {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
            </p>
        </div>

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
            @csrf

            <div>
                <x-input-label for="password" :value="__('Password')" class="text-slate-700" />
                <x-text-input id="password"
                              class="mt-1.5 block w-full bg-slate-50 text-slate-900 border-slate-200"
                              type="password"
                              name="password"
                              required
                              autocomplete="current-password"
                              placeholder="••••••••" />
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>

            <div class="pt-2">
                <x-primary-button class="w-full justify-center py-3">
                    <x-icon name="shield-check" size="sm" />
                    <span>{{ __('Confirm') }}</span>
                </x-primary-button>
            </div>
        </form>
    </div>
</x-guest-layout>
