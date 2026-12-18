<section style="flex:2 1 24rem;min-width:0;display:grid;gap:1rem" wire:key="editing-{{ $entryId }}-{{ $version }}">
    @if(session('notice')) <p role="status">{{ session('notice') }}</p> @endif
    @error('status') <p role="alert">{{ $message }}</p> @enderror
    <form wire:submit="save" style="display:grid;gap:.75rem">
        @if($selected)
            <h2>{{ App\Models\Entry::KINDS[$selected->kind] }} · {{ $selected->slug }}</h2>
        @elseif(count($createKinds)>1)
            <label>Jenis
                <x-filament::input.wrapper><x-filament::input.select wire:model.live="kind">
                    @foreach($createKinds as $key=>$label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select></x-filament::input.wrapper>
            </label>
        @endif
        @php
            $inputs=['title'=>'Judul','body'=>'Deskripsi','url'=>'Tautan HTTPS','aliases'=>'Kata kunci / saran pencarian (pisahkan dengan koma)','position'=>'Urutan','date'=>'Tanggal berlaku atau terbit','meta'=>'Judul SEO','description'=>'Deskripsi SEO','alt'=>'Deskripsi gambar'];
            $uploads=['image'=>'Gambar (2 MB)','file'=>'PDF (10 MB)'];
        @endphp
        @if(in_array($kind, App\Models\Entry::STATISTICS, true))
            <fieldset style="display:flex;gap:1rem;flex-wrap:wrap">
                <legend>Visibilitas setelah terbit</legend>
                <label><x-filament::input.checkbox wire:model="fields.on_homepage"/> Tampilkan di Beranda</label>
                <label><x-filament::input.checkbox wire:model="fields.in_search"/> Tampilkan di Pencarian</label>
            </fieldset>
        @endif
        @foreach($inputs as $key=>$label)
            <label>{{ $label }}
                <x-filament::input.wrapper>
                    @if($key==='body')
                        <textarea style="width:100%;padding:.7rem" rows="4" wire:model="fields.body"></textarea>
                    @else
                        <x-filament::input type="{{ ['position'=>'number','date'=>'date'][$key] ?? 'text' }}" wire:model="fields.{{ $key }}" />
                    @endif
                </x-filament::input.wrapper>
                @error('fields.'.$key) <span role="alert">{{ $message }}</span> @enderror
            </label>
        @endforeach
        @foreach($uploads as $key=>$label)
            <label>{{ $label }} <input type="file" wire:model="{{ $key }}"></label>
            @error($key) <span role="alert">{{ $message }}</span> @enderror
            @if(isset($selected->draftContent[$key]))
                <label><input type="checkbox" wire:model="{{ $key==='file'?'removeFile':'removeImage' }}"> Hapus {{ $label }}</label>
            @endif
        @endforeach
        <x-filament::button type="submit" wire:loading.attr="disabled">Simpan draf</x-filament::button>
    </form>
    @include('filament.pages.entry-publication')
</section>
