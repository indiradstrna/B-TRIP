<?php
// sync_vision.php
// Mengirim gambar ke Google Cloud Vision API untuk deteksi makanan
// lalu Auto-Sync hasil ke MySQL

function process_vision_image($image_tmp_path, $conn) {
    $api_key = "AIzaSyBoa6Ty5k4pw3fxiAm-evbJvcA36WYU0is";
    $api_url = "https://vision.googleapis.com/v1/images:annotate?key=" . $api_key;

    // 1. Konversi gambar ke Base64
    $image_data = file_get_contents($image_tmp_path);
    $base64_image = base64_encode($image_data);

    // 2. Buat request payload ke Vision API
    // Kita pakai LABEL_DETECTION untuk tag umum + WEB_DETECTION untuk nama makanan spesifik
    $payload = json_encode([
        "requests" => [
            [
                "image" => [
                    "content" => $base64_image
                ],
                "features" => [
                    ["type" => "LABEL_DETECTION", "maxResults" => 20],
                    ["type" => "WEB_DETECTION", "maxResults" => 10]
                ]
            ]
        ]
    ]);

    // 3. Kirim via cURL
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        return ["error" => "Gagal menghubungi Google Vision API. HTTP Code: $http_code. Detail: $response"];
    }

    $result = json_decode($response, true);
    $annotations = $result['responses'][0] ?? [];

    // 4. Kumpulkan semua label dari Vision API
    $raw_labels = [];

    // Dari LABEL_DETECTION (score >= 0.70)
    if (!empty($annotations['labelAnnotations'])) {
        foreach ($annotations['labelAnnotations'] as $label) {
            if ($label['score'] >= 0.70) {
                $raw_labels[] = $label['description'];
            }
        }
    }

    // Dari WEB_DETECTION (bestGuessLabels) — biasanya lebih spesifik namanya
    if (!empty($annotations['webDetection']['bestGuessLabels'])) {
        foreach ($annotations['webDetection']['bestGuessLabels'] as $guess) {
            $raw_labels[] = $guess['label'];
        }
    }

    // 5. Filter hanya yang berhubungan dengan makanan
    $food_keywords = [
        'food','rice','nasi','tempe','tahu','tofu','chicken','fish','ikan','vegetable',
        'sayur','meat','daging','egg','telur','soup','soto','rendang','gado','noodle',
        'mie','bread','roti','fruit','buah','salad','curry','gulai','sambal','bakso',
        'sate','opor','rawon','pecel','lontong','ketupat','kangkung','bayam','wortel',
        'carrot','spinach','dish','meal','cuisine','plate','bowl','ingredient',
        'protein','staple','seafood','shrimp','udang','crab','kepiting','squid',
        'cumi','stew','fried','grilled','steamed','boiled','snack','dessert'
    ];

    $detected_foods = [];
    foreach ($raw_labels as $label) {
        $label_lower = strtolower($label);
        foreach ($food_keywords as $kw) {
            if (strpos($label_lower, $kw) !== false) {
                // Format nama: Ucwords untuk tiap kata
                $detected_foods[] = ucwords(strtolower(trim($label)));
                break;
            }
        }
    }

    $detected_foods = array_unique($detected_foods);

    if (empty($detected_foods)) {
        return ["error" => "Google Vision tidak dapat mengidentifikasi makanan di gambar ini. Coba foto dari sudut yang lebih jelas."];
    }

    // 6. Auto-Sync ke MySQL (sama seperti di sync_roboflow.php)
    $makanan_data = [];
    foreach ($detected_foods as $nama_makanan) {
        $stmt = $conn->prepare("SELECT * FROM tb_makanan WHERE nama_makanan = ?");
        $stmt->bind_param("s", $nama_makanan);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $makanan_data[] = $res->fetch_assoc();
        } else {
            // Auto-insert makanan baru yang belum ada
            $stmt_insert = $conn->prepare(
                "INSERT INTO tb_makanan (nama_makanan, spesies, icon, karbohidrat, protein, lemak, serat, skor_lokal, jejak_karbon) 
                 VALUES (?, 'Terdeteksi Vision AI', '🍽️', 0, 0, 0, 0, 50, 'Unknown')"
            );
            $stmt_insert->bind_param("s", $nama_makanan);
            $stmt_insert->execute();

            $makanan_data[] = [
                'nama_makanan' => $nama_makanan,
                'spesies'      => 'Terdeteksi Vision AI (Baru)',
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
        "boxes"        => []  // Vision API tidak memberikan bounding box per label
    ];
}
?>
