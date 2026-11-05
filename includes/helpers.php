<?php
/**
 * EstateHub helpers - small, plain functions shared by all pages.
 * Sections: output & request | flash | CSRF | database | auth | formatting | listings | uploads | pagination
 */

/* ------------------------------------------------------------------ */
/* Output & request                                                    */
/* ------------------------------------------------------------------ */

/** Escape a value for safe HTML output. */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function is_post()
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/** Trimmed string from $_POST (arrays are ignored). */
function post($key, $default = '')
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Trimmed string from $_GET (arrays are ignored). */
function query($key, $default = '')
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Path + query of the current request, e.g. "/app/properties.php?type=Villa". */
function current_path()
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if ($uri !== '' && $uri[0] === '/' && substr($uri, 0, 2) !== '//') {
        return $uri;
    }
    return basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
}

/** Current page relative to the app root, e.g. "sell-property.php?id=4" (used for ?next=). */
function current_relative()
{
    $q = $_SERVER['QUERY_STRING'] ?? '';
    return basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') . ($q !== '' ? '?' . $q : '');
}

/** Only allow simple relative paths like "property-details.php?id=3" (blocks open redirects). */
function safe_local_path($path, $default = 'index.php')
{
    $path = (string)$path;
    if ($path === '' || !preg_match('~^[A-Za-z0-9_\-./?=&%+]+$~', $path)) {
        return $default;
    }
    if ($path[0] === '/' || $path[0] === '.' || strpos($path, '//') !== false) {
        return $default;
    }
    return $path;
}

function show_error_page($code, $title, $message)
{
    http_response_code($code);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . '</title><link rel="stylesheet" href="assets/style.css"></head>';
    echo '<body class="error-body"><main class="error-box"><div class="error-code">' . (int)$code . '</div>';
    echo '<h1>' . e($title) . '</h1><p>' . e($message) . '</p>';
    echo '<a class="btn btn-primary" href="index.php">Back to home</a></main></body></html>';
    exit;
}

/* ------------------------------------------------------------------ */
/* Flash messages (shown once after a redirect)                        */
/* ------------------------------------------------------------------ */

function flash($message, $type = 'info')
{
    $_SESSION['flash'][] = array($type, $message);
}

function get_flashes()
{
    $items = $_SESSION['flash'] ?? array();
    unset($_SESSION['flash']);
    return $items;
}

/* ------------------------------------------------------------------ */
/* CSRF protection                                                     */
/* ------------------------------------------------------------------ */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. Redirects back with a message if the token is bad. */
function csrf_check()
{
    // A request bigger than post_max_size arrives with an empty $_POST.
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('The upload was too large. Try fewer or smaller photos.', 'error');
        redirect(current_path());
    }
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        flash('Your session expired. Please try again.', 'error');
        redirect(current_path());
    }
}

/* ------------------------------------------------------------------ */
/* Database (thin wrappers around prepared statements)                 */
/* ------------------------------------------------------------------ */

/** Prepare + bind + execute. Returns the statement, or false on error. */
function db_query($sql, $types = '', $params = array())
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        error_log('SQL prepare failed: ' . mysqli_error($conn) . ' | ' . $sql);
        return false;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        error_log('SQL execute failed: ' . mysqli_stmt_error($stmt) . ' | ' . $sql);
        mysqli_stmt_close($stmt);
        return false;
    }
    return $stmt;
}

/** All rows as an array of associative arrays. */
function db_all($sql, $types = '', $params = array())
{
    $stmt = db_query($sql, $types, $params);
    if (!$stmt) {
        return array();
    }
    $res = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : array();
    mysqli_stmt_close($stmt);
    return $rows;
}

/** First row or null. */
function db_one($sql, $types = '', $params = array())
{
    $rows = db_all($sql, $types, $params);
    return $rows ? $rows[0] : null;
}

/** First column of the first row (e.g. for COUNT(*)) or null. */
function db_value($sql, $types = '', $params = array())
{
    $row = db_one($sql, $types, $params);
    return $row ? reset($row) : null;
}

