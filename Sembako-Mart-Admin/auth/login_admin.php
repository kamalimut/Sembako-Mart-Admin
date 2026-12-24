<?php require_once __DIR__.'/../includes/auth.php';

if(staf()) redirect(BASE_URL.'/admin/dashboard.php');

if($_SERVER['REQUEST_METHOD']==='POST'){
  $em=trim($_POST['email']);

  if(login_terkunci($pdo,$em)) flash('Terlalu banyak percobaan gagal. Coba lagi dalam 15 menit.','err');

  else{
    $s=$pdo->prepare('SELECT * FROM pengguna WHERE email=?');
 $s->execute([$em]);
 $u=$s->fetch();

    if($u&&password_verify($_POST['password'],$u['password'])&&in_array($u['role'],['admin','gudang','manajer'])){
      $pdo->prepare('DELETE FROM login_gagal WHERE email=?')->execute([$em]);
 session_regenerate_id(true);

      $_SESSION['user']=['id'=>$u['id'],'nama'=>$u['nama'],'role'=>$u['role']];
 catat($pdo,'login','Login petugas');
 flash('Selamat datang, '.$u['nama'].'!');
 redirect(BASE_URL.'/admin/dashboard.php');

    }
    login_gagal($pdo,$em);
 flash('Email atau password salah, atau ini bukan akun petugas.','err');

  }
}
$title='Login Petugas';
 include __DIR__.'/../includes/header.php';
 ?>
<div class="box"><h2>Login Petugas</h2><p class="muted">Untuk Administrator, Petugas gudang, dan Manajer.</p><form method="post" class="f">
<label>Email</label><input type="email" name="email" required autofocus>
<label>Password</label><input type="password" name="password" required>
<button class="btn" style="width:100%">Masuk</button></form>
<p class="muted">Lupa password? Minta Administrator mereset lewat menu Pengguna.<br>Pembeli? <a href="login.php">Masuk di sini</a></p></div>
<?php include __DIR__.'/../includes/footer.php';

