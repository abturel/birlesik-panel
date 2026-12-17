<?php
require_once '../config.php';
girisKontrol();

if (!extension_loaded('gd')) { http_response_code(500); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['hata'=>'Sunucuda GD eklentisi aktif değil.'], JSON_UNESCAPED_UNICODE); exit; }
if (!class_exists('ZipArchive')) { http_response_code(500); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['hata'=>'Sunucuda ZipArchive aktif değil.'], JSON_UNESCAPED_UNICODE); exit; }

function kyEtiketKolonKur($pdo) {
    try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN etiket_sablon_id INT NULL DEFAULT NULL"); } catch(Exception $e) {}
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS etiket_sablonlari (
            id INT AUTO_INCREMENT PRIMARY KEY, kod VARCHAR(60) NOT NULL UNIQUE, ad VARCHAR(120) NOT NULL, aciklama TEXT NULL,
            aktif TINYINT(1) NOT NULL DEFAULT 1, genislik INT NOT NULL DEFAULT 437, yukseklik INT NOT NULL DEFAULT 437,
            arka_plan_gold VARCHAR(255) NULL, arka_plan_silver VARCHAR(255) NULL, font_dosya VARCHAR(255) NULL,
            font_bold TINYINT(1) NOT NULL DEFAULT 0, yazi_rengi_gold VARCHAR(20) NOT NULL DEFAULT '#111111', yazi_rengi_silver VARCHAR(20) NOT NULL DEFAULT '#111111',
            ayarlar JSON NULL, sira INT NOT NULL DEFAULT 99, olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            guncelleme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
    } catch(Exception $e) {}
    foreach (['layout_mode'=>"VARCHAR(20) NOT NULL DEFAULT 'inline'", 'show_date'=>"TINYINT(1) NOT NULL DEFAULT 1", 'isim_font_dosya'=>"VARCHAR(255) NULL", 'tarih_font_dosya'=>"VARCHAR(255) NULL", 'isim_font_bold'=>"TINYINT(1) NOT NULL DEFAULT 0", 'tarih_font_bold'=>"TINYINT(1) NOT NULL DEFAULT 0", 'isim_stroke_width'=>"INT NOT NULL DEFAULT 0", 'tarih_stroke_width'=>"INT NOT NULL DEFAULT 0"] as $c=>$def) { try { $pdo->exec("ALTER TABLE etiket_sablonlari ADD COLUMN $c $def"); } catch(Exception $e) {} }
    try { $pdo->exec("INSERT IGNORE INTO etiket_sablonlari (kod,ad,aktif,genislik,yukseklik,layout_mode,show_date,ayarlar,sira) VALUES ('KY-01','KY-01 Varsayılan',1,437,437,'inline',1,JSON_OBJECT('full',JSON_OBJECT('x',218,'y',210,'size',30,'max',300,'align','center','valign','baseline'),'isim1',JSON_OBJECT('x',218,'y',174,'size',29,'max',270,'align','center','valign','baseline'),'amp',JSON_OBJECT('x',218,'y',215,'size',24,'max',120,'align','center','valign','baseline'),'isim2',JSON_OBJECT('x',218,'y',256,'size',29,'max',270,'align','center','valign','baseline'),'tarih',JSON_OBJECT('x',218,'y',294,'size',17,'max',220,'align','center','valign','baseline'),'solo',JSON_OBJECT('x',218,'y',210,'size',30,'max',285,'align','center','valign','baseline'),'solo_tarih',JSON_OBJECT('x',218,'y',250,'size',17,'max',220,'align','center','valign','baseline')),1)"); } catch(Exception $e) {}
}
kyEtiketKolonKur($pdo);

