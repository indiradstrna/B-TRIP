<?php
require_once 'koneksi.php';
require_once 'sync_combined.php';

$is_analyzed = false;
$error_msg = "";
$makanan_terdeteksi = [];
$boxes = [];
$base64_image_src = null;

// Fungsi untuk membuat warna unik dan konsisten berdasarkan nama makanan
function getColorForClass($className) {
    $colors = ['#FF3B30', '#FF9500', '#FFCC00', '#4CD964', '#5AC8FA', '#007AFF', '#5856D6', '#FF2D55', '#E57373', '#BA68C8', '#4FC3F7', '#81C784', '#FFB74D', '#FF8A65'];
    $index = crc32($className) % count($colors);
    return $colors[abs($index)];
}

$skor_kesehatan = 0;
$skor_pesan = "Makanan belum dianalisis.";
$total_karbo = 0;
$total_protein = 0;
$total_lemak = 0;
$total_serat = 0;
$avg_lokal = 0;
$total_spesies = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_piring']) && $_FILES['foto_piring']['error'] === UPLOAD_ERR_OK) {
    $tmp_file = $_FILES['foto_piring']['tmp_name'];

    // Jalankan kedua engine sekaligus (Gemini + Roboflow)
    $hasil_analisis = process_combined_image($tmp_file, $conn);

    if (isset($hasil_analisis['error'])) {
        $error_msg = $hasil_analisis['error'];
    } else {
        $makanan_terdeteksi = $hasil_analisis['makanan'];
        $total_spesies      = count($makanan_terdeteksi);
        $base64_image_src   = "data:image/jpeg;base64," . $hasil_analisis['base64_image'];
        $boxes              = $hasil_analisis['boxes'] ?? [];

        if ($total_spesies > 0) {
            $is_analyzed = true;
            $sum_lokal = 0;
            foreach ($makanan_terdeteksi as $m) {
                $total_karbo   += $m['karbohidrat'];
                $total_protein += $m['protein'];
                $total_lemak   += $m['lemak'];
                $total_serat   += $m['serat'];
                $sum_lokal     += $m['skor_lokal'];
            }
            $avg_lokal = round($sum_lokal / $total_spesies);
            $skor_kesehatan = min(100, ($avg_lokal * 0.5) + ($total_spesies * 10));
            if ($skor_kesehatan > 80)      $skor_pesan = "Komposisi sangat beragam dan mendukung lokal!";
            elseif ($skor_kesehatan > 60)  $skor_pesan = "Komposisi cukup baik.";
            else                           $skor_pesan = "Kurang beragam, tambahkan variasi!";
        } else {
            $error_msg = "Tidak ada makanan yang berhasil diidentifikasi. Coba foto yang lebih jelas.";
        }
    }
}

// Data Array untuk UI (Diformat dari hasil MySQL)
$stats_ringkasan = [
    ['label' => 'Species Diversity', 'value' => $total_spesies, 'desc' => 'jenis pangan'],
    ['label' => 'Local Food Score', 'value' => $avg_lokal, 'desc' => 'rata-rata skor lokal'],
    ['label' => 'Total Karbo', 'value' => $total_karbo.'g', 'desc' => 'Perkiraan'],
    ['label' => 'Total Protein', 'value' => $total_protein.'g', 'desc' => 'Perkiraan']
];

$nutrisi = [
    ['nama' => 'Karbohidrat', 'persen' => min(100, $total_karbo), 'berat' => $total_karbo.'g'],
    ['nama' => 'Protein', 'persen' => min(100, $total_protein), 'berat' => $total_protein.'g'],
    ['nama' => 'Lemak', 'persen' => min(100, $total_lemak), 'berat' => $total_lemak.'g'],
    ['nama' => 'Serat', 'persen' => min(100, $total_serat), 'berat' => $total_serat.'g']
];

