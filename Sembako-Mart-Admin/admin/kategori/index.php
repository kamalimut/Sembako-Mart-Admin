<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    if(($_POST['aksi']??'')==='hapus'){ $pdo->prepare('DELETE FROM kategori WHERE id=?')->execute([(int)$_POST['id']]);
 flash('Kategori dihapus.');
 }
    else{
      $n=trim($_POST['nama']);
 if($n==='') throw new Exception('Nama kategori wajib diisi.');
 $id=(int)$_POST['id'];

      if($id) $pdo->prepare('UPDATE kategori SET nama=?,deskripsi=? WHERE id=?')->execute([$n,trim($_POST['deskripsi']),$id]);

      else $pdo->prepare('INSERT INTO kategori(nama,deskripsi) VALUES(?,?)')->execute([$n,trim($_POST['deskripsi'])]);

      flash('Kategori disimpan.');

    }
  }catch(PDOException $x){ flash('Kategori tidak bisa dihapus karena masih dipakai produk.','err');
 }
  catch(Exception $x){ flash($x->getMessage(),'err');
 }
  redirect('index.php');

}
$ed=['id'=>0,'nama'=>'','deskripsi'=>''];
 if(!empty($_GET['edit'])){ $s=$pdo->prepare('SELECT * FROM kategori WHERE id=?');
 $s->execute([(int)$_GET['edit']]);
 $ed=$s->fetch()?:$ed;
 }
$rows=$pdo->query('SELECT k.*,(SELECT COUNT(*) FROM produk WHERE kategori_id=k.id) jml FROM kategori k ORDER BY nama')->fetchAll();

$title='Kategori';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Kategori</h1><div class="two">
<form method="post" class="panel f"><h2><?= $ed['id']?'Ubah kategori':'Tambah kategori' ?></h2><input type="hidden" name="id" value="<?= $ed['id'] ?>">
<label>Nama</label><input name="nama" value="<?= e($ed['nama']) ?>" required><label>Deskripsi</label><input name="deskripsi" value="<?= e($ed['deskripsi']) ?>">
<button class="btn">Simpan</button> <?php if($ed['id']): ?><a class="btn sec" href="index.php">Batal</a><?php endif ?></form>
<div class="panel tw"><table><tr><th>Nama</th><th>Produk</th><th></th></tr><?php foreach($rows as $c): ?><tr><td><?= e($c['nama']) ?></td><td><?= $c['jml'] ?></td>
<td><a class="btn sm sec" href="?edit=<?= $c['id'] ?>">Ubah</a> <form method="post" data-confirm="Hapus kategori ini?" style="display:inline"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn sm red">Hapus</button></form></td></tr><?php endforeach ?></table></div></div>
<?php include __DIR__.'/../../includes/footer.php';

