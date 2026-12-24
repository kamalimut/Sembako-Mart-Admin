<?php require_once __DIR__.'/../includes/auth.php';
 wajib_login();

if($_SERVER['REQUEST_METHOD']==='POST'){
  $s=$pdo->prepare('SELECT password FROM pengguna WHERE id=?');
 $s->execute([$_SESSION['user']['id']]);
 $h=$s->fetchColumn();

  if(!password_verify($_POST['lama'],$h)) flash('Password lama salah.','err');

  elseif(strlen($_POST['baru'])<6) flash('Password baru minimal 6 karakter.','err');

  elseif($_POST['baru']!==$_POST['ulang']) flash('Konfirmasi password tidak sama.','err');

  else{ $pdo->prepare('UPDATE pengguna SET password=? WHERE id=?')->execute([password_hash($_POST['baru'],PASSWORD_DEFAULT),$_SESSION['user']['id']]);
 flash('Password berhasil diganti.');
 }
  redirect($_SERVER['REQUEST_URI']);

}
$title='Ganti password';
 include __DIR__.'/../includes/header.php';
 ?>
<div class="box"><h2>Ganti password</h2><form method="post" class="f">
<label>Password lama</label><input type="password" name="lama" required>
<label>Password baru (min. 6 karakter)</label><input type="password" name="baru" required>
<label>Ulangi password baru</label><input type="password" name="ulang" required>
<button class="btn" style="width:100%">Simpan password</button></form></div>
<?php include __DIR__.'/../includes/footer.php';

