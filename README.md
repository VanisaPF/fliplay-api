# FlipPlay

## Deskripsi Project
FlipPlay adalah aplikasi katalog anime, drama, manga, dan light novel. Siapa pun dapat melihat katalog, `user` dapat meminjam dan mengembalikan media, dan `creator` dapat mengelola kontennya sendiri beserta cover lewat Creator Studio. Akun yang sudah login juga dapat melakukan Daily Check-In dan melihat streak.

## Teknologi yang Digunakan
- Laravel 12 (REST API), PHP 8.4.1 atau lebih baru
- MySQL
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
4. Nyalakan MySQL (misalnya lewat XAMPP), buat database `fliplay`, lalu sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env`.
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
1. Alamat API hanya diatur di `frontend/config.js` (contoh: `frontend/config.js.example`).
2. Buka folder `frontend` di VS Code, klik kanan `index.html`, pilih **Open with Live Server** (`http://127.0.0.1:5500`).
3. Alternatif tanpa Live Server:
   ```bash
   cd frontend
   py -m http.server 5500
   ```
   Lalu buka `http://localhost:5500/index.html`. Di macOS/Linux ganti `py` dengan `python3`.

Origin frontend harus terdaftar di `CORS_ALLOWED_ORIGINS` pada `.env`. Setelah mengubahnya, jalankan `php artisan config:clear` lalu restart server.

## Halaman Frontend
| Halaman | Akses | Isi |
|---|---|---|
| `index.html` | Semua | Katalog (tombol Pinjam untuk `user`), Daily Check-In untuk akun yang login |
| `register.html` | Semua | Registrasi |
| `login.html` | Semua | Login |
| `loans.html` | `user` | Pinjaman Saya |
| `studio.html` | `creator` | Creator Studio |

Tanpa login atau dengan role yang salah, `loans.html` dan `studio.html` dialihkan ke `login.html`.

## Daily Check-In & Streak
- Hanya untuk akun yang sudah login. User diambil dari token, bukan dari body atau URL.
- Satu kali per hari kalender. Tanggal ditentukan backend (zona waktu Asia/Jakarta).
- Check-in kedua di hari yang sama ditolak dengan status `409`.
- Streak:
  - Sudah check-in hari ini: dihitung mundur dari hari ini.
  - Belum hari ini tetapi kemarin sudah: streak yang berakhir kemarin.
  - Keduanya belum: `0`.

Respons berhasil (`201`):
```json
{ "message": "Check-in berhasil.", "checked_in_today": true, "streak": 1 }
```
Respons duplikat (`409`):
```json
{ "message": "Kamu sudah check-in hari ini." }
```

Jika project sudah pernah diinstal sebelum fitur ini ada, jalankan `php artisan migrate`.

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
| `frontend/` | Halaman HTML, `styles.css`, `config.js` |
| `frontend/js/` | Logika per halaman; `api.js` dan `ui.js` dipakai bersama |
| `docs/` | Dokumentasi endpoint |
| `postman/` | Postman Collection dan file uji upload |
| `tests/` | Pengujian backend |

## Dokumentasi Endpoint API
Versi lengkap ada di `docs/API_ENDPOINTS.md`.

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/api/register` | Tidak | Semua | Registrasi akun (`user` atau `creator`) |
| POST | `/api/login` | Tidak | Semua | Login, mengembalikan token JWT |
| GET | `/api/media` | Tidak | Semua | Katalog (`search`, `type`, `page`) |
| GET | `/api/media/{id}` | Tidak | Semua | Detail media |
| GET | `/api/me` | Ya (Bearer) | user, creator | Profil akun aktif |
| POST | `/api/logout` | Ya (Bearer) | user, creator | Mengakhiri sesi |
| POST | `/api/refresh` | Ya (Bearer) | user, creator | Menerbitkan token baru |
| GET | `/api/users` | Ya (Bearer) | user, creator | Daftar pengguna |
| GET | `/api/users/{id}` | Ya (Bearer) | user, creator | Detail pengguna |
| GET | `/api/users/{id}/collection` | Ya (Bearer) | Pemilik koleksi | Lihat koleksi |
| POST | `/api/users/{id}/collection` | Ya (Bearer) | Pemilik koleksi | Tambah ke koleksi |
| DELETE | `/api/users/{id}/collection/{media}` | Ya (Bearer) | Pemilik koleksi | Hapus dari koleksi |
| POST | `/api/check-ins` | Ya (Bearer) | user, creator | Check-in harian |
| GET | `/api/check-ins/status` | Ya (Bearer) | user, creator | Status hari ini dan streak |
| GET | `/api/loans` | Ya (Bearer) | user | Daftar pinjaman aktif |
| POST | `/api/media/{id}/borrow` | Ya (Bearer) | user | Pinjam media |
| POST | `/api/loans/{id}/return` | Ya (Bearer) | user (peminjam) | Kembalikan media |
| GET | `/api/studio/media` | Ya (Bearer) | creator | Daftar konten sendiri |
| POST | `/api/studio/media` | Ya (Bearer) | creator | Tambah konten dan cover |
| GET | `/api/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Detail konten sendiri |
| PUT, PATCH | `/api/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Ubah konten |
| DELETE | `/api/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Hapus konten |

## Postman Collection
Impor `postman/FlipPlay-Modul5.postman_collection.json` ke Postman. Collection ini juga berisi request peminjaman Modul 6.

## Pengujian Backend
```bash
php artisan test
```

## Catatan Keamanan
Token disimpan di `localStorage` sesuai materi modul, sehingga rentan jika ada celah XSS. Menu yang disembunyikan di frontend bukan pengaman. Role dan kepemilikan tetap diperiksa di backend.