<?php
// Koneksi ke PostgreSQL di VM Ubuntu lewat port forwarding NAT VirtualBox
const DB_HOST = '127.0.0.1';
const DB_PORT = '5433';          // port di Windows (host) -> 5432 di VM
const DB_NAME = 'latihan_index';
const DB_USER = 'webuser';
const DB_PASS = 'ganti_password';

session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Token tidak valid. Muat ulang halaman.');
    }
}

function index_aktif(): bool {
    $s = db()->prepare("SELECT 1 FROM pg_indexes WHERE tablename = 'pelanggan' AND indexname = 'idx_email'");
    $s->execute();
    return (bool)$s->fetchColumn();
}
function waktu_msg(string $aksi, float $t0): string {
    return sprintf('%s. Waktu proses: %.3f ms (index idx_email: %s).', $aksi, (microtime(true) - $t0) * 1000, index_aktif() ? 'ON' : 'OFF');
}

function flash(string $msg): void { $_SESSION['flash'] = $msg; }
function take_flash(): string { $m = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']); return $m; }

function page_top(string $title): void { ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<style>
  body{font-family:Segoe UI,Arial,sans-serif;background:#f5f7fa;color:#1e293b;margin:0}
  header{background:#1f3a5f;color:#fff;padding:14px 24px;display:flex;gap:24px;align-items:center}
  header a{color:#cbd5e1;text-decoration:none} header a:hover,header a.on{color:#fff}
  header strong{margin-right:auto;font-size:18px}
  main{max-width:1000px;margin:24px auto;padding:0 16px}
  table{width:100%;border-collapse:collapse;background:#fff}
  th,td{padding:8px 10px;border:1px solid #cbd5e1;text-align:left}
  th{background:#1f3a5f;color:#fff}
  input,button{padding:7px 10px;font-size:14px}
  button,.btn{background:#2a9d8f;color:#fff;border:0;border-radius:4px;cursor:pointer;text-decoration:none;display:inline-block;padding:7px 12px}
  .btn.red,button.red{background:#c0392b} .btn.gray{background:#64748b}
  .card{background:#fff;border:1px solid #cbd5e1;padding:16px;margin-bottom:16px;border-radius:6px}
  .ok{background:#dcfce7;border:1px solid #86efac;padding:10px;margin-bottom:12px;border-radius:4px}
  .err{background:#fee2e2;border:1px solid #fca5a5;padding:10px;margin-bottom:12px;border-radius:4px}
  pre{background:#0f172a;color:#e2e8f0;padding:14px;overflow:auto;border-radius:4px;font-size:13px}
  .row{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
  label{display:block;margin:10px 0 4px;font-weight:600} .muted{color:#64748b;font-size:13px}
</style>
</head>
<body>
<header>
  <strong>CRUD Pelanggan + Index</strong>
  <a href="index.php">Data</a>
  <a href="form.php">Tambah</a>
  <a href="explain.php">Uji Index</a>
</header>
<main>
<?php }

function page_bottom(): void { echo "</main></body></html>"; }
