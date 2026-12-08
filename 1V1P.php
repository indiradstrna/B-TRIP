<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>BIOTROP AI — One Village One Park | REI Intelligence</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="assets/css/1V1P.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>
<header>
  <div class="logo"><img src="assets/files/LogoBio.png" alt="BIOTROP Logo" style="width:42px; height:42px; border-radius:12px; object-fit:contain; background:white; padding:4px;"><div><h1>BIOTROP AI — ONE VILLAGE ONE PARK</h1><small>Remote Sensing Ecological Intelligence Platform</small></div></div>
  <nav>
    <button onclick="go('input')">Data</button><button onclick="go('indices')">Indices</button><button onclick="go('rei')">REI</button><button onclick="go('distance')">Spatial</button><button onclick="go('recommend')">Action</button>
  </nav>
</header>

<section class="hero"><div class="heroInner">
  <span class="eyebrow">AI • REMOTE SENSING • GIS • ECOLOGICAL PLANNING</span>
  <h2>One Village.<br><span>One Park. One Ecological Intelligence.</span></h2>
  <p>Prototype web application untuk menilai kondisi ekologis desa menggunakan <b>Remote Sensing Ecological Index (REI)</b>, mengintegrasikan NDVI/EVI, NDBI, LST, NDWI dan spatial distance analysis untuk menentukan prioritas lokasi taman desa, ruang terbuka hijau, koridor ekologis dan intervensi berbasis Nature-based Solutions.</p>
</div></section>

<main>
<section id="input" class="card">
  <h3>1. DATA INPUT & STUDY AREA</h3>
  <div class="controls">
    <div class="control"><label>Desa / Village</label><select id="village"><option>Caringin — Bogor</option><option>Cijeruk — Bogor</option><option>Megamendung — Bogor</option><option>Custom Village</option></select></div>
    <div class="control"><label>Remote Sensing</label><select id="sensor"><option>Sentinel-2 + Landsat 8/9</option><option>Sentinel-2</option><option>Landsat 8/9</option><option>Upload raster sendiri</option></select></div>
    <div class="control"><label>Analysis Year</label><select><option>2026</option><option>2025</option><option>2024</option><option>2023</option></select></div>
    <div class="control"><label>Park Target Area</label><input id="parkArea" type="number" value="0.5" min="0.1" step="0.1"><small> ha minimum planning target</small></div>
  </div>
  <div class="actions">
    <button class="btn primary" onclick="runAnalysis()">▶ Run AI Ecological Analysis</button>
    <button class="btn blue" onclick="simulateRaster()">＋ Simulate Raster Layers</button>
    <button class="btn light" onclick="resetDashboard()">Reset</button>
  </div>
  <div id="status" class="status"></div>
</section>

<section class="card wide">
  <h3>2. SPATIAL STUDY AREA & ONE VILLAGE ONE PARK MAP</h3>
  <div id="map"></div>
  <p class="mapNote">Peta pada prototype ini menggunakan Leaflet/OpenStreetMap. Untuk produksi, layer batas desa, raster indeks, DEM, jalan, sungai, fasilitas publik dan tutupan lahan dapat dihubungkan melalui WMS/WMTS/GeoJSON/Cloud Optimized GeoTIFF.</p>
</section>

