<x-filament-panels::page>
    @if(session('notice')) <p role="status">{{ session('notice') }}</p> @endif
    @error('status') <p role="alert">{{ $message }}</p> @enderror
    <form wire:submit="save" style="display:grid;gap:1.25rem" wire:key="settings-{{ $version }}">
        <x-filament::section heading="Media sosial" description="Kosongkan tautan untuk menyembunyikan ikon. Nomor WhatsApp mengikuti Profil Instansi.">
            <div style="display:grid;gap:1rem">
                @foreach(['social_title'=>'Judul bagian','social_text'=>'Keterangan','social.Facebook'=>'Facebook','social.Instagram'=>'Instagram','phone'=>'WhatsApp (62…)','social.TikTok'=>'TikTok'] as $key=>$label)
                    <label>{{ $label }}
                        <x-filament::input.wrapper>
                            <x-filament::input type="{{ str_starts_with($key,'social.')?'url':($key==='phone'?'tel':'text') }}" wire:model="fields.{{ $key }}"/>
                        </x-filament::input.wrapper>
                        @error('fields.'.$key)<span role="alert">{{ $message }}</span>@enderror
                    </label>
                @endforeach
            </div>
        </x-filament::section>
        <div><x-filament::button type="submit" wire:loading.attr="disabled" icon="heroicon-m-check">Simpan draf</x-filament::button></div>
    </form>
    @include('filament.pages.entry-publication')
</x-filament-panels::page>
