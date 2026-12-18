<?php

namespace App\Http\Controllers;

use App\Http\Resources\DirectoryResource;
use App\Models\Entry;
use App\Support\PortalContent;
use App\Support\PortalDirectory;
use App\Support\StrategicIndicators;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalController extends Controller
{
    public const SECTIONS = ['statistik', 'publikasi', 'layanan', 'indikator', 'tentang', 'faq'];

    public function __construct(private readonly StrategicIndicators $strategicIndicators) {}

    private function home(): string
    {
        return route(request()->routeIs('vue.*') ? 'vue.home' : 'home');
    }

    private function validateSearch(): void
    {
        abort_if(collect(request()->only(['q', 'jenis', 'page']))->contains(fn (mixed $value): bool => is_array($value)), 400);
    }

    private function results(Collection $catalog): LengthAwarePaginator
    {
        return PortalDirectory::search($catalog, (string) request('q'), (string) request('jenis'), (int) request('page', 1), $this->home());
    }

    public function directory(): DirectoryResource
    {
        $this->validateSearch();

        return new DirectoryResource($this->results(Entry::catalog()));
    }

    public function page(string $section = 'beranda'): View|RedirectResponse
    {
        $this->validateSearch();
        $anchors = ['statistik' => 'hasil', 'publikasi' => 'hasil', 'layanan' => 'layanan', 'indikator' => 'indikator', 'faq' => 'bantuan', 'tentang' => 'tentang'];
        if (isset($anchors[$section]) && ! ($section === 'statistik' && request()->hasAny(['q', 'jenis', 'page']))) {
            return redirect($this->home().'#'.$anchors[$section], 301);
        }

        return $this->display('beranda');
    }

    public function detail(string $slug): View|RedirectResponse
    {
        return $this->display('detail', $slug);
    }

    public function preview(Entry $entry): View
    {
        Gate::authorize('edit', $entry);

        if (in_array($entry->slug, ['kontak', 'layanan'], true)) {
            return $this->display('beranda', null, $entry);
        }

        return $this->display($entry->kind === 'page' ? $entry->slug : 'detail', $entry->slug, $entry);
    }

    private function display(string $section, ?string $slug = null, ?Entry $preview = null): View|RedirectResponse
    {
        $catalog = Entry::catalog();
        if ($preview) {
            $catalog[$preview->slug] = ['kind' => $preview->kind, 'slug' => $preview->slug] + $preview->draftContent;
        }
        $page = $catalog->get($slug ?? $section);
        if (! $preview && $section === 'detail') {
            abort_unless($page && isset(Entry::TYPES[$page['kind']]), 404);
            if (! self::hasGuide($page)) {
                return redirect()->away(Entry::destination($page), 301);
            }
        }
        $page ??= ['title' => 'OklikStat', 'slug' => $section];
        $contact = $catalog->get('kontak', ['title' => 'BPS Kabupaten Blitar']);
        $demo = request()->routeIs('vue.*');
        $useVue = ! $preview && ($demo || config('app.frontend_mode') === 'vue');
        $home = $this->home();
        $noindex = $demo || $preview || ($section === 'statistik' && request()->hasAny(['q', 'jenis', 'page']));
        $canonical = $section === 'beranda' ? route('home') : ($demo ? route('detail', $slug) : request()->url());
        $schema = ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $contact['title'], 'url' => route('home')];
        if ($section !== 'beranda') {
            $schema = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $page['title'], 'item' => $canonical],
            ]];
        }

        $cards = $section === 'beranda' ? PortalContent::cards($catalog, $demo) : [];
        $vueContent = null;
        $results = null;
        if ($useVue) {
            $vueContent = ['page' => PortalContent::page($catalog, $page, $section), 'home' => $home] + $cards;
            if ($section === 'beranda') {
                $results = $this->results($catalog);
                $vueContent['directory'] = (new DirectoryResource($results))->resolve() + [
                    'endpoint' => route($demo ? 'vue.directory' : 'directory'),
                    'types' => Entry::TYPES,
                    'bps' => $catalog['bps']['url'] ?? '#bantuan',
                ];
            }
        }

        $indicators = $section === 'beranda' ? $this->strategicIndicators->all() : [];
        $series = array_map(fn (array $item): array => [$item['metrics'][0]], $indicators);
        $indicatorRoute = $demo ? 'vue.indicators' : 'indicators';

        return view('portal', compact('indicators', 'series', 'indicatorRoute', 'home', 'demo', 'cards', 'results', 'vueContent', 'catalog', 'section', 'page', 'contact', 'noindex', 'canonical', 'schema', 'preview'));
    }

    private static function hasGuide(array $item): bool
    {
        return isset(Entry::TYPES[$item['kind']]) && empty($item['file']) && empty($item['url']);
    }

    public function sitemap(): Response
    {
        $urls = [route('home')];
        foreach (Entry::catalog() as $item) {
            if (self::hasGuide($item)) {
                $urls[] = route('detail', $item['slug']);
            }
        }

        return response()->view('sitemap', compact('urls'))->header('Content-Type', 'application/xml');
    }

    public function media(Entry $entry, string $field, ?string $mode = null): StreamedResponse
    {
        abort_if($entry->archived_at !== null, 404);
        if ($mode === 'draft') {
            Gate::authorize('edit', $entry);
        }
        $data = $mode === 'draft' ? $entry->draftContent : $entry->publishedContent;
        $path = $data[$field] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
