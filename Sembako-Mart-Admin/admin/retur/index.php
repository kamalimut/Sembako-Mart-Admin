<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

const ALASAN=['Salah beli','Barang rusak','Kemasan cacat','Kadaluarsa','Lainnya'];

function sudah_retur(PDO $pdo,$pid){ $s=$pdo->prepare("SELECT ri.produk_id,SUM(ri.jumlah) n FROM retur_item ri JOIN retur r ON r.id=ri.retur_id WHERE r.pesanan_id=? AND ri.tipe='kembali' GROUP BY ri.produk_id");
 $s->execute([$pid]);
 return array_column($s->fetchAll(),'n','produk_id');
 }
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    $pid=(int)$_POST['pesanan_id'];
 $alasan=in_array($_POST['alasan'],ALASAN)?$_POST['alasan']:'Lainnya';
 $mt=($_POST['metode_selisih']??'')==='Transfer'?'Transfer':'Tunai';

    $pdo->beginTransaction();

    $s=$pdo->prepare('SELECT * FROM pesanan WHERE id=? FOR UPDATE');
 $s->execute([$pid]);
 $o=$s->fetch();

    if(!$o||$o['status']!=='selesai'||(time()-strtotime($o['dibuat']))>RETUR_HARI*86400) throw new Exception('Pesanan tidak bisa diretur (belum selesai atau lewat batas waktu).');

    $d=$pdo->prepare('SELECT * FROM detail_pesanan WHERE pesanan_id=?');
 $d->execute([$pid]);
 $det=array_column($d->fetchAll(),null,'produk_id');
 $sdh=sudah_retur($pdo,$pid);

    $kem=[];
 $tk=0;
 $back=[];

    foreach(($_POST['kembali']??[]) as $prod=>$n){ $n=(int)$n;
 if($n<=0) continue;
 $x=$det[$prod]??null;

      if(!$x||$n>$x['jumlah']-($sdh[$prod]??0)) throw new Exception('Jumlah retur melebihi jumlah yang dibeli.');

      $k=(($_POST['kondisi'][$prod]??'baik')==='rusak')?'rusak':'baik';
 $kem[]=[$x,$n,$k];
 $tk+=$x['harga']*$n;
 if($k==='baik') $back[$prod]=($back[$prod]??0)+$n;
 }
    if(!$kem) throw new Exception('Pilih barang yang dikembalikan.');

    $want=[];
 foreach(($_POST['ganti_id']??[]) as $i=>$gid){ $n=(int)($_POST['ganti_qty'][$i]??0);
 if((int)$gid&&$n>0) $want[(int)$gid]=($want[(int)$gid]??0)+$n;
 }
    $gan=[];
 $tg=0;

    foreach($want as $gid=>$n){ $s=$pdo->prepare('SELECT * FROM produk WHERE id=? FOR UPDATE');
 $s->execute([$gid]);
 $p=$s->fetch();

      if(!$p) throw new Exception('Barang pengganti tidak ditemukan.');
 if($n>$p['stok']+($back[$gid]??0)) throw new Exception('Stok pengganti "'.$p['nama'].'" tidak cukup.');

      $p=dengan_diskon($p);
 $gan[]=[$p,$n];
 $tg+=$p['harga']*$n;
 }
    $sel=$tg-$tk;

    $pdo->prepare('INSERT INTO retur(pesanan_id,alasan,total_kembali,total_ganti,selisih,metode_selisih,petugas_id) VALUES(?,?,?,?,?,?,?)')->execute([$pid,$alasan,$tk,$tg,$sel,$sel==0?null:$mt,$_SESSION['user']['id']]);

    $rid=$pdo->lastInsertId();
 $kd='RTR-'.date('Ymd').'-'.str_pad($rid,4,'0',STR_PAD_LEFT);
 $pdo->prepare('UPDATE retur SET kode=? WHERE id=?')->execute([$kd,$rid]);

    $ii=$pdo->prepare('INSERT INTO retur_item(retur_id,produk_id,nama_produk,harga,jumlah,tipe,kondisi) VALUES(?,?,?,?,?,?,?)');
 $ps=$pdo->prepare('INSERT INTO persediaan(produk_id,tipe,jumlah,keterangan) VALUES(?,?,?,?)');

    foreach($kem as [$x,$n,$k]){ $ii->execute([$rid,$x['produk_id'],$x['nama_produk'],$x['harga'],$n,'kembali',$k]);
 $ps->execute([$x['produk_id'],'masuk',$n,"Retur $kd ($k)"]);

      if($k==='baik') $pdo->prepare('UPDATE produk SET stok=stok+? WHERE id=?')->execute([$n,$x['produk_id']]);
 else $ps->execute([$x['produk_id'],'keluar',$n,"Rusak - retur $kd"]);
 }
    foreach($gan as [$p,$n]){ $ii->execute([$rid,$p['id'],$p['nama'],$p['harga'],$n,'ganti',null]);
 $pdo->prepare('UPDATE produk SET stok=stok-? WHERE id=?')->execute([$n,$p['id']]);
 $ps->execute([$p['id'],'keluar',$n,"Tukar barang $kd"]);
 }
    $pdo->commit();
 catat($pdo,'retur',"$kd dari invoice #$pid");
 flash("Retur $kd tersimpan.");
 redirect('struk.php?id='.$rid);

  }catch(Exception $x){ if($pdo->inTransaction()) $pdo->rollBack();
 flash($x->getMessage(),'err');
 redirect($_SERVER['REQUEST_URI']);
 }
}
$inv=strtoupper(trim($_GET['inv']??''));
 $o=null;

