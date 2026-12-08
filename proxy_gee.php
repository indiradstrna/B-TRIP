<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Menerima parameter action dan koordinat
$action = isset($_GET['action']) ? $_GET['action'] : '';
$lat = isset($_GET['lat']) ? $_GET['lat'] : '';
$lng = isset($_GET['lng']) ? $_GET['lng'] : '';

if (empty($action) || empty($lat) || empty($lng)) {
    echo json_encode(["status" => "error", "message" => "Parameter tidak lengkap (action, lat, lng dibutuhkan)."]);
    exit;
}

// Tentukan URL Python Flask (Localhost atau Server) berdasarkan action
$python_server = "https://b-trip.onrender.com";
$api_url = "";

if ($action === 'microspring') {
    $api_url = "{$python_server}/analyze_spring?lat={$lat}&lng={$lng}";
} elseif ($action === 'village') {
    $api_url = "{$python_server}/api/analyze-village?lat={$lat}&lng={$lng}";
} else {
    echo json_encode(["status" => "error", "message" => "Action tidak valid."]);
    exit;
}

// Gunakan cURL untuk memanggil API Python
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Timeout 30 detik untuk GEE

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($response === false) {
    echo json_encode([
        "status" => "error", 
        "message" => "Gagal terhubung ke GEE API Python.",
        "curl_error" => $error
    ]);
    exit;
}

// Teruskan response dari Python langsung ke Frontend
http_response_code($http_code);
echo $response;
?>
