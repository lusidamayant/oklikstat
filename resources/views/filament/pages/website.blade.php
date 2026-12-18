<x-filament-panels::page>
    @if($editing)
        <x-filament::section :heading="$selected ? 'Ubah konten' : 'Tambah konten'">
            @include('filament.pages.entry-form')
        </x-filament::section>
    @elseif($sorting)
        <x-filament::section heading="Atur urutan" description="Seret baris atau ubah kolom Urutan saat menyunting. Terbitkan setiap perubahan untuk memperbarui situs.">
            @if(session('notice')) <p role="status">{{ session('notice') }}</p> @endif
            <ol wire:sort="reorder">
                @foreach($entries as $entry)
                    <li wire:key="sort-{{ $entry->id }}" wire:sort:item="{{ $entry->id }}"
                        style="display:flex;align-items:center;gap:.75rem;padding:.85rem;border-bottom:1px solid #8884;cursor:grab">
                        <x-heroicon-o-arrows-up-down style="width:1rem" aria-hidden="true"/>
                        {{ $loop->iteration }}. {{ $entry->draftContent['title'] }}
                    </li>
                @endforeach
            </ol>
        </x-filament::section>
    @else
        {{ $this->table }}
    @endif
</x-filament-panels::page>