/** INSERT / UPDATE / DELETE. Returns affected rows, or false on error. */
function db_run($sql, $types = '', $params = array())
{
    $stmt = db_query($sql, $types, $params);
    if (!$stmt) {
        return false;
    }
    $n = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $n;
}

function db_insert_id()
{
    global $conn;
    return (int)mysqli_insert_id($conn);
}

/** Check if a table exists in the database. */
function db_has_table($table)
{
    static $cache = array();
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    global $conn;
    if (!$conn) {
        return false;
    }
    $esc = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $res = @mysqli_query($conn, "SHOW TABLES LIKE '$esc'");
    $cache[$table] = ($res && mysqli_num_rows($res) > 0);
    return $cache[$table];
}

/** Check if a column exists in a specific table. */
function db_has_column($table, $column)
{
    static $cache = array();
    $key = $table . '.' . $column;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    global $conn;
    if (!$conn) {
        return false;
    }
    $tableEsc = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $colEsc   = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    $res = @mysqli_query($conn, "SHOW COLUMNS FROM `$tableEsc` LIKE '$colEsc'");
    $cache[$key] = ($res && mysqli_num_rows($res) > 0);
    return $cache[$key];
}

/* ------------------------------------------------------------------ */
/* Authentication                                                      */
/* ------------------------------------------------------------------ */

function user_id()
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function admin_id()
{
    return (int)($_SESSION['admin_id'] ?? 0);
}

function require_login()
{
    if (!user_id()) {
        flash('Please log in to continue.', 'info');
        redirect('login.php?next=' . urlencode(current_relative()));
    }
}

function require_admin()
{
    if (!admin_id()) {
        flash('Please sign in with an administrator account.', 'info');
        redirect('admin-login.php');
    }
}

function client_ip()
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

/** Simple brute-force guard: 8 failed attempts per IP per 15 minutes. */
function login_blocked($scope)
{
    if (!db_has_table('login_attempts')) {
        return false;
    }
    $n = db_value(
        "SELECT COUNT(*) FROM login_attempts WHERE scope = ? AND ip = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)",
        'ss',
        array($scope, client_ip())
    );
    return (int)$n >= 8;
}

function login_failed($scope)
{
    if (!db_has_table('login_attempts')) {
        return;
    }
    db_run("INSERT INTO login_attempts (scope, ip) VALUES (?, ?)", 'ss', array($scope, client_ip()));
    db_run("DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)");
}

function login_clear($scope)
{
    if (!db_has_table('login_attempts')) {
        return;
    }
    db_run("DELETE FROM login_attempts WHERE scope = ? AND ip = ?", 'ss', array($scope, client_ip()));
}

/** Number of NEW inquiries received on the current user's listings (nav badge). */
function new_inquiry_count()
{
    if (!user_id()) {
        return 0;
    }
    return (int)db_value(
        "SELECT COUNT(*) FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ? AND i.status = 'New'",
        'i',
        array(user_id())
    );
}

/* ------------------------------------------------------------------ */
/* Formatting                                                          */
/* ------------------------------------------------------------------ */

/** 6500000 -> "₹65,00,000" (Indian digit grouping). */
function inr($n)
{
    $n = (int)round((float)$n);
    $neg = $n < 0;
    $s = (string)abs($n);
    if (strlen($s) > 3) {
        $last3 = substr($s, -3);
        $rest = substr($s, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $s = $rest . ',' . $last3;
    }
    return '₹' . ($neg ? '-' : '') . $s;
}

/** 6500000 -> "₹65 L", 25000000 -> "₹2.5 Cr". */
function inr_short($n)
{
    $n = (float)$n;
    if ($n >= 10000000) {
        $v = rtrim(rtrim(number_format($n / 10000000, 2, '.', ''), '0'), '.');
        return '₹' . $v . ' Cr';
    }
    if ($n >= 100000) {
        $v = rtrim(rtrim(number_format($n / 100000, 2, '.', ''), '0'), '.');
        return '₹' . $v . ' L';
    }
    return inr($n);
}

/** Price with a "/ month" suffix for rentals. */
function price_html($p, $short = true)
{
    $amount = $short ? inr_short($p['price']) : inr($p['price']);
    $suffix = ($p['listing_type'] === 'Rent') ? ' <small>/ month</small>' : '';
    return e($amount) . $suffix;
}

function fmt_date($value, $withTime = false)
{
    $t = strtotime((string)$value);
    if (!$t) {
        return '';
    }
    return date($withTime ? 'd M Y, h:i A' : 'd M Y', $t);
}

function initial($name, $fallback = 'U')
{
    $name = trim((string)$name);
    if ($name === '') {
        return $fallback;
    }
    return strtoupper(function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1));
}

