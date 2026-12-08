# Dokumen Desain Model Food Biodiversity "Isi Piringku"
## Integrasi dengan Sistem AI Smart Plate (*From Plate to Planet*)

**Proyek:** BEIP / AI Smart Plate — SEAMEO BIOTROP  
**Dokumen:** Desain Model Konseptual, Komposisi Keragaman Pangan, Kategori Sumber Pangan, dan Pendekatan Edukasi  
**Referensi Implementasi:** `index.php`, `sync_combined.php`, `sync_gemini.php`, `database.sql`, `SmartPlate.html`

---

## 1. Pendahuluan & Konteks Sistem AI Smart Plate

Aplikasi **AI Smart Plate** (*From Plate to Planet*) yang telah dibangun pada proyek ini berfungsi untuk mengenali jenis makanan dari foto piring pengguna menggunakan mesin gabungan **Gemini AI** dan **Roboflow** (`sync_combined.php`, `sync_gemini.php`, `sync_roboflow.php`), lalu memetakannya ke basis data `tb_makanan` (`database.sql`) untuk menghasilkan:
1. **Ringkasan Piring & Skor Kesehatan** (`index.php`)
2. **Komposisi Nutrisi** (*Karbohidrat, Protein, Lemak, Serat*)
3. **Biodiversity Analysis** (*Species Diversity, Local Food Score, Genetic Diversity, Ecosystem Link*)
4. **Environmental Footprint** (*Air, Lahan, Karbon, Energi, Transportasi, Food Waste*)
5. **AI Recommendation** yang dinamis berdasarkan kondisi piring

Dokumen ini merancang **Model Food Biodiversity "Isi Piringku"** agar pedoman gizi seimbang **Isi Piringku** (Kementerian Kesehatan RI) terintegrasi secara utuh ke dalam arsitektur AI Smart Plate, baik dari sisi pemodelan data, perhitungan skor keragaman pangan, kategorisasi sumber pangan berbasis ekosistem, maupun strategi edukasi pengguna.

---

## 2. Desain Model Food Biodiversity "Isi Piringku"

### 2.1 Kerangka Konseptual (*From Plate to Planet*)
Model ini menggabungkan dua perspektif dalam satu analisis piring makan:
- **Perspektif Gizi Seimbang (Isi Piringku):** Menilai kelengkapan dan proporsi 4 kelompok pangan utama pada satu piring (Makanan Pokok, Lauk Pauk, Sayuran, dan Buah-buahan).
- **Perspektif Keanekaragaman Hayati & Ekologi (SEAMEO BIOTROP):** Menilai seberapa beragam spesies, keragaman genetik/varietas lokal, keterkaitan ekosistem asal pangan, serta dampaknya terhadap lingkungan.

### 2.2 Arsitektur Alur Data pada AI Smart Plate
Alur kerja model pada sistem AI Smart Plate mengikuti tahapan berikut:

1. **Input & Deteksi Visual (`index.php` + `sync_combined.php`):**
   - Pengguna mengunggah foto piring makan melalui antarmuka Smart Plate.
   - **Gemini Vision** mengidentifikasi nama makanan spesifik (Bahasa Indonesia), nama ilmiah Latin (`spesies`), estimasi makronutrien (`karbohidrat`, `protein`, `lemak`, `serat`), `skor_lokal` (0–100), `jejak_karbon`, `genetic_diversity` (0–100), `ecosystem_link` (1–6), dan `ecosystem_tags`.
   - **Roboflow** melengkapi deteksi dengan koordinat *bounding box* untuk visualisasi objek di atas gambar piring.
2. **Sinkronisasi & Pengayaan Basis Data (`tb_makanan`):**
   - Setiap makanan yang terdeteksi dicocokkan atau disimpan otomatis (*auto-insert*) ke tabel `tb_makanan`.
   - Untuk mendukung penuh model **Isi Piringku**, skema `tb_makanan` dirancang untuk diperluas dengan atribut:
     - `kelompok_isi_piringku`: `pokok`, `lauk_hewani`, `lauk_nabati`, `sayur`, `buah`, `pelengkap`
     - `status_lokal_musiman`: `lokal_endemik`, `lokal_adaptif`, `introduksi`, `impor`
     - `grup_warna_fitonutrien`: `hijau`, `merah_ungu`, `kuning_oranye`, `putih_cokelat`
