<div class="grid max-w-2xl gap-5">
    @if (session('status'))
        <x-admin.toast :message="session('status')" />
    @endif

    <x-admin.card :title="'Galeri ('.$images->count().'/'.$maxImages.')'">
        <ul wire:sort="sortImage" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @forelse ($images as $image)
                <li wire:key="image-{{ $image->id }}" wire:sort:item="{{ $image->id }}" class="grid content-start gap-1 rounded-lg border border-border p-2">
                    <span wire:sort:handle class="cursor-grab select-none text-xs text-muted-foreground">⋮⋮ seret</span>
                    @if ($image->url)
                        <img src="{{ $image->url }}" alt="{{ $image->alt }}" class="aspect-square w-full rounded object-cover">
                    @else
                        <div class="grid aspect-square place-items-center rounded bg-zinc-100 text-xs">Diproses…</div>
                    @endif
                    <p class="break-words text-xs">{{ $image->alt }}</p>
                    <button type="button" wire:click="deleteImage({{ $image->id }})" wire:confirm="Hapus foto ini?" class="admin-button text-destructive">Hapus</button>
                </li>
            @empty
                <li class="col-span-full text-sm text-muted-foreground">Belum ada foto.</li>
            @endforelse
        </ul>
        @if ($images->count() < $maxImages)
            <form wire:submit="addImage" class="grid gap-3 border-t border-zinc-200 pt-4">
                <x-admin.field name="galleryPhoto" label="Foto baru">
                    <input id="galleryPhoto" type="file" wire:model="galleryPhoto" class="admin-input" accept="image/jpeg,image/png,image/webp">
                </x-admin.field>
                <x-admin.field name="galleryAlt" label="Keterangan foto (teks alt)">
                    <input id="galleryAlt" wire:model="galleryAlt" class="admin-input" maxlength="125">
                </x-admin.field>
                <button class="admin-button admin-button-outline justify-self-start" wire:loading.attr="disabled" wire:target="addImage, galleryPhoto">Tambah foto</button>
            </form>
        @endif
    </x-admin.card>

    <x-admin.card title="Testimoni">
        <ul wire:sort="sortTestimonial" class="divide-y divide-zinc-100">
            @forelse ($testimonials as $row)
                <li wire:key="testimonial-{{ $row->id }}" wire:sort:item="{{ $row->id }}" class="flex flex-wrap items-center gap-3 py-2">
                    <span wire:sort:handle class="cursor-grab select-none text-muted-foreground">⋮⋮</span>
                    <div class="grid min-w-0 flex-1">
                        <span class="font-medium">{{ $row->name }} @unless ($row->is_visible)<span class="text-xs text-muted-foreground">(disembunyikan)</span>@endunless</span>
                        <span class="break-words text-sm text-muted-foreground">{{ $row->quote }}</span>
                    </div>
                    <button type="button" wire:click="editTestimonial({{ $row->id }})" class="admin-button admin-button-outline">Ubah</button>
                    <button type="button" wire:click="deleteTestimonial({{ $row->id }})" wire:confirm="Hapus testimoni ini?" class="admin-button text-destructive">Hapus</button>
                </li>
            @empty
                <li class="text-sm text-muted-foreground">Belum ada testimoni.</li>
            @endforelse
        </ul>
        <form wire:submit="saveTestimonial" class="grid gap-3 border-t border-zinc-200 pt-4">
            <x-admin.field name="testimonial.name" label="Nama pelanggan">
                <input id="testimonial.name" wire:model="testimonial.name" class="admin-input" maxlength="50">
            </x-admin.field>
            <x-admin.field name="testimonial.quote" label="Isi testimoni">
                <textarea id="testimonial.quote" wire:model="testimonial.quote" class="admin-input" rows="2" maxlength="500"></textarea>
            </x-admin.field>
            <x-admin.field name="testimonialPhoto" label="Foto (opsional)">
                <input id="testimonialPhoto" type="file" wire:model="testimonialPhoto" class="admin-input" accept="image/jpeg,image/png,image/webp">
            </x-admin.field>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="testimonial.is_visible"> Tampilkan di website</label>
            <div class="flex flex-wrap gap-2">
                <button class="admin-button admin-button-outline" wire:loading.attr="disabled" wire:target="saveTestimonial, testimonialPhoto">{{ $testimonialId ? 'Simpan testimoni' : 'Tambah testimoni' }}</button>
                @if ($testimonialId) <button type="button" wire:click="cancelTestimonial" class="admin-button">Batal</button> @endif
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="FAQ">
        <ul wire:sort="sortFaq" class="divide-y divide-zinc-100">
            @forelse ($faqs as $row)
                <li wire:key="faq-{{ $row->id }}" wire:sort:item="{{ $row->id }}" class="flex flex-wrap items-center gap-3 py-2">
                    <span wire:sort:handle class="cursor-grab select-none text-muted-foreground">⋮⋮</span>
                    <div class="grid min-w-0 flex-1">
                        <span class="font-medium">{{ $row->question }} @unless ($row->is_visible)<span class="text-xs text-muted-foreground">(disembunyikan)</span>@endunless</span>
                        <span class="break-words text-sm text-muted-foreground">{{ $row->answer }}</span>
                    </div>
                    <button type="button" wire:click="editFaq({{ $row->id }})" class="admin-button admin-button-outline">Ubah</button>
                    <button type="button" wire:click="deleteFaq({{ $row->id }})" wire:confirm="Hapus FAQ ini?" class="admin-button text-destructive">Hapus</button>
                </li>
            @empty
                <li class="text-sm text-muted-foreground">Belum ada FAQ.</li>
            @endforelse
        </ul>
        <form wire:submit="saveFaq" class="grid gap-3 border-t border-zinc-200 pt-4">
            <x-admin.field name="faq.question" label="Pertanyaan">
                <input id="faq.question" wire:model="faq.question" class="admin-input" maxlength="200">
            </x-admin.field>
            <x-admin.field name="faq.answer" label="Jawaban">
                <textarea id="faq.answer" wire:model="faq.answer" class="admin-input" rows="3"></textarea>
            </x-admin.field>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="faq.is_visible"> Tampilkan di website</label>
            <div class="flex flex-wrap gap-2">
                <button class="admin-button admin-button-outline">{{ $faqId ? 'Simpan FAQ' : 'Tambah FAQ' }}</button>
                @if ($faqId) <button type="button" wire:click="cancelFaq" class="admin-button">Batal</button> @endif
            </div>
        </form>
    </x-admin.card>
</div>
