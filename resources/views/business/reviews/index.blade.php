<x-business-layout title="Customer Reviews" heading="Customer Reviews & Ratings">
<div class="space-y-6">
    <x-page-header
        title="Customer Reviews & Ratings"
        description="Monitor diner feedback, track your 5-star reputation, and respond to public reviews."
    />

    <!-- Review Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Average Rating</span>
            <p class="text-2xl font-extrabold text-amber-500 mt-1 tabular-nums flex items-center gap-1.5">
                <span>{{ $stats['average_rating'] }} / 5.0</span>
                <x-icon name="star" size="md" class="fill-amber-400 text-amber-500" />
            </p>
        </div>
        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Reviews</span>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $stats['total_reviews'] }}</p>
        </div>
        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">5-Star Feedback</span>
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['five_star_count'] }}</p>
        </div>
        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pending Reply</span>
            <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $stats['pending_responses'] }}</p>
        </div>
    </div>

    <!-- Reviews Listing -->
    @if ($reviews->isEmpty())
        <x-empty-state
            icon="star"
            title="No customer reviews yet"
            description="Once customers submit feedback through your digital storefront, reviews will appear here for public reply."
        />
    @else
        <div class="space-y-4">
            @foreach ($reviews as $rev)
                <div class="sb-card p-5 sm:p-6 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="font-bold text-slate-900 dark:text-white text-sm">{{ $rev->customer_name }}</span>
                            <span class="inline-flex items-center gap-0.5 text-amber-500 text-xs font-bold" aria-label="{{ $rev->rating }} out of 5 stars">
                                {{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}
                            </span>
                        </div>
                        <span class="text-xs text-slate-400">{{ $rev->created_at->diffForHumans() }}</span>
                    </div>

                    <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">{{ $rev->comment }}</p>

                    @if ($rev->merchant_response)
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/70 text-xs">
                            <span class="font-bold text-brand-600 dark:text-brand-400 text-[11px] uppercase tracking-wider">
                                Your Response &middot; {{ $rev->responded_at ? $rev->responded_at->diffForHumans() : '' }}
                            </span>
                            <p class="text-slate-700 dark:text-slate-300 mt-1 text-sm">{{ $rev->merchant_response }}</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('business.reviews.respond', $rev) }}" class="pt-2 flex flex-col sm:flex-row gap-2.5">
                            @csrf
                            <input type="text" name="merchant_response" placeholder="Write a polite reply to this customer..." required
                                   aria-label="Reply to {{ $rev->customer_name }}" class="sb-input flex-1" />
                            <button type="submit" class="sb-btn-primary shrink-0">
                                <x-icon name="message-square" size="xs" />
                                <span>Reply Publicly</span>
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
</x-business-layout>
