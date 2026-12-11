<?php

date_default_timezone_set('Asia/Manila');

const API_KEY = 'aquatica123';

final class Database
{
    private static ?self $instance = null;
    private PDO $connection;

    private function __construct()
    {
        //Deployment Connection Hostinger Database Credentials
        $hostname = 'localhost';
        $username = 'u778979584_aquatica';
        $password = '2fx4+xuUs;';
        $dbname = 'u778979584_aquatica';

        // Localhost connection
        // $hostname = 'localhost';
        // $username = 'root';
        // $password = '';
        // $dbname = 'nasugbu_aquatica';

        $this->connection = new PDO(
            "mysql:host={$hostname};dbname={$dbname};charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $this->connection->exec("SET time_zone = '+08:00'");
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}

try {
    $database = Database::getInstance();
} catch (PDOException $error) {
    http_response_code(500);
    exit('Database connection failed.');
}

function json_response($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function require_api_key()
{
    $key = isset($_REQUEST['key']) ? (string) $_REQUEST['key'] : '';
    if ($key === '' || !hash_equals(API_KEY, $key)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function post_integer($name, $minimum, $maximum)
{
    if (!isset($_POST[$name]) || filter_var($_POST[$name], FILTER_VALIDATE_INT) === false) {
        return null;
    }

    $value = (int) $_POST[$name];
    return ($value >= $minimum && $value <= $maximum) ? $value : null;
}
