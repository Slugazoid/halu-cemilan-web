@props(['message'])

        <div wire:key="admin-toast-{{ hash('sha256', $message.microtime(true)) }}" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 4500)" x-show="visible" x-transition.opacity.duration.150ms role="status" class="fixed right-4 top-4 z-50 flex w-[calc(100%-2rem)] max-w-sm items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 shadow-lg">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6" /></svg>
            <p class="flex-1 leading-relaxed">{{ $message }}</p>
            <button type="button" x-on:click="visible = false" aria-label="Tutup notifikasi" class="-m-2 flex size-9 shrink-0 items-center justify-center rounded-md hover:bg-emerald-100 focus-visible:outline-2">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
            </button>
        </div>
