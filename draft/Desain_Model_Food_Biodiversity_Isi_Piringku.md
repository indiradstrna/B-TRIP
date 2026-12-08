# Dokumen Desain Model Food Biodiversity "Isi Piringku"
**Integrasi Pedoman Gizi Seimbang dengan Sistem AI Smart Plate (*From Plate to Planet*)**

---

## 1. Pendahuluan & Latar Belakang
Model **Food Biodiversity "Isi Piringku"** dirancang untuk menjembatani pedoman gizi seimbang nasional (**Isi Piringku** – Kementerian Kesehatan RI) dengan kerangka ketahanan pangan dan pelestarian keanekaragaman hayati (**SEAMEO BIOTROP**). Model ini tidak hanya menilai kecukupan zat gizi pada sepiring makanan, tetapi juga mengukur keragaman spesies, keragaman genetik, keterkaitan ekosistem asal pangan, serta jejak lingkungannya.

Secara teknis, dokumen ini selaras dan terintegrasi langsung dengan sistem **AI Smart Plate** yang telah dibangun pada platform web PHP/MySQL menggunakan arsitektur **Hybrid AI (Roboflow Object Detection + Gemini Vision)** serta mekanisme *Auto-Sync Database* (`tb_makanan`).

---

## 2. Desain Model Food Biodiversity "Isi Piringku"

### 2.1 Arsitektur Sistem Hybrid AI Smart Plate
Model ini memadukan dua pendekatan kecerdasan buatan yang saling melengkapi sebagaimana diimplementasikan pada `sync_combined.php`, `sync_roboflow.php`, dan `index.php`:

1. **Tahap 1 — Training & Deteksi Objek Spasial (Roboflow YOLO11n)**
   - **Proses Training Model** (merujuk pada `draft/tutorial_roboflow.md`):
     - *Pengumpulan Dataset*: Foto makanan khas Indonesia dari berbagai sudut dan pencahayaan (30–50 foto per kelas).
     - *Anotasi Object Detection*: Pelabelan *bounding box* untuk setiap komponen di piring (misalnya `Nasi`, `Tempe`, `Ikan Nila`, `Kangkung`, `Wortel`, `Pisang`).
     - *Augmentasi Data*: Rotasi (*Rotation*) dan penyesuaian pencahayaan (*Brightness/Exposure*) untuk meningkatkan ketahanan model di kondisi nyata.
     - *Training & Deployment*: Pelatihan model berbasis arsitektur YOLO (`smart-plate-ai-vsmart-plate-ai-2-yolo11n-t1-logic`) dan publikasi melalui Roboflow Serverless Workflow API.
   - **Output Spasial**: Menghasilkan kelas objek terdeteksi beserta koordinat *bounding box* (`left`, `top`, `width`, `height` dalam persentase gambar) dengan ambang batas kepercayaan `confidence >= 0.60`. Koordinat ini digunakan untuk visualisasi kotak deteksi di atas foto piring dan menjadi dasar estimasi proporsi area porsi Isi Piringku.

2. **Tahap 2 — Identifikasi Semantik & *Biodiversity Fingerprint* (Gemini Vision)**
   - Menggunakan mekanisme *multi-model fallback* (`gemini-3.0-pro`, `gemini-3.1-flash`, `gemini-3.6-flash`, dan model cadangan lainnya) untuk mengenali jenis makanan secara spesifik dalam Bahasa Indonesia beserta profil ekologisnya dalam format JSON terstruktur:
     - Identitas taksonomi (`nama`, `spesies` Latin, `icon`).
     - Estimasi makro-nutrisi (`karbohidrat`, `protein`, `lemak`, `serat`).
     - Profil biodiversitas (`skor_lokal`, `jejak_karbon`, `genetic_diversity`, `ecosystem_link`, `ecosystem_tags`).

3. **Tahap 3 — *Auto-Sync* & Penyimpanan Basis Data (`tb_makanan`)**
   - Setiap pangan yang terdeteksi dicocokkan dengan tabel `tb_makanan` di MySQL (`database.sql`). Jika ditemukan spesies/menu baru yang belum terdaftar, sistem melakukan *auto-insert* sehingga basis data biodiversitas pangan terus berkembang secara otomatis.

4. **Tahap 4 — Mesin Evaluasi & Rekomendasi**
   - Menghitung **Skor Kesehatan & Keragaman Piring**, **Biodiversity Analysis**, **Environmental Footprint** (Air, Lahan, Karbon, Energi, Transportasi, *Food Waste*), dan menyusun **AI Recommendation** secara dinamis.

