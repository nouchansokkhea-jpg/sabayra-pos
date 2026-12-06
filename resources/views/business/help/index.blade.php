<x-business-layout title="Help Center" heading="Help Center & Support">
<div class="space-y-6">
    <x-page-header
        :title="__('Help Center & Support')"
        :description="__('Frequently asked questions, localized Cambodia support, and direct ticket submission.')"
    >
        <x-slot:actions>
            <a href="https://t.me/sabayra_support" target="_blank" rel="noopener noreferrer" class="sb-btn-secondary">
                <x-icon name="message-square" size="sm" class="text-sky-500" />
                <span>{{ __('Telegram Hotline') }}</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: FAQs & Tickets -->
        <div class="lg:col-span-2 space-y-6">
            <x-card :title="__('Frequently Asked Questions')">
                <div class="space-y-3" x-data="{ openFaq: 1 }">
                    @php
                        $faqs = [
                            1 => [
                                'q' => __('How does Bakong KHQR dynamic payment work?'),
                                'a' => __('When a customer places an order or checks out via POS, SABAYRA generates a standard Bakong KHQR payload containing your merchant Bakong ID, order ID, and exact amount in USD or KHR. Customers scan with ABA, Wing, ACLEDA, or any Bakong banking app.'),
                            ],
                            2 => [
                                'q' => __('Can I connect thermal receipt printers?'),
                                'a' => __('Yes! Under Operations > Printer Management, you can configure standard ESC/POS 58mm and 80mm network (LAN/WiFi), USB, and Bluetooth receipt printers for both cashier receipts and kitchen order slips.'),
                            ],
                            3 => [
                                'q' => __('How do ingredient deductions work for restaurants?'),
                                'a' => __('Under Management > Recipes & BOM, associate inventory items with dishes (e.g. 200g beef, 1 cup rice). When an order completes, stock counts automatically deduct and trigger low-stock alerts when thresholds are reached.'),
                            ],
                            4 => [
                                'q' => __('Are there transaction fees or limits on products?'),
                                'a' => __('Currently all SABAYRA merchant tools, POS terminals, and digital menu features include unlimited products, orders, and branches under your workspace plan.'),
                            ],
                        ];
                    @endphp

                    @foreach ($faqs as $idx => $faq)
                        <div class="border border-slate-200 dark:border-slate-700/80 rounded-2xl p-4 bg-slate-50/50 dark:bg-slate-900/40">
                            <button type="button"
                                    @click="openFaq = (openFaq === {{ $idx }} ? null : {{ $idx }})"
                                    :aria-expanded="(openFaq === {{ $idx }}).toString()"
                                    class="w-full flex items-center justify-between gap-3 text-left font-semibold text-sm text-slate-900 dark:text-white">
                                <span>{{ $faq['q'] }}</span>
                                <x-icon name="chevron-down" size="sm" class="text-slate-400 shrink-0 transition-transform duration-150" x-bind:class="openFaq === {{ $idx }} ? 'rotate-180 text-brand-500' : ''" />
                            </button>
                            <div x-show="openFaq === {{ $idx }}" x-transition x-cloak class="mt-2.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <x-card :title="__('Your Support Inquiries')">
                @if ($tickets->isEmpty())
                    <x-empty-state
                        icon="help-circle"
                        :title="__('No support tickets yet')"
                        :description="__('If you run into any setup question, submit a ticket on the right and our Phnom Penh team will respond promptly.')"
                    />
                @else
                    <div class="space-y-3">
                        @foreach ($tickets as $t)
                            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700/70 bg-slate-50/50 dark:bg-slate-900/40 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $t->subject }}</span>
                                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $t->status === 'resolved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300' }}">
                                            {{ ucfirst($t->status) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-400 mt-1">{{ $t->created_at->diffForHumans() }} &middot; Category: {{ ucfirst($t->category) }}</p>
                                </div>
                                <span class="text-xs text-slate-400 font-mono shrink-0">#{{ substr($t->id, 0, 8) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Right: Submit Support Ticket Form -->
        <div>
            <x-card :title="__('Submit In-App Ticket')" :subtitle="__('Our support team in Phnom Penh responds within 2–4 business hours.')">
                <form method="POST" action="{{ route('business.help.store-ticket') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="help_subject" class="sb-label">{{ __('Subject') }} <span class="text-rose-500">*</span></label>
                        <input id="help_subject" type="text" name="subject" required placeholder="e.g. Printer connection question" class="sb-input">
                        <x-input-error :messages="$errors->get('subject')" />
                    </div>

                    <div>
                        <label for="help_category" class="sb-label">{{ __('Category') }}</label>
                        <select id="help_category" name="category" class="sb-select">
                            <option value="technical">{{ __('Technical / Hardware') }}</option>
                            <option value="billing">{{ __('Billing / Account') }}</option>
                            <option value="general">{{ __('General Question') }}</option>
                            <option value="feature_request">{{ __('Feature Request') }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="help_message" class="sb-label">{{ __('Message') }} <span class="text-rose-500">*</span></label>
                        <textarea id="help_message" name="message" rows="4" required placeholder="Describe what you need assistance with..." class="sb-textarea"></textarea>
                        <x-input-error :messages="$errors->get('message')" />
                    </div>

                    <button type="submit" class="sb-btn-primary w-full">
                        <x-icon name="check" size="sm" />
                        <span>{{ __('Send Ticket') }}</span>
                    </button>
                </form>
            </x-card>
        </div>
    </div>
</div>
</x-business-layout>
