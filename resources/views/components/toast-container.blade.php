<div
    x-data="{
        toasts: [],
        init() {
            window.sbToast = (detail) => this.add(detail);
        },
        add(detail) {
            const payload = typeof detail === 'string' ? { message: detail } : (detail || {});
            const id = Date.now() + Math.random();
            const duration = payload.duration ?? 4500;
            this.toasts.push({
                id,
                type: payload.type || 'info',
                title: payload.title || null,
                message: payload.message || '',
            });
            if (duration > 0) {
                setTimeout(() => this.dismiss(id), duration);
            }
        },
        dismiss(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    @notify.window="add($event.detail)"
    @sb-toast.window="add($event.detail)"
    aria-live="polite"
    aria-atomic="true"
    class="fixed bottom-4 inset-x-4 sm:inset-x-auto sm:right-5 sm:bottom-5 sm:w-96 z-[90] flex flex-col gap-2.5 pointer-events-none"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            class="pointer-events-auto flex items-start gap-3 p-3.5 rounded-2xl border shadow-xl backdrop-blur-md"
            :class="{
                'bg-white/95 dark:bg-slate-800/95 border-emerald-200 dark:border-emerald-500/40 text-slate-900 dark:text-white': toast.type === 'success',
                'bg-white/95 dark:bg-slate-800/95 border-red-200 dark:border-red-500/40 text-slate-900 dark:text-white': toast.type === 'error' || toast.type === 'danger',
                'bg-white/95 dark:bg-slate-800/95 border-amber-200 dark:border-amber-500/40 text-slate-900 dark:text-white': toast.type === 'warning',
                'bg-white/95 dark:bg-slate-800/95 border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white': toast.type === 'info'
            }"
        >
            <div class="shrink-0 mt-0.5"
                :class="{
                    'text-emerald-500': toast.type === 'success',
                    'text-red-500': toast.type === 'error' || toast.type === 'danger',
                    'text-amber-500': toast.type === 'warning',
                    'text-blue-500': toast.type === 'info'
                }">
                <template x-if="toast.type === 'success'"><x-icon name="check-circle-2" size="md" /></template>
                <template x-if="toast.type === 'error' || toast.type === 'danger'"><x-icon name="alert-circle" size="md" /></template>
                <template x-if="toast.type === 'warning'"><x-icon name="alert-triangle" size="md" /></template>
                <template x-if="toast.type === 'info'"><x-icon name="info" size="md" /></template>
            </div>
            <div class="flex-1 min-w-0">
                <p x-show="toast.title" x-text="toast.title" class="text-sm font-semibold"></p>
                <p x-text="toast.message" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 break-words"></p>
            </div>
            <button
                type="button"
                @click="dismiss(toast.id)"
                aria-label="Close notification"
                class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60 transition shrink-0"
            >
                <x-icon name="x" size="sm" />
            </button>
        </div>
    </template>
</div>
