<?php

namespace App\Filament\Pages;

use App\Filament\SettingsPage;
use App\Models\Entry;
use App\Support\FooterMenu;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

class MenuFooter extends SettingsPage
{
    protected string $view = 'filament.pages.menu-footer';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected function editorFields(Entry $entry): array
    {
        return FooterMenu::fields($entry->draftContent, Entry::catalog());
    }

    protected function destinations(): array
    {
        return once(fn () => [
            'services' => Entry::withContent('website')->whereKind('layanan')->orderBy('id')->get()->mapWithKeys(fn (Entry $e): array => [$e->slug => $e->publishedContent['title'] ?? $e->draftContent['title']])->all(),
            'pst' => Entry::withContent('website')->whereKind('pst')->orderBy('id')->get()->mapWithKeys(fn (Entry $e): array => [$e->slug => $e->publishedContent['title'] ?? $e->draftContent['title'].' (draf)'])->all(),
        ]);
    }

    protected function getViewData(): array
    {
        return parent::getViewData() + ['destinations' => $this->destinations()];
    }

    public function addLink(string $group): void
    {
        abort_unless(isset(FooterMenu::HEADINGS[$group]), 404);
        $this->fields[$group][] = ['label' => '', 'slug' => '', 'url' => ''];
    }

    public function moveLink(string $group, int $index, int $offset): void
    {
        abort_unless(isset(FooterMenu::HEADINGS[$group]) && isset($this->fields[$group][$index]) && in_array($offset, [-1, 0, 1], true), 404);
        $rows = $this->fields[$group];
        $row = array_splice($rows, $index, 1);
        if ($offset !== 0) {
            array_splice($rows, max(0, $index + $offset), 0, $row);
        }
        $this->fields[$group] = $rows;
        $this->resetValidation();
    }

    protected function changes(Entry $entry): array
    {
        $rules = ['fields.copyright' => 'required|string|max:300', 'fields.headings' => 'required|array:services,pst'];
        foreach ($this->destinations() as $group => $options) {
            $base = 'fields.'.$group;
            $rules['fields.headings.'.$group] = 'required|string|max:100';
            $rules[$base] = 'present|array|list|max:100';
            $rules[$base.'.*'] = 'array:label,slug,url';
            $rules[$base.'.*.slug'] = ['nullable', 'string', Rule::in(array_keys($options))];
            $rules[$base.'.*.label'] = [$group === 'services' ? 'required' : 'required_without:'.$base.'.*.slug', 'nullable', 'string', 'max:150'];
            $rules[$base.'.*.url'] = ['required_without:'.$base.'.*.slug', 'nullable', 'url:https', 'max:2048'];
        }
        $data = $this->validate($rules)['fields'];
        foreach (array_keys(FooterMenu::HEADINGS) as $group) {
            foreach ($data[$group] as $index => $row) {
                if (filled($row['slug'] ?? null)) {
                    unset($data[$group][$index]['url']);
                }
            }
        }
        $data['excluded'] = array_values(array_diff(array_keys($this->destinations()['pst']), array_column($data['pst'], 'slug')));

        return ['footer' => $data];
    }
}
