<?php
// Central DB configuration + PDO connection.
date_default_timezone_set('Asia/Manila');

// Auto-detect BASE_URL ('' at InfinityFree web root, '/crossrent' in XAMPP subfolder).
$projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: dirname(__DIR__));
$scriptFile  = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
$scriptName  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$autoBase    = '';
if ($scriptFile !== '' && $scriptName !== '' && strpos($scriptFile, $projectRoot) === 0) {
    $relScript = substr($scriptFile, strlen($projectRoot));
    if ($relScript !== '' && substr($scriptName, -strlen($relScript)) === $relScript) {
        $autoBase = rtrim(substr($scriptName, 0, -strlen($relScript)), '/');
    }
}
define('BASE_URL', $autoBase);

// Local XAMPP vs InfinityFree production database credentials.
$httpHost = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
$isLocal  = $httpHost === 'localhost' || strpos($httpHost, '127.0.0.1') === 0 || strpos($httpHost, 'localhost:') === 0;

if ($isLocal) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'crossrent');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // Replace these with your InfinityFree MySQL details from VistaPanel > MySQL Databases.
    define('DB_HOST', 'sqlXXX.infinityfree.com');
    define('DB_NAME', 'if0_XXXXXXXX_crossrent');
    define('DB_USER', 'if0_XXXXXXXX');
    define('DB_PASS', 'YOUR_INFINITYFREE_DB_PASSWORD');
}

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('LOG_FILE',   __DIR__ . '/../logs/error.log');
if (!is_dir(UPLOAD_DIR)) { @mkdir(UPLOAD_DIR, 0755, true); }
if (!is_dir(dirname(LOG_FILE))) { @mkdir(dirname(LOG_FILE), 0755, true); }

// Returns the shared database connection.
function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
        ]);
        try {
            $pdo->exec("SET time_zone = '+08:00'");
        } catch (PDOException $tzEx) {
            // Ignore if shared hosting restricts session time_zone.
        }
    } catch (PDOException $e) {
        @file_put_contents(LOG_FILE, '[' . date('c') . '] DB FAIL: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
        http_response_code(500);
        die('Service temporarily unavailable. Please try again later.');
    }
    return $pdo;
}