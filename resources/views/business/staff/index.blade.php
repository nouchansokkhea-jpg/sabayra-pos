<x-business-layout title="Staff & Roles" heading="Staff & Role Management">
<div class="space-y-6"
     x-data="{
        showTransferModal: false,
        showEditModal: false,
        editingMember: { id: '', name: '', email: '', role: 'cashier', branch_id: '', is_active: '1' }
     }"
     @keydown.escape.window="showTransferModal = false; showEditModal = false">

    <x-page-header
        :title="__('Staff & Role Management')"
        :subtitle="__('Manage team members, branch assignments, RBAC roles, and primary business ownership.')">
        <x-slot:actions>
            <x-badge type="brand" size="md">
                <x-icon name="shield-check" size="xs" class="mr-1" />
                {{ __('Strict 1 Business = 1 Owner Enforced') }}
            </x-badge>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left Column: Owner Card & Staff Roster -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Designated Business Owner Card -->
            <div class="sb-card p-5 sm:p-6 border-amber-300/80 dark:border-amber-500/40 bg-gradient-to-br from-amber-50/60 via-white to-white dark:from-amber-950/20 dark:via-slate-800 dark:to-slate-800">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="relative shrink-0">
                            <div class="w-12 h-12 rounded-2xl bg-brand-100 dark:bg-brand-500/20 border border-brand-200 dark:border-brand-500/30 text-brand-600 dark:text-brand-400 flex items-center justify-center font-black text-lg uppercase">
                                {{ strtoupper(substr($owner->name ?? 'O', 0, 1)) }}
                            </div>
                            <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-amber-500 text-white flex items-center justify-center border-2 border-white dark:border-slate-800 shadow-xs" title="{{ __('Primary Owner') }}">
                                <x-icon name="shield-check" size="xs" />
                            </span>
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900 dark:text-white truncate">{{ $owner->name ?? __('Business Owner') }}</h2>
                                <x-badge type="warning" size="sm">{{ __('Designated Business Owner') }}</x-badge>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                                <span class="inline-flex items-center gap-1.5 truncate">
                                    <x-icon name="mail" size="xs" class="text-slate-400" />
                                    <span>{{ $owner->email ?? '-' }}</span>
                                </span>
                                @if ($owner?->phone)
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-icon name="phone" size="xs" class="text-slate-400" />
                                        <span>{{ $owner->phone }}</span>
                                    </span>
                                @endif
                            </div>
                            <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ __('Full workspace authority. Cannot be edited or removed via standard staff management.') }}
                            </p>
                        </div>
                    </div>

                    @if ($isOwner)
                        <div class="shrink-0">
                            <button type="button"
                                    @click="showTransferModal = true"
                                    class="sb-btn-secondary border-amber-300 dark:border-amber-500/40 text-amber-800 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/30 w-full sm:w-auto">
                                <x-icon name="refresh" size="sm" />
                                <span>{{ __('Transfer Ownership') }}</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Team Staff Members List -->
            <x-card :title="__('Team & Staff Members')" :subtitle="__('Assigned roles scoped exclusively to this business workspace.')">
                <x-slot:headerActions>
                    <x-badge type="neutral" size="sm">{{ $staffMembers->count() }} {{ __('Members') }}</x-badge>
                </x-slot:headerActions>

                <div class="space-y-3">
                    @forelse ($staffMembers as $member)
                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 hover:border-brand-300 dark:hover:border-brand-500/40 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-3.5 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-sm uppercase shrink-0">
                                    {{ strtoupper(substr($member->user->name ?? 'S', 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $member->user->name ?? __('Unknown User') }}</span>

                                        @if ($member->role === 'manager')
                                            <x-badge type="brand" size="sm">{{ __('Manager') }}</x-badge>
                                        @elseif ($member->role === 'cashier')
                                            <x-badge type="success" size="sm">{{ __('Cashier') }}</x-badge>
                                        @elseif ($member->role === 'kitchen')
                                            <x-badge type="warning" size="sm">{{ __('Kitchen (KDS)') }}</x-badge>
                                        @elseif ($member->role === 'waiter')
                                            <x-badge type="info" size="sm">{{ __('Waiter / Floor') }}</x-badge>
                                        @else
                                            <x-badge type="neutral" size="sm">{{ ucfirst($member->role) }}</x-badge>
                                        @endif

                                        @if ($member->is_active)
                                            <x-badge type="success" size="sm">{{ __('Active') }}</x-badge>
                                        @else
                                            <x-badge type="danger" size="sm">{{ __('Disabled') }}</x-badge>
                                        @endif
                                    </div>

                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                        <span class="inline-flex items-center gap-1 truncate">
                                            <x-icon name="mail" size="xs" />
                                            <span>{{ $member->user->email ?? '-' }}</span>
                                        </span>
                                        @if ($member->user->phone)
                                            <span class="inline-flex items-center gap-1">
                                                <x-icon name="phone" size="xs" />
                                                <span>{{ $member->user->phone }}</span>
                                            </span>
                                        @endif
                                        <span class="inline-flex items-center gap-1">
                                            <x-icon name="store" size="xs" />
                                            <span>{{ $member->branch->name ?? __('All Branches') }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            @if ($canManageStaff)
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <button type="button"
                                            @click="editingMember = {
                                                id: {{ $member->id }},
                                                name: @js($member->user->name ?? ''),
                                                email: @js($member->user->email ?? ''),
                                                role: @js($member->role),
                                                branch_id: @js((string) ($member->branch_id ?? '')),
                                                is_active: '{{ $member->is_active ? '1' : '0' }}'
                                            }; showEditModal = true"
                                            class="sb-btn-secondary py-1.5 px-3 text-xs">
                                        <x-icon name="edit" size="xs" />
                                        <span>{{ __('Edit') }}</span>
                                    </button>

                                    <form method="POST" action="{{ route('business.staff.update', $member) }}" class="inline">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="role" value="{{ $member->role }}">
                                        <input type="hidden" name="branch_id" value="{{ $member->branch_id }}">
                                        <input type="hidden" name="is_active" value="{{ $member->is_active ? 0 : 1 }}">
                                        <button type="submit"
                                                class="sb-btn-secondary py-1.5 px-3 text-xs {{ $member->is_active ? 'text-amber-700 dark:text-amber-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                                            <span>{{ $member->is_active ? __('Disable') : __('Enable') }}</span>
                                        </button>
                                    </form>

                                    @if ($isOwner)
                                        <form method="POST"
                                              action="{{ route('business.staff.destroy', $member) }}"
                                              class="inline"
                                              onsubmit="return confirm(@js(__('Remove ') . ($member->user->name ?? __('this team member')) . __(' from this business? They will immediately lose workspace access.')))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="sb-btn-ghost py-1.5 px-2.5 text-xs text-rose-600 hover:text-rose-700 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/30"
                                                    title="{{ __('Remove Staff Member') }}"
                                                    aria-label="{{ __('Remove Staff Member') }}">
                                                <x-icon name="trash" size="xs" />
                                                <span class="sr-only sm:not-sr-only">{{ __('Remove') }}</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <x-empty-state
                            icon="users"
                            :title="__('No staff members assigned yet')"
                            :description="__('Invite cashiers, waiters, kitchen staff, or managers to delegate daily store operations.')" />
                    @endforelse
                </div>
            </x-card>
        </div>

        <!-- Right Column: Invite / Add Staff Member Form -->
        <div>
            <x-card :title="__('Add Staff Member')" :subtitle="__('Assign a team member with least-privilege RBAC access.')">
                <form method="POST" action="{{ route('business.staff.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="staff_name" class="sb-label">{{ __('Full Name') }} <span class="text-rose-500">*</span></label>
                        <x-text-input id="staff_name" name="name" type="text" :value="old('name')" required placeholder="e.g. Sokha Dara" />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>

                    <div>
                        <label for="staff_email" class="sb-label">{{ __('Email Address') }} <span class="text-rose-500">*</span></label>
                        <x-text-input id="staff_email" name="email" type="email" :value="old('email')" required placeholder="staff@yourbusiness.com" />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>

                    <div>
                        <label for="staff_phone" class="sb-label">{{ __('Phone Number') }}</label>
                        <x-text-input id="staff_phone" name="phone" type="text" :value="old('phone')" placeholder="+855 12 345 678" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>

                    <div>
                        <label for="staff_role" class="sb-label">{{ __('Staff Role (RBAC)') }} <span class="text-rose-500">*</span></label>
                        <x-select id="staff_role" name="role" required>
                            @if ($isOwner)
                                <option value="manager" {{ old('role') === 'manager' ? 'selected' : '' }}>{{ __('Manager (Operations & Reports)') }}</option>
                            @endif
                            <option value="cashier" {{ old('role', 'cashier') === 'cashier' ? 'selected' : '' }}>{{ __('Cashier (POS & Checkout)') }}</option>
                            <option value="waiter" {{ old('role') === 'waiter' ? 'selected' : '' }}>{{ __('Waiter / Floor (Orders & Tables)') }}</option>
                            <option value="kitchen" {{ old('role') === 'kitchen' ? 'selected' : '' }}>{{ __('Kitchen / Chef (KDS Display)') }}</option>
                            <option value="inventory" {{ old('role') === 'inventory' ? 'selected' : '' }}>{{ __('Inventory Clerk (Stock & Suppliers)') }}</option>
                        </x-select>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ __('Owner role cannot be assigned when adding staff. Use Transfer Ownership instead.') }}
                        </p>
                        <x-input-error :messages="$errors->get('role')" class="mt-1" />
                    </div>

                    <div>
                        <label for="staff_branch" class="sb-label">{{ __('Assigned Branch') }}</label>
                        <x-select id="staff_branch" name="branch_id">
                            <option value="">{{ __('All Branches / Main Outlet') }}</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (string) old('branch_id') === (string) $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </x-select>
                        <x-input-error :messages="$errors->get('branch_id')" class="mt-1" />
                    </div>

                    <div>
                        <label for="staff_password" class="sb-label">{{ __('Initial Password (For New Users)') }}</label>
                        <x-text-input id="staff_password" name="password" type="password" autocomplete="new-password" placeholder="••••••••" />
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ __('Leave blank to auto-generate if user already holds a SABAYRA account.') }}
                        </p>
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>

                    <button type="submit" class="sb-btn-primary w-full justify-center">
                        <x-icon name="plus" size="sm" />
                        <span>{{ __('Add Staff Member') }}</span>
                    </button>
                </form>
            </x-card>
        </div>
    </div>

    <!-- Ownership Transfer Modal (Owner / Super Admin Only) -->
    @if ($isOwner)
        <div x-show="showTransferModal"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-labelledby="transfer-modal-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
            <div class="absolute inset-0" @click="showTransferModal = false"></div>

            <div class="relative w-full max-w-lg sb-card p-6 border-amber-300 dark:border-amber-500/40 shadow-2xl space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">{{ __('Critical Action') }}</span>
                        <h3 id="transfer-modal-title" class="text-lg font-bold text-slate-900 dark:text-white mt-0.5">{{ __('Transfer Business Ownership') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            {{ __('Hand over primary ownership of') }} <strong class="text-slate-800 dark:text-slate-200">{{ $business->name }}</strong>.
                        </p>
                    </div>
                    <button type="button" @click="showTransferModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700">
                        <x-icon name="x" size="sm" />
                    </button>
                </div>

                <x-alert type="warning">
                    {{ __('Ownership transfer is atomic: the recipient becomes the sole Designated Owner and your current ownership privileges will be reassigned to the fallback role below.') }}
                </x-alert>

                <form method="POST"
                      action="{{ route('business.staff.transfer-ownership') }}"
                      class="space-y-4"
                      onsubmit="return confirm(@js(__('Proceed with transferring primary ownership of this business?')))">
                    @csrf

                    <div>
                        <label for="new_owner_id" class="sb-label">{{ __('Select New Owner (Active Team Member)') }} <span class="text-rose-500">*</span></label>
                        <x-select id="new_owner_id" name="new_owner_id" required>
                            <option value="">{{ __('Choose a staff member...') }}</option>
                            @foreach ($staffMembers as $member)
                                <option value="{{ $member->user_id }}">
                                    {{ $member->user->name }} ({{ $member->user->email }}) - {{ ucfirst($member->role) }}
                                </option>
                            @endforeach
                        </x-select>
                        <x-input-error :messages="$errors->get('new_owner_id')" class="mt-1" />
                    </div>

                    <div>
                        <label for="previous_owner_role" class="sb-label">{{ __('Your New Role After Transfer') }} <span class="text-rose-500">*</span></label>
                        <x-select id="previous_owner_role" name="previous_owner_role" required>
                            <option value="manager">{{ __('Manager') }}</option>
                            <option value="cashier">{{ __('Cashier') }}</option>
                            <option value="waiter">{{ __('Waiter') }}</option>
                            <option value="kitchen">{{ __('Kitchen') }}</option>
                            <option value="inventory">{{ __('Inventory Clerk') }}</option>
                        </x-select>
                        <x-input-error :messages="$errors->get('previous_owner_role')" class="mt-1" />
                    </div>

                    @if (!Auth::user()?->isSuperAdmin())
                        <div>
                            <label for="transfer_password" class="sb-label">{{ __('Confirm Your Password') }} <span class="text-rose-500">*</span></label>
                            <x-text-input id="transfer_password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••" />
                            <x-input-error :messages="$errors->get('password')" class="mt-1" />
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200 dark:border-slate-700">
                        <button type="button" @click="showTransferModal = false" class="sb-btn-secondary">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="sb-btn-danger">
                            <x-icon name="shield-check" size="sm" />
                            <span>{{ __('Confirm Transfer') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Edit Staff Modal -->
    <div x-show="showEditModal"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="edit-staff-modal-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
        <div class="absolute inset-0" @click="showEditModal = false"></div>

        <div class="relative w-full max-w-md sb-card p-6 shadow-2xl space-y-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 id="edit-staff-modal-title" class="text-lg font-bold text-slate-900 dark:text-white">{{ __('Edit Staff Permissions') }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-text="editingMember.name + ' (' + editingMember.email + ')'"></p>
                </div>
                <button type="button" @click="showEditModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700">
                    <x-icon name="x" size="sm" />
                </button>
            </div>

            <form method="POST" :action="'/app/staff/' + editingMember.id" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="edit_staff_role" class="sb-label">{{ __('Role') }} <span class="text-rose-500">*</span></label>
                    <select id="edit_staff_role" name="role" x-model="editingMember.role" required class="sb-select">
                        @if ($isOwner)
                            <option value="manager">{{ __('Manager') }}</option>
                        @endif
                        <option value="cashier">{{ __('Cashier') }}</option>
                        <option value="waiter">{{ __('Waiter') }}</option>
                        <option value="kitchen">{{ __('Kitchen') }}</option>
                        <option value="inventory">{{ __('Inventory Clerk') }}</option>
                    </select>
                </div>

                <div>
                    <label for="edit_staff_branch" class="sb-label">{{ __('Assigned Branch') }}</label>
                    <select id="edit_staff_branch" name="branch_id" x-model="editingMember.branch_id" class="sb-select">
                        <option value="">{{ __('All Branches / Main Outlet') }}</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="edit_staff_active" class="sb-label">{{ __('Account Status') }}</label>
                    <select id="edit_staff_active" name="is_active" x-model="editingMember.is_active" class="sb-select">
                        <option value="1">{{ __('Active (Allowed Login & POS)') }}</option>
                        <option value="0">{{ __('Disabled (Access Revoked)') }}</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200 dark:border-slate-700">
                    <button type="button" @click="showEditModal = false" class="sb-btn-secondary">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="sb-btn-primary">
                        <x-icon name="check" size="sm" />
                        <span>{{ __('Save Changes') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
</x-business-layout>
