<?php
require_once __DIR__ . '/config.php';
$dbConnection = $database->getConnection();

$online = false;
try {
    $heartbeat = $dbConnection->prepare(
        'SELECT last_seen FROM device_heartbeat WHERE device_name = ? LIMIT 1'
    );
    $heartbeat->execute(array('ESP32'));
    $lastHeartbeat = $heartbeat->fetchColumn();
    if ($lastHeartbeat !== false) {
        $online = strtotime($lastHeartbeat) >= time() - 5;
    } else {
        $latestReading = $dbConnection->query(
            'SELECT created_at FROM sensor_readings ORDER BY id DESC LIMIT 1'
        )->fetchColumn();
        $online = $latestReading !== false && strtotime($latestReading) >= time() - 5;
    }
} catch (PDOException $error) {
    error_log('Feeder/device status lookup failed: ' . $error->getMessage());
    $latestReading = $dbConnection->query(
        'SELECT created_at FROM sensor_readings ORDER BY id DESC LIMIT 1'
    )->fetchColumn();
    $online = $latestReading !== false && strtotime($latestReading) >= time() - 5;
}

$pending = $dbConnection->query("SELECT id FROM feeder_commands WHERE status = 'pending' LIMIT 1")->fetch();
$sent = $dbConnection->query("SELECT id FROM feeder_commands WHERE status = 'sent' LIMIT 1")->fetch();
$state = $sent ? 'feeding' : ($pending ? 'waiting' : 'idle');

$lastFed = $dbConnection->query(
    "SELECT done_at, source FROM feeder_commands
     WHERE status = 'done' ORDER BY done_at DESC, id DESC LIMIT 1"
)->fetch();

$next = $dbConnection->query(
    "SELECT DATE_FORMAT(feed_time, '%H:%i') AS feed_time
     FROM feeder_schedules
     WHERE is_enabled = 1 AND feed_time >= CURTIME()
     ORDER BY feed_time LIMIT 1"
)->fetchColumn();
if (!$next) {
    $next = $dbConnection->query(
        "SELECT DATE_FORMAT(feed_time, '%H:%i') AS feed_time
         FROM feeder_schedules WHERE is_enabled = 1 ORDER BY feed_time LIMIT 1"
    )->fetchColumn();
}

$history = $dbConnection->query(
    "SELECT id, source, status, created_at, done_at
     FROM feeder_commands ORDER BY created_at DESC, id DESC LIMIT 5"
)->fetchAll();
foreach ($history as &$row) {
    $row['id'] = (int) $row['id'];
}

json_response(array(
    'online' => (bool) $online,
    'state' => $state,
    'last_fed' => $lastFed ? array(
        'time' => $lastFed['done_at'],
        'source' => $lastFed['source'],
    ) : null,
    'next_feed' => $next ?: null,
    'history' => $history,
));
