<?php require_once __DIR__.'/../../includes/auth.php';
 wajib_peran('admin','gudang');

if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    $uang=(float)$_POST['uang'];
 $pdo->beginTransaction();
 $rows=[];
 $total=0;

    foreach(($_POST['qty']??[]) as $id=>$q){ $q=(int)$q;
 if($q<=0) continue;

      $s=$pdo->prepare('SELECT * FROM produk WHERE id=? FOR UPDATE');
 $s->execute([(int)$id]);
 $p=$s->fetch();

      if(!$p||$p['stok']<$q) throw new Exception('Stok "'.($p['nama']??'barang').'" tidak cukup.');

      $p=dengan_diskon($p);
 $rows[]=[$p,$q];
 $total+=$p['harga']*$q;
 }
    if(!$rows) throw new Exception('Belum ada barang di keranjang kasir.');

    if($uang<$total) throw new Exception('Uang diterima kurang dari total ('.rupiah($total).').');

    $pdo->prepare("INSERT INTO pesanan(pengguna_id,total,alamat,metode,status,sumber,dibayar,kasir_id) VALUES(NULL,?,'-','Tunai','selesai','kasir',?,?)")->execute([$total,$uang,$_SESSION['user']['id']]);

    $oid=$pdo->lastInsertId();
 $inv=invoice_no($oid);
 $pdo->prepare('UPDATE pesanan SET invoice=? WHERE id=?')->execute([$inv,$oid]);

    foreach($rows as [$p,$q]){
      $pdo->prepare('INSERT INTO detail_pesanan(pesanan_id,produk_id,nama_produk,harga,jumlah,harga_beli) VALUES(?,?,?,?,?,?)')->execute([$oid,$p['id'],$p['nama'],$p['harga'],$q,$p['harga_beli']]);

      $pdo->prepare('UPDATE produk SET stok=stok-? WHERE id=?')->execute([$q,$p['id']]);

      $pdo->prepare("INSERT INTO persediaan(produk_id,tipe,jumlah,keterangan) VALUES(?,'keluar',?,?)")->execute([$p['id'],$q,"Penjualan kasir $inv"]);

    }
    $pdo->commit();
 catat($pdo,'kasir',"$inv total ".rupiah($total));
 redirect('../../user/struk.php?id='.$oid.'&staf=1');

  }catch(Exception $x){ if($pdo->inTransaction()) $pdo->rollBack();
 flash($x->getMessage(),'err');
 }
}
$prod=array_map(fn($p)=>['id'=>(int)$p['id'],'kode'=>$p['kode'],'nama'=>$p['nama'],'harga'=>(float)dengan_diskon($p)['harga'],'stok'=>(int)$p['stok']],$pdo->query('SELECT * FROM produk WHERE stok>0 ORDER BY nama')->fetchAll());

$title='Kasir';
 include __DIR__.'/../../includes/header.php';
 ?>
<h1>Kasir</h1><div class="two">
<div class="panel f"><label>Scan barcode / ketik nama barang, lalu Enter</label><input id="cari" list="dl" autocomplete="off" autofocus placeholder="Scan kode atau cari nama…">
<datalist id="dl"><?php foreach($prod as $p): ?><option value="<?= e($p['nama']) ?>" label="<?= e($p['kode']) ?>"><?php endforeach ?></datalist>
<div class="tw" style="margin-top:12px"><table id="tb"></table></div></div>
<form method="post" class="panel f" id="fb"><h2>Pembayaran</h2><div class="big" id="tot">Rp 0</div>
<label>Uang diterima (Rp)</label><input type="number" name="uang" id="uang" min="0" required><p>Kembalian: <b id="kem">Rp 0</b></p><button class="btn" style="width:100%">Bayar &amp; cetak struk</button></form></div>
<script>
const P=<?= json_encode($prod,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT) ?>,C={},$=s=>document.querySelector(s),f=n=>'Rp '+n.toLocaleString('id-ID');
const x=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
let T=0;
function hitung(){const k=(+$('#uang').value||0)-T;$('#kem').textContent=f(Math.max(k,0))+(k<0?' (kurang)':'')}
function draw(){T=0;let h='<tr><th>Barang</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th></th></tr>';
  for(const id in C){const p=C[id].p,q=C[id].q;T+=p.harga*q;
    h+=`<tr><td>${x(p.nama)}<br><small class="muted">${x(p.kode||'')} · stok ${p.stok}</small></td><td>${f(p.harga)}</td><td><input type="number" name="qty[${id}]" form="fb" value="${q}" min="1" max="${p.stok}" data-id="${id}" style="width:70px"></td><td>${f(p.harga*q)}</td><td><button type="button" class="btn sm red" data-del="${id}">×</button></td></tr>`}
  $('#tb').innerHTML=h;$('#tot').textContent=f(T);hitung()}
function cari(v){v=v.trim().toLowerCase();return P.find(p=>(p.kode||'').toLowerCase()===v)||P.find(p=>p.nama.toLowerCase()===v)||P.find(p=>p.nama.toLowerCase().includes(v))}
$('#cari').addEventListener('keydown',e=>{if(e.key!=='Enter')return;e.preventDefault();const p=cari(e.target.value);if(!p){alert('Barang tidak ditemukan atau stok habis.');return}
  C[p.id]=C[p.id]||{p,q:0};C[p.id].q=Math.min(C[p.id].q+1,p.stok);e.target.value='';draw()});
$('#tb').addEventListener('change',e=>{const i=e.target.dataset.id;if(i){C[i].q=Math.max(1,Math.min(+e.target.value||1,C[i].p.stok));draw()}});
$('#tb').addEventListener('click',e=>{const i=e.target.dataset.del;if(i){delete C[i];draw()}});
$('#uang').addEventListener('input',hitung);draw();
</script>
<?php include __DIR__.'/../../includes/footer.php';

