<?php
require_once "koneksi.php";

// Menangani permintaan POST (Simpan Data Mata Air Baru dari AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_microspring') {
    
    // Mencari kode terakhir yang ada di database untuk mengurutkan (Contoh: MS-006 -> MS-007)
    $res_kode = mysqli_query($conn, "SELECT kode_mata_air FROM tb_microspring ORDER BY id DESC LIMIT 1");
    if ($row_kode = mysqli_fetch_assoc($res_kode)) {
        $last_kode = $row_kode['kode_mata_air'];
        $angka = (int) str_replace("MS-", "", $last_kode);
        $angka_baru = $angka + 1;
        $kode = "MS-" . str_pad($angka_baru, 3, "0", STR_PAD_LEFT);
    } else {
        $kode = "MS-001";
    }

    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $debit = (float)$_POST['debit'];
    $mshi = (float)$_POST['mshi'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $lat = (float)$_POST['lat'];
    $lng = (float)$_POST['lng'];

    $sql_insert = "INSERT INTO tb_microspring (kode_mata_air, nama, lokasi, debit, mshi, status, lat, lng) 
                   VALUES ('$kode', '$nama', '$lokasi', $debit, $mshi, '$status', $lat, $lng)";
    
    if (mysqli_query($conn, $sql_insert)) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
    }
    exit; // Berhenti eksekusi sisa file karena ini merespons AJAX
}

// Mengambil Data Micro Springs dari Database
$springs = [];
$result = mysqli_query($conn, "SELECT * FROM tb_microspring ORDER BY id DESC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        // Sesuaikan format key agar cocok dengan kode lama (kode_mata_air -> id)
        $row['id'] = $row['kode_mata_air'];
        $springs[] = $row;
    }
}

// Data untuk KPI Dashboard (Bisa dibuat dinamis jika perlu)
$total_springs = count($springs) > 0 ? count($springs) : 1247;
$healthy_percentage = 82;
$warning_percentage = 12;
$critical_percentage = 1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BIOTROP AI – Micro Spring Intelligence Platform (PHP)</title>

<!-- Leaflet map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- EXIF JS for photo metadata -->
<script src="https://cdn.jsdelivr.net/npm/exif-js"></script>

<link rel="stylesheet" href="assets/css/microspring.css">
</head>

<body>
<div class="app">

<aside class="sidebar" id="sidebar">
  <div class="brand">
    <img src="assets/files/LogoBio.png" alt="BIOTROP Logo" style="width:42px; height:42px; border-radius:12px; object-fit:contain; background:white; padding:4px;">
    <div>
      <h1>BIOTROP AI</h1>
      <small>Micro Spring Intelligence</small>
    </div>
    <button class="close-sidebar" onclick="document.getElementById('sidebar').classList.remove('open')">✖</button>
  </div>

  <nav class="nav">
      <button data-page="dashboard" class="active"><span class="icon">📈</span> Dashboard</button>
      <button data-page="springs"><span class="icon">💧</span> Micro Springs</button>
      <button data-page="webgis"><span class="icon">🗺️</span> WebGIS</button>
      <button data-page="ai"><span class="icon">🤖</span> AI Analysis</button>
      <button data-page="biodiversity"><span>🦋</span>Biodiversity</button>
      <button data-page="recommendation"><span>🌱</span>Conservation</button>
  </nav>

  <div class="sidebar-footer">
    BIOTROP AI Platform<br>
    From Data → Intelligence → Action<br>
    <small style="color:#f3f7f5; margin-top:5px; display:block;">(PHP Version)</small>
  </div>
</aside>

<main class="main">

<header class="topbar">
  <div style="display:flex;align-items:center;gap:12px">
    <button class="mobile-menu" id="mobileMenu">☰</button>
    <h2 id="pageTitle">Dashboard</h2>
  </div>
  <div class="status"><span class="dot"></span> System Online (PHP Backend)</div>
</header>

