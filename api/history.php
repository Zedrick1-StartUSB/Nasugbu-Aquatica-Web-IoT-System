<?php
require_once __DIR__ . '/config.php';
$dbConnection = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(array('ok' => false, 'message' => 'GET required'), 405);
}

$ranges = array(
    '5m' => array(300, 1),
    '1h' => array(3600, 12),
    '24h' => array(86400, 288),
    '7d' => array(604800, 2016),
);
$range = isset($_GET['range']) ? (string) $_GET['range'] : '5m';
if (!isset($ranges[$range])) {
    json_response(array('ok' => false, 'message' => 'Invalid range'), 400);
}

list(, $bucketSeconds) = $ranges[$range];
$pointCount = 300;
$now = time();
$lastBucket = (int) floor($now / $bucketSeconds);
$firstBucket = $lastBucket - $pointCount + 1;
$startTime = $firstBucket * $bucketSeconds;
$endTime = ($lastBucket + 1) * $bucketSeconds;

try {
    $historyQuery = $dbConnection->prepare(
        'SELECT FLOOR(UNIX_TIMESTAMP(created_at) / ?) AS bucket,
                AVG(temperature) AS temperature,
                AVG(humidity) AS humidity,
                AVG(ph) AS ph
         FROM sensor_readings
         WHERE created_at >= ? AND created_at < ?
         GROUP BY bucket
         ORDER BY bucket'
    );
    $historyQuery->execute(array(
        $bucketSeconds,
        date('Y-m-d H:i:s', $startTime),
        date('Y-m-d H:i:s', $endTime),
    ));

    $buckets = array();
    foreach ($historyQuery->fetchAll() as $row) {
        $buckets[(int) $row['bucket']] = $row;
    }

    $points = array();
    for ($bucket = $firstBucket; $bucket <= $lastBucket; $bucket++) {
        $row = isset($buckets[$bucket]) ? $buckets[$bucket] : array();
        $points[] = array(
            't' => $bucket * $bucketSeconds,
            'temperature' => isset($row['temperature']) && $row['temperature'] !== null ? (float) $row['temperature'] : null,
            'humidity' => isset($row['humidity']) && $row['humidity'] !== null ? (float) $row['humidity'] : null,
            'ph' => isset($row['ph']) && $row['ph'] !== null ? (float) $row['ph'] : null,
        );
    }

    $statsQuery = $dbConnection->prepare(
        'SELECT MIN(temperature) AS temperature_min, AVG(temperature) AS temperature_avg, MAX(temperature) AS temperature_max,
                MIN(humidity) AS humidity_min, AVG(humidity) AS humidity_avg, MAX(humidity) AS humidity_max,
                MIN(ph) AS ph_min, AVG(ph) AS ph_avg, MAX(ph) AS ph_max
         FROM sensor_readings
         WHERE created_at >= ? AND created_at < ?'
    );
    $statsQuery->execute(array(
        date('Y-m-d H:i:s', $startTime),
        date('Y-m-d H:i:s', $endTime),
    ));
    $row = $statsQuery->fetch();
    $stats = array();
    foreach (array('temperature', 'humidity', 'ph') as $metric) {
        $stats[$metric] = array(
            'min' => $row[$metric . '_min'] !== null ? (float) $row[$metric . '_min'] : null,
            'avg' => $row[$metric . '_avg'] !== null ? (float) $row[$metric . '_avg'] : null,
            'max' => $row[$metric . '_max'] !== null ? (float) $row[$metric . '_max'] : null,
        );
    }

    json_response(array(
        'range' => $range,
        'bucket_seconds' => $bucketSeconds,
        'points' => $points,
        'stats' => $stats,
    ));
} catch (PDOException $error) {
    error_log('Sensor history query failed: ' . $error->getMessage());
    json_response(array('ok' => false, 'message' => 'Sensor history is temporarily unavailable'), 500);
}
