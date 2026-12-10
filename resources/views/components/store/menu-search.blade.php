@props(['search' => '', 'action' => null])

<form
    action="{{ $action ?? url()->current() }}"
    method="get"
    data-catalog-search-form
    class="max-w-sm"
    role="search"
>
    <label for="cari" class="sr-only">Cari nama menu</label>
    <div class="relative flex items-center">
        <svg class="pointer-events-none absolute left-3.5 size-4 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </svg>
        <input
            id="cari"
            name="cari"
            type="text"
            inputmode="search"
            value="{{ $search }}"
            maxlength="80"
            autocomplete="off"
            data-catalog-search-input
            class="min-h-11 w-full rounded-full border border-border bg-white py-2 pr-4 pl-10 text-base text-foreground shadow-xs placeholder:text-muted-foreground focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 sm:text-sm"
            placeholder="Cari basreng, makaroni, seblak..."
        >
    </div>
</form>
