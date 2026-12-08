# Goal: Sentralisasi Database & Fitur Simpan Data Micro Spring

Menggabungkan struktur database untuk ketiga aplikasi (Smart Plate, Micro Spring, dan 1Village1Park) ke dalam satu database bernama `biotrop_ai`. Selain itu, menambahkan fitur untuk menyimpan hasil analisis satelit dari kalkulator MSHI langsung ke dalam database.

## Proposed Changes

### 1. Pembaruan Database & Koneksi

#### [MODIFY] [database.sql](file:///c:/xampp/htdocs/BEIP/database.sql)
- Mengubah nama database dari `db_smartplate` menjadi `biotrop_ai`.
- Menambahkan tabel `tb_microspring` dengan kolom: id, nama, lokasi, debit, mshi, status, lat, lng.
- Menambahkan tabel `tb_1village1park` (persiapan) dengan kolom relevan.
- Menambahkan data awal (seeding) untuk `tb_microspring` (sebagai pengganti data dummy di PHP).

#### [MODIFY] [koneksi.php](file:///c:/xampp/htdocs/BEIP/koneksi.php)
- Mengubah `$db = "db_smartplate";` menjadi `$db = "biotrop_ai";`.

### 2. Backend & Frontend Micro Spring

#### [MODIFY] [MicroSpring.php](file:///c:/xampp/htdocs/BEIP/MicroSpring.php)
- **Backend (Atas):** Menghapus data *dummy* `$springs` dan menggantinya dengan query MySQL `SELECT * FROM tb_microspring` menggunakan `koneksi.php`.
- **Backend (POST Handler):** Menambahkan logika penangkap data POST di bagian atas file untuk menyimpan data baru ke `tb_microspring`.
- **Frontend (UI):** Di bawah kalkulator MSHI, menambahkan form kecil (Nama Mata Air & Lokasi) beserta tombol **"💾 Simpan Hasil ke Database"**.

#### [MODIFY] [microspring.js](file:///c:/xampp/htdocs/BEIP/assets/js/microspring.js)
- Menambahkan fungsi `saveToDatabase()` yang akan dipicu saat tombol Simpan diklik.
- Fungsi ini akan mengumpulkan nilai MSHI, Status, Debit, Latitude, Longitude, Nama, dan Lokasi, lalu mengirimkannya ke server (PHP) untuk disimpan.
- Jika berhasil, akan memunculkan *alert* sukses dan me-*refresh* halaman agar tabel data ter-update.

## Verification Plan
1. Pengguna harus mengimpor ulang `database.sql` ke dalam phpMyAdmin.
2. Buka `MicroSpring.php`, data di tabel harus berasal dari database, bukan lagi dummy.
3. Buka halaman AI Analysis, lakukan perhitungan MSHI, isi Nama dan Lokasi, lalu klik Simpan.
4. Cek apakah mata air baru tersebut muncul di tabel *Database Micro Springs* dan tergambar di *WebGIS Map*.
