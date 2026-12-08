let map, villageLayer, candidateLayer, imageOverlayLayer;
function initMap(){
  map=L.map('map').setView([-6.67,106.82],13);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap contributors'}).addTo(map);
  villageLayer=L.polygon([[-6.64,106.79],[-6.64,106.86],[-6.70,106.86],[-6.70,106.79]],{color:'#176b4d',weight:2,fillOpacity:.08}).addTo(map).bindPopup('<b>Study Area</b><br>One Village One Park');
  
  candidateLayer = L.layerGroup().addTo(map);
  const pts=[[-6.657,106.805],[-6.666,106.825],[-6.676,106.839],[-6.686,106.815],[-6.648,106.842]];
  pts.forEach((p,i)=>L.circleMarker(p,{radius:9,fillOpacity:.8,color:'#174f7d'}).addTo(candidateLayer).bindPopup('<b>Candidate Park '+(i+1)+'</b><br>Suitability: '+(88-i*6)+'/100'));
}
function runAnalysis(){
  const st=document.getElementById('status');st.style.display='block';
  st.textContent='🤖 AI processing: preprocessing → spectral indices → normalization → REI → distance analysis → site suitability...';
  setTimeout(()=>{st.textContent='✅ Analysis completed. Prototype results are ready. Replace simulated values with real raster processing for operational deployment.';showToast('Ecological intelligence analysis selesai.');},1300);
}
async function simulateRaster(){
  const st=document.getElementById('status');
  st.style.display='block';
  st.textContent='🛰️ Menghubungi Google Earth Engine...';
  
  try {
    // Ambil nilai desa dari dropdown
    const selectedVillage = document.getElementById('village').value;
    let lat, lng;
    
    // Tentukan koordinat berdasarkan desa yang dipilih
    if (selectedVillage === "Caringin — Bogor") {
      lat = -6.696; lng = 106.815;
    } else if (selectedVillage === "Cijeruk — Bogor") {
      lat = -6.670; lng = 106.820;
    } else if (selectedVillage === "Megamendung — Bogor") {
      lat = -6.640; lng = 106.900;
    } else {
      // Custom Village: Ambil dari pusat peta saat ini
      const center = map.getCenter();
      lat = parseFloat(center.lat.toFixed(5));
      lng = parseFloat(center.lng.toFixed(5));
    }
    
    // Geser peta ke lokasi desa yang dipilih
    map.flyTo([lat, lng], 13);
    
    // Hapus kotak polygon dan titik lama
    if (villageLayer) map.removeLayer(villageLayer);
    if (candidateLayer) candidateLayer.clearLayers();
    
    // Buat ulang kotak area desa berdasarkan titik lat/lng (radius kira-kira 3km / 0.03 derajat)
    const offset = 0.03;
    villageLayer = L.polygon([
      [lat - offset, lng - offset],
      [lat - offset, lng + offset],
      [lat + offset, lng + offset],
      [lat + offset, lng - offset]
    ], {color:'#176b4d',weight:2,fillOpacity:.08}).addTo(map).bindPopup('<b>Study Area</b><br>One Village One Park');
    
    // Buat marker kandidat taman baru di sekitar titik tersebut
    const pts = [
      [lat + 0.013, lng - 0.015],
      [lat + 0.004, lng + 0.005],
      [lat - 0.006, lng + 0.019],
      [lat - 0.016, lng - 0.005],
      [lat + 0.022, lng + 0.022]
    ];
    pts.forEach((p,i)=>L.circleMarker(p,{radius:9,fillOpacity:.8,color:'#174f7d'}).addTo(candidateLayer).bindPopup('<b>Candidate Park '+(i+1)+'</b><br>Suitability: '+(88-i*6)+'/100'));
    
    const response = await fetch(`http://localhost:5000/api/analyze-village?lat=${lat}&lng=${lng}`);
    const res = await response.json();
    
    if (res.status === 'success') {
      const vals = res.data;
      // Update Pilar 1: Biodiversitas
      setText('val_ndvi', vals.ndvi.toFixed(2));
      setText('val_evi', vals.evi.toFixed(2));
      setText('val_msavi', vals.msavi ? vals.msavi.toFixed(2) : '0.00');
      setText('val_nbr', vals.nbr ? vals.nbr.toFixed(2) : '0.00');
      let bioStatus = vals.ndvi > 0.6 ? 'Sangat Tinggi (Hutan)' : (vals.ndvi > 0.4 ? 'Tinggi (Agroforestri)' : (vals.ndvi > 0.2 ? 'Sedang' : 'Rendah (Permukiman)'));
      let bioColor = vals.ndvi > 0.6 ? '#1a9850' : (vals.ndvi > 0.4 ? '#66bd63' : (vals.ndvi > 0.2 ? '#fdae61' : '#d73027'));
      document.getElementById('status_bio').textContent = bioStatus;
      document.getElementById('status_bio').style.color = bioColor;

      // Update Pilar 2: LST
      setText('val_lst', vals.lst.toFixed(1) + ' °C');
      setText('val_ndbi', vals.ndbi.toFixed(2));
      setText('val_ndwi', vals.ndwi.toFixed(2));
      let lstStatus = vals.lst < 25 ? 'Sangat Sejuk (Sangat Baik)' : (vals.lst < 28 ? 'Sejuk (Baik)' : (vals.lst < 32 ? 'Sedang (Cukup)' : (vals.lst < 35 ? 'Panas (Buruk)' : 'Sangat Panas (Buruk)')));
      let lstColor = vals.lst < 28 ? '#0571b0' : (vals.lst < 32 ? '#f4a582' : '#ca0020');
      document.getElementById('status_lst').textContent = lstStatus;
      document.getElementById('status_lst').style.color = lstColor;

      // Update Pilar 3: Karbon
      setText('val_lai', vals.lai ? vals.lai.toFixed(2) : '0.00');
      setText('val_agb', vals.agb ? vals.agb.toFixed(1) + ' t/ha' : '0.0 t/ha');
      setText('val_carbon', vals.carbon ? vals.carbon.toFixed(1) + ' tC/ha' : '0.0 tC/ha');
      let carbonStatus = vals.carbon > 150 ? '> 150 (Tinggi)' : (vals.carbon > 50 ? '50 - 150 (Sedang)' : '< 50 (Rendah / Non Vegetasi)');
      let carbonColor = vals.carbon > 150 ? '#00441b' : (vals.carbon > 50 ? '#74c476' : '#c7e9c0');
      document.getElementById('status_carbon').textContent = carbonStatus;
      document.getElementById('status_carbon').style.color = carbonColor;
      
      const score=Math.round(((vals.ndvi+vals.evi)/2*.30 + vals.ndwi*.20 + (1-(vals.lst-25)/13)*.20 + (1-vals.ndbi)*.15 + .79*.15)*100);
      setText('reiScore',score);
      document.querySelector('.ring').style.background=`conic-gradient(#2d8b61 0 ${score}%,#e4eee9 ${score}% 100%)`;
      
      // Update 3 Pilar Gambar (Biodiversitas, LST, Karbon)
      if (vals.bio_url) document.getElementById('imgBio').src = vals.bio_url;
      if (vals.lst_url) document.getElementById('imgLst').src = vals.lst_url;
      if (vals.carbon_url) document.getElementById('imgCarbon').src = vals.carbon_url;
      
      // Hapus layer heatmap lama jika ada di peta utama
      if (imageOverlayLayer) {
          map.removeLayer(imageOverlayLayer);
      }
      
      // Tambahkan gambar satelit / heatmap baru ke peta utama (kita gunakan peta biodiversitas sebagai default di atas peta)
      if (vals.bio_url && vals.map_bounds) {
          imageOverlayLayer = L.imageOverlay(vals.bio_url, vals.map_bounds, { opacity: 0.85 }).addTo(map);
          // Kita letakkan polygon ke belakang agar tidak menutupi gambar
          if (villageLayer) villageLayer.bringToBack();
      }
      
      st.textContent='✅ Analisis GEE Selesai (Data Real). Koordinat: ' + lat + ', ' + lng;
      showToast('Data satelit ditarik sesuai lokasi yang Anda pilih.');
    } else {
      st.textContent='❌ Gagal: ' + res.message;
    }
  } catch (err) {
    st.textContent='❌ Gagal terhubung ke GEE API (Pastikan gee_api.py berjalan).';
  }
}
function resetDashboard(){location.reload()}
function setText(id,v){document.getElementById(id).textContent=v}
function go(id){document.getElementById(id).scrollIntoView({behavior:'smooth'})}
function showToast(msg){const s=document.getElementById('status');s.style.display='block';s.textContent=msg}
function downloadCSV(){
  const csv='Variable,Value,Unit\\nNDVI,0.74,index\\nEVI,0.68,index\\nNDBI,0.32,index\\nLST,31.4,Celsius\\nNDWI,0.58,index\\nREI,72,score\\nAverage distance to settlement,320,m\\nAverage distance to road,180,m\\nAverage distance to school,460,m\\n';
  const blob=new Blob([csv],{type:'text/csv'});const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='one_village_one_park_REI_analysis.csv';a.click();URL.revokeObjectURL(a.href);
}
initMap();
