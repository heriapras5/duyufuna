# Zafar Group

Website layanan umroh & haji **Zafar Group** — dibangun dengan [Laravel 12](https://laravel.com) dan [Tailwind CSS 4](https://tailwindcss.com).

## Fitur

- Halaman publik: beranda, layanan, katalog, artikel, galeri, testimoni, FAQ, tentang
- Panel admin: manajemen layanan, kategori, artikel, banner, lead pelanggan, traffic, dan pengaturan situs
- SEO: meta dinamis, sitemap, Open Graph
- Export data (PDF/Excel), template pesan WhatsApp

## Kebutuhan

- PHP 8.2+
- Composer
- Node.js & npm
- MySQL

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan migrate --seed
php artisan serve
```

Sesuaikan kredensial database pada `.env` sebelum menjalankan migrasi.

## Perintah Berguna

```bash
composer run dev     # server + queue + log + vite
composer run test    # bersihkan cache config lalu jalankan test
npm run dev          # vite dev server
npm run build        # build asset produksi
```

## Struktur Tema

Warna brand didefinisikan di `resources/css/app.css` pada blok `@theme`:

| Token | Nilai | Kegunaan |
|---|---|---|
| `--color-primary` | `#F2B01E` | Emas utama |
| `--color-gold` | `#E0A81C` | Emas gelap |
| `--color-gold-light` | `#FFD45E` | Emas terang |
| `--color-dark-green` | `#1E1E1E` | Charcoal (heading/aksen) |
| `--color-masjid` | `#111111` | Hitam bagian gelap |

Skala `emerald-*` ikut dipetakan ke nuansa emas agar seluruh UI konsisten.

## Lisensi

Aplikasi ini bersifat privat untuk Zafar Group.
