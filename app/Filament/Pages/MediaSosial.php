<?php

namespace App\Filament\Pages;

use App\Filament\SettingsPage;
use App\Models\Entry;
use App\Support\FooterMenu;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class MediaSosial extends SettingsPage
{
    protected string $view = 'filament.pages.media-sosial';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected function editorFields(Entry $entry): array
    {
        return [
            'social' => $entry->draftContent['social'] ?? [],
            'phone' => $entry->draftContent['phone'],
            'social_title' => $entry->draftContent['social_title'] ?? FooterMenu::SOCIAL_TITLE,
            'social_text' => $entry->draftContent['social_text'] ?? FooterMenu::SOCIAL_TEXT,
        ];
    }

    protected function changes(Entry $entry): array
    {
        return $this->validate([
            'fields.social' => 'array:Facebook,Instagram,TikTok',
            'fields.social.*' => 'nullable|url:https|max:2048',
            'fields.phone' => ['required', 'string', 'regex:/^62[0-9]{7,13}$/D'],
            'fields.social_title' => 'required|string|max:100',
            'fields.social_text' => 'required|string|max:500',
        ])['fields'];
    }
}
