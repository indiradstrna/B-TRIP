/* =========================
   NAVIGATION
========================= */
const pageNames = {
  dashboard:"Dashboard",
  springs:"Micro Springs",
  webgis:"WebGIS",
  ai:"AI Analysis",
  biodiversity:"Biodiversity Intelligence",
  recommendation:"Conservation"
};

function showPage(id){
  document.querySelectorAll(".page").forEach(p=>p.classList.remove("active"));
  document.getElementById(id).classList.add("active");

  document.querySelectorAll(".nav button").forEach(b=>{
    b.classList.toggle("active",b.dataset.page===id);
  });

  document.getElementById("pageTitle").textContent=pageNames[id];
  if(id==="webgis") setTimeout(initFullMap,100);
  if(id==="ai") setTimeout(initMiniMap,100);
}

document.querySelectorAll(".nav button").forEach(btn=>{
  btn.addEventListener("click",() => {
      showPage(btn.dataset.page);
      // Otomatis tutup sidebar di HP setelah klik menu
      document.getElementById("sidebar").classList.remove("open");
  });
});

document.getElementById("mobileMenu").addEventListener("click",()=>{
  document.getElementById("sidebar").classList.toggle("open");
});

/* =========================
   LEAFLET MAP
========================= */
let mainMap, fullMap;



function markerColor(status){
  return status==="healthy"?"#42a85f":status==="warning"?"#e8a21b":"#d9534f";
}

function addSpringMarkers(map){
  points.forEach(p=>{
    const icon=L.divIcon({
      className:"",
      html:`<div style="width:18px;height:18px;border-radius:50%;background:${markerColor(p[3])};border:3px solid white;box-shadow:0 2px 7px #555"></div>`,
      iconSize:[18,18],iconAnchor:[9,9]
    });
    L.marker([p[0],p[1]],{icon})
      .addTo(map)
      .bindPopup(`<b>${p[2]}</b><br>Status: ${p[3].toUpperCase()}<br><button onclick="showPage('ai')" style="margin-top:6px">Open AI Analysis</button>`);
  });
}

function initMainMap(){
  if(mainMap)return;
  mainMap=L.map("map").setView([-6.62,106.82],11);
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{
    attribution:"© OpenStreetMap contributors"
  }).addTo(mainMap);
  addSpringMarkers(mainMap);
}

function initFullMap(){
  if(fullMap){fullMap.invalidateSize();return}
  fullMap=L.map("mapFull").setView([-6.62,106.82],11);
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{
    attribution:"© OpenStreetMap contributors"
  }).addTo(fullMap);
  addSpringMarkers(fullMap);
}

/* =========================
   CHARTS
========================= */
new Chart(document.getElementById("healthChart"),{
  type:"radar",
  data:{
    labels:["Hydrology","Water Quality","Biodiversity","Land Cover","Climate","Pressure"],
    datasets:[{
      label:"MS-025",
      data:[82,86,74,79,71,76],
      fill:true,
      borderWidth:2
    }]
  },
  options:{plugins:{legend:{display:false}},scales:{r:{beginAtZero:true,max:100}}}
});

new Chart(document.getElementById("flowChart"),{
  type:"line",
  data:{
    labels:["Sep","Oct","Nov","Dec","Jan","Feb","Mar","Apr","May","Jun","Jul","Aug"],
    datasets:[{
      label:"Debit (L/s)",
      data:[1.42,1.51,1.47,1.39,1.35,1.28,1.21,1.18,1.14,1.08,1.02,.96],
      tension:.35,
      borderWidth:3,
      pointRadius:3
    }]
  },
  options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:false}}}
});

new Chart(document.getElementById("bioChart"),{
  type:"bar",
  data:{
    labels:["Flora","Birds","Amphibia","Odonata","Macroinvertebrate","Mammals"],
    datasets:[{
      label:"Observed taxa",
      data:[42,28,11,24,31,9],
      borderWidth:1
    }]
  },
  options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}
});

/* =========================
   3-TIER COORDINATE INPUT LOGIC
========================= */
let miniMap, miniMarker;

function initMiniMap() {
    if (miniMap) {
        miniMap.invalidateSize();
        return;
    }
    const startLat = parseFloat(document.getElementById("satLat").value) || -6.61;
    const startLng = parseFloat(document.getElementById("satLng").value) || 106.80;
    
    miniMap = L.map("miniMap").setView([startLat, startLng], 13);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap"
    }).addTo(miniMap);
    
    miniMarker = L.marker([startLat, startLng], { draggable: true }).addTo(miniMap);
    
    // Prioritas 3: Geser Pin Peta
    miniMarker.on("dragend", function(e) {
        const pos = e.target.getLatLng();
        document.getElementById("satLat").value = pos.lat.toFixed(6);
        document.getElementById("satLng").value = pos.lng.toFixed(6);
    });
}

