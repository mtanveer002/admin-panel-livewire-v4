@props([
    'position' => 'top right',
])

<div
    x-data="{
        toasts: [],
        handleToastShow(e) {
            const payload = e.detail || e;
            const slots = payload.slots || {};
            const dataset = payload.dataset || {};
            const text = slots.text || '';
            const heading = slots.heading || null;
            const duration = payload.duration ?? 5000;
            const variant = dataset.variant || null;
            const id = Date.now();
            this.toasts.push({ id, text, heading, duration, variant });
            setTimeout(() => this.remove(id), duration);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast-show.window="handleToastShow($event)"
    class="fixed z-[100] flex flex-col gap-3 p-4 pointer-events-none"
    style="
        @if(str_contains($position, 'bottom')) bottom: 0; @else top: 0; @endif
        @if(str_contains($position, 'right')) right: 0; @elseif(str_contains($position, 'left')) left: 0; @else left: 50%; transform: translateX(-50%); @endif
    "
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-x-4"
            x-transition:enter-end="opacity-100 translate-x-0"
            :class="{
                'bg-emerald-600 dark:bg-emerald-700': toast.variant === 'success',
                'bg-red-600 dark:bg-red-700': toast.variant === 'danger',
                'bg-amber-600 dark:bg-amber-700': toast.variant === 'warning',
                'bg-blue-600 dark:bg-blue-700': toast.variant === 'info',
                'bg-zinc-600 dark:bg-zinc-700': !toast.variant
            }"
            class="pointer-events-auto flex max-w-sm items-start gap-3 rounded-xl px-4 py-3.5 shadow-lg text-white"
            role="alert"
        >
            <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white/20 text-white">
                <span x-show="toast.variant === 'success'" class="flex items-center justify-center" style="display: none;">
                    <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span x-show="toast.variant === 'danger'" class="flex items-center justify-center" style="display: none;">
                    <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </span>
                <span x-show="toast.variant === 'warning'" class="flex items-center justify-center" style="display: none;">
                    <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </span>
                <span x-show="toast.variant === 'info' || !toast.variant" class="flex items-center justify-center" style="display: none;">
                    <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="min-w-0 flex-1 pt-0.5">
                <p x-show="toast.heading" class="font-semibold text-white text-sm leading-tight" x-text="toast.heading"></p>
                <p class="text-white/95 text-sm leading-snug" :class="toast.heading ? 'mt-0.5' : ''" x-text="toast.text"></p>
            </div>
            <button
                type="button"
                @click="remove(toast.id)"
                class="shrink-0 rounded-full p-1 text-white/80 hover:bg-white/20 hover:text-white transition-colors focus:outline-none focus:ring-2 focus:ring-white/40"
                aria-label="Close"
            >
                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </template>
</div>
