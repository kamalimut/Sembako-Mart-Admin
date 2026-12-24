<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

if($_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)$_POST['id'];
 $st=$_POST['status'];
 $s=$pdo->prepare('SELECT status FROM pesanan WHERE id=?');
 $s->execute([$id]);
 $cur=$s->fetchColumn();

  if(!in_array($st,STATUS)||!$cur||$cur==='dibatalkan') flash('Status tidak dapat diubah.','err');

  elseif($st==='dibatalkan'){ batalkan_pesanan($pdo,$id)?flash('Pesanan dibatalkan dan stok dikembalikan.'):flash('Gagal membatalkan pesanan.','err');
 }
  else{ $pdo->prepare('UPDATE pesanan SET status=? WHERE id=?')->execute([$st,$id]);
 catat($pdo,'status_pesanan',"Pesanan #$id → $st");
 flash('Status pesanan #'.$id.' diperbarui.');
 }
  redirect('index.php'.(!empty($_GET['status'])?'?status='.urlencode($_GET['status']):''));

}
$f=$_GET['status']??'';
 $s=$pdo->prepare('SELECT p.*,u.nama pembeli,u.telepon FROM pesanan p LEFT JOIN pengguna u ON u.id=p.pengguna_id '.($f?'WHERE p.status=?':'').' ORDER BY p.id DESC LIMIT 100');
 $s->execute($f?[$f]:[]);
 $rows=$s->fetchAll();

$det=detail_map($pdo,array_column($rows,'id'));

$title='Pesanan';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Pesanan masuk</h1><div class="chips"><a href="index.php" class="<?= $f?'':'on' ?>">Semua</a><?php foreach(STATUS as $x): ?><a href="?status=<?= $x ?>" class="<?= $f===$x?'on':'' ?>"><?= ucfirst($x) ?></a><?php endforeach ?></div>
<?php foreach($rows as $o): ?><div class="panel"><div class="bar" style="margin:0"><b><?= e($o['invoice']?:'#'.$o['id']) ?> · <?= e($o['pembeli']?:'Pelanggan umum') ?></b><span class="muted"><?= tgl($o['dibuat']) ?></span><?= badge($o['status']) ?><b style="margin-left:auto"><?= rupiah($o['total']) ?></b></div>
<p class="muted" style="margin:6px 0">📍 <?= e($o['alamat']) ?> · ☎ <?= e($o['telepon']) ?> · <?= e($o['metode'].($o['channel']?' '.$o['channel']:'')) ?><?= $o['metode']==='Transfer'?($o['bukti']?' · <a target="_blank" href="'.bukti_url($o['bukti']).'">Lihat bukti transfer</a>':' · <span class="badge amber">Belum ada bukti</span>'):'' ?><?= $o['catatan']?' · Catatan: '.e($o['catatan']):'' ?></p>
<p class="noprint" style="margin:0 0 6px"><a class="btn sm sec" href="../../user/struk.php?id=<?= $o['id'] ?>&staf=1">🧾 Struk</a> <?= wa_link($o) ?></p><details><summary>Lihat item</summary><?= tabel_item($det[$o['id']]??[]) ?></details>
<?php if($o['status']!=='dibatalkan'): ?><form method="post" class="bar" style="margin:10px 0 0"><input type="hidden" name="id" value="<?= $o['id'] ?>"><select name="status"><?php foreach(STATUS as $x): ?><option <?= $x===$o['status']?'selected':'' ?>><?= $x ?></option><?php endforeach ?></select><button class="btn sm">Ubah status</button></form><?php endif ?></div>
<?php endforeach;
 if(!$rows): ?><p class="muted">Tidak ada pesanan.</p><?php endif;
 include __DIR__.'/../../includes/footer.php';