function updateMiniMapPin(lat, lng) {
    if (miniMap && miniMarker) {
        miniMarker.setLatLng([lat, lng]);
        miniMap.setView([lat, lng], 13);
    }
}

// Prioritas 1: Auto GPS
function getAutoGPS() {
    if (navigator.geolocation) {
        document.getElementById("satLat").value = "Mengambil...";
        document.getElementById("satLng").value = "Mengambil...";
        navigator.geolocation.getCurrentPosition((position) => {
            const lat = position.coords.latitude.toFixed(6);
            const lng = position.coords.longitude.toFixed(6);
            document.getElementById("satLat").value = lat;
            document.getElementById("satLng").value = lng;
            updateMiniMapPin(lat, lng);
            alert("✅ Lokasi GPS berhasil didapatkan!");
        }, (error) => {
            alert("❌ Gagal mendapatkan lokasi GPS. Cek izin browser Anda.");
            document.getElementById("satLat").value = "-6.61";
            document.getElementById("satLng").value = "106.80";
        });
    } else {
        alert("Browser Anda tidak mendukung GPS.");
    }
}

// Prioritas 2: Auto EXIF
function convertDMSToDD(degrees, minutes, seconds, direction) {
    let dd = degrees + minutes/60 + seconds/(60*60);
    if (direction == "S" || direction == "W") dd = dd * -1; // Don't do anything for N or E
    return dd;
}

function extractEXIF(event) {
    const file = event.target.files[0];
    if (file && window.EXIF) {
        EXIF.getData(file, function() {
            const latDMS = EXIF.getTag(this, "GPSLatitude");
            const latRef = EXIF.getTag(this, "GPSLatitudeRef");
            const lngDMS = EXIF.getTag(this, "GPSLongitude");
            const lngRef = EXIF.getTag(this, "GPSLongitudeRef");
            
            if (latDMS && lngDMS) {
                const lat = convertDMSToDD(latDMS[0], latDMS[1], latDMS[2], latRef).toFixed(6);
                const lng = convertDMSToDD(lngDMS[0], lngDMS[1], lngDMS[2], lngRef).toFixed(6);
                document.getElementById("satLat").value = lat;
                document.getElementById("satLng").value = lng;
                updateMiniMapPin(lat, lng);
                alert("✅ Koordinat berhasil diekstrak dari foto!");
            } else {
                alert("❌ Foto ini tidak memiliki data lokasi (EXIF GPS). Silakan gunakan GPS atau geser pin peta.");
            }
        });
    }
}

