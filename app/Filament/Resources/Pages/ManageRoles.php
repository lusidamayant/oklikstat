<?php

namespace App\Filament\Resources\Pages;

use App\Filament\AccessAudit;
use App\Filament\Resources\RoleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRoles extends ManageRecords
{
    protected static string $resource = RoleResource::class;

    protected ?string $subheading = 'Peran bawaan dilindungi. Buat peran khusus untuk mengatur akses sesuai tugas, lalu tetapkan melalui Akun.';

    protected function getHeaderActions(): array
    {
        return [AccessAudit::track(CreateAction::make())->label('Tambah peran')];
    }
}
