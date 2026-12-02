@props(['title', 'description' => null])

{{-- Judul halaman + tab Daftar menu / Kategori, dipakai kedua halaman katalog. --}}
<div class="grid gap-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="grid gap-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
            @if ($description)
                <p class="max-w-2xl text-sm text-muted-foreground">{{ $description }}</p>
            @endif
        </div>
        <a href="{{ route('admin.menu.create') }}" class="admin-button admin-button-primary">
            <span aria-hidden="true" class="text-base leading-none">+</span> Tambah menu
        </a>
    </div>
    <nav aria-label="Bagian katalog" class="flex gap-1 border-b border-border">
        @foreach (['admin.menu' => 'Daftar menu', 'admin.menu.categories' => 'Kategori'] as $route => $label)
            <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
                class="-mb-px inline-flex min-h-11 items-center border-b-2 border-transparent px-3 text-sm text-muted-foreground hover:text-foreground aria-[current=page]:border-foreground aria-[current=page]:font-semibold aria-[current=page]:text-foreground">
                {{ $label }}
            </a>
        @endforeach
    </nav>
</div>