<section id="indices" class="card wide">
  <h3>3. REMOTE SENSING ECOLOGICAL INDICES</h3>
  
  <div class="pillarGrid" style="display:grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 15px;">
    <!-- Pilar 1: Biodiversitas -->
    <div class="card" style="padding:15px; background:#fff; border:1px solid #eee; border-radius:8px;">
      <h4 style="color:var(--primary); margin-bottom:10px;">1. Kualitas Biodiversitas</h4>
      <img id="imgBio" src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" style="width:100%; height:auto; aspect-ratio:1/1; object-fit:contain; border-radius:8px; background:#e9ecef; border: 1px solid #ccc;">
      <div style="margin-top:15px; font-size:14px; line-height:1.6;">
         <div style="display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding-bottom:4px;"><span>🌳 NDVI (Vegetasi):</span> <strong id="val_ndvi">0.0</strong></div>
         <div style="display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding-bottom:4px; padding-top:4px;"><span>🌿 EVI (Kesehatan):</span> <strong id="val_evi">0.0</strong></div>
         <div style="display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding-bottom:4px; padding-top:4px;"><span>🌱 MSAVI (Kerapatan):</span> <strong id="val_msavi">0.0</strong></div>
         <div style="display:flex; justify-content:space-between; padding-top:4px;"><span>🦅 NBR (Habitat):</span> <strong id="val_nbr">0.0</strong></div>
      </div>
      <div style="margin-top:15px; padding:10px; background:#f0f8ff; text-align:center; border-radius:5px;">
         <strong>Kategori:</strong> <span id="status_bio" style="font-weight:bold; color:#176b4d;">Menunggu Data</span>
      </div>
    </div>
    
    <!-- Pilar 2: LST -->
    <div class="card" style="padding:15px; background:#fff; border:1px solid #eee; border-radius:8px;">
      <h4 style="color:#ca0020; margin-bottom:10px;">2. Kualitas Lingkungan (LST)</h4>
      <img id="imgLst" src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" style="width:100%; height:auto; aspect-ratio:1/1; object-fit:contain; border-radius:8px; background:#e9ecef; border: 1px solid #ccc;">
      <div style="margin-top:15px; font-size:14px; line-height:1.6;">
         <div style="display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding-bottom:4px;"><span>🌡 LST (Suhu):</span> <strong id="val_lst">0.0 °C</strong></div>
         <div style="display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding-bottom:4px; padding-top:4px;"><span>🏘 NDBI (Tekanan Beton):</span> <strong id="val_ndbi">0.0</strong></div>
         <div style="display:flex; justify-content:space-between; padding-top:4px;"><span>💧 NDWI (Kelembaban):</span> <strong id="val_ndwi">0.0</strong></div>
      </div>
      <div style="margin-top:15px; padding:10px; background:#fff5f5; text-align:center; border-radius:5px;">
         <strong>Kategori:</strong> <span id="status_lst" style="font-weight:bold; color:#ca0020;">Menunggu Data</span>
      </div>
    </div>
  
    <!-- Pilar 3: Karbon -->
    <div class="card" style="padding:15px; background:#fff; border:1px solid #eee; border-radius:8px;">
      <h4 style="color:#00441b; margin-bottom:10px;">3. Potensi Serapan Karbon</h4>
      <img id="imgCarbon" src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" style="width:100%; height:auto; aspect-ratio:1/1; object-fit:contain; border-radius:8px; background:#e9ecef; border: 1px solid #ccc;">
      <div style="margin-top:15px; font-size:14px; line-height:1.6;">
         <div style="display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding-bottom:4px;"><span>🍃 LAI (Leaf Area):</span> <strong id="val_lai">0.0</strong></div>
         <div style="display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding-bottom:4px; padding-top:4px;"><span>🪵 AGB (Biomassa):</span> <strong id="val_agb">0.0 t/ha</strong></div>
         <div style="display:flex; justify-content:space-between; padding-top:4px;"><span>☁️ Karbon (C):</span> <strong id="val_carbon">0.0 tC/ha</strong></div>
      </div>
      <div style="margin-top:15px; padding:10px; background:#f5fff5; text-align:center; border-radius:5px;">
         <strong>Kategori:</strong> <span id="status_carbon" style="font-weight:bold; color:#00441b;">Menunggu Data</span>
      </div>
    </div>
  </div>
</section>

<section id="rei" class="grid">
  <div class="card">
    <h3>4. AI REMOTE SENSING ECOLOGICAL INDEX (REI)</h3>
    <div class="rei">
      <div class="ring" id="reiRing"><div id="reiScore">72</div></div>
      <div><h4 id="reiClass">MODERATE–GOOD ECOLOGICAL CONDITION</h4><p style="color:var(--muted);line-height:1.55">Prototype scoring normalizes each index to 0–100, reverses pressure indicators (NDBI & LST), then combines them using configurable weights.</p></div>
    </div>
    <div class="metricGrid" style="margin-top:18px">
      <div class="metric"><b>72</b><span>REI Score</span></div><div class="metric"><b>74</b><span>Vegetation</span></div><div class="metric"><b>68</b><span>Moisture</span></div><div class="metric"><b>59</b><span>Thermal</span></div><div class="metric"><b>63</b><span>Land Pressure</span></div>
    </div>
  </div>
  <div class="card">
    <h3>5. REI WEIGHTING MODEL</h3>
    <div class="layers">
      <div class="layer"><span>NDVI / EVI</span><div class="bar"><div class="fill green" style="width:30%"></div></div><b>30%</b></div>
      <div class="layer"><span>NDWI</span><div class="bar"><div class="fill green" style="width:20%"></div></div><b>20%</b></div>
      <div class="layer"><span>LST (inverse)</span><div class="bar"><div class="fill orange" style="width:20%"></div></div><b>20%</b></div>
      <div class="layer"><span>NDBI (inverse)</span><div class="bar"><div class="fill orange" style="width:15%"></div></div><b>15%</b></div>
      <div class="layer"><span>Spatial distance</span><div class="bar"><div class="fill green" style="width:15%"></div></div><b>15%</b></div>
    </div>
    <div class="actions"><button class="btn light" onclick="showToast('Weight model dapat dikalibrasi berdasarkan literatur, expert judgement, AHP atau training data lapangan.')">⚙ Calibrate Weights</button></div>
  </div>
</section>

