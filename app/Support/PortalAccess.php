<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\User;
use Spatie\Permission\Models\Role;

final class PortalAccess
{
    public const BUILT_INS = ['admin' => 'Administrator', 'editor' => 'Editor', 'inactive' => 'Nonaktif'];

    public const MODULES = [
        'website.home' => ['page', 'faq'],
        'website.statistics' => Entry::STATISTICS,
        'website.services' => ['layanan'],
        'website.documents' => ['pst'],
        'assistant.edit' => ['assistant'],
        'settings.edit' => ['settings'],
    ];

    public const PERMISSIONS = [
        'website.home' => 'Kelola Beranda',
        'website.statistics' => 'Kelola Konten Statistik',
        'website.services' => 'Kelola Layanan',
        'website.documents' => 'Kelola Dokumen PST',
        'assistant.edit' => 'Kelola Asisten PST',
        'settings.edit' => 'Kelola Profil Instansi, Menu Footer, dan Media Sosial',
        'content.publish' => 'Terbitkan, kembalikan, tarik, dan pulihkan versi',
        'content.trash' => 'Hapus dan pulihkan konten dari sampah',
        'access.manage' => 'Kelola Akun, Peran, dan Hak Akses',
    ];

    public static function kinds(User $user): array
    {
        $kinds = [];
        foreach (self::MODULES as $permission => $types) {
            if ($user->can($permission)) {
                array_push($kinds, ...$types);
            }
        }

        return $kinds;
    }

    public static function canEdit(User $user, string $kind): bool
    {
        foreach (self::MODULES as $permission => $types) {
            if (in_array($kind, $types, true)) {
                return $user->can($permission);
            }
        }

        return false;
    }

    public static function roleOptions(): array
    {
        return self::BUILT_INS + Role::whereGuardName('web')->orderBy('name')->pluck('name', 'name')->all();
    }

    public static function label(string $role): string
    {
        return self::BUILT_INS[$role] ?? $role;
    }
}