$data = json_decode(file_get_contents('php://input'), true); if (!is_array($data)) $data = $_POST;
// Onizleme (Etiket Sablonlari ekrani): GET ?onizleme=1&template_id=N&renk=gold|silver -> tek ornek PNG (yazma yok).
$onizleme = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['onizleme']);
if ($onizleme) $data = ['test_mode' => 1, 'template_id' => (int)($_GET['template_id'] ?? 0), 'count' => 1, 'bicim' => 'png', 'renk' => (($_GET['renk'] ?? '') === 'silver' ? 'silver' : 'gold')];
// Onizleme onbellegi: sablon satiri + renk + bu dosya degismedikce ayni PNG diskten verilir (liste 54 onizleme ister; her biri 1-3 sn suruyordu).
$onizCache = null;
if ($onizleme) {
    $oq = $pdo->prepare('SELECT * FROM etiket_sablonlari WHERE id = ?'); $oq->execute([$data['template_id']]); $orow = $oq->fetch(PDO::FETCH_ASSOC);
    if ($orow) {
        $odir = __DIR__ . '/../uploads/etiket-sablonlari/onizleme';
        $onizCache = $odir . '/' . md5(json_encode($orow) . '|' . $data['renk'] . '|' . filemtime(__FILE__)) . '.png';
        if (is_file($onizCache)) { header('Content-Type: image/png'); header('Cache-Control: private, max-age=86400'); readfile($onizCache); exit; }
    }
}
// bicim: zip (eski davranis) | pdf (baski tabakasi, etiket_store kyhome_sheet_v1) | png (ilk etiket, tek dosya)
$bicim = in_array($data['bicim'] ?? 'zip', ['zip', 'pdf', 'png'], true) ? ($data['bicim'] ?? 'zip') : 'zip';
$duzen = ($data['duzen'] ?? 'tabaka') === 'tek' ? 'tek' : 'tabaka';
// sablon_zorunlu: siparise sablon atanmamissa ilk aktif sablona DUSMEZ, "sablon yok" yazar (yeni toplu cikti).
$sablonZorunlu = !empty($data['sablon_zorunlu']);
$isaretle = !empty($data['isaretle']) && empty($data['test_mode']);
if ($isaretle && function_exists('ky_origin_guard')) ky_origin_guard();
$testMode = !empty($data['test_mode']);
$testAllTemplates = !empty($data['all_templates']);
$testTemplateId = isset($data['template_id']) ? intval($data['template_id']) : 0;
$testCount = isset($data['count']) ? max(1, min(12, intval($data['count']))) : 5;
$ids = $data['ids'] ?? []; if (is_string($ids)) $ids = array_filter(array_map('intval', explode(',', $ids))); if (!is_array($ids)) $ids=[]; $ids=array_values(array_filter(array_map('intval',$ids)));
$tarihVar = isset($data['tarih']) ? intval($data['tarih']) : 1;
$fallbackKod = preg_replace('/[^A-Za-z0-9_-]/', '', $data['sablon'] ?? 'KY-01');
require_once __DIR__ . '/etiket_pdf.inc.php';
// ---- Etiket baski penceresi (assets/ui/etiket-baski.js): bilgi | isaretle | ayar | metin. PDF'i Etiket Sistemi'nin kendi kodu uretir (modules/etiket kopru). ----
if (in_array($data['bicim'] ?? '', ['bilgi', 'isaretle', 'ayar', 'metin', 'kontrol', 'hazir_metin'], true) && empty($data['test_mode'])) {
    $jc = static function (array $d, int $kod = 200): never { http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
    if ($data['bicim'] === 'hazir_metin') { // "+ Metin" kisa listesi: yalniz yonetici, POST (etiket_store)
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $jc(['hata' => 'POST gerekli.'], 405);
        if (!function_exists('is_logged_in') || !is_logged_in()) $jc(['hata' => 'Yetkisiz.'], 403);
        $l = ky_etiket_hazir_metin_temizle(is_array($data['liste'] ?? null) ? $data['liste'] : []);
        $pdo->prepare("INSERT INTO etiket_store (k, v, updated_by) VALUES ('kyhome_hazir_metin_v1', ?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v), updated_by = VALUES(updated_by)")
            ->execute([json_encode($l, JSON_UNESCAPED_UNICODE), mb_substr((string)($_SESSION['kadi'] ?? ''), 0, 60)]);
        $jc(['ok' => true, 'liste' => $l]);
    }
    if (!$ids) $jc(['hata' => 'Etiket için seçili sipariş yok.'], 400);
    $ids = array_slice(array_values(array_unique($ids)), 0, 200);
    require_once __DIR__ . '/../../../app/ana_veri.php';
    if (in_array($data['bicim'], ['ayar', 'metin', 'kontrol'], true)) { // duzeltme: yalniz yonetici (icerik paneli girisi), POST
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $jc(['hata' => 'POST gerekli.'], 405);
        if (!function_exists('is_logged_in') || !is_logged_in()) $jc(['hata' => 'Yetkisiz.'], 403);
        $sid = $ids[0]; $kadi = (string)($_SESSION['kadi'] ?? '');
        $var = $pdo->prepare('SELECT id FROM siparisler WHERE id = ?'); $var->execute([$sid]); if (!$var->fetchColumn()) $jc(['hata' => 'Sipariş bulunamadı.'], 404);
        if ($data['bicim'] === 'kontrol') { // onizlemenin buldugu sorunlar -> Siparisler hazirlik denetimi (app/hazirlik.php); imza: satir + ayar
            require_once __DIR__ . '/../../../app/hazirlik.php';
            $m = array_slice(array_values(array_filter(array_map(static fn($x) => mb_substr(trim((string)$x), 0, 120), (array)($data['m'] ?? [])))), 0, 5);
            $v = ['imza' => ky_etiket_kontrol_imza(mb_substr((string)($data['satir'] ?? ''), 0, 300), ky_etiket_ayar_temizle($data['ayar'] ?? null)),
                  'hata' => max(0, min(99, (int)($data['hata'] ?? 0))), 'uyari' => max(0, min(99, (int)($data['uyari'] ?? 0))), 'm' => $m];
            $pdo->prepare("INSERT INTO siparis_isaretleri (siparis_id, anahtar, deger, olusturan) VALUES (?, 'etiket_kontrol', ?, ?)
                ON DUPLICATE KEY UPDATE deger = VALUES(deger), olusturan = VALUES(olusturan), guncelleme = CURRENT_TIMESTAMP")->execute([$sid, json_encode($v, JSON_UNESCAPED_UNICODE), mb_substr($kadi, 0, 100)]);
            $jc(['ok' => true]);
        }
        if ($data['bicim'] === 'ayar') { // siparise ozel etiket ayari (sablon bozulmaz): siparis_isaretleri 'etiket_ayar'
            $temiz = ky_etiket_ayar_temizle($data['ayar'] ?? null);
            if ($temiz === null) $pdo->prepare("DELETE FROM siparis_isaretleri WHERE siparis_id = ? AND anahtar = 'etiket_ayar'")->execute([$sid]);
            else $pdo->prepare("INSERT INTO siparis_isaretleri (siparis_id, anahtar, deger, olusturan) VALUES (?, 'etiket_ayar', ?, ?)
                ON DUPLICATE KEY UPDATE deger = VALUES(deger), olusturan = VALUES(olusturan), guncelleme = CURRENT_TIMESTAMP")->execute([$sid, json_encode($temiz, JSON_UNESCAPED_UNICODE), mb_substr($kadi, 0, 100)]);
            $jc(['ok' => true, 'ayar' => $temiz]);
        }
        // metin: isim/tarih yazim duzeltmesi -- Siparisler panelindeki duzeltmeyle AYNI kayit (siparis_kisisel; orijinal korunur, ikas'a yazilmaz)
        require_once __DIR__ . '/../../../app/kisisel.php';
        $alan = (string)($data['alan'] ?? '');
        if (!in_array($alan, ['gelin', 'damat', 'tarih'], true)) $jc(['hata' => 'Bilinmeyen alan.'], 400);
        $pdo->beginTransaction();
        try { $r = ky_kisisel_duzelt($pdo, $sid, $alan, (string)($data['deger'] ?? ''), $kadi, (int)($_SESSION['uid'] ?? 0)); $pdo->commit(); }
        catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); $jc(['hata' => $x instanceof RuntimeException ? $x->getMessage() : 'Kaydedilemedi.'], 400); }
        $o = null; foreach (ky_ana_veri()['sip'] as $x) if ((int)$x['id'] === $sid) { $o = $x; break; }
        $jc(['ok' => true, 'degisti' => $r['degisti'], 'uyari' => $r['uyari'], 'satir' => $o ? ky_etiket_satiri($o) : '', 'cift' => $o ? (string)$o['cift'] : '', 'metinler' => ky_etiket_metinler($pdo, $sid)]);
    }
    if ($data['bicim'] === 'isaretle') { // PDF indirildi / yazdirildi -> "etiket basildi" (POST; config.php kaynak denetimi)
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $jc(['hata' => 'POST gerekli.'], 405);
        $jc(['ok' => true, 'adet' => ky_etiket_isaretle($ids, true, (string)($_SESSION['kadi'] ?? ''))]);
    }
    $tabaka = ky_etiket_tabaka($pdo); $per = $tabaka['cols'] * $tabaka['rows'];
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT id, siparis_no, cikolata_adedi, etiket_sayfa FROM siparisler WHERE id IN ($ph)");
    $st->execute($ids); $sat = []; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $sat[(int)$r['id']] = $r;
    $av = []; foreach (ky_ana_veri()['sip'] as $o) $av[(int)$o['id']] = $o;
    $ay = $pdo->prepare("SELECT siparis_id, deger FROM siparis_isaretleri WHERE anahtar = 'etiket_ayar' AND siparis_id IN ($ph)"); $ay->execute($ids);
    $ayar = []; foreach ($ay->fetchAll(PDO::FETCH_ASSOC) as $r) $ayar[(int)$r['siparis_id']] = ky_etiket_ayar_temizle(json_decode((string)$r['deger'], true));
    require_once __DIR__ . '/../../../app/kisisel.php';
    $liste = [];
    foreach ($ids as $id) {
        if (!isset($sat[$id])) continue; $o = $av[$id] ?? null;
        $liste[] = ['id' => $id, 'no' => (string)$sat[$id]['siparis_no'], 'cift' => $o ? (string)$o['cift'] : '', 'satir' => $o ? ky_etiket_satiri($o) : '',
                    'adet' => ky_etiket_oneri_adet($sat[$id], $per), 'cikolata' => $sat[$id]['cikolata_adedi'] === null ? null : (int)$sat[$id]['cikolata_adedi'],
                    'uyari' => $o ? '' : 'Sipariş arşivde (aktif değil)', 'ayar' => $ayar[$id] ?? null, 'metinler' => $o ? ky_etiket_metinler($pdo, $id) : []];
    }
    $jc(['ok' => true, 'siparisler' => $liste, 'per' => $per, 'tabaka' => $tabaka, 'hazir_metin' => ky_etiket_hazir_metin($pdo)]);
}
// Sabit kalip + KY korumasi (tabaka PDF/PNG): sorun varsa hicbir sey uretilmez ve isaretlenmez. Onizleme (tek etiket PNG) etkilenmez.
if (in_array($bicim, ['pdf', 'png'], true) && $duzen === 'tabaka' && !$onizleme) {
    $kyHata = ky_etiket_ky_kontrol(ky_etiket_tabaka($pdo)) ?? (ky_etiket_kalip() ? null : 'Kalıp (ARMS + KY) okunamadı.');
    if ($kyHata) { http_response_code(422); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['hata' => $kyHata . ' Tabaka üretilmedi; Etiket Sistemi → Baskı Sayfası ayarını düzeltin.'], JSON_UNESCAPED_UNICODE); exit; }
}
if (!$ids && !$testMode) { http_response_code(400); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['hata'=>'Etiket için seçili sipariş yok.'], JSON_UNESCAPED_UNICODE); exit; }

