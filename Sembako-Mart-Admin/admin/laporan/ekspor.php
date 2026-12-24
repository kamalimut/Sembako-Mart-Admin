<?php require_once __DIR__.'/../../includes/auth.php';
 require_once __DIR__.'/../../includes/xlsx.php';
 wajib_peran('admin','gudang','manajer');

$j=$_GET['jenis']??'penjualan';
 $dari=$_GET['dari']??'';
 $smp=$_GET['sampai']??'';

if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dari)) $dari=date('Y-m-01');
 if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$smp)) $smp=date('Y-m-d');
 $a=[$dari,$smp];

if($j==='laba'&&!in_array($_SESSION['user']['role'],['admin','manajer'])){ flash('Anda tidak punya akses ke laporan laba.','err');
 redirect('index.php');
 }
$sub='Sembako Mart · Periode '.date('d/m/Y',strtotime($dari)).' s/d '.date('d/m/Y',strtotime($smp)).' · Dicetak '.date('d/m/Y H:i');

$nama='laporan-'.preg_replace('/\W/','',$j).'-'.$dari.'_sd_'.$smp;
 $baris=[];

if($j==='persediaan'){
  $s=$pdo->prepare("SELECT p.kode,p.nama,k.nama kategori,p.stok,p.stok_minimum,p.satuan,p.harga,COALESCE(SUM(CASE WHEN r.tipe='masuk' THEN r.jumlah END),0) masuk,COALESCE(SUM(CASE WHEN r.tipe='keluar' THEN r.jumlah END),0) keluar FROM produk p JOIN kategori k ON k.id=p.kategori_id LEFT JOIN persediaan r ON r.produk_id=p.id AND DATE(r.dibuat) BETWEEN ? AND ? GROUP BY p.id ORDER BY p.nama");
 $s->execute($a);
 $nilai=0;

  foreach($s as $r){ $nv=$r['harga']*$r['stok'];
 $nilai+=$nv;
 $baris[]=[$r['kode'],$r['nama'],$r['kategori'],$r['masuk'],$r['keluar'],$r['stok'],$r['satuan'],$r['stok_minimum'],$r['stok']<=0?'Habis':($r['stok']<=$r['stok_minimum']?'Menipis':'Aman'),$r['harga'],$nv];
 }
  xlsx_unduh($nama,'Laporan Persediaan Barang',$sub,[['Kode','t',13],['Barang','t',30],['Kategori','t',20],['Masuk','n',10],['Keluar','n',10],['Stok saat ini','n',13],['Satuan','t',10],['Stok minimum','n',14],['Status','t',11],['Harga jual','r',15],['Nilai stok','r',17]],$baris,['TOTAL NILAI STOK','','','','','','','','','',$nilai]);

}elseif($j==='laba'){
  $s=$pdo->prepare("SELECT d.nama_produk,SUM(d.jumlah) qty,SUM(d.jumlah*d.harga) omzet,SUM(d.jumlah*d.harga_beli) modal FROM detail_pesanan d JOIN pesanan p ON p.id=d.pesanan_id WHERE p.status<>'dibatalkan' AND DATE(p.dibuat) BETWEEN ? AND ? GROUP BY d.nama_produk ORDER BY omzet DESC");
 $s->execute($a);
 $t=[0,0,0,0];

  foreach($s as $r){ $lb=$r['omzet']-$r['modal'];
 $baris[]=[$r['nama_produk'],$r['qty'],$r['omzet'],$r['modal'],$lb];
 $t[0]+=$r['qty'];
 $t[1]+=$r['omzet'];
 $t[2]+=$r['modal'];
 $t[3]+=$lb;
 }
  xlsx_unduh($nama,'Laporan Laba Penjualan',$sub,[['Barang','t',34],['Terjual','n',11],['Omzet','r',17],['Modal (HPP)','r',17],['Laba kotor','r',17]],$baris,['TOTAL',$t[0],$t[1],$t[2],$t[3]]);

}else{
  $s=$pdo->prepare("SELECT p.*,u.nama pembeli FROM pesanan p LEFT JOIN pengguna u ON u.id=p.pengguna_id WHERE DATE(p.dibuat) BETWEEN ? AND ? ORDER BY p.id");
 $s->execute($a);
 $ong=0;
 $tot=0;

  foreach($s as $r){ if($r['status']!=='dibatalkan'){ $ong+=$r['ongkir'];
 $tot+=$r['total'];
 }
    $baris[]=[$r['invoice']?:'#'.$r['id'],date('d/m/Y H:i',strtotime($r['dibuat'])),$r['pembeli']?:'Pelanggan umum',ucfirst($r['sumber']),$r['metode'].($r['channel']?' '.$r['channel']:''),ucfirst($r['status']),$r['ongkir'],$r['total']];
 }
  xlsx_unduh($nama,'Laporan Penjualan',$sub,[['Invoice','t',22],['Tanggal','t',17],['Pembeli','t',26],['Sumber','t',10],['Metode','t',16],['Status','t',12],['Ongkir','r',13],['Total','r',17]],$baris,['TOTAL (tanpa pesanan dibatalkan)','','','','','',$ong,$tot]);

}
