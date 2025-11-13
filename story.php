<?php
// ✅ Gi-set ang base URL sa API aron dili malusot ug ilisan ang endpoint
define('DISNEY_API_BASE','https://api.disneyapi.dev/character/');

// ✅ Cache folder settings (para dili pirmi tawag API, mas paspas ug secure)
define('CACHE_DIR', __DIR__ . '/cache');
define('CACHE_TTL', 300); // 300 seconds (5 minutes)

// ✅ Security headers para protektado sa XSS, clickjacking, sniffing ug MITM
header('X-Content-Type-Options: nosniff'); // dili pasagdan ang browser mo-guess sa file type
header('X-Frame-Options: DENY'); // dili pwede e-iframe (prevent clickjacking)
header('Referrer-Policy: no-referrer-when-downgrade'); // protektado ang referrer info
header("Permissions-Policy: interest-cohort=()"); // disable tracking (FLoC)
header("Strict-Transport-Security: max-age=63072000; includeSubDomains; preload"); // enforce HTTPS

// ✅ Sanitizer para malikayan XSS kung naay output nga gikan sa API/user input
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ✅ Check if naa id (avoid tampered request)
if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Bad request.');
}

$rawId = $_GET['id'];

// ✅ Input validation: dapat numero ra (prevent LFI, RFI, SQLi style attack)
if (!ctype_digit($rawId)) {
    http_response_code(400);
    exit('Invalid character id.');
}

$id = (int)$rawId;

// ✅ Buot himuon ang API URL gamit safe nga value
$api_url = DISNEY_API_BASE . $id;

// ✅ Himo ug cache directory kung wala pa (prevent directory traversal)
if (!is_dir(CACHE_DIR)) {
    @mkdir(CACHE_DIR, 0755, true);
}

$cacheFile = CACHE_DIR . "/character_{$id}.json";
$data = null;

// ✅ Check cache una para protektado ug paspas
if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < CACHE_TTL)) {
    $json = @file_get_contents($cacheFile);
    if ($json !== false) {
        $decoded = json_decode($json, true);
        if (json_last_error() === JSON_ERROR_NONE && isset($decoded['data'])) {
            $data = $decoded['data']; // ✅ gamit cached data
        }
    }
}

// ✅ Kung walay cache, proceed fetch API securely gamit CURL
if ($data === null) {
    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3, // limit redirects (anti malicious redirect)
        CURLOPT_TIMEOUT => 8, // Dili tugtan dugay (prevent DoS)
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_USERAGENT => 'SecureDisneyApp/1.0', // avoid blank agent
        CURLOPT_SSL_VERIFYPEER => true, // verify SSL certificate
        CURLOPT_SSL_VERIFYHOST => 2, // strict HTTPS verification
    ]);

    $response = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // ✅ Kung naay error, e-log (for monitoring) ug ayaw ipakita details sa user
    if ($response === false || $httpCode !== 200) {
        error_log("Disney API error for ID={$id} | {$curlErr} | HTTP {$httpCode}");
        http_response_code(502);
        exit('Service temporarily unavailable.');
    }

    // ✅ Validate JSON to avoid injection / corrupt data
    $decoded = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE || !isset($decoded['data'])) {
        error_log("Invalid JSON response for character ID={$id}");
        http_response_code(502);
        exit('Invalid response from server.');
    }

    $data = $decoded['data'];

    // ✅ Atomic cache write (avoid file corruption)
    if (is_dir(CACHE_DIR) && is_writable(CACHE_DIR)) {
        @file_put_contents($cacheFile . '.tmp', $response, LOCK_EX);
        @rename($cacheFile . '.tmp', $cacheFile);
    }
}

// ✅ Convert list to clickable safe links
function makeClickableList(array $items = null) {
    if (empty($items)) return 'N/A';
    $links = [];
    foreach ($items as $item) {
        $label = e($item);
        $href = "https://www.google.com/search?q=" . urlencode($item . ' Disney');
        $links[] = "<a href=\"$href\" target=\"_blank\" rel=\"noopener noreferrer\">$label</a>";
    }
    return implode(', ', $links);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= e($data['name'] ?? 'Character') ?> - Story</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<br><br>
<a href="index.php" class="back">⬅ Back to Characters</a>

<div class="story-container">
    <div class="story-text">
        <h1><?= e($data['name']) ?></h1>
        <hr>

        <p><strong>Films:</strong> <?= makeClickableList($data['films']) ?></p>
        <p><strong>TV Shows:</strong> <?= makeClickableList($data['tvShows']) ?></p>
        <p><strong>Video Games:</strong> <?= makeClickableList($data['videoGames']) ?></p>
        <?php if (!empty($data['shortFilms'])): ?>
        <p><strong>Short Films:</strong> <?= makeClickableList($data['shortFilms']) ?></p>
        <?php endif; ?>
        <?php if (!empty($data['parkAttractions'])): ?>
        <p><strong>Park Attractions:</strong> <?= makeClickableList($data['parkAttractions']) ?></p>
        <?php endif; ?>
    </div>

    <?php if (!empty($data['imageUrl'])): ?>
    <div class="image-wrapper">
        <img src="<?= e($data['imageUrl']) ?>" alt="<?= e($data['name']) ?>" loading="lazy">
    </div>
    <?php endif; ?>
</div>

</body>
</html>
