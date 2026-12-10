<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Isokoni API - Bootstrap & Front Controller
|--------------------------------------------------------------------------
*/

use Isokoni\Api\Core\Router;
use Dotenv\Dotenv;
use Core\Services\MailConfigService;

/*
|--------------------------------------------------------------------------
| Absolute Paths
|--------------------------------------------------------------------------
*/

const API_BASE_PATH = __DIR__;

/*
|--------------------------------------------------------------------------
| Composer Autoload
|--------------------------------------------------------------------------
*/

$autoload = API_BASE_PATH . '/vendor/autoload.php';

if (! file_exists($autoload)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Autoload file missing. Run composer install inside /api folder.'
    ]);
    exit;
}

require_once $autoload;

/*
|--------------------------------------------------------------------------
| Load .env  (must come before helpers so $_ENV is populated)
|--------------------------------------------------------------------------
*/

if (file_exists(API_BASE_PATH . '/.env')) {
    $dotenv = Dotenv::createImmutable(API_BASE_PATH);
    $dotenv->load();
}

/*
|--------------------------------------------------------------------------
| Load Helpers  (loaded after .env so image_url() reads ASSET_URL correctly)
|--------------------------------------------------------------------------
*/

require_once API_BASE_PATH . '/helpers/url_helper.php';

/*
|--------------------------------------------------------------------------
| Debug Mode  (controlled entirely by APP_DEBUG in .env)
|--------------------------------------------------------------------------
*/

$isDebug = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL);

if ($isDebug) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

/*
|--------------------------------------------------------------------------
| CORS (Flutter + Web Compatible)
|--------------------------------------------------------------------------
*/

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: $origin");
header("Vary: Origin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Api-Key, Accept");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/*
|--------------------------------------------------------------------------
| Load Configuration Files
|--------------------------------------------------------------------------
*/

$GLOBALS['config'] = [
    'app'      => require API_BASE_PATH . '/config/app.php',
    'database' => require API_BASE_PATH . '/config/database.php',
    'email'    => require API_BASE_PATH . '/config/email.php',
];

/*
|--------------------------------------------------------------------------
| Create Database Connection
|--------------------------------------------------------------------------
*/

$db = $GLOBALS['config']['database'];

$dsn = sprintf(
    '%s:host=%s;port=%s;dbname=%s;charset=%s',
    $db['driver'],
    $db['host'],
    $db['port'],
    $db['database'],
    $db['charset']
);

try {
    $pdo = new PDO(
        $dsn,
        $db['username'],
        $db['password'],
        $db['options']
    );

    $GLOBALS['pdo'] = $pdo;

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $isDebug
            ? $e->getMessage()
            : 'Database connection failed.',
    ]);

    exit;
}

/*
|--------------------------------------------------------------------------
| Load Mail Config From Database (Brevo)
|--------------------------------------------------------------------------
*/

MailConfigService::load($GLOBALS['pdo']);

/*
|--------------------------------------------------------------------------
| Auction Auto-Transition (runs opportunistically on every request)
|--------------------------------------------------------------------------
|
| Auction::autoTransitionDueAuctions() flips scheduled auctions to
| active and active ones to ended once their time has come. It used to
| only run as a side effect of loading the auction listings page, so a
| due auction could sit stale until someone happened to browse
| auctions. Running it here means any request at all — not just
| auction ones — keeps statuses current, without needing real cron
| access on the host. Throttled to once every 60s via a marker file's
| mtime, so the app's frequent polling (e.g. 5s bid refresh) doesn't
| turn this into a query on every single call. Must never break the
| actual request, so any failure here is swallowed silently.
*/

try {
    $cacheDir = API_BASE_PATH . '/storage/cache';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }

    $lockFile = $cacheDir . '/auction_transition.lock';

    if (!file_exists($lockFile) || (time() - filemtime($lockFile)) >= 60) {
        touch($lockFile);
        (new \Isokoni\Api\Models\Auction($GLOBALS['pdo']))->autoTransitionDueAuctions();
    }
} catch (\Throwable $e) {
    // Never let this block the actual request.
}

/*
|--------------------------------------------------------------------------
| Parse Request
|--------------------------------------------------------------------------
*/

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri    = $_SERVER['REQUEST_URI'] ?? '/';

if (($pos = strpos($uri, '?')) !== false) {
    $uri = substr($uri, 0, $pos);
}

$path = '/' . ltrim($uri, '/');

/*
|--------------------------------------------------------------------------
| Boot Router
|--------------------------------------------------------------------------
*/

$router = new Router(
    method: $method,
    path: $path,
    basePath: '',
    config: $GLOBALS['config']['app']
);

/*
|--------------------------------------------------------------------------
| Load Routes
|--------------------------------------------------------------------------
*/

require_once API_BASE_PATH . '/routes/api.php';

/*
|--------------------------------------------------------------------------
| Dispatch
|--------------------------------------------------------------------------
*/

try {

    $response = $router->dispatch();

    if ($response !== null) {
        echo is_string($response)
            ? $response
            : json_encode($response);
    }

} catch (\Throwable $e) {

    http_response_code(500);

    $output = [
        'success' => false,
        'message' => $isDebug ? $e->getMessage() : 'An unexpected error occurred.',
    ];

    if ($isDebug) {
        $output['trace'] = $e->getTraceAsString();
    }

    echo json_encode($output);
    exit;
}
