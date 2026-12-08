# Rencana Implementasi: Integrasi Model 3 Pilar Ekologis BIOTROP

Rencana ini bertujuan untuk merombak aplikasi `1Village1Park` agar sejalan 100% dengan kerangka ilmiah pada infografis SEAMEO BIOTROP. Fokus utama adalah mengubah analisis tunggal (REI) menjadi **3 Pilar Utama**: Kualitas Biodiversitas, Kualitas Lingkungan (LST), dan Potensi Serapan Karbon.

## Proposed Changes

Kita akan memperbarui dua komponen utama: Backend (Python) dan Frontend (PHP/JS).

### 1. Pengembangan Backend Python API

#### [MODIFY] `gee_api.py`
Fungsi analisis GEE (`/api/analyze-village`) akan diperluas secara signifikan:
- **Pilar 1: Biodiversitas**
  - Menambahkan rumus **MSAVI** (Modified Soil Adjusted Vegetation Index) untuk akurasi vegetasi rendah.
  - Menambahkan rumus **NBR** (Normalized Burn Ratio / Habitat Quality).
- **Pilar 2: Kualitas Lingkungan (LST)**
  - Suhu (LST) akan dikategorikan ke dalam 5 kelas (Sangat Sejuk hingga Sangat Panas) sesuai pedoman di infografis.
- **Pilar 3: Potensi Serapan Karbon**
  - Mengkalkulasi **LAI** (Leaf Area Index) secara empiris dari EVI.
  - Mengkalkulasi **AGB** (Above Ground Biomass) dalam ton/hektar (t/ha).
  - Menghitung **Potensi Serapan Karbon** menggunakan rumus infografis: `Biomassa (t/ha) x 0.47 x Faktor Ekspansi`.
- **Image Generation**
  - API tidak hanya menghasilkan 1 peta (NDVI), tetapi akan mengembalikan 3 tautan gambar peta (*map_urls*): Peta Biodiversitas, Peta Suhu (LST), dan Peta Karbon.

### 2. Perombakan Antarmuka Pengguna (UI/UX)

#### [MODIFY] `1Village1Park.php`
- Menghapus bagian lama ("Remote Sensing Ecological Indices") dan menggantinya dengan struktur **3 Kartu Pilar Utama**:
  1. Kualitas Biodiversitas (Nilai NDVI, MSAVI, NBR).
  2. Kualitas Lingkungan / LST (Nilai Suhu & Kategori).
  3. Serapan Karbon (Nilai LAI, Biomassa, dan Karbon (tC/ha)).
- Menambahkan **Toggle/Tombol** pada Peta Leaflet agar pengguna bisa mengganti tampilan *Heatmap* (Contoh: Menekan "Peta Karbon" akan mengubah gambar peta menjadi area serapan karbon).

#### [MODIFY] `assets/js/1Village1Park.js`
- Memperbarui fungsi `simulateRaster()` untuk memproses JSON baru dari Python.
- Mengatur logika *Layer Control* di Leaflet untuk menangani 3 gambar *overlay* yang berbeda dan menggantinya sesuai pilihan pengguna.

## Open Questions

> [!NOTE]
> **Klarifikasi Ilmiah**
> Untuk menghitung **Biomassa (AGB)** dari satelit, biasanya digunakan pemodelan alometrik yang bergantung pada jenis hutan/tanaman (misalnya AGB = fungsi dari LAI atau NDVI). Karena ini masih bersifat *prototype*, apakah Anda setuju jika saya menggunakan **rumus empiris standar** (pendekatan umum untuk area tropis) untuk menghitung Biomassa dari LAI/NDVI?

## Verification Plan
1. Skrip Python akan diperbarui dan server di-*restart*.
2. Membuka `1Village1Park.php` dan menjalankan analisis.
3. Memastikan layar terbagi menjadi 3 Pilar, angka karbon (tC/ha) muncul, dan pengguna bisa mengganti-ganti tampilan peta antara Biodiversitas, Suhu, dan Karbon.
