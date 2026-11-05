<?php
/**
 * Loaded at the top of every page: config, session, database, helpers.
 */
if (defined('ESTATEHUB_BOOT')) {
    return;
}
define('ESTATEHUB_BOOT', true);
define('ROOT_DIR', dirname(__DIR__));

require_once ROOT_DIR . '/config.php';

error_reporting(E_ALL); 
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// Make mysqli return false on errors (instead of throwing) on every PHP version.
mysqli_report(MYSQLI_REPORT_OFF);

// ---- Session (hardened cookie) ----
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    session_start();
}

// ---- Basic security headers ----
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once ROOT_DIR . '/includes/helpers.php';
require_once ROOT_DIR . '/includes/icons.php';

// ---- Friendly error page instead of a white screen ----
set_exception_handler(function ($ex) {
    error_log('EstateHub: ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
    show_error_page(500, 'Something went wrong', 'An unexpected error occurred. Please try again in a moment.');
});

// ---- Database ----
$conn = null;
if (!defined('NO_DB')) {
    $conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    if (!$conn) {
        error_log('EstateHub DB connection failed: ' . mysqli_connect_error());
        if (is_file(ROOT_DIR . '/install.php') && !is_file(ROOT_DIR . '/install.lock')) {
            redirect('install.php');
        }
        show_error_page(503, 'Service temporarily unavailable', 'We could not connect to the database. Please check config.php and make sure MySQL is running.');
    }
    mysqli_set_charset($conn, 'utf8mb4');

    // First run: database exists but tables were never created -> send to the installer.
    if (!is_file(ROOT_DIR . '/install.lock')) {
        $probe = mysqli_query($conn, "SELECT 1 FROM properties LIMIT 1");
        if ($probe === false && is_file(ROOT_DIR . '/install.php')) {
            redirect('install.php');
        }
    }
}
