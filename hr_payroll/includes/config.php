<?php
// ================================================================
//  HRMatrix — Master Configuration
//  Only change this file for settings. Never touch other files.
// ================================================================

define('APP_NAME',     'HRMatrix');
define('APP_VERSION',  '1.0.0');
define('BASE_URL',     'http://localhost/hr_payroll');
define('CURRENCY',     '₹');
define('TIMEZONE',     'Asia/Kolkata');
define('WORKING_DAYS', 26);
define('PF_RATE',      0.12);
define('ESI_LIMIT',    21000);
define('ESI_RATE',     0.0075);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hrmatrix');

define('UPLOAD_PATH', __DIR__ . '/../assets/images/uploads/');
define('UPLOAD_URL',  BASE_URL . '/assets/images/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_TYPES', ['image/jpeg','image/png','image/webp']);

define('CLAUDE_API_KEY', '');
define('CLAUDE_MODEL',   'claude-sonnet-4-20250514');

date_default_timezone_set(TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:monospace;padding:20px;background:#fee;color:#c00;">
        <strong>DB Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>');
}

// ── Auth ──────────────────────────────────────────────────────
function isLoggedIn()      { return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']); }
function currentUserId()   { return $_SESSION['user_id'] ?? null; }
function currentRole()     { return $_SESSION['role'] ?? null; }
function getUser()         { return $_SESSION['user'] ?? null; }

function requireLogin() {
    if (!isLoggedIn()) { header('Location: '.BASE_URL.'/index.php'); exit; }
}

function requireRole(array $roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles)) redirectToDashboard();
}

function redirectToDashboard() {
    switch ($_SESSION['role'] ?? '') {
        case 'admin':    header('Location: '.BASE_URL.'/admin/dashboard.php');    break;
        case 'hr':       header('Location: '.BASE_URL.'/hr/dashboard.php');       break;
        default:         header('Location: '.BASE_URL.'/employee/dashboard.php');
    }
    exit;
}

// ── Flash ─────────────────────────────────────────────────────
function setFlash(string $type, string $msg) { $_SESSION['flash'] = ['type'=>$type,'message'=>$msg]; }
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) { $f=$_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}
function showFlash(): string {
    $f = getFlash(); if (!$f) return '';
    $icons = ['success'=>'✅','error'=>'❌','warning'=>'⚠️','info'=>'ℹ️'];
    return '<div class="flash flash-'.$f['type'].'">'.($icons[$f['type']]??'ℹ️').' '.htmlspecialchars($f['message']).'</div>';
}

// ── Security ──────────────────────────────────────────────────
function sanitize(string $v): string { return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8'); }
function generateCSRF(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCSRF(string $t): bool { return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t); }
function csrfField(): string { return '<input type="hidden" name="csrf_token" value="'.generateCSRF().'">'; }
function noCache() {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache'); header('Expires: 0');
}

// ── Upload ────────────────────────────────────────────────────
function uploadImage(array $file, string $prefix='img') {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > MAX_FILE_SIZE)    return false;
    if (!in_array($file['type'], ALLOWED_TYPES)) return false;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix.'_'.uniqid().'.'.strtolower($ext);
    if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
    if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH.$filename)) return $filename;
    return false;
}

// ── Format ────────────────────────────────────────────────────
function formatCurrency(float $a): string { return CURRENCY.number_format($a,2); }
function formatDate(string $d, string $f='d M Y'): string { return $d ? date($f, strtotime($d)) : '—'; }
function monthName(int $m): string { return date('F', mktime(0,0,0,$m,1)); }
function getInitials(string $n): string {
    $p=explode(' ',trim($n));
    return strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));
}

// ── Activity Log ──────────────────────────────────────────────
function logActivity(string $action, string $module='', string $desc='') {
    global $pdo;
    try {
        $pdo->prepare("INSERT INTO activity_log (user_id,action,module,description,ip_address) VALUES (?,?,?,?,?)")
            ->execute([currentUserId(),$action,$module,$desc,$_SERVER['REMOTE_ADDR']??'']);
    } catch(Exception $e){}
}

// ── Pagination ────────────────────────────────────────────────
function paginate(int $total, int $perPage, int $current): array {
    $pages = (int)ceil($total/$perPage);
    return ['total'=>$total,'per_page'=>$perPage,'current'=>$current,
            'total_pages'=>$pages,'offset'=>($current-1)*$perPage,
            'has_prev'=>$current>1,'has_next'=>$current<$pages];
}

// Extra helpers for payroll/reports
if (!function_exists('currentUserId')) {
    function currentUserId() { return $_SESSION['user_id'] ?? null; }
}
