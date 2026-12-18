<?php

namespace App\Filament\Pages;

use App\Filament\WebsiteTable;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class DokumenPst extends WebsiteTable
{
    protected static ?string $title = 'Dokumen PST';

    protected ?string $subheading = 'Tambahkan tautan resmi atau PDF sebelum menerbitkan dokumen di bagian Tentang PST.';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected const CREATE_KINDS = ['pst'];
}