3. **Mesin Evaluasi 3 Modul:**
   - **Modul 1 — Proporsi Isi Piringku:** Mengecek kehadiran 4 kuadran utama dan keseimbangan makronutrien.
   - **Modul 2 — Indeks Biodiversitas Pangan:** Menghitung *Species Diversity*, rata-rata *Local Food Score*, rata-rata *Genetic Diversity*, dan jumlah unik *Ecosystem Link*.
   - **Modul 3 — Environmental Footprint:** Mengevaluasi status dampak *Air, Lahan, Karbon, Energi, Transportasi,* dan *Food Waste*.
4. **Output & Rekomendasi Edukatif:**
   - Menghasilkan skor komposit piring (0–100), status kategori keragaman, serta daftar **AI Recommendation** yang kontekstual.

---

## 3. Komposisi Keragaman Pangan

### 3.1 Target Proporsi Visual "Isi Piringku" Berbasis Biodiversitas
Dalam satu piring makan sekali santap, model menetapkan acuan komposisi sebagai berikut:

| Kuadran Isi Piringku | Proporsi Visual Piring | Target Keragaman Pangan | Prinsip Food Biodiversity |
| :--- | :--- | :--- | :--- |
| **Makanan Pokok** | **1/3** dari 1/2 piring (~17% total piring) | ≥ 1–2 spesies/varietas (rotasi harian/mingguan) | Mengurangi ketergantungan tunggal pada beras putih; mendorong pangan pokok lokal beragam (jagung, singkong, ubi jalar, talas, sagu, beras merah/hitam). |
| **Lauk Pauk** | **1/6** dari 1/2 piring (~17% total, atau rasio 1:2 terhadap pokok) | ≥ 2 spesies (kombinasi nabati + hewani) | Memadukan protein nabati rendah karbon (tempe, tahu, kacang lokal) dengan protein hewani berkelanjutan (ikan air tawar/laut lokal, telur). |
| **Sayuran** | **1/3** dari 1/2 piring (~33% total piring) | ≥ 2–3 spesies berbeda warna | Memprioritaskan sayuran lokal/pekarangan (kangkung, bayam, kelor, genjer, wortel) untuk keragaman serat dan fitonutrien. |
| **Buah-buahan** | **1/6** dari 1/2 piring (~17% total piring) | ≥ 1–2 spesies lokal musiman | Mengutamakan buah lokal musiman (pisang, pepaya, jambu, mangga lokal) guna menekan jejak transportasi (*food miles*). |

### 3.2 Formulasi Skor Keragaman & Kesehatan Piring
Pada implementasi awal di `index.php`, skor dihitung dengan rumus:
`Skor = min(100, (avg_lokal * 0.5) + (total_spesies * 10))`

Untuk merepresentasikan **Food Biodiversity Isi Piringku** secara lebih akurat, model desain ini merumuskan **Skor Terpadu (`S_total`, skala 0–100)** dari 4 sub-indeks terbobot:

1. **Indeks Kelengkapan Isi Piringku (`S_piring` — Bobot 30%)**  
   `S_piring = (Jumlah kelompok Isi Piringku yang hadir / 4) * 100`  
   *(Mengukur apakah Pokok, Lauk, Sayur, dan Buah sudah hadir bersama dalam satu piring).*

2. **Indeks Keragaman Spesies & Genetik (`S_bio` — Bobot 30%)**  
   `S_bio = 0.5 * min(100, (N_spesies / 5) * 100) + 0.5 * avg_genetic`  
   *(Menggabungkan jumlah spesies unik terhadap target ideal ≥ 5 spesies per piring dengan rata-rata `genetic_diversity` pada `tb_makanan`).*

3. **Indeks Pangan Lokal & Ekosistem (`S_lokal` — Bobot 25%)**  
   `S_lokal = 0.6 * avg_lokal + 0.4 * min(100, (unique_eco / 3) * 100)`  
   *(Menggabungkan `skor_lokal` rata-rata dengan jumlah ekosistem unik `ecosystem_tags` terhadap target ≥ 3 ekosistem berbeda).*

