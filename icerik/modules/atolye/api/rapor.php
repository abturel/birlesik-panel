<?php
require_once '../config.php'; girisKontrol();
if(!yetkiVar('rapor_gor')) jsonCevap(['hata'=>'Yetki yok'],403);
$tip=$_GET['tip']??'genel';
$bas=$_GET['bas']??date('Y-m-01'); $bit=$_GET['bit']??date('Y-m-d');

if($tip==='personel'){
  // Her personelin kaç aşama tamamladığı
  $rows=$pdo->query("SELECT s.adim_kullanici FROM siparisler s WHERE s.adim_kullanici IS NOT NULL AND s.adim_kullanici!='{}'")->fetchAll();
  $sayac=[];
  foreach($rows as $r){
    $ak=json_decode($r['adim_kullanici'],true)??[];
    foreach($ak as $adimId=>$kim){ if($kim){ $sayac[$kim]=($sayac[$kim]??0)+1; } }
  }
  // Arşivdekiler de dahil
  $rows2=$pdo->query("SELECT adim_kullanici FROM gonderilenler WHERE adim_kullanici IS NOT NULL")->fetchAll();
  foreach($rows2 as $r){
    $ak=json_decode($r['adim_kullanici'],true)??[];
    foreach($ak as $adimId=>$kim){ if($kim){ $sayac[$kim]=($sayac[$kim]??0)+1; } }
  }
  arsort($sayac);
  $result=[];
  foreach($sayac as $k=>$v) $result[]=['kullanici'=>$k,'asama_sayisi'=>$v];
  jsonCevap($result);
} elseif($tip==='genel'){
  $aktif=$pdo->query("SELECT COUNT(*) as c FROM siparisler")->fetch()['c'];
  $acil=$pdo->query("SELECT COUNT(*) as c FROM siparisler WHERE oncelik IN('acil','cok_acil')")->fetch()['c'];
  $oncelikli=$pdo->query("SELECT COUNT(*) as c FROM siparisler WHERE oncelik='oncelikli'")->fetch()['c'];
  $arsiv=$pdo->query("SELECT COUNT(*) as c FROM gonderilenler")->fetch()['c'];
  $uyarili=$pdo->query("SELECT COUNT(*) as c FROM siparisler WHERE uyari_notu IS NOT NULL AND uyari_notu!=''")->fetch()['c'];
  $durumlar=$pdo->query("SELECT d.ad, COUNT(s.id) as sayi FROM durumlar d LEFT JOIN siparisler s ON s.durum_id=d.id GROUP BY d.id,d.ad ORDER BY d.sira")->fetchAll();
  $urunler=$pdo->query("SELECT urun_tipi, COUNT(*) as sayi FROM siparisler GROUP BY urun_tipi ORDER BY sayi DESC")->fetchAll();
  jsonCevap(['aktif'=>$aktif,'acil'=>$acil,'oncelikli'=>$oncelikli,'arsiv'=>$arsiv,'uyarili'=>$uyarili,'durumlar'=>$durumlar,'urunler'=>$urunler]);
} elseif($tip==='gecmis'){
  if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403);
  $rows=$pdo->prepare("SELECT sg.*, s.siparis_no, s.musteri_adi FROM siparis_gecmis sg LEFT JOIN siparisler s ON sg.siparis_id=s.id WHERE DATE(sg.tarih) BETWEEN ? AND ? ORDER BY sg.tarih DESC LIMIT 500");
  $rows->execute([$bas,$bit]);
  jsonCevap($rows->fetchAll());
}
jsonCevap([]);
