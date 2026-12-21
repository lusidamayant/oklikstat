<?php

use App\Http\Controllers\IndicatorController;
use App\Http\Controllers\PortalController;

use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [PortalController::class, 'sitemap'])->name('sitemap');
Route::get('/pratinjau/{entry}', [PortalController::class, 'preview'])->name('preview');
Route::get('/media/{entry:slug}/{field}/{mode?}', [PortalController::class, 'media'])
    ->whereIn('field', ['file', 'image', 'brand', 'share_image'])->whereIn('mode', ['draft'])->name('media');
Route::get('/indikator/{indicator}/data.csv', [IndicatorController::class, 'download'])
    ->where('indicator', '[a-z][a-z0-9-]{0,49}')->name('indicators.download');

$portal = static function (): void {
    Route::get('/', [PortalController::class, 'page'])->name('home');
    Route::get('/indikator/{indicator}', [IndicatorController::class, 'show'])
        ->where('indicator', '[a-z][a-z0-9-]{0,49}')->name('indicators');
    Route::get('/direktori', [PortalController::class, 'directory'])->name('directory');
    Route::get('/panduan/{slug}', [PortalController::class, 'detail'])->name('detail');
    Route::get('/{section}', [PortalController::class, 'page'])->whereIn('section', PortalController::SECTIONS)->name('section');
};

Route::group([], $portal);
Route::prefix('vue')->name('vue.')->group($portal);

Route::get('/indikator/{indicator}/rilis.pdf', [IndicatorController::class, 'document'])
    ->where('indicator', '[a-z][a-z0-9-]{0,49}')->name('indicators.pdf');
