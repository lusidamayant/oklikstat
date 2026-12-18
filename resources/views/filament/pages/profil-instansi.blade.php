<x-filament-panels::page>
    @if(session('notice')) <p role="status">{{ session('notice') }}</p> @endif
    @error('status') <p role="alert">{{ $message }}</p> @enderror
    <form wire:submit="save" style="display:grid;gap:1.25rem" wire:key="settings-{{ $version }}">
        <x-filament::section heading="Identitas dan kontak" description="Nomor WhatsApp juga digunakan oleh Chat Admin dan Media Sosial.">
            <div style="display:grid;gap:1rem">
                @foreach(['title'=>'Nama instansi','body'=>'Alamat','email'=>'Email','phone'=>'WhatsApp (62…)'] as $key=>$label)
                    <label>{{ $label }}
                        <x-filament::input.wrapper>
                            @if($key==='body')
                                <textarea style="width:100%;padding:.75rem" rows="2" wire:model="fields.body" required></textarea>
                            @else
                                <x-filament::input type="{{ ['email'=>'email','phone'=>'tel'][$key] ?? 'text' }}" wire:model="fields.{{ $key }}" required/>
                            @endif
                        </x-filament::input.wrapper>
                        @error('fields.'.$key)<span role="alert">{{ $message }}</span>@enderror
                    </label>
                @endforeach
            </div>
        </x-filament::section>
        <x-filament::section heading="Logo situs" description="Gunakan PNG, JPG, atau WebP dengan ukuran maksimal 2 MB per gambar.">
            <div style="display:flex;gap:1.5rem;flex-wrap:wrap">
                @foreach(['image'=>['BPS','bps-logo.png','removeImage'],'brand'=>['OklikStat','oklikstat-logo.png','removeBrand']] as $key=>[$logo,$asset,$remove])
                    <div style="display:grid;gap:.75rem;flex:1 1 15rem;min-width:0">
                        <img style="background:white;border-radius:.5rem;padding:.5rem;object-fit:contain;width:14rem;height:5rem" alt="Logo {{ $logo }}" src="{{ isset($selected->draftContent[$key]) ? route('media',['kontak',$key,'draft']) : asset($asset) }}">
                        <label>Logo {{ $logo }} <input style="display:block;max-width:100%" type="file" accept="image/png,image/jpeg,image/webp" wire:model="{{ $key }}"></label>
                        @error($key)<span role="alert">{{ $message }}</span>@enderror
                        @isset($selected->draftContent[$key])
                            <label><input type="checkbox" wire:model="{{ $remove }}"> Gunakan logo bawaan</label>
                        @endisset
                    </div>
                @endforeach
            </div>
        </x-filament::section>
        <div><x-filament::button type="submit" wire:loading.attr="disabled" icon="heroicon-m-check">Simpan draf</x-filament::button></div>
    </form>
    @include('filament.pages.entry-publication')
</x-filament-panels::page>
