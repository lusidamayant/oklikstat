<?php

namespace App\Filament\Pages;

use App\Filament\WebsiteTable;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class Layanan extends WebsiteTable
{
    protected static ?string $title = 'Layanan';

    protected ?string $subheading = 'Kelola kartu dan tautan di bagian “Info Apa Yang Anda Cari”.';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected const CREATE_KINDS = ['layanan'];
}
