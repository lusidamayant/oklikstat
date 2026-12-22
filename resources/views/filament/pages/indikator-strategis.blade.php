<x-filament-panels::page>
    <style>
    .ok-ind {--line:#d9dfe7;--surface:#fff;--soft:#f5f7fa;--muted:#526174;--accent:var(--primary-600,#2563eb);display:grid;gap:20px;min-width:0;grid-template-columns:minmax(0,1fr);font-variant-numeric:tabular-nums}
    .dark .ok-ind {--line:#424249;--surface:#1c1c20;--soft:#28282f;--muted:#c2c4cc;--accent:var(--primary-400,#93b4ff)}
    .ok-ind small {color:var(--muted);font-size:13px;line-height:1.5}
    .ok-ind .oi-tabs {display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;padding:7px;background:var(--soft);border:1px solid var(--line);border-radius:14px}
    .ok-ind .oi-tabs button {padding:11px 8px;line-height:1.4;font-size:14px;font-weight:600;cursor:pointer;border-radius:9px;border:1px solid var(--line);background:var(--surface);color:var(--muted);transition:background .15s,border-color .15s}
    .ok-ind .oi-tabs button:hover {border-color:var(--accent)}
    .ok-ind .oi-tabs button[aria-pressed=true] {border-color:var(--accent);background:color-mix(in srgb,var(--accent) 15%,var(--surface));color:inherit;box-shadow:inset 0 -2px var(--accent)}
    .ok-ind .oi-tabs button:focus-visible,.ok-ind textarea:focus {outline:2px solid var(--accent);outline-offset:2px}
    .ok-ind .oi-actions {display:flex;gap:12px;flex-wrap:wrap;justify-content:flex-end;position:sticky;bottom:10px;z-index:5;background:var(--surface);padding:14px;border:1px solid var(--line);border-radius:14px;box-shadow:0 4px 18px #0001}
    .ok-ind .oi-table {overflow:auto;border:1px solid var(--line);border-radius:12px}
    .ok-ind .oi-table :is(th,td) {padding:14px 16px;vertical-align:middle}
    .ok-ind .oi-table th,.ok-ind .oi-table tbody tr:hover {background:var(--soft)}
    .ok-ind .oi-table :is(th,td):last-child {text-align:right}
    .ok-ind .oi-table td:nth-child(3),.ok-ind strong {white-space:nowrap}
    .ok-ind .oi-field {display:grid;gap:8px;min-width:0;align-content:end}
    .ok-ind .oi-select {display:flex;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px}
    .ok-ind .oi-preview {display:grid;gap:18px;overflow-wrap:anywhere}
    .ok-ind .oi-preview p {line-height:1.7;white-space:pre-line}
    .ok-ind .oi-preview strong {white-space:normal}
    @media(max-width:700px){.ok-ind .oi-tabs{grid-template-columns:repeat(2,minmax(0,1fr))}.ok-ind .oi-actions{position:static;justify-content:stretch}.ok-ind .oi-actions button{flex:1 1 120px}}
    .ok-ind .oi-manager {display:grid;gap:12px;padding:18px;border:1px solid var(--line);background:var(--soft);border-radius:14px;margin:18px 0;grid-template-columns:minmax(0,1fr)}
    .ok-ind .oi-variable,.ok-ind .oi-controls {display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .ok-ind .oi-variable {justify-content:space-between;border-bottom:1px solid var(--line);padding:6px 0 14px}
    .ok-ind .oi-variable strong {white-space:normal;overflow-wrap:anywhere;display:block;font-weight:600}
    .ok-ind .oi-add {display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr) auto;gap:12px;align-items:end}
    @media(max-width:850px){.ok-ind .oi-add{grid-template-columns:minmax(0,1fr)}}
    .ok-ind .oi-delete {margin:auto;width:min(92vw,460px);padding:24px;background:var(--surface);color:inherit;border:1px solid var(--line);border-radius:16px;text-align:left;white-space:normal;overflow-wrap:anywhere}
    .ok-ind .oi-delete::backdrop {background:rgba(0,0,0,.55)}
    .ok-ind .oi-delete p {margin:12px 0 22px;line-height:1.6}
    .ok-ind .oi-delete strong {white-space:normal}
    </style>
    <div class="ok-ind">
    @if ($mode === 'list')
        @php
            $items = app(\App\Support\StrategicIndicators::class)->all();
            $records = \Illuminate\Support\Facades\DB::table('strategic_releases')->whereNull('deleted_at')->orderBy('slug')->get();
        @endphp
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
            <p>Kelola angka tahunan dan cerita di baliknya.</p>
            <x-filament::button wire:click="createTopic" icon="heroicon-o-plus">Tambah Indikator</x-filament::button>
        </div>
        <x-filament::section>
            <div class="oi-table">
                <table style="width:100%;text-align:left;min-width:650px">
                    <thead><tr><th>Indikator</th><th>Periode terbit</th><th>Nilai</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($records as $record)
                            @php
                                $entry = $items[$record->slug] ?? null;
                                $pending = json_decode($record->draft ?? '{}', true);
                            @endphp
                            <tr wire:key="row-{{ $record->slug }}-{{ $record->revision }}" style="border-top:1px solid #8884">
                                <td style="font-weight:600">{{ $entry['title'] ?? $pending['definition']['title'] ?? $record->slug }}</td>
                                <td>{{ $entry['period'] ?? '—' }}</td>
                                <td>{{ $entry['latest']['label'] ?? '—' }}</td>
                                <td><div style="display:flex;gap:6px;flex-wrap:wrap">
                                    @if ($entry)<x-filament::badge color="success">Terbit</x-filament::badge>@endif
                                    @if ($pending)<x-filament::badge color="warning">Draf {{ $pending['year'] }}</x-filament::badge>@endif
                                </div></td>
                                <td>
                                    <div class="oi-controls" style="justify-content:flex-end">
                                        <x-filament::button type="button" color="gray" wire:click="choose('{{ $record->slug }}')">Kelola</x-filament::button>
                                        @can('content.publish')
                                            @if ($entry && $record->published !== null && str_starts_with($record->slug, 'stat-'))
                                                <div x-data="{}">
                                                    <x-filament::button type="button" color="danger" x-on:click="$refs.confirmDelete.showModal()">Hapus</x-filament::button>
                                                    <dialog class="oi-delete" x-ref="confirmDelete" aria-labelledby="delete-title-{{ $record->slug }}">
                                                        <h3 id="delete-title-{{ $record->slug }}" style="font-size:18px;font-weight:600">Hapus indikator?</h3>
                                                        <p>Seluruh angka, variabel, riwayat, dan draf <strong>{{ $entry['title'] }}</strong> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.</p>
                                                        <div class="oi-controls" style="justify-content:flex-end">
                                                            <x-filament::button type="button" autofocus color="gray" x-on:click="$refs.confirmDelete.close()">Batal</x-filament::button>
                                                            <x-filament::button type="button" color="danger" x-on:click="$refs.confirmDelete.close()" wire:click="deleteIndicator('{{ $record->slug }}', {{ $record->revision }})" wire:loading.attr="disabled">Hapus Permanen</x-filament::button>
                                                        </div>
                                                    </dialog>
                                                </div>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @elseif ($mode === 'create')
        <x-filament::section>
            <x-slot name="heading">Tambah indikator tahunan</x-slot>
            <p>Mulai dengan satu angka utama. Nama, satuan, bulan dan arah perubahan akan berlaku untuk seluruh seri.</p>
            @foreach (['title'=>'Nama topik (contoh: Pertumbuhan Ekonomi)', 'metric'=>'Nama angka utama (contoh: Laju pertumbuhan PDRB)', 'unit'=>'Satuan (contoh: %, indeks, Rp, tahun)', 'month'=>'Bulan acuan (kosongkan untuk data tahunan)', 'year'=>'Tahun pertama'] as $key=>$label)
                <label style="display:grid;gap:6px;margin:16px 0">{{ $label }}
                    <x-filament::input.wrapper><x-filament::input wire:model="newTopic.{{ $key }}" /></x-filament::input.wrapper>
                </label>
            @endforeach
            <label class="oi-select">Perubahan yang dianggap membaik
                <x-filament::input.wrapper><x-filament::input.select wire:model="newTopic.direction">
                    <option value="up">Naik</option><option value="down">Turun</option>
                </x-filament::input.select></x-filament::input.wrapper>
            </label>
            @include('filament.pages.variabel-indikator')
            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:16px">
                <x-filament::button color="gray" wire:click="listing">Batal</x-filament::button>
                <x-filament::button wire:click="begin">Buat draf dan isi data</x-filament::button>
            </div>
        </x-filament::section>
    @else
        @php
            $item = $definition;
            $latest = array_key_last($item['metrics'][0]['values']);
        @endphp
        <div><x-filament::button color="gray" wire:click="listing" wire:confirm="Kembali ke daftar? Perubahan yang belum disimpan akan hilang.">← Daftar indikator</x-filament::button></div>
    <div data-unit="{{ $item['metrics'][0]['unit'] }}" x-data="{
            tab: 0,
            mainValue() { return this.metricValue(this.$wire.form.v0, this.$root.dataset.unit) },
            metricValue(value, unit) {
                const raw = String(value ?? '').replace(',', '.')
                if (!raw || !Number.isFinite(Number(raw))) return '—'
                const digits = unit === 'Rp' ? 0 : 2
                const n = Number(raw).toLocaleString('id-ID',{minimumFractionDigits:digits,maximumFractionDigits:digits})
                return unit === 'Rp' ? 'Rp'+n : n+(unit === '%' ? '%' : ' '+unit)
            },
            display(value, money) {
                const raw = String(value ?? '')
                if (!money) return raw.replace('.', ',')
                return raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
            },
            edit(el, key, money, event) {
                const input = el.value
                const pos = el.selectionStart
                if (money && input.includes('.') && !/^-?\d{1,3}(\.\d{3})+$/.test(input) && input !== this.display(this.$wire.form[key],true) && event.inputType === 'insertFromPaste') {
                    el.value = this.display(this.$wire.form[key],true)
                    return
                }
                const raw = money ? input.replaceAll('.', '') : input.replace('.', ',')
                if (money && !/^-?\d*$/.test(raw)) {
                    el.value = this.display(this.$wire.form[key], true)
                    return
                }
                this.$wire.form[key] = raw
                const formatted = this.display(raw, money)
                const offset = input.slice(0,pos).replaceAll('.', '').length
                el.value = formatted
                let caret = pos
                if (money) {
                    caret = 0
                    let count = 0
                    while (caret < formatted.length && count < offset) {
                        if (formatted[caret++] !== '.') count++
                    }
                }
                el.setSelectionRange(caret,caret)
            }
        }" wire:key="release-{{ $topic }}-{{ $year }}-{{ $revision }}" style="display:grid;grid-template-columns:minmax(0,1fr);gap:20px">
        <x-filament::section>
            <x-slot name="heading">{{ $item['title'] }} · {{ $item['month'] }} {{ $year }}</x-slot>
            <p>{{ $latest ? "Terbit terakhir ".$latest : "Belum terbit" }} · {{ $draft ? 'Draf bersama' : ($year > $latest ? 'Periode baru' : 'Sunting rilis terakhir') }}</p>
            <p style="margin:10px 0">Simpan draf sebelum berpindah topik. Gunakan koma untuk desimal. Pemisah ribuan rupiah muncul otomatis.</p>
            @if (!$draft && $year == $latest)
                <x-filament::button color="gray" wire:click="choose('{{ $topic }}', true)" wire:confirm="Mulai tahun berikutnya? Perubahan yang belum disimpan akan hilang.">Tambah tahun {{ $latest + 1 }}</x-filament::button>
            @elseif ($draft)
                <x-filament::button color="danger" wire:click="discardDraft" wire:confirm="Hapus draf bersama? Topik yang belum pernah terbit juga akan dihapus.">Hapus draf</x-filament::button>
            @endif
        </x-filament::section>
        <div class="oi-tabs" role="group" aria-label="Bagian indikator">
            @foreach (['Data Statistik','Sumber Data','Insight','Pratinjau'] as $i=>$name)
                <button type="button" x-on:click="tab={{ $i }}" x-bind:aria-pressed="tab==={{ $i }}">{{ $name }}</button>
            @endforeach
        </div>
        <div x-show="tab===0">
        <x-filament::section>
            <x-slot name="heading">Angka dan satuan</x-slot>
            @include('filament.pages.variabel-indikator')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:18px">
                @foreach ($item['metrics'] as $i => $metric)
                    @php
                        $unit = $metric['unit'];
                        $money = $unit === 'Rp';
                        $prior = $metric['values'][$year-1] ?? null;
                    @endphp
                    <label class="oi-field" wire:key="number-{{ $i }}-{{ md5($metric['name'].'|'.$unit) }}">
                        <span>{{ $metric['name'] }}</span>
                        <x-filament::input.wrapper :prefix="$money ? 'Rp' : null" :suffix="$money ? null : $unit">
                            <x-filament::input type="text" :inputmode="$money ? 'numeric' : 'decimal'"
                                x-bind:value="display($wire.form.v{{ $i }}, {{ $money ? 'true' : 'false' }})"
                                x-on:input="edit($event.target, 'v{{ $i }}', {{ $money ? 'true' : 'false' }}, $event)" />
                        </x-filament::input.wrapper>
                        <small>{{ $year - 1 }} · {{ $prior === null ? '—' : ($money ? 'Rp' : '').number_format($prior, $money ? 0 : 2, ',', '.').($money ? '' : ($unit === '%' ? '%' : ' '.$unit)) }}</small>
                    </label>
                @endforeach
            </div>
        </x-filament::section>
        @if ($latest)
            @php
                $years = collect($item['metrics'])->flatMap(fn ($m) => array_keys($m['values']))->unique()->sortDesc();
            @endphp
            <div style="margin-top:18px" x-data="{ period: '{{ $latest }}' }">
                <x-filament::section>
                    <label class="oi-select">Riwayat angka terbit
                        <x-filament::input.wrapper><x-filament::input.select x-model="period">
                            @foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
                        </x-filament::input.select></x-filament::input.wrapper>
                    </label>
                    @foreach ($years as $y)
                        <div x-show="period=='{{ $y }}'">
                            @foreach ($item['metrics'] as $m)
                                <div style="display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #8883">
                                    <span>{{ $m['name'] }}</span><strong>{{ isset($m['values'][$y]) ? ($m['unit']==='Rp'?'Rp':'').number_format($m['values'][$y], $m['unit']==='Rp'?0:2, ',', '.').match($m['unit']){'Rp'=>'','%'=>'%',default=>' '.$m['unit']} : '—' }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </x-filament::section>
            </div>
        @endif
        </div>
        @foreach ([1=>'Sumber data',2=>'Ringkasan dan insight'] as $index=>$sectionTitle)
        <div x-cloak x-show="tab==={{ $index }}">
        <x-filament::section>
            <x-slot name="heading">{{ $sectionTitle }}</x-slot>
            @foreach (array_slice($this::LABELS, $index===1 ? 0 : 4, $index===1 ? 4 : null, true) as $key => $label)
                <label style="display:grid;gap:6px;margin-bottom:16px">{{ $label }}
                    @if ($index === 1)
                        <x-filament::input.wrapper><x-filament::input wire:model="form.{{ $key }}" /></x-filament::input.wrapper>
                    @else
                        <textarea style="background:transparent;color:inherit;border:1px solid var(--line);border-radius:9px;padding:12px;width:100%" rows="4" wire:model="form.{{ $key }}"></textarea>
                    @endif
                </label>
            @endforeach
            @if ($index===1)
                <small>Untuk rilis baru, masukkan tautan HTTPS ke halaman BRS atau dokumen resmi. Lokasi dokumen lama boleh dipertahankan.</small>
            @endif
        </x-filament::section>
        </div>
        @endforeach
        <div class="oi-preview" x-show="tab===3" x-cloak>
        <div style="background:#f1f6fb;padding:24px;border-radius:15px;color:#123557;border:1px solid #dae3ee">
            <article style="background:white;padding:22px;border-radius:13px;max-width:520px;margin:auto;box-shadow:0 2px 12px #12355714">
                <strong>{{ $item['title'] }}</strong>
                <p style="margin:10px 0">Kabupaten Blitar · {{ $item['month'] }} {{ $year }}</p>
                <p>{{ $item['metrics'][0]['name'] }}</p>
                <b style="font-size:30px" x-text="mainValue()"></b>
                <p style="margin:12px 0" x-text="$wire.form.caption"></p>
                @foreach ($item['metrics'] as $i => $metric)
                    @continue($i === 0)
                    <div style="border-top:1px solid #d9dfe7;padding:10px 0" wire:key="preview-{{ $i }}-{{ md5($metric['name']) }}">
                        <span>{{ $metric['name'] }}</span>
                        <strong style="display:block" data-unit="{{ $metric['unit'] }}" x-text="metricValue($wire.form.v{{ $i }}, $el.dataset.unit)"></strong>
                    </div>
                @endforeach
                <small>Sumber: BPS Kabupaten Blitar, <span x-text="$wire.form.source"></span></small>
            </article>
        </div>
        <x-filament::section>
            <x-slot name="heading">Pratinjau ringkasan</x-slot>
            <strong>{{ $item['metrics'][0]['name'] }} · <span x-text="mainValue()"></span></strong>
            <p x-text="$wire.form.caption"></p>
            @foreach (array_slice($this::LABELS, 6, null, true) as $key => $label)
                <h3 style="font-weight:600;margin-top:22px;margin-bottom:6px">{{ $label }}</h3>
                <p x-text="$wire.form.{{ $key }}"></p>
            @endforeach
        </x-filament::section>
        </div>
        <div class="oi-actions">
            <x-filament::button color="gray" wire:click="save">Simpan draf</x-filament::button>
            @can('content.publish')
                <x-filament::button wire:click="save(true)" wire:confirm="Terbitkan angka dan insight {{ $year }} ke website publik?">Terbitkan</x-filament::button>
            @endcan
        </div>
    </div>
    @endif
    @if ($errors->any())
        <div role="alert" style="padding:14px;border:1px solid #dc5050;border-radius:10px">@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>
    @endif
    </div>
</x-filament-panels::page>
