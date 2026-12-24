<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang','manajer');

$bisa=in_array($_SESSION['user']['role'],['admin','gudang']);
 $f=$_GET['s']??'';

$all=$pdo->query('SELECT p.*,k.nama kategori FROM produk p JOIN kategori k ON k.id=p.kategori_id ORDER BY p.stok/GREATEST(p.stok_minimum,1),p.nama')->fetchAll();

$sts=fn($p)=>$p['stok']<=0?'habis':($p['stok']<=$p['stok_minimum']?'menipis':'aman');

$n=['aman'=>0,'menipis'=>0,'habis'=>0];
 foreach($all as $p) $n[$sts($p)]++;

$rows=$f?array_filter($all,fn($p)=>$sts($p)===$f):$all;

$riw=$pdo->query('SELECT r.*,p.nama FROM persediaan r JOIN produk p ON p.id=r.produk_id ORDER BY r.id DESC LIMIT 30')->fetchAll();

$title='Monitoring stok';
 include __DIR__.'/../../includes/header.php';
 ?>
<div class="bar"><h1 style="margin:0;flex:1">Monitoring stok</h1><?php if($bisa): ?><a class="btn" href="masuk.php">+ Barang masuk</a><a class="btn sec" href="keluar.php">Barang keluar</a><?php endif ?></div>
<div class="chips"><a href="index.php" class="<?= $f?'':'on' ?>">Semua (<?= count($all) ?>)</a><?php foreach($n as $k=>$v): ?><a href="?s=<?= $k ?>" class="<?= $f===$k?'on':'' ?>"><?= ucfirst($k) ?> (<?= $v ?>)</a><?php endforeach ?></div>
<div class="panel tw"><table><tr><th>Barang</th><th>Stok</th><th style="min-width:140px">Ketersediaan</th><th>Status</th></tr>
<?php foreach($rows as $p): $st=$sts($p);
 $pct=min(100,round($p['stok']/max($p['stok_minimum']*3,1)*100));
 ?>
<tr><td><?= e($p['nama']) ?><br><small class="muted"><?= e($p['kategori']) ?> · minimum <?= $p['stok_minimum'] ?></small></td><td><?= $p['stok'].' '.e($p['satuan']) ?></td><td><div class="meter"><i class="<?= $st ?>" style="width:<?= $pct ?>%"></i></div></td><td><span class="badge <?= ['aman'=>'green','menipis'=>'amber','habis'=>'red'][$st] ?>"><?= ucfirst($st) ?></span></td></tr><?php endforeach ?></table></div>
<div class="panel tw"><h2>Riwayat mutasi stok</h2><table><tr><th>Waktu</th><th>Barang</th><th>Jenis</th><th>Jml</th></tr>
<?php foreach($riw as $r): ?><tr><td><?= tgl($r['dibuat']) ?></td><td><?= e($r['nama']) ?><br><small class="muted"><?= e($r['keterangan']) ?></small></td><td><span class="badge <?= ['masuk'=>'green','keluar'=>'red'][$r['tipe']]??'blue' ?>"><?= $r['tipe'] ?></span></td><td><?= $r['jumlah'] ?></td></tr><?php endforeach ?></table></div>
<?php include __DIR__.'/../../includes/footer.php';

