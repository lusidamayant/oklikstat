<x-filament-panels::page>
    @if(!$editing)
        {{ $this->table }}
    @else
        @php
            $heading = $selected ? $this->label($selected) : 'Tambah indikator';
            $series = $selected && $mode === 'values' ? App\Support\ModuleContent::series($selected, 'draft') : null;
        @endphp
        @if(session('notice')) <p role="status">{{ session('notice') }}</p> @endif
        @error('status') <p role="alert">{{ $message }}</p> @enderror
        <x-filament::section :heading="$heading">
            <form wire:submit="save" style="display:grid;gap:1rem">
                @if($mode === 'menu')
                    <label>Pesan asisten
                        <x-filament::input.wrapper>
                            <textarea rows="10" style="width:100%;padding:.75rem" wire:model="fields.body"></textarea>
                        </x-filament::input.wrapper>
                    </label>
                    @error('fields.body') <span role="alert">{{ $message }}</span> @enderror
                    @if($selected->slug === 'data')
                        <small>Pertahankan kelima nama kategori dan nomor pilihannya.</small>
                    @endif
                @elseif($mode === 'category')
                    <label>Petunjuk sebelum daftar indikator
                        <x-filament::input.wrapper><x-filament::input wire:model="fields.prompt" required /></x-filament::input.wrapper>
                    </label>
                    @error('fields.prompt') <span role="alert">{{ $message }}</span> @enderror
                    <label>Petunjuk setelah daftar indikator
                        <x-filament::input.wrapper><x-filament::input wire:model="fields.footer" required /></x-filament::input.wrapper>
                    </label>
                    @error('fields.footer') <span role="alert">{{ $message }}</span> @enderror
                @elseif($mode === 'indicator')
                    <label>Kategori data
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model="fields.category" :disabled="(bool) $selected" required>
                                <option value="">Pilih kategori</option>
                                @foreach($categories as $key=>$name)
                                    <option value="{{ $key }}">{{ $name }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>
                    @error('fields.category') <span role="alert">{{ $message }}</span> @enderror
                    @foreach(['name'=>'Nama indikator','unit'=>'Satuan','source'=>'Sumber dan keterangan'] as $key=>$label)
                        <label>{{ $label }}
                            <x-filament::input.wrapper>
                                @if($key === 'source')
                                    <textarea rows="3" style="width:100%;padding:.75rem" wire:model="fields.source" required></textarea>
                                @else
                                    <x-filament::input wire:model="fields.{{ $key }}" required />
                                @endif
                            </x-filament::input.wrapper>
                        </label>
                        @error('fields.'.$key) <span role="alert">{{ $message }}</span> @enderror
                    @endforeach
                @endif
                @if($mode === 'values' || !$selected)
                    @if($series)
                        <div>{{ $categories[App\Support\PstContent::category($selected->slug)] }} · {{ $series['unit'] }}</div>
                        <small>{{ $series['source'] }}</small>
                    @endif
                    @foreach($fields['values'] as $index=>$row)
                        <div wire:key="year-{{ $index }}" style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:end">
                            <label style="width:7rem">Tahun
                                <x-filament::input.wrapper>
                                    <x-filament::input wire:model="fields.values.{{ $index }}.year" inputmode="numeric" maxlength="4" required />
                                </x-filament::input.wrapper>
                            </label>
                            <label style="flex:1 1 10rem">Nilai
                                <x-filament::input.wrapper>
                                    <x-filament::input wire:model="fields.values.{{ $index }}.value" required />
                                </x-filament::input.wrapper>
                            </label>
                            @if($mode === 'values' && count($fields['values'])>1)
                                <x-filament::button type="button" color="danger" wire:click="removeYear({{ $index }})" wire:confirm="Hapus nilai tahun ini dari draf?">Hapus</x-filament::button>
                            @endif
                        </div>
                        @error("fields.values.$index.year") <span role="alert">{{ $message }}</span> @enderror
                        @error("fields.values.$index.value") <span role="alert">{{ $message }}</span> @enderror
                    @endforeach
                    @error('fields.values') <span role="alert">{{ $message }}</span> @enderror
                    @if($mode === 'values')
                        <div><x-filament::button type="button" icon="heroicon-m-plus" color="gray" wire:click="addYear">Tambah tahun</x-filament::button></div>
                    @endif
                @endif
                <div><x-filament::button type="submit" wire:loading.attr="disabled">Simpan draf</x-filament::button></div>
            </form>
        </x-filament::section>
        @include('filament.pages.entry-publication')
    @endif
</x-filament-panels::page>
