# FlipPlay REST API — Endpoint Modul 5

Base URL lokal: `http://127.0.0.1:8000/api`

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/register` | Tidak | Semua | Registrasi akun; role `user` atau `creator` |
| POST | `/login` | Tidak | Semua | Login dan menerima JWT |
| GET | `/media` | Tidak | Semua | Katalog publik (search, type, pagination) |
| GET | `/media/{id}` | Tidak | Semua | Detail media publik |
| GET | `/me` | Bearer JWT | User/Creator | Profil akun aktif |
| POST | `/logout` | Bearer JWT | User/Creator | Blacklist token aktif |
| POST | `/refresh` | Bearer JWT | User/Creator | Menerbitkan token baru |
| GET | `/users` | Bearer JWT | User/Creator | Daftar pengguna (endpoint protected) |
| GET | `/users/{id}` | Bearer JWT | User/Creator | Detail pengguna |
| GET | `/users/{id}/collection` | Bearer JWT | Pemilik koleksi | Lihat koleksi pribadi |
| POST | `/users/{id}/collection` | Bearer JWT | Pemilik koleksi | Tambah media ke koleksi |
| DELETE | `/users/{id}/collection/{media}` | Bearer JWT | Pemilik koleksi | Hapus media dari koleksi |
| GET | `/studio/media` | Bearer JWT | Creator | Daftar konten milik creator |
| POST | `/studio/media` | Bearer JWT | Creator | Tambah konten; JSON atau multipart cover |
| GET | `/studio/media/{id}` | Bearer JWT | Creator pemilik | Detail konten milik sendiri |
| PATCH | `/studio/media/{id}` | Bearer JWT | Creator pemilik | Update konten tanpa file |
| PUT | `/studio/media/{id}` | Bearer JWT | Creator pemilik | Update konten |
| POST | `/studio/media/{id}` dengan `_method=PATCH` | Bearer JWT | Creator pemilik | Update multipart / cover |
| DELETE | `/studio/media/{id}` | Bearer JWT | Creator pemilik | Hapus konten |

## Payload ringkas
- Register: `{ "name": "Nama", "email": "nama@example.com", "password": "password-min-8", "role": "user|creator" }`
- Login: `{ "email": "nama@example.com", "password": "password" }`
- Login response berisi `user`, `token`, `token_type`, dan `expires_in`.
- Creator media: `title`, `type`, `genre`, `release_year`; opsional `rating`, `creator`, `episodes`, `chapters`, `synopsis`, `is_available`, dan `cover`.
- Upload file menggunakan `multipart/form-data`, nama field file `cover`. Update cover menggunakan POST dengan field `_method=PATCH`.
- Resource media menampilkan `cover_url`; frontend memakai URL ini untuk gambar.
- Validasi gagal: HTTP 422 dengan objek `errors` per field. Token invalid/expired: 401. Role/ownership tidak sesuai: 403.

Untuk request protected, header `Authorization: Bearer <JWT>` diperlukan.


## Peminjaman media (Modul 6)

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| GET | `/loans` | Bearer JWT | user | Daftar pinjaman aktif milik akun yang login |
| POST | `/media/{id}/borrow` | Bearer JWT | user | Pinjam media yang tersedia; respons 409 jika sudah dipinjam |
| POST | `/loans/{id}/return` | Bearer JWT | user pemilik pinjaman | Mengembalikan media; akun lain mendapat 403 |

Peminjaman disimpan pada tabel `media_loans`. Saat dipinjam, `media.is_available` menjadi `false`; saat dikembalikan, catatan pinjaman diberi `returned_at` dan ketersediaan menjadi `true`. Jalankan `php artisan migrate` setelah mengambil versi ini.
