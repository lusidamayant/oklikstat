<x-filament-panels::page>
    <x-filament::tabs label="Bagian beranda" style="overflow-x:auto">
        @foreach($this::TABS as $key=>$label)
            <x-filament::tabs.item :active="$tab===$key" wire:click="selectTab('{{ $key }}')">{{ $label }}</x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>
    @if(session('notice')) <p role="status">{{ session('notice') }}</p> @endif
    @error('status') <p role="alert">{{ $message }}</p> @enderror
    @if($errors->any() && !$errors->has('status'))
        <div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    <x-filament::section :heading="$this::TABS[$tab]" :description="$tab==='services' ? 'Judul tampil di atas kartu layanan. Deskripsi disimpan tanpa ditampilkan.' : 'Hero, Konten Statistik, dan SEO diterbitkan bersama. Layanan memiliki draf sendiri.'">
        <form wire:submit="save" style="display:grid;gap:1rem" wire:key="page-{{ $entryId }}-{{ $version }}">
            @php
                $inputs=match($tab) {
                    'hero'=>['title'=>'Judul utama','body'=>'Deskripsi dan slogan','alt'=>'Deskripsi gambar latar'],
                    'statistics'=>['section_label'=>'Label aksesibilitas bagian statistik','search_title'=>'Judul jendela pencarian','search_placeholder'=>'Teks kotak pencarian','aliases'=>'Saran pencarian'],
                    'services'=>['title'=>'Judul bagian layanan','body'=>'Deskripsi layanan'],
                    'seo'=>['meta'=>'Judul SEO','description'=>'Deskripsi SEO'],
                };
            @endphp
            @foreach($inputs as $key=>$label)
                <label wire:key="{{ $tab }}-{{ $key }}">{{ $label }}
                    <x-filament::input.wrapper>
                        @if(in_array($key,['body','description']))
                            <textarea style="width:100%;padding:.75rem" rows="4" wire:model="fields.{{ $key }}"></textarea>
                        @else
                            <x-filament::input wire:model="fields.{{ $key }}"/>
                        @endif
                    </x-filament::input.wrapper>
                    @if($key==='body' && $tab==='hero')
                        <small>Baris ketiga dicetak tebal dan baris keempat menjadi slogan.</small>
                    @endif
                </label>
            @endforeach
            @if($tab==='hero' || $tab==='seo')
                @php
                    [$field,$upload,$remove,$caption]=$tab==='hero'
                        ? ['image','image','removeImage','Gambar latar']
                        : ['share_image','shareImage','removeShareImage','Gambar berbagi'];
                    $previewField=isset($selected->draftContent[$field])?$field:'image';
                @endphp
                <div wire:key="upload-{{ $tab }}" style="display:grid;gap:.75rem">
                    <img style="width:100%;height:12rem;object-fit:cover;border-radius:.75rem" alt="{{ $caption }}"
                        src="{{ isset($selected->draftContent[$previewField]) ? route('media',['beranda',$previewField,'draft']) : asset('bps-hero.png') }}">
                    <label>{{ $caption }} (JPG, PNG, WebP · 2 MB)
                        <input type="file" wire:model="{{ $upload }}" accept="image/jpeg,image/png,image/webp">
                    </label>
                    @if($this->$upload)<small>Menunggu penyimpanan draf</small>@endif
                    @isset($selected->draftContent[$field])
                        <label><input type="checkbox" wire:model="{{ $remove }}"> Hapus {{ strtolower($caption) }}</label>
                    @endisset
                </div>
            @endif
            <div style="display:flex;gap:.75rem;flex-wrap:wrap">
                <x-filament::button type="submit" wire:loading.attr="disabled">Simpan draf</x-filament::button>
                <x-filament::button type="button" color="gray" wire:click="open({{ $entryId }})" wire:confirm="Batalkan perubahan yang belum disimpan?">Batalkan perubahan</x-filament::button>
            </div>
        </form>
    </x-filament::section>

    @include('filament.pages.entry-publication')

    <x-filament::section heading="Arsip halaman dan FAQ" description="Konten lama tetap tersimpan dan tidak ditampilkan di situs." collapsible collapsed>
        <div style="display:grid;gap:.75rem">
            @foreach($archive as $record)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem">
                    <span>{{ App\Models\Entry::KINDS[$record->kind] }} · {{ $record->draftContent['title'] }}</span>
                    <x-filament::button color="gray" size="sm" wire:click="showArchive({{ $record->id }})">Lihat</x-filament::button>
                </div>
            @endforeach
            @if($archived)
                <strong>{{ $archived->draftContent['title'] }}</strong>
                <p style="white-space:pre-line">{{ $archived->draftContent['body'] ?? '' }}</p>
                @include('filament.pages.history-table',['selected'=>$archived,'history'=>$archiveHistory,'allowRestore'=>false])
                <div><x-filament::button color="gray" wire:click="showArchive">Tutup</x-filament::button></div>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
