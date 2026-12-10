@error('activeLimit')
    <dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeActiveLimit()" aria-labelledby="banner-active-limit-title" aria-describedby="banner-active-limit-description" class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-border bg-white p-6 shadow-xl backdrop:bg-black/40">
        <div class="grid gap-4">
            <h2 id="banner-active-limit-title" class="text-lg font-semibold">Maksimal 5 banner aktif</h2>
            <p id="banner-active-limit-description" class="text-sm text-zinc-600">{{ $message }}</p>
            <div class="flex justify-end"><button type="button" autofocus wire:click="closeActiveLimit" class="admin-button admin-button-primary">Mengerti</button></div>
        </div>
    </dialog>
@enderror