<!-- DASHBOARD -->
<section class="page active" id="dashboard">
  <div class="grid">
    <div class="card kpi col-3">
      <span class="emoji">💧</span>
      <div class="label">Micro Springs Monitored</div>
      <div class="value"><?php echo number_format($total_springs); ?></div>
      <div class="sub">+18 spring records this month</div>
    </div>
    <div class="card kpi col-3">
      <span class="emoji">🟢</span>
      <div class="label">Healthy Springs</div>
      <div class="value"><?php echo $healthy_percentage; ?>%</div>
      <div class="sub">MSHI ≥ 80</div>
    </div>
    <div class="card kpi col-3">
      <span class="emoji">⚠️</span>
      <div class="label">Warning</div>
      <div class="value"><?php echo $warning_percentage; ?>%</div>
      <div class="sub">Needs monitoring</div>
    </div>
    <div class="card kpi col-3">
      <span class="emoji">🚨</span>
      <div class="label">Critical</div>
      <div class="value"><?php echo $critical_percentage; ?>%</div>
      <div class="sub">Priority intervention</div>
    </div>

    <div class="card col-8">
      <div class="card-title">
        <h3>Micro Spring WebGIS</h3>
        <span class="badge info">LIVE MAP</span>
      </div>
      <div id="map"></div>
      <div class="map-legend">
        <span><i class="legend-dot" style="background:#42a85f"></i>Healthy</span>
        <span><i class="legend-dot" style="background:#e8a21b"></i>Warning</span>
        <span><i class="legend-dot" style="background:#d9534f"></i>Critical</span>
      </div>
    </div>

    <div class="card col-4">
      <div class="card-title">
        <h3>Micro Spring Health Index</h3>
        <span class="badge healthy">HEALTHY</span>
      </div>
      <div class="mshi">
        <div class="gauge"><div class="gauge-inner"><div><strong>78</strong><small>MSHI</small></div></div></div>
        <div>
          <b>Spring MS-025</b>
          <p style="font-size:13px;color:var(--muted)">Contoh skor kesehatan berdasarkan hidrologi, kualitas air, biodiversitas, tutupan lahan dan tekanan antropogenik.</p>
        </div>
      </div>
      <canvas id="healthChart" height="170"></canvas>
    </div>

    <div class="card col-7">
      <div class="card-title">
        <h3>Debit Mata Air — Trend</h3>
        <small>12 bulan</small>
      </div>
      <canvas id="flowChart" height="120"></canvas>
    </div>

    <div class="card col-5">
      <div class="card-title"><h3>AI Key Insights</h3></div>
      <div class="alert">📉 Tren debit menurun sekitar 15% pada beberapa mata air dalam periode pengamatan.</div>
      <div class="rec"><div class="rec-icon">🌳</div><div><b>Perlindungan catchment</b><br><small>Prioritaskan vegetasi pada recharge area.</small></div></div>
      <div class="rec"><div class="rec-icon">💧</div><div><b>Monitoring kualitas air</b><br><small>Periksa turbidity dan TDS secara berkala.</small></div></div>
      <div class="rec"><div class="rec-icon">🦋</div><div><b>Gunakan bioindikator</b><br><small>Tambahkan data biodiversitas untuk MSHI.</small></div></div>
    </div>
  </div>
</section>

<!-- SPRINGS -->
<section class="page" id="springs">
  <div class="grid">
    <div class="card col-12">
      <div class="card-title">
        <h3>Database Micro Springs</h3>
        <button class="btn" onclick="showPage('ai')">+ Tambah / Analisis Mata Air</button>
      </div>
      
      <!-- Kontrol Pagination Atas -->
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <div style="font-size: 13px; color: var(--muted);">
          Tampilkan 
          <select id="pageSize" onchange="changePageSize()" style="padding: 4px; border-radius: 4px; border: 1px solid #bccdc6; margin: 0 5px; cursor: pointer;">
            <option value="10">10</option>
            <option value="25">25</option>
            <option value="50">50</option>
          </select>
          data
        </div>
      </div>

      <table id="springTable">
        <thead><tr><th>ID</th><th>Nama</th><th>Lokasi</th><th>Debit</th><th>MSHI</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($springs as $s): ?>
            <?php 
                $status_label = ($s['status'] === 'healthy') ? 'HEALTHY' : (($s['status'] === 'warning') ? 'WARNING' : 'CRITICAL');
            ?>
            <tr>
              <td><b><?php echo $s['id']; ?></b></td>
              <td><?php echo $s['nama']; ?></td>
              <td><?php echo $s['lokasi']; ?></td>
              <td><?php echo $s['debit']; ?> L/s</td>
              <td><b><?php echo $s['mshi']; ?></b></td>
              <td><span class="badge <?php echo $s['status']; ?>"><?php echo $status_label; ?></span></td>
              <td><button class="btn secondary" onclick="analyzeExisting('<?php echo htmlspecialchars($s['nama'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($s['lokasi'], ENT_QUOTES); ?>', <?php echo $s['lat']; ?>, <?php echo $s['lng']; ?>, <?php echo $s['debit']; ?>)">Analisis</button></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      
      <!-- Kontrol Pagination Bawah -->
      <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px;">
        <div id="pageInfo" style="font-size: 13px; color: var(--muted);">Menampilkan 0 dari 0 data</div>
        <div id="paginationControls" style="display: flex; gap: 5px;"></div>
      </div>

    </div>
  </div>
