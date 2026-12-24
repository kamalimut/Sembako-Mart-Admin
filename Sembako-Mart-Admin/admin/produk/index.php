<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['aksi']??'')==='stok'){ set_stok($pdo,(int)$_POST['id'],(int)$_POST['stok'])?flash('Stok diperbarui.'):flash('Stok tidak valid.','err');
 redirect($_SERVER['REQUEST_URI']);
 }
$q=trim($_GET['q']??'');
 $k=(int)($_GET['k']??0);
 $w=['1=1'];
 $a=[];

if($q!==''){$w[]='(p.nama LIKE ? OR p.kode LIKE ?)';
$a[]="%$q%";
$a[]="%$q%";
} if($k){$w[]='p.kategori_id=?';
$a[]=$k;
}
$s=$pdo->prepare('SELECT p.*,k.nama kategori FROM produk p JOIN kategori k ON k.id=p.kategori_id WHERE '.implode(' AND ',$w).' ORDER BY p.id DESC');
 $s->execute($a);
 $rows=$s->fetchAll();

$kat=$pdo->query('SELECT * FROM kategori ORDER BY nama')->fetchAll();

$title='Produk';
 include __DIR__.'/../../includes/header.php';
 ?>
<div class="bar"><h1 style="margin:0;flex:1">Produk</h1><a class="btn" href="form.php">+ Tambah produk</a></div>
<form class="bar" method="get"><input class="grow" name="q" placeholder="Cari nama produk…" value="<?= e($q) ?>"><select name="k" data-auto><option value="0">Semua kategori</option><?php foreach($kat as $c): ?><option value="<?= $c['id'] ?>" <?= $k==$c['id']?'selected':'' ?>><?= e($c['nama']) ?></option><?php endforeach ?></select><button class="btn sec">Cari</button></form>
<div class="panel tw"><table><tr><th></th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th></th></tr>
<?php foreach($rows as $p): ?><tr><td><img class="thumb" src="<?= img_url($p['gambar']) ?>" alt=""></td><td><?= e($p['nama']) ?><br><small class="muted"><?= e($p['kode']) ?></small></td><td><?= e($p['kategori']) ?></td><td><?= rupiah($p['harga']) ?>/<?= e($p['satuan']) ?></td>
<td><form method="post" class="bar" style="margin:0;flex-wrap:nowrap"><input type="hidden" name="aksi" value="stok"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="number" name="stok" min="0" value="<?= $p['stok'] ?>" title="Ubah stok lalu simpan" style="width:84px;min-width:0;flex:none"><button class="btn sm sec">Simpan</button></form></td>
<td><a class="btn sm sec" href="form.php?id=<?= $p['id'] ?>">Ubah</a> <?php if($_SESSION['user']['role']==='admin'): ?><form method="post" action="hapus.php" data-confirm="Hapus produk ini?" style="display:inline"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn sm red">Hapus</button></form><?php endif ?></td></tr>
<?php endforeach;
 if(!$rows): ?><tr><td colspan="6" class="muted">Belum ada produk. Klik "Tambah produk".</td></tr><?php endif ?></table></div>
<?php include __DIR__.'/../../includes/footer.php';

