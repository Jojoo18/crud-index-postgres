<?php
require 'config.php';

$pdo = db();

// Hapus data (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $t0 = microtime(true);
    $stmt = $pdo->prepare('DELETE FROM pelanggan WHERE id = :id');
    $stmt->execute(['id' => (int)($_POST['id'] ?? 0)]);
    flash(waktu_msg('DELETE berhasil', $t0));
    header('Location: index.php');
    exit;
}

$q    = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 20;
$off  = ($page - 1) * $per;

$where  = $q !== '' ? 'WHERE email = :q' : '';
$params = $q !== '' ? ['q' => $q] : [];

$t0 = microtime(true);
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pelanggan $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM pelanggan $where ORDER BY id LIMIT $per OFFSET $off");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$ms = (microtime(true) - $t0) * 1000;

$pages = max(1, (int)ceil($total / $per));
$qs = $q !== '' ? '&q=' . urlencode($q) : '';

page_top('Data Pelanggan');
if ($m = take_flash()) echo '<div class="ok">' . e($m) . '</div>';
?>
<div class="card">
  <form method="get" class="row" style="margin:0">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari email persis, mis. user50000@mail.com" size="45">
    <button type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn gray" href="index.php">Reset</a><?php endif; ?>
    <span class="muted">Total: <?= number_format($total, 0, ',', '.') ?> baris · waktu query: <?= number_format($ms, 2, ',', '.') ?> ms</span>
  </form>
</div>

<table>
  <tr><th>ID</th><th>Nama</th><th>Email</th><th>Kota</th><th>Tanggal Daftar</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= (int)$r['id'] ?></td>
    <td><?= e($r['nama']) ?></td>
    <td><?= e($r['email']) ?></td>
    <td><?= e($r['kota']) ?></td>
    <td><?= e($r['tanggal_daftar']) ?></td>
    <td>
      <a class="btn" href="form.php?id=<?= (int)$r['id'] ?>">Edit</a>
      <form method="post" style="display:inline" onsubmit="return confirm('Hapus data ini?')">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="red" type="submit">Hapus</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6">Data tidak ditemukan.</td></tr><?php endif; ?>
</table>

<div class="row" style="margin-top:12px">
  <?php if ($page > 1): ?><a class="btn gray" href="?page=<?= $page - 1 . $qs ?>">&laquo; Sebelumnya</a><?php endif; ?>
  <span>Halaman <?= $page ?> dari <?= number_format($pages, 0, ',', '.') ?></span>
  <?php if ($page < $pages): ?><a class="btn gray" href="?page=<?= $page + 1 . $qs ?>">Berikutnya &raquo;</a><?php endif; ?>
</div>
<?php page_bottom();