</section>

<!-- WEBGIS -->
<section class="page" id="webgis">
  <div class="grid">
    <div class="card col-9">
      <div class="card-title"><h3>Micro Spring WebGIS</h3><span class="badge info">Spatial Intelligence</span></div>
      <div id="mapFull" style="height:560px;border-radius:12px;overflow:hidden"></div>
    </div>
    <div class="card col-3">
      <div class="card-title"><h3>Spatial Layers</h3></div>
      <label style="display:block;margin:12px 0"><input type="checkbox" checked> Mata air</label>
      <label style="display:block;margin:12px 0"><input type="checkbox" checked> Catchment</label>
      <label style="display:block;margin:12px 0"><input type="checkbox"> Tutupan lahan</label>
      <label style="display:block;margin:12px 0"><input type="checkbox"> Biodiversity</label>
      <label style="display:block;margin:12px 0"><input type="checkbox"> Risiko erosi</label>
      <hr style="border:0;border-top:1px solid var(--line)">
      <p style="font-size:12px;color:var(--muted)">Integrasi produksi dapat menggunakan PostGIS, GeoServer, ArcGIS REST API atau Google Earth Engine.</p>
    </div>
  </div>
</section>

<!-- AI -->
<section class="page" id="ai">
  <div class="grid">
    <div class="card col-7">
      <div class="card-title"><h3>AI Micro Spring Analyzer</h3><span class="badge info">Prototype</span></div>

      <div class="analyzer">
        <div style="font-size:42px">🛰️</div>
        <h3>Analisis Satelit Real-time (GEE)</h3>
        <p style="font-size:13px;color:var(--muted)">Memanggil Python API untuk mengukur kerapatan pohon (NDVI) dan kepadatan semen/bangunan (NDBI) di radius 1km.</p>
        
        <div style="margin:15px 0; padding:12px; background:#f5f9f7; border:1px solid #dce9e3; border-radius:8px;">
          <b style="display:block;margin-bottom:8px;font-size:14px;">Input Lokasi Otomatis</b>
          
          <div style="display:flex; gap:10px; margin-bottom:12px; flex-wrap:wrap;">
            <!-- Prioritas 1: Auto GPS -->
            <button class="btn secondary" style="flex:1;" onclick="getAutoGPS()">📍 Gunakan GPS Saat Ini</button>
            
            <!-- Prioritas 2: Auto EXIF Foto -->
            <label class="btn secondary" style="flex:1; text-align:center; cursor:pointer; margin:0;">
              📷 Upload Foto (EXIF)
              <input type="file" id="fotoMataAir" accept="image/jpeg, image/png" style="display:none;" onchange="extractEXIF(event)">
            </label>
          </div>
          
          <div class="form-grid" style="text-align:left;">
            <div class="field"><label>Latitude</label><input type="text" id="satLat" value="-6.61"></div>
            <div class="field"><label>Longitude</label><input type="text" id="satLng" value="106.80"></div>
          </div>
          
          <!-- Prioritas 3: Peta Mini (Geser Pin) -->
          <div style="margin-top:10px">
            <small style="color:var(--muted);display:block;margin-bottom:5px">Geser Pin Merah untuk mengatur lokasi manual (Backup)</small>
            <div id="miniMap" style="height:150px; border-radius:8px; z-index:1;"></div>
          </div>
        </div>
        
        <button class="btn" style="width:100%" onclick="analyzeWithSatellite()">Scan Satelit 1km</button>
        <div class="result" id="aiResult"></div>
      </div>
    </div>

    <div class="card col-5">
      <div class="card-title"><h3>Input Parameter MSHI</h3></div>
      <div class="form-grid">
        <div class="field"><label>Debit Score (0–100)</label><input id="f1" type="number" min="0" max="100" value="80"></div>
        <div class="field"><label>Water Quality (0–100)</label><input id="f2" type="number" min="0" max="100" value="85"></div>
        <div class="field"><label>Biodiversity (0–100)</label><input id="f3" type="number" min="0" max="100" value="75"></div>
        <div class="field"><label>Land Cover (0–100)</label><input id="f4" type="number" min="0" max="100" value="78"></div>
        <div class="field"><label>Climate Resilience (0–100)</label><input id="f5" type="number" min="0" max="100" value="70"></div>
        <div class="field"><label>Anthropogenic Pressure (0–100)</label><input id="f6" type="number" min="0" max="100" value="25"></div>
        <div class="field full"><button class="btn" onclick="calculateMSHI()">Calculate MSHI</button></div>
      </div>
      <div id="mshiResult" style="margin-top:18px;padding:14px;background:#f2f8f5;border-radius:10px">Masukkan parameter lalu klik Calculate MSHI.</div>
      
      <!-- Bukti Visual (Penguat) -->
      <div style="margin-top:20px; border-top:1px solid #dce9e3; padding-top:15px;">
        <h4 style="margin:0 0 5px 0; font-size:14px;">📸 Upload Foto Visual (Penguat)</h4>
        <p style="font-size:12px; color:var(--muted); margin-bottom:12px;">Unggah foto 4 arah mata angin di sekitar mata air sebagai pelengkap data lapangan.</p>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div style="border:1px dashed #bccdc6; padding:8px; border-radius:6px; text-align:center;">
            <small style="display:block; font-weight:bold; margin-bottom:5px;">Depan (Utara)</small>
            <input type="file" accept="image/*" style="font-size:11px; width:100%;">
          </div>
          <div style="border:1px dashed #bccdc6; padding:8px; border-radius:6px; text-align:center;">
            <small style="display:block; font-weight:bold; margin-bottom:5px;">Belakang (Selatan)</small>
            <input type="file" accept="image/*" style="font-size:11px; width:100%;">
          </div>
          <div style="border:1px dashed #bccdc6; padding:8px; border-radius:6px; text-align:center;">
            <small style="display:block; font-weight:bold; margin-bottom:5px;">Kiri (Barat)</small>
            <input type="file" accept="image/*" style="font-size:11px; width:100%;">
          </div>
          <div style="border:1px dashed #bccdc6; padding:8px; border-radius:6px; text-align:center;">
            <small style="display:block; font-weight:bold; margin-bottom:5px;">Kanan (Timur)</small>
            <input type="file" accept="image/*" style="font-size:11px; width:100%;">
          </div>
        </div>
      </div>

      <!-- Form Simpan Data -->
      <div style="margin-top:20px; border-top:1px solid #dce9e3; padding-top:15px;">
        <h4 style="margin:0 0 10px 0; font-size:14px;">💾 Simpan ke Database</h4>
        <div class="form-grid">
          <div class="field full"><label>Nama Mata Air</label><input type="text" id="saveNama" placeholder="Contoh: Mata Air Ciburial"></div>
          <div class="field full"><label>Lokasi / Desa</label><input type="text" id="saveLokasi" placeholder="Contoh: Desa Ciburial, Kab. Bandung"></div>
          <div class="field full"><button class="btn" style="background:#073f39" onclick="saveToDatabase()">Simpan Hasil Analisis</button></div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- BIODIVERSITY -->
