<?php
// sync_combined.php
// Menggabungkan Roboflow (Bounding Box) + Gemini AI (Identifikasi Lengkap)
// menjadi satu hasil analisis terpadu

require_once 'sync_roboflow.php';

// Auto-migration: tambah kolom baru jika belum ada di tabel
function migrate_tb_makanan($conn) {
    $migrations = [
        "ALTER TABLE tb_makanan ADD COLUMN IF NOT EXISTS genetic_diversity INT DEFAULT 0",
        "ALTER TABLE tb_makanan ADD COLUMN IF NOT EXISTS ecosystem_link    INT DEFAULT 0",
        "ALTER TABLE tb_makanan ADD COLUMN IF NOT EXISTS ecosystem_tags    TEXT",
    ];
    foreach ($migrations as $sql) {
        $conn->query($sql); // Diam-diam jalankan, tidak error jika sudah ada
    }
}

function process_combined_image($image_tmp_path, $conn) {
    // Pastikan kolom biodiversity sudah ada di tabel (auto-migrate)
    migrate_tb_makanan($conn);

    $gemini_api_key = "AQ.Ab8RN6LgNrj588R4wgrL6Nyja7qEX_fwrvMgkIyFEebfPWwmew";
    
    // Daftar model yang dicoba berurutan (dari paling akurat ke fallback)
    $gemini_models = [
        'gemini-3.0-pro',           // Nano Banana Pro — paling akurat
        'gemini-3.1-flash',         // Nano Banana 2 — tersedia di AI Studio
        'gemini-3.1-flash-lite',    // Nano Banana 2 Lite — lebih ringan
        'gemini-3.6-flash',         // Disarankan API error sebelumnya
        'gemini-2.5-flash-preview', // Nano Banana — preview
        'gemini-2.5-pro',           // Fallback lama
        'gemini-1.5-flash',         // Fallback paling lama
    ];

    // =============================================
    // TAHAP 1: GEMINI AI — Identifikasi semua makanan
    // =============================================
    $image_data   = file_get_contents($image_tmp_path);
    $base64_image = base64_encode($image_data);

    $finfo     = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $image_tmp_path);
    finfo_close($finfo);
    if (!in_array($mime_type, ['image/jpeg', 'image/png', 'image/webp'])) {
        $mime_type = 'image/jpeg';
    }

    $prompt = 'Kamu adalah pakar biodiversitas pangan dan ahli gizi Indonesia. Analisis gambar piring makan ini secara mendalam.

TUGAS: Identifikasi SEMUA makanan di gambar dan berikan data biodiversity fingerprint-nya.

FORMAT JAWABAN (wajib JSON valid, tidak ada teks lain selain JSON ini):
{
  "makanan": [
    {
      "nama": "Tempe Goreng",
      "spesies": "Glycine max",
      "icon": "🫘",
      "karbohidrat": 9,
      "protein": 14,
      "lemak": 8,
      "serat": 3,
      "skor_lokal": 95,
      "jejak_karbon": "Low",
      "genetic_diversity": 75,
      "ecosystem_link": 2,
      "ecosystem_tags": "Ladang Kedelai,Kebun Rakyat"
    }
  ]
}

ATURAN PENGISIAN:
- nama: Bahasa Indonesia, spesifik (contoh: "Ikan Nila Goreng" bukan hanya "Ikan")
- spesies: nama ilmiah Latin
- icon: 1 emoji yang paling mewakili
- karbohidrat/protein/lemak/serat: estimasi gram per porsi yang terlihat
- skor_lokal: 0-100, seberapa "lokal Indonesia" makanan ini (Nasi=95, Impor=20)
- jejak_karbon: salah satu dari [Very Low, Low, Moderate, Moderate-High, High]
- genetic_diversity: 0-100, keragaman genetik spesies ini di Indonesia
- ecosystem_link: jumlah tipe ekosistem yang terkait (1-6)
- ecosystem_tags: nama ekosistem dipisah koma (contoh: Sawah,Sungai,Hutan)

