<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang','manajer');

$dari=$_GET['dari']??date('Y-m-01');
 $smp=$_GET['sampai']??date('Y-m-d');
 $a=[$dari,$smp];

$s=$pdo->prepare("SELECT COUNT(*) n,COALESCE(SUM(total-ongkir),0) omzet FROM pesanan WHERE status<>'dibatalkan' AND DATE(dibuat) BETWEEN ? AND ?");
 $s->execute($a);
 $r=$s->fetch();

$s=$pdo->prepare("SELECT d.nama_produk,SUM(d.jumlah) qty,SUM(d.jumlah*d.harga) omzet,SUM(d.jumlah*(d.harga-d.harga_beli)) laba FROM detail_pesanan d JOIN pesanan p ON p.id=d.pesanan_id WHERE p.status<>'dibatalkan' AND DATE(p.dibuat) BETWEEN ? AND ? GROUP BY d.nama_produk ORDER BY qty DESC LIMIT 10");
 $s->execute($a);
 $top=$s->fetchAll();

$s=$pdo->prepare("SELECT p.*,u.nama pembeli FROM pesanan p LEFT JOIN pengguna u ON u.id=p.pengguna_id WHERE DATE(p.dibuat) BETWEEN ? AND ? ORDER BY p.id DESC");
 $s->execute($a);
 $ord=$s->fetchAll();

$nilai=$pdo->query('SELECT COALESCE(SUM(harga*stok),0) FROM produk')->fetchColumn();

$s=$pdo->prepare("SELECT p.nama,k.nama kategori,p.stok,p.stok_minimum,p.satuan,p.harga,COALESCE(SUM(CASE WHEN r.tipe='masuk' THEN r.jumlah END),0) masuk,COALESCE(SUM(CASE WHEN r.tipe='keluar' THEN r.jumlah END),0) keluar FROM produk p JOIN kategori k ON k.id=p.kategori_id LEFT JOIN persediaan r ON r.produk_id=p.id AND DATE(r.dibuat) BETWEEN ? AND ? GROUP BY p.id ORDER BY p.nama");
 $s->execute($a);
 $inv=$s->fetchAll();

$s=$pdo->prepare('SELECT COALESCE(SUM(selisih),0) FROM retur WHERE DATE(dibuat) BETWEEN ? AND ?');
 $s->execute($a);
 $selr=$s->fetchColumn();

$lihatLaba=in_array($_SESSION['user']['role'],['admin','manajer']);

$s=$pdo->prepare("SELECT COALESCE(SUM(d.jumlah*d.harga_beli),0) modal,COALESCE(SUM(d.jumlah*d.harga),0) jual FROM detail_pesanan d JOIN pesanan p ON p.id=d.pesanan_id WHERE p.status<>'dibatalkan' AND DATE(p.dibuat) BETWEEN ? AND ?");
 $s->execute($a);
 $lb=$s->fetch();

$title='Laporan';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Laporan</h1><form class="bar noprint" method="get"><input type="date" name="dari" value="<?= e($dari) ?>"><input type="date" name="sampai" value="<?= e($smp) ?>"><button class="btn">Tampilkan</button><button type="button" class="btn sec" onclick="print()">Cetak / PDF</button><?php $qs='dari='.urlencode($dari).'&sampai='.urlencode($smp);
 ?><a class="btn sec" href="ekspor.php?jenis=penjualan&<?= $qs ?>">Excel: Penjualan</a><a class="btn sec" href="ekspor.php?jenis=persediaan&<?= $qs ?>">Excel: Persediaan</a><?php if($lihatLaba): ?><a class="btn sec" href="ekspor.php?jenis=laba&<?= $qs ?>">Excel: Laba</a><?php endif ?></form>
<p class="muted">Periode <?= e($dari) ?> s/d <?= e($smp) ?> (pesanan dibatalkan tidak dihitung)</p>
<div class="grid stats"><div class="stat"><span>Jumlah pesanan</span><b><?= $r['n'] ?></b></div><div class="stat"><span>Omzet</span><b><?= rupiah($r['omzet']) ?></b></div><?php if($lihatLaba): ?><div class="stat"><span>Modal barang terjual (HPP)</span><b><?= rupiah($lb['modal']) ?></b></div><div class="stat"><span>Laba kotor</span><b><?= rupiah($lb['jual']-$lb['modal']) ?></b></div><?php endif ?><div class="stat"><span>Selisih retur/tukar</span><b><?= rupiah($selr) ?></b></div><div class="stat"><span>Nilai persediaan saat ini</span><b><?= rupiah($nilai) ?></b></div></div>
<div class="panel tw"><h2>10 produk terlaris</h2><table><tr><th>Produk</th><th>Terjual</th><th>Omzet</th><?php if($lihatLaba): ?><th>Laba</th><?php endif ?></tr><?php foreach($top as $t): ?><tr><td><?= e($t['nama_produk']) ?></td><td><?= $t['qty'] ?></td><td><?= rupiah($t['omzet']) ?></td><?php if($lihatLaba): ?><td><?= rupiah($t['laba']) ?></td><?php endif ?></tr><?php endforeach;
 if(!$top): ?><tr><td colspan="3" class="muted">Belum ada penjualan pada periode ini.</td></tr><?php endif ?></table></div>
<div class="panel tw"><h2>Daftar pesanan</h2><table><tr><th>#</th><th>Tanggal</th><th>Pembeli</th><th>Total</th><th>Status</th></tr><?php foreach($ord as $o): ?><tr><td><?= $o['id'] ?></td><td><?= tgl($o['dibuat']) ?></td><td><?= e($o['pembeli']?:'Pelanggan umum') ?></td><td><?= rupiah($o['total']) ?></td><td><?= badge($o['status']) ?></td></tr><?php endforeach ?></table></div>
<div class="panel tw"><h2>Laporan persediaan barang</h2><p class="muted">Barang masuk dan keluar pada periode terpilih, serta posisi stok saat ini.</p><table><tr><th>Barang</th><th>Kategori</th><th>Masuk</th><th>Keluar</th><th>Stok saat ini</th><th>Status</th><th>Nilai stok</th></tr>
<?php foreach($inv as $i): $sts=$i['stok']<=0?['Habis','red']:($i['stok']<=$i['stok_minimum']?['Menipis','amber']:['Aman','green']);
 ?><tr><td><?= e($i['nama']) ?></td><td><?= e($i['kategori']) ?></td><td><?= $i['masuk'] ?></td><td><?= $i['keluar'] ?></td><td><?= $i['stok'].' '.e($i['satuan']) ?></td><td><span class="badge <?= $sts[1] ?>"><?= $sts[0] ?></span></td><td><?= rupiah($i['harga']*$i['stok']) ?></td></tr><?php endforeach ?></table></div>
<?php include __DIR__.'/../../includes/footer.php';