4. **Indeks Keberlanjutan Lingkungan (`S_lingkungan` — Bobot 15%)**  
   Menilai efisiensi jejak karbon dan air berdasarkan atribut `jejak_karbon` (`Very Low` = 100, `Low` = 85, `Moderate` = 65, `Moderate-High` = 45, `High` = 25).

**Rumus Akhir:**  
`S_total = (0.30 * S_piring) + (0.30 * S_bio) + (0.25 * S_lokal) + (0.15 * S_lingkungan)`

### 3.3 Kategori Interpretasi Skor
| Rentang Skor (`S_total`) | Kategori | Pesan Umpan Balik Smart Plate |
| :--- | :--- | :--- |
| **81 – 100** | Sangat Beragam & Berkelanjutan | Komposisi piring seimbang 4 kuadran, kaya spesies lokal, multiekosistem, dan rendah jejak karbon. |
| **61 – 80** | Cukup Baik | Sebagian besar unsur Isi Piringku terpenuhi; tingkatkan variasi warna sayur/buah atau pangan lokal. |
| **41 – 60** | Kurang Beragam | Variasi spesies masih terbatas atau didominasi bahan berjejak karbon/transportasi tinggi. |
| **0 – 40** | Tidak Seimbang | Piring terlalu homogen; perlu penambahan lauk, sayur, atau buah lokal secara segera. |

---

## 4. Kategori Sumber Pangan

Model mengelompokkan setiap bahan pangan yang terdeteksi AI Smart Plate ke dalam **6 Kategori Sumber Pangan** yang terhubung ke **5 Tipe Ekosistem Utama** di Indonesia.

### 4.1 Kategori Sumber Pangan Berbasis Gizi & Taksonomi
| No | Kategori Sumber Pangan | Kelompok Isi Piringku | Contoh Spesies (*Nama Ilmiah*) | Karakteristik Biodiversitas & Jejak Lingkungan |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **Serealia, Umbi & Pati Lokal** | Makanan Pokok | Padi (*Oryza sativa*), Jagung (*Zea mays*), Singkong (*Manihot esculenta*), Ubi Jalar (*Ipomoea batatas*), Talas (*Colocasia esculenta*), Sagu (*Metroxylon sagu*) | Varietas lokal (padi merah/hitam, ubi ungu) meningkatkan `genetic_diversity` dan ketahanan pangan lahan kering/gambut. |
| 2 | **Kacang-kacangan & Fermentasi Nabati** | Lauk Pauk (Nabati) | Kedelai/Tempe/Tahu (*Glycine max*), Kacang Hijau (*Vigna radiata*), Kacang Tunggak (*Vigna unguiculata*), Koro Pedang (*Canavalia ensiformis*) | Sumber protein berjejak karbon & air rendah (`Low`), sekaligus mendukung kesuburan tanah melalui fiksasi nitrogen. |
| 3 | **Sumber Protein Perairan & Unggas Lokal** | Lauk Pauk (Hewani) | Ikan Nila (*Oreochromis niloticus*), Lele (*Clarias* spp.), Ikan Kembung (*Rastrelliger* spp.), Telur Ayam Kampung (*Gallus gallus domesticus*) | Alternatif protein hewani dengan emisi karbon jauh lebih rendah dibanding daging ruminansia skala industri. |
| 4 | **Sayuran Daun, Polong & Umbi/Buah** | Sayuran | Kangkung (*Ipomoea aquatica*), Kelor (*Moringa oleifera*), Bayam (*Amaranthus* spp.), Genjer (*Limnocharis flava*), Wortel (*Daucus carota*) | Umumnya berjejak karbon `Very Low`–`Low`; kaya serat, vitamin, mineral, dan fitonutrien beragam warna. |
| 5 | **Buah-buahan Tropis & Musiman** | Buah-buahan | Pisang (*Musa* spp.), Pepaya (*Carica papaya*), Jambu Biji (*Psidium guajava*), Mangga (*Mangifera indica*), Salak (*Salacca zalacca*) | Buah lokal musiman mengurangi emisi transportasi dan mendukung konservasi penyerbuk alami. |
| 6 | **Rempah, Bumbu & Pangan Fungsional** | Pelengkap | Kunyit (*Curcuma longa*), Jahe (*Zingiber officinale*), Cabai (*Capsicum* spp.), Bawang Merah (*Allium cepa*) | Memperkaya keragaman spesies pada piring dan meningkatkan nilai gizi fungsional masakan Nusantara. |

