<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang','manajer');

$bisa=in_array($_SESSION['user']['role'],['admin','gudang']);

$low=$pdo->query('SELECT id,nama,stok,stok_minimum,satuan FROM produk WHERE stok<=stok_minimum ORDER BY stok,nama')->fetchAll();

$exp=$pdo->query('SELECT id,nama,stok,kedaluwarsa FROM produk WHERE stok>0 AND kedaluwarsa<=CURDATE()+INTERVAL '.KEDALUWARSA_HARI.' DAY ORDER BY kedaluwarsa')->fetchAll();

$tunggu=$pdo->query("SELECT COUNT(*) FROM pesanan WHERE status='menunggu'")->fetchColumn();

$title='Notifikasi persediaan';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Notifikasi persediaan</h1>
<?php if($tunggu): ?><div class="alert"><span>🧾 <b><?= $tunggu ?></b> pesanan menunggu diproses.</span><?php if($bisa): ?><a class="btn sm" href="../pesanan/index.php?status=menunggu">Lihat pesanan</a><?php endif ?></div><?php endif ?>
<?php foreach($low as $p): $h=$p['stok']<=0;
 ?><div class="alert <?= $h?'r':'' ?>"><span><?= $h?'🔴 <b>Stok habis</b>':'🟠 <b>Stok menipis</b>' ?> · <?= e($p['nama']) ?> tersisa <?= $p['stok'].' '.e($p['satuan']) ?> (minimum <?= $p['stok_minimum'] ?>)</span><?php if($bisa): ?><a class="btn sm" href="../persediaan/masuk.php?produk=<?= $p['id'] ?>">Tambah stok</a><?php endif ?></div><?php endforeach;

foreach($exp as $p): $xp=$p['kedaluwarsa']<date('Y-m-d');
 ?><div class="alert <?= $xp?'r':'' ?>"><span><?= $xp?'🔴 <b>Sudah kedaluwarsa</b>':'🟠 <b>Hampir kedaluwarsa</b>' ?> · <?= e($p['nama']) ?> (stok <?= $p['stok'] ?>) · <?= e($p['kedaluwarsa']) ?></span><?php if($bisa): ?><a class="btn sm" href="../persediaan/keluar.php?produk=<?= $p['id'] ?>">Keluarkan stok</a><?php endif ?></div><?php endforeach;

if(!$low&&!$tunggu&&!$exp): ?><div class="panel"><p>Tidak ada notifikasi. Semua stok aman. ✅</p></div><?php endif;

include __DIR__.'/../../includes/footer.php';