/** Keep only digits (and a leading +) for tel: / wa.me links. */
function phone_digits($phone)
{
    return preg_replace('/\D+/', '', (string)$phone);
}

/* ------------------------------------------------------------------ */
/* Listings                                                            */
/* ------------------------------------------------------------------ */

const PROPERTY_TYPES = array('Apartment', 'House', 'Villa', 'Plot', 'Commercial');
const LISTING_TYPES  = array('Sale', 'Rent');

/**
 * live     = approved and available (visible in search)
 * pending  = waiting for admin review
 * rejected = admin rejected it (see admin_note)
 * sold / rented = approved, but the owner closed it
 */
function listing_state($p)
{
    if ($p['status'] === 'Rejected') {
        return 'rejected';
    }
    if (!(int)$p['is_verified']) {
        return 'pending';
    }
    if ($p['status'] === 'Sold') {
        return 'sold';
    }
    if ($p['status'] === 'Rented') {
        return 'rented';
    }
    return 'live';
}

function state_badge($state)
{
    $map = array(
        'live'     => array('success', 'Live'),
        'pending'  => array('warning', 'Pending review'),
        'rejected' => array('danger', 'Rejected'),
        'sold'     => array('neutral', 'Sold'),
        'rented'   => array('neutral', 'Rented'),
    );
    $m = $map[$state] ?? array('neutral', ucfirst((string)$state));
    return '<span class="badge badge-' . $m[0] . '">' . e($m[1]) . '</span>';
}

function inquiry_badge($status)
{
    $map = array('New' => 'info', 'Read' => 'neutral', 'Replied' => 'success', 'Closed' => 'neutral');
    $cls = $map[$status] ?? 'neutral';
    return '<span class="badge badge-' . $cls . '">' . e($status) . '</span>';
}

/** Returns the web path if the image file exists on disk, otherwise an empty string. */
function image_src($path)
{
    $path = (string)$path;
    if ($path === '' || strpos($path, '..') !== false) {
        return '';
    }
    return is_file(ROOT_DIR . '/' . $path) ? $path : '';
}

/** SQL fragment for a listing's first photo. Use as: SELECT p.*, <cover_sql()> FROM properties p ... */
function cover_sql()
{
    return "(SELECT image_path FROM property_images WHERE property_id = p.id ORDER BY id LIMIT 1) AS cover_image";
}

/** Remove photo files (only those we uploaded) for a listing. Call before deleting the listing row. */
function delete_property_files($propertyId)
{
    $rows = db_all("SELECT image_path FROM property_images WHERE property_id = ?", 'i', array((int)$propertyId));
    foreach ($rows as $r) {
        if (strpos($r['image_path'], 'uploads/properties/') === 0 && strpos($r['image_path'], '..') === false) {
            $file = ROOT_DIR . '/' . $r['image_path'];
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}

/* ------------------------------------------------------------------ */
/* Uploads                                                             */
/* ------------------------------------------------------------------ */

/**
 * Validate and store photos from $_FILES['images'].
 * $already = photos the listing already has (so the total never exceeds MAX_IMAGES).
 * Returns array(saved, skipped).
 */
function save_property_images($propertyId, $already = 0, $field = 'images')
{
    $saved = 0;
    $skipped = 0;
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
        return array(0, 0);
    }
    $dir = ROOT_DIR . '/uploads/properties/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $allowed = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp');
    $count = count($_FILES[$field]['name']);

    for ($i = 0; $i < $count; $i++) {
        $err = $_FILES[$field]['error'][$i];
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($already + $saved >= MAX_IMAGES) {
            $skipped++;
            continue;
        }
        if ($err !== UPLOAD_ERR_OK || $_FILES[$field]['size'][$i] > MAX_IMAGE_MB * 1024 * 1024) {
            $skipped++;
            continue;
        }
        $tmp = $_FILES[$field]['tmp_name'][$i];
        if (!is_uploaded_file($tmp)) {
            $skipped++;
            continue;
        }
        $info = @getimagesize($tmp);          // proves it is a real image, not just a renamed file
        $mime = $info ? $info['mime'] : '';
        if (!isset($allowed[$mime])) {
            $skipped++;
            continue;
        }
        $name = 'prop_' . (int)$propertyId . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
        if (move_uploaded_file($tmp, $dir . $name)) {
            db_run(
                "INSERT INTO property_images (property_id, image_path) VALUES (?, ?)",
                'is',
                array((int)$propertyId, 'uploads/properties/' . $name)
            );
            $saved++;
        } else {
            $skipped++;
        }
    }
    return array($saved, $skipped);
}

