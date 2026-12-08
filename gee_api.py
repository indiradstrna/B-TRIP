# pyrefly: ignore [missing-import]
# pyrefly: ignore [missing-import]
from flask import Flask, request, jsonify
from flask_cors import CORS
# pyrefly: ignore [import-error, missing-import]
import ee

app = Flask(__name__)
CORS(app)

import os

# Inisialisasi Google Earth Engine
# Jika ada file gee_key.json, gunakan kunci tersebut (Untuk Server/Render)
if os.path.exists('gee_key.json'):
    print("Menggunakan Service Account (gee_key.json) untuk autentikasi GEE...")
    credentials = ee.ServiceAccountCredentials('', 'gee_key.json')
    ee.Initialize(credentials)
else:
    # Jika tidak ada, gunakan default (Untuk Laptop Localhost)
    try:
        ee.Initialize()
    except Exception as e:
        print("Mencoba autentikasi otomatis...")
        ee.Authenticate()
        ee.Initialize()

@app.route('/analyze_spring', methods=['GET'])
def analyze_spring():
    try:
        # Ambil koordinat dari parameter URL
        lat_str = request.args.get('lat')
        lng_str = request.args.get('lng')
        
        if not lat_str or not lng_str:
            return jsonify({"status": "error", "message": "Harap masukkan lat dan lng"}), 400
            
        lat = float(lat_str)
        lng = float(lng_str)
        
        # Buat titik mata air dan zona radius 1 km (1000 meter)
        point = ee.Geometry.Point([lng, lat])
        buffer_zone = point.buffer(1000)

        # Ambil data Satelit Landsat 8 (1 tahun terakhir agar tidak tertutup awan)
        dataset = ee.ImageCollection("LANDSAT/LC08/C02/T1_TOA") \
            .filterBounds(buffer_zone) \
            .filterDate('2023-01-01', '2024-01-01') \
            .sort('CLOUD_COVER') \
            .first() # Ambil foto paling bersih dari awan
            
        if not dataset:
             return jsonify({"status": "error", "message": "Tidak ada data satelit yang bersih di periode tersebut"}), 404

        # 1. Menghitung NDVI (Vegetasi / Paru-paru)
        # Rumus: (NIR - RED) / (NIR + RED) = (Band 5 - Band 4)
        ndvi = dataset.normalizedDifference(['B5', 'B4']).rename('NDVI')
        ndvi_dict = ndvi.reduceRegion(
            reducer=ee.Reducer.mean(),
            geometry=buffer_zone,
            scale=30
        ).getInfo()
        ndvi_mean = ndvi_dict.get('NDVI', 0)

        # 2. Menghitung NDBI (Tekanan Antropogenik / Bangunan)
        # Rumus: (SWIR - NIR) / (SWIR + NIR) = (Band 6 - Band 5)
        ndbi = dataset.normalizedDifference(['B6', 'B5']).rename('NDBI')
        ndbi_dict = ndbi.reduceRegion(
            reducer=ee.Reducer.mean(),
            geometry=buffer_zone,
            scale=30
        ).getInfo()
        ndbi_mean = ndbi_dict.get('NDBI', 0)

        # 3. Estimasi Kasar LSE (Land Surface Emissivity / Suhu Permukaan)
        # Sederhana menggunakan Band 10 Thermal
        thermal = dataset.select('B10')
        lse_dict = thermal.reduceRegion(
            reducer=ee.Reducer.mean(),
            geometry=buffer_zone,
            scale=30
        ).getInfo()
        lse_mean = lse_dict.get('B10', 0)

        # 4. Hitung Climate Resilience Score (0-100) berdasarkan Suhu Permukaan (LSE)
        # Jika suhu mendekati 295 K (sejuk), skor tinggi (mendekati 100)
        # Jika suhu mendekati atau lebih dari 305 K (panas), skor rendah
        climate_score = 0
        if lse_mean:
            # 305 K -> score 0; 295 K -> score 100
            climate_score = 100 - ((lse_mean - 295) * 10)
            climate_score = max(0, min(100, climate_score)) # batasi 0-100

        # Kembalikan hasil ke PHP/Web
        return jsonify({
            "status": "success",
            "data": {
                "ndvi": round(ndvi_mean, 3) if ndvi_mean else 0, # Mendekati 1 = Hutan Lebat
                "ndbi": round(ndbi_mean, 3) if ndbi_mean else 0, # Mendekati 1 = Kota/Beton
                "lse": round(lse_mean, 3) if lse_mean else 0,    # Kelvin thermal band
                "climate_score": round(climate_score, 1)         # Skor 0-100
            }
        })

    except Exception as e:
        return jsonify({"status": "error", "message": str(e)}), 500

