<?php
// Ubah sesuai pengaturan MySQL Anda
define('DB_HOST','localhost');
 define('DB_NAME','sembako_mart');
 define('DB_USER','root');
 define('DB_PASS','');

// Sesi dipisah: petugas (admin/gudang/manajer) dan pembeli memakai cookie sesi berbeda
define('STAF',strpos($_SERVER['SCRIPT_NAME'],'/admin/')!==false||strpos($_SERVER['SCRIPT_NAME'],'login_admin')!==false||isset($_GET['staf']));

if(session_status()===PHP_SESSION_NONE){ session_name(STAF?'SMSTAF':'SMUSER');
 session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
 session_start();
 }
// CSRF: semua form POST wajib membawa token (disisipkan otomatis oleh includes/header.php)
if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(16));

if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){ http_response_code(403);
 die('Sesi form tidak valid atau sudah kedaluwarsa. Kembali, muat ulang halaman, lalu coba lagi.');
 }
$dr=str_replace('\\','/',rtrim(realpath($_SERVER['DOCUMENT_ROOT']),'/\\'));
 $rt=str_replace('\\','/',realpath(__DIR__.'/..'));

define('ROOT',$rt);
 define('BASE_URL',rtrim(substr($rt,strlen($dr)),'/'));
 // otomatis, misal /sembako_mart
try{
 $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);

}catch(PDOException $e){ die('Koneksi database gagal. Periksa config/database.php. ('.htmlspecialchars($e->getMessage()).')');
 }

// Tujuan pembayaran Transfer. UBAH sesuai rekening / e-wallet toko Anda: 'Nama' => ['nomor','atas nama']
const REKENING=['BCA'=>['1234567890','Sembako Mart'],'BRI'=>['001201001234567','Sembako Mart'],'Mandiri'=>['1400012345678','Sembako Mart'],'BNI'=>['0123456789','Sembako Mart'],'DANA'=>['081234567890','Sembako Mart'],'GoPay'=>['081234567890','Sembako Mart'],'OVO'=>['081234567890','Sembako Mart']];


// Batas waktu retur/tukar barang (hari sejak pembelian)
const RETUR_HARI=3;


// Pesanan Transfer yang belum dibayar/belum kirim bukti otomatis dibatalkan setelah sekian jam
const BATAS_BAYAR_JAM=24;


// Pengaturan toko
const KEDALUWARSA_HARI=30;
       // peringatan barang yang kedaluwarsa dalam N hari
const ONGKIR_FLAT=10000;
         // ongkos kirim tetap (Rp)
const ONGKIR_GRATIS_DI=150000;
   // gratis ongkir bila belanja >= nilai ini (Rp)