function kyDefaults(){ return ['smart'=>['x'=>218,'y'=>230,'size'=>34,'max'=>330,'align'=>'center','valign'=>'middle','active'=>0,'stroke'=>0,'stroke_color'=>'','font'=>'','mode'=>'auto','line_gap'=>0.18,'amp_ratio'=>0.72],'group_inline'=>['x'=>218,'y'=>230,'size'=>34,'max'=>350,'align'=>'center','valign'=>'middle','active'=>0,'stroke'=>0,'stroke_color'=>'','font'=>'','mode'=>'inline','line_gap'=>0.18,'amp_ratio'=>0.72],'group_stacked'=>['x'=>218,'y'=>230,'size'=>34,'max'=>320,'align'=>'center','valign'=>'middle','active'=>0,'stroke'=>0,'stroke_color'=>'','font'=>'','mode'=>'stacked','line_gap'=>0.18,'amp_ratio'=>0.72],'group_smart'=>['x'=>218,'y'=>230,'size'=>34,'max'=>340,'align'=>'center','valign'=>'middle','active'=>0,'stroke'=>0,'stroke_color'=>'','font'=>'','mode'=>'auto','line_gap'=>0.18,'amp_ratio'=>0.72],'full'=>['x'=>218,'y'=>210,'size'=>30,'max'=>300,'align'=>'center','valign'=>'baseline','active'=>1,'stroke'=>0,'stroke_color'=>''],'isim1'=>['x'=>218,'y'=>174,'size'=>29,'max'=>270,'align'=>'center','valign'=>'baseline','active'=>0,'stroke'=>0,'stroke_color'=>''],'amp'=>['x'=>218,'y'=>215,'size'=>24,'max'=>120,'align'=>'center','valign'=>'baseline','active'=>0,'stroke'=>0,'stroke_color'=>''],'isim2'=>['x'=>218,'y'=>256,'size'=>29,'max'=>270,'align'=>'center','valign'=>'baseline','active'=>0,'stroke'=>0,'stroke_color'=>''],'tarih'=>['x'=>218,'y'=>294,'size'=>17,'max'=>220,'align'=>'center','valign'=>'baseline','active'=>1,'stroke'=>0,'stroke_color'=>'','date_auto_ratio'=>1,'date_ratio'=>0.65],'solo'=>['x'=>218,'y'=>210,'size'=>30,'max'=>285,'align'=>'center','valign'=>'baseline','active'=>0,'stroke'=>0,'stroke_color'=>''],'solo_tarih'=>['x'=>218,'y'=>250,'size'=>17,'max'=>220,'align'=>'center','valign'=>'baseline','active'=>0,'stroke'=>0,'stroke_color'=>'','date_auto_ratio'=>1,'date_ratio'=>0.65],'initial1'=>['x'=>140,'y'=>95,'size'=>92,'max'=>140,'align'=>'center','valign'=>'middle','active'=>0,'stroke'=>0,'stroke_color'=>''],'initial2'=>['x'=>295,'y'=>270,'size'=>92,'max'=>140,'align'=>'center','valign'=>'middle','active'=>0,'stroke'=>0,'stroke_color'=>''],'initials'=>['x'=>218,'y'=>130,'size'=>90,'max'=>260,'align'=>'center','valign'=>'middle','active'=>0,'stroke'=>0,'stroke_color'=>'']]; }
function kyAbs($path){ $path=trim((string)$path); if($path==='') return ''; if($path[0]==='/') return $path; return realpath(__DIR__.'/..').'/'.ltrim($path,'/'); }
function kyHex($img,$hex){ $hex=ltrim((string)$hex,'#'); if(strlen($hex)===3)$hex=$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2]; if(!preg_match('/^[0-9a-fA-F]{6}$/',$hex))$hex='111111'; return imagecolorallocate($img,hexdec(substr($hex,0,2)),hexdec(substr($hex,2,2)),hexdec(substr($hex,4,2))); }
function ky_initial($name){
    $name=trim((string)$name);
    if($name==='') return '';
    $parts=preg_split('/\s+/u',$name);
    $first=trim($parts[0]??$name);
    $ch=mb_substr($first,0,1,'UTF-8');
    return mb_strtoupper($ch,'UTF-8');
}
function ky_parse_detay($detay){ $detay=trim((string)$detay); $tarih=''; if(preg_match('/(\d{1,2}[.\-\/]\d{1,2}[.\-\/]\d{2,4})/u',$detay,$m)){ $tarih=str_replace(['/','-'],'.',$m[1]); $detay=trim(str_replace($m[1],'',$detay)); } $detay=trim($detay," \t\n\r\0\x0B,;-–"); $isim1=''; $isim2=''; if(strpos($detay,'&')!==false){$p=array_map('trim',explode('&',$detay,2));$isim1=$p[0]??'';$isim2=$p[1]??'';} elseif(strpos($detay,'+')!==false){$p=array_map('trim',explode('+',$detay,2));$isim1=$p[0]??'';$isim2=$p[1]??'';} elseif(preg_match('/\s+ve\s+/iu',$detay)){ $p=preg_split('/\s+ve\s+/iu',$detay,2);$isim1=trim($p[0]??'');$isim2=trim($p[1]??''); } else $isim1=$detay; return ['isim1'=>$isim1,'isim2'=>$isim2,'tarih'=>$tarih]; }
function ky_filename($s){ $s=trim((string)$s); $s=strtr($s,['ı'=>'i','İ'=>'I','ğ'=>'g','Ğ'=>'G','ü'=>'u','Ü'=>'U','ş'=>'s','Ş'=>'S','ö'=>'o','Ö'=>'O','ç'=>'c','Ç'=>'C']); $s=preg_replace('/[^A-Za-z0-9_-]+/','-',$s); return trim($s,'-') ?: 'etiket'; }
function ky_font($row,$kind='isim'){ $c=[]; if($kind==='tarih'&&!empty($row['tarih_font_dosya']))$c[]=kyAbs($row['tarih_font_dosya']); if($kind==='isim'&&!empty($row['isim_font_dosya']))$c[]=kyAbs($row['isim_font_dosya']); if(!empty($row['font_dosya']))$c[]=kyAbs($row['font_dosya']); $c=array_merge($c,[__DIR__.'/../font/etiket.ttf',__DIR__.'/../fonts/etiket.ttf'],$kind==='tarih'?[__DIR__.'/../uretim/fonts/AGaramondPro-Regular.otf']:[],[__DIR__.'/../uretim/fonts/NovaQuinta_PERSONAL_USE_ONLY.otf','/usr/share/fonts/truetype/dejavu/DejaVuSerif.ttf']);
    // Tarih: "PERSONAL USE ONLY" demo fontunda rakam yok (rakam yerine lisans yazisi basar) -> tarihte atlanir
    foreach($c as $f) if($f && file_exists($f) && !($kind==='tarih' && stripos($f,'PERSONAL_USE')!==false)) return $f; return null; }