### 2.2 Alur Kerja Model (*End-to-End Pipeline*)
```text
[Foto Isi Piring]
       │
       ├──► [Roboflow YOLO11n Workflow] ──► Bounding Box (x, y, w, h) & Kelas Visual
       │
       └──► [Gemini Vision API] ──────────► Nama Spesifik, Spesies Latin, Gizi,
                                            Skor Lokal, Genetic Diversity, Ecosystem Tags
                                                  │
                                                  ▼
                                    [Auto-Sync MySQL: tb_makanan]
                                                  │
                                                  ▼
                      ┌───────────────────────────┴───────────────────────────┐
                      ▼                                                       ▼
      [Analisis Komposisi & Biodiversitas]                    [Analisis Jejak Lingkungan]
      • Proporsi Kuadran Isi Piringku                         • Air, Lahan, Karbon
      • Species, Genetic & Ecosystem Link                     • Energi, Transportasi, Food Waste
                      │                                                       │
                      └───────────────────────────┬───────────────────────────┘
                                                  ▼
                              [Skor Piring & Rekomendasi Edukasi 3L]
```

### 2.3 Skema Data Model (`tb_makanan` & Pengembangan Isi Piringku)
Atribut inti yang telah aktif di `database.sql` dipadukan dengan atribut pengelompokan Isi Piringku:

| Atribut | Status di Sistem | Deskripsi & Peran dalam Model |
| :--- | :--- | :--- |
| `nama_makanan`, `spesies`, `icon` | Aktif (`database.sql`) | Nama lokal, nama ilmiah Latin (*binomial*), dan ikon visual |
| `karbohidrat`, `protein`, `lemak`, `serat` | Aktif (`database.sql`) | Estimasi kandungan gizi makro per porsi (gram) |
| `skor_lokal`, `jejak_karbon` | Aktif (`database.sql`) | Tingkat kelokalan bahan (0–100) & kategori emisi karbon |
| `genetic_diversity`, `ecosystem_link`, `ecosystem_tags` | Aktif (`database.sql`) | Skor keragaman genetik (0–100), jumlah & daftar ekosistem asal |
| `kelompok_isi_piringku` | Pengembangan Lanjutan | Klasifikasi kuadran: `pokok`, `lauk_hewani`, `lauk_nabati`, `sayur`, `buah`, `pelengkap` |
| `estimasi_luas_box` | Pengembangan Lanjutan | Luas area relatif (`width × height`) dari *bounding box* Roboflow untuk cek rasio 50:50 piring |
| `grup_warna_fitonutrien` | Pengembangan Lanjutan | Warna dominan (`hijau`, `merah_ungu`, `kuning_oranye`, `putih_cokelat`) untuk keragaman mikronutrien |

---

## 3. Komposisi Keragaman Pangan

### 3.1 Proporsi Visual "Isi Piringku" Berbasis Biodiversitas
Model mengintegrasikan aturan porsi visual Kemenkes RI ke dalam target keragaman hayati pada setiap kali makan:

| Kuadran Isi Piringku | Target Porsi Visual | Target Keragaman Pangan | Prinsip Food Biodiversity |
| :--- | :--- | :--- | :--- |
| **Makanan Pokok** | **2/3 dari 1/2 piring** (~33% total) | ≥ 1–2 spesies/varietas | Mendorong rotasi dan diversifikasi non-beras putih (beras merah/hitam, jagung, ubi, singkong, talas, sagu). |
| **Lauk Pauk** | **1/3 dari 1/2 piring** (~17% total) | ≥ 2 spesies (Nabati + Hewani) | Mengombinasikan protein nabati lokal (tempe, tahu, kacang lokal) dengan protein hewani rendah karbon (ikan air tawar/laut lokal, telur). |
| **Sayuran** | **2/3 dari 1/2 piring** (~33% total) | ≥ 2–3 spesies berbeda warna | Memprioritaskan sayuran daun dan buah lokal (kangkung, bayam, kelor, genjer, wortel, terong) dari pekarangan atau lahan basah. |
| **Buah-buahan** | **1/3 dari 1/2 piring** (~17% total) | ≥ 1–2 spesies lokal musiman | Mengutamakan buah lokal musiman (pisang, pepaya, jambu, mangga) guna menekan emisi transportasi (*food miles*). |

### 3.2 Metrik & Formulasi Skor Keragaman Pangan
Pada implementasi `index.php` saat ini, skor piring dihitung menggunakan formula dasar:
$$\text{Skor Saat Ini} = \min\left(100,\ (\overline{\text{Skor Lokal}} \times 0.5) + (\text{Total Spesies} \times 10)\right)$$

Untuk mencerminkan standar **Isi Piringku** secara utuh, model desain mengembangkan perhitungan tersebut menjadi **4 Sub-Indeks Terbobot (skala 0–100)**:

1. **Indeks Kelengkapan Kuadran Isi Piringku ($S_{\text{piring}}$) — Bobot 30%**
   $$S_{\text{piring}} = \frac{\text{Jumlah Kuadran Terisi (Pokok, Lauk, Sayur, Buah)}}{4} \times 100$$

