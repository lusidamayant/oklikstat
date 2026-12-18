<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PstContent
{
    public const MENU = [
        'menu' => 'Menu utama',
        'data' => 'A. Layanan Data Kab. Blitar',
        'buku' => 'B. Layanan Publikasi BPS',
        'rekomendasi' => 'C. Layanan Rekomendasi Statistik',
        'konsultasi' => 'D. Layanan Konsultasi Statistik',
        'pengaduan' => 'E. Pengaduan',
    ];

    public const CATEGORIES = [
        'pst-a1' => 'Statistik Geografis',
        'pst-a2' => 'Kependudukan',
        'pst-a3' => 'Ketenagakerjaan',
        'pst-a4' => 'Kemiskinan',
        'pst-a5' => 'Komponen IPM',
    ];

    public static function category(string $slug): string
    {
        return Str::beforeLast($slug, '-');
    }

    // Read original replies without rewriting them or interpreting local number separators.
    public static function series(array $draft): array
    {
        if (isset($draft['series'])) {
            return $draft['series'];
        }
        $parts = explode("\n\n", $draft['body'], 4);
        if (count($parts) !== 4 || ! str_contains($parts[0], "\nSatuan: ")) {
            throw ValidationException::withMessages(['status' => 'Format jawaban indikator tidak dikenali.']);
        }
        [$header,$lines,$source,$footer] = $parts;
        $unit = Str::after($header, "\nSatuan: ");
        $values = [];
        foreach (explode("\n", $lines) as $line) {
            if (! preg_match('/^(\d{4}) : (.+) '.preg_quote($unit, '/').'$/uD', $line, $match)) {
                throw ValidationException::withMessages(['status' => 'Format nilai tahunan tidak dikenali.']);
            }
            $values[] = ['year' => $match[1], 'value' => $match[2]];
        }

        return ['name' => Str::after($draft['title'], '📊 '), 'unit' => $unit, 'values' => $values, 'source' => $source, 'footer' => $footer];
    }

    public static function valueRules(): array
    {
        return [
            'fields.values' => 'required|array|list|min:1|max:200',
            'fields.values.*' => 'array:year,value',
            'fields.values.*.year' => 'required|digits:4|integer|between:1000,9999|distinct',
            'fields.values.*.value' => ['required', 'string', 'max:50', 'regex:/^-?[0-9]+(?:[.,][0-9]+)*$/D'],
        ];
    }

    public static function indicator(array $series): array
    {
        $title = '📊 '.$series['name'];
        $unit = $series['unit'];
        $series['values'] = collect($series['values'])->sortBy('year')->values()->all();
        $lines = collect($series['values'])->map(fn (array $row): string => $row['year'].' : '.$row['value'].' '.$unit)->implode("\n");
        $body = $title."\nSatuan: ".$unit."\n\n".$lines."\n\n".$series['source']."\n\n".$series['footer'];

        return compact('title', 'body', 'series') + ['choices' => []];
    }

    // Derive numbered choices from published indicators so drafts never change navigation.
    public static function syncChoices(Collection $catalog): void
    {
        foreach (self::CATEGORIES as $slug => $name) {
            $category = $catalog->get($slug);
            if (! $category) {
                continue;
            }
            $choices = $category['choices'];
            foreach ($catalog as $key => $item) {
                if (isset($item['series']) && $item['kind'] === 'assistant' && str_starts_with($key, $slug.'-') && ! in_array($key, $choices, true)) {
                    $choices[] = $key;
                }
            }
            $category['choices'] = $choices;
            $category['body'] = self::categoryBody($category['body'], $choices, $catalog);
            $catalog->put($slug, $category);
        }
    }

    public static function categoryBody(string $body, array $choices, Collection $catalog): string
    {
        $lines = [];
        foreach ($choices as $index => $slug) {
            if (! $catalog->has($slug)) {
                return $body;
            }
            $lines[] = ($index + 1).'. '.Str::after($catalog[$slug]['title'], '📊 ');
        }

        $parts = explode("\n\n", $body);
        $parts[1] = Str::before($parts[1], "\n")."\n".implode("\n",$lines);

        return implode("\n\n",$parts);
    }
}
