<div class="stat-page" style="--stat-line:#1763ad;--stat-tone:#104c86;--stat-tint:#eaf3ff" @if ($section === 'beranda') id="indikator" @endif>
    <div class="wrap">
        @if ($section === 'beranda')
            <h2 class="stat-title">Indikator Strategis</h2>
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($indicators as $item)
                    <a class="stat-card stat-panel" data-topic="{{ $item['slug'] }}" href="{{ route($indicatorRoute, $item['slug']) }}">
                        @include('indicator-summary', ['detail' => false])
                        <div class="stat-mini" data-spark="{{ $item['slug'] }}" aria-hidden="true"></div>
                        <p class="stat-caption">{{ $item['caption'] }}</p>
                        <p class="stat-source">Sumber: BPS Kabupaten Blitar, {{ $item['source'] }}</p>
                        <span class="stat-open">Lihat Insight <x-heroicon-o-arrow-right class="size-5" aria-hidden="true" /></span>
                    </a>
                @empty
                    <p role="status">Data belum tersedia</p>
                @endforelse
            </div>
        @else
            <nav class="stat-crumb" aria-label="Jejak halaman">
                <a href="{{ $home }}">Beranda</a><span aria-hidden="true">›</span>
                <a href="{{ $home }}#indikator">Indikator</a><span aria-hidden="true">›</span>
                <span aria-current="page">{{ $current['title'] }}</span>
            </nav>
            <article data-topic="{{ $current['slug'] }}">
                <div class="stat-overview stat-panel">
                    <div class="stat-heading">
                        @include('indicator-summary', ['item' => $current, 'detail' => true])
                        <p class="stat-caption">{{ $current['caption'] }}</p>
                    </div>
                    <dl class="stat-metrics">
                        @foreach (array_slice($current['metrics'], 1) as $metric)
                            <div style="overflow-wrap:anywhere"><dt>{{ $metric['name'] }}</dt><dd>{{ last($metric['rows'])['label'] }}</dd></div>
                        @endforeach
                    </dl>
                </div>
                <div class="stat-actions">
                    <a href="#grafik" data-show-chart><x-heroicon-o-presentation-chart-line />Lihat Grafik</a>
                    <a href="{{ route('indicators.download', $current['slug']) }}" download><x-heroicon-o-arrow-down-tray />Unduh Data</a>
                    <a href="{{ str_starts_with($current['document'], 'strategic-pdfs/') ? route('indicators.pdf', $current['slug']) : asset($current['document']) }}" target="_blank" rel="noopener"><x-heroicon-o-book-open />Baca Selengkapnya<span class="sr-only"> (tab baru)</span></a>
                    <button type="button" data-share><x-heroicon-o-share />Bagikan</button>
                </div>
                <p class="stat-feedback" role="status" data-feedback></p>
                <section class="stat-panel stat-chart" id="grafik" aria-label="Grafik dan tabel perkembangan">
                    <div data-chart="{{ $current['slug'] }}"><p role="status" class="stat-loading">Memuat grafik…</p>
                        <noscript>
                            <style>.stat-loading, [data-share] { display: none }</style>
                            @foreach ($current['metrics'] as $seriesMetric)
                            <table>
                                <caption>{{ $seriesMetric['name'] }}</caption>
                                <thead><tr><th>Tahun</th><th>Nilai indikator</th><th>Perubahan</th></tr></thead>
                                <tbody>
                                    @foreach ($seriesMetric['rows'] as $row)
                                        <tr><th scope="row">{{ $row['year'] }}</th><td>{{ $row['label'] }}</td><td>{{ $row['change'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endforeach
                        </noscript></div>
                    <p class="stat-source">Sumber: BPS Kabupaten Blitar, {{ $current['source'] }} · Indikator Strategis {{ $current['latest']['year'] }} Kabupaten Blitar, hlm. {{ $current['pages'] }}.</p>
                    <p class="stat-source">BRS No. {{ $current['release'] }}</p>
                    @isset($current['note'])<p class="stat-source">{{ $current['note'] }}</p>@endisset
                </section>
                <h2 class="stat-section-title">Cerita di Balik Angka</h2>
                <div>
                    @foreach (['Apa Artinya?', 'Apa yang Berubah?', 'Apa Kaitannya dengan Masyarakat?', 'Tahukah Anda?'] as $heading)
                        <section class="stat-story">
                            <h3>{{ $heading }}</h3>
                            <p>{{ $current['stories'][$loop->index] }}</p>
                        </section>
                    @endforeach
                </div>
            </article>
            <h2 class="stat-section-title">Indikator lainnya</h2>
            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($indicators as $item)
                    @continue($item['slug'] === $current['slug'])
                    <a class="stat-panel stat-related" data-topic="{{ $item['slug'] }}" href="{{ route($indicatorRoute, $item['slug']) }}">
                        <span class="stat-icon"><x-dynamic-component :component="'heroicon-o-'.$item['icon']" class="size-6" aria-hidden="true" /></span>
                        <span>{{ $item['title'] }}</span>
                        <x-heroicon-o-arrow-right class="ml-auto size-5 shrink-0" aria-hidden="true" />
                    </a>
                @endforeach
            </div>
        @endif
        <script id="stat-series" type="application/json">{!! Illuminate\Support\Js::encode($series) !!}</script>
    </div>
</div>