<section class="page" id="biodiversity">
  <div class="grid">
    <div class="card col-8">
      <div class="card-title"><h3>Biodiversity Intelligence</h3></div>
      <canvas id="bioChart" height="150"></canvas>
    </div>
    <div class="card col-4">
      <div class="card-title"><h3>Indicator Species</h3></div>
      <div class="rec"><div class="rec-icon">🦋</div><div><b>Odonata</b><br><small>Indikator kualitas habitat perairan.</small></div></div>
      <div class="rec"><div class="rec-icon">🐸</div><div><b>Amphibia</b><br><small>Indikator kondisi mikrohabitat.</small></div></div>
      <div class="rec"><div class="rec-icon">🐦</div><div><b>Birds</b><br><small>Indikator struktur vegetasi.</small></div></div>
    </div>
  </div>
</section>

<!-- CONSERVATION -->
<section class="page" id="recommendation">
  <div class="grid">
    <div class="card col-12">
      <div class="card-title"><h3>AI Recommendation Engine</h3><span class="badge healthy">Conservation Action</span></div>
      <div class="workflow">
        <div class="workflow-step"><b>🔎</b>OBSERVE<br><small>Data</small></div>
        <div class="workflow-step"><b>🧠</b>UNDERSTAND<br><small>AI Analysis</small></div>
        <div class="workflow-step"><b>📈</b>PREDICT<br><small>Risk</small></div>
        <div class="workflow-step"><b>💡</b>RECOMMEND<br><small>Action</small></div>
        <div class="workflow-step"><b>🌱</b>CONSERVE<br><small>Intervention</small></div>
        <div class="workflow-step"><b>🔄</b>MONITOR<br><small>AI Learning</small></div>
      </div>
    </div>

    <div class="card col-6">
      <div class="card-title"><h3>Recommended Actions</h3></div>
      <div class="rec"><div class="rec-icon">🌳</div><div><b>Revegetasi daerah tangkapan</b><br><small>Prioritaskan area dengan tutupan vegetasi rendah.</small></div></div>
      <div class="rec"><div class="rec-icon">⛰️</div><div><b>Pengendalian erosi</b><br><small>Gunakan nature-based solution pada area rawan sedimentasi.</small></div></div>
      <div class="rec"><div class="rec-icon">🛡️</div><div><b>Buffer zone</b><br><small>Lindungi zona sekitar mata air dari tekanan antropogenik.</small></div></div>
      <div class="rec"><div class="rec-icon">👥</div><div><b>Citizen science</b><br><small>Libatkan masyarakat dalam pemantauan berkala.</small></div></div>
    </div>

    <div class="card col-6">
      <div class="card-title"><h3>Technology Stack</h3></div>
      <div class="item"><b>AI / ML</b><br><small>Random Forest, XGBoost, LSTM, CNN/ViT</small></div>
      <div class="item"><b>Geospatial</b><br><small>PostGIS, GeoServer, Leaflet, Google Earth Engine</small></div>
      <div class="item"><b>IoT</b><br><small>ESP32, LoRaWAN, sensor debit dan kualitas air</small></div>
      <div class="item"><b>Backend</b><br><small>PHP 8, MySQL, Python + FastAPI (untuk AI)</small></div>
    </div>
  </div>