<section id="distance" class="card wide">
  <h3>6. SPATIAL DISTANCE & ACCESSIBILITY ANALYSIS</h3>
  <p style="color:var(--muted)">Analisis jarak membantu mencari lokasi park yang tidak hanya ekologis tetapi juga mudah diakses masyarakat.</p>
  <div class="distance">
    <div class="dist"><b>320 m</b><small>Rata-rata jarak ke permukiman</small></div>
    <div class="dist"><b>180 m</b><small>Jarak ke jalan lokal</small></div>
    <div class="dist"><b>460 m</b><small>Jarak ke sekolah</small></div>
    <div class="dist"><b>210 m</b><small>Jarak ke sungai / waterbody</small></div>
  </div>
  <div class="card" style="margin-top:14px;background:#f8fcfa">
    <h4>Multi-Criteria Site Suitability</h4>
    <div class="layers">
      <div class="layer"><span>High REI</span><div class="bar"><div class="fill green" style="width:88%"></div></div><b>88</b></div>
      <div class="layer"><span>Accessibility</span><div class="bar"><div class="fill green" style="width:79%"></div></div><b>79</b></div>
      <div class="layer"><span>Water proximity</span><div class="bar"><div class="fill green" style="width:73%"></div></div><b>73</b></div>
      <div class="layer"><span>Low built-up pressure</span><div class="bar"><div class="fill orange" style="width:67%"></div></div><b>67</b></div>
    </div>
  </div>
</section>

<section id="recommend" class="card wide">
  <h3>7. AI RECOMMENDATION ENGINE — ONE VILLAGE ONE PARK</h3>
  <div class="recs">
    <div class="rec"><div class="icon">🌳</div><h4>Ecological Park</h4><p>Prioritaskan area dengan REI tinggi dan vegetasi baik sebagai core green area serta habitat biodiversitas lokal.</p></div>
    <div class="rec"><div class="icon">💧</div><h4>Rain Garden</h4><p>Lokasi dekat drainase/waterbody dapat diarahkan menjadi rain garden, bioretention dan retention landscape.</p></div>
    <div class="rec"><div class="icon">🌿</div><h4>Urban Biodiversity</h4><p>Gunakan tanaman lokal untuk membangun habitat penyerbuk, burung dan mikroorganisme tanah.</p></div>
    <div class="rec"><div class="icon">🚶</div><h4>Green Accessibility</h4><p>Hubungkan park dengan jalan, sekolah dan permukiman melalui green corridor dan jalur pedestrian.</p></div>
    <div class="rec"><div class="icon">🌡️</div><h4>Heat Mitigation</h4><p>Area dengan LST tinggi dan NDBI tinggi menjadi kandidat intervensi peneduh, tree canopy dan permeable surface.</p></div>
    <div class="rec"><div class="icon">📡</div><h4>Monitor & Learn</h4><p>Bangun monitoring berkala menggunakan Sentinel/Landsat, IoT mikroklimat dan citizen science.</p></div>
  </div>
  <div class="actions">
    <button class="btn primary" onclick="showToast('Rekomendasi prioritas dibuat berdasarkan prototype REI + distance suitability.')">Generate Priority Sites</button>
    <button class="btn blue" onclick="downloadCSV()">Export Analysis CSV</button>
  </div>
</section>

<section class="card wide">
  <h3>8. DATA → AI → SPATIAL DECISION → ACTION</h3>
  <div class="metricGrid">
    <div class="metric"><b>01</b><span>Satellite Data<br>Sentinel / Landsat</span></div>
    <div class="metric"><b>02</b><span>Index Extraction<br>NDVI/EVI/NDBI/LST/NDWI</span></div>
    <div class="metric"><b>03</b><span>REI Modeling<br>Normalization + Weighting</span></div>
    <div class="metric"><b>04</b><span>Distance Analysis<br>Accessibility + Proximity</span></div>
    <div class="metric"><b>05</b><span>AI Recommendation<br>One Village One Park</span></div>
  </div>
</section>
</main>
<footer><div><b>SEAMEO BIOTROP</b><br>BIOTROP AI — One Village One Park</div><div>Remote Sensing • GIS • AI • Biodiversity • Nature-based Solutions</div></footer>

<script src="assets/js/1V1P.js"></script>

<!-- Global App Switcher -->
<div style="position:fixed; bottom:20px; right:20px; z-index:9999; background:rgba(255,255,255,0.9); backdrop-filter:blur(10px); padding:10px 15px; border-radius:30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); display:flex; flex-wrap:wrap; justify-content:center; max-width:calc(100vw - 40px); gap:10px; align-items:center; border:1px solid #e0e0e0; transition: 0.3s;" onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'">
  <span style="font-size:12px; font-weight:700; color:#555; margin-right:5px; text-transform:uppercase; letter-spacing:0.5px;">BIOTROP Apps</span>
  <a href="index.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#f0f4f8; color:#0056b3; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#0056b3'; this.style.color='#fff'" onmouseout="this.style.background='#f0f4f8'; this.style.color='#0056b3'">🍽️ SmartPlate</a>
  <a href="MicroSpring.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#e6f4ea; color:#137333; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#137333'; this.style.color='#fff'" onmouseout="this.style.background='#e6f4ea'; this.style.color='#137333'">💧 MicroSpring</a>
  <a href="1V1P.php" style="text-decoration:none; padding:6px 12px; border-radius:20px; background:#fce8e6; color:#c5221f; font-weight:600; font-size:13px; transition:0.2s;" onmouseover="this.style.background='#c5221f'; this.style.color='#fff'" onmouseout="this.style.background='#fce8e6'; this.style.color='#c5221f'">🌳 1Village1Park</a>
</div>

</body>
</html>
