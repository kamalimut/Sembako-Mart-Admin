<?php require_once __DIR__.'/../includes/auth.php';
 wajib_peran('admin','gudang','manajer');

$q=fn($sql)=>$pdo->query($sql)->fetchColumn();

$st=[['Total produk',$q('SELECT COUNT(*) FROM produk')],['Pesanan menunggu',$q("SELECT COUNT(*) FROM pesanan WHERE status='menunggu'")],
['Omzet bulan ini',rupiah($q("SELECT COALESCE(SUM(total-ongkir),0) FROM pesanan WHERE status<>'dibatalkan' AND MONTH(dibuat)=MONTH(CURDATE()) AND YEAR(dibuat)=YEAR(CURDATE())"))],
['Stok menipis',$q('SELECT COUNT(*) FROM produk WHERE stok<=stok_minimum')],['Stok habis',$q('SELECT COUNT(*) FROM produk WHERE stok<=0')],['Barang masuk hari ini',$q("SELECT COALESCE(SUM(jumlah),0) FROM persediaan WHERE tipe='masuk' AND DATE(dibuat)=CURDATE()")],['Hampir kedaluwarsa',$q('SELECT COUNT(*) FROM produk WHERE stok>0 AND kedaluwarsa<=CURDATE()+INTERVAL '.KEDALUWARSA_HARI.' DAY')],['Barang keluar hari ini',$q("SELECT COALESCE(SUM(jumlah),0) FROM persediaan WHERE tipe='keluar' AND DATE(dibuat)=CURDATE()")]];

$low=$pdo->query('SELECT id,nama,stok,stok_minimum,satuan FROM produk WHERE stok<=stok_minimum ORDER BY stok LIMIT 8')->fetchAll();

$ord=$pdo->query('SELECT p.*,u.nama pembeli FROM pesanan p LEFT JOIN pengguna u ON u.id=p.pengguna_id ORDER BY p.id DESC LIMIT 8')->fetchAll();

$s=$pdo->prepare('SELECT password FROM pengguna WHERE id=?');
 $s->execute([$_SESSION['user']['id']]);
 $bawaan=password_verify('password',(string)$s->fetchColumn());

$hari=[];
 for($i=13;
$i>=0;
$i--) $hari[date('Y-m-d',strtotime("-$i day"))]=0;

foreach($pdo->query("SELECT DATE(dibuat) d,SUM(total-ongkir) t FROM pesanan WHERE status<>'dibatalkan' AND dibuat>=CURDATE()-INTERVAL 13 DAY GROUP BY DATE(dibuat)") as $rw) $hari[$rw['d']]=(float)$rw['t'];

$mx=max($hari)?:1;

$title='Dashboard';
 include __DIR__.'/../includes/header.php';
 ?>
<?php if($bawaan): ?><div class="flash err">Password Anda masih password bawaan. <a href="../auth/password.php?staf=1">Ganti sekarang</a></div><?php endif ?>
<h1>Dashboard</h1>
<div class="grid stats"><?php foreach($st as [$l,$v]): ?><div class="stat"><span><?= $l ?></span><b><?= $v ?></b></div><?php endforeach ?></div>
<div class="panel"><h2>Omzet 14 hari terakhir</h2><div class="chart"><?php foreach($hari as $dt=>$v): ?><div style="height:<?= max(2,round($v/$mx*100)) ?>%" title="<?= date('d/m',strtotime($dt)).': '.rupiah($v) ?>"></div><?php endforeach ?></div><div class="chartl"><span><?= date('d/m',strtotime(array_key_first($hari))) ?></span><span>hari ini</span></div></div>
<div class="two">
<div class="panel"><h2>Perlu restok</h2><?php if(!$low): ?><p class="muted">Semua stok aman.</p><?php else: ?><div class="tw"><table><tr><th>Produk</th><th>Stok</th><th></th></tr>
<?php foreach($low as $p): ?><tr><td><?= e($p['nama']) ?></td><td><span class="badge <?= $p['stok']<=0?'red':'amber' ?>"><?= $p['stok'].' '.e($p['satuan']) ?></span></td><td><?php if(in_array($_SESSION['user']['role'],['admin','gudang'])): ?><a href="persediaan/masuk.php?produk=<?= $p['id'] ?>">Tambah stok</a><?php endif ?></td></tr><?php endforeach ?></table></div><?php endif ?></div>
<div class="panel"><h2>Pesanan terbaru</h2><?php if(!$ord): ?><p class="muted">Belum ada pesanan.</p><?php else: ?><div class="tw"><table><tr><th>#</th><th>Pembeli</th><th>Total</th><th>Status</th></tr>
<?php foreach($ord as $o): ?><tr><td><a href="pesanan/index.php"><?= $o['id'] ?></a></td><td><?= e($o['pembeli']?:'Pelanggan umum') ?></td><td><?= rupiah($o['total']) ?></td><td><?= badge($o['status']) ?></td></tr><?php endforeach ?></table></div><?php endif ?></div>
</div>
<?php include __DIR__.'/../includes/footer.php';