</section>

</main>
      </div>

      <table id="springTable">
        <thead><tr><th>ID</th><th>Nama</th><th>Lokasi</th><th>Debit</th><th>MSHI</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($springs as $s): ?>
            <?php 
                $status_label = ($s['status'] === 'healthy') ? 'HEALTHY' : (($s['status'] === 'warning') ? 'WARNING' : 'CRITICAL');
            ?>
            <tr>
              <td><b><?php echo $s['id']; ?></b></td>
              <td><?php echo $s['nama']; ?></td>
              <td><?php echo $s['lokasi']; ?></td>
              <td><?php echo $s['debit']; ?> L/s</td>
              <td><b><?php echo $s['mshi']; ?></b></td>
              <td><span class="badge <?php echo $s['status']; ?>"><?php echo $status_label; ?></span></td>
              <td><button class="btn secondary" onclick="analyzeExisting('<?php echo htmlspecialchars($s['nama'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($s['lokasi'], ENT_QUOTES); ?>', <?php echo $s['lat']; ?>, <?php echo $s['lng']; ?>, <?php echo $s['debit']; ?>)">Analisis</button></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      
      <!-- Kontrol Pagination Bawah -->
      <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px;">
        <div id="pageInfo" style="font-size: 13px; color: var(--muted);">Menampilkan 0 dari 0 data</div>
        <div id="paginationControls" style="display: flex; gap: 5px;"></div>
      </div>

    </div>
  </div>