/* =========================
   GEE SATELLITE API CALL
========================= */
async function analyzeWithSatellite() {
    const lat = document.getElementById("satLat").value;
    const lng = document.getElementById("satLng").value;
    const resultDiv = document.getElementById("aiResult");
    
    resultDiv.style.display = "block";
    resultDiv.innerHTML = `<b>Menghubungi Satelit Landsat 8... 🛰️</b><br><small>Menganalisis radius 1km, mohon tunggu beberapa detik...</small>`;

    try {
        // Panggil API Python kita
        const response = await fetch(`proxy_gee.php?action=microspring&lat=${lat}&lng=${lng}`);
        const data = await response.json();

        if (data.status === "success") {
            const ndvi = data.data.ndvi;
            const ndbi = data.data.ndbi;
            const lse = data.data.lse;
            const climateScore = data.data.climate_score; // Menangkap skor iklim dari Python
            
            // Konversi Kelvin ke Celcius untuk LSE (Suhu Permukaan Bumi)
            const celsius = (lse - 273.15).toFixed(1);

            // Logika Sederhana Kesehatan berdasarkan NDBI dan NDVI
            let kesehatan = "CRITICAL 🔴";
            if(ndvi > 0.4 && ndbi < 0) kesehatan = "HEALTHY 🟢";
            else if (ndvi > 0.2) kesehatan = "WARNING 🟡";

            // Update form MSHI secara Otomatis
            document.getElementById("f4").value = Math.min(Math.max(ndvi * 100, 0), 100).toFixed(0); // Land cover dari NDVI
            
            // Cek apakah elemen f5 (Climate Resilience) ada
            const f5 = document.getElementById("f5");
            if(f5 && climateScore !== undefined) {
                 f5.value = climateScore.toFixed(0); 
            }
            
            document.getElementById("f6").value = Math.min(Math.max((ndbi + 1) * 50, 0), 100).toFixed(0); // Pressure dari NDBI

            // Tampilkan hasil beserta SATUAN / Keterangannya
            resultDiv.innerHTML = `
                <b>Hasil Analisis Satelit (Radius 1km)</b>
                <div style="margin-top:8px">
                    🌱 <strong>Vegetasi (NDVI):</strong> ${ndvi} <small><i>(Indeks -1 s/d 1)</i></small>
                    <br><small>(${ndvi > 0.4 ? 'Lebat/Hutan' : (ndvi > 0.1 ? 'Semak/Rumput' : 'Gersang')})</small>
                </div>
                <div style="margin-top:6px">
                    🏘️ <strong>Tekanan Pemukiman (NDBI):</strong> ${ndbi} <small><i>(Indeks -1 s/d 1)</i></small>
                    <br><small>(${ndbi > 0 ? 'Tinggi/Banyak Bangunan' : 'Aman/Alami'})</small>
                </div>
                <div style="margin-top:6px">
                    🌡️ <strong>Thermal / Suhu Permukaan (LSE):</strong> ${lse} K / <b>${celsius} °C</b>
                    <br><small>(Skor Ketahanan Iklim: ${climateScore ? climateScore.toFixed(0) : 'N/A'}/100)</small>
                </div>
                <div style="margin-top:10px; padding:10px; background:#e8f1ee; border-radius:8px;">
                    Prediksi Kondisi Permukaan: <strong>${kesehatan}</strong>
                </div>
                <div style="margin-top:8px;font-size:12px;color:var(--muted)">
                    * Nilai Land Cover, Climate Resilience, dan Anthropogenic Pressure di Kalkulator MSHI (kanan) telah diperbarui otomatis.
                </div>
            `;
        } else {
            resultDiv.innerHTML = `<b style="color:red">Error:</b> ${data.message}`;
        }
    } catch (error) {
        resultDiv.innerHTML = `<b style="color:red">Gagal terhubung. Pastikan gee_api.py sedang berjalan.</b>`;
    }
}

/* =========================
   MSHI CALCULATOR
========================= */
function calculateMSHI(){
  const debit=+document.getElementById("f1").value||0;
  const water=+document.getElementById("f2").value||0;
  const bio=+document.getElementById("f3").value||0;
  const land=+document.getElementById("f4").value||0;
  const climate=+document.getElementById("f5").value||0;
  const pressure=+document.getElementById("f6").value||0;

  // Pressure dibalik: tekanan tinggi = kondisi lebih buruk.
  const score =
    debit*.25 +
    water*.20 +
    bio*.15 +
    land*.15 +
    climate*.10 +
    (100-pressure)*.15;

  let status,cls;
  if(score>=80){status="HEALTHY";cls="healthy"}
  else if(score>=60){status="WARNING";cls="warning"}
  else if(score>=40){status="DEGRADED";cls="warning"}
  else{status="CRITICAL";cls="danger"}

  document.getElementById("mshiResult").innerHTML=`
    <div style="display:flex;justify-content:space-between;align-items:center">
      <div>
        <small>Micro Spring Health Index</small>
        <div style="font-size:34px;font-weight:800;margin-top:5px">${score.toFixed(1)}</div>
      </div>
      <span class="badge ${cls}">${status}</span>
    </div>
    <p style="font-size:12px;color:#6c7d79;margin-bottom:0">
      Formula prototype: Hydrology 25% + Water Quality 20% + Biodiversity 15% +
      Land Cover 15% + Climate 10% + (100 − Anthropogenic Pressure) 15%.
    </p>`;
    
  // Simpan nilai ke elemen dataset agar bisa dibaca oleh saveToDatabase()
  document.getElementById("mshiResult").dataset.score = score.toFixed(1);
  document.getElementById("mshiResult").dataset.status = status.toLowerCase();
}

/* =========================
   SIMPAN KE DATABASE
========================= */
function saveToDatabase() {
    const nama = document.getElementById("saveNama").value;
    const lokasi = document.getElementById("saveLokasi").value;
    
    const debit = document.getElementById("f1").value;
    const lat = document.getElementById("satLat").value;
    const lng = document.getElementById("satLng").value;
    
    const mshiResult = document.getElementById("mshiResult");
    const mshi = mshiResult.dataset.score;
    const status = mshiResult.dataset.status;

    if (!nama || !lokasi) {
        alert("⚠️ Mohon isi Nama Mata Air dan Lokasi terlebih dahulu!");
        return;
    }
    if (!mshi) {
        alert("⚠️ Silakan klik 'Calculate MSHI' terlebih dahulu sebelum menyimpan!");
        return;
    }

    const formData = new FormData();
    formData.append('action', 'save_microspring');
    formData.append('nama', nama);
    formData.append('lokasi', lokasi);
    formData.append('debit', debit);
    formData.append('mshi', mshi);
    formData.append('status', status);
    formData.append('lat', lat);
    formData.append('lng', lng);

    fetch('MicroSpring.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            alert("✅ Data Mata Air berhasil disimpan ke Database!");
            location.reload(); // Refresh halaman untuk melihat data baru di tabel
        } else {
            alert("❌ Gagal menyimpan data: " + data.message);
        }
    })
    .catch(error => {
        alert("❌ Terjadi kesalahan koneksi saat menyimpan data.");
    });
}

