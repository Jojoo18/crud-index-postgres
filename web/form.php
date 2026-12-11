<?php
require 'config.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$data = ['nama' => '', 'email' => '', 'kota' => '', 'tanggal_daftar' => date('Y-m-d')];
$errors = [];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    if (!$row) { flash('Data tidak ditemukan.'); header('Location: index.php'); exit; }
    $data = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach (['nama', 'email', 'kota', 'tanggal_daftar'] as $f) $data[$f] = trim($_POST[$f] ?? '');

    if ($data['nama'] === '' || strlen($data['nama']) > 100) $errors[] = 'Nama wajib diisi (maks. 100 karakter).';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) $errors[] = 'Email tidak valid.';
    if (strlen($data['kota']) > 50) $errors[] = 'Kota maksimal 50 karakter.';
    $d = DateTime::createFromFormat('Y-m-d', $data['tanggal_daftar']);
    if (!$d || $d->format('Y-m-d') !== $data['tanggal_daftar']) $errors[] = 'Tanggal tidak valid.';

    if (!$errors) {
        $t0 = microtime(true);
        $p = ['nama' => $data['nama'], 'email' => $data['email'], 'kota' => $data['kota'], 'tgl' => $data['tanggal_daftar']];
        if ($id) {
            $p['id'] = $id;
            $pdo->prepare('UPDATE pelanggan SET nama=:nama, email=:email, kota=:kota, tanggal_daftar=:tgl WHERE id=:id')->execute($p);
            flash(waktu_msg('UPDATE berhasil', $t0));
        } else {
            $pdo->prepare('INSERT INTO pelanggan (nama, email, kota, tanggal_daftar) VALUES (:nama, :email, :kota, :tgl)')->execute($p);
            flash(waktu_msg('INSERT berhasil', $t0));
        }
        header('Location: index.php');
        exit;
    }
}

page_top($id ? 'Edit Pelanggan' : 'Tambah Pelanggan');
?>
<div class="card" style="max-width:520px">
  <h2><?= $id ? 'Edit' : 'Tambah' ?> Pelanggan</h2>
  <?php foreach ($errors as $er): ?><div class="err"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <label>Nama</label><input type="text" name="nama" value="<?= e($data['nama']) ?>" size="40" required>
    <label>Email</label><input type="email" name="email" value="<?= e($data['email']) ?>" size="40" required>
    <label>Kota</label><input type="text" name="kota" value="<?= e($data['kota']) ?>" size="30">
    <label>Tanggal Daftar</label><input type="date" name="tanggal_daftar" value="<?= e($data['tanggal_daftar']) ?>" required>
    <p><button type="submit">Simpan</button> <a class="btn gray" href="index.php">Batal</a></p>
  </form>
</div>
<?php page_bottom();
