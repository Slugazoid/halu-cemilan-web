@props(['name', 'label', 'required' => false])

<div class="grid min-w-0 gap-1.5" x-data="{
    value: $wire.entangle(@js($name)),
    get date() { return (this.value || '').split('T')[0] || '' },
    set date(date) { this.value = date ? date + 'T' + (this.time || '00:00') : '' },
    get time() { return (this.value || '').split('T')[1] || '' },
    set time(time) { this.value = this.date ? this.date + 'T' + time : '' },
    get hour() { return this.time.split(':')[0] || '00' },
    set hour(hour) { this.time = hour + ':' + this.minute },
    get minute() { return this.time.split(':')[1] || '00' },
    set minute(minute) { this.time = this.hour + ':' + minute }
}">
    <span class="text-sm font-medium" id="{{ $name }}-label">{{ $label }}</span>
    <div class="flex flex-wrap gap-2">
        <input id="{{ $name }}" type="date" x-model="date" aria-labelledby="{{ $name }}-label" aria-label="Tanggal {{ $label }}" @required($required) class="admin-input min-w-0 flex-1 basis-36">
        <div class="flex items-center gap-1">
            <select x-model="hour" aria-label="Jam {{ $label }} (24 jam)" x-bind:disabled="date === ''" class="admin-input w-20 disabled:opacity-50">
                @for ($hour = 0; $hour < 24; $hour++)
                    <option value="{{ sprintf('%02d', $hour) }}">{{ sprintf('%02d', $hour) }}</option>
                @endfor
            </select>
            <span aria-hidden="true">:</span>
            <select x-model="minute" aria-label="Menit {{ $label }}" x-bind:disabled="date === ''" class="admin-input w-20 disabled:opacity-50">
                @for ($minute = 0; $minute < 60; $minute++)
                    <option value="{{ sprintf('%02d', $minute) }}">{{ sprintf('%02d', $minute) }}</option>
                @endfor
            </select>
        </div>
    </div>
    @error($name)
        <p class="text-sm text-destructive" role="alert">{{ $message }}</p>
    @enderror
</div>