/* Initialize dashboard map and pagination after page loads */
window.addEventListener("load", () => {
    initMainMap();
    initPagination();
});

/* =========================
   PAGINATION DATABASE MATA AIR
========================= */
let currentPage = 1;
let rowsPerPage = 10;
let tableRows = [];

function initPagination() {
    const table = document.getElementById("springTable");
    if (!table) return;
    
    const tbody = table.querySelector("tbody");
    if (!tbody) return;
    
    tableRows = Array.from(tbody.querySelectorAll("tr"));
    
    if (tableRows.length === 0) return;
    
    // Pastikan ukuran page sesuai dengan dropdown awal
    const select = document.getElementById("pageSize");
    if (select) rowsPerPage = parseInt(select.value, 10);
    
    renderTable();
}

function renderTable() {
    const totalRows = tableRows.length;
    const totalPages = Math.ceil(totalRows / rowsPerPage) || 1;
    
    if (currentPage < 1) currentPage = 1;
    if (currentPage > totalPages) currentPage = totalPages;
    
    const startIdx = (currentPage - 1) * rowsPerPage;
    const endIdx = startIdx + rowsPerPage;
    
    // Menyembunyikan/menampilkan baris menggunakan CSS (menghindari glitch/reload)
    tableRows.forEach((row, index) => {
        if (index >= startIdx && index < endIdx) {
            row.style.display = ""; // Tampil
        } else {
            row.style.display = "none"; // Sembunyi
        }
    });
    
    const info = document.getElementById("pageInfo");
    if (info) {
        const endShow = Math.min(endIdx, totalRows);
        info.innerHTML = `Menampilkan ${totalRows > 0 ? startIdx + 1 : 0} hingga ${endShow} dari total ${totalRows} data`;
    }
    
    renderPaginationControls(totalPages);
}

function renderPaginationControls(totalPages) {
    const container = document.getElementById("paginationControls");
    if (!container) return;
    
    container.innerHTML = "";
    
    const btnPrev = document.createElement("button");
    btnPrev.className = "btn secondary";
    btnPrev.style.padding = "4px 8px";
    btnPrev.style.fontSize = "12px";
    btnPrev.innerHTML = "Prev";
    btnPrev.disabled = (currentPage === 1);
    btnPrev.onclick = () => { currentPage--; renderTable(); };
    container.appendChild(btnPrev);
    
    for (let i = 1; i <= totalPages; i++) {
        const btn = document.createElement("button");
        btn.className = "btn " + (i === currentPage ? "" : "secondary"); 
        btn.style.padding = "4px 10px";
        btn.style.fontSize = "12px";
        btn.innerHTML = i;
        btn.onclick = () => { currentPage = i; renderTable(); };
        container.appendChild(btn);
    }
    
    const btnNext = document.createElement("button");
    btnNext.className = "btn secondary";
    btnNext.style.padding = "4px 8px";
    btnNext.style.fontSize = "12px";
    btnNext.innerHTML = "Next";
    btnNext.disabled = (currentPage === totalPages);
    btnNext.onclick = () => { currentPage++; renderTable(); };
    container.appendChild(btnNext);
}

function changePageSize() {
    const select = document.getElementById("pageSize");
    if (select) {
        rowsPerPage = parseInt(select.value, 10);
        currentPage = 1; 
        renderTable();
    }
}

/* =========================
   ANALISIS MATA AIR YANG SUDAH ADA
========================= */
function analyzeExisting(nama, lokasi, lat, lng, debit) {
    showPage('ai');
    document.getElementById("satLat").value = lat;
    document.getElementById("satLng").value = lng;
    document.getElementById("saveNama").value = nama;
    document.getElementById("saveLokasi").value = lokasi;
    document.getElementById("f1").value = debit;
    
    setTimeout(() => {
        updateMiniMapPin(lat, lng);
        analyzeWithSatellite();
    }, 500);
}