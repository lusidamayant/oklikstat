<a class="topic" href="{{ $item['href'] }}">
    <span class="tile">
        @if($item['image'])
            <img loading="lazy" src="{{ $item['image'] }}" width="64" height="64" alt="{{ $item['alt'] ?? '' }}">
        @else
            <x-heroicon-o-chart-bar class="size-9" aria-hidden="true"/>
        @endif
    </span>
    <strong>{{ $item['title'] }}</strong>
    <span class="grow">{{ $item['body'] ?? '' }}</span>
    @isset($item['date'])<time>{{ $item['date'] }}</time>@endisset
    <span class="visit">{{ $item['pdf']?'Buka PDF':'Telusuri Website' }} <x-heroicon-o-arrow-up-right class="size-4" aria-hidden="true"/></span>
</a>