Sertakan SEMUA makanan yang terlihat di gambar tanpa terkecuali.';

    $payload = json_encode([
        "contents" => [[
            "parts" => [
                ["inline_data" => ["mime_type" => $mime_type, "data" => $base64_image]],
                ["text" => $prompt]
            ]
        ]],
        "generationConfig" => [
            "temperature"     => 0.1,
            "maxOutputTokens" => 2000,
        ]
    ]);

    $gemini_foods = [];
    $gemini_error = "";
    $model_used   = "";

    // Coba setiap model sampai salah satu berhasil
    foreach ($gemini_models as $model) {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $gemini_api_key;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $response  = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code !== 200) {
            continue; // Model ini tidak tersedia, coba berikutnya
        }

        $result   = json_decode($response, true);
        $raw_text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';

        if (empty($raw_text)) continue;

        // Bersihkan markdown code block jika ada
        $raw_text = preg_replace('/```json\s*|\s*```/', '', trim($raw_text));

        $parsed = json_decode($raw_text, true);
        
        // Format baru: array of objects dengan data biodiversity lengkap
        if (isset($parsed['makanan']) && is_array($parsed['makanan']) && count($parsed['makanan']) > 0) {
            $first = $parsed['makanan'][0];
            
            if (is_array($first) && isset($first['nama'])) {
                // Format kaya: [{"nama":"Nasi", "protein":3, ...}]
                $gemini_foods = $parsed['makanan'];
            } else {
                // Format lama: ["Nasi", "Tempe"]
                foreach ($parsed['makanan'] as $item) {
                    $clean = ucwords(strtolower(trim((string)$item)));
                    if (!empty($clean)) $gemini_foods[] = ['nama' => $clean];
                }
            }
            $model_used = $model;
            break;
        }

        // Fallback: parse teks biasa
        $fallback = preg_split('/[\n,]+/', $raw_text);
        foreach ($fallback as $item) {
            $clean = trim(preg_replace('/^[\-\*\d\.\s"\']+/', '', $item));
            if (!empty($clean) && strlen($clean) > 1 && strlen($clean) < 60) {
                $gemini_foods[] = ['nama' => ucwords(strtolower($clean))];
            }
        }
        if (!empty($gemini_foods)) {
            $model_used = $model;
            break;
        }
    }

    if (empty($gemini_foods) && empty($model_used)) {
        $gemini_error = "Semua model Gemini tidak tersedia saat ini.";
    }

    // =============================================
    // TAHAP 2: ROBOFLOW — Bounding Box
    // =============================================
    $roboflow_result = process_smartplate_image($image_tmp_path, $conn);
    $roboflow_foods  = [];
    $boxes           = [];

    if (!isset($roboflow_result['error'])) {
        foreach ($roboflow_result['makanan'] as $m) {
            $roboflow_foods[] = strtolower($m['nama_makanan']);
        }
        $boxes = $roboflow_result['boxes'] ?? [];
    }

    // =============================================
    // TAHAP 3: GABUNGKAN Gemini + Roboflow (deduplikasi by nama)
    // =============================================
    $gemini_names = array_map(fn($f) => strtolower(is_array($f) ? $f['nama'] : $f), $gemini_foods);
    $extra_roboflow = array_diff($roboflow_foods, $gemini_names);
    foreach ($extra_roboflow as $nama) {
        $gemini_foods[] = ['nama' => ucwords($nama)];
    }

    if (empty($gemini_foods)) {
        return ["error" => "Tidak ada makanan yang terdeteksi. " . $gemini_error];
    }

    // =============================================
    // TAHAP 4: UPSERT ke MySQL (INSERT + UPDATE biodiversity)
    // =============================================
    $makanan_data = [];
    foreach ($gemini_foods as $food_item) {
        // Normalisasi: bisa berupa string atau array
        if (is_string($food_item)) {
            $food_item = ['nama' => $food_item];
        }
        $nama_makanan = ucwords(strtolower(trim($food_item['nama'] ?? '')));
        if (empty($nama_makanan)) continue;

        // Cek apakah sudah ada di database
        $stmt = $conn->prepare("SELECT * FROM tb_makanan WHERE nama_makanan = ?");
        $stmt->bind_param("s", $nama_makanan);
        $stmt->execute();
        $res = $stmt->get_result();

        // Siapkan nilai dari Gemini (gunakan existing jika tidak ada dari Gemini)
        $existing = $res->num_rows > 0 ? $res->fetch_assoc() : [];

        $spesies          = $food_item['spesies']         ?? ($existing['spesies']          ?? 'Unknown');
        $icon             = $food_item['icon']            ?? ($existing['icon']             ?? '🍽️');
        $karbohidrat      = $food_item['karbohidrat']     ?? ($existing['karbohidrat']      ?? 0);
        $protein          = $food_item['protein']         ?? ($existing['protein']          ?? 0);
        $lemak            = $food_item['lemak']           ?? ($existing['lemak']            ?? 0);
        $serat            = $food_item['serat']           ?? ($existing['serat']            ?? 0);
        $skor_lokal       = $food_item['skor_lokal']      ?? ($existing['skor_lokal']       ?? 50);
        $jejak_karbon     = $food_item['jejak_karbon']    ?? ($existing['jejak_karbon']     ?? 'Unknown');
        $gen_div          = $food_item['genetic_diversity']?? ($existing['genetic_diversity']?? 0);
        $eco_link         = $food_item['ecosystem_link']  ?? ($existing['ecosystem_link']   ?? 0);
        $eco_tags         = $food_item['ecosystem_tags']  ?? ($existing['ecosystem_tags']   ?? '');

        if (!empty($existing)) {
            // UPDATE: perbarui data biodiversity dengan data dari Gemini (jika Gemini punya datanya)
            // Hanya UPDATE jika Gemini memberikan data baru (bukan default)
            if (isset($food_item['protein']) || isset($food_item['skor_lokal'])) {
                $stmt_up = $conn->prepare(
                    "UPDATE tb_makanan SET spesies=?, icon=?, karbohidrat=?, protein=?, lemak=?, serat=?,
                     skor_lokal=?, jejak_karbon=?, genetic_diversity=?, ecosystem_link=?, ecosystem_tags=?
                     WHERE nama_makanan=?"
                );
                $stmt_up->bind_param("ssiiiiisiiss",
                    $spesies, $icon, $karbohidrat, $protein, $lemak, $serat,
                    $skor_lokal, $jejak_karbon, $gen_div, $eco_link, $eco_tags, $nama_makanan
                );
                $stmt_up->execute();
            }
            // Refresh data
            $stmt2 = $conn->prepare("SELECT * FROM tb_makanan WHERE nama_makanan = ?");
            $stmt2->bind_param("s", $nama_makanan);
            $stmt2->execute();
            $row = $stmt2->get_result()->fetch_assoc();
        } else {
            // INSERT baru dengan data lengkap dari Gemini
            $stmt_ins = $conn->prepare(
                "INSERT INTO tb_makanan (nama_makanan, spesies, icon, karbohidrat, protein, lemak, serat,
                 skor_lokal, jejak_karbon, genetic_diversity, ecosystem_link, ecosystem_tags)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $stmt_ins->bind_param("sssiiiiisiis",
                $nama_makanan, $spesies, $icon, $karbohidrat, $protein, $lemak, $serat,
                $skor_lokal, $jejak_karbon, $gen_div, $eco_link, $eco_tags
            );
            $stmt_ins->execute();

            $row = [
                'nama_makanan'     => $nama_makanan,
                'spesies'          => $spesies,
                'icon'             => $icon,
                'karbohidrat'      => $karbohidrat,
                'protein'          => $protein,
                'lemak'            => $lemak,
                'serat'            => $serat,
                'skor_lokal'       => $skor_lokal,
                'jejak_karbon'     => $jejak_karbon,
                'genetic_diversity'=> $gen_div,
                'ecosystem_link'   => $eco_link,
                'ecosystem_tags'   => $eco_tags,
            ];
        }

        $makanan_data[] = $row;
    }

    return [
        "success"        => true,
        "makanan"        => $makanan_data,
        "base64_image"   => $base64_image,
        "boxes"          => $boxes,
        "gemini_model"   => $model_used,
        "gemini_foods"   => array_column(is_array($gemini_foods[0] ?? '') ? $gemini_foods : [], 'nama'),
        "roboflow_foods" => $roboflow_foods,
    ];
}
?>
