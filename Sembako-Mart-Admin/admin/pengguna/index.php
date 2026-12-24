<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin');

const PERAN=['admin'=>'Administrator','gudang'=>'Petugas gudang','manajer'=>'Manajer','user'=>'Pembeli'];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $a=$_POST['aksi'];
 $id=(int)($_POST['id']??0);

  try{
    if($a==='tambah'){
      $em=trim($_POST['email']);
 $nm=trim($_POST['nama']);
 $pw=$_POST['password'];
 $rl=$_POST['role'];

      if($nm===''||!filter_var($em,FILTER_VALIDATE_EMAIL)||strlen($pw)<6||!isset(PERAN[$rl])) throw new Exception('Lengkapi nama, email valid, dan password minimal 6 karakter.');

      $pdo->prepare('INSERT INTO pengguna(nama,email,password,role) VALUES(?,?,?,?)')->execute([$nm,$em,password_hash($pw,PASSWORD_DEFAULT),$rl]);
 flash('Akun berhasil dibuat.');

    }elseif($id==$_SESSION['user']['id']) throw new Exception('Anda tidak dapat mengubah akun sendiri.');

    elseif($a==='role'&&isset(PERAN[$_POST['role']])){ $pdo->prepare('UPDATE pengguna SET role=? WHERE id=?')->execute([$_POST['role'],$id]);
 flash('Peran pengguna diubah.');
 }
    elseif($a==='reset'){ $pw=substr(bin2hex(random_bytes(4)),0,8);
 $pdo->prepare('UPDATE pengguna SET password=? WHERE id=?')->execute([password_hash($pw,PASSWORD_DEFAULT),$id]);
 flash('Password sementara: '.$pw.' — sampaikan ke pengguna, lalu minta diganti lewat menu Password.');
 }
    elseif($a==='hapus'){ $pdo->prepare('DELETE FROM pengguna WHERE id=?')->execute([$id]);
 flash('Pengguna dihapus.');
 }
    catat($pdo,'pengguna_'.$a,'id='.$id);

  }catch(PDOException $x){ flash('Gagal: email sudah dipakai, atau pengguna punya riwayat pesanan.','err');
 }
  catch(Exception $x){ flash($x->getMessage(),'err');
 }
  redirect('index.php');

}
$rows=$pdo->query('SELECT u.*,(SELECT COUNT(*) FROM pesanan WHERE pengguna_id=u.id) jml FROM pengguna u ORDER BY FIELD(role,"admin","gudang","manajer","user"),nama')->fetchAll();

$title='Pengguna';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Pengguna sistem</h1><div class="two">
<form method="post" class="panel f"><h2>Tambah akun petugas</h2><input type="hidden" name="aksi" value="tambah">
<label>Nama</label><input name="nama" required><label>Email</label><input type="email" name="email" required><label>Password (min. 6 karakter)</label><input type="password" name="password" required>
<label>Peran</label><select name="role"><?php foreach(PERAN as $k=>$v): ?><option value="<?= $k ?>" <?= $k==='gudang'?'selected':'' ?>><?= $v ?></option><?php endforeach ?></select><button class="btn">Buat akun</button></form>
<div class="panel tw"><table><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Pesanan</th><th></th></tr>
<?php foreach($rows as $u): ?><tr><td><?= e($u['nama']) ?></td><td><?= e($u['email']) ?></td>
<td><?php if($u['id']!=$_SESSION['user']['id']): ?><form method="post"><input type="hidden" name="aksi" value="role"><input type="hidden" name="id" value="<?= $u['id'] ?>"><select name="role" data-auto style="padding:4px"><?php foreach(PERAN as $k=>$v): ?><option value="<?= $k ?>" <?= $u['role']===$k?'selected':'' ?>><?= $v ?></option><?php endforeach ?></select></form><?php else: ?><span class="badge blue"><?= PERAN[$u['role']] ?> (Anda)</span><?php endif ?></td><td><?= $u['jml'] ?></td>
<td><?php if($u['id']!=$_SESSION['user']['id']): ?><form method="post" data-confirm="Reset password pengguna ini?" style="display:inline"><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn sm sec">Reset password</button></form> <form method="post" data-confirm="Hapus pengguna ini?" style="display:inline"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn sm red">Hapus</button></form><?php endif ?></td></tr><?php endforeach ?></table></div></div>
<?php include __DIR__.'/../../includes/footer.php';