// Hitung Genetic Diversity dan Ecosystem Link dari data real
$total_genetic   = 0;
$total_eco_link  = 0;
$all_eco_tags    = [];
if ($is_analyzed) {
    foreach ($makanan_terdeteksi as $m) {
        $total_genetic  += ($m['genetic_diversity'] ?? 0);
        $total_eco_link += ($m['ecosystem_link']    ?? 0);
        if (!empty($m['ecosystem_tags'])) {
            foreach (explode(',', $m['ecosystem_tags']) as $tag) {
                $t = trim($tag);
                if (!empty($t)) $all_eco_tags[$t] = true;
            }
        }
    }
}
$avg_genetic  = $total_spesies > 0 ? round($total_genetic  / $total_spesies) : 0;
$unique_eco   = count($all_eco_tags);

$biodiversity_stats = [
    ['label' => 'Species Diversity', 'value' => $total_spesies, 'desc' => 'jenis pangan terdeteksi'],
    ['label' => 'Local Food Score',  'value' => $avg_lokal,     'desc' => 'potensi lokal (agregat)'],
    ['label' => 'Genetic Diversity', 'value' => $avg_genetic,   'desc' => 'rata-rata diversitas genetik'],
    ['label' => 'Ecosystem Link',    'value' => $unique_eco,    'desc' => 'tipe ekosistem unik terkait']
];

// Dynamic Environmental Footprint
$is_animal = false;
$carbon_score = 'Low';
if ($is_analyzed) {
    foreach($makanan_terdeteksi as $m) {
        $nama = strtolower($m['nama_makanan']);
        if (strpos($nama, 'ayam') !== false || strpos($nama, 'ikan') !== false || strpos($nama, 'daging') !== false || strpos($nama, 'telur') !== false) {
            $is_animal = true;
        }
        $jk = strtolower($m['jejak_karbon']);
        if (strpos($jk, 'high') !== false || strpos($jk, 'tinggi') !== false || $is_animal) {
            $carbon_score = 'Moderate-High';
        }
    }
}

$footprint = [
    ['icon' => '💧', 'nama' => 'Air', 'status' => $is_animal ? 'High' : 'Low'],
    ['icon' => '🌾', 'nama' => 'Lahan', 'status' => $total_spesies > 3 ? 'Moderate' : 'Low'],
    ['icon' => '☁️', 'nama' => 'Karbon', 'status' => $carbon_score],
    ['icon' => '⚡', 'nama' => 'Energi', 'status' => 'Moderate'],
    ['icon' => '🚚', 'nama' => 'Transportasi', 'status' => ($avg_lokal > 0 && $avg_lokal < 60) ? 'High' : 'Low'],
    ['icon' => '♻️', 'nama' => 'Food Waste', 'status' => 'Low']
];

