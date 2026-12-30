# FlipPlay

## Deskripsi Project
FlipPlay adalah aplikasi katalog anime, drama, manga, dan light novel. Siapa pun dapat melihat katalog, `user` dapat meminjam dan mengembalikan media, dan `creator` dapat mengelola kontennya sendiri beserta cover lewat Creator Studio.

## Teknologi yang Digunakan
- Laravel 12 (REST API), PHP 8.4.1 atau lebih baru
- SQLite (bawaan `.env.example`) atau MySQL
- JWT (`tymon/jwt-auth`), role `user` dan `creator`
- HTML, CSS, JavaScript murni, Fetch API, dan `FormData`

## Instalasi
1. Clone repository:
   ```bash
   git clone https://github.com/VanisaPF/fliplay-api.git
   cd fliplay-api
   ```
2. Install dependency:
   ```bash
   composer install
   ```
3. Salin file environment (Windows PowerShell: `Copy-Item .env.example .env`):
   ```bash
   cp .env.example .env
   ```
4. Jika memakai MySQL, buat database `fliplay`, lalu ubah `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=fliplay
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Siapkan key, database, dan storage:
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   php artisan migrate --seed
   php artisan storage:link
   ```

## Menjalankan Project

### Backend
```bash
php artisan serve --host 127.0.0.1 --port 8000
```
API tersedia di `http://127.0.0.1:8000/api`.

### Frontend
1. Base URL API diatur di `frontend/config.js` (contoh: `frontend/config.js.example`):
   ```js
   window.FLIPPLAY_API_BASE_URL = 'http://127.0.0.1:8000/api';
   ```
2. Buka terminal kedua, lalu jalankan:
   ```bash
   cd frontend
   python -m http.server 5173
   ```
3. Buka `http://127.0.0.1:5173`.

Origin frontend harus terdaftar di `.env` backend:
```env
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
```
Setelah mengubah `.env`, jalankan `php artisan config:clear`.

## Akun Demo
Dibuat oleh `php artisan migrate --seed`. Hanya untuk demo lokal.

| Role | Email | Password |
|---|---|---|
| user | `alif@example.com` | `password` |
| creator | `creator@example.com` | `password` |

## Struktur Folder
| Folder | Isi |
|---|---|
| `app/` | Controller, Request, Resource, Model, Policy, Middleware |
| `config/` | Konfigurasi, termasuk CORS |
| `database/` | Migration, factory, dan seeder |
| `routes/` | Daftar route (`api.php`) |
| `frontend/` | Halaman HTML, CSS, dan JavaScript |
| `docs/` | Dokumentasi endpoint |
| `postman/` | Postman Collection dan file uji upload |
| `tests/` | Pengujian backend |

## Dokumentasi Endpoint API
Base URL: `http://127.0.0.1:8000/api`. Endpoint dengan Auth "Ya" memerlukan header `Authorization: Bearer <token>`.

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/register` | Tidak | Semua | Registrasi akun |
| POST | `/login` | Tidak | Semua | Login dan menerima token JWT |
| GET | `/media` | Tidak | Semua | Katalog (search, type, pagination) |
| GET | `/media/{id}` | Tidak | Semua | Detail media |
| GET | `/me` | Ya | user, creator | Profil akun aktif |
| POST | `/logout` | Ya | user, creator | Mengakhiri sesi |
| POST | `/refresh` | Ya | user, creator | Menukar token baru |
| GET | `/users` | Ya | user, creator | Daftar pengguna |
| GET | `/users/{id}` | Ya | user, creator | Detail pengguna |
| GET | `/users/{id}/collection` | Ya | Pemilik | Lihat koleksi |
| POST | `/users/{id}/collection` | Ya | Pemilik | Tambah ke koleksi |
| DELETE | `/users/{id}/collection/{media}` | Ya | Pemilik | Hapus dari koleksi |
| GET | `/loans` | Ya | user | Daftar pinjaman aktif |
| POST | `/media/{id}/borrow` | Ya | user | Pinjam media |
| POST | `/loans/{id}/return` | Ya | user (pemilik) | Kembalikan media |
| GET | `/studio/media` | Ya | creator | Daftar konten sendiri |
| POST | `/studio/media` | Ya | creator | Tambah konten dan cover |
| GET | `/studio/media/{id}` | Ya | creator (pemilik) | Detail konten sendiri |
| PUT, PATCH | `/studio/media/{id}` | Ya | creator (pemilik) | Ubah konten |
| DELETE | `/studio/media/{id}` | Ya | creator (pemilik) | Hapus konten |

Untuk mengganti cover, kirim `POST /studio/media/{id}` sebagai `multipart/form-data` dengan field `_method=PATCH`.

## Postman Collection
Impor `postman/FlipPlay-Modul5.postman_collection.json` ke Postman. Collection ini juga berisi request peminjaman Modul 6.

## Pengujian Backend
```bash
php artisan test
```

## Catatan Keamanan
Token disimpan di `localStorage` sesuai materi modul, sehingga rentan jika ada celah XSS. Menu yang disembunyikan di frontend bukan pengaman. Role dan kepemilikan tetap diperiksa di backend.
