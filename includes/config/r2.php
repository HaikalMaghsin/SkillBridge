<?php
/*
|==========================================================================
| FITUR        : Klien Storage Cloudflare R2 (AWS SigV4) & Fallback Data URI
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Config/Storage
| FILE         : includes/config/r2.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/api/evidence.php, public/api/profile.php,
|                public/media.php, public/p.php, serta layout/halaman yang
|                menampilkan avatar atau berkas bukti dari R2
| MEMANGGIL    : File .env (opsional), includes/config/app.php (lazy-load),
|                ekstensi cURL ke endpoint *.r2.cloudflarestorage.com
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Pembacaan & pemuatan variabel dari file .env ke environment PHP
|   2. Pengambilan konfigurasi kredensial & bucket R2 (r2_get_config)
|   3. Validasi kelengkapan konfigurasi R2 (r2_is_configured)
|   4. Upload objek biner ke R2 via PUT + AWS SigV4 / fallback Data URI
|   5. Pengambilan objek biner dari R2 via GET + AWS SigV4 (r2_get_object)
|   6. Konversi URL publik R2 ke URL proxy same-origin media.php
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Inisialisasi & Parsing File .env
// Input   : File .env di root proyek (jika ada)
// Proses  : Membaca pasangan KEY=VALUE dan menyimpannya ke putenv, $_ENV,
//           serta $_SERVER agar kredensial R2 terbaca walau r2.php dimuat sendiri
// Output  : Environment variable R2_* tersedia di runtime PHP
// ------------------------------------------------------------------------
(function () {
    $file = __DIR__ . '/../../.env';
    if (!file_exists($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '') {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
})();

// ------------------------------------------------------------------------
// [TAHAP 2] Pembacaan Konfigurasi Kredensial R2
// Input   : Environment variable R2_ACCOUNT_ID, R2_ACCESS_KEY_ID,
//           R2_SECRET_ACCESS_KEY, R2_BUCKET, R2_PUBLIC_URL
// Proses  : Mengumpulkan seluruh parameter R2 dengan default bucket 'skillbridge'
// Output  : array asosiatif konfigurasi R2
// ------------------------------------------------------------------------
function r2_get_config(): array {
    return [
        'account_id' => getenv('R2_ACCOUNT_ID') ?: '',
        'access_key' => getenv('R2_ACCESS_KEY_ID') ?: '',
        'secret_key' => getenv('R2_SECRET_ACCESS_KEY') ?: '',
        'bucket'     => getenv('R2_BUCKET') ?: 'skillbridge',
        'public_url' => getenv('R2_PUBLIC_URL') ?: '',
    ];
}

// ------------------------------------------------------------------------
// [TAHAP 3] Validasi Kelengkapan Konfigurasi R2
// Input   : Hasil r2_get_config()
// Proses  : Memastikan semua field wajib terisi dan bukan placeholder 'isi_*'
// Output  : bool (true jika siap terhubung ke R2, false jika tidak)
// ------------------------------------------------------------------------
function r2_is_configured(): bool {
    $cfg = r2_get_config();
    return !empty($cfg['account_id']) &&
           !empty($cfg['access_key']) &&
           !empty($cfg['secret_key']) &&
           !empty($cfg['bucket']) &&
           !empty($cfg['public_url']) &&
           strpos($cfg['account_id'], 'isi_') === false &&
           strpos($cfg['access_key'], 'isi_') === false;
}

// ------------------------------------------------------------------------
// [TAHAP 4] Upload Objek Biner ke R2 (PUT + AWS SigV4) & Fallback Data URI
// Input   : string $objectKey, string $binaryBody, string $contentType
// Proses  : Jika R2 siap & cURL tersedia, menyusun Canonical Request,
//           String-to-Sign, dan HMAC-SHA256 Signature V4 lalu PUT ke R2;
//           jika tidak dikonfigurasi/gagal, otomatis fallback ke Data URI base64
// Output  : array ['ok' => bool, 'url' => string, 'storage' => 'r2'|'data_uri', ...]
// ------------------------------------------------------------------------
function r2_upload_bytes(string $objectKey, string $binaryBody, string $contentType = 'image/webp'): array {
    $fallbackDataUri = 'data:' . $contentType . ';base64,' . base64_encode($binaryBody);

    if (!r2_is_configured()) {
        return [
            'ok'      => true,
            'url'     => $fallbackDataUri,
            'storage' => 'data_uri',
            'note'    => 'R2 credentials not configured. Stored as Data URI.',
        ];
    }

    $cfg = r2_get_config();
    $rawAccount = trim($cfg['account_id']);
    // Normalisasi: jika user memasukkan URL atau hostname, ambil ID murninya
    $rawAccount = preg_replace('#^https?://#i', '', $rawAccount);
    $accountId = explode('.', $rawAccount)[0];
    $accountId = trim($accountId, '/');

    $accessKey = trim($cfg['access_key']);
    $secretKey = trim($cfg['secret_key']);
    $bucket    = trim($cfg['bucket']);
    $publicUrl = rtrim(trim($cfg['public_url']), '/');

    $objectKey = ltrim($objectKey, '/');
    $host = "{$accountId}.r2.cloudflarestorage.com";
    $uriPath = "/{$bucket}/{$objectKey}";
    $endpoint = "https://{$host}{$uriPath}";

    $payloadHash = hash('sha256', $binaryBody);
    $amzDate = gmdate('Ymd\THis\Z');
    $dateStamp = gmdate('Ymd');
    $region = 'auto';
    $service = 's3';

    // Canonical Headers (must be lowercase and sorted alphabetically)
    $canonicalHeaders = "content-type:{$contentType}\n" .
                        "host:{$host}\n" .
                        "x-amz-content-sha256:{$payloadHash}\n" .
                        "x-amz-date:{$amzDate}\n";
    $signedHeaders = "content-type;host;x-amz-content-sha256;x-amz-date";

    // Canonical Request
    $canonicalRequest = "PUT\n" .
                        $uriPath . "\n" .
                        "\n" .
                        $canonicalHeaders . "\n" .
                        $signedHeaders . "\n" .
                        $payloadHash;

    // String to Sign
    $credentialScope = "{$dateStamp}/{$region}/{$service}/aws4_request";
    $stringToSign = "AWS4-HMAC-SHA256\n" .
                    $amzDate . "\n" .
                    $credentialScope . "\n" .
                    hash('sha256', $canonicalRequest);

    // Calculate Signature Key
    $kDate    = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
    $kRegion  = hash_hmac('sha256', $region, $kDate, true);
    $kService = hash_hmac('sha256', $service, $kRegion, true);
    $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
    $signature = hash_hmac('sha256', $stringToSign, $kSigning);

    $authHeader = "AWS4-HMAC-SHA256 Credential={$accessKey}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

    $headers = [
        'Host: ' . $host,
        'Content-Type: ' . $contentType,
        'x-amz-date: ' . $amzDate,
        'x-amz-content-sha256: ' . $payloadHash,
        'Authorization: ' . $authHeader,
        'Content-Length: ' . strlen($binaryBody),
    ];

    if (!function_exists('curl_init')) {
        return [
            'ok'      => true,
            'url'     => $fallbackDataUri,
            'storage' => 'data_uri',
            'note'    => 'cURL not available. Stored as Data URI.',
        ];
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'PUT',
        CURLOPT_POSTFIELDS     => $binaryBody,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if (($httpCode === 200 || $httpCode === 201) && empty($curlErr)) {
        $finalUrl = rtrim($publicUrl, '/') . '/' . $objectKey;
        return [
            'ok'      => true,
            'url'     => $finalUrl,
            'storage' => 'r2',
        ];
    }

    // Automatic Fallback to Data URI on error
    return [
        'ok'       => true,
        'url'      => $fallbackDataUri,
        'storage'  => 'data_uri',
        'fallback' => true,
        'error'    => "R2 HTTP {$httpCode}: {$curlErr}",
    ];
}

// ------------------------------------------------------------------------
// [TAHAP 5] Pengambilan Objek Biner dari R2 (GET + AWS SigV4)
// Input   : string $objectKey (kunci path objek di dalam bucket R2)
// Proses  : Menandatangani request HTTP GET dengan AWS Signature V4 dan
//           mengambil isi biner objek via cURL (dipakai oleh proxy media.php)
// Output  : array ['ok' => true, 'body' => string] atau ['ok' => false, 'error' => string]
// ------------------------------------------------------------------------
function r2_get_object(string $objectKey): array {
    if (!r2_is_configured()) {
        return ['ok' => false, 'error' => 'R2 not configured'];
    }

    $cfg = r2_get_config();
    $rawAccount = preg_replace('#^https?://#i', '', trim($cfg['account_id']));
    $accountId = trim(explode('.', $rawAccount)[0], '/');
    $accessKey = trim($cfg['access_key']);
    $secretKey = trim($cfg['secret_key']);
    $bucket    = trim($cfg['bucket']);

    $objectKey = ltrim($objectKey, '/');
    $host = "{$accountId}.r2.cloudflarestorage.com";
    $uriPath = "/{$bucket}/{$objectKey}";

    $payloadHash = hash('sha256', '');
    $amzDate = gmdate('Ymd\THis\Z');
    $dateStamp = gmdate('Ymd');

    $canonicalHeaders = "host:{$host}\n" .
                        "x-amz-content-sha256:{$payloadHash}\n" .
                        "x-amz-date:{$amzDate}\n";
    $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';

    $canonicalRequest = "GET\n" .
                        $uriPath . "\n" .
                        "\n" .
                        $canonicalHeaders . "\n" .
                        $signedHeaders . "\n" .
                        $payloadHash;

    $credentialScope = "{$dateStamp}/auto/s3/aws4_request";
    $stringToSign = "AWS4-HMAC-SHA256\n" .
                    $amzDate . "\n" .
                    $credentialScope . "\n" .
                    hash('sha256', $canonicalRequest);

    $kDate    = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
    $kRegion  = hash_hmac('sha256', 'auto', $kDate, true);
    $kService = hash_hmac('sha256', 's3', $kRegion, true);
    $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
    $signature = hash_hmac('sha256', $stringToSign, $kSigning);

    $authHeader = "AWS4-HMAC-SHA256 Credential={$accessKey}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'cURL not available'];
    }

    $ch = curl_init("https://{$host}{$uriPath}");
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'GET',
        CURLOPT_HTTPHEADER     => [
            'Host: ' . $host,
            'x-amz-date: ' . $amzDate,
            'x-amz-content-sha256: ' . $payloadHash,
            'Authorization: ' . $authHeader,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);

    $body = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($httpCode !== 200 || $body === false || !empty($curlErr)) {
        return ['ok' => false, 'error' => "R2 HTTP {$httpCode}: {$curlErr}"];
    }

    return ['ok' => true, 'body' => $body];
}

// ------------------------------------------------------------------------
// [TAHAP 6] Konversi URL Publik R2 ke URL Proxy Same-Origin (media.php)
// Input   : mixed $url (URL publik R2, Data URI, atau string kosong)
// Proses  : Jika URL berawalan R2_PUBLIC_URL, mengekstrak object key dan
//           mengubahnya menjadi base_url('media.php?key=...') agar kebal blokir ISP
// Output  : string URL proxy same-origin atau nilai asli jika bukan URL R2
// ------------------------------------------------------------------------
function r2_display_url($url) {
    if (!is_string($url) || $url === '' || strpos($url, 'data:') === 0) {
        return $url;
    }

    $cfg = r2_get_config();
    $base = rtrim((string) ($cfg['public_url'] ?? ''), '/');
    if ($base === '') {
        return $url;
    }

    $prefix = $base . '/';
    if (strpos($url, $prefix) !== 0) {
        return $url;
    }

    $key = substr($url, strlen($prefix));
    if ($key === '') {
        return $url;
    }

    if (!function_exists('base_url')) {
        require_once __DIR__ . '/app.php';
    }

    return base_url('media.php?key=' . rawurlencode($key));
}
