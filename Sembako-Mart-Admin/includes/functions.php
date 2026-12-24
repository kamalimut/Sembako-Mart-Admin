<?php
const STATUS=['menunggu','diproses','dikirim','selesai','dibatalkan'];

function e($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
 }
function rupiah($n){ return 'Rp '.number_format((float)$n,0,',','.');
 }
function tgl($d){ return date('d M Y H:i',strtotime($d));
 }
function redirect($u){ header('Location: '.$u);
 exit;
 }
function flash($m=null,$t='ok'){
  if($m!==null){ $_SESSION['flash']=[$t,$m];
 return;
 }
  if(isset($_SESSION['flash'])){ $f=$_SESSION['flash'];
 unset($_SESSION['flash']);
 return $f;
 }
  return null;

}
function badge($s){ $c=['menunggu'=>'amber','diproses'=>'blue','dikirim'=>'blue','selesai'=>'green','dibatalkan'=>'red'][$s]??'';
 return '<span class="badge '.$c.'">'.e(ucfirst($s)).'</span>';
 }
function img_url($f){ return ($f && is_file(ROOT.'/uploads/produk/'.$f)) ? BASE_URL.'/uploads/produk/'.rawurlencode($f) : BASE_URL.'/assets/images/placeholder.svg';
 }
function upload_gambar($file,$lama=null,$sub='produk'){
  if(empty($file['name'])||$file['error']===UPLOAD_ERR_NO_FILE) return $lama;

  if($file['error']!==UPLOAD_ERR_OK) throw new Exception('Upload gambar gagal.');

  if($file['size']>2*1024*1024) throw new Exception('Ukuran gambar maksimal 2 MB.');

  $info=@getimagesize($file['tmp_name']);

  $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$info['mime']??'']??null;

  if(!$ext) throw new Exception('Format gambar harus JPG, PNG, WEBP, atau GIF.');

  $dir=ROOT.'/uploads/'.$sub;
 if(!is_dir($dir)) mkdir($dir,0755,true);

  $nama=bin2hex(random_bytes(8)).'.'.$ext;

  if(!move_uploaded_file($file['tmp_name'],"$dir/$nama")) throw new Exception('Gagal menyimpan gambar.');

  if($lama && is_file("$dir/$lama")) @unlink("$dir/$lama");

  return $nama;

}
function kartu_produk($p){ $p=dengan_diskon($p);

  $u=BASE_URL.'/user/detail_produk.php?id='.$p['id'];

  echo '<article class="card"><a href="'.$u.'"><img loading="lazy" src="'.img_url($p['gambar']).'" alt="'.e($p['nama']).'"></a><div class="cb"><small class="muted">'.e($p['kategori']??'').'</small><h3><a href="'.$u.'">'.e($p['nama']).'</a></h3><div class="price">'.($p['diskon']?'<s class="muted">'.rupiah($p['harga_asli']).'</s> <span class="badge red">-'.$p['diskon'].'%</span> ':'').rupiah($p['harga']).' <small>/ '.e($p['satuan']).'</small></div>';

  if($p['stok']>0) echo '<form class="ajax-cart" method="post" action="'.BASE_URL.'/user/keranjang.php"><input type="hidden" name="aksi" value="tambah"><input type="hidden" name="id" value="'.$p['id'].'"><input type="hidden" name="qty" value="1"><button class="btn">Tambah ke keranjang</button></form>';

  else echo '<span class="badge red">Stok habis</span>';

  echo '</div></article>';

}
function detail_map(PDO $pdo,array $ids){
  if(!$ids) return [];

  $s=$pdo->prepare('SELECT * FROM detail_pesanan WHERE pesanan_id IN ('.implode(',',array_fill(0,count($ids),'?')).')');
 $s->execute($ids);

  $m=[];
 foreach($s as $r) $m[$r['pesanan_id']][]=$r;
 return $m;

}
function tabel_item($items){
  $h='<div class="tw"><table><tr><th>Produk</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr>';

  foreach($items as $i) $h.='<tr><td>'.e($i['nama_produk']).'</td><td>'.rupiah($i['harga']).'</td><td>'.$i['jumlah'].'</td><td>'.rupiah($i['harga']*$i['jumlah']).'</td></tr>';

  return $h.'</table></div>';

}
// Batalkan pesanan + kembalikan stok. $uid diisi bila pembeli yang membatalkan (hanya status "menunggu").
function batalkan_pesanan(PDO $pdo,$id,$uid=null){
  $pdo->beginTransaction();

  try{
    $s=$pdo->prepare('SELECT * FROM pesanan WHERE id=? FOR UPDATE');
 $s->execute([$id]);
 $p=$s->fetch();

    if(!$p||in_array($p['status'],['dibatalkan','selesai'])||($uid&&($p['pengguna_id']!=$uid||$p['status']!=='menunggu'))){ $pdo->rollBack();
 return false;
 }
    $d=$pdo->prepare('SELECT produk_id,jumlah FROM detail_pesanan WHERE pesanan_id=?');
 $d->execute([$id]);

    foreach($d->fetchAll() as $r){ if(!$r['produk_id']) continue;

      $pdo->prepare('UPDATE produk SET stok=stok+? WHERE id=?')->execute([$r['jumlah'],$r['produk_id']]);

      $pdo->prepare("INSERT INTO persediaan(produk_id,tipe,jumlah,keterangan) VALUES(?,'masuk',?,?)")->execute([$r['produk_id'],$r['jumlah'],"Pembatalan pesanan #$id"]);
 }
    $pdo->prepare("UPDATE pesanan SET status='dibatalkan' WHERE id=?")->execute([$id]);

    $pdo->commit();
 catat($pdo,'batal_pesanan',"Pesanan #$id dibatalkan".($uid?' oleh pembeli':''));
 return true;

  }catch(Throwable $e){ $pdo->rollBack();
 return false;
 }
}

