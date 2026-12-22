<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class StrategicIndicators
{
    public const SLUGS = ['kemiskinan', 'ketenagakerjaan', 'ipm'];

    public function raw(): array
    {
        $items = File::json(resource_path('js/indicators.json'), JSON_THROW_ON_ERROR);
        foreach ($items as $slug => &$item) {
            $item['document'] = 'indikator-'.$slug.'-2026.pdf';
        }
        unset($item);
        if (\Illuminate\Support\Facades\Schema::hasTable('strategic_releases')) {
            foreach (\Illuminate\Support\Facades\DB::table('strategic_releases')->whereNotNull('published')->get() as $row) {
                if (isset($row->deleted_at)) {
                    continue;
                }
                $items[$row->slug] = json_decode($row->published, true, 512, JSON_THROW_ON_ERROR);
            }
        }

        return $items;
    }

    public function all(): array
    {
        $data = $this->raw();
        foreach ($data as $slug => $item) {
            $metrics = array_map($this->series(...), $item['metrics']);
            $latest = last($metrics[0]['rows']);
            $data[$slug] = array_merge($item, [
                'slug' => $slug, 'metrics' => $metrics, 'latest' => $latest,
                'period' => trim($item['month'].' '.$latest['year']),
                'positive' => ($item['upGood'] ?? ($slug === 'ipm')) ? $latest['delta'] > 0 : $latest['delta'] < 0,
            ]);
        }

        return $data;
    }

    private function series(array $metric): array
    {
        $unit = $metric['unit'];
        $digits = $unit === 'Rp' ? 0 : 2;
        $changeUnit = match ($unit) {
            '%' => 'poin persentase',
            'indeks' => 'poin indeks',
            default => $unit,
        };
        $rows = [];
        ksort($metric['values'], SORT_NUMERIC);
        foreach ($metric['values'] as $year => $value) {
            $previous = $metric['values'][$year - 1] ?? null;
            $delta = $previous === null ? null : round($value - $previous, $digits);
            $number = number_format($value, $digits, ',', '.');
            $change = '—';
            if ($delta !== null) {
                $amount = number_format(abs($delta), $digits, ',', '.');
                $direction = $delta > 0 ? 'Naik ' : 'Turun ';
                $change = $delta == 0 ? 'Tetap' : $direction.($unit === 'Rp' ? 'Rp'.$amount : $amount.' '.$changeUnit);
            }

            $rows[] = [
                'year' => $year, 'value' => $value, 'delta' => $delta,
                'label' => match ($unit) {
                    '%' => $number.'%',
                    'indeks' => $number,
                    'Rp' => 'Rp'.$number,
                    default => $number.' '.$unit,
                },
                'change' => $change,
            ];
        }

        return ['name' => $metric['name'], 'unit' => $unit, 'digits' => $digits, 'changeUnit' => $changeUnit, 'rows' => $rows];
    }
}
