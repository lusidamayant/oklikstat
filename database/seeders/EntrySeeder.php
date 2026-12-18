<?php

namespace Database\Seeders;

use App\Models\Entry;
use App\Models\Revision;
use App\Support\AssistantStates;
use App\Support\SettingsStates;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EntrySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $bps = 'https://blitarkab.bps.go.id/id';
            $tables = $bps.'/statistics-table';
            $this->add('settings', 'kontak', 'BPS Kabupaten Blitar', [
                'email' => 'bps3505@bps.go.id', 'phone' => '6285259173487',
                'body' => 'Jl. Manukwari Kelurahan Satrean Kecamatan Kanigoro Kabupaten Blitar - Jawa Timur',
                'social' => ['Facebook' => 'https://www.facebook.com/bps.kabblitar/', 'Instagram' => 'https://www.instagram.com/bpsblitarkab_official', 'TikTok' => 'https://www.tiktok.com/@bpsblitarkab'],
            ]);
            foreach ([
                'beranda' => ['Selamat Datang di OklikStat!', "One Klik Statistik (OklikStat) adalah web yang dibuat agar pengguna data mendapatkan layanan data\ndengan mudah dan cepat dari BPS Kabupaten Blitar\nTenang! Sekarang ada One Klik Statistik\nBingung Nyarinya, Tinggal Klik Solusinya"],
                'statistik' => ['Direktori statistik', 'Telusuri topik, publikasi, dan layanan dalam direktori OklikStat.'],
                'publikasi' => ['Publikasi dan berita resmi', 'Baca publikasi dan ringkasan hasil kegiatan statistik.'],
                'layanan' => ['Info Apa Yang Anda Cari', 'Temukan layanan yang sesuai dengan kebutuhan Anda.'],
                'tentang' => ['Tentang OklikStat', 'One Klik Statistik membantu masyarakat mengakses data dan layanan BPS Kabupaten Blitar.'],
                'faq' => ['Pertanyaan umum', 'Panduan menemukan data dan menghubungi petugas.'],
            ] as $slug => [$title,$body]) {
                $this->add('page', $slug, $title, compact('body') + ($slug === 'beranda' ? ['aliases' => 'Penduduk, Inflasi, Kemiskinan'] : []));
            }
            $cards = json_decode(file_get_contents(__DIR__.'/directory.json'), true, flags: JSON_THROW_ON_ERROR);
            $aliases = ['inflasi' => 'harga, ihk', 'pariwisata' => 'hotel', 'pendidikan' => 'sekolah', 'tenaga-kerja' => 'ketenagakerjaan', 'transportasi' => 'kendaraan', 'konsumsi' => 'belanja'];
            foreach ($cards as $code => $card) {
                $kind = match ($code) {
                    'katalog' => 'publikasi', 'brs' => 'rilis',
                    default => isset($aliases[$code]) ? 'topik' : 'layanan',
                };
                $this->add($kind, $code, $card['title'], $card + ['aliases' => $aliases[$code] ?? '']);
            }
            foreach (['geografi' => 'Statistik Geografis', 'kependudukan' => 'Kependudukan', 'kemiskinan' => 'Kemiskinan', 'ipm' => 'Komponen IPM'] as $slug => $title) {
                $this->add('topik', $slug, $title, ['body' => 'Cari “'.$title.'” di daftar tabel BPS Kabupaten Blitar.', 'url' => $tables, 'aliases' => $slug === 'kependudukan' ? 'penduduk, populasi' : '']);
            }
            foreach (['pst' => 'Pelayanan Statistik Terpadu', 'standar' => 'Standar Pelayanan', 'maklumat' => 'Maklumat Pelayanan', 'kompensasi' => 'Kompensasi Pelayanan'] as $slug => $title) {
                $this->add('pst', $slug, $title, [], false);
            }
            $this->add('faq', 'cara-cari', 'Bagaimana cara mencari data?', ['body' => 'Masukkan kata kunci seperti penduduk, lalu pilih Cari. Gunakan filter untuk mempersempit hasil.']);
            $this->add('faq', 'cara-bantu', 'Bagaimana cara meminta bantuan?', ['body' => 'Pilih Asisten PST atau Chat Admin untuk mendapatkan bantuan dari BPS Kabupaten Blitar.']);
            $messages = json_decode(file_get_contents(__DIR__.'/assistant.json'), true, flags: JSON_THROW_ON_ERROR);
            $codes = ['menu' => 'menu', 'A' => 'data', 'B' => 'buku', 'C' => 'rekomendasi', 'D' => 'konsultasi', 'E' => 'pengaduan'];
            foreach ($messages as $key => $body) {
                $choices = [];
                if ($key === 'menu') {
                    $choices = array_values(array_slice($codes, 1));
                } elseif ($key === 'A' || preg_match('/^A[1-5]$/', $key)) {
                    preg_match_all('/^(\d+)\./m', $body, $numbers);
                    foreach ($numbers[1] as $number) {
                        $choices[] = 'pst-'.strtolower($key).($key === 'A' ? '' : '-').$number;
                    }
                }
                $slug = $codes[$key] ?? 'pst-'.strtolower($key);
                $this->add('assistant', $slug, explode("\n", $body)[0], compact('body', 'choices'));
            }
            // Resolve ordered choices only after all target entries exist.
            AssistantStates::backfill();
            SettingsStates::backfill();
        });
    }

    private function add(string $kind, string $slug, string $title, array $data, bool $publish = true): void
    {
        $entry = Entry::firstOrNew(['slug' => $slug]);
        $draft = ['title' => $title] + $data;
        if ($entry->exists && ($entry->version > 0 || $entry->draft == $draft)) {
            return;
        }
        if (! $entry->exists) {
            if ($kind === 'faq' || ($kind === 'page' && ! in_array($slug, ['beranda', 'layanan'], true))) {
                $entry->archived_at = now();
            }
            if ($kind === 'topik' && in_array($slug, ['geografi', 'kependudukan', 'kemiskinan', 'ipm'], true)) {
                $entry->default_on_homepage = false;
            }
        }
        $entry->kind = $kind;
        $entry->draft = $draft;
        $entry->published = $publish ? $entry->draft : null;
        $entry->required = true;
        $entry->save();
        Revision::record($entry, $publish ? 'import' : 'draft', null);
    }
}
