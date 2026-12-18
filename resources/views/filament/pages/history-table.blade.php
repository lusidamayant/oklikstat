@php
    $pages = max(1, (int) ceil(count($history) / 10));
@endphp
<x-filament::section heading="Riwayat perubahan">
    <div x-data="{ page: 1 }" wire:key="history-{{ $selected->id }}-{{ $selected->version }}">
        <div style="overflow-x:auto">
            <table style="width:100%;text-align:left;white-space:nowrap;border-collapse:collapse">
                <thead>
                    <tr style="background:rgba(128,128,128,.08)">
                        @foreach(['ID', 'Tanggal dan waktu', 'Pengguna', 'Status', ...($allowRestore ? ['Aksi'] : [])] as $heading)
                            <th scope="col" style="padding:.75rem">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $row)
                        <tr x-show="page === {{ intdiv($loop->index,10)+1 }}" @if($loop->index>=10) x-cloak @endif style="border-bottom:1px solid #8883">
                            <td style="padding:.75rem">#{{ $row->id }}</td>
                            <td style="padding:.75rem">{{ $row->created_at }}</td>
                            <td style="padding:.75rem">{{ $row->user?->name ?? 'Sistem' }}</td>
                            <td style="padding:.75rem">
                                <div style="display:inline-flex">
                                    <x-filament::badge :color="$row->actionColor()">
                                        {{ $row->actionLabel() }}
                                    </x-filament::badge>
                                </div>
                            </td>
                            @if($allowRestore)
                                <td style="padding:.75rem">
                                    @if($row->isRestorable())
                                        <x-filament::button size="sm" color="gray" icon="heroicon-m-arrow-uturn-left" wire:confirm="Terbitkan kembali versi #{{ $row->id }}?" wire:click="changeStatus('restore',{{ $row->id }})">Pulihkan</x-filament::button>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $allowRestore ? 5 : 4 }}" style="padding:.75rem">Belum ada perubahan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pages>1)
            <div style="display:flex;align-items:center;gap:1rem;justify-content:end;margin-top:1rem">
                <button type="button" @click="page--" :disabled="page === 1">Sebelumnya</button>
                <span aria-live="polite"><span x-text="page"></span> / {{ $pages }}</span>
                <button type="button" @click="page++" :disabled="page === {{ $pages }}">Berikutnya</button>
            </div>
        @endif
    </div>
</x-filament::section>