// Dynamic AI Recommendations
$rekomendasi = [];
if ($is_analyzed) {
    if ($total_spesies < 3) {
        $rekomendasi[] = ['icon' => '🥬', 'title' => 'Tingkatkan Keberagaman', 'desc' => 'Piring Anda kurang beragam. Tambahkan jenis sayur atau lauk pauk lainnya.'];
    }
    if ($avg_lokal < 70) {
        $rekomendasi[] = ['icon' => '🌾', 'title' => 'Pilih Pangan Lokal', 'desc' => 'Rata-rata skor lokal Anda rendah. Perbanyak konsumsi bahan dari daerah Anda.'];
    }
    if ($total_protein < 15) {
        $rekomendasi[] = ['icon' => '🐟', 'title' => 'Perbanyak Protein', 'desc' => 'Kandungan protein diperkirakan rendah. Tambahkan tahu, tempe, atau ikan.'];
    }
    if ($total_serat < 10) {
        $rekomendasi[] = ['icon' => '🥦', 'title' => 'Butuh Tambahan Serat', 'desc' => 'Sistem mencatat serat rendah. Tambahkan porsi sayuran hijau.'];
    }
    
    // Jika semua skor bagus
    if (empty($rekomendasi)) {
        $rekomendasi[] = ['icon' => '🌟', 'title' => 'Komposisi Sangat Baik!', 'desc' => 'Piring Anda sudah seimbang dari segi gizi dan keragaman pangan. Pertahankan!'];
    }
} else {
    // Default sebelum dianalisis
    $rekomendasi = [
        ['icon' => '🤖', 'title' => 'Menunggu Data', 'desc' => 'Silakan upload foto piring Anda untuk mendapatkan rekomendasi dari AI.']
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AI Smart Plate (PHP Version)</title>
<link rel="stylesheet" href="assets/css/smartplate.css">
</head>

<body>
<div class="app">
<header>
  <div class="logo">
    <img src="assets/files/LogoBio.png" alt="BIOTROP Logo" style="width:42px; height:42px; border-radius:12px; object-fit:contain; background:white; padding:4px;">
    <div><h1>AI Smart Plate</h1><small>From Plate to Planet</small></div>
  </div>
</header>

<main>
  <section class="hero">
    <div>
      <h2>Kenali makananmu, jaga biodiversitas.</h2>
      <p>Upload foto piring untuk mendapatkan analisis keanekaragaman pangan.</p>
    </div>
    <span class="badge">PHP Version</span>
  </section>

  <div class="layout">
    <section class="card" id="scanner">
      <div class="card-title">
        <h3>📷 Scan Smart Plate</h3>
        <span class="muted">JPG / PNG / WEBP</span>
      </div>

      <!-- FORM UPLOAD PHP -->
      <form action="index.php" method="POST" enctype="multipart/form-data">
          <div class="upload" id="dropZone">
            <div class="upload-content" id="uploadContent">
              <div class="upload-icon">🍽️</div>
              <h3>Upload foto isi piring Anda</h3>
              <label class="primary" for="fileInput">Pilih Foto</label>
              <input id="fileInput" name="foto_piring" type="file" accept="image/*" required onchange="previewImage(event)">
            </div>
            <?php if(isset($base64_image_src)): ?>
                <img id="preview" class="preview" alt="Preview foto makanan" src="<?php echo $base64_image_src; ?>" style="display:block;">
                <script>document.getElementById('uploadContent').style.display = 'none';</script>
            <?php else: ?>
                <img id="preview" class="preview" alt="Preview foto makanan" style="display:none;">
            <?php endif; ?>
          </div>
          


          <?php if (!empty($error_msg)): ?>
              <div style="color:#d32f2f; background:#ffebee; padding:12px; border-radius:10px; margin-top:15px; font-size:13px; text-align:center; border:1px solid #ffcdd2;">
                  <b>⚠️ Gagal:</b> <?php echo $error_msg; ?>
              </div>
          <?php endif; ?>

          <div class="actions">
            <?php if(!$is_analyzed): ?>
                <button type="submit" class="primary" id="analyzeBtn" disabled>🔎 Analisis</button>
            <?php else: ?>
                <a href="index.php" class="secondary">↻ Ulangi Scan</a>
            <?php endif; ?>
          </div>
      </form>
    </section>

    <aside class="card" id="analysis">
      <div class="card-title"><h3>📊 Ringkasan Piring</h3><span class="muted">Backend Result</span></div>
      
      <?php if(!$is_analyzed): ?>
          <div class="empty">Belum ada foto. Upload foto lalu tekan <b>Analisis</b>.</div>
      <?php else: ?>
          <!-- TAMPILAN JIKA SUDAH DI-ANALYZE (DI-SUBMIT) -->
          <div id="summary">
            <div class="score">
              <div class="circle" style="--skor: <?php echo $skor_kesehatan; ?>%;"><b><?php echo $skor_kesehatan; ?></b></div>
              <div><h4>Skor Kesehatan</h4><p><?php echo $skor_pesan; ?></p></div>
            </div>
            <div class="stats">
              <?php foreach($stats_ringkasan as $stat): ?>
                  <div class="stat">
                      <div class="label"><?php echo $stat['label']; ?></div>
                      <div class="value"><?php echo $stat['value']; ?></div>
                      <div class="label"><?php echo $stat['desc']; ?></div>
                  </div>
              <?php endforeach; ?>
            </div>
          </div>
      <?php endif; ?>
    </aside>
  </div>

  <?php if($is_analyzed): ?>
  <div class="dashboard" id="results">
    <section class="card">
      <div class="card-title"><h3>🥗 Makanan Terdeteksi</h3><span class="muted">Dari Database PHP</span></div>
      <div class="foods">
        <?php foreach($makanan_terdeteksi as $makanan): ?>
            <div class="food">
                <span class="food-icon"><?php echo $makanan['icon']; ?></span>
                <div>
                    <strong><?php echo $makanan['nama_makanan']; ?></strong>
                    <small><?php echo $makanan['spesies']; ?></small>
                </div>
            </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="card">
      <div class="card-title"><h3>🧬 Food Composition</h3><span class="muted">Perkiraan</span></div>
      <div class="nutrients">
        <?php foreach($nutrisi as $n): ?>
            <div class="nutrient-row">
                <span><?php echo $n['nama']; ?></span>
                <div class="bar"><i style="width:<?php echo $n['persen']; ?>%"></i></div>
                <b><?php echo $n['berat']; ?></b>
            </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="card">
      <div class="card-title"><h3>🌱 Biodiversity Analysis</h3><span class="muted">Species • Genetic • Ecosystem</span></div>
      <div class="stats">
        <?php foreach($biodiversity_stats as $stat): ?>
            <div class="stat">
                <div class="label"><?php echo $stat['label']; ?></div>
                <div class="value"><?php echo $stat['value']; ?></div>
                <div class="label"><?php echo $stat['desc']; ?></div>
            </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="card">
      <div class="card-title"><h3>🌍 Environmental Footprint</h3><span class="muted">Relative impact</span></div>
      <div class="footprint">
        <?php foreach($footprint as $f): ?>
            <div class="impact">
                <span><?php echo $f['icon']; ?></span>
                <b><?php echo $f['nama']; ?></b>
                <small><?php echo $f['status']; ?></small>
            </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

  <section class="card" id="recommendation" style="margin-top:22px">
    <div class="card-title">
      <h3>🤖 AI Recommendation</h3>
      <span class="badge">Personalized</span>
    </div>
    <div class="recommendations">
        <?php foreach($rekomendasi as $rek): ?>
            <div class="recommendation">
                <span class="r-icon"><?php echo $rek['icon']; ?></span>
                <p><b><?php echo $rek['title']; ?></b><?php echo $rek['desc']; ?></p>
            </div>
        <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

</main>

<footer>AI Smart Plate • Step 1: Konversi Tampilan Utama ke PHP</footer>
</div>

  <script src="assets/js/script.js"></script>

<!-- Global App Switcher -->
<div style="position:fixed; bottom:20px; right:20px; z-index:9999; background:rgba(255,255,255,0.9); backdrop-filter:blur(10px); padding:10px 15px; border-radius:30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); display:flex; flex-wrap:wrap; justify-content:center; max-width:calc(100vw - 40px); gap:10px; align-items:center; border:1px solid #e0e0e0; transition: 0.3s;" onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'">
  <span style="font-size:12px; font-weight:700; color:#555; margin-right:5px; text-transform:uppercase; letter-spacing:0.5px;">BIOTROP Apps</span>
  <a href="index.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#f0f4f8; color:#0056b3; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#0056b3'; this.style.color='#fff'" onmouseout="this.style.background='#f0f4f8'; this.style.color='#0056b3'">🍽️ SmartPlate</a>
  <a href="MicroSpring.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#e6f4ea; color:#137333; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#137333'; this.style.color='#fff'" onmouseout="this.style.background='#e6f4ea'; this.style.color='#137333'">💧 MicroSpring</a>
  <a href="1Village1Park.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#fce8e6; color:#c5221f; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#c5221f'; this.style.color='#fff'" onmouseout="this.style.background='#fce8e6'; this.style.color='#c5221f'">🌳 1Village1Park</a>
</div>

</body>
</html>
