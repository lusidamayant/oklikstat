<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Support\StrategicIndicators;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IndicatorController extends Controller
{
    public function __construct(private readonly StrategicIndicators $indicators) {}

    public function show(Request $request, string $indicator): View
    {
        $demo = $request->routeIs('vue.*');
        $prefix = $demo ? 'vue.' : '';
        $home = route($prefix.'home');
        $catalog = Entry::catalog();
        $contact = $catalog->get('kontak', ['title' => 'BPS Kabupaten Blitar']);
        $data = $this->indicators->all();
        $current = $data[$indicator];
        $canonical = route('indicators', $indicator);
        $title = $current['title'];
        $crumbs = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Indikator Strategis', 'item' => route('home').'#indikator'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $canonical],
        ];

        return view('portal', [
            'series' => [$indicator => $current['metrics']],
            'section' => 'indikator', 'page' => ['slug' => 'indikator', 'title' => $title,
                'description' => $current['caption']],
            'home' => $home, 'demo' => $demo, 'contact' => $contact, 'catalog' => $catalog,
            'canonical' => $canonical, 'noindex' => $demo, 'preview' => null, 'vueContent' => null,
            'schema' => ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs],
            'indicators' => $data, 'current' => $current, 'indicatorRoute' => $prefix.'indicators',
        ]);
    }

    public function download(string $indicator): StreamedResponse
    {
        $item = $this->indicators->all()[$indicator];

        return response()->streamDownload(function () use ($item): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Wilayah', 'Indikator', 'Periode', 'Nilai', 'Satuan', 'Perubahan tahunan', 'Satuan perubahan', 'Sumber'], ';', '"', '');
            foreach ($item['metrics'] as $metric) {
                foreach ($metric['rows'] as $row) {
                    fputcsv($file, [
                        'Kabupaten Blitar', $metric['name'], $row['year'] < ($item['monthFrom'] ?? 0) ? $row['year'] : trim($item['month'].' '.$row['year']),
                        number_format($row['value'], $metric['digits'], ',', ''), $metric['unit'],
                        $row['delta'] === null ? '' : number_format($row['delta'], $metric['digits'], ',', ''),
                        $metric['changeUnit'], 'BPS Kabupaten Blitar, '.$item['source'].', BRS '.$item['release'],
                    ], ';', '"', '');
                }
            }
            fclose($file);
        }, 'blitar-'.$indicator.'-2026.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
