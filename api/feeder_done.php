<?php
require_once __DIR__ . '/config.php';
$dbConnection = $database->getConnection();
require_api_key();

$id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : false;
if ($id === false || $id < 1) {
    http_response_code(400);
    exit('Invalid id');
}

$update = $dbConnection->prepare(
    "UPDATE feeder_commands
     SET status = 'done', done_at = NOW()
     WHERE id = ? AND status = 'sent'"
);
$update->execute(array($id));

if ($update->rowCount() !== 1) {
    http_response_code(400);
    exit('Invalid command');
}

header('Content-Type: text/plain; charset=utf-8');
echo 'OK';
