<?php

namespace App\Filament\Pages;

use App\Support\StrategicIndicators;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class IndikatorStrategis extends Page
{

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedChartBar;
    public array $newTopic = ['title'=>'', 'metric'=>'', 'unit'=>'%', 'month'=>'', 'year'=>'', 'direction'=>'up'];
    #[Locked]
    public array $definition = [];
    #[Locked]
    public string $mode = 'list';

    protected static ?string $title = 'Indikator Strategis';
    protected static string|\UnitEnum|null $navigationGroup = 'Website';
    protected static ?int $navigationSort = 5;
    protected string $view = 'filament.pages.indikator-strategis';

    #[Locked]
    public string $topic = 'kemiskinan';
    #[Locked]
    public int $revision = 0;
    #[Locked]
    public int $year = 0;
    #[Locked]
    public bool $draft = false;

    public array $form = [];
    public string $metricName = '';
    public string $metricUnit = '';

    public const LABELS = [
        'source' => 'Sumber data', 'release' => 'Nomor dan tanggal BRS',
        'pages' => 'Halaman sumber', 'document' => 'Dokumen BRS · tautan HTTPS',
        'caption' => 'Ringkasan kartu', 'note' => 'Catatan (opsional)',
        'story0' => 'Apa Artinya?', 'story1' => 'Apa yang Berubah?',
        'story2' => 'Apa Kaitannya dengan Masyarakat?', 'story3' => 'Tahukah Anda?',
    ];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('website.statistics') ?? false;
    }

    public function listing(): void
    {
        $this->resetValidation();
        $this->reset('mode', 'definition', 'form', 'newTopic', 'metricName', 'metricUnit');
    }

    public function deleteIndicator(string $slug, int $revision): void
    {
        abort_unless(static::canAccess() && auth()->user()->can('content.publish'), 403);
        abort_unless($this->mode === 'list' && str_starts_with($slug, 'stat-')
            && ! in_array($slug, StrategicIndicators::SLUGS, true), 403);

        $deleted = DB::table('strategic_releases')
            ->where('slug', $slug)
            ->whereNotIn('slug', StrategicIndicators::SLUGS)
            ->whereNotNull('published')
            ->whereNull('deleted_at')
            ->where('revision', $revision)
            ->delete();

        if ($deleted !== 1) {
            throw ValidationException::withMessages(['revision' => 'Status atau isi indikator berubah. Muat ulang daftar sebelum mencoba lagi.']);
        }

        $this->resetValidation();
        Notification::make()->title('Indikator dihapus permanen')->success()->send();
    }

    public function createTopic(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->resetValidation();
        $this->listing();
        $this->mode = 'create';
        $this->definition = ['metrics' => [['name' => '', 'unit' => '', 'values' => []]]];
        $this->newTopic['year'] = date('Y');
    }

    private function checkMetricEditor(): void
    {
        abort_unless(static::canAccess() && in_array($this->mode, ['create', 'edit'], true)
            && isset($this->definition['metrics'][0]), 403);
    }

    private function checkPendingMetric(): void
    {
        if (filled($this->metricName) || filled($this->metricUnit)) {
            throw ValidationException::withMessages(['metricName' => 'Klik Tambah variabel atau kosongkan kedua kolom variabel pendukung sebelum menyimpan.']);
        }
    }

    private function checkUniqueNames(array $metrics): void
    {
        $names = [];
        foreach ($metrics as $metric) {
            $key = mb_strtolower(preg_replace('/\s+/u', ' ', trim($metric['name'])));
            if ($key !== '' && isset($names[$key])) {
                throw ValidationException::withMessages(['metricName' => 'Nama variabel harus berbeda dari variabel utama dan pendukung lainnya.']);
            }
            $names[$key] = true;
        }
    }

    public function addMetric(): void
    {
        $this->checkMetricEditor();
        $this->metricName = trim($this->metricName);
        $this->metricUnit = trim($this->metricUnit);
        $this->validate([
            'metricName' => ['required', 'string', 'max:120', 'regex:/^[\pL\pN]/u'],
            'metricUnit' => ['required', 'string', 'max:32', 'regex:/^[\pL%]/u'],
        ], [], ['metricName' => 'nama variabel', 'metricUnit' => 'satuan']);
        $metrics = $this->definition['metrics'];
        if ($this->mode === 'create') {
            $metrics[0]['name'] = is_string($this->newTopic['metric'] ?? null) ? $this->newTopic['metric'] : '';
        }
        $metrics[] = [
            'name' => $this->metricName,
            'unit' => strcasecmp($this->metricUnit, 'rp') === 0 ? 'Rp' : $this->metricUnit,
            'values' => [],
        ];
        $this->checkUniqueNames($metrics);
        $this->definition['metrics'] = $metrics;
        $this->form['v'.array_key_last($metrics)] = '';
        $this->reset('metricName', 'metricUnit');
        $this->resetValidation();
    }

    public function changeMetric(int $index, string $action): void
    {
        $this->checkMetricEditor();
        $metrics = $this->definition['metrics'];
        abort_unless($index > 0 && isset($metrics[$index]) && in_array($action, ['up', 'down', 'remove'], true), 422);
        $order = array_keys($metrics);
        if ($action === 'remove') {
            if ($metrics[$index]['values'] !== []) {
                throw ValidationException::withMessages(['metricName' => 'Variabel dengan riwayat terbit tidak dapat dihapus.']);
            }
            array_splice($order, $index, 1);
        } else {
            $target = $index + ($action === 'up' ? -1 : 1);
            abort_unless($target > 0 && isset($metrics[$target]), 422);
            [$order[$index], $order[$target]] = [$target, $index];
        }

        $before = $this->form;
        $this->definition['metrics'] = [];
        unset($this->form['v'.array_key_last($metrics)]);
        foreach ($order as $new => $old) {
            $this->definition['metrics'][] = $metrics[$old];
            $this->form['v'.$new] = $before['v'.$old] ?? '';
        }
        $this->resetValidation();
    }

    public function begin(): void
    {
        abort_unless(static::canAccess() && $this->mode === 'create', 403);
        $this->checkPendingMetric();
        $v = $this->validate([
            'newTopic.title' => ['required','string','max:100'],
            'newTopic.metric' => ['required','string','max:120','regex:/^[\pL\pN]/u'],
            'newTopic.unit' => ['required','string','max:32','regex:/^[\pL%]/u'],
            'newTopic.month' => ['nullable','string','max:15','regex:/^[a-zA-Z]*$/'],
            'newTopic.year' => ['required','integer','between:1900,2100'],
            'newTopic.direction' => ['required','in:up,down'],
        ])['newTopic'];
        $slug = 'stat-'.substr(\Illuminate\Support\Str::slug($v['title']), 0, 45);
        if ($slug === 'stat-' || DB::table('strategic_releases')->where('slug',$slug)->exists()
            || collect(app(StrategicIndicators::class)->raw())->contains(fn ($d) => mb_strtolower(trim($d['title'])) === mb_strtolower(trim($v['title'])))) {
            throw ValidationException::withMessages(['newTopic.title' => 'Gunakan nama unik yang berisi huruf atau angka. Nama indikator yang diarsipkan pada versi sebelumnya masih terdaftar.']);
        }
        $definition = [
            'title'=>trim($v['title']), 'icon'=>'chart-bar', 'month'=>$v['month'] ?? '',
            'upGood'=>$v['direction']==='up',
            'metrics' => $this->definition['metrics'],
        ];
        $unit = trim($v['unit']);
        $definition['metrics'][0] = [
            'name' => trim($v['metric']), 'unit' => strcasecmp($unit, 'rp') === 0 ? 'Rp' : $unit, 'values' => [],
        ];
        $this->checkUniqueNames($definition['metrics']);
        $form = array_fill_keys(array_keys(self::LABELS), '');
        foreach (array_keys($definition['metrics']) as $i) {
            $form['v'.$i] = '';
        }
        $draft = ['definition'=>$definition,'year'=>(int)$v['year'],'form'=>$form];
        $created = DB::table('strategic_releases')->insertOrIgnore([
            'revision' => random_int(100000, 1000000000),
            'slug'=>$slug,'draft'=>json_encode($draft,JSON_THROW_ON_ERROR),
            'updated_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now(),
        ]);
        if (! $created) {
            throw ValidationException::withMessages(['newTopic.title'=>'Nama sudah digunakan.']);
        }
        $this->choose($slug);
    }

    public function choose(string $topic, bool $next = false): void
    {
        abort_unless(static::canAccess(), 403);
        $this->mode = 'edit';
        $this->reset('definition', 'metricName', 'metricUnit');
        $this->resetValidation();
        $row = DB::table('strategic_releases')->where('slug', $topic)->whereNull('deleted_at')->firstOrFail();
        $this->topic = $topic;
        $this->revision = $row->revision;
        $this->draft = $row->draft !== null;
        $saved = $this->draft ? json_decode($row->draft, true, 512, JSON_THROW_ON_ERROR) : [];
        $item = $saved['definition'] ?? app(StrategicIndicators::class)->raw()[$topic] ?? abort(404);
        $this->definition = $item;
        $this->year = (int) array_key_last($item['metrics'][0]['values']);
        if ($this->draft) {

            $this->year = $saved['year'];
            $this->form = $saved['form'];
            $this->formatValues();
            return;
        }
        $this->year += (int) $next;
        $this->form = [];
        foreach (self::LABELS as $key => $label) {
            $value = str_starts_with($key, 'story') ? $item['stories'][(int) substr($key, -1)] : ($item[$key] ?? '');
            $this->form[$key] = $next && $key !== 'source' ? '' : $value;
        }
        foreach ($item['metrics'] as $i => $metric) {
            $this->form['v'.$i] = $metric['values'][$this->year] ?? '';
        }
        $this->formatValues();
    }

    private function formatValues(): void
    {
        foreach ($this->definition['metrics'] as $i => $metric) {
            $key = 'v'.$i;
            $this->form[$key] = str_replace('.', ',', (string) ($this->form[$key] ?? ''));
        }
    }

    public function discardDraft(): void
    {
        abort_unless(static::canAccess(), 403);
        if (! in_array($this->topic, StrategicIndicators::SLUGS, true)) {
            $removed = DB::table('strategic_releases')->where('slug', $this->topic)->whereNull('deleted_at')
                ->whereNull('published')->whereNotNull('draft')->where('revision',$this->revision)->delete();
            if ($removed) {
                $this->listing();
                return;
            }
        }
        $changed = DB::table('strategic_releases')->where('slug', $this->topic)->whereNull('deleted_at')
            ->where('revision', $this->revision)->whereNotNull('draft')
            ->update(['draft' => null, 'revision' => $this->revision + 1,
                'updated_by' => auth()->id(), 'updated_at' => now()]);
        if (! $changed) {
            throw ValidationException::withMessages(['revision' => 'Muat ulang untuk melihat perubahan terbaru.']);
        }
        $this->choose($this->topic);
    }

    public function save(bool $publish = false): void
    {
        abort_unless(static::canAccess() && (! $publish || auth()->user()->can('content.publish')), 403);
        abort_unless($this->mode === 'edit' && $this->definition, 403);
        $this->checkPendingMetric();
        $item = $this->definition;
        $row = DB::table('strategic_releases')->where('slug',$this->topic)->whereNull('deleted_at')->firstOrFail();
        $old = json_decode($row->draft ?? '{}',true);
        $savedDoc = $old['form']['document'] ?? ($item['document'] ?? '');
        $required = $publish ? 'required' : 'nullable';
        $rules = $labels = [];
        foreach (self::LABELS as $key => $label) {
            $labels[$key] = $label;
            $rules[$key] = [$key === 'note' ? 'nullable' : $required, 'string', 'max:4000'];
        }
        if (! $savedDoc || ($this->form['document'] ?? '') !== $savedDoc) {
            $rules['document'][] = 'url:https';
        }
        foreach ($item['metrics'] as $i => $metric) {
            $key = 'v'.$i;
            $labels[$key] = $metric['name'];
            $value = $this->form[$key] ?? '';
            if (is_string($value)) {
                $this->form[$key] = str_replace(',', '.', trim($value));
            }
            $rules[$key] = [$required, 'numeric', in_array($this->topic, StrategicIndicators::SLUGS, true) ? 'min:0' : 'min:-999999999999',
                $metric['unit'] === 'Rp' ? 'integer' : 'decimal:0,2',
                $metric['unit'] === '%' || ($this->topic === 'ipm' && $i === 0) ? 'max:100' : 'max:999999999999'];
        }
        $values = Validator::make($this->form, $rules, [], $labels)->validate();
        $data = ['draft' => null, 'updated_by' => auth()->id(), 'updated_at' => now(), 'revision' => $this->revision + 1];
        if ($publish) {
            foreach (self::LABELS as $key => $label) {
                if (str_starts_with($key, 'story')) {
                    $item['stories'][(int) substr($key, -1)] = $values[$key];
                } else {
                    $item[$key] = $values[$key] ?? null;
                }
            }
            foreach ($item['metrics'] as $i => $metric) {
                $item['metrics'][$i]['values'][$this->year] = $values['v'.$i] + 0;
            }
            $data['published'] = json_encode($item, JSON_THROW_ON_ERROR);
        } else {
            $data['draft'] = json_encode(['year' => $this->year, 'form' => $values, 'definition' => $item], JSON_THROW_ON_ERROR);
        }
        $changed = DB::table('strategic_releases')->where('slug', $this->topic)->whereNull('deleted_at')
            ->where('revision', $this->revision)->update($data);
        if (! $changed) {
            throw ValidationException::withMessages(['revision' => 'Data telah berubah. Muat ulang sebelum menyimpan.']);
        }
        $this->choose($this->topic);
        Notification::make()->title($publish ? 'Rilis diterbitkan' : 'Draf tersimpan')->success()->send();
    }
}