/* ------------------------------------------------------------------ */
/* Pagination                                                          */
/* ------------------------------------------------------------------ */

/** Returns array(page, pages, offset). */
function paginate($total, $perPage, $page)
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)$page), $pages);
    return array($page, $pages, ($page - 1) * $perPage);
}

/** Prev / 1 2 3 / Next links that keep the other query parameters. */
function pagination_html($page, $pages, $params = array())
{
    if ($pages <= 1) {
        return '';
    }
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null;
    });
    $url = function ($p) use ($params) {
        $q = $params;
        $q['page'] = $p;
        return '?' . http_build_query($q);
    };

    $show = array(1, $pages);
    for ($i = $page - 1; $i <= $page + 1; $i++) {
        if ($i > 1 && $i < $pages) {
            $show[] = $i;
        }
    }
    $show = array_unique($show);
    sort($show);

    $html = '<nav class="pagination" aria-label="Pagination">';
    if ($page > 1) {
        $html .= '<a class="page-link" rel="prev" href="' . e($url($page - 1)) . '" aria-label="Previous page">' . icon('chevron-left', 18) . '</a>';
    }
    $prev = 0;
    foreach ($show as $p) {
        if ($prev && $p - $prev > 1) {
            $html .= '<span class="page-gap">…</span>';
        }
        $cls = 'page-link' . ($p === $page ? ' is-active' : '');
        $cur = $p === $page ? ' aria-current="page"' : '';
        $html .= '<a class="' . $cls . '"' . $cur . ' href="' . e($url($p)) . '">' . $p . '</a>';
        $prev = $p;
    }
    if ($page < $pages) {
        $html .= '<a class="page-link" rel="next" href="' . e($url($page + 1)) . '" aria-label="Next page">' . icon('chevron-right', 18) . '</a>';
    }
    return $html . '</nav>';
}

/* ------------------------------------------------------------------ */
/* Form helpers                                                        */
/* ------------------------------------------------------------------ */

/** Inline error text under a field (empty string when the field is valid). */
function field_error($errors, $key)
{
    if (empty($errors[$key])) {
        return '';
    }
    return '<small class="field-error">' . icon('alert', 14) . ' <span>' . e($errors[$key]) . '</span></small>';
}

/** Adds aria-invalid to an input that failed validation. */
function aria_invalid($errors, $key)
{
    return empty($errors[$key]) ? '' : ' aria-invalid="true"';
}

/** Selected attribute helper for <option>. */
function selected($current, $value)
{
    return (string)$current === (string)$value ? ' selected' : '';
}

/** Basic phone check: digits, spaces, + ( ) - ; 7-20 chars. Empty is allowed. */
function valid_phone($phone)
{
    return $phone === '' || preg_match('/^[0-9+()\-\s]{7,20}$/', $phone) === 1;
}

/** Shorten text to $n characters (multibyte-safe when mbstring is available). */
function str_cut($text, $n)
{
    $text = (string)$text;
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $n, 'UTF-8');
    }
    return substr($text, 0, $n);
}