</section>

<!-- WEBGIS -->
<section class="page" id="webgis">
  <div class="grid">
    <div class="card col-9">
      <div class="card-title"><h3>Micro Spring WebGIS</h3><span class="badge info">Spatial Intelligence</span></div>
      <div id="mapFull" style="height:560px;border-radius:12px;overflow:hidden"></div>
    </div>
    <div class="card col-3">
      <div class="card-title"><h3>Spatial Layers</h3></div>
      <label style="display:block;margin:12px 0"><input type="checkbox" checked> Mata air</label>
      <label style="display:block;margin:12px 0"><input type="checkbox" checked> Catchment</label>
      <label style="display:block;margin:12px 0"><input type="checkbox"> Tutupan lahan</label>
      <label style="display:block;margin:12px 0"><input type="checkbox"> Biodiversity</label>
      <label style="display:block;margin:12px 0"><input type="checkbox"> Risiko erosi</label>
      <hr style="border:0;border-top:1px solid var(--line)">
      <p style="font-size:12px;color:var(--muted)">Integrasi produksi dapat menggunakan PostGIS, GeoServer, ArcGIS REST API atau Google Earth Engine.</p>
    </div>
  </div>
</section>

<!-- AI -->
<section class="page" id="ai">
  <div class="grid">
    <div class="card col-7">
      <div class="card-title"><h3>AI Micro Spring Analyzer</h3><span class="badge info">Prototype</span></div>

      <div class="analyzer">
        <div style="font-size:42px">🛰️</div>
        <h3>Analisis Satelit Real-time (GEE)</h3>
        <p style="font-size:13px;color:var(--muted)">Memanggil Python API untuk mengukur kerapatan pohon (NDVI) dan kepadatan semen/bangunan (NDBI) di radius 1km.</p>
        
        <div style="margin:15px 0; padding:12px; background:#f5f9f7; border:1px solid #dce9e3; border-radius:8px;">
          <b style="display:block;margin-bottom:8px;font-size:14px;">Input Lokasi Otomatis</b>
          
          <div style="display:flex; gap:10px; margin-bottom:12px; flex-wrap:wrap;">
            <!-- Prioritas 1: Auto GPS -->
            <button class="btn secondary" style="flex:1;" onclick="getAutoGPS()">📍 Gunakan GPS Saat Ini</button>
            
            <!-- Prioritas 2: Auto EXIF Foto -->
            <label class="btn secondary" style="flex:1; text-align:center; cursor:pointer; margin:0;">
              📷 Upload Foto (EXIF)
              <input type="file" id="fotoMataAir" accept="image/jpeg, image/png" style="display:none;" onchange="extractEXIF(event)">
            </label>
          </div>
          
          <div class="form-grid" style="text-align:left;">
            <div class="field"><label>Latitude</label><input type="text" id="satLat" value="-6.61"></div>
            <div class="field"><label>Longitude</label><input type="text" id="satLng" value="106.80"></div>
          </div>
          
          <!-- Prioritas 3: Peta Mini (Geser Pin) -->
          <div style="margin-top:10px">
            <small style="color:var(--muted);display:block;margin-bottom:5px">Geser Pin Merah untuk mengatur lokasi manual (Backup)</small>
            <div id="miniMap" style="height:150px; border-radius:8px; z-index:1;"></div>
          </div>
        </div>
        
        <button class="btn" style="width:100%" onclick="analyzeWithSatellite()">Scan Satelit 1km</button>
        <div class="result" id="aiResult"></div>
      </div>
    </div>

    <div class="card col-5">
      <div class="card-title"><h3>Input Parameter MSHI</h3></div>
      <div class="form-grid">
        <div class="field"><label>Debit Score (0–100)</label><input id="f1" type="number" min="0" max="100" value="80"></div>
        <div class="field"><label>Water Quality (0–100)</label><input id="f2" type="number" min="0" max="100" value="85"></div>
        <div class="field"><label>Biodiversity (0–100)</label><input id="f3" type="number" min="0" max="100" value="75"></div>
        <div class="field"><label>Land Cover (0–100)</label><input id="f4" type="number" min="0" max="100" value="78"></div>
        <div class="field"><label>Climate Resilience (0–100)</label><input id="f5" type="number" min="0" max="100" value="70"></div>
        <div class="field"><label>Anthropogenic Pressure (0–100)</label><input id="f6" type="number" min="0" max="100" value="25"></div>
        <div class="field full"><button class="btn" onclick="calculateMSHI()">Calculate MSHI</button></div>
      </div>
      <div id="mshiResult" style="margin-top:18px;padding:14px;background:#f2f8f5;border-radius:10px">Masukkan parameter lalu klik Calculate MSHI.</div>
      
      <!-- Bukti Visual (Penguat) -->
      <div style="margin-top:20px; border-top:1px solid #dce9e3; padding-top:15px;">
        <h4 style="margin:0 0 5px 0; font-size:14px;">📸 Upload Foto Visual (Penguat)</h4>
        <p style="font-size:12px; color:var(--muted); margin-bottom:12px;">Unggah foto 4 arah mata angin di sekitar mata air sebagai pelengkap data lapangan.</p>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div style="border:1px dashed #bccdc6; padding:8px; border-radius:6px; text-align:center;">
            <small style="display:block; font-weight:bold; margin-bottom:5px;">Depan (Utara)</small>
            <input type="file" accept="image/*" style="font-size:11px; width:100%;">
          </div>
          <div style="border:1px dashed #bccdc6; padding:8px; border-radius:6px; text-align:center;">
            <small style="display:block; font-weight:bold; margin-bottom:5px;">Belakang (Selatan)</small>
            <input type="file" accept="image/*" style="font-size:11px; width:100%;">
          </div>
          <div style="border:1px dashed #bccdc6; padding:8px; border-radius:6px; text-align:center;">
            <small style="display:block; font-weight:bold; margin-bottom:5px;">Kiri (Barat)</small>
            <input type="file" accept="image/*" style="font-size:11px; width:100%;">
          </div>
          <div style="border:1px dashed #bccdc6; padding:8px; border-radius:6px; text-align:center;">
            <small style="display:block; font-weight:bold; margin-bottom:5px;">Kanan (Timur)</small>
            <input type="file" accept="image/*" style="font-size:11px; width:100%;">
          </div>
        </div>
      </div>

      <!-- Form Simpan Data -->
      <div style="margin-top:20px; border-top:1px solid #dce9e3; padding-top:15px;">
        <h4 style="margin:0 0 10px 0; font-size:14px;">💾 Simpan ke Database</h4>
        <div class="form-grid">
          <div class="field full"><label>Nama Mata Air</label><input type="text" id="saveNama" placeholder="Contoh: Mata Air Ciburial"></div>
          <div class="field full"><label>Lokasi / Desa</label><input type="text" id="saveLokasi" placeholder="Contoh: Desa Ciburial, Kab. Bandung"></div>
          <div class="field full"><button class="btn" style="background:#073f39" onclick="saveToDatabase()">Simpan Hasil Analisis</button></div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- BIODIVERSITY -->
