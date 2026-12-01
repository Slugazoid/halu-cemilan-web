@props(['search' => '', 'action' => null])

<form
    action="{{ $action ?? url()->current() }}"
    method="get"
    data-catalog-search-form
    class="max-w-xs"
    role="search"
>
    <label for="cari" class="sr-only">Cari nama menu</label>
    <input
        id="cari"
        name="cari"
        type="text"
        inputmode="search"
        value="{{ $search }}"
        maxlength="80"
        autocomplete="off"
        data-catalog-search-input
        class="admin-input w-full"
        placeholder="Cari nama menu..."
    >
</form>
