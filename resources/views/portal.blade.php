<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $title =
            $page['meta'] ??
            ($section === 'beranda' ? 'OklikStat | BPS Kabupaten Blitar' : $page['title'] . ' | OklikStat');
        $description = Str::limit($page['description'] ?? ($page['body'] ?? $contact['title']), 180);
        $mode = $preview && $preview->slug === $page['slug'] ? 'draft' : null;
        $contactMode = $preview?->slug === 'kontak' ? 'draft' : null;
        $footer = App\Support\FooterMenu::fields($contact, $catalog);
        $shareImage = isset($page['share_image']) ? 'share_image' : 'image';

        $searching = request()->hasAny(['q', 'jenis', 'page']);
    @endphp
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    @if ($noindex || $searching)
        <meta name="robots" content="noindex">
    @endif
    @if ($preview)
        <meta name="referrer" content="no-referrer">
    @endif
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:image"
        content="{{ isset($page[$shareImage]) ? route('media', [$page['slug'], $shareImage, $mode]) : asset('bps-hero.png') }}">
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($schema) !!}</script>
    @vite(['resources/css/app.css', $vueContent ? 'resources/js/vue.js' : 'resources/js/app.js'])
    @if (in_array($section, ['beranda', 'indikator'], true))
        @vite('resources/js/indicators.js')
    @endif
    @fonts
    @livewireStyles
</head>

