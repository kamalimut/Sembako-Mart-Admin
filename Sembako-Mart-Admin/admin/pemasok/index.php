<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    if(($_POST['aksi']??'')==='hapus'){ $pdo->prepare('DELETE FROM pemasok WHERE id=?')->execute([(int)$_POST['id']]);
 catat($pdo,'hapus_pemasok','id='.(int)$_POST['id']);
 flash('Pemasok dihapus.');
 }
    else{
      $n=trim($_POST['nama']);
 if($n==='') throw new Exception('Nama pemasok wajib diisi.');
 $id=(int)$_POST['id'];
 $v=[$n,trim($_POST['telepon']),trim($_POST['alamat']),trim($_POST['catatan'])];

      if($id) $pdo->prepare('UPDATE pemasok SET nama=?,telepon=?,alamat=?,catatan=? WHERE id=?')->execute([...$v,$id]);

      else $pdo->prepare('INSERT INTO pemasok(nama,telepon,alamat,catatan) VALUES(?,?,?,?)')->execute($v);

      catat($pdo,$id?'ubah_pemasok':'tambah_pemasok',$n);
 flash('Pemasok disimpan.');

    }
  }catch(Exception $x){ flash($x->getMessage(),'err');
 }
  redirect('index.php');

}
$ed=['id'=>0,'nama'=>'','telepon'=>'','alamat'=>'','catatan'=>''];
 if(!empty($_GET['edit'])){ $s=$pdo->prepare('SELECT * FROM pemasok WHERE id=?');
 $s->execute([(int)$_GET['edit']]);
 $ed=$s->fetch()?:$ed;
 }
$rows=$pdo->query('SELECT m.*,(SELECT COUNT(*) FROM persediaan WHERE pemasok_id=m.id) jml FROM pemasok m ORDER BY nama')->fetchAll();

$title='Pemasok';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Pemasok</h1><div class="two">
<form method="post" class="panel f"><h2><?= $ed['id']?'Ubah pemasok':'Tambah pemasok' ?></h2><input type="hidden" name="id" value="<?= $ed['id'] ?>">
<label>Nama</label><input name="nama" value="<?= e($ed['nama']) ?>" required><label>Telepon</label><input name="telepon" value="<?= e($ed['telepon']) ?>"><label>Alamat</label><input name="alamat" value="<?= e($ed['alamat']) ?>"><label>Catatan</label><input name="catatan" value="<?= e($ed['catatan']) ?>">
<button class="btn">Simpan</button> <?php if($ed['id']): ?><a class="btn sec" href="index.php">Batal</a><?php endif ?></form>
<div class="panel tw"><table><tr><th>Pemasok</th><th>Kontak</th><th>Barang masuk</th><th></th></tr><?php foreach($rows as $m): ?><tr><td><?= e($m['nama']) ?><br><small class="muted"><?= e($m['catatan']) ?></small></td><td><?= e($m['telepon']) ?><br><small class="muted"><?= e($m['alamat']) ?></small></td><td><?= $m['jml'] ?>x</td>
<td><a class="btn sm sec" href="?edit=<?= $m['id'] ?>">Ubah</a> <form method="post" data-confirm="Hapus pemasok ini?" style="display:inline"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn sm red">Hapus</button></form></td></tr><?php endforeach;
 if(!$rows): ?><tr><td colspan="4" class="muted">Belum ada pemasok.</td></tr><?php endif ?></table></div></div>
<?php include __DIR__.'/../../includes/footer.php';

