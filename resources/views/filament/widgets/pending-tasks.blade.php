<x-filament-widgets::widget>
    <x-filament::section heading="Perlu Ditindaklanjuti" icon="heroicon-o-clipboard-document-check">
        @forelse ($groups as $group)
            <details style="padding:.55rem 0">
                <summary style="cursor:pointer;font-size:.9rem;font-weight:500">
                    <span style="float:right;margin-left:.5rem">
                        <x-filament::badge :color="$group['color']">{{ count($group['items']) }}</x-filament::badge>
                    </span>
                    {{ $group['label'] }}
                </summary>
                <ul>
                    @foreach ($group['items'] as $item)
                        <li style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.65rem 0;border-bottom:1px solid #94a3b835;font-size:.875rem">
                            <span style="overflow-wrap:anywhere">{{ $item['title'] }}</span>
                            <x-filament::link :href="$item['url']" aria-label="Tinjau {{ $item['title'] }}">Tinjau</x-filament::link>
                        </li>
                    @endforeach
                </ul>
            </details>
        @empty
            <p>Tidak ada tugas yang perlu ditindaklanjuti.</p>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>
