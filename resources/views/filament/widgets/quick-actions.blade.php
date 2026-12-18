<x-filament-widgets::widget>
    <x-filament::section heading="Akses Cepat" icon="heroicon-o-bolt">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,13rem),1fr));gap:.75rem">
            @foreach ($links as $link)
                <x-filament::button tag="a" :href="$link['url']" :icon="$link['icon']" color="gray">
                    {{ $link['label'] }}
                </x-filament::button>
            @endforeach
            <x-filament::button tag="a" :href="route('home')" target="_blank" rel="noopener" icon="heroicon-o-arrow-top-right-on-square">
                Lihat Website
            </x-filament::button>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
