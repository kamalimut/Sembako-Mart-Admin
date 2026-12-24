<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_admin();

if($_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)$_POST['id'];
 $s=$pdo->prepare('SELECT gambar FROM produk WHERE id=?');
 $s->execute([$id]);
 $g=$s->fetchColumn();

  $pdo->prepare('DELETE FROM produk WHERE id=?')->execute([$id]);

  if($g&&is_file(ROOT.'/uploads/produk/'.$g)) @unlink(ROOT.'/uploads/produk/'.$g);

  catat($pdo,'hapus_produk',"Produk #$id");
 flash('Produk dihapus.');

}
redirect('index.php');