function staf(){ return in_array($_SESSION['user']['role']??'',['admin','gudang','manajer']);
 }
// Ubah stok langsung ke angka baru (barang yang sudah ada), tercatat di riwayat persediaan
function set_stok(PDO $pdo,$id,$baru,$ket=''){
  if($baru<0) return false;

  $pdo->beginTransaction();

  $s=$pdo->prepare('SELECT stok FROM produk WHERE id=? FOR UPDATE');
 $s->execute([$id]);
 $lama=$s->fetchColumn();

  if($lama===false){ $pdo->rollBack();
 return false;
 }
  if($lama!=$baru){
    $pdo->prepare('UPDATE produk SET stok=? WHERE id=?')->execute([$baru,$id]);

    $pdo->prepare("INSERT INTO persediaan(produk_id,tipe,jumlah,keterangan) VALUES(?,'penyesuaian',?,?)")->execute([$id,$baru,$ket?:"Stok diubah dari $lama ke $baru"]);

  }
  $pdo->commit();
 if($lama!=$baru) catat($pdo,'ubah_stok',"Produk #$id: stok $lama → $baru");
 return true;

}
// Barang masuk / keluar. Mengembalikan stok terbaru, atau melempar Exception.
function mutasi_stok(PDO $pdo,$pid,$tipe,$jml,$ket,$opt=[]){
  if($jml<=0) throw new Exception('Jumlah harus lebih dari 0.');

  $pdo->beginTransaction();

  try{
    $s=$pdo->prepare('SELECT stok,kedaluwarsa FROM produk WHERE id=? FOR UPDATE');
 $s->execute([$pid]);
 $r=$s->fetch();

    if(!$r) throw new Exception('Produk tidak ditemukan.');
 $stok=(int)$r['stok'];

    if($tipe==='keluar'&&$jml>$stok) throw new Exception("Stok tidak cukup (tersisa $stok).");

    $pdo->prepare('UPDATE produk SET stok=stok'.($tipe==='masuk'?'+':'-').'? WHERE id=?')->execute([$jml,$pid]);

    if($tipe==='masuk'){
      if(!empty($opt['harga_beli'])) $pdo->prepare('UPDATE produk SET harga_beli=? WHERE id=?')->execute([(float)$opt['harga_beli'],$pid]);

      if(!empty($opt['exp'])){ $exp=$opt['exp'];
 if($stok>0&&$r['kedaluwarsa']&&$r['kedaluwarsa']<$exp) $exp=$r['kedaluwarsa'];
 $pdo->prepare('UPDATE produk SET kedaluwarsa=? WHERE id=?')->execute([$exp,$pid]);
 }
    }
    $pdo->prepare('INSERT INTO persediaan(produk_id,tipe,jumlah,keterangan,pemasok_id) VALUES(?,?,?,?,?)')->execute([$pid,$tipe,$jml,$ket,$opt['pemasok']??null]);

    $pdo->commit();
 catat($pdo,'barang_'.$tipe,"Produk #$pid: $tipe $jml ($ket)");
 return $tipe==='masuk'?$stok+$jml:$stok-$jml;

  }catch(Exception $e){ $pdo->rollBack();
 throw $e;
 }
}

function bukti_url($f){ return BASE_URL.'/uploads/bukti/'.rawurlencode($f);
 }
function rek_html($o){
  if($o['metode']!=='Transfer'||!isset(REKENING[$o['channel']??''])) return '';

  [$no,$an]=REKENING[$o['channel']];

  return '<div class="alert"><span>💳 Transfer <b>'.rupiah($o['total']).'</b> ke <b>'.e($o['channel']).' '.e($no).'</b> a.n. '.e($an).'</span></div>';

}

function invoice_no($id){ return 'INV-'.date('Ymd').'-'.str_pad($id,4,'0',STR_PAD_LEFT);
 }
