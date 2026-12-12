<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Konten contoh untuk development lokal. Jangan dijalankan di production.
 * Aman dijalankan berulang (upsert berdasarkan slug).
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Laravel', 'slug' => 'laravel', 'description' => 'Tutorial framework Laravel dari dasar hingga produksi.'],
            ['name' => 'Frontend', 'slug' => 'frontend', 'description' => 'Vue.js, Tailwind CSS, dan praktik antarmuka modern.'],
            ['name' => 'DevOps', 'slug' => 'devops', 'description' => 'Deployment, server, dan otomasi.'],
        ])->mapWithKeys(fn (array $c) => [
            $c['slug'] => Category::updateOrCreate(['slug' => $c['slug']], $c),
        ]);

        foreach (self::articles() as $a) {
            $slug = str($a['title'])->slug()->toString();

            Article::updateOrCreate(['slug' => $slug], [
                'category_id' => $categories[$a['category']]->id,
                'title' => $a['title'],
                'excerpt' => $a['excerpt'],
                'body' => $a['body'],
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => now()->subDays($a['days_ago']),
            ]);
        }

        foreach (self::products() as $p) {
            $slug = str($p['name'])->slug()->toString();

            Product::updateOrCreate(['slug' => $slug], $p + [
                'currency' => 'IDR',
                'status' => Product::STATUS_ACTIVE,
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function articles(): array
    {
        return [
            [
                'category' => 'laravel',
                'title' => 'Memulai Proyek Laravel 12 dengan Struktur yang Rapi',
                'excerpt' => 'Langkah awal menyiapkan proyek Laravel 12: environment, struktur folder, dan kebiasaan baik sejak hari pertama.',
                'body' => "Laravel 12 membawa struktur aplikasi yang ringkas. Artikel ini membahas cara menyiapkan proyek agar mudah dirawat.\n\n## Menyiapkan environment\n\nSalin `.env.example` menjadi `.env`, lalu jalankan `php artisan key:generate`. Simpan kredensial hanya di `.env` dan jangan pernah meng-commit file tersebut.\n\n## Memisahkan logika\n\nBiarkan controller tetap tipis. Validasi input dengan **Form Request**, dan pindahkan logika bisnis ke kelas service.\n\n## Menjalankan test\n\nGunakan `php artisan test` sebelum setiap commit agar regresi cepat ketahuan.",
                'days_ago' => 2,
            ],
            [
                'category' => 'laravel',
                'title' => 'Mencegah N+1 Query dengan Eager Loading',
                'excerpt' => 'Kenali masalah N+1 query pada Eloquent dan cara mengatasinya dengan with() serta preventLazyLoading.',
                'body' => "N+1 query terjadi ketika setiap item dalam daftar memicu query tambahan.\n\n## Contoh masalah\n\nMenampilkan 20 artikel beserta kategorinya tanpa eager loading menghasilkan 21 query.\n\n## Solusi\n\nGunakan `Article::with('category')->paginate(12)`. Aktifkan `Model::preventLazyLoading()` di lingkungan lokal agar masalah ini langsung terdeteksi.",
                'days_ago' => 5,
            ],
            [
                'category' => 'frontend',
                'title' => 'Tailwind CSS v4: Apa yang Berubah?',
                'excerpt' => 'Ringkasan perubahan penting Tailwind CSS v4, dari konfigurasi berbasis CSS hingga plugin Vite.',
                'body' => "Tailwind CSS v4 memindahkan konfigurasi ke dalam CSS melalui direktif `@theme`.\n\n## Integrasi Vite\n\nPlugin `@tailwindcss/vite` membuat build lebih cepat tanpa file konfigurasi JavaScript.\n\n## Migrasi\n\nPeriksa utilitas yang berganti nama dan pindahkan token desain ke `@theme`.",
                'days_ago' => 9,
            ],
            [
                'category' => 'frontend',
                'title' => 'Membuat Halaman yang Ramah SEO di Laravel',
                'excerpt' => 'Title, meta description, canonical, dan structured data: hal-hal dasar agar artikel mudah ditemukan mesin pencari.',
                'body' => "Konten yang dirender di server lebih mudah di-crawl mesin pencari.\n\n## Metadata wajib\n\nSetiap halaman membutuhkan `<title>` dan meta description yang unik, serta canonical URL.\n\n## Structured data\n\nGunakan JSON-LD yang sesuai jenis konten, misalnya `Article` untuk tutorial.",
                'days_ago' => 14,
            ],
            [
                'category' => 'devops',
                'title' => 'Checklist Deploy Laravel ke Production',
                'excerpt' => 'Daftar periksa sebelum deploy: cache konfigurasi, migrasi terkontrol, queue worker, dan rencana rollback.',
                'body' => "Deploy yang aman dimulai dari checklist yang jelas.\n\n1. Jalankan test dan build aset.\n2. Backup database sebelum migrasi.\n3. Jalankan `php artisan config:cache` dan `route:cache`.\n4. Restart queue worker.\n5. Siapkan langkah rollback.",
                'days_ago' => 21,
            ],
            [
                'category' => 'devops',
                'title' => 'Menjalankan Queue Worker dengan Andal',
                'excerpt' => 'Cara menjalankan queue worker Laravel agar tahan restart, retry, dan kegagalan job.',
                'body' => "Pekerjaan berat sebaiknya dipindah ke queue agar request tetap cepat.\n\n## Retry dan backoff\n\nAtur `tries` dan `backoff` pada job agar kegagalan sementara bisa dipulihkan.\n\n## Monitoring\n\nPantau job yang gagal melalui tabel `failed_jobs`.",
                'days_ago' => 30,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function products(): array
    {
        return [
            [
                'name' => 'Rakit Invoice',
                'tagline' => 'Aplikasi pembuatan invoice untuk UMKM dan freelancer.',
                'description' => "Buat, kirim, dan lacak invoice dalam hitungan menit.\n\n## Fitur\n\n- Template invoice yang bisa disesuaikan\n- Laporan pendapatan bulanan\n- Ekspor PDF",
                'price' => 149000,
                'version' => '1.2.0',
            ],
            [
                'name' => 'Rakit Kasir',
                'tagline' => 'Aplikasi kasir sederhana untuk toko dan kafe.',
                'description' => "Catat transaksi harian dengan cepat, bahkan tanpa koneksi internet.\n\n## Fitur\n\n- Manajemen stok\n- Laporan penjualan\n- Dukungan printer struk",
                'price' => 299000,
                'version' => '2.0.1',
            ],
            [
                'name' => 'Rakit Absensi',
                'tagline' => 'Absensi karyawan berbasis lokasi untuk tim kecil.',
                'description' => "Kelola kehadiran tim tanpa mesin absensi.\n\n## Fitur\n\n- Check-in berbasis lokasi\n- Rekap kehadiran\n- Ekspor ke spreadsheet",
                'price' => 199000,
                'version' => '1.0.0',
            ],
        ];
    }

    /**
     * Slug konten demo; dipakai `app:preflight` untuk memperingatkan bila masih ada di production.
     *
     * @return array{articles: list<string>, products: list<string>}
     */
    public static function demoSlugs(): array
    {
        return [
            'articles' => array_map(fn (array $a): string => str($a['title'])->slug()->toString(), self::articles()),
            'products' => array_map(fn (array $p): string => str($p['name'])->slug()->toString(), self::products()),
        ];
    }
}
