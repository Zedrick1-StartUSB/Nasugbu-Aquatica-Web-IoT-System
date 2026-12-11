<?php
require_once __DIR__ . '/config.php';
$dbConnection = $database->getConnection();

try {
    $row = $dbConnection->query(
        "SELECT
            (SELECT temperature FROM sensor_readings WHERE temperature IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS temperature,
            (SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM sensor_readings WHERE temperature IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS temperature_age,
            (SELECT humidity FROM sensor_readings WHERE humidity IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS humidity,
            (SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM sensor_readings WHERE humidity IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS humidity_age,
            (SELECT ph FROM sensor_readings WHERE ph IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS ph,
            (SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM sensor_readings WHERE ph IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS ph_age,
            (SELECT created_at FROM sensor_readings ORDER BY created_at DESC, id DESC LIMIT 1) AS created_at,
            (SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM sensor_readings ORDER BY created_at DESC, id DESC LIMIT 1) AS age_seconds,
            (SELECT created_at FROM sensor_readings WHERE temperature IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS temperature_seen,
            (SELECT created_at FROM sensor_readings WHERE humidity IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS humidity_seen,
            (SELECT created_at FROM sensor_readings WHERE ph IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS ph_seen"
    )->fetch();

    $heartbeat = null;
    try {
        $heartbeatQuery = $dbConnection->prepare(
            'SELECT last_seen, TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS age_seconds
             FROM device_heartbeat WHERE device_name = ? LIMIT 1'
        );
        $heartbeatQuery->execute(array('ESP32'));
        $heartbeat = $heartbeatQuery->fetch();
    } catch (PDOException $error) {
        error_log('Device heartbeat lookup failed: ' . $error->getMessage());
    }

    $temperatureAge = $row['temperature_age'] !== null ? (int) $row['temperature_age'] : null;
    $humidityAge = $row['humidity_age'] !== null ? (int) $row['humidity_age'] : null;
    $phAge = $row['ph_age'] !== null ? (int) $row['ph_age'] : null;
    $dhtAges = array_values(array_filter(array($temperatureAge, $humidityAge), function ($age) {
        return $age !== null;
    }));
    $dhtAge = $dhtAges ? max($dhtAges) : null;
    $deviceAge = $heartbeat
        ? (int) $heartbeat['age_seconds']
        : ($row['age_seconds'] !== null ? (int) $row['age_seconds'] : null);
    $deviceLastSeen = $heartbeat ? $heartbeat['last_seen'] : $row['created_at'];
    $deviceStatus = $deviceAge !== null && $deviceAge <= 5 ? 'ok' : 'offline';

    json_response(array(
        'temperature' => $row['temperature'] !== null ? (float) $row['temperature'] : null,
        'humidity' => $row['humidity'] !== null ? (float) $row['humidity'] : null,
        'ph' => $row['ph'] !== null ? (float) $row['ph'] : null,
        'temperature_age' => $temperatureAge,
        'humidity_age' => $humidityAge,
        'ph_age' => $phAge,
        'age_seconds' => $row['age_seconds'] !== null ? (int) $row['age_seconds'] : null,
        'created_at' => $row['created_at'],
        'server_time' => date(DATE_ATOM),
        'components' => array(
            'device' => array(
                'status' => $deviceStatus,
                'age_seconds' => $deviceAge,
                'last_seen' => $deviceLastSeen,
            ),
            'dht11' => array(
                'status' => $dhtAge === null ? 'no_data' : ($dhtAge <= 10 ? 'ok' : 'stale'),
                'age_seconds' => $dhtAge,
                'last_seen' => $dhtAge === null ? null : ($temperatureAge !== null && $temperatureAge >= (int) $humidityAge
                    ? $row['temperature_seen']
                    : $row['humidity_seen']),
            ),
            'ph_sensor' => array(
                'status' => $phAge === null ? 'no_data' : ($phAge <= 10 ? 'ok' : 'stale'),
                'age_seconds' => $phAge,
                'last_seen' => $row['ph_seen'],
            ),
            'feeder' => array('status' => $deviceStatus),
        ),
    ));
} catch (PDOException $error) {
    error_log('Latest sensor query failed: ' . $error->getMessage());
    json_response(array('ok' => false, 'message' => 'Latest sensor data is temporarily unavailable'), 500);
}