function ky_font_field($row,$cfg,$kind='isim'){ if(!empty($cfg['font'])){ $f=kyAbs($cfg['font']); if($f && file_exists($f)) return $f; } return ky_font($row,$kind); }
function ky_scaled_cfg($cfg, $scale){
    $out=$cfg;
    foreach(['x','y','size','max'] as $k){ if(isset($out[$k])) $out[$k] = (float)$out[$k] * $scale; }
    return $out;
}
function ky_text_bbox($size,$font,$text){
    $box=@imagettfbbox((int)round($size),0,$font,$text);
    if(!$box) return null;
    return [
        'minX'=>min($box[0],$box[2],$box[4],$box[6]),
        'maxX'=>max($box[0],$box[2],$box[4],$box[6]),
        'minY'=>min($box[1],$box[3],$box[5],$box[7]),
        'maxY'=>max($box[1],$box[3],$box[5],$box[7]),
    ];
}
function ky_draw($img,$text,$cfg,$font,$color,$stroke=0,$bold=0,$strokeColor=null){
    $text=(string)$text; if($text==='') return null;
    $x=(float)($cfg['x']??218); $y=(float)($cfg['y']??210); $size=(float)($cfg['size']??24); $max=(float)($cfg['max']??260);
    $align=$cfg['align']??'center';
    $valign=$cfg['valign']??($cfg['anchor_y']??'baseline');
    $stroke=max(0,min(24,(float)$stroke)); $bold=(int)$bold; $strokeColor=$strokeColor?:$color;
    if($font){
        while($size>8){
            $bb=ky_text_bbox($size,$font,$text); if(!$bb) break;
            $tw=$bb['maxX']-$bb['minX']; if($tw<=$max) break; $size-=0.5;
        }
        $size=(int)max(6,round($size));
        $bb=ky_text_bbox($size,$font,$text);
        if(!$bb){ return null; }
        // X/Y artık kutunun referans noktasıdır. Corel mantığı: Sol/Orta/Sağ + Üst/Orta/Alt/Baseline.
        if($align==='left')      $baseX = $x - $bb['minX'];
        elseif($align==='right') $baseX = $x - $bb['maxX'];
        else                    $baseX = $x - (($bb['minX']+$bb['maxX'])/2);
        if($valign==='top')          $baseY = $y - $bb['minY'];
        elseif($valign==='middle')   $baseY = $y - (($bb['minY']+$bb['maxY'])/2);
        elseif($valign==='bottom')   $baseY = $y - $bb['maxY'];
        else                         $baseY = $y; // baseline: eski şablonları bozmaz
        $drawX=(int)round($baseX); $drawY=(int)round($baseY);
        if($stroke>0){
            // Kontur = yaziyi kaydirarak tekrar cizmek. Dolu disk yerine 2.5 px aralikli halkalar (ayni kalinlik, ~3 kat az cizim):
            // 750 px sablonda 4x cizimde dolu disk 250+ kez ciziyordu; onizleme/toplu cikti yavasliyordu.
            $ofs=[];
            for($rho=$stroke+0.35;$rho>0.5;$rho-=2.5){
                $n=max(6,(int)ceil(2*M_PI*$rho/1.6));
                for($i=0;$i<$n;$i++){ $ox=(int)round($rho*cos(2*M_PI*$i/$n)); $oy=(int)round($rho*sin(2*M_PI*$i/$n)); if($ox||$oy) $ofs["$ox,$oy"]=[$ox,$oy]; }
            }
            foreach($ofs as [$ox,$oy]) @imagettftext($img,$size,0,$drawX+$ox,$drawY+$oy,$strokeColor,$font,$text);
        }
        if($bold){ @imagettftext($img,$size,0,$drawX+1,$drawY,$color,$font,$text); @imagettftext($img,$size,0,$drawX,$drawY+1,$color,$font,$text); }
        @imagettftext($img,$size,0,$drawX,$drawY,$color,$font,$text);
        return $size;
    } else {
        $fw=imagefontwidth(5); $tw=strlen($text)*$fw; $th=imagefontheight(5);
        $drawX=$align==='left'?$x:($align==='right'?$x-$tw:$x-($tw/2));
        $drawY=$valign==='top'?$y:($valign==='middle'?$y-($th/2):($valign==='bottom'?$y-$th:$y-14));
        imagestring($img,5,(int)$drawX,(int)$drawY,$text,$color);
        return 12;
    }
}
function ky_text_width_at($font,$text,$size){
    if(!$font || $text==='') return 0;
    $bb=ky_text_bbox($size,$font,$text); if(!$bb) return 0;
    return $bb['maxX']-$bb['minX'];
}
function ky_fit_text_size($font,$text,$startSize,$maxWidth){
    $size=(float)$startSize; $maxWidth=(float)$maxWidth;
    if(!$font || $text==='' || $maxWidth<=0) return max(6,$size);
    while($size>6 && ky_text_width_at($font,$text,$size)>$maxWidth){ $size-=0.5; }
    return max(6,$size);
}
function ky_draw_smart_couple($img,$isim1,$isim2,$cfg,$font,$color,$stroke=0,$bold=0,$strokeColor=null){
    $isim1=trim((string)$isim1); $isim2=trim((string)$isim2);
    if($isim1==='' && $isim2==='') return null;
    if($isim2==='') return ky_draw($img,$isim1,$cfg,$font,$color,$stroke,$bold,$strokeColor);
    $x=(float)($cfg['x']??218); $y=(float)($cfg['y']??210); $start=(float)($cfg['size']??30); $max=(float)($cfg['max']??260);
    $mode=(string)($cfg['mode']??'auto');
    $ampRatio=max(0.4,min(1.2,(float)($cfg['amp_ratio']??0.72)));
    $lineGap=max(0,min(1,(float)($cfg['line_gap']??0.18)));
    $full=trim($isim1.' & '.$isim2);
    $sFull=ky_fit_text_size($font,$full,$start,$max);
    $w1=ky_text_width_at($font,$isim1,$start); $w2=ky_text_width_at($font,$isim2,$start);
    $ratio=($w1>0 && $w2>0) ? max($w1,$w2)/max(1,min($w1,$w2)) : 1;
    $useStacked = ($mode==='stacked') || ($mode==='auto' && ($sFull < $start*0.82 || $ratio > 1.75));
    if($mode==='inline') $useStacked=false;
    if(!$useStacked){
        $cfg2=$cfg; $cfg2['size']=$sFull; $cfg2['valign']=$cfg2['valign']??'middle';
        return ky_draw($img,$full,$cfg2,$font,$color,$stroke,$bold,$strokeColor);
    }
    // Alt alta: iki isim aynı hesaplanan font boyuyla çizilir, kısa isim büyüyüp bağırmaz.
    $nameSize=min(ky_fit_text_size($font,$isim1,$start,$max), ky_fit_text_size($font,$isim2,$start,$max), $start);
    $ampSize=max(6,$nameSize*$ampRatio);
    $gap=$nameSize*$lineGap;
    $total=$nameSize + $gap + $ampSize + $gap + $nameSize;
    $valign=$cfg['valign']??'middle';
    if($valign==='top') $top=$y;
    elseif($valign==='bottom') $top=$y-$total;
    else $top=$y-($total/2);
    $c1=$top+$nameSize/2;
    $cAmp=$top+$nameSize+$gap+$ampSize/2;
    $c2=$top+$nameSize+$gap+$ampSize+$gap+$nameSize/2;
    $baseCfg=$cfg; $baseCfg['x']=$x; $baseCfg['align']=$cfg['align']??'center'; $baseCfg['valign']='middle'; $baseCfg['max']=$max;
    $c=$baseCfg; $c['y']=$c1; $c['size']=$nameSize; ky_draw($img,$isim1,$c,$font,$color,$stroke,$bold,$strokeColor);
    $c=$baseCfg; $c['y']=$cAmp; $c['size']=$ampSize; ky_draw($img,'&',$c,$font,$color,$stroke,$bold,$strokeColor);
    $c=$baseCfg; $c['y']=$c2; $c['size']=$nameSize; ky_draw($img,$isim2,$c,$font,$color,$stroke,$bold,$strokeColor);
    return $nameSize;
}

