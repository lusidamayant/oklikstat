<x-dashboard-overview heading="Ringkasan Website" description="Jumlah konten aktif, termasuk draf."
    :metrics="$metrics">
    @can('website.statistics')
    <h4>Visibilitas konten statistik terbit</h4>
    @php
        $total = array_sum($visibility);
        $homeEnd = 100 * $visibility[0] / max(1, $total);
        $searchEnd = 100 * ($visibility[0] + $visibility[1]) / max(1, $total);
        $colors = ['#2563eb', '#14b8a6', '#94a3b8'];
    @endphp
    @if ($total)
        <div class="ok-chart">
            <div class="ok-ring" style="background: conic-gradient({{ $colors[0] }} {{ $homeEnd }}%, {{ $colors[1] }} {{ $homeEnd }}% {{ $searchEnd }}%, {{ $colors[2] }} {{ $searchEnd }}%)">
                <strong>{{ $total }} <small>Terbit</small></strong>
            </div>
            <ul class="ok-legend">
                @foreach (['Di beranda', 'Hanya di pencarian', 'Di luar keduanya'] as $label)
                    <li class="ok-row">
                        <span><i class="ok-dot" style="background: {{ $colors[$loop->index] }}"></i>{{ $label }}</span>
                        <strong>{{ $visibility[$loop->index] }}</strong>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <p>Belum ada konten statistik terbit.</p>
    @endif
    @endcan
    @canany(['website.home', 'website.documents'])
        <h4>Status publikasi</h4>
    @endcanany
    @can('website.home')
    <div class="ok-row">
        Beranda
        <x-filament::badge :color="$homePublished ? 'success' : 'gray'">{{ $homePublished ? 'Terbit' : 'Belum terbit' }}</x-filament::badge>
    </div>
    @endcan
    @can('website.documents')
    <div class="ok-row">
        Dokumen PST
        <x-filament::badge :color="$publishedDocuments < $documents ? 'warning' : 'gray'">{{ $publishedDocuments }} dari {{ $documents }} terbit</x-filament::badge>
    </div>
    @endcan
</x-dashboard-overview>
