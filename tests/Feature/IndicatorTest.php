<?php

use Database\Seeders\EntrySeeder;

it('links the portal to the three strategic indicators', function (string $mode, string $prefix) {
    config(['app.frontend_mode' => $mode]);
    $this->seed(EntrySeeder::class);

    $this->get($prefix.'/indikator')->assertMovedPermanently()->assertRedirect(url($prefix ?: '/').'#indikator');

    $this->get($prefix.'/')->assertOk()->assertSee('href="#indikator"', false)
        ->assertSeeInOrder(['id="layanan"', 'id="indikator"', 'Indikator Strategis', 'Ketenagakerjaan', 'id="bantuan"'], false)
        ->assertDontSee('stat-intro')
        ->assertSee('7,19%')->assertSee('4,16%')->assertSee('75,23')
        ->assertSee('Maret 2026')->assertSee('Agustus 2026')
        ->assertSee(url($prefix.'/indikator/kemiskinan'))->assertSee(url($prefix.'/indikator/ketenagakerjaan'))
        ->assertSee(url($prefix.'/indikator/ipm'));
})->with(['Blade' => ['blade', ''], 'Vue' => ['vue', ''], 'Demo' => ['blade', '/vue']]);

it('keeps the source, units and comparison period with each insight', function (string $slug, string $change, string $value, string $source) {
    $this->get('/indikator/'.$slug)->assertOk()->assertSee($change)->assertSee($value)
        ->assertSee('Cerita di Balik Angka')->assertSee($source)
        ->assertSee('indikator-'.$slug.'-2026.pdf')->assertSee('/indikator/'.$slug.'/data.csv')
        ->assertSee('href="'.route('home').'#indikator"', false)
        ->assertSee('class="stat-metrics"', false)
        ->assertDontSee('Kembali ke Indikator')->assertSee('Bagikan');
    $this->get('/vue/indikator/'.$slug)->assertOk()->assertSee('noindex')->assertSee('href="'.route('vue.home').'#indikator"', false)
        ->assertSee('rel="canonical" href="'.url('/indikator/'.$slug).'"', false);
    expect(public_path('indikator-'.$slug.'-2026.pdf'))->toBeFile();
})->with([
    ['kemiskinan', 'Turun 0,38 poin persentase dibanding 2025', 'Rp456.113', 'Susenas'],
    ['ketenagakerjaan', 'Turun 0,33 poin persentase dibanding 2025', '801,05 ribu orang', 'Sakernas'],
    ['ipm', 'Naik 0,80 poin indeks dibanding 2025', 'Rp13.302.000', 'BRS IPM'],
]);

it('exports annual changes only for consecutive observations', function () {
    $response = $this->get('/indikator/kemiskinan/data.csv')->assertOk()->assertDownload('blitar-kemiskinan-2026.csv');

    expect($response->streamedContent())->toContain('"Maret 2025";7,57;%;;"poin persentase"')
        ->toContain('"Maret 2026";7,19;%;-0,38;"poin persentase"')
        ->toContain(';2015;114,12;"ribu jiwa"')->toContain('456113;Rp;38955;Rp');
});

it('formats changes in rupiah and keeps the IPM unit distinct from percentages', function () {
    $this->get('/indikator/ipm')->assertOk()->assertSee('Naik Rp669.000')
        ->assertSee('Naik 0,80 poin indeks')->assertDontSee('75,23%');
});

it('rejects unknown indicator pages and exports', function () {
    $this->get('/indikator/unknown')->assertNotFound();
    $this->get('/indikator/unknown/data.csv')->assertNotFound();
});
