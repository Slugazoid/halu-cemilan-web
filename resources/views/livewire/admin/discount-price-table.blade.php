            <div class="overflow-x-auto rounded-lg border border-border" tabindex="0" role="region" aria-label="Rincian harga diskon">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-zinc-50 text-xs text-zinc-500"><tr>
                        <th scope="col" class="px-3 py-3 font-medium">Menu</th>
                        <th scope="col" class="px-3 py-3 text-right font-medium">Harga normal</th>
                        <th scope="col" class="px-3 py-3 text-right font-medium">Potongan akhir</th>
                        <th scope="col" class="px-3 py-3 text-right font-medium">Hasil diskon ini</th>
                        <th scope="col" class="px-3 py-3 text-right font-medium">Harga berlaku sekarang</th>
                    </tr></thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($detailPrices as $price)
                            <tr>
                                <td class="px-3 py-3">
                                    <p>{{ $price['name'] }}</p>
                                    @php
                                        $indicatorLabel = match ($price['indicator']) {
                                            'applied' => 'Diskon ini dipakai',
                                            'overridden' => 'Diskon lain lebih besar',
                                            'equal' => 'Diskon lain setara dipakai',
                                            'inactive' => 'Diskon ini tidak berlaku',
                                            'invalid' => 'Nilai diskon tidak sesuai',
                                            default => 'Harga normal berlaku',
                                        };
                                    @endphp
                                    <span @class(['mt-2 inline-flex rounded-md px-2 py-1 text-xs', 'bg-emerald-50 text-emerald-800' => $price['indicator'] === 'applied', 'bg-amber-50 text-amber-800' => in_array($price['indicator'], ['overridden', 'equal', 'invalid']), 'bg-zinc-100 text-zinc-600' => in_array($price['indicator'], ['inactive', 'normal'])])>{{ $indicatorLabel }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right text-zinc-500">{{ \App\Support\Rupiah::format($price['base_price']) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">{{ $price['savings'] !== null ? \App\Support\Rupiah::format($price['savings']) : '—' }}</td>
                                <td class="px-3 py-3 text-right font-medium">{{ $price['price'] !== null ? \App\Support\Rupiah::format($price['price']) : 'Potongan melebihi harga menu' }}</td>
                                <td class="px-3 py-3 text-right">
                                    <p class="whitespace-nowrap font-semibold text-emerald-700">{{ \App\Support\Rupiah::format($price['actual_price']) }}</p>
                                    <p class="mt-1 text-xs text-zinc-500">{{ $price['applied_discount_name'] ?? 'Tanpa diskon' }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-6 text-center text-zinc-500">Tidak ada menu yang tersedia untuk diskon ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