<section class="page" id="biodiversity">
  <div class="grid">
    <div class="card col-8">
      <div class="card-title"><h3>Biodiversity Intelligence</h3></div>
      <canvas id="bioChart" height="150"></canvas>
    </div>
    <div class="card col-4">
      <div class="card-title"><h3>Indicator Species</h3></div>
      <div class="rec"><div class="rec-icon">🦋</div><div><b>Odonata</b><br><small>Indikator kualitas habitat perairan.</small></div></div>
      <div class="rec"><div class="rec-icon">🐸</div><div><b>Amphibia</b><br><small>Indikator kondisi mikrohabitat.</small></div></div>
      <div class="rec"><div class="rec-icon">🐦</div><div><b>Birds</b><br><small>Indikator struktur vegetasi.</small></div></div>
    </div>
  </div>
</section>

<!-- CONSERVATION -->
<section class="page" id="recommendation">
  <div class="grid">
    <div class="card col-12">
      <div class="card-title"><h3>AI Recommendation Engine</h3><span class="badge healthy">Conservation Action</span></div>
      <div class="workflow">
        <div class="workflow-step"><b>🔎</b>OBSERVE<br><small>Data</small></div>
        <div class="workflow-step"><b>🧠</b>UNDERSTAND<br><small>AI Analysis</small></div>
        <div class="workflow-step"><b>📈</b>PREDICT<br><small>Risk</small></div>
        <div class="workflow-step"><b>💡</b>RECOMMEND<br><small>Action</small></div>
        <div class="workflow-step"><b>🌱</b>CONSERVE<br><small>Intervention</small></div>
        <div class="workflow-step"><b>🔄</b>MONITOR<br><small>AI Learning</small></div>
      </div>
    </div>

    <div class="card col-6">
      <div class="card-title"><h3>Recommended Actions</h3></div>
      <div class="rec"><div class="rec-icon">🌳</div><div><b>Revegetasi daerah tangkapan</b><br><small>Prioritaskan area dengan tutupan vegetasi rendah.</small></div></div>
      <div class="rec"><div class="rec-icon">⛰️</div><div><b>Pengendalian erosi</b><br><small>Gunakan nature-based solution pada area rawan sedimentasi.</small></div></div>
      <div class="rec"><div class="rec-icon">🛡️</div><div><b>Buffer zone</b><br><small>Lindungi zona sekitar mata air dari tekanan antropogenik.</small></div></div>
      <div class="rec"><div class="rec-icon">👥</div><div><b>Citizen science</b><br><small>Libatkan masyarakat dalam pemantauan berkala.</small></div></div>
    </div>

    <div class="card col-6">
      <div class="card-title"><h3>Technology Stack</h3></div>
      <div class="item"><b>AI / ML</b><br><small>Random Forest, XGBoost, LSTM, CNN/ViT</small></div>
      <div class="item"><b>Geospatial</b><br><small>PostGIS, GeoServer, Leaflet, Google Earth Engine</small></div>
      <div class="item"><b>IoT</b><br><small>ESP32, LoRaWAN, sensor debit dan kualitas air</small></div>
      <div class="item"><b>Backend</b><br><small>PHP 8, MySQL, Python + FastAPI (untuk AI)</small></div>
    </div>
  </div>
