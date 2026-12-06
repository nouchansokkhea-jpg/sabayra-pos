@php
    $navBase = 'group flex items-center gap-x-3 rounded-xl px-3 py-2 text-[13px] font-medium transition-all min-h-[38px]';
    $navActive = 'bg-brand-500 text-white shadow-sm font-semibold';
    $navIdle = 'text-slate-300 hover:bg-slate-800/80 hover:text-white';
@endphp

<ul role="list" class="flex flex-col flex-1 gap-y-1 pb-6">
    <li>
        @php $active = request()->routeIs('admin.dashboard'); @endphp
        <a href="{{ route('admin.dashboard') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="layout-dashboard" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>{{ __('app.dashboard') }}</span>
        </a>
    </li>

    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Platform Core</p>
    </li>

    <li>
        @php $active = request()->routeIs('admin.businesses.*'); @endphp
        <a href="{{ route('admin.businesses.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="store" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>All Businesses</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('admin.users.*'); @endphp
        <a href="{{ route('admin.users.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="users" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>User Accounts</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('admin.categories.*'); @endphp
        <a href="{{ route('admin.categories.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="tags" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>Business Sectors</span>
        </a>
    </li>

    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Billing &amp; Revenue</p>
    </li>

    <li>
        @php $active = request()->routeIs('admin.subscriptions.*'); @endphp
        <a href="{{ route('admin.subscriptions.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="shield-check" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>Subscriptions</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('admin.plans.*'); @endphp
        <a href="{{ route('admin.plans.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="credit-card" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>Pricing Plans</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('admin.payments.*'); @endphp
        <a href="{{ route('admin.payments.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="banknote" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>Payments &amp; Invoices</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('admin.analytics.*'); @endphp
        <a href="{{ route('admin.analytics.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="trending-up" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>Revenue Analytics</span>
        </a>
    </li>

    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Operations &amp; Support</p>
    </li>

    <li>
        @php $active = request()->routeIs('admin.support.*'); @endphp
        <a href="{{ route('admin.support.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="help-circle" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>Support Management</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('admin.activity-logs.*'); @endphp
        <a href="{{ route('admin.activity-logs.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="activity" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>System Activity Logs</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('admin.settings.*'); @endphp
        <a href="{{ route('admin.settings.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navBase }} {{ $active ? $navActive : $navIdle }}">
            <x-icon name="settings" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span>Platform Settings</span>
        </a>
    </li>
</ul>