if($inv!==''){ $s=$pdo->prepare('SELECT p.*,u.nama pembeli FROM pesanan p LEFT JOIN pengguna u ON u.id=p.pengguna_id WHERE p.invoice=?');
 $s->execute([$inv]);
 $o=$s->fetch();
 if(!$o) flash('Invoice tidak ditemukan.','err');
 }
if($o){ $it=detail_map($pdo,[$o['id']])[$o['id']]??[];
 $sdh=sudah_retur($pdo,$o['id']);
 $lewat=(time()-strtotime($o['dibuat']))>RETUR_HARI*86400;
 $ok=$o['status']==='selesai'&&!$lewat;

  $pg=$pdo->query('SELECT * FROM produk WHERE stok>0 ORDER BY nama')->fetchAll();
 }
$hist=$pdo->query('SELECT r.*,p.invoice FROM retur r JOIN pesanan p ON p.id=r.pesanan_id ORDER BY r.id DESC LIMIT 15')->fetchAll();

$title='Retur / Tukar';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Retur / Tukar barang</h1>
<form class="bar" method="get"><input class="grow" name="inv" value="<?= e($inv) ?>" placeholder="Scan atau ketik nomor invoice, mis. INV-20261215-0123" autofocus><button class="btn">Cari</button></form>
<?php if($o): ?><div class="panel"><b><?= e($o['invoice']) ?></b> · <?= e($o['pembeli']?:'Pelanggan umum') ?> · <?= tgl($o['dibuat']) ?> · <?= rupiah($o['total']) ?> <?= badge($o['status']) ?>
<?php if(!$ok): ?><p class="muted" style="margin:6px 0 0">Tidak bisa diretur: <?= $o['status']!=='selesai'?'status pesanan belum selesai.':'sudah lewat batas '.RETUR_HARI.' hari.' ?></p><?php endif ?></div>
<?php if($ok): ?><form method="post" class="panel f"><input type="hidden" name="pesanan_id" value="<?= $o['id'] ?>">
<h2>1. Barang yang dikembalikan</h2><div class="tw"><table><tr><th>Barang</th><th>Harga</th><th>Jumlah retur</th><th>Kondisi</th></tr>
<?php foreach($it as $x): if(!$x['produk_id']) continue;
 $sisa=$x['jumlah']-($sdh[$x['produk_id']]??0);
 ?><tr class="rt" data-h="<?= $x['harga'] ?>"><td><?= e($x['nama_produk']) ?><br><small class="muted">dibeli <?= $x['jumlah'] ?>, bisa diretur <?= $sisa ?></small></td><td><?= rupiah($x['harga']) ?></td>