2. **Indeks Keragaman Spesies & Genetik ($S_{\text{bio}}$) — Bobot 30%**
   Menggabungkan jumlah spesies unik ($N_{\text{spesies}}$, target optimal $\ge 5$ spesies per piring) dan rata-rata skor keragaman genetik ($\bar{G}$):
   $$S_{\text{bio}} = 0.5 \times \min\left(100,\ \frac{N_{\text{spesies}}}{5} \times 100\right) + 0.5 \times \bar{G}$$

3. **Indeks Pangan Lokal & Keterkaitan Ekosistem ($S_{\text{lokal}}$) — Bobot 25%**
   Menggabungkan rata-rata skor lokal ($\bar{L}$) dan jumlah ekosistem unik yang terhubung di piring ($E_{\text{unik}}$, target $\ge 3$ ekosistem):
   $$S_{\text{lokal}} = 0.6 \times \bar{L} + 0.4 \times \min\left(100,\ \frac{E_{\text{unik}}}{3} \times 100\right)$$

4. **Indeks Efisiensi Jejak Lingkungan ($S_{\text{lingkungan}}$) — Bobot 15%**
   Memberikan nilai tinggi untuk komposisi dominan nabati & ikan lokal berjejak karbon *Very Low / Low*, serta penyesuaian jika didominasi bahan berjejak karbon *High* atau transportasi jauh.

**Skor Akhir Food Biodiversity Isi Piringku:**
$$S_{\text{total}} = 0.30\,S_{\text{piring}} + 0.30\,S_{\text{bio}} + 0.25\,S_{\text{lokal}} + 0.15\,S_{\text{lingkungan}}$$

| Rentang Skor | Kategori | Interpretasi & Umpan Balik Sistem |
| :--- | :--- | :--- |
| **81 – 100** | *Sangat Beragam & Berkelanjutan* | Komposisi 4 kuadran terpenuhi, multiekosistem, dan mendukung pangan lokal rendah karbon. |
| **61 – 80** | *Cukup Baik* | Gizi cukup seimbang, namun variasi spesies sayur/buah atau unsur pangan lokal masih bisa ditingkatkan. |
| **41 – 60** | *Kurang Beragam* | Piring cenderung homogen atau kekurangan salah satu kuadran utama (misalnya minim sayur/serat). |
| **0 – 40** | *Tidak Seimbang* | Dominasi satu jenis zat gizi (misal karbohidrat berlebih) dan perlu intervensi rekomendasi segera. |

---

## 4. Kategori Sumber Pangan

Model memetakan setiap bahan pangan ke dalam dua sumbu klasifikasi utama: **Kelompok Gizi Isi Piringku** dan **Ekosistem Sumber (*Ecosystem Link*)**.

### 4.1 Kategori Berdasarkan Kelompok Gizi & Spesies Lokal
| Kategori Sumber Pangan | Sub-Kategori | Contoh Spesies & Nama Ilmiah | Kelas Target Roboflow / AI |
| :--- | :--- | :--- | :--- |
| **1. Makanan Pokok (Karbohidrat)** | Serealia, Umbi, Pati Pohon | Padi (*Oryza sativa*), Jagung (*Zea mays*), Singkong (*Manihot esculenta*), Ubi Jalar (*Ipomoea batatas*), Talas (*Colocasia esculenta*), Sagu (*Metroxylon sagu*) | `Nasi`, `Nasi Merah`, `Jagung`, `Ubi`, `Singkong` |
| **2. Lauk Nabati (Protein Nabati)** | Kacang-kacangan & Fermentasi | Kedelai/Tempe/Tahu (*Glycine max*), Kacang Hijau (*Vigna radiata*), Kacang Tunggak (*Vigna unguiculata*) | `Tempe`, `Tahu`, `Perkedel Kacang` |
| **3. Lauk Hewani (Protein Hewani)** | Ikan Air Tawar/Laut, Unggas, Telur | Ikan Nila (*Oreochromis niloticus*), Lele (*Clarias* spp.), Ikan Kembung (*Rastrelliger* spp.), Telur Ayam (*Gallus gallus domesticus*) | `Ikan Nila`, `Ikan Goreng`, `Telur`, `Ayam` |
| **4. Sayuran (Serat & Mineral)** | Sayuran Daun, Polong, Buah/Umbi | Kangkung (*Ipomoea aquatica*), Kelor (*Moringa oleifera*), Bayam (*Amaranthus* spp.), Wortel (*Daucus carota*), Terong (*Solanum melongena*) | `Kangkung`, `Bayam`, `Wortel`, `Sayur Sop`, `Capcay` |
| **5. Buah-buahan (Vitamin)** | Buah Lokal Musiman & Pekarangan | Pisang (*Musa* spp.), Pepaya (*Carica papaya*), Jambu Biji (*Psidium guajava*), Mangga (*Mangifera indica*) | `Pisang`, `Pepaya`, `Jeruk`, `Semangka` |
| **6. Pelengkap Fungsional** | Bumbu, Rempah & Lalapan | Kunyit (*Curcuma longa*), Cabai (*Capsicum* spp.), Bawang Merah (*Allium cepa*), Sambal, Lalapan | `Sambal`, `Lalapan`, `Kerupuk` |

