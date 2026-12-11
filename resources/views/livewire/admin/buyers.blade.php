<div class="grid gap-4">
    <section class="min-w-0 rounded-xl border border-border bg-white shadow-xs" aria-label="Daftar pelanggan">
        <form wire:submit="applyFilters" class="flex flex-wrap items-center gap-3 border-b border-border p-4 sm:p-5">
            <label for="buyerSearch" class="sr-only">Nama atau nomor WhatsApp</label>
            <input id="buyerSearch" wire:model.live.debounce.350ms="search" type="search" maxlength="100"
                placeholder="Cari nama atau nomor WA…" class="admin-input min-w-0 flex-1 basis-56 border-zinc-200">
            <label for="buyerSort" class="sr-only">Urutan pelanggan</label>
            <select id="buyerSort" wire:model="sort" wire:change="applyFilters" class="admin-input w-auto border-zinc-200">
                <option value="terbaru">Pesanan terbaru</option>
                <option value="terbanyak">Pesanan terbanyak</option>
                <option value="tersedikit">Pesanan tersedikit</option>
            </select>
            <button type="submit" class="admin-button admin-button-outline">Cari</button>
            <span wire:loading.delay wire:target="search,applyFilters" role="status" class="text-xs text-zinc-500">Mencari…</span>
            @if ($search !== '' || $sort !== 'terbaru')
                <button type="button" wire:click="clearFilters" class="min-h-11 px-1 text-sm text-zinc-500 hover:text-zinc-900 hover:underline">Reset</button>
            @endif
        </form>
        @error('search') <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p> @enderror
        @error('sort') <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p> @enderror

        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel pelanggan, geser untuk melihat semua kolom">
            <table class="w-full min-w-[720px] table-fixed border-collapse text-left text-sm">
                <caption class="sr-only">Daftar pelanggan berdasarkan nomor WhatsApp. Buka baris untuk melihat pesanannya.</caption>
                <colgroup><col><col class="w-44"><col class="w-36"><col class="w-44"><col class="w-24"></colgroup>
                <thead class="border-b border-border bg-zinc-50/70 text-xs font-medium text-zinc-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-medium">Nama Pelanggan</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Nomor WhatsApp</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Jumlah pesanan</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Pesanan terakhir</th>
                        <th scope="col" class="px-2 py-3.5 font-medium">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($buyers as $buyer)
                        @php($buyerUrl = route('admin.pelanggan.show', $buyer->customer_phone))
                        <tr wire:key="buyer-{{ $buyer->customer_phone }}" class="cursor-pointer transition-colors hover:bg-zinc-50/70"
                            x-on:click="if (!$event.target.closest('a, button')) window.location.assign(@js($buyerUrl))">
                            <td class="px-5 py-3"><a href="{{ $buyerUrl }}" class="block break-words py-2 font-medium hover:underline">{{ $buyer->customer_name }}</a></td>
                            <td class="whitespace-nowrap px-4 py-3 text-zinc-600">{{ \App\Support\PhoneNumber::display($buyer->customer_phone) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $buyer->orders_count }}</td>
                            <td class="px-4 py-3">
                                <p class="whitespace-nowrap">{{ $buyer->created_at->timezone(config('app.timezone'))->format('d M Y') }}</p>
                                <p class="mt-1 text-xs text-zinc-500">{{ $buyer->created_at->timezone(config('app.timezone'))->format('H:i') }} · {{ $buyer->code }}</p>
                            </td>
                            <td class="px-2 py-3"><a href="{{ $buyerUrl }}" class="admin-button px-2 font-medium" aria-label="Pesanan {{ $buyer->customer_name }}">Pesanan</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-16 text-center text-zinc-500">{{ $search === '' ? 'Belum ada pelanggan. Data muncul setelah ada pesanan.' : 'Tidak ada pelanggan yang cocok.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center gap-4 border-t border-border px-5 py-4 text-xs text-zinc-500">
            <div class="flex items-center gap-2">
                <label for="buyerPageSize">Per halaman</label>
                <select id="buyerPageSize" wire:model="pageSize" wire:change="applyPageSize" class="min-h-11 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 focus:outline-2 focus:outline-offset-2 focus:outline-zinc-300">
                    @foreach ($pageSizes as $size) <option value="{{ $size }}">{{ $size }}</option> @endforeach
                </select>
            </div>
            <div class="min-w-0 flex-1 basis-64">
                @if ($buyers->hasPages())
                    {{ $buyers->links('admin.buyers.pagination') }}
                @else
                    {{ $buyers->total() }} pelanggan
                @endif
            </div>
            @error('pageSize') <p role="alert" class="w-full text-sm text-destructive">{{ $message }}</p> @enderror
        </div>
    </section>
</div>
