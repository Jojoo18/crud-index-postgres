<?php
require 'config.php';

$pdo = db();
$INDEX = 'idx_email';

// Buat / hapus index (POST), lalu redirect
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['aksi'] ?? '', ['buat', 'hapus'], true)) {
    check_csrf();
    $t0 = microtime(true);
    if ($_POST['aksi'] === 'buat') {
        $pdo->exec("CREATE INDEX IF NOT EXISTS $INDEX ON pelanggan(email)");
        $pdo->exec('ANALYZE pelanggan');
        flash('Index dibuat dalam ' . number_format((microtime(true) - $t0) * 1000, 1, ',', '.') . ' ms.');
    } else {
        $pdo->exec("DROP INDEX IF EXISTS $INDEX");
        $pdo->exec('ANALYZE pelanggan');
        flash('Index dihapus.');
    }
    header('Location: explain.php');
    exit;
}

if (isset($_POST['hapus_riwayat'])) { check_csrf(); $_SESSION['riwayat'] = []; header('Location: explain.php'); exit; }

$stmt = $pdo->prepare('SELECT 1 FROM pg_indexes WHERE tablename = :t AND indexname = :i');
$stmt->execute(['t' => 'pelanggan', 'i' => $INDEX]);
$adaIndex = (bool)$stmt->fetchColumn();

$email = trim($_POST['email'] ?? 'user50000@mail.com');
$plan = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'explain') {
    check_csrf();
    $sql  = 'EXPLAIN (ANALYZE, BUFFERS) SELECT * FROM pelanggan WHERE email = ' . $pdo->quote($email);
    $plan = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    $text = implode("\n", $plan);
    $exec = preg_match('/Execution Time: ([\d.]+) ms/', $text, $m) ? (float)$m[1] : null;
    $scan = preg_match('/(Parallel Seq Scan|Seq Scan|Index Scan|Index Only Scan|Bitmap Heap Scan)/', $text, $m2) ? $m2[1] : '-';
    $_SESSION['riwayat'][] = ['index' => $adaIndex ? 'Ada' : 'Tidak ada', 'scan' => $scan, 'ms' => $exec, 'email' => $email];
}

page_top('Uji Index');
if ($mm = take_flash()) echo '<div class="ok">' . e($mm) . '</div>';
?>
<div class="card">
  <h2>Uji Index pada <?= number_format((int)$pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn(), 0, ',', '.') ?> baris</h2>
  <p>Status index <code><?= $INDEX ?></code> pada kolom <code>email</code>:
     <strong style="color:<?= $adaIndex ? '#15803d' : '#c0392b' ?>"><?= $adaIndex ? 'ADA' : 'TIDAK ADA' ?></strong></p>
  <div class="row">
    <form method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="aksi" value="buat"><button type="submit" <?= $adaIndex ? 'disabled' : '' ?>>CREATE INDEX</button></form>
    <form method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><button class="red" type="submit" <?= $adaIndex ? '' : 'disabled' ?>>DROP INDEX</button></form>
  </div>
  <form method="post" class="row" style="margin:0">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="explain">
    <input type="text" name="email" value="<?= e($email) ?>" size="35">
    <button type="submit">Jalankan EXPLAIN ANALYZE</button>
  </form>
  <p class="muted">Query: SELECT * FROM pelanggan WHERE email = '<?= e($email) ?>'</p>
</div>

<?php if ($plan): ?>
<div class="card"><h3>Hasil EXPLAIN ANALYZE (index: <?= $adaIndex ? 'ada' : 'tidak ada' ?>)</h3><pre><?= e(implode("\n", $plan)) ?></pre></div>
<?php endif; ?>

<?php if (!empty($_SESSION['riwayat'])): ?>
<div class="card">
  <h3>Riwayat perbandingan</h3>
  <table>
    <tr><th>#</th><th>Index</th><th>Jenis scan</th><th>Execution Time (ms)</th><th>Email</th></tr>
    <?php foreach ($_SESSION['riwayat'] as $i => $r): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($r['index']) ?></td><td><?= e($r['scan']) ?></td>
        <td><?= $r['ms'] === null ? '-' : number_format($r['ms'], 3, ',', '.') ?></td><td><?= e($r['email']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <form method="post" style="margin-top:10px"><?= csrf_field() ?><button class="red" name="hapus_riwayat" value="1" type="submit">Hapus riwayat</button></form>
</div>
<?php endif; ?>
<?php page_bottom();