function ky_metal($s){ $v=mb_strtolower((string)($s['metal_renk']??''),'UTF-8').' '.mb_strtolower((string)($s['urun_tipi']??''),'UTF-8').' '.mb_strtolower((string)($s['notlar']??''),'UTF-8'); if(strpos($v,'gümüş')!==false||strpos($v,'gumus')!==false||strpos($v,'silver')!==false)return 'silver'; return 'gold'; }
function ky_template_by($pdo,$id,$kod){ if($id){$st=$pdo->prepare('SELECT * FROM etiket_sablonlari WHERE id=? LIMIT 1');$st->execute([(int)$id]);$r=$st->fetch(PDO::FETCH_ASSOC); if($r)return $r;} if($kod){$st=$pdo->prepare('SELECT * FROM etiket_sablonlari WHERE kod=? LIMIT 1');$st->execute([$kod]);$r=$st->fetch(PDO::FETCH_ASSOC); if($r)return $r;} $st=$pdo->query('SELECT * FROM etiket_sablonlari WHERE aktif=1 ORDER BY sira,id LIMIT 1'); return $st->fetch(PDO::FETCH_ASSOC) ?: null; }

$tmpZip=tempnam(sys_get_temp_dir(),'ky_etiket_'); $zip=new ZipArchive();
if($zip->open($tmpZip,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true){ http_response_code(500); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['hata'=>'ZIP dosyası oluşturulamadı.'],JSON_UNESCAPED_UNICODE); exit; }
if ($testMode) {
    $tplRows = [];
    if ($testAllTemplates) {
        $st = $pdo->query('SELECT * FROM etiket_sablonlari WHERE aktif=1 ORDER BY sira,id');
        $tplRows = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    } elseif ($testTemplateId > 0) {
        $st = $pdo->prepare('SELECT * FROM etiket_sablonlari WHERE id=? LIMIT 1');
        $st->execute([$testTemplateId]);
        $one = $st->fetch(PDO::FETCH_ASSOC);
        if ($one) $tplRows = [$one];
    } else {
        $one = ky_template_by($pdo, 0, $fallbackKod);
        if ($one) $tplRows = [$one];
    }
    if (!$tplRows) { http_response_code(400); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['hata'=>'Test için aktif etiket şablonu bulunamadı.'], JSON_UNESCAPED_UNICODE); exit; }
    $sampleNames = [
        ['Cansu','Ahmet','25.05.2026','gold'],
        ['Fatma','Gürkan','08.05.2026','gold'],
        ['Ecren','Efe','24.05.2026','silver'],
        ['Muhammed Ali Kerem','Zeynep Nur','14.07.2026','gold'],
        ['Aslı','Burak','03.09.2026','silver'],
        ['Defne','','11.11.2026','gold'],
        ['Elif Naz','Caner Alp','19.06.2026','silver'],
        ['Merve','Kaan','31.12.2026','gold']
    ];
    if ($onizleme) $sampleNames = [['Elif', 'Mehmet', '14.02.2027', $data['renk']]];
    $ids=[]; $rows=[]; $fakeId=-1;
    foreach($tplRows as $tplTest){
        for($i=0; $i<$testCount; $i++){
            $n = $sampleNames[$i % count($sampleNames)];
            $detay = trim($n[0].($n[1]!=='' ? ' & '.$n[1] : '').' '.$n[2]);
            $rows[] = [
                'id'=>$fakeId,
                'siparis_no'=>'TEST-'.$tplTest['kod'].'-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT),
                'detaylar'=>$detay,
                'etiket_sablon_id'=>$tplTest['id'],
                'metal_renk'=>$n[3]==='silver'?'Gümüş set':'Gold set',
                'urun_tipi'=>$n[3]==='silver'?'Gümüş set':'Gold set',
                'notlar'=>'TEST ÇIKTISI - gerçek sipariş değildir',
                'musteri_adi'=>$n[0]
            ];
            $ids[]=$fakeId; $fakeId--;
        }
    }
    $byId=[]; foreach($rows as $r)$byId[(int)$r['id']]=$r;
} else {
    $placeholders=implode(',',array_fill(0,count($ids),'?')); $stmt=$pdo->prepare("SELECT * FROM siparisler WHERE id IN ($placeholders)"); $stmt->execute($ids); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC); $byId=[]; foreach($rows as $r)$byId[(int)$r['id']]=$r;
}
$templateCache=[]; $created=0; $errors=[]; $cikti=[]; $basarili=[];
foreach($ids as $id){
    if(!isset($byId[$id]))continue; $s=$byId[$id]; $tid=$s['etiket_sablon_id']??null;
    if($sablonZorunlu && !$tid){ $errors[]=($s['siparis_no']??$id).': etiket şablonu yok'.(!empty($s['etiket_kodu'])?' ('.$s['etiket_kodu'].' için şablon eklenmeli)':' (siparişte etiket kodu seçilmemiş)'); continue; } $cacheKey=($tid?:0).':'.$fallbackKod; if(!isset($templateCache[$cacheKey]))$templateCache[$cacheKey]=ky_template_by($pdo,$tid,$fallbackKod); $tpl=$templateCache[$cacheKey];
    if(!$tpl){$errors[]=($s['siparis_no']??$id).': etiket şablonu yok'; continue;} if(!(int)$tpl['aktif']){$errors[]=($s['siparis_no']??$id).': şablon pasif'; continue;}
    $metal=ky_metal($s); $bgRel=$metal==='silver'?($tpl['arka_plan_silver']?:$tpl['arka_plan_gold']):($tpl['arka_plan_gold']?:$tpl['arka_plan_silver']); $bgPath=kyAbs($bgRel);
    if(!$bgRel||!file_exists($bgPath)){ $legacy=__DIR__.'/../uploads/etiket-sablonlari/'.$tpl['kod'].'-'.$metal.'.png'; if(!file_exists($legacy))$legacy=__DIR__.'/../uploads/etiket-sablonlari/'.$tpl['kod'].'.png'; $bgPath=file_exists($legacy)?$legacy:''; }
    if(!$bgPath||!file_exists($bgPath)){ $errors[]=($s['siparis_no']??$id).': '.$tpl['kod'].' arka plan eksik (Etiket Şablonları\'ndan resim yükleyin)'; continue; }
    $p=ky_parse_detay($s['detaylar']??''); $isim1=$p['isim1']; $isim2=$p['isim2']; $tarih=$p['tarih']; if($isim1===''&&!empty($s['musteri_adi']))$isim1=$s['musteri_adi'];
    $bg=@imagecreatefrompng($bgPath); if(!$bg){$errors[]=($s['siparis_no']??$id).': PNG okunamadı'; continue;} $w=(int)($tpl['genislik']?:437); $h=(int)($tpl['yukseklik']?:437);
    // Daha kaliteli çıktı: büyük çiz, sonra gerçek ölçüye küçült. İnce font ve küçük Ana Hat değerleri daha temiz çıkar.
    $renderScale=4; $rw=$w*$renderScale; $rh=$h*$renderScale;
    $img=imagecreatetruecolor($rw,$rh); imagealphablending($img,true); imagesavealpha($img,true); $trans=imagecolorallocatealpha($img,255,255,255,127); imagefill($img,0,0,$trans); imagecopyresampled($img,$bg,0,0,0,0,$rw,$rh,imagesx($bg),imagesy($bg));
    $color=kyHex($img,$metal==='silver'?($tpl['yazi_rengi_silver']??'#111111'):($tpl['yazi_rengi_gold']??'#111111'));
    $ayar=array_replace_recursive(kyDefaults(), json_decode($tpl['ayarlar']?:'null',true)?:[]); $layout=$tpl['layout_mode']??'inline'; $showDate=array_key_exists('show_date',$tpl)?(int)$tpl['show_date']:1; $fontIsim=ky_font($tpl,'isim'); $fontTarih=ky_font($tpl,'tarih'); $isimStroke=(int)($tpl['isim_stroke_width']??0); $tarihStroke=(int)($tpl['tarih_stroke_width']??0); $isimBold=(int)($tpl['isim_font_bold']??$tpl['font_bold']??0); $tarihBold=(int)($tpl['tarih_font_bold']??0); $fullName=trim($isim1.($isim2!==''?' & '.$isim2:''));
    // Tarih basilmayacaksa (sipariste tarih yok / kapali) isim alanlari tarih.bos_dy kadar kayar: isimler bosalan yere ortalanir. Bas harfler yerinde kalir.
    if (($tarih === '' || !$tarihVar || !$showDate) && is_array($ayar['tarih'] ?? null) && (float)($ayar['tarih']['bos_dy'] ?? 0) != 0) {
        $bosDy = (float)$ayar['tarih']['bos_dy'];
        foreach ($ayar as $kk => &$cc) {
            if (!is_array($cc) || !isset($cc['y'])) continue;
            if (preg_match('/tarih|date|initial|bas_harf|harf/', strtolower((string)$kk))) continue;
            $cc['y'] = (float)$cc['y'] + $bosDy;
        }
        unset($cc);
    }
    // Dağınık çıktı olmasın: aktif alan varsa sadece aktifler çizilir. Eski JSON'larda layout'a göre güvenli varsayılan kullanılır.
    $hasExplicitActive=false;
    foreach($ayar as $tmpCfg){ if(is_array($tmpCfg) && array_key_exists('active',$tmpCfg)){ $hasExplicitActive=true; break; } }
    $defaultActiveByMode=['full'=>true,'tarih'=>true];
    if($layout==='stacked' || $layout==='alt_alta') $defaultActiveByMode=['isim1'=>true,'amp'=>true,'isim2'=>true,'tarih'=>true];
    if($layout==='solo' || $isim2==='') $defaultActiveByMode=['solo'=>true,'solo_tarih'=>true];

    $lastNameActualSize = null;
    foreach($ayar as $alanKey=>$cfg){
        if(!is_array($cfg)) continue;
        $k=strtolower((string)$alanKey);
        $active = false;
        if ($hasExplicitActive) {
            $av = $cfg['active'] ?? ($cfg['visible'] ?? 0);
            $active = ($av === true || $av === 1 || $av === '1' || strtolower((string)$av) === 'true' || strtolower((string)$av) === 'on' || strtolower((string)$av) === 'yes');
        } else {
            $active = !empty($defaultActiveByMode[$k]);
        }
        if(!$active) continue;
        $text='';
        $isDate=false;
        if($k==='smart'||$k==='smart_couple'||$k==='akilli'||$k==='akilli_cift'||$k==='cift_grup'||$k==='stack_group'||$k==='group_inline'||$k==='group_stacked'||$k==='group_smart'||$k==='cift_yan_yana'||$k==='cift_alt_alta'){
            $fieldStroke = array_key_exists('stroke', $cfg) ? (float)$cfg['stroke'] : (float)$isimStroke;
            $fieldStroke = max(0, min(6, $fieldStroke));
            $fieldStrokeColor = !empty($cfg['stroke_color']) ? kyHex($img, $cfg['stroke_color']) : $color;
            $scaledCfg = ky_scaled_cfg($cfg, $renderScale);
            $forcedMode = $cfg['mode'] ?? 'auto';
            if ($k === 'group_inline' || $k === 'cift_yan_yana') $forcedMode = 'inline';
            if ($k === 'group_stacked' || $k === 'cift_alt_alta') $forcedMode = 'stacked';
            if ($k === 'group_smart') $forcedMode = 'auto';
            $scaledCfg['mode'] = $forcedMode;
            $scaledCfg['line_gap'] = $cfg['line_gap'] ?? 0.18;
            $scaledCfg['amp_ratio'] = $cfg['amp_ratio'] ?? 0.72;
            $actualScaledSize = ky_draw_smart_couple($img, $isim1, $isim2, $scaledCfg, ky_font_field($tpl,$cfg,'isim'), $color, $fieldStroke*$renderScale, $isimBold, $fieldStrokeColor);
            if($actualScaledSize){ $lastNameActualSize = $actualScaledSize / $renderScale; }
            continue;
        }
        if($k==='full'||$k==='cift'||$k==='cift_isim'){ $text=$fullName; }
        elseif($k==='isim1'||$k==='ad1'){ $text=$isim1; }
        elseif($k==='isim2'||$k==='ad2'){ $text=$isim2; }
        elseif($k==='amp'||$k==='sembol'||$k==='symbol'){ $text=$cfg['text']??$cfg['value']??'&'; }
        elseif($k==='initial1'||$k==='bas_harf1'||$k==='harf1'){ $text=ky_initial($isim1); }
        elseif($k==='initial2'||$k==='bas_harf2'||$k==='harf2'){ $text=ky_initial($isim2); }
        elseif($k==='initials'||$k==='bas_harfler'||$k==='harfler'){ $sep=$cfg['text']??$cfg['value']??' | '; $text=trim(ky_initial($isim1).$sep.ky_initial($isim2)); }
        elseif($k==='tarih'||$k==='date'){ $text=$tarih; $isDate=true; }
        elseif($k==='solo'||$k==='tek_isim'||$k==='tekisim'){ $text=$isim1; }
        elseif($k==='solo_tarih'||$k==='tek_isim_tarih'||$k==='tekisim_tarih'){ $text=$tarih; $isDate=true; }
        else { $text=$cfg['text']??$cfg['value']??''; }
        if($isDate && (!$tarihVar||!$showDate)) continue;
        if($text==='') continue;
        // Tarih boyutu isme bağlı otomatik oranla küçülsün.
        // Uzun isim max genişliğe sığmak için küçülürse tarih de aynı oranda küçülür.
        if($isDate && !empty($cfg['date_auto_ratio']) && $lastNameActualSize){
            $ratio = isset($cfg['date_ratio']) ? (float)$cfg['date_ratio'] : 0.65;
            $ratio = max(0.25, min(1.00, $ratio));
            $cfg['size'] = max(6, $lastNameActualSize * $ratio);
        }
        $fieldStroke = array_key_exists('stroke', $cfg) ? (float)$cfg['stroke'] : (float)($isDate ? $tarihStroke : $isimStroke);
        $fieldStroke = max(0, min(6, $fieldStroke));
        $fieldStrokeColor = !empty($cfg['stroke_color']) ? kyHex($img, $cfg['stroke_color']) : $color;
        $scaledCfg=ky_scaled_cfg($cfg,$renderScale);
        $actualScaledSize = ky_draw($img,$text,$scaledCfg,ky_font_field($tpl,$cfg,$isDate?'tarih':'isim'),$color,$fieldStroke*$renderScale,$isDate?$tarihBold:$isimBold,$fieldStrokeColor);
        if(!$isDate && $actualScaledSize){ $lastNameActualSize = $actualScaledSize / $renderScale; }
    }
    $out=imagecreatetruecolor($w,$h); imagealphablending($out,true); imagesavealpha($out,true); $trans2=imagecolorallocatealpha($out,255,255,255,127); imagefill($out,0,0,$trans2); imagecopyresampled($out,$img,0,0,0,0,$w,$h,$rw,$rh);
    ob_start(); imagepng($out,null,6); $png=ob_get_clean(); $basarili[]=$id;
    $dosyaAd=ky_filename(($s['siparis_no']??('siparis-'.$id)).'-'.trim(($isim1?:'siparis').($isim2?'-'.$isim2:'')));
    if($bicim!=='zip'){ ob_start(); $jw=imagecreatetruecolor($w,$h); imagefill($jw,0,0,imagecolorallocate($jw,255,255,255)); imagecopy($jw,$out,0,0,0,0,$w,$h); imagejpeg($jw,null,92); imagedestroy($jw); $cikti[]=['id'=>$id,'jpg'=>ob_get_clean(),'png'=>$bicim==='png'?$png:'','ad'=>$dosyaAd,'w'=>$w,'h'=>$h,'sayfa'=>max(1,min(20,(int)($s['etiket_sayfa']??1)))]; } $base=trim(($isim1?:'siparis').($isim2?'-'.$isim2:'')); $zip->addFromString(ky_filename(($s['siparis_no']??('siparis-'.$id)).'-'.$base).'.png',$png); $created++; imagedestroy($out); imagedestroy($img); imagedestroy($bg);
}
if($bicim!=='zip'){
    $zip->close(); @unlink($tmpZip);
    if(!$cikti){ http_response_code(422); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['hata'=>'Etiket oluşturulamadı.','hatalar'=>$errors],JSON_UNESCAPED_UNICODE); exit; }
    if($isaretle && $basarili){ require_once __DIR__.'/../../../app/ana_veri.php'; ky_etiket_isaretle($basarili, true, (string)($_SESSION['kadi'] ?? '')); }
    header('Cache-Control: no-store');
    if($errors) header('X-Etiket-Hata: '.rawurlencode(implode(' | ',$errors)));
    header('X-Etiket-Adet: '.count($basarili));
    require_once __DIR__.'/etiket_pdf.inc.php';
    if($bicim==='png'){
        $tabaka=ky_etiket_tabaka($pdo);
        if($onizleme){ if($onizCache){ @mkdir(dirname($onizCache),0775,true); @file_put_contents($onizCache,$cikti[0]['png'],LOCK_EX); } header('Content-Type: image/png'); echo $cikti[0]['png']; exit; } // sablon onizlemesi: ham PNG
        // tek tek: siparis basina etiket olcusunde PNG (37 mm dpi'li); tabaka: siparis basina bir tabaka PNG'si (300 dpi, PDF ile ayni yerlesim)
        $dosyalar=[];
        foreach($cikti as $c){
            if($duzen==='tek') $dosyalar[$c['ad'].'.png']=ky_etiket_tek_png($c,$tabaka);
            else $dosyalar[$c['ad'].'-tabaka'.($c['sayfa']>1?'-'.$c['sayfa'].'-adet-bas':'').'.png']=ky_etiket_tabaka_png($c,$tabaka);
        }
        if(count($dosyalar)===1){ $ad=array_key_first($dosyalar); header('Content-Type: image/png'); header('Content-Disposition: attachment; filename="'.$ad.'"'); echo $dosyalar[$ad]; exit; }
        $tz=tempnam(sys_get_temp_dir(),'ky_etpng_'); $z=new ZipArchive(); $z->open($tz,ZipArchive::CREATE|ZipArchive::OVERWRITE);
        foreach($dosyalar as $ad=>$b) $z->addFromString($ad,$b);
        if($errors) $z->addFromString('_cikmayanlar.txt',implode("\n",$errors));
        $z->close(); header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="etiketler-png-'.date('Ymd-Hi').'.zip"'); header('Content-Length: '.filesize($tz)); readfile($tz); @unlink($tz); exit;
    }
    $pdf=ky_etiket_pdf($cikti, ky_etiket_tabaka($pdo), $duzen);
    header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="etiketler-'.date('Ymd-Hi').'.pdf"'); header('Content-Length: '.strlen($pdf)); echo $pdf; exit;
}
if($errors)$zip->addFromString('_etiket_hatalari.txt',implode("\n",$errors)); if($created===0)$zip->addFromString('HATA.txt','Etiket oluşturulamadı. Şablon arka planı, aktiflik ve sipariş etiket şablonu alanlarını kontrol edin.');
$zip->close(); $downloadName = $testMode ? ($testAllTemplates ? 'etiket_test_tum_sablonlar.zip' : 'etiket_test_sablon.zip') : 'etiketler.zip'; header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="'.$downloadName.'"'); header('Content-Length: '.filesize($tmpZip)); header('Cache-Control: no-store, no-cache, must-revalidate'); readfile($tmpZip); @unlink($tmpZip); exit;
