<?php // dipakai masuk.php & keluar.php; $tipe = 'masuk' | 'keluar'
require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

$msk=$tipe==='masuk';

if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    $ket=trim($_POST['keterangan']);
 $ket=$msk?($ket?:'Barang masuk'):($_POST['alasan'].($ket?' - '.$ket:''));

    $exp=$_POST['exp']??'';
 $opt=['pemasok'=>((int)($_POST['pemasok_id']??0))?:null,'harga_beli'=>(float)($_POST['harga_beli']??0),'exp'=>preg_match('/^\d{4}-\d{2}-\d{2}$/',$exp)?$exp:''];

    $n=mutasi_stok($pdo,(int)$_POST['produk_id'],$tipe,(int)$_POST['jumlah'],$ket,$opt);
 flash("Tersimpan. Stok sekarang: $n.");

  }catch(Exception $x){ flash($x->getMessage(),'err');
 }
  redirect($_SERVER['REQUEST_URI']);

}
$pem=$pdo->query('SELECT id,nama FROM pemasok ORDER BY nama')->fetchAll();

$prod=$pdo->query('SELECT id,nama,stok,satuan FROM produk ORDER BY nama')->fetchAll();
 $sel=(int)($_GET['produk']??0);

$s=$pdo->prepare('SELECT r.*,p.nama,p.satuan FROM persediaan r JOIN produk p ON p.id=r.produk_id WHERE r.tipe=? ORDER BY r.id DESC LIMIT 30');
 $s->execute([$tipe]);
 $riw=$s->fetchAll();

$title=$msk?'Barang masuk':'Barang keluar';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1><?= $title ?></h1><div class="two">
<form method="post" class="panel f"><h2><?= $msk?'Catat barang masuk (kulakan)':'Catat barang keluar' ?></h2>
<label>Pilih barang yang sudah ada</label><select name="produk_id" required><?php foreach($prod as $p): ?><option value="<?= $p['id'] ?>" <?= $sel==$p['id']?'selected':'' ?>><?= e($p['nama']) ?> (stok <?= $p['stok'].' '.e($p['satuan']) ?>)</option><?php endforeach ?></select>
<label>Jumlah</label><input type="number" name="jumlah" min="1" required>
<?php if($msk): ?><label>Pemasok</label><select name="pemasok_id"><option value="">- tanpa pemasok -</option><?php foreach($pem as $pm): ?><option value="<?= $pm['id'] ?>"><?= e($pm['nama']) ?></option><?php endforeach ?></select>
<div class="row"><div><label>Harga beli per satuan (opsional)</label><input type="number" name="harga_beli" min="0" step="any"></div><div><label>Tanggal kedaluwarsa (opsional)</label><input type="date" name="exp"></div></div><?php endif ?>
<?php if(!$msk): ?><label>Alasan</label><select name="alasan"><?php foreach(['Rusak','Kadaluarsa','Hilang','Dipakai sendiri','Lainnya'] as $a): ?><option><?= $a ?></option><?php endforeach ?></select><?php endif ?>
<label>Catatan (opsional)</label><input name="keterangan">
<button class="btn">Simpan</button> <a class="btn sec" href="../produk/index.php">Ubah stok di Data Barang</a></form>
<div class="panel tw"><h2>30 catatan terakhir</h2><table><tr><th>Waktu</th><th>Barang</th><th>Jumlah</th></tr>
<?php foreach($riw as $r): ?><tr><td><?= tgl($r['dibuat']) ?></td><td><?= e($r['nama']) ?><br><small class="muted"><?= e($r['keterangan']) ?></small></td><td><?= $r['jumlah'].' '.e($r['satuan']) ?></td></tr><?php endforeach;
 if(!$riw): ?><tr><td colspan="3" class="muted">Belum ada catatan.</td></tr><?php endif ?></table></div></div>
<?php include __DIR__.'/../../includes/footer.php';

