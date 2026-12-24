<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','manajer');

$q=trim($_GET['q']??'');
 $s=$pdo->prepare('SELECT * FROM log_aktivitas '.($q!==''?'WHERE nama LIKE ? OR aksi LIKE ? OR keterangan LIKE ? ':'').'ORDER BY id DESC LIMIT 200');
 $s->execute($q!==''?["%$q%","%$q%","%$q%"]:[]);
 $rows=$s->fetchAll();

$title='Log aktivitas';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Log aktivitas</h1><form class="bar" method="get"><input class="grow" name="q" placeholder="Cari petugas, aksi, atau keterangan…" value="<?= e($q) ?>"><button class="btn sec">Cari</button></form>
<div class="panel tw"><table><tr><th>Waktu</th><th>Petugas</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr>
<?php foreach($rows as $r): ?><tr><td><?= tgl($r['waktu']) ?></td><td><?= e($r['nama']) ?></td><td><span class="badge blue"><?= e($r['aksi']) ?></span></td><td><?= e($r['keterangan']) ?></td><td><small class="muted"><?= e($r['ip']) ?></small></td></tr><?php endforeach;
 if(!$rows): ?><tr><td colspan="5" class="muted">Belum ada aktivitas tercatat.</td></tr><?php endif ?></table></div>
<p class="muted">Menampilkan 200 aktivitas terakhir.</p>
<?php include __DIR__.'/../../includes/footer.php';

