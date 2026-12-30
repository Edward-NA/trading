# Sistem Informasi Data Perdagangan Internasional (prototipe)

Technical test Fullstack Developer. Laravel + MySQL + Bootstrap.

## Status
- Selesai: database, login dan role, input, revisi, verifikasi, daftar data (cari, filter, sort, pagination)
- Belum diuji: alur penolakan
- Belum dibuat: upload CSV/Excel, query SQL (1B), REST API, dashboard, fitur AI

## Menjalankan
Kebutuhan: PHP 8.4.1+, Composer, MySQL/MariaDB.

```bash
composer install
copy .env.example .env
php artisan key:generate
```
Buat database `trading`, lalu di `.env` isi `DB_CONNECTION=mysql`, `DB_DATABASE=trading`, serta username dan password MySQL.

```bash
php artisan migrate:fresh --seed
php artisan serve
```
Buka http://127.0.0.1:8000

Akun uji (hanya untuk lokal): `operator@example.test`, `verifikator@example.test`, `viewer@example.test`.
Password ada di `database/seeders/DatabaseSeeder.php`.

## Database dan contoh data
- Schema: `database/migrations`
- Data awal dari soal: `database/seeders/DatabaseSeeder.php`

## Dokumentasi API
Belum tersedia (REST API belum dibuat).

## Penggunaan AI
Kode ditulis dengan bantuan Claude, dipasang dan diuji oleh peserta.
