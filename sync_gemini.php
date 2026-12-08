<?php
// sync_gemini.php
// Menggunakan Gemini Vision (Google AI Studio) untuk mendeteksi makanan dari gambar
// Tidak butuh training, tidak butuh billing Google Cloud

function process_gemini_image($image_tmp_path, $conn) {
    $api_key  = "AQ.Ab8RN6LgNrj588R4wgrL6Nyja7qEX_fwrvMgkIyFEebfPWwmew";
    $api_url  = "https://generativelanguage.googleapis.com/v1beta/models/gemini-3.6-flash:generateContent?key=" . $api_key;

    // 1. Konversi gambar ke Base64
    $image_data   = file_get_contents($image_tmp_path);
    $base64_image = base64_encode($image_data);

    // Deteksi MIME type gambar
    $finfo     = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $image_tmp_path);
    finfo_close($finfo);
    if (!in_array($mime_type, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'])) {
        $mime_type = 'image/jpeg'; // fallback
    }

    // 2. Buat prompt yang sangat spesifik agar Gemini menjawab dalam format yang kita mau
    $prompt = <<<PROMPT
Kamu adalah sistem pendeteksi makanan untuk sebuah aplikasi analisis piring makan Indonesia.

Lihat gambar ini dan identifikasi SEMUA jenis makanan yang terlihat di piring.

ATURAN PENTING:
- Sebutkan HANYA nama makanannya saja, tanpa penjelasan tambahan
- Gunakan nama dalam Bahasa Indonesia
- Jika ada nasi, tulis "Nasi"
- Jika ada tempe, tulis "Tempe"
- Jika ada tahu, tulis "Tahu"
- Jika ada ikan, tulis nama spesifiknya jika bisa (contoh: "Ikan Goreng", "Ikan Bakar")
- Pisahkan setiap nama makanan dengan koma
- Jangan tambahkan kalimat lain, hanya daftar nama makanan

Contoh format jawaban yang BENAR: Nasi, Tempe Goreng, Ikan Nila, Kangkung Tumis, Sambal
PROMPT;

    // 3. Buat payload JSON untuk Gemini
    $payload = json_encode([
        "contents" => [
            [
                "parts" => [
                    [
                        "inline_data" => [
                            "mime_type" => $mime_type,
                            "data"      => $base64_image
                        ]
                    ],
                    [
                        "text" => $prompt
                    ]
                ]
            ]
        ],
        "generationConfig" => [
            "temperature"     => 0.1,  // Rendah = lebih konsisten, tidak kreatif
            "maxOutputTokens" => 200
        ]
    ]);

    // 4. Kirim via cURL
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        $err_data = json_decode($response, true);
        $err_msg  = $err_data['error']['message'] ?? $response;
        return ["error" => "Gemini API Error ($http_code): $err_msg"];
    }

    // 5. Parse jawaban Gemini
    $result = json_decode($response, true);
    $gemini_text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';

    if (empty($gemini_text)) {
        return ["error" => "Gemini tidak memberikan respons. Coba lagi."];
    }

    // 6. Ubah teks jawaban menjadi array nama makanan
    // Format: "Nasi, Tempe Goreng, Ikan Nila" -> ['Nasi', 'Tempe Goreng', 'Ikan Nila']
    $raw_items = explode(',', $gemini_text);
    $detected_foods = [];
    foreach ($raw_items as $item) {
        $clean = trim($item);
        // Hapus bullet points atau angka jika ada
        $clean = preg_replace('/^[\-\*\d\.\s]+/', '', $clean);
        $clean = trim($clean);
        if (!empty($clean) && strlen($clean) > 1) {
            $detected_foods[] = ucwords(strtolower($clean));
        }
    }
    $detected_foods = array_unique($detected_foods);

    if (empty($detected_foods)) {
        return ["error" => "Gemini menjawab tapi tidak ada makanan yang teridentifikasi. Coba foto yang lebih jelas."];
    }

    // 7. Auto-Sync ke MySQL
    $makanan_data = [];
    foreach ($detected_foods as $nama_makanan) {
        $stmt = $conn->prepare("SELECT * FROM tb_makanan WHERE nama_makanan = ?");
        $stmt->bind_param("s", $nama_makanan);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $makanan_data[] = $res->fetch_assoc();
        } else {
            // Makanan baru — auto-insert dengan data default
            $stmt_insert = $conn->prepare(
                "INSERT INTO tb_makanan (nama_makanan, spesies, icon, karbohidrat, protein, lemak, serat, skor_lokal, jejak_karbon)
                 VALUES (?, 'Terdeteksi Gemini AI', '🍽️', 0, 0, 0, 0, 50, 'Unknown')"
            );
            $stmt_insert->bind_param("s", $nama_makanan);
            $stmt_insert->execute();

            $makanan_data[] = [
                'nama_makanan' => $nama_makanan,
                'spesies'      => 'Terdeteksi Gemini AI (Baru)',
                'icon'         => '🍽️',
                'karbohidrat'  => 0, 'protein' => 0, 'lemak' => 0, 'serat' => 0,
                'skor_lokal'   => 50, 'jejak_karbon' => 'Unknown'
            ];
        }
    }

    return [
        "success"      => true,
        "makanan"      => $makanan_data,
        "base64_image" => $base64_image,
        "boxes"        => [],          // Gemini tidak menghasilkan koordinat kotak
        "gemini_raw"   => $gemini_text // Untuk debug jika dibutuhkan
    ];
}
?>
