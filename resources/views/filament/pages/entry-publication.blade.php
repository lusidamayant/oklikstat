@if($selected)
    <x-filament::section heading="Pratinjau draf tersimpan">
        @if($selected->kind === 'settings')
            <p>Profil Instansi, Menu Footer, dan Media Sosial memakai satu draf. Penerbitan dan pemulihan berlaku untuk ketiganya.</p>
            <a style="text-decoration:underline" target="_blank" href="{{ route('preview',$selected) }}#bantuan">Pratinjau pengaturan di beranda</a>
        @elseif($selected->kind === 'assistant')
            <p style="white-space:pre-line">{{ $reply }}</p>
        @else
            <strong>{{ $selected->draftContent['meta'] ?? $selected->draftContent['title'] }}</strong>
            <p>{{ $selected->draftContent['description'] ?? $selected->draftContent['body'] ?? '' }}</p>
            <a style="text-decoration:underline" target="_blank" href="{{ route('preview',$selected) }}{{ $selected->slug==='layanan' ? '#layanan' : '' }}">Buka pratinjau</a>
        @endif
    </x-filament::section>
    <div style="display:flex;flex-wrap:wrap;gap:.6rem">
        <x-filament::button wire:click="changeStatus('submit')">Ajukan tinjauan</x-filament::button>
        @if($admin)
            <x-filament::button wire:confirm="Terbitkan draf tersimpan?" wire:click="changeStatus('publish')">Terbitkan</x-filament::button>
            @if($selected->submitted)
                <x-filament::button color="gray" wire:click="changeStatus('return')">Kembalikan</x-filament::button>
            @endif
            @if($selected->publishedContent && !$selected->required)
                <x-filament::button color="danger" wire:click="changeStatus('withdraw')">Tarik</x-filament::button>
            @endif
        @endif
    </div>
    @include('filament.pages.history-table', ['allowRestore' => $admin])
@endif
