<x-filament-panels::page>
    @if(session('notice')) <p role="status">{{ session('notice') }}</p> @endif
    @error('status') <p role="alert">{{ $message }}</p> @enderror
    <form wire:submit="save" style="display:grid;gap:1.25rem" wire:key="settings-{{ $version }}">
        @foreach(App\Support\FooterMenu::HEADINGS as $group=>$heading)
            <x-filament::section :heading="$heading" :description="$group==='pst' ? 'Dokumen yang belum terbit tetap berupa teks. Kosongkan label untuk mengikuti judul dokumen.' : 'Gunakan tautan layanan yang tersedia atau alamat HTTPS.'">
                <div style="display:grid;gap:1rem">
                    <label>Judul bagian
                        <x-filament::input.wrapper><x-filament::input wire:model="fields.headings.{{ $group }}" required/></x-filament::input.wrapper>
                        @error('fields.headings.'.$group)<span role="alert">{{ $message }}</span>@enderror
                    </label>
                    @foreach($fields[$group] as $index=>$row)
                        @php($path="fields.$group.$index")
                        <div wire:key="{{ $group }}-{{ $index }}-{{ md5($row['slug'] ?? '') }}" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:end;border-top:1px solid #8883;padding-top:.75rem">
                            <label style="flex:1 1 11rem">{{ $loop->iteration }}. Label
                                <x-filament::input.wrapper><x-filament::input wire:model="{{ $path }}.label" :placeholder="$destinations[$group][$row['slug'] ?? ''] ?? 'Nama tautan'"/></x-filament::input.wrapper>
                                @error($path.'.label')<span role="alert">{{ $message }}</span>@enderror
                            </label>
                            <label style="flex:1 1 12rem">Tujuan
                                <x-filament::input.wrapper>
                                    <x-filament::input.select wire:model.live="{{ $path }}.slug">
                                        <option value="">Tautan HTTPS</option>
                                        @foreach($destinations[$group] as $slug=>$name)
                                            <option value="{{ $slug }}">{{ $name }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                @error($path.'.slug')<span role="alert">{{ $message }}</span>@enderror
                            </label>
                            @if(empty($row['slug']))
                                <label style="flex:1 1 13rem">URL
                                    <x-filament::input.wrapper><x-filament::input type="url" wire:model="{{ $path }}.url" placeholder="https://" required/></x-filament::input.wrapper>
                                    @error($path.'.url')<span role="alert">{{ $message }}</span>@enderror
                                </label>
                            @endif
                            <div style="display:flex;gap:.5rem">
                                @foreach([-1=>'Naik',1=>'Turun',0=>'Hapus'] as $offset=>$action)
                                    <x-filament::icon-button type="button" :icon="[-1=>'heroicon-o-arrow-up',1=>'heroicon-o-arrow-down',0=>'heroicon-o-trash'][$offset]"
                                        :label="$action.' tautan '.($index+1)" :color="$offset===0?'danger':'gray'" :disabled="($loop->parent->first && $offset===-1)||($loop->parent->last && $offset===1)"
                                        wire:click="moveLink('{{ $group }}',{{ $index }},{{ $offset }})"/>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    @error('fields.'.$group)<span role="alert">{{ $message }}</span>@enderror
                    <div><x-filament::button type="button" color="gray" icon="heroicon-m-plus" wire:click="addLink('{{ $group }}')">Tambah tautan</x-filament::button></div>
                </div>
            </x-filament::section>
        @endforeach
        <label>Hak cipta
            <x-filament::input.wrapper><x-filament::input wire:model="fields.copyright" required/></x-filament::input.wrapper>
            @error('fields.copyright')<span role="alert">{{ $message }}</span>@enderror
        </label>
        <div><x-filament::button type="submit" wire:loading.attr="disabled" icon="heroicon-m-check">Simpan draf</x-filament::button></div>
    </form>
    @include('filament.pages.entry-publication')
</x-filament-panels::page>
