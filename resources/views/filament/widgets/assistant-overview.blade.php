<x-dashboard-overview heading="Ringkasan Asisten PST" description="Menu, indikator, dan data tahunan yang sudah terbit."
    :metrics="['Menu Asisten' => $menus, 'Kategori Data' => $categories, 'Indikator' => array_sum($distribution), 'Data tahunan' => $observations]">
    <h4>Indikator per kategori</h4>
    <ul>
        @foreach ($distribution as $category => $count)
            <li>
                <div class="ok-row"><span>{{ $category }}</span><strong>{{ $count }}</strong></div>
                <span class="ok-bar" aria-hidden="true"><span style="width: {{ 100 * $count / max(1, max($distribution)) }}%"></span></span>
            </li>
        @endforeach
    </ul>
    <h4>Tahun data terakhir</h4>
    @forelse ($years as $year => $names)
        <details>
            <summary>{{ $year }} <span>{{ count($names) }} indikator</span></summary>
            <ol>
                @foreach ($names as $name)
                    <li>{{ $name }}</li>
                @endforeach
            </ol>
        </details>
    @empty
        <p>Belum ada data tahunan yang tersedia.</p>
    @endforelse
    @if ($unreadable)
        <p>Data tahunan untuk {{ $unreadable }} indikator tidak dapat dibaca.</p>
    @endif
</x-dashboard-overview>
