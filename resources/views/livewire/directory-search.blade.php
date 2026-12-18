<section>
    <form method="get" action="{{ $home }}#hasil" wire:submit="search">
        <div class="search-tools">
            <input class="field" type="search" wire:model.live.debounce.300ms="q"
                   value="{{ $q }}" name="q" aria-label="Kata kunci" placeholder="Ketik kata kunci..." autocomplete="off">
            <button class="btn" type="submit">Cari</button>
        </div>
        <div class="result-summary">
            <div class="category">
                <x-heroicon-o-funnel class="size-4" aria-hidden="true"/>
                <select name="jenis" aria-label="Jenis konten" wire:model.live="jenis">
                    <option value="">Semua jenis</option>
                    @foreach($types as $key=>$label)
                        <option wire:key="type-{{ $key }}" value="{{ $key }}" @selected($jenis===$key)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-heroicon-o-chevron-down class="size-4" aria-hidden="true"/>
            </div>
            <span role="status" aria-live="polite">
                <span wire:loading.remove>{{ $results->total() ? $results->total().' hasil' : 'Tidak ada hasil' }}</span>
                <span wire:loading>Memuat…</span>
            </span>
            <a class="link" href="{{ $home }}#hasil" wire:click.prevent="clearFilters">Hapus filter</a>
        </div>
    </form>
    <p hidden data-search-error role="alert">Pencarian gagal. <button class="link" type="button">Coba lagi</button></p>
    <div class="result-list" wire:key="results-{{ md5($q.'|'.$jenis.'|'.$results->currentPage()) }}">
        @forelse($results as $item)
            <a wire:key="result-{{ $item['slug'] }}" class="result-row" href="{{ App\Models\Entry::destination($item, $demo ?? false) }}">
                <span>
                    <strong>{{ $item['title'] }}</strong>
                    <small>{{ $types[$item['kind']] }} · {{ Str::limit($item['body'] ?? $item['date'] ?? 'BPS Kabupaten Blitar',75) }}</small>
                </span>
                <x-heroicon-o-arrow-up-right class="size-5" aria-hidden="true"/>
            </a>
        @empty
            <p class="py-5">Coba kata lain, <a class="link" href="{{ $bps['url'] ?? '#bantuan' }}">kunjungi BPS</a> atau <a class="link" href="#bantuan">hubungi PST</a>.</p>
        @endforelse
        @if($results->hasPages())
            <nav aria-label="Halaman hasil">
                @foreach($results->getUrlRange(1,$results->lastPage()) as $number=>$url)
                    <a wire:key="page-{{ $number }}" href="{{ $url }}" class="btn {{ $results->currentPage()===$number?'':'outline-btn' }}"
                       wire:click.prevent="setPage({{ $number }})" @if($results->currentPage()===$number) aria-current="page" @endif>{{ $number }}</a>
                @endforeach
            </nav>
        @endif
    </div>
</section>
