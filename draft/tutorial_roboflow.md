# Panduan Lengkap: Membuat AI Pendeteksi Makanan dengan Roboflow

Tutorial ini akan memandu Anda dari nol hingga AI Anda siap digunakan dan mengenali makanan pada piring. Tidak perlu koding sama sekali untuk melatih AI-nya!

## Tahap 1: Persiapan Gambar (Dataset)
Sebelum mulai, Anda butuh foto-foto makanan.
1. Kumpulkan sekitar **30-50 foto** untuk setiap jenis makanan. 
   *(Misal: 30 foto piring berisi nasi, 30 foto tempe, 30 foto ikan).*
2. Usahakan foto diambil dari berbagai sudut (atas, miring) dan dengan pencahayaan yang berbeda agar AI pintar.
3. Simpan semua foto tersebut dalam satu folder di komputer Anda.

---

## Tahap 2: Membuat Project di Roboflow
1. Buka website **[Roboflow.com](https://roboflow.com/)** dan daftar akun gratis (bisa menggunakan akun Google).
2. Setelah masuk ke Dashboard, klik tombol **"Create New Project"**.
3. Isi data project:
   * **Project Type:** Pilih **Object Detection** *(Penting: Jangan pilih Classification, karena satu piring ada banyak makanan)*.
   * **What are you detecting?:** Ketik `Food` atau `Makanan`.
   * **Project Name:** `Smart Plate AI`.
4. Klik **"Create Public Project"**.

---

## Tahap 3: Upload dan Melabeli Gambar (Anotasi)
Ini adalah tahap "mengajari" AI.
1. Pada menu **Upload**, seret semua foto yang sudah Anda kumpulkan tadi ke area yang disediakan. Klik **"Save and Continue"**.
2. Klik tombol **"Start Annotating"**.
3. Anda akan melihat foto piring Anda. Sekarang, **klik dan seret mouse** Anda untuk membuat kotak (*bounding box*) di sekeliling area Nasi.
4. Sebuah pop-up akan muncul. Ketik nama kelasnya: `Nasi`, lalu tekan Enter.
5. Ulangi membuat kotak di sekitar Tempe, dan beri nama `Tempe`.
6. Lakukan ini untuk **Semua Foto** yang Anda upload. Memang butuh kesabaran, tapi ini adalah inti dari pembuatan AI!
7. Jika semua gambar sudah dikotaki, klik ikon panah kembali (`<-`) di pojok kiri atas, dan klik **"Add to Dataset"** (Pilih pembagian default: Train 70%, Valid 20%, Test 10%).

---

## Tahap 4: Generate & Augmentasi (Memperbanyak Data)
Agar AI semakin pintar tanpa harus memfoto lebih banyak, kita gunakan fitur *Augmentation*.
1. Masuk ke menu **Generate** di sebelah kiri.
2. Pada bagian *Augmentation*, tambahkan efek seperti:
   * **Rotation:** (Agar AI tetap mengenali piring walau fotonya miring).
   * **Brightness/Exposure:** (Agar AI mengenali foto gelap/terang).
3. Di bagian bawah, pilih **Generate Maximum Version** (biasanya 3x ukuran dataset asli).
4. Klik **"Generate"**. Roboflow akan membuat kumpulan data (*Dataset Version*) yang siap dilatih.

---

## Tahap 5: Proses Training (Melatih AI)
1. Setelah Dataset selesai di-generate, klik tombol **"Train with Roboflow"** atau **"Start Training"**.
2. Pilih opsi **Fast Training** (Gratis).
3. Pilih model yang disarankan (biasanya **YOLOv8**).
4. Klik **"Start Training"**.
5. **Tunggu sekitar 30 menit - 2 jam.** Server Roboflow sedang melatih model Anda (laptop Anda bisa ditinggal tidur/dimatikan, prosesnya berjalan di *cloud*).

---

## Tahap 6: Mendapatkan API (Integrasi ke PHP)
1. Setelah tulisan Training selesai dan berstatus **Trained**, masuk ke menu **Deploy** di sebelah kiri.
2. Di halaman tersebut, Anda bisa langsung **mencoba kamera webcam** atau mengupload foto untuk mengetes apakah AI Anda sudah pintar menebak Nasi dan Tempe.
3. Untuk menyambungkannya ke PHP, scroll ke bawah ke bagian **"Use Your Model"** -> pilih tab **REST API** atau **cURL**.
4. Anda akan melihat kode API URL. Catat 3 hal penting ini:
   * **API Key Anda** (Jangan sebarkan sembarangan).
   * **Model ID / Workspace Name** (Misal: `smart-plate-ai-xx123`).
   * **Version Number** (Misal: `1`).

> [!IMPORTANT]
> Simpan ketiga data di atas! Nanti kita akan masukkan kode API tersebut ke dalam file PHP Anda agar Web Anda bisa mengirim gambar ke Roboflow.

---
**Tugas Anda Sekarang:** Silakan buat akun Roboflow, kumpulkan beberapa foto dari Google, coba kotak-kotakkan (anotasi), dan jalankan *Training*! Sementara Anda mencoba, saya sudah membuatkan file kerangka Databasenya.
