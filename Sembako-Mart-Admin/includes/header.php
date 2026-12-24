<?php
$_tk=$_SESSION['csrf'];
 ob_start(function($h) use($_tk){ return preg_replace('/(<form\b[^>]*\bmethod="post"[^>]*>)/i','$1<input type="hidden" name="csrf" value="'.$_tk.'">',$h);
 });

$S=$_SERVER['SCRIPT_NAME'];
 $B=BASE_URL;
 $isAdm=STAF;
 $u=$_SESSION['user']??null;
 $cc=array_sum($_SESSION['cart']??[]);

$_r=$u['role']??'';
 $_A=['admin','gudang','manajer'];
 $_G=['admin','gudang'];

$_nlow=($isAdm&&staf())?(int)$pdo->query('SELECT COUNT(*) FROM produk WHERE stok<=stok_minimum OR (stok>0 AND kedaluwarsa<=CURDATE()+INTERVAL '.KEDALUWARSA_HARI.' DAY)')->fetchColumn():0;

$_all=$isAdm?[['admin/dashboard.php','Dashboard',$_A],['admin/produk/','Data Barang',$_G],['admin/kategori/','Kategori',$_G],['admin/persediaan/masuk.php','Barang Masuk',$_G],['admin/persediaan/keluar.php','Barang Keluar',$_G],['admin/persediaan/index.php','Stok',$_A],['admin/notifikasi/','Notifikasi',$_A],['admin/kasir/','Kasir',$_G],['admin/retur/','Retur/Tukar',$_G],['admin/pemasok/','Pemasok',$_G],['admin/pesanan/','Pesanan',$_G],['admin/laporan/','Laporan',$_A],['admin/log/','Log',['admin','manajer']],['admin/pengguna/','Pengguna',['admin']]]
:[['user/index.php','Beranda',[$_r]],['user/produk.php','Produk',[$_r]],['user/keranjang.php','Keranjang',[$_r]],['user/riwayat.php','Riwayat',[$_r]],['user/profil.php','Profil',['user']]];

$menu=array_filter($_all,fn($m)=>in_array($_r,$m[2]));

?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title??'Sembako Mart') ?> - Sembako Mart</title><link rel="stylesheet" href="<?= $B ?>/assets/css/style.css"></head>
<body><header class="top"><button id="menuBtn" aria-label="Buka menu">☰</button><a class="brand" href="<?= $B.(STAF?'/admin/dashboard.php':'/index.php') ?>">Sembako<b>Mart</b><?= $isAdm?' <small>'.ucfirst($_r).'</small>':'' ?></a>
<nav id="nav"><?php foreach($menu as [$h,$l]): $href=$B.'/'.$h.(substr($h,-1)==='/'?'index.php':'');
 ?>
<a href="<?= $href ?>" class="<?= strpos($S,'/'.$h)!==false?'on':'' ?>"><?= $l ?><?php if($l==='Keranjang'): ?> <span class="cnt" <?= $cc?'':'hidden' ?>><?= $cc ?></span><?php elseif($l==='Notifikasi'&&$_nlow): ?> <span class="nb"><?= $_nlow ?></span><?php endif ?></a>
<?php endforeach ?><span class="sp"></span>
<?php if($u): if(staf()): ?><a href="<?= $B.($isAdm?'/user/index.php">Lihat toko':'/admin/dashboard.php">Panel petugas') ?></a><?php endif ?>
<a href="<?= $B ?>/auth/password.php<?= STAF?'?staf=1':'' ?>">Password</a>
<a href="<?= $B ?>/auth/logout.php<?= STAF?'?staf=1':'' ?>">Keluar (<?= e(explode(' ',$u['nama'])[0]) ?>)</a>
<?php elseif(STAF): ?><a href="<?= $B ?>/user/index.php">Ke toko</a><?php else: ?><a href="<?= $B ?>/auth/login.php">Masuk</a><a href="<?= $B ?>/auth/register.php">Daftar</a><a href="<?= $B ?>/auth/login_admin.php">Petugas</a><?php endif ?></nav></header>
<main class="wrap"><?php if($f=flash()): ?><div class="flash <?= $f[0] ?>"><?= e($f[1]) ?></div><?php endif ?>
