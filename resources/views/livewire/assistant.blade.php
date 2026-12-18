<div class="help" x-data="{ open:false, closePanel() { this.open=false; this.$nextTick(() => this.$refs.launch.focus()) }, follow() { this.$nextTick(() => { if (!this.open) return; this.$refs.thread.scrollTop=this.$refs.thread.scrollHeight; this.$refs.input.focus({preventScroll:true}) }) } }"
     @chat-updated.window="follow()" @keydown.escape.window="if(open){closePanel()}">
    <button class="launcher" x-ref="launch" aria-label="Asisten PST" aria-controls="obrolan" :aria-expanded="open"
            @click="open=!open; if(open) follow()">
        <x-heroicon-s-chat-bubble-oval-left-ellipsis x-show="!open" class="size-7"/>
        <x-heroicon-o-x-mark x-show="open" x-cloak class="size-7"/>
    </button>
    <section class="chat" id="obrolan" x-show="open" x-cloak x-transition.origin.bottom.right role="dialog" aria-label="Asisten PST BPS Kab. Blitar">
        <div class="chat-head">
            <span aria-hidden="true">📊</span>
            <div>Asisten PST BPS Kab. Blitar<small>● Online</small></div>
            <button aria-label="Tutup obrolan" @click="closePanel()"><x-heroicon-o-x-mark class="size-5"/></button>
        </div>
        <div class="quick">
            <span>Bantuan Cepat:</span>
            <button wire:click="choose('menu')">Menu</button>
            <button wire:click="choose('kembali')">Kembali</button>
        </div>
        <div class="thread" role="log" x-ref="thread" tabindex="0">
            @foreach($messages as $message)
                @isset($message['choice'])<div class="bubble mine">{{ $message['choice'] }}</div>@endisset
                @php($reply=$catalog->get($message['reply']))
                @if($reply)
                    <div class="bubble">
                        @foreach(explode("\n",$reply['body'] ?? $reply['title']) as $line)
                            <div class="{{ $loop->first && $message['reply']!=='menu'?'font-bold':'' }}">
                                @if($line==='')<br>@endif
                                @foreach(preg_split('~(https://[^\s]+|s\.bps\.go\.id/Pengaduan3505)~u',$line,-1,PREG_SPLIT_DELIM_CAPTURE) as $part)@if($loop->even)<a href="{{ str_starts_with($part,'https://')?$part:'https://'.$part }}">{{ $part }}</a>@else{{ $part }}@endif@endforeach
                            </div>
                        @endforeach
                        @if($reply['kind']!=='assistant' || !empty($reply['url']) || isset($reply['file']))
                            <a href="{{ App\Models\Entry::destination($reply, $demo) }}">{{ $reply['title'] }}</a>
                        @endif
                    </div>
                @endif
            @endforeach
            @error('input')<div class="bubble" role="alert">{{ $message }}</div>@enderror
            <span wire:loading>Memproses...</span>
        </div>
        @if(!empty($current['choices']))
            <div class="choices">
                @foreach($current['choices'] as $slug)
                    @php($key=$current['slug']==='menu'?chr(65+$loop->index):$loop->iteration)
                    <button wire:key="option-{{ $slug }}" wire:click="choose('{{ $key }}')" wire:loading.attr="disabled">
                        {{ $current['slug']==='menu'?'Opsi '.$key:$key.'. '.preg_replace('/^(?:[IV]+\. |📊 )/u','',$catalog[$slug]['title']) }}
                    </button>
                @endforeach
            </div>
        @endif
        <form wire:submit="choose">
            <input wire:model="input" x-ref="input" required maxlength="25" aria-label="Ketik pilihan" placeholder="Ketik pilihan atau 'kembali'...">
            <button aria-label="Kirim pesan" wire:loading.attr="disabled"><x-heroicon-s-paper-airplane class="size-5"/></button>
        </form>
    </section>
</div>
