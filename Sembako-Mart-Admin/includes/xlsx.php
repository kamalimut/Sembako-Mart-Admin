<?php
// Pembuat file .xlsx (tanpa library): judul, header berwarna, lebar kolom, format Rupiah, baris total, filter, header beku.
// $kolom = [['Judul','t|n|r',lebar],...] (t=teks, n=angka, r=Rupiah) | $baris = array baris | $total = baris total (opsional)
function xlsx_unduh($berkas,$judul,$sub,$kolom,$baris,$total=null){
  while(ob_get_level()) ob_end_clean();

  if(!class_exists('ZipArchive')){ // cadangan bila ekstensi zip PHP mati: CSV
    header('Content-Type: text/csv; charset=utf-8');
 header('Content-Disposition: attachment; filename="'.$berkas.'.csv"');

    $o=fopen('php://output','w');
 fwrite($o,"\xEF\xBB\xBFsep=;\r\n");
 fputcsv($o,array_column($kolom,0),';');

    foreach($baris as $b) fputcsv($o,$b,';');
 if($total) fputcsv($o,$total,';');
 return;

  }
$ct=<<<'X'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>
X;

$rels=<<<'X'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>
X;

$wb=<<<'X'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>
X;

$wbrels=<<<'X'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>
X;

$styles=<<<'X'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;Rp&quot; #,##0"/></numFmts><fonts count="5"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FF14532D"/><name val="Calibri"/></font><font><i/><sz val="10"/><color rgb="FF6B7785"/><name val="Calibri"/></font></fonts><fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF15803D"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFBFC7BF"/></left><right style="thin"><color rgb="FFBFC7BF"/></right><top style="thin"><color rgb="FFBFC7BF"/></top><bottom style="thin"><color rgb="FFBFC7BF"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="10"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/><xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/><xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/><xf numFmtId="164" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/><xf numFmtId="3" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>
X;

  $x=function($s){ return htmlspecialchars((string)$s,ENT_XML1|ENT_QUOTES,'UTF-8');
 };

  $n=function($v){ return rtrim(rtrim(number_format((float)$v,2,'.',''),'0'),'.');
 };

  $hr=function($i){ return chr(65+$i);
 };

  $teks=function($ref,$v,$g) use($x){ return '<c r="'.$ref.'" s="'.$g.'" t="inlineStr"><is><t xml:space="preserve">'.$x($v).'</t></is></c>';
 };

  $kosong=function($ref,$g){ return '<c r="'.$ref.'" s="'.$g.'"/>';
 };

  $angka=function($ref,$v,$g) use($n){ return '<c r="'.$ref.'" s="'.$g.'"><v>'.$n($v).'</v></c>';
 };

  $akhir=$hr(count($kolom));
 // kolom terakhir (kolom A = nomor urut)
  $lebar='<col min="1" max="1" width="6" customWidth="1"/>';

  foreach($kolom as $i=>$k) $lebar.='<col min="'.($i+2).'" max="'.($i+2).'" width="'.(int)$k[2].'" customWidth="1"/>';

  $rows='<row r="1" ht="26" customHeight="1">'.$teks('A1',$judul,1).'</row><row r="2">'.$teks('A2',$sub,2).'</row>';

  $rows.='<row r="4" ht="24" customHeight="1">'.$teks('A4','No',3);

  foreach($kolom as $i=>$k) $rows.=$teks($hr($i+1).'4',$k[0],3);

  $rows.='</row>';

  $gd=['t'=>4,'n'=>5,'r'=>6];
 $gt=['t'=>7,'n'=>9,'r'=>8];
 $r=5;

  foreach(array_values($baris) as $no=>$b){
    $row='<row r="'.$r.'">'.$angka('A'.$r,$no+1,5);

    foreach($kolom as $i=>$k){ $v=$b[$i]??'';
 $ref=$hr($i+1).$r;
 $row.=($k[1]==='t')?$teks($ref,$v,4):$angka($ref,$v,$gd[$k[1]]);
 }
    $rows.=$row.'</row>';
 $r++;

  }
  $akhirData=$r-1;

  if($total){
    $row='<row r="'.$r.'">'.$kosong('A'.$r,7);

    foreach($kolom as $i=>$k){ $v=$total[$i]??null;
 $ref=$hr($i+1).$r;
 if($v===null||$v==='') $row.=$kosong($ref,7);
 else $row.=($k[1]==='t')?$teks($ref,$v,7):$angka($ref,$v,$gt[$k[1]]);
 }
    $rows.=$row.'</row>';

  }
  $sheet='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/><cols>'.$lebar.'</cols><sheetData>'.$rows.'</sheetData>'
    .($akhirData>=5?'<autoFilter ref="A4:'.$akhir.$akhirData.'"/>':'')
    .'<mergeCells count="2"><mergeCell ref="A1:'.$akhir.'1"/><mergeCell ref="A2:'.$akhir.'2"/></mergeCells><pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/><pageSetup orientation="landscape"/></worksheet>';

  $tmp=tempnam(sys_get_temp_dir(),'xl');
 $z=new ZipArchive;
 $z->open($tmp,ZipArchive::CREATE|ZipArchive::OVERWRITE);

  $z->addFromString('[Content_Types].xml',$ct);
 $z->addFromString('_rels/.rels',$rels);
 $z->addFromString('xl/workbook.xml',$wb);

  $z->addFromString('xl/_rels/workbook.xml.rels',$wbrels);
 $z->addFromString('xl/styles.xml',$styles);
 $z->addFromString('xl/worksheets/sheet1.xml',$sheet);
 $z->close();

  header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
 header('Content-Disposition: attachment; filename="'.$berkas.'.xlsx"');

  header('Content-Length: '.filesize($tmp));
 header('Cache-Control: max-age=0');
 readfile($tmp);
 unlink($tmp);

}
