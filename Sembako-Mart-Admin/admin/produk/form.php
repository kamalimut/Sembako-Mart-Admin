<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

$id=(int)($_GET['id']??0);

$p=['kode'=>'','nama'=>'','deskripsi'=>'','harga'=>'','harga_beli'=>0,'stok'=>0,'stok_minimum'=>10,'satuan'=>'pcs','gambar'=>'','kategori_id'=>0,'diskon_persen'=>0,'diskon_sampai'=>'','kedaluwarsa'=>''];

if($id){ $s=$pdo->prepare('SELECT * FROM produk WHERE id=?');
 $s->execute([$id]);
 $p=$s->fetch()?:redirect('index.php');
 }
$kat=$pdo->query('SELECT * FROM kategori ORDER BY nama')->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    $nama=trim($_POST['nama']);
 $kode=strtoupper(trim($_POST['kode']));
 $kid=(int)$_POST['kategori_id'];
 $des=trim($_POST['deskripsi']);
 $harga=(float)$_POST['harga'];
 $hb=max(0,(float)$_POST['harga_beli']);

    $min=max(0,(int)$_POST['stok_minimum']);
 $sat=trim($_POST['satuan'])?:'pcs';
 $dp=min(90,max(0,(int)$_POST['diskon_persen']));
 $ds=$_POST['diskon_sampai']?:null;
 $exp=$_POST['kedaluwarsa']?:null;

    if($nama===''||$harga<=0||!$kid) throw new Exception('Nama, kategori, dan harga wajib diisi.');

    $g=upload_gambar($_FILES['gambar']??[],$p['gambar']);

    if($id){
      $pdo->prepare('UPDATE produk SET kode=?,nama=?,kategori_id=?,deskripsi=?,harga=?,harga_beli=?,stok_minimum=?,satuan=?,gambar=?,diskon_persen=?,diskon_sampai=?,kedaluwarsa=? WHERE id=?')->execute([$kode?:('SBK'.str_pad($id,4,'0',STR_PAD_LEFT)),$nama,$kid,$des,$harga,$hb,$min,$sat,$g,$dp,$ds,$exp,$id]);

      set_stok($pdo,$id,max(0,(int)$_POST['stok']),'Stok diubah lewat data barang');

    }else{
      $stok=max(0,(int)$_POST['stok']);

      $pdo->prepare('INSERT INTO produk(kode,nama,kategori_id,deskripsi,harga,harga_beli,stok,stok_minimum,satuan,gambar,diskon_persen,diskon_sampai,kedaluwarsa) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$kode?:null,$nama,$kid,$des,$harga,$hb,$stok,$min,$sat,$g,$dp,$ds,$exp]);

      $nid=$pdo->lastInsertId();
 if(!$kode) $pdo->prepare('UPDATE produk SET kode=? WHERE id=?')->execute(['SBK'.str_pad($nid,4,'0',STR_PAD_LEFT),$nid]);

      if($stok>0) $pdo->prepare("INSERT INTO persediaan(produk_id,tipe,jumlah,keterangan) VALUES(?,'masuk',?,'Stok awal')")->execute([$nid,$stok]);

    }
    catat($pdo,$id?'ubah_produk':'tambah_produk',$nama);
 flash('Produk berhasil disimpan.');
 redirect('index.php');

  }catch(Exception $ex){ flash($ex instanceof PDOException?'Kode barang sudah dipakai barang lain.':$ex->getMessage(),'err');
 $p=array_merge($p,$_POST);
 }
}
$title=$id?'Ubah produk':'Tambah produk';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1><?= $title ?></h1><form method="post" enctype="multipart/form-data" class="panel f">
<div class="row"><div><label>Nama produk</label><input name="nama" value="<?= e($p['nama']) ?>" required></div>
<div><label>Kategori</label><select name="kategori_id" required><option value="">Pilih kategori</option><?php foreach($kat as $c): ?><option value="<?= $c['id'] ?>" <?= $p['kategori_id']==$c['id']?'selected':'' ?>><?= e($c['nama']) ?></option><?php endforeach ?></select></div></div>
<label>Kode barang / barcode (kosongkan agar dibuat otomatis)</label><input name="kode" value="<?= e($p['kode']) ?>">
<div class="row"><div><label>Harga jual (Rp)</label><input type="number" name="harga" min="1" step="any" value="<?= e($p['harga']) ?>" required></div><div><label>Harga beli / modal (Rp)</label><input type="number" name="harga_beli" min="0" step="any" value="<?= e($p['harga_beli']) ?>"></div></div>
<div class="row"><div><label>Satuan (kg, liter, pcs, dus)</label><input name="satuan" value="<?= e($p['satuan']) ?>"></div><div><label>Stok minimum (batas peringatan)</label><input type="number" name="stok_minimum" min="0" value="<?= e($p['stok_minimum']) ?>"></div></div>
<div class="row"><div><label>Stok <?= $id?'saat ini':'awal' ?></label><input type="number" name="stok" min="0" value="<?= e($p['stok']) ?>"></div><div><label>Tanggal kedaluwarsa (opsional)</label><input type="date" name="kedaluwarsa" value="<?= e($p['kedaluwarsa']) ?>"></div></div>
<div class="row"><div><label>Diskon / promo (%) (0 = tanpa diskon)</label><input type="number" name="diskon_persen" min="0" max="90" value="<?= e($p['diskon_persen']) ?>"></div><div><label>Diskon berlaku sampai (kosong = tanpa batas)</label><input type="date" name="diskon_sampai" value="<?= e($p['diskon_sampai']) ?>"></div></div>
<label>Deskripsi</label><textarea name="deskripsi" rows="3"><?= e($p['deskripsi']) ?></textarea>
<label>Gambar produk (JPG/PNG/WEBP, maks. 2 MB)</label><input type="file" name="gambar" accept="image/*" data-preview="pv"><img id="pv" src="<?= img_url($p['gambar']) ?>" alt="" style="width:120px;margin-top:8px;border-radius:8px">
<button class="btn">Simpan produk</button> <a class="btn sec" href="index.php">Batal</a></form>
<?php include __DIR__.'/../../includes/footer.php';