### 4.2 Kategori Berdasarkan Ekosistem Sumber (*Ecosystem Link*)
Setiap item pada `tb_makanan` membawa atribut `ecosystem_tags` yang menghubungkan piring makan pengguna ke 5 tipe ekosistem utama:
1. **Ekosistem Sawah & Lahan Basah/Rawa**: Padi, kangkung air, genjer, ikan rawa.
2. **Ekosistem Pekarangan & Kebun Rakyat**: Kelor, bayam, pepaya, pisang, cabai, singkong, ayam kampung.
3. **Ekosistem Agroforestri & Hutan Pangan**: Sagu, talas, melinjo, rempah-rempah, buah hutan.
4. **Ekosistem Lahan Kering & Tegalan**: Jagung, ubi jalar, kacang tunggak, kedelai lokal.
5. **Ekosistem Perairan (Kolam, Sungai, Danau, Laut)**: Ikan nila, mas, patin, lele, kembung, tongkol, rumput laut.

---

## 5. Pendekatan Edukasi (*From Plate to Planet*)

Pendekatan edukasi dirancang agar teknologi **AI Smart Plate** berfungsi sebagai media literasi gizi dan ekologi melalui kerangka **3L (*Look – Learn – Localize*)**:

### 5.1 *Look* — Literasi Visual Berbasis AI
- **Deteksi Kotak & Label Taksonomi**: Saat pengguna mengunggah foto piring, *bounding box* dari Roboflow menandai posisi tiap makanan sekaligus menampilkan nama lokal dan nama ilmiah Latin (*binomial nomenclature*). Hal ini membangun kesadaran bahwa makanan sehari-hari berasal dari keanekaragaman spesies hayati.
- **Visualisasi Jejak Ekosistem & Lingkungan**: Pengguna melihat secara langsung berapa banyak ekosistem yang menopang sepiring makanannya (*Ecosystem Link*) beserta status dampak *Air, Lahan, Karbon, Energi, Transportasi,* dan *Food Waste*.

### 5.2 *Learn* — Rekomendasi Dinamis & *Positive Nudging*
Sistem memberikan umpan balik yang bersifat mengajak (*nudging*), bukan melarang, berdasarkan kondisi piring yang terdeteksi (memperluas logika `$rekomendasi` di `index.php`):
- **Nudge Keragaman (`$total_spesies < 3` / kuadran belum lengkap)**: Mengajak pengguna menambah minimal 1 jenis sayur berbeda warna atau 1 sumber lauk tambahan agar mendekati standar Isi Piringku.
- **Nudge Pangan Lokal (`$avg_lokal < 70`)**: Merekomendasikan substitusi ke bahan pangan lokal dan musiman untuk menurunkan jejak transportasi dan mendukung petani/nelayan setempat.
- **Nudge Keseimbangan Gizi (`$total_protein < 15` atau `$total_serat < 10`)**: Menyarankan penambahan tempe/tahu/ikan lokal untuk protein, atau sayuran hijau/kelor/kangkung untuk serat.
- **Nudge Anti-*Food Waste***: Mengedukasi pengambilan porsi secukupnya agar sumber daya air, lahan, dan energi yang dipakai memproduksi pangan tidak terbuang sia-sia.

### 5.3 *Localize* — Penerapan di Sekolah, Keluarga, & Komunitas
- **Media Praktik Sekolah & Kantin Sehat**: Digunakan pada pembelajaran Biologi/IPA (klasifikasi makhluk hidup dan ekosistem), PJOK (gizi seimbang Isi Piringku), serta proyek penguatan profil pelajar bertema gaya hidup berkelanjutan.
- **Tantangan 7 Hari Biodiversitas Piring (*7-Day Biodiversity Challenge*)**: Mengajak siswa atau keluarga memindai piring harian dengan target mengenali minimal 15–20 spesies pangan lokal berbeda dalam satu minggu.
- **Sinergi Program Ekosistem BIOTROP**: Menghubungkan hasil Smart Plate dengan program pelestarian taman/pekarangan desa (**1Village1Park**) dan konservasi mata air (**MicroSpring**), sehingga masyarakat memahami hubungan langsung antara kelestarian lingkungan sekitar dengan kualitas makanan di piring mereka.
