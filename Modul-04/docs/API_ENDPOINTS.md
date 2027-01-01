# Dokumentasi Endpoint FlipPlay

Base URL lokal: `http://127.0.0.1:8000`. Endpoint dengan Auth "Ya" memerlukan header `Authorization: Bearer <token>`.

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
| GET | `/api/loans` | Ya (Bearer) | user | Daftar pinjaman aktif |
| POST | `/api/media/{id}/borrow` | Ya (Bearer) | user | Pinjam media |
| POST | `/api/loans/{id}/return` | Ya (Bearer) | user (peminjam) | Kembalikan media |
| GET | `/api/studio/media` | Ya (Bearer) | creator | Daftar konten sendiri |
| POST | `/api/studio/media` | Ya (Bearer) | creator | Tambah konten dan cover |
| GET | `/api/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Detail konten sendiri |
| PUT, PATCH | `/api/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Ubah konten |
| DELETE | `/api/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Hapus konten |

## Catatan
- Ganti cover: `POST /api/studio/media/{id}` (`multipart/form-data`) dengan field `_method=PATCH`. Nama field file: `cover`.
- Status: `401` token tidak ada atau tidak valid, `403` role atau pemilik tidak sesuai, `409` media tidak tersedia, `422` validasi gagal.
