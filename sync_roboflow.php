<?php
// sync_roboflow.php

function process_smartplate_image($image_tmp_path, $conn) {
    // 1. Convert Image to Base64
    $image_data = file_get_contents($image_tmp_path);
    $base64_image = base64_encode($image_data);

    // 2. Siapkan Request cURL ke Roboflow Workflow
    $api_url = "https://serverless.roboflow.com/dikrama/workflows/smart-plate-ai-vsmart-plate-ai-2-yolo11n-t1-logic";
    $api_key = "qm31UXdhcNQxVtjMUGj5";
    
    $payload = json_encode([
        "inputs" => [
            "image" => [
                "type" => "base64",
                "value" => $base64_image
            ]
        ]
    ]);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ]);

    // Eksekusi API
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        return ["error" => "Gagal menghubungi API Roboflow. HTTP Code: $http_code. Response: $response"];
    }

    $result_json = json_decode($response, true);
    
    // 3. Ekstrak kelas dan Kotak (Bounding Box)
    $valid_predictions = [];
    
    // Ambil dimensi gambar asli
    $img_info = getimagesize($image_tmp_path);
    $orig_w = $img_info[0];
    $orig_h = $img_info[1];
    
    // Fungsi rekursif untuk mencari objek prediksi
    $find_predictions = function($array) use (&$find_predictions, &$valid_predictions, $orig_w, $orig_h) {
        if (is_array($array)) {
            if (isset($array['class']) && isset($array['confidence'])) {
                if ($array['confidence'] >= 0.60) {
                    
                    $pred = [
                        'class' => ucfirst(strtolower(trim($array['class']))),
                        'confidence' => round($array['confidence'] * 100)
                    ];
                    
                    // Jika ada koordinat kotak
                    if (isset($array['x']) && isset($array['y']) && isset($array['width']) && isset($array['height'])) {
                        $pred['left'] = (($array['x'] - ($array['width'] / 2)) / $orig_w) * 100;
                        $pred['top'] = (($array['y'] - ($array['height'] / 2)) / $orig_h) * 100;
                        $pred['width'] = ($array['width'] / $orig_w) * 100;
                        $pred['height'] = ($array['height'] / $orig_h) * 100;
                    }
                    
                    $valid_predictions[] = $pred;
                }
            } else {
                foreach ($array as $item) {
                    if (is_array($item)) {
                        $find_predictions($item);
                    }
                }
            }
        }
    };
    
    $find_predictions($result_json);

    $detected_classes = [];
    foreach ($valid_predictions as $pred) {
        $detected_classes[] = $pred['class'];
    }

    // Buang duplikat (misal ada 5 butir nasi terdeteksi, kita hanya perlu 1 Nasi)
    $detected_classes = array_unique($detected_classes);

    // 4. AUTO-SYNC MYSQL: Cek dan Masukkan ke Database
    $makanan_data = [];
    foreach ($detected_classes as $makanan_nama) {
        $stmt = $conn->prepare("SELECT * FROM tb_makanan WHERE nama_makanan = ?");
        $stmt->bind_param("s", $makanan_nama);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            // Makanan sudah ada di Database, ambil data lengkapnya
            $makanan_data[] = $res->fetch_assoc();
        } else {
            // Makanan BELUM ADA! (Fitur Auto-Sync bekerja di sini)
            $stmt_insert = $conn->prepare("INSERT INTO tb_makanan (nama_makanan, spesies, icon, karbohidrat, protein, lemak, serat, skor_lokal, jejak_karbon) VALUES (?, 'Spesies Baru', '🍽️', 0, 0, 0, 0, 50, 'Unknown')");
            $stmt_insert->bind_param("s", $makanan_nama);
            $stmt_insert->execute();
            
            // Tampilkan data default sementara untuk layar user
            $makanan_data[] = [
                'nama_makanan' => $makanan_nama,
                'spesies' => 'Spesies Baru (Baru ditambahkan)',
                'icon' => '🍽️',
                'karbohidrat' => 0, 'protein' => 0, 'lemak' => 0, 'serat' => 0,
                'skor_lokal' => 50, 'jejak_karbon' => 'Unknown'
            ];
        }
    }

    // 5. Kembalikan array berisi data lengkap dari MySQL untuk ditampilkan ke UI
    return [
        "success" => true,
        "raw_json" => $result_json,
        "makanan" => $makanan_data,
        "base64_image" => $base64_image,
        "boxes" => $valid_predictions
    ];
}
?>
