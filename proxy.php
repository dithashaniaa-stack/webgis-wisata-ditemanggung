<?php
// =========================================================
// PROXY.PHP - WMS + WFS GEOSERVER
// Temangscape WebGIS
// =========================================================

// Alamat GeoServer lokal
$geoserverBaseUrl = "http://localhost:8080/geoserver";

// Daftar layer yang diizinkan diakses lewat proxy ini.
// Tinggal tambah baris baru kalau ada layer baru nanti.
$allowedLayers = [
    'webgis_tmg:pointtttt',
    'webgis_tmg:line brooo',
    'webgis_tmg:Hotel',
    'webgis_tmg:Kuliner',
    'webgis_tmg:Spot Foto'
];

// Hanya izinkan method GET (proxy ini gak perlu POST)
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Method tidak diizinkan.";
    exit;
}

$params = $_GET;

// Default: GetCapabilities WMS kalau dibuka tanpa parameter
if (empty($params)) {
    $params = [
        'service' => 'WMS',
        'version' => '1.1.0',
        'request' => 'GetCapabilities'
    ];
}

$service = isset($params['service']) ? strtoupper($params['service']) : 'WMS';
$request = isset($params['request']) ? strtolower($params['request']) : '';

$allowedWmsRequests = ['getmap', 'getcapabilities', 'getlegendgraphic', 'getfeatureinfo'];
$allowedWfsRequests = ['getcapabilities', 'describefeaturetype', 'getfeature'];

// =========================================================
// VALIDASI SERVICE
// =========================================================
if ($service !== 'WMS' && $service !== 'WFS') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Service tidak diizinkan.";
    exit;
}

// =========================================================
// VALIDASI REQUEST + TENTUKAN ENDPOINT TUJUAN
// =========================================================
if ($service === 'WMS') {
    if (!in_array($request, $allowedWmsRequests, true)) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "Request WMS tidak diizinkan: " . htmlspecialchars($params['request'] ?? '');
        exit;
    }
    $targetUrl = $geoserverBaseUrl . "/wms";

} else { // WFS
    if (!in_array($request, $allowedWfsRequests, true)) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "Request WFS tidak diizinkan: " . htmlspecialchars($params['request'] ?? '');
        exit;
    }
    $targetUrl = $geoserverBaseUrl . "/wfs";
}

// =========================================================
// VALIDASI LAYER (berlaku untuk WMS dan WFS, mendukung
// beberapa layer sekaligus yang dipisah koma)
// =========================================================
function ambilNamaLayerDariParams(array $params): ?string {
    // WMS pakai 'layers', WFS pakai 'typeName' atau 'typeNames'
    return $params['layers']
        ?? $params['typeName']
        ?? $params['typeNames']
        ?? null;
}

$butuhValidasiLayer = (
    ($service === 'WMS' && in_array($request, ['getmap', 'getfeatureinfo'], true)) ||
    ($service === 'WFS' && in_array($request, ['getfeature', 'describefeaturetype'], true))
);

if ($butuhValidasiLayer) {
    $rawLayer = ambilNamaLayerDariParams($params);

    if ($rawLayer === null || trim($rawLayer) === '') {
        http_response_code(400);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "Parameter layer wajib diisi.";
        exit;
    }

    $daftarLayerDiminta = array_map('trim', explode(',', $rawLayer));

    foreach ($daftarLayerDiminta as $layer) {
        if (!in_array($layer, $allowedLayers, true)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo "Layer tidak diizinkan: " . htmlspecialchars($layer);
            exit;
        }
    }
}

// =========================================================
// SUSUN URL GEOSERVER
// =========================================================
$queryString = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
$targetUrl .= '?' . $queryString;

// =========================================================
// REQUEST KE GEOSERVER
// =========================================================
$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $targetUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => false,
    CURLOPT_CONNECTTIMEOUT => 5,   // gagal cepat kalau GeoServer mati
    CURLOPT_TIMEOUT => 30,         // batas waktu total request
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_USERAGENT => 'Temangscape-WebGIS/1.0'
]);

$response = curl_exec($ch);

if ($response === false) {
    $error = curl_error($ch);
    curl_close($ch);

    http_response_code(502);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Gagal menghubungi GeoServer: " . $error;
    exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($httpCode >= 400) {
    http_response_code($httpCode);
}

// =========================================================
// PERBAIKI CONTENT-TYPE OGC SUPAYA BROWSER BISA TAMPILKAN
// LANGSUNG (BUKAN DOWNLOAD)
// =========================================================
$isJsonDiminta = isset($params['outputFormat']) && stripos($params['outputFormat'], 'json') !== false;

if ($contentType) {
    $contentTypeClean = strtolower(trim(explode(';', $contentType)[0]));

    $tipeXmlOgc = [
        'application/vnd.ogc.wms_xml',
        'application/vnd.ogc.se_xml',
        'application/vnd.ogc.gml',
        'application/xml'
    ];

    if (in_array($contentTypeClean, $tipeXmlOgc, true)) {
        $contentType = $isJsonDiminta
            ? 'application/json; charset=UTF-8'
            : 'text/xml; charset=UTF-8';
    }

    header("Content-Type: " . $contentType);

} else {
    header('Content-Type: ' . ($isJsonDiminta ? 'application/json; charset=UTF-8' : 'text/plain; charset=UTF-8'));
}

echo $response;