### 4.2 Pemetaan Ekosistem Sumber (*Ecosystem Tags*)
Sesuai dengan kolom `ecosystem_tags` pada `tb_makanan`, setiap sumber pangan dihubungkan ke 5 tipe ekosistem penghasilnya:
1. **Ekosistem Sawah & Lahan Basah/Rawa:** Padi, kangkung air, genjer, ikan rawa.
2. **Ekosistem Pekarangan & Kebun Rakyat:** Kelor, bayam, singkong, pepaya, pisang, cabai, ayam kampung.
3. **Ekosistem Agroforestri & Hutan Pangan:** Sagu, talas, sukun, melinjo, rempah-rempah, buah hutan.
4. **Ekosistem Lahan Kering & Tegalan:** Jagung, ubi jalar, kacang tunggak, kedelai lokal.
5. **Ekosistem Perairan (Kolam, Sungai, Danau, Laut):** Ikan nila, mas, patin, bandeng, kembung, tongkol.

---

## 5. Pendekatan Edukasi (*Educational & Behavioral Approach*)

Pendekatan edukasi pada AI Smart Plate dirancang menggunakan metode **3L (*Look – Learn – Localize*)** agar perubahan perilaku konsumsi terjadi secara alami dan menyenangkan.

### 5.1 *Look* — Literasi Visual & Kesadaran Seketika
- **Identifikasi Spesies di Piring:** Saat foto dianalisis, Smart Plate menampilkan kartu makanan lengkap dengan nama ilmiah (*contoh: Oryza sativa, Glycine max, Ipomoea aquatica*), sehingga pengguna menyadari bahwa satu piring makan adalah pertemuan banyak spesies hayati.
- **Visualisasi Koneksi Ekosistem:** Menampilkan berapa banyak ekosistem berbeda yang menopang makanan pengguna hari itu (`Ecosystem Link`).
- **Indikator Skor & Bar Nutrisi:** Menggunakan tampilan *radial progress* dan *progress bar* yang mudah dipahami siswa maupun masyarakat umum.

### 5.2 *Learn* — Rekomendasi Positif (*Positive Nudging*)
Mengembangkan logika **AI Recommendation** yang sudah ada di `index.php` agar tidak bersifat melarang, melainkan memberi saran perbaikan konkret:
- **Nudge Kelengkapan Kuadran:** Jika kuadran sayur atau buah belum terdeteksi, sistem menyarankan penambahan 1 jenis sayur atau buah lokal berwarna kontras (*"Tambahkan 1 porsi sayur hijau atau buah lokal seperti pepaya/pisang"*).
- **Nudge Diversifikasi Pokok & Lauk:** Jika pengguna hanya mengonsumsi karbohidrat tunggal atau protein hewani berjejak karbon tinggi, sistem menyarankan kombinasi dengan protein nabati lokal (tempe/tahu) atau ikan lokal.
- **Nudge Pangan Lokal & Anti-*Food Waste*:** Mengaitkan `skor_lokal` rendah dengan emisi transportasi, serta mengingatkan penyesuaian porsi agar tidak menyisakan makanan.

### 5.3 *Localize* — Aksi Komunitas, Sekolah & Ekosistem BIOTROP
- **Media Pembelajaran Sekolah & Kantin Sehat:** Smart Plate digunakan sebagai alat praktik lintas mata pelajaran (Biologi/IPA untuk taksonomi spesies pangan, PJOK/Kesehatan untuk Isi Piringku, dan Proyek P5 bertema gaya hidup berkelanjutan).
- **Tantangan 7 Hari Biodiversitas Piring (*7-Day Plate Biodiversity Challenge*):** Mendorong pengguna/siswa memotret piring makan harian dengan target minimal **15–20 spesies pangan lokal berbeda** dalam seminggu.
- **Integrasi Ekosistem BIOTROP:** Menghubungkan edukasi isi piring di Smart Plate dengan program kebun/taman desa (*1Village1Park*) dan pelestarian mata air (*MicroSpring*), sehingga pengguna memahami bahwa kualitas pangan di piring bergantung pada kelestarian kebun pangan dan sumber air di sekitarnya.
