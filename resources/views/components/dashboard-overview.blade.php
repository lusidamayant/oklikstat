@props(['heading', 'description', 'metrics'])

<x-filament-widgets::widget class="ok-overview">
    @once
        <style>
            .ok-overview { container-type: inline-size; font-size: .875rem; font-variant-numeric: tabular-nums; }
            .ok-overview .fi-section { height: 100%; }
            .ok-overview dl { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 6rem), 1fr)); gap: .75rem; }
            .ok-overview dl div { display: flex; flex-direction: column-reverse; justify-content: end; }
            .ok-overview dt { font-size: .8rem; opacity: .8; }
            .ok-overview dd { font-size: 1.4rem; font-weight: 650; }
            .ok-overview h4 { font-weight: 600; border-top: 1px solid #94a3b83d; padding-top: 1rem; margin: 1.25rem 0 .75rem; }
            .ok-overview .ok-row { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: .5rem; }
            .ok-overview .ok-chart { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 1.5rem; }
            .ok-overview .ok-ring { border-radius: 50%; height: 8.5rem; width: 8.5rem; display: grid; place-items: center; }
            .ok-overview .ok-ring strong { display: grid; place-content: center; text-align: center; width: 6rem; height: 6rem; border-radius: 50%; background: white; font-size: 1.4rem; }
            .dark .ok-overview .ok-ring strong { background: var(--gray-900); }
            .ok-overview .ok-ring small { font-size: .75rem; font-weight: 400; }
            .ok-overview .ok-legend { flex: 1 1 11rem; }
            .ok-overview .ok-dot { display: inline-block; border-radius: 50%; width: .65rem; height: .65rem; margin-right: .5rem; }
            .ok-overview .ok-bar { display: block; background: #94a3b82b; border-radius: 1rem; height: .4rem; }
            .ok-overview .ok-bar span { display: block; background: #3b82f6; border-radius: inherit; height: 100%; }
            .ok-overview summary { cursor: pointer; padding: .3rem 0; }
            .ok-overview summary span { float: right; }
            .ok-overview ol { padding-left: 1.6rem; list-style: decimal; }
            @container (max-width: 26rem) {
                .ok-overview dl:has(> div:nth-child(4)) { grid-template-columns: repeat(2, 1fr); }
            }
        </style>
    @endonce
    <x-filament::section :heading="$heading" :description="$description">
        <dl>
            @foreach ($metrics as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>
        {{ $slot }}
    </x-filament::section>
</x-filament-widgets::widget>
