<div class="grid gap-4">
    @if (session('status'))
        <x-admin.toast :message="session('status')" />
    @endif

    <section class="min-w-0 rounded-xl border border-border bg-white shadow-xs" aria-label="Daftar pesanan">
        <form wire:submit="applyFilters" class="flex flex-wrap items-center gap-3 border-b border-border p-4 sm:p-5">
                <label for="search" class="sr-only">Kode, nama, atau nomor WhatsApp</label>
                <input id="search" wire:model.live.debounce.350ms="search" type="search" maxlength="100"
                    placeholder="Cari kode pesanan, nama, atau nomor WA…"
                    class="admin-input min-w-0 flex-1 basis-56 border-zinc-200">

            <label for="statusFilter" class="sr-only">Status pesanan</label>
            <select id="statusFilter" wire:model="statusFilter" wire:change="applyFilters"
                class="admin-input w-auto border-zinc-200">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>

            <details class="group relative">
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-center gap-2 rounded-lg border border-zinc-200 px-3.5 text-sm hover:bg-zinc-50 group-open:bg-zinc-50 [&::-webkit-details-marker]:hidden">
                    <svg class="size-4 text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>
                    </svg>
                    Tanggal
                    @if ($filters['from'] !== '' || $filters['to'] !== '')
                        <span class="size-1.5 rounded-full bg-zinc-900" aria-label="Filter tanggal aktif"></span>
                    @endif
                </summary>
                <div class="absolute top-full right-0 z-20 mt-2 grid w-72 max-w-[calc(100vw-3rem)] gap-4 rounded-xl border border-border bg-white p-4 shadow-lg">
                    <div class="grid gap-1">
                        <p class="text-sm font-semibold">Rentang tanggal</p>
                        <p class="text-xs text-muted-foreground">Berdasarkan waktu pesanan dibuat.</p>
                    </div>
                    <x-admin.field name="fromDate" label="Dari tanggal">
                        <input id="fromDate" wire:model="fromDate" type="date" class="admin-input border-zinc-200">
                    </x-admin.field>
                    <x-admin.field name="toDate" label="Sampai tanggal">
                        <input id="toDate" wire:model="toDate" type="date" class="admin-input border-zinc-200">
                    </x-admin.field>
                    <button class="admin-button admin-button-primary w-full">Terapkan filter</button>
                </div>
            </details>

            <button type="submit" class="admin-button admin-button-outline">Cari</button>
            <span wire:loading.delay wire:target="search,applyFilters" role="status" class="self-center text-xs text-zinc-500">Mencari…</span>

            @if (collect($filters)->contains(fn ($value) => $value !== ''))
                <button type="button" wire:click="clearFilters" class="min-h-11 px-1 text-sm text-zinc-500 underline-offset-4 hover:text-zinc-900 hover:underline">Reset</button>
            @endif
        </form>

        @error('search') <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p> @enderror
        @error('statusFilter') <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p> @enderror
        @if ($errors->hasAny(['fromDate', 'toDate']))
            <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $errors->first('fromDate') ?: $errors->first('toDate') }}</p>
        @endif

        @if (count($selected) > 0)
            <form wire:submit="updateSelectedStatus" class="flex flex-wrap items-center gap-3 border-b border-border bg-zinc-50 px-4 py-3 sm:px-5">
                <p class="mr-auto text-sm font-medium" aria-live="polite">{{ count($selected) }} pesanan dipilih</p>
                <label for="newStatus" class="sr-only">Ubah status pilihan</label>
                <select id="newStatus" wire:model="newStatus" class="min-h-11 min-w-36 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm">
                    <option value="">Pilih status baru</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
                <button class="admin-button admin-button-primary" wire:loading.attr="disabled">Ubah status</button>
                <button type="button" wire:click="clearSelection" aria-label="Batalkan pilihan" class="admin-button text-zinc-500">
                    <x-admin.icon name="close" />
                </button>
                @error('newStatus') <p role="alert" class="w-full text-sm text-destructive">{{ $message }}</p> @enderror
                @error('selected') <p role="alert" class="w-full text-sm text-destructive">{{ $message }}</p> @enderror
                @error('selected.*') <p role="alert" class="w-full text-sm text-destructive">{{ $message }}</p> @enderror
            </form>
        @endif

        <div class="overflow-x-auto rounded-b-xl focus-visible:outline-2" tabindex="0" role="region" aria-label="Tabel pesanan, geser untuk melihat semua kolom">
            <table class="w-full min-w-[880px] table-fixed border-collapse text-left text-sm">
                <caption class="sr-only">Daftar pesanan dari website, terbaru di atas</caption>
                <colgroup>
                    <col class="w-14">
                    <col class="w-28">
                    <col>
                    <col class="w-36">
                    <col class="w-16">
                    <col class="w-40">
                    <col class="w-28">
                    <col class="w-20">
                </colgroup>
                <thead class="border-b border-border bg-zinc-50/70 text-xs font-medium text-zinc-500">
                    <tr>
                        <th scope="col" class="w-14 pl-3">
                            <label class="flex min-h-12 min-w-11 cursor-pointer items-center justify-center">
                                <input type="checkbox"
                                    x-bind:checked="$wire.selected.length > 0 && $wire.selected.length === {{ $orders->count() }}"
                                    x-bind:indeterminate="$wire.selected.length > 0 && $wire.selected.length < {{ $orders->count() }}"
                                    wire:click="{{ $orders->count() > 0 && count($selected) === $orders->count() ? 'clearSelection' : 'selectPage' }}"
                                    @checked($orders->count() > 0 && count($selected) === $orders->count())
                                    @disabled($orders->isEmpty()) class="size-4 cursor-pointer rounded border-zinc-300 accent-zinc-900">
                                <span class="sr-only">Pilih semua pesanan di halaman ini</span>
                            </label>
                        </th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Pesanan</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Pelanggan</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Tanggal</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Item</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Total estimasi</th>
                        <th scope="col" class="px-3 py-3.5 font-medium">Status</th>
                        <th scope="col" class="px-2 py-3.5 font-medium">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($orders as $order)
                        <tr wire:key="order-{{ $order->id }}" @class(['transition-colors hover:bg-zinc-50/70', 'bg-zinc-50' => in_array((string) $order->id, $selected)])>
                            <td class="pl-3">
                                <label class="flex min-h-12 min-w-11 cursor-pointer items-center justify-center">
                                    <input type="checkbox" wire:model.live="selected" value="{{ $order->id }}" class="size-4 cursor-pointer rounded border-zinc-300 accent-zinc-900">
                                    <span class="sr-only">Pilih pesanan {{ $order->code }}</span>
                                </label>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex min-h-11 items-center whitespace-nowrap font-semibold text-zinc-900">{{ $order->code }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="max-w-56 truncate font-medium" title="{{ $order->customer_name }}">{{ $order->customer_name }}</p>
                                <p class="mt-1 text-xs text-zinc-500">{{ \App\Support\PhoneNumber::display($order->customer_phone) }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <p>{{ $order->created_at->timezone(config('app.timezone'))->format('d M Y') }}</p>
                                <p class="mt-1 text-xs text-zinc-500">{{ $order->created_at->timezone(config('app.timezone'))->format('H:i') }}</p>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $order->items_sum_quantity ?? 0 }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums">{{ \App\Support\Rupiah::format($order->total_estimate) }}</td>
                            <td class="px-3 py-3">
                                @php
                                    $badge = match ($order->status) {
                                        \App\Enums\OrderStatus::Ordered => 'bg-sky-50 text-sky-800 ring-sky-200/70',
                                        \App\Enums\OrderStatus::Processing => 'bg-amber-50 text-amber-800 ring-amber-200/70',
                                        \App\Enums\OrderStatus::Shipped => 'bg-violet-50 text-violet-800 ring-violet-200/70',
                                        \App\Enums\OrderStatus::Completed => 'bg-emerald-50 text-emerald-800 ring-emerald-200/70',
                                        \App\Enums\OrderStatus::Cancelled => 'bg-zinc-100 text-zinc-600 ring-zinc-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $badge }}">
                                    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                    {{ $order->status->label() }}
                                </span>
                            </td>
                            <td class="px-2 py-3">
                                <a href="{{ route('admin.pesanan.show', $order->code) }}" class="admin-button px-2 font-medium" aria-label="Detail pesanan {{ $order->code }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-16 text-center text-zinc-500">Belum ada pesanan yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center gap-4 border-t border-border px-5 py-4 text-xs text-zinc-500">
            <div class="flex items-center gap-2">
                <label for="pageSize">Per halaman</label>
                <select id="pageSize" wire:model="pageSize" wire:change="applyPageSize"
                    class="min-h-11 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 focus:outline-2 focus:outline-offset-2 focus:outline-zinc-300">
                    @foreach ($pageSizes as $size)
                        <option value="{{ $size }}">{{ $size }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0 flex-1 basis-64">
                @if ($orders->hasPages())
                    {{ $orders->onEachSide(1)->links('admin.orders.pagination') }}
                @else
                    {{ $orders->total() }} pesanan
                @endif
            </div>
            @error('pageSize') <p role="alert" class="w-full text-sm text-destructive">{{ $message }}</p> @enderror
        </div>
    </section>
</div>