<body>
    <a class="sr-only focus:not-sr-only" href="#konten">Lewati ke konten</a>
    <header x-data="{ open: false }" @keydown.escape.window="if(open){open=false; $refs.toggle.focus()}"
        @click.outside="open=false" @focusin.window="if (!$el.contains($event.target)) open=false"
        @resize.window="if (innerWidth > 820) open=false">
        <div class="bar">
            <a class="brand" href="{{ $home }}" aria-label="OklikStat, beranda">
                <img src="{{ isset($contact['brand']) ? route('media', ['kontak', 'brand', $contactMode]) : asset('oklikstat-logo.png') }}" alt="Logo OklikStat" width="150" height="40">
                <img class="agency"
                    src="{{ isset($contact['image']) ? route('media', ['kontak', 'image', $contactMode]) : asset('bps-logo.png') }}"
                    alt="BPS Kabupaten Blitar" width="160" height="43">
            </a>
            <div class="nav-actions">
                @if ($section === 'beranda')
                    <button type="button" class="nav-search" aria-label="Cari data statistik" aria-haspopup="dialog"
                        aria-controls="directory-dialog" @click="open=false" hidden>
                        <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
                    </button>
                @endif
                @isset($contact['phone'])
                    <a class="contact" aria-label="Chat Admin" href="https://wa.me/{{ $contact['phone'] }}">
                        <span class="social-icon" aria-hidden="true">&#xf232;</span>
                        <span class="contact-label">CHAT ADMIN</span>
                    </a>
                @endisset
            </div>
            <button class="mobile" x-ref="toggle" aria-controls="navigasi" aria-expanded="false" :aria-expanded="open"
                @click="open=!open" aria-label="Menu navigasi"><span></span><span></span><span></span></button>
            <nav id="navigasi" :class="{ expanded: open }" @click="open=false" aria-label="Utama">
                @foreach (['tentang' => 'Tentang', 'layanan' => 'Layanan', 'indikator' => 'Indikator', 'bantuan' => 'Bantuan'] as $anchor => $label)
                    <a href="{{ $section === 'beranda' ? '' : $home }}#{{ $anchor }}"
                       @if ($section === 'indikator' && $anchor === 'indikator') aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </header>
    <main id="konten">
        @if ($preview)
            <p class="preview">Pratinjau draf · Hanya untuk staf</p>
        @endif
        @if ($vueContent)
            <script type="application/json" id="portal-content">{!! Illuminate\Support\Js::encode($vueContent) !!}</script>
            @if ($section === 'beranda')
                <svg width="0" height="0" class="absolute" aria-hidden="true">
                    <defs>
                        <x-heroicon-o-magnifying-glass id="icon-search" />
                        <x-heroicon-o-chevron-down id="icon-chevron-down" />
                        <x-heroicon-o-x-mark id="icon-x-mark" />
                        <x-heroicon-o-funnel id="icon-funnel" />
                        <x-heroicon-o-chart-bar id="icon-chart-bar" />
                        <x-heroicon-o-arrow-up-right id="icon-arrow-up-right" />
                        <x-heroicon-s-cursor-arrow-rays id="icon-cursor" />
                    </defs>
                </svg>
            @endif
            <div id="vue-portal">
        @endif
        @if ($section === 'indikator')
            @include('indicators')
        @elseif ($section === 'beranda')
            <section class="hero" id="ten tang">
                <img class="scene"
                    src="{{ isset($page['image']) ? route('media', [$page['slug'], 'image', $mode]) : asset('bps-hero.png') }}"
                    alt="{{ $page['alt'] ?? '' }}" fetchpriority="high">
                <div class="intro">
                    <h1 aria-label="{{ $page['title'] }}">
                        @if (str_contains($page['title'], 'OklikStat'))
                            {{ Str::before($page['title'], 'OklikStat') }}
                            <span class="word"><span aria-hidden="true">
                                    @foreach (str_split('OklikStat') as $letter)
                                        <span>{{ $letter }}</span>
                                    @endforeach
                                </span>
                            </span>{{ Str::after($page['title'], 'OklikStat') }}@else{{ $page['title'] }}
                        @endif
                    </h1>
                    <p>
                        @foreach (explode("\n", $page['body'] ?? '') as $line)
                            <span>{{ $line }}@if ($loop->index === 3)
                                    <x-heroicon-s-cursor-arrow-rays class="inline size-5" aria-hidden="true" />
                                @endif
                            </span>
                        @endforeach
                    </p>
                    <button class="searchbox search-trigger" type="button" aria-haspopup="dialog"
                        aria-controls="directory-dialog" hidden>
                        {{ $page['search_placeholder'] ?? 'Cari data statistik...' }}
                        <span><x-heroicon-o-magnifying-glass class="size-6" aria-hidden="true" /></span>
                    </button>
                    <form class="searchbox" role="search" method="get" action="{{ $home }}#hasil">
                        <label class="sr-only" for="kata">Kata kunci</label>
                        <input id="kata" name="q" type="search" value="{{ request('q') }}"
                            placeholder="{{ $page['search_placeholder'] ?? 'Cari data statistik...' }}">
                        <button aria-label="Cari data statistik"><x-heroicon-o-magnifying-glass
                                class="size-6" /></button>
                    </form>
                </div>
                <a href="#hasil" class="down" aria-label="Telusuri data statistik"><x-heroicon-o-chevron-down
                        class="size-6" /></a>
            </section>
            <section class="wrap directory" id="hasil" aria-label="{{ $page['section_label'] ?? 'Data statistik' }}">
                <dialog id="directory-dialog" aria-labelledby="directory-title"
                    @if ($searching) open @endif>
                    <div class="search-panel">
                        <div class="search-heading">
                            <h2 id="directory-title">{{ $page['search_title'] ?? 'Cari data statistik' }}</h2>
                            <button type="button" aria-label="Tutup pencarian" data-close-search>
                                <x-heroicon-o-x-mark class="size-6" />
                            </button>
                        </div>
                        @if ($vueContent)
                            @include('livewire.directory-search', [
                                'types' => App\Models\Entry::TYPES, 'q' => request('q', ''),
                                'jenis' => request('jenis', ''), 'bps' => $catalog->get('bps'),
                            ])
                        @else
                            <livewire:directory-search />
                        @endif
                    </div>
                </dialog>
                <div class="cards">
                    @foreach ($cards['statistics'] as $item)
                        @include('card')
                    @endforeach
                </div>
            </section>
            <section id="layanan">
                <div class="wrap">
                    <h2>{{ $cards['serviceTitle'] }}</h2>
                    <div class="cards">
                        @foreach ($cards['services'] as $item)
                            @include('card')
                        @endforeach
                    </div>
                </div>
            </section>
        @else
            <section class="wrap detail">
                <a class="link" href="{{ $home }}">Beranda</a>
                <h1>{{ $page['title'] }}</h1>
                <p class="whitespace-pre-line">{{ $page['body'] ?? '' }}</p>
                @isset($page['image'])
                    <img class="my-6 max-h-80" alt="{{ $page['alt'] }}"
                        src="{{ route('media', [$page['slug'], 'image', $mode]) }}">
                @endisset
                @isset($page['file'])
                    <a class="link" href="{{ route('media', [$page['slug'], 'file', $mode]) }}">Buka PDF</a>
                @endisset
                @if (!empty($page['url']))
                    <a class="link" href="{{ $page['url'] }}">Buka tujuan resmi</a>
                @endif
                @foreach ($page['choices'] ?? [] as $choice)
                    <p>{{ $catalog[$choice]['title'] ?? 'Tujuan belum tersedia' }}</p>
                @endforeach
            </section>
        @endif
        @if ($vueContent)
            </div>
        @endif
        @if ($section === 'beranda')
            @include('indicators')
        @endif
    </main>
    <footer id="bantuan">
        <div class="wrap">
            <div class="footer-columns">
                <div>
                    <img src="{{ isset($contact['image']) ? route('media', ['kontak', 'image', $contactMode]) : asset('bps-logo.png') }}"
                        alt="BPS Kabupaten Blitar Logo" width="200" height="53">
                    <p>{{ $contact['body'] ?? '' }}</p>
                    @isset($contact['email'])
                        <b>Email:</b> <a class="email"
                            href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
                    @endisset
                </div>
                @foreach (['services', 'pst'] as $group)
                    <div>
                        <h3>{{ $footer['headings'][$group] }}</h3>
                        @foreach (App\Support\FooterMenu::links($footer[$group], $catalog, $demo) as $link)
                            @if ($link['url'])
                                <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                            @else
                                <span>{{ $link['label'] }}</span>
                            @endif
                        @endforeach
                    </div>
                @endforeach
                <div>
                    <h3>{{ $contact['social_title'] ?? App\Support\FooterMenu::SOCIAL_TITLE }}</h3>
                    <div class="social">
                        @foreach (App\Support\FooterMenu::ICONS as $name => $glyph)
                            @php($url = $name === 'WhatsApp' && isset($contact['phone']) ? 'https://wa.me/' . $contact['phone'] : $contact['social'][$name] ?? null)
                            @if ($url)
                                <a href="{{ $url }}" aria-label="{{ $name }}"
                                    class="social-icon">&#x{{ $glyph }};</a>
                            @endif
                        @endforeach
                    </div>
                    <p>{{ $contact['social_text'] ?? App\Support\FooterMenu::SOCIAL_TEXT }}</p>
                </div>
            </div>
            <p class="copyright">{{ $footer['copyright'] }}</p>
        </div>
    </footer>
    @if (isset($catalog['menu']))
        <livewire:assistant :demo="$demo" />
    @endif
    @livewireScripts
</body>

</html>
