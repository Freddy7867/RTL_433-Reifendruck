<?php
// get_data.php - robuste Version gegen Apache/rtl_433 Hänger
// WICHTIG: Sensor-IDs unten eintragen.

header('Content-Type: application/json; charset=utf-8');

$sensorMap = [
    'HIER_ID_VL' => 'VL',
    'HIER_ID_VR' => 'VR',
    'HIER_ID_HL' => 'HL',
    'HIER_ID_HR' => 'HR',
];

$cacheFile = sys_get_temp_dir() . '/reifendruck_cache.json';
$lockFile  = sys_get_temp_dir() . '/reifendruck_rtl433.lock';

function emptyResult($cached = false, $message = '') {
    return [
        'ok' => true,
        'cached' => $cached,
        'message' => $message,
        'updated_at' => time(),
        'data' => [
            'VL' => [],
            'VR' => [],
            'HL' => [],
            'HR' => []
        ]
    ];
}

function outputJson($payload) {
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function outputCacheOrFallback($cacheFile, $message) {
    if (is_file($cacheFile)) {
        $cache = json_decode(file_get_contents($cacheFile), true);
        if (is_array($cache)) {
            $cache['cached'] = true;
            $cache['message'] = $message;
            outputJson($cache);
        }
    }
    outputJson(emptyResult(true, $message));
}

$lock = fopen($lockFile, 'c');
if (!$lock) {
    outputCacheOrFallback($cacheFile, 'Lock-Datei konnte nicht geöffnet werden');
}

// Wenn schon ein rtl_433 Lauf aktiv ist, NICHT noch einen starten.
// Dadurch hängt Apache nicht mit mehreren parallelen sudo/rtl_433 Prozessen voll.
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    outputCacheOrFallback($cacheFile, 'Messung läuft bereits, zeige Cache');
}

$result = emptyResult(false, 'Neue Messung');

// Kein grep verwenden: rtl_433 liefert JSON-Zeilen, PHP filtert die Sensor-IDs selbst.
// -T 30 bedeutet: rtl_433 wartet bis zu 30 Sekunden. timeout verhindert Endloshänger.
$command = 'sudo timeout 35s rtl_433 -F json -T 30 -R 88 2>/dev/null';
$pipe = popen($command, 'r');

if (!$pipe) {
    flock($lock, LOCK_UN);
    outputCacheOrFallback($cacheFile, 'rtl_433 konnte nicht gestartet werden');
}

while (($line = fgets($pipe, 4096)) !== false) {
    $json = json_decode(trim($line), true);
    if (!is_array($json) || !isset($json['id'])) {
        continue;
    }

    $id = (string)$json['id'];
    if (!isset($sensorMap[$id])) {
        continue; // unbekannte Sensoren ignorieren, kein kaputter Array-Key
    }

    $pos = $sensorMap[$id];

    if (!isset($json['pressure_PSI'])) {
        continue;
    }

    $pressureBar = number_format(((float)$json['pressure_PSI']) / 14.5038, 2, ',', '.');
    $temperature = isset($json['temperature_C']) ? number_format((float)$json['temperature_C'], 0, ',', '.') : '?';

    // Nur letzter gültiger Wert pro Reifen bleibt stehen.
    $result['data'][$pos] = [
        '<div>' . $pressureBar . ' Bar</div><div>' . $temperature . ' °C</div>'
    ];
}

pclose($pipe);
$result['updated_at'] = time();

file_put_contents($cacheFile, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
flock($lock, LOCK_UN);
fclose($lock);

outputJson($result);
