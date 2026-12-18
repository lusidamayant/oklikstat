@if ($detail)
    <h1>{{ $item['title'] }}</h1>
    <p class="stat-meta">Kabupaten Blitar, {{ $item['period'] }}</p>
@else
    <div class="stat-top">
        <span class="stat-icon"><x-dynamic-component :component="'heroicon-o-'.$item['icon']" class="size-6" aria-hidden="true" /></span>
        <h3>{{ $item['title'] }}</h3>
    </div>
    <p class="stat-meta">Kabupaten Blitar <span class="stat-year">{{ $item['period'] }}</span></p>
@endif
@if ($item['latest']['year'] < 2026)
    <p>Data 2026 belum tersedia</p>
@endif
<p class="stat-label">{{ $item['metrics'][0]['name'] }}</p>
<strong class="stat-value">{{ $item['latest']['label'] }}</strong>
@if ($item['latest']['delta'] !== null)
    <span @class(['stat-change', 'improving' => $item['positive']])>
        @unless ($detail)
            <x-dynamic-component :component="$item['latest']['delta'] > 0 ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down'" class="size-4 shrink-0" aria-hidden="true" />
        @endunless
        {{ $item['latest']['change'] }} dibanding {{ $item['latest']['year'] - 1 }}
    </span>
@endif
