<div class="oi-manager">
    <h3 style="font-weight:600">Kelola variabel</h3>
    <small>Variabel utama tampil di kartu beranda. Variabel pendukung tampil di halaman detail, grafik, tabel, dan CSV.</small>
    <div class="oi-variable">
        <div>
            @if ($mode === 'create')
                <strong x-data x-text="$wire.newTopic.metric || 'Nama angka utama'"></strong>
                <small x-data x-text="$wire.newTopic.unit"></small>
            @else
                <strong>{{ $definition['metrics'][0]['name'] }}</strong>
                <small>{{ $definition['metrics'][0]['unit'] }}</small>
            @endif
        </div>
        <x-filament::badge>Utama</x-filament::badge>
    </div>
    @foreach ($definition['metrics'] as $position => $variable)
        @continue($position === 0)
        <div class="oi-variable" wire:key="support-{{ $position }}-{{ md5($variable['name']) }}">
            <div>
                <strong>{{ $variable['name'] }}</strong>
                <small>{{ $variable['unit'] }} · {{ $variable['values'] ? 'Sudah terbit' : 'Belum terbit' }}</small>
            </div>
            <div class="oi-controls">
                @if ($position > 1)
                    <x-filament::button type="button" size="sm" color="gray" wire:click="changeMetric({{ $position }}, 'up')">↑ Naik</x-filament::button>
                @endif
                @if (!$loop->last)
                    <x-filament::button type="button" size="sm" color="gray" wire:click="changeMetric({{ $position }}, 'down')">↓ Turun</x-filament::button>
                @endif
                @if (!$variable['values'])
                    <x-filament::button type="button" size="sm" color="danger" wire:click="changeMetric({{ $position }}, 'remove')" wire:confirm="Hapus variabel pendukung ini beserta angka yang sudah diisi?">Hapus</x-filament::button>
                @endif
            </div>
        </div>
    @endforeach
    <div class="oi-add">
        <label class="oi-field">Nama variabel pendukung
            <x-filament::input.wrapper>
                <x-filament::input wire:model="metricName" maxlength="120" placeholder="Contoh: PDRB per kapita" />
            </x-filament::input.wrapper>
        </label>
        <label class="oi-field">Satuan
            <x-filament::input.wrapper>
                <x-filament::input wire:model="metricUnit" maxlength="32" placeholder="Rp, %, tahun" />
            </x-filament::input.wrapper>
        </label>
        <x-filament::button type="button" color="gray" icon="heroicon-o-plus" wire:click="addMetric">Tambah variabel</x-filament::button>
    </div>
    @foreach (['metricName', 'metricUnit'] as $field)
        @error($field)<p role="alert">{{ $message }}</p>@enderror
    @endforeach
    <small>Tambahkan satu per satu. Simpan draf untuk menyimpan perubahan. Variabel yang sudah terbit dapat diurutkan, tetapi tidak dapat dihapus.</small>
</div>
