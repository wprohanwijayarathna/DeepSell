<?php
/**
 * DeepSell - Database Connection & Core Helper Functions
 * Uses PHP Data Objects (PDO) with Prepared Statements
 */

// Enable strict error reporting for development / production safety
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Database configuration defaults (Can be overridden via environment variables or a local config)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'deepsell');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a singleton PDO instance with strict prepared statement and error configuration
 *
 * @return PDO
 */
function getDBConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Send formatted JSON error if database connection fails
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => 'Database connection failed. Please ensure MySQL is running and deepsell database is imported.',
                'details' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    return $pdo;
}

/**
 * Standardized JSON response helper
 *
 * @param mixed $data
 * @param int $statusCode
 */
function jsonResponse($data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

    // Handle preflight
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        exit;
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Standardized Error JSON response
 *
 * @param string $message
 * @param int $statusCode
 * @param array $extra
 */
function jsonError(string $message, int $statusCode = 400, array $extra = []): void {
    $response = array_merge([
        'success' => false,
        'error'   => $message
    ], $extra);
    jsonResponse($response, $statusCode);
}

/**
 * Clean & sanitize user string input
 *
 * @param mixed $data
 * @return mixed
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    if (is_string($data)) {
        return trim(strip_tags($data));
    }
    return $data;
}

/**
 * Get all store settings as key => value associative array
 *
 * @return array
 */
function getStoreSettings(): array {
    try {
        $db = getDBConnection();
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
        $rows = $stmt->fetchAll();
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    } catch (Exception $e) {
        return [
            'store_name'      => 'DeepSell',
            'whatsapp_number' => '94771234567',
            'store_phone'     => '+94 77 123 4567',
            'store_email'     => 'support@deepsell.lk',
            'store_address'   => '123 Galle Road, Colombo 03, Sri Lanka',
            'currency'        => 'LKR',
            'currency_symbol' => 'Rs. '
        ];
    }
}

/**
 * Get single store setting value
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getStoreSetting(string $key, $default = null) {
    $settings = getStoreSettings();
    return $settings[$key] ?? $default;
}