@app.route('/api/analyze-village', methods=['GET'])
def analyze_village():
    try:
        lat_str = request.args.get('lat', -6.67)
        lng_str = request.args.get('lng', 106.82)
        
        lat = float(lat_str)
        lng = float(lng_str)
        
        # Desa radius (e.g. 2km for village scale)
        point = ee.Geometry.Point([lng, lat])
        buffer_zone = point.buffer(2000)

        dataset = ee.ImageCollection("LANDSAT/LC08/C02/T1_TOA") \
            .filterBounds(buffer_zone) \
            .filterDate('2023-01-01', '2024-01-01') \
            .sort('CLOUD_COVER') \
            .first()
            
        if not dataset:
             return jsonify({"status": "error", "message": "Tidak ada data satelit"}), 404

        # NDVI
        ndvi = dataset.normalizedDifference(['B5', 'B4']).rename('NDVI')
        ndvi_mean = ndvi.reduceRegion(ee.Reducer.mean(), buffer_zone, 30).getInfo().get('NDVI', 0)

        # NDWI (Water / Moisture) - Landsat 8: (Green - NIR) / (Green + NIR) = (B3 - B5)
        ndwi = dataset.normalizedDifference(['B3', 'B5']).rename('NDWI')
        ndwi_mean = ndwi.reduceRegion(ee.Reducer.mean(), buffer_zone, 30).getInfo().get('NDWI', 0)

        # NDBI
        ndbi = dataset.normalizedDifference(['B6', 'B5']).rename('NDBI')
        ndbi_mean = ndbi.reduceRegion(ee.Reducer.mean(), buffer_zone, 30).getInfo().get('NDBI', 0)

        # LST (Thermal)
        thermal = dataset.select('B10')
        lse_mean = thermal.reduceRegion(ee.Reducer.mean(), buffer_zone, 30).getInfo().get('B10', 0)
        celsius = (lse_mean - 273.15) if lse_mean else 0

        # EVI (Enhanced Vegetation Index)
        # EVI = 2.5 * ((NIR - Red) / (NIR + 6 * Red - 7.5 * Blue + 1))
        # Landsat 8: NIR=B5, Red=B4, Blue=B2
        evi = dataset.expression(
            '2.5 * ((NIR - RED) / (NIR + 6 * RED - 7.5 * BLUE + 1))', {
                'NIR': dataset.select('B5'),
                'RED': dataset.select('B4'),
                'BLUE': dataset.select('B2')
        }).rename('EVI')
        evi_mean = evi.reduceRegion(ee.Reducer.mean(), buffer_zone, 30).getInfo().get('EVI', 0)

        # MSAVI (Modified Soil Adjusted Vegetation Index)
        msavi = dataset.expression(
            '(2 * NIR + 1 - sqrt(pow((2 * NIR + 1), 2) - 8 * (NIR - RED))) / 2', {
                'NIR': dataset.select('B5'),
                'RED': dataset.select('B4')
        }).rename('MSAVI')
        msavi_mean = msavi.reduceRegion(ee.Reducer.mean(), buffer_zone, 30).getInfo().get('MSAVI', 0)

        # NBR (Normalized Burn Ratio / Habitat Quality) = (NIR - SWIR) / (NIR + SWIR) = (B5 - B7)
        nbr = dataset.normalizedDifference(['B5', 'B7']).rename('NBR')
        nbr_mean = nbr.reduceRegion(ee.Reducer.mean(), buffer_zone, 30).getInfo().get('NBR', 0)

        # LAI (Leaf Area Index) - empirical estimation from NDVI (e.g., LAI = 3.618*NDVI - 0.118)
        lai_mean = (3.618 * ndvi_mean - 0.118) if ndvi_mean else 0
        lai_mean = max(0, lai_mean)

        # Biomass (AGB) and Carbon Sequestration
        agb_mean = (200 * ndvi_mean) if ndvi_mean > 0 else 0
        carbon_mean = agb_mean * 0.47

        # 1. Biodiversity Map (using NDVI as proxy)
        bio_vis = {
            'min': 0.0, 'max': 0.8,
            'palette': ['d73027', 'f46d43', 'fdae61', 'fee08b', 'd9ef8b', 'a6d96a', '66bd63', '1a9850'],
            'region': buffer_zone,
            'dimensions': 1024,
            'format': 'png'
        }
        
        # 2. LST Map (Thermal) - Convert Kelvin to Celsius
        lst_celsius = thermal.subtract(273.15)
        lst_vis = {
            'min': 20.0, 'max': 35.0,
            'palette': ['blue', 'cyan', 'green', 'yellow', 'red'], # Classic thermal look
            'region': buffer_zone,
            'dimensions': 1024,
            'format': 'png'
        }

        # 3. Carbon Map
        carbon_img = ndvi.expression('200 * b() * 0.47').rename('Carbon')
        carbon_vis = {
            'min': 0, 'max': 100,
            'palette': ['f7fcf5', 'c7e9c0', '74c476', '238b45', '00441b'], # Light green to dark green
            'region': buffer_zone,
            'dimensions': 1024,
            'format': 'png'
        }

        try:
            bio_url = ndvi.getThumbURL(bio_vis)
            lst_url = lst_celsius.getThumbURL(lst_vis)
            carbon_url = carbon_img.getThumbURL(carbon_vis)
        except Exception:
            bio_url = ""
            lst_url = ""
            carbon_url = ""
            
        # Get bounding box for Leaflet ImageOverlay
        # coordinates -> [[lng_min, lat_min], [lng_max, lat_min], [lng_max, lat_max], [lng_min, lat_max], [lng_min, lat_min]]
        coords = buffer_zone.bounds().coordinates().get(0).getInfo()
        bounds = [
            [coords[0][1], coords[0][0]], # SouthWest: lat_min, lng_min
            [coords[2][1], coords[2][0]]  # NorthEast: lat_max, lng_max
        ]

        return jsonify({
            "status": "success",
            "data": {
                "ndvi": round(ndvi_mean, 2),
                "evi": round(evi_mean, 2),
                "msavi": round(msavi_mean, 2),
                "nbr": round(nbr_mean, 2),
                "lai": round(lai_mean, 2),
                "agb": round(agb_mean, 1),
                "carbon": round(carbon_mean, 1),
                "ndwi": round(ndwi_mean, 2),
                "ndbi": round(ndbi_mean, 2),
                "lst": round(celsius, 1),
                "bio_url": bio_url,
                "lst_url": lst_url,
                "carbon_url": carbon_url,
                "map_bounds": bounds
            }
        })

    except Exception as e:
        return jsonify({"status": "error", "message": str(e)}), 500

if __name__ == '__main__':
    # Jalankan API di port 5000
    print("GEE API Berjalan di http://localhost:5000")
    app.run(debug=True, port=5000)
