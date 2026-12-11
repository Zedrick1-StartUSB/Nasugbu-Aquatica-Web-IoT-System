<?php
require_once __DIR__ . '/config.php';
$dbConnection = $database->getConnection();
require_api_key();

try {
    $heartbeat = $dbConnection->prepare(
        'INSERT INTO device_heartbeat (device_name, last_seen) VALUES (?, NOW())
         ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen)'
    );
    $heartbeat->execute(array('ESP32'));
} catch (PDOException $error) {
    error_log('Device heartbeat update failed: ' . $error->getMessage());
}

try {
    $dbConnection->beginTransaction();

    $schedules = $dbConnection->query(
        "SELECT id, feed_time
         FROM feeder_schedules
         WHERE is_enabled = 1
           AND feed_time <= CURTIME()
           AND (last_triggered_date IS NULL OR last_triggered_date < CURDATE())
         ORDER BY feed_time
         FOR UPDATE"
    )->fetchAll();

    foreach ($schedules as $schedule) {
        $scheduledAt = new DateTime(date('Y-m-d') . ' ' . $schedule['feed_time']);
        $secondsLate = max(0, time() - $scheduledAt->getTimestamp());

        $status = $secondsLate <= 600 ? 'pending' : 'expired';
        $insert = $dbConnection->prepare(
            'INSERT INTO feeder_commands (source, schedule_id, status)
             VALUES (\'schedule\', ?, ?)'
        );
        $insert->execute(array((int) $schedule['id'], $status));

        $update = $dbConnection->prepare(
            'UPDATE feeder_schedules SET last_triggered_date = CURDATE() WHERE id = ?'
        );
        $update->execute(array((int) $schedule['id']));
    }

    // Prevent commands from staying active forever when the feeder is offline.
    $dbConnection->exec(
        "UPDATE feeder_commands
         SET status = 'expired'
         WHERE (status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE))
            OR (status = 'sent' AND sent_at < DATE_SUB(NOW(), INTERVAL 2 MINUTE))"
    );

    $command = $dbConnection->query(
        "SELECT id
         FROM feeder_commands
         WHERE status = 'pending'
         ORDER BY created_at, id
         LIMIT 1
         FOR UPDATE"
    )->fetch();

    if (!$command) {
        $dbConnection->commit();
        header('Content-Type: text/plain; charset=utf-8');
        exit('NONE');
    }

    $markSent = $dbConnection->prepare(
        "UPDATE feeder_commands SET status = 'sent', sent_at = NOW() WHERE id = ? AND status = 'pending'"
    );
    $markSent->execute(array((int) $command['id']));
    $dbConnection->commit();

    header('Content-Type: text/plain; charset=utf-8');
    echo 'FEED,' . (int) $command['id'];
} catch (Throwable $error) {
    if ($dbConnection->inTransaction()) {
        $dbConnection->rollBack();
    }
    http_response_code(500);
    exit('Server error');
}
