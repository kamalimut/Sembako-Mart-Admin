<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

$s=$pdo->prepare('SELECT r.*,p.invoice,u.nama petugas FROM retur r JOIN pesanan p ON p.id=r.pesanan_id LEFT JOIN pengguna u ON u.id=r.petugas_id WHERE r.id=?');
 $s->execute([(int)($_GET['id']??0)]);
 $r=$s->fetch();

if(!$r){ flash('Struk retur tidak ditemukan.','err');
 redirect('index.php');
 }
$s=$pdo->prepare('SELECT * FROM retur_item WHERE retur_id=? ORDER BY tipe,id');
 $s->execute([$r['id']]);
 $it=$s->fetchAll();

$title='Struk retur';
 include __DIR__.'/../../includes/header.php';
 ?>
<div class="struk"><div class="c"><b>SEMBAKO MART</b><br>Struk Retur / Tukar</div><hr>
<div>Kode&nbsp;&nbsp;: <?= e($r['kode']) ?><br>Invoice: <?= e($r['invoice']) ?><br>Tgl&nbsp;&nbsp;&nbsp;: <?= tgl($r['dibuat']) ?><br>Petugas: <?= e($r['petugas']) ?><br>Alasan: <?= e($r['alasan']) ?></div><hr>
<?php foreach(['kembali'=>'BARANG DIKEMBALIKAN','ganti'=>'BARANG PENGGANTI'] as $t=>$jud): $g=array_filter($it,fn($i)=>$i['tipe']===$t);
 if(!$g) continue;
 ?><b><?= $jud ?></b>
<?php foreach($g as $i): ?><div><?= e($i['nama_produk']) ?><?= $i['kondisi']?' ('.e($i['kondisi']).')':'' ?></div><div class="l"><span><?= $i['jumlah'] ?> x <?= number_format($i['harga'],0,',','.') ?></span><span><?= number_format($i['harga']*$i['jumlah'],0,',','.') ?></span></div><?php endforeach ?><hr><?php endforeach ?>
<div class="l"><span>Total kembali</span><span><?= rupiah($r['total_kembali']) ?></span></div><div class="l"><span>Total pengganti</span><span><?= rupiah($r['total_ganti']) ?></span></div><div class="l"><b>SELISIH</b><b><?= rupiah(abs($r['selisih'])) ?></b></div>
<div><?= e(teks_selisih($r['selisih'],$r['metode_selisih'])) ?></div><hr><div class="c"><?= barcode_svg($r['kode']) ?><br>Terima kasih</div></div>
<p class="noprint" style="text-align:center"><button class="btn" onclick="print()">Cetak struk retur</button> <a class="btn sec" href="index.php">Kembali</a></p>
<?php include __DIR__.'/../../includes/footer.php';