</section>

</main>
</div>

<script>
// Mengambil data dari PHP secara langsung
const points = <?php echo json_encode(array_map(function($s) {
    return [$s['lat'], $s['lng'], $s['id'], $s['status']];
}, $springs)); ?>;
</script>
<script src="assets/js/microspring.js"></script>

<!-- Global App Switcher -->
<div style="position:fixed; bottom:20px; right:20px; z-index:9999; background:rgba(255,255,255,0.9); backdrop-filter:blur(10px); padding:10px 15px; border-radius:30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); display:flex; flex-wrap:wrap; justify-content:center; max-width:calc(100vw - 40px); gap:10px; align-items:center; border:1px solid #e0e0e0; transition: 0.3s;" onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'">
  <span style="font-size:12px; font-weight:700; color:#555; margin-right:5px; text-transform:uppercase; letter-spacing:0.5px;">BIOTROP Apps</span>
  <a href="index.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#f0f4f8; color:#0056b3; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#0056b3'; this.style.color='#fff'" onmouseout="this.style.background='#f0f4f8'; this.style.color='#0056b3'">🍽️ SmartPlate</a>
  <a href="MicroSpring.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#e6f4ea; color:#137333; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#137333'; this.style.color='#fff'" onmouseout="this.style.background='#e6f4ea'; this.style.color='#137333'">💧 MicroSpring</a>
  <a href="1Village1Park.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#fce8e6; color:#c5221f; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#c5221f'; this.style.color='#fff'" onmouseout="this.style.background='#fce8e6'; this.style.color='#c5221f'">🌳 1Village1Park</a>
</div>

</body>
</html>