<td><input type="number" name="kembali[<?= $x['produk_id'] ?>]" min="0" max="<?= $sisa ?>" value="0" <?= $sisa<=0?'disabled':'' ?> style="width:80px"></td><td><select name="kondisi[<?= $x['produk_id'] ?>]"><option value="baik">Baik (masuk stok)</option><option value="rusak">Rusak</option></select></td></tr><?php endforeach ?></table></div>
<label>Alasan retur</label><select name="alasan"><?php foreach(ALASAN as $a): ?><option><?= $a ?></option><?php endforeach ?></select>
<h2 style="margin-top:18px">2. Barang pengganti (kosongkan bila hanya retur)</h2><div id="gl"></div><button type="button" class="btn sm sec" id="add">+ Tambah barang pengganti</button>
<template id="tpl"><div class="bar gr" style="margin:6px 0"><select name="ganti_id[]" class="grow"><option value="" data-h="0">Pilih barang pengganti</option><?php foreach($pg as $p): $p=dengan_diskon($p);
 ?><option value="<?= $p['id'] ?>" data-h="<?= $p['harga'] ?>"><?= e($p['nama'].' ('.$p['kode'].') - '.rupiah($p['harga']).' · stok '.$p['stok']) ?></option><?php endforeach ?></select><input type="number" name="ganti_qty[]" min="1" value="1" style="max-width:90px"><button type="button" class="btn sm red" onclick="this.parentNode.remove();hit()">×</button></div></template>
<div class="panel" style="margin:16px 0 0"><b id="sel">Tidak ada selisih</b></div>
<label>Selisih dibayar / dikembalikan lewat</label><select name="metode_selisih"><option>Tunai</option><option>Transfer</option></select><button class="btn">Proses retur / tukar</button></form>
<script>
const fm=n=>'Rp '+Math.abs(n).toLocaleString('id-ID');
function hit(){let k=0,g=0;document.querySelectorAll('.rt').forEach(r=>k+=(+r.querySelector('input').value||0)*r.dataset.h);
 document.querySelectorAll('.gr').forEach(r=>g+=(+r.querySelector('input').value||0)*(+r.querySelector('select').selectedOptions[0].dataset.h||0));
 const s=g-k;document.getElementById('sel').textContent=s>0?'Pembeli tambah bayar '+fm(s):s<0?'Kembalikan ke pembeli '+fm(s):'Tidak ada selisih'}
document.getElementById('add').onclick=()=>{document.getElementById('gl').append(document.getElementById('tpl').content.cloneNode(true))};
document.addEventListener('input',hit);document.addEventListener('change',hit);
</script><?php endif;
 endif ?>
<div class="panel tw"><h2>Retur / tukar terakhir</h2><table><tr><th>Kode</th><th>Invoice asal</th><th>Alasan</th><th>Selisih</th><th></th></tr>
<?php foreach($hist as $r): ?><tr><td><?= e($r['kode']) ?></td><td><?= e($r['invoice']) ?></td><td><?= e($r['alasan']) ?></td><td><?= teks_selisih($r['selisih'],$r['metode_selisih']) ?></td><td><a class="btn sm sec" href="struk.php?id=<?= $r['id'] ?>">Struk</a></td></tr><?php endforeach;
 if(!$hist): ?><tr><td colspan="5" class="muted">Belum ada retur.</td></tr><?php endif ?></table></div>
<?php include __DIR__.'/../../includes/footer.php';