function teks_selisih($s,$m){ return $s>0?'Pembeli tambah bayar '.rupiah($s).' ('.$m.')':($s<0?'Kembalikan ke pembeli '.rupiah(-$s).' ('.$m.')':'Tidak ada selisih');
 }
// Barcode Code 128 (SVG) untuk invoice di struk, bisa dipindai scanner/kamera HP
function barcode_svg($t,$h=46){
  static $P=['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222','123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121','313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'];

  $c=[104];
 $sum=104;
 $i=1;

  foreach(str_split($t) as $ch){ $v=ord($ch)-32;
 if($v<0||$v>94) continue;
 $c[]=$v;
 $sum+=$v*$i++;
 }
  $c[]=$sum%103;
 $c[]=106;
 $x=10;
 $b='';

  foreach($c as $k){ foreach(str_split($P[$k]) as $j=>$n){ if($j%2==0) $b.='<rect x="'.$x.'" y="0" width="'.$n.'" height="'.$h.'"/>';
 $x+=$n;
 } }
  return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.($x+10).' '.$h.'" width="240" style="max-width:100%;height:auto" shape-rendering="crispEdges" fill="#000">'.$b.'</svg>';

}

// Batasi percobaan login: maks 5 gagal per email atau 20 per IP dalam 15 menit
function login_terkunci(PDO $pdo,$email){
  $s=$pdo->prepare('SELECT (SELECT COUNT(*) FROM login_gagal WHERE email=? AND waktu>NOW()-INTERVAL 15 MINUTE),(SELECT COUNT(*) FROM login_gagal WHERE ip=? AND waktu>NOW()-INTERVAL 15 MINUTE)');

  $s->execute([$email,$_SERVER['REMOTE_ADDR']??'']);
 [$a,$b]=$s->fetch(PDO::FETCH_NUM);
 return $a>=5||$b>=20;

}
function login_gagal(PDO $pdo,$email){
  $pdo->prepare('INSERT INTO login_gagal(email,ip) VALUES(?,?)')->execute([$email,$_SERVER['REMOTE_ADDR']??'']);

  $pdo->exec('DELETE FROM login_gagal WHERE waktu<NOW()-INTERVAL 1 DAY');

}
// Batalkan otomatis pesanan Transfer yang belum bayar (tanpa bukti) setelah BATAS_BAYAR_JAM jam; stok dikembalikan
function batal_otomatis(PDO $pdo){
  $GLOBALS['sistem']=true;

  $s=$pdo->prepare("SELECT id FROM pesanan WHERE metode='Transfer' AND status='menunggu' AND bukti IS NULL AND dibuat<(NOW()-INTERVAL ? HOUR)");
 $s->execute([(int)BATAS_BAYAR_JAM]);

  foreach($s->fetchAll(PDO::FETCH_COLUMN) as $id) batalkan_pesanan($pdo,$id);

  unset($GLOBALS['sistem']);

}

// Log aktivitas petugas (tidak boleh membuat aplikasi error bila gagal)
function catat(PDO $pdo,$aksi,$ket=''){
  try{ $u=empty($GLOBALS['sistem'])?($_SESSION['user']??null):null;

    $pdo->prepare('INSERT INTO log_aktivitas(pengguna_id,nama,aksi,keterangan,ip) VALUES(?,?,?,?,?)')->execute([$u['id']??null,$u['nama']??'sistem',$aksi,mb_substr($ket,0,255),$_SERVER['REMOTE_ADDR']??'']);

  }catch(Throwable $e){}
}
// Harga setelah diskon/promo (diskon_persen berlaku sampai diskon_sampai, kosong = tanpa batas)
function dengan_diskon($p){
  if(isset($p['harga_asli'])) return $p;

  $p['harga_asli']=$p['harga'];
 $p['diskon']=0;

  if(($p['diskon_persen']??0)>0&&(empty($p['diskon_sampai'])||$p['diskon_sampai']>=date('Y-m-d'))){ $p['diskon']=(int)$p['diskon_persen'];
 $p['harga']=round($p['harga']*(100-$p['diskon'])/100);
 }
  return $p;

}
// Tombol kabari pembeli lewat WhatsApp (pesan sudah terisi)
function wa_link($o){
  $t=preg_replace('/\D/','',$o['telepon']??'');
 if($t==='') return '';

  if($t[0]==='0') $t='62'.substr($t,1);

  $m='Halo '.($o['pembeli']?:'Pelanggan').', pesanan '.($o['invoice']?:'#'.$o['id']).' di Sembako Mart statusnya: '.ucfirst($o['status']).'. Total '.rupiah($o['total']).'. Terima kasih!';

  return '<a class="btn sm sec" target="_blank" rel="noopener" href="https://wa.me/'.$t.'?text='.rawurlencode($m).'">💬 Kabari WhatsApp</a>';

}
