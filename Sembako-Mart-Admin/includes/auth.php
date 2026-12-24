<?php
require_once __DIR__.'/../config/database.php';

require_once __DIR__.'/functions.php';

function wajib_login(){ if(empty($_SESSION['user'])){ flash('Silakan masuk terlebih dahulu.','err');
 redirect(BASE_URL.(STAF?'/auth/login_admin.php':'/auth/login.php'));
 } }
// Peran: admin (Administrator), gudang (Petugas gudang), manajer (Manajer), user (Pembeli)
function wajib_peran(...$r){ wajib_login();
 if(!in_array($_SESSION['user']['role'],$r)){ flash('Anda tidak punya akses ke halaman itu.','err');
 redirect(BASE_URL.(staf()?'/admin/dashboard.php':'/user/index.php'));
 } }
function wajib_admin(){ wajib_peran('admin');
 }
batal_otomatis($pdo);

