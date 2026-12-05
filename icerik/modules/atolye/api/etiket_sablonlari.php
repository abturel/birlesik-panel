<?php
require_once '../config.php';
require_once __DIR__ . '/../../../app/etiket_sablon.php';
girisKontrol();

$method = $_SERVER['REQUEST_METHOD'];
$rol = $_SESSION['rol'] ?? '';
if ($rol !== 'admin' && !yetkiVar('sablon_yonet')) {
    jsonCevap(['hata' => 'Yetki yok'], 403);
}

function kyEtiketKolonEkle($pdo, $col, $sql) { try { $pdo->exec("ALTER TABLE etiket_sablonlari ADD COLUMN $col $sql"); } catch(Exception $e) {} }
function kyEtiketKurulum($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS etiket_sablonlari (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kod VARCHAR(60) NOT NULL UNIQUE,
            ad VARCHAR(120) NOT NULL,
            aciklama TEXT NULL,
            aktif TINYINT(1) NOT NULL DEFAULT 1,
            genislik INT NOT NULL DEFAULT 437,
            yukseklik INT NOT NULL DEFAULT 437,
            arka_plan_gold VARCHAR(255) NULL,
            arka_plan_silver VARCHAR(255) NULL,
            font_dosya VARCHAR(255) NULL,
            font_bold TINYINT(1) NOT NULL DEFAULT 0,
            yazi_rengi_gold VARCHAR(20) NOT NULL DEFAULT '#111111',
            yazi_rengi_silver VARCHAR(20) NOT NULL DEFAULT '#111111',
            ayarlar JSON NULL,
            sira INT NOT NULL DEFAULT 99,
            olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            guncelleme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
    } catch(Exception $e) {}
    kyEtiketKolonEkle($pdo, 'layout_mode', "VARCHAR(20) NOT NULL DEFAULT 'inline'");
    kyEtiketKolonEkle($pdo, 'show_date', "TINYINT(1) NOT NULL DEFAULT 1");
    kyEtiketKolonEkle($pdo, 'isim_font_dosya', "VARCHAR(255) NULL");
    kyEtiketKolonEkle($pdo, 'tarih_font_dosya', "VARCHAR(255) NULL");
    kyEtiketKolonEkle($pdo, 'isim_font_bold', "TINYINT(1) NOT NULL DEFAULT 0");
    kyEtiketKolonEkle($pdo, 'tarih_font_bold', "TINYINT(1) NOT NULL DEFAULT 0");
    kyEtiketKolonEkle($pdo, 'isim_stroke_width', "INT NOT NULL DEFAULT 0");
    kyEtiketKolonEkle($pdo, 'tarih_stroke_width', "INT NOT NULL DEFAULT 0");
    try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN etiket_sablon_id INT NULL DEFAULT NULL"); } catch(Exception $e) {}
    try { $pdo->exec("INSERT IGNORE INTO etiket_sablonlari (kod, ad, aktif, genislik, yukseklik, layout_mode, show_date, ayarlar, sira) VALUES ('KY-01', 'KY-01 Varsayılan', 1, 437, 437, 'inline', 1, JSON_OBJECT('full', JSON_OBJECT('x',218,'y',210,'size',30,'max',300,'align','center'), 'isim1', JSON_OBJECT('x',218,'y',174,'size',29,'max',270,'align','center'), 'amp', JSON_OBJECT('x',218,'y',215,'size',24,'max',120,'align','center'), 'isim2', JSON_OBJECT('x',218,'y',256,'size',29,'max',270,'align','center'), 'tarih', JSON_OBJECT('x',218,'y',294,'size',17,'max',220,'align','center')), 1)"); } catch(Exception $e) {}
}
kyEtiketKurulum($pdo);

function kyUploadDir($sub='') {
    $base = realpath(__DIR__ . '/..') . '/uploads/etiket-sablonlari';
    if (!is_dir($base)) @mkdir($base, 0775, true);
    if ($sub) { $p = $base . '/' . trim($sub, '/'); if (!is_dir($p)) @mkdir($p, 0775, true); return $p; }
    return $base;
}
function kySafeFile($name) { $name = basename((string)$name); $name = preg_replace('/[^A-Za-z0-9_.-]+/', '-', $name); return trim($name, '.-') ?: ('file-' . time()); }
function kySaveUpload($field, $dir, $allowed) {
    if (empty($_FILES[$field]) || !is_uploaded_file($_FILES[$field]['tmp_name'])) return null;
    $orig = $_FILES[$field]['name'] ?? ''; $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) jsonCevap(['hata' => $field . ' dosya türü geçersiz'], 400);
    $fn = date('YmdHis') . '-' . substr(md5($orig . microtime(true)), 0, 6) . '-' . kySafeFile($orig);
    $target = kyUploadDir($dir) . '/' . $fn;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $target)) jsonCevap(['hata' => $field . ' yüklenemedi'], 500);
    return 'uploads/etiket-sablonlari/' . trim($dir, '/') . '/' . $fn;
}
function kyDefaults() {
    return [
        'full' => ['x'=>218,'y'=>210,'size'=>30,'max'=>300,'align'=>'center','stroke'=>0,'stroke_color'=>'','font'=>''],
        'isim1' => ['x'=>218,'y'=>174,'size'=>29,'max'=>270,'align'=>'center','stroke'=>0,'stroke_color'=>'','font'=>''],
        'amp' => ['x'=>218,'y'=>215,'size'=>24,'max'=>120,'align'=>'center','stroke'=>0,'stroke_color'=>'','font'=>''],
        'isim2' => ['x'=>218,'y'=>256,'size'=>29,'max'=>270,'align'=>'center','stroke'=>0,'stroke_color'=>'','font'=>''],
        'tarih' => ['x'=>218,'y'=>294,'size'=>17,'max'=>220,'align'=>'center','stroke'=>0,'stroke_color'=>'','font'=>''],
        'solo' => ['x'=>218,'y'=>210,'size'=>30,'max'=>285,'align'=>'center','stroke'=>0,'stroke_color'=>'','font'=>''],
        'solo_tarih' => ['x'=>218,'y'=>250,'size'=>17,'max'=>220,'align'=>'center','stroke'=>0,'stroke_color'=>'','font'=>'']
    ];
}
function kyReq() { $ct = $_SERVER['CONTENT_TYPE'] ?? ''; if (stripos($ct, 'application/json') !== false) { $j = json_decode(file_get_contents('php://input'), true); return is_array($j) ? $j : []; } return $_POST; }
function kyCleanLayout($v) { return in_array($v, ['inline','stacked'], true) ? $v : 'inline'; }

if ($method === 'GET') {
    if (isset($_GET['fonts'])) {
        $fonts = [];
        foreach ([__DIR__.'/../uretim/fonts', __DIR__.'/../fonts', __DIR__.'/../assets/fonts', __DIR__.'/../uploads/etiket-sablonlari/fonts'] as $dir) {
            if (!is_dir($dir)) continue;
            foreach (glob($dir.'/*.{ttf,otf,TTF,OTF}', GLOB_BRACE) ?: [] as $f) {
                $rel = ltrim(str_replace(realpath(__DIR__.'/..'), '', realpath($f)), '/');
                $fonts[] = ['path'=>$rel, 'ad'=>basename($f)];
            }
        }
        // Eski Etiket Sistemi fontlari (OFL; dosya adlari karisik, adlari fonts.css'ten)
        $css = @file_get_contents(__DIR__ . '/../../etiket/fonts/fonts.css') ?: '';
        if (preg_match_all('/@font-face\s*\{(.*?)\}/s', $css, $bl)) foreach ($bl[1] as $b) {
            if (!preg_match("/font-family:\s*'?([^;']+)/", $b, $fa) || !preg_match('/url\(([^)]+)\)/', $b, $u)) continue;
            $w = preg_match('/font-weight:\s*(\d+)/', $b, $wm) ? $wm[1] : '400'; $dosya = basename(trim($u[1], "'\" "));
            if (is_file(__DIR__ . '/../../etiket/fonts/' . $dosya)) $fonts[] = ['path' => '../etiket/fonts/' . $dosya, 'ad' => trim($fa[1]) . ' ' . $w];
        }
        jsonCevap($fonts);
    }
    if (isset($_GET['klasor'])) jsonCevap(ky_etiket_klasor_tara($pdo, false)); // tasarim/etiket-sablonlari: yalniz rapor
    if (isset($_GET['eksik'])) {
        // ikas'tan gelen etiket kodu (ET-NN) olup sablonu olmayan acik siparisler: kod -> adet
        $esl = [];
        foreach ($pdo->query('SELECT id, kod FROM etiket_sablonlari WHERE aktif = 1') as $t) if (preg_match('/(\d{1,3})\s*$/', (string)$t['kod'], $m)) $esl[(int)$m[1]] = true;
        $out = [];
        foreach ($pdo->query("SELECT s.etiket_kodu, COUNT(*) n FROM siparisler s
            WHERE s.etiket_kodu IS NOT NULL AND s.etiket_sablon_id IS NULL GROUP BY s.etiket_kodu ORDER BY s.etiket_kodu") as $r)
            if (preg_match('/(\d{1,3})$/', (string)$r['etiket_kodu'], $m) && empty($esl[(int)$m[1]])) $out[] = ['kod' => $r['etiket_kodu'], 'sablon' => sprintf('KY-%02d', (int)$m[1]), 'siparis' => (int)$r['n'], 'sebep' => 'sablon'];
        // sablonu var ama arka plani yok: etiket cikmaz (hata vermez, uyari)
        foreach ($pdo->query("SELECT t.kod, t.arka_plan_gold g, t.arka_plan_silver sv, COUNT(*) n FROM siparisler s JOIN etiket_sablonlari t ON t.id = s.etiket_sablon_id
            GROUP BY t.id, t.kod, t.arka_plan_gold, t.arka_plan_silver ORDER BY t.kod") as $r)
            if (!ky_etiket_bg_mutlak($r['g']) && !ky_etiket_bg_mutlak($r['sv'])) $out[] = ['kod' => 'ET-' . substr((string)$r['kod'], 3), 'sablon' => $r['kod'], 'siparis' => (int)$r['n'], 'sebep' => 'arka_plan'];
        jsonCevap($out);
    }
    $st = $pdo->query("SELECT * FROM etiket_sablonlari ORDER BY aktif DESC, sira ASC, id ASC");
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    $kok = realpath(__DIR__ . '/..');
    foreach ($rows as &$r) {
        // Tamamlanma durumu (yalniz gosterim): konum ozel ayarli mi, gumus arka plan ayri mi, dosyalar var mi
        $konum = ky_etiket_konum_durumu($r['ayarlar'], (int)$r['genislik']);
        if ($konum === 'varsayilan' && (int)$r['genislik'] === 437) $konum = 'otomatik'; // 437: varsayilan zaten bu tuval icin
        $dosya = static fn($f) => $f !== null && $f !== '' && is_file($kok . '/' . ltrim($f, '/')) ? $kok . '/' . ltrim($f, '/') : null;
        $g = $dosya($r['arka_plan_gold']); $sv = $dosya($r['arka_plan_silver']);
        $r['durum'] = ['konum' => $konum, 'konum_ayarli' => $konum === 'ozel', 'gold_var' => (bool)$g, 'gumus_var' => (bool)$sv,
            'arka_plan_eksik' => !$g && !$sv, 'gumus_ayri' => $g && $sv && md5_file($g) !== md5_file($sv)];
        $ayar = json_decode($r['ayarlar'] ?: 'null', true);
        $r['ayarlar'] = is_array($ayar) ? array_replace_recursive(kyDefaults(), $ayar) : kyDefaults();
        if (empty($r['isim_font_dosya']) && !empty($r['font_dosya'])) $r['isim_font_dosya'] = $r['font_dosya'];
        if (empty($r['layout_mode'])) $r['layout_mode'] = 'inline';
        if (!isset($r['show_date'])) $r['show_date'] = 1;
    }
    jsonCevap($rows);
}

if ($method === 'POST' && (kyReq()['eylem'] ?? '') === 'klasorden_al') {
    ky_origin_guard();
    $deg = kyReq()['degistir'] ?? [];
    $deg = is_array($deg) ? array_values(array_map(static fn($v) => basename((string)$v), $deg)) : [];
    jsonCevap(ky_etiket_klasor_tara($pdo, true, $deg));
}

if ($method === 'POST' || $method === 'PUT') {
    $in = kyReq();
    // Arka plan resmi denetimi (PNG, kare, en az 437 px): hatali resim kaydedilmez
    foreach (['arka_plan_gold_file' => 'Altın', 'arka_plan_silver_file' => 'Gümüş'] as $alan => $etk)
        if (!empty($_FILES[$alan]['tmp_name']) && is_uploaded_file($_FILES[$alan]['tmp_name'])) {
            $d = ky_etiket_png_denetle($_FILES[$alan]['tmp_name']);
            if (!$d['ok']) jsonCevap(['hata' => "$etk arka plan: " . $d['hata']], 400);
            $bgOlcu = $bgOlcu ?? $d['w'];
        }
    if (($nk = ky_etiket_kod((string)($in['kod'] ?? ''))) !== null) $in['kod'] = $nk; // ky17 -> KY-17
    if (trim((string)($in['ad'] ?? '')) === '') $in['ad'] = $in['kod'] ?? ''; // ad zorunlu degil: kodu kullan
    if (empty($in['id']) && isset($bgOlcu) && (int)($in['genislik'] ?? 0) <= 0) { // yeni sablon: tuval resimden
        $in['genislik'] = $in['yukseklik'] = ky_etiket_tuval($bgOlcu);
        $ay = is_string($in['ayarlar'] ?? null) ? $in['ayarlar'] : json_encode($in['ayarlar'] ?? null);
        if (ky_etiket_konum_durumu($ay, 437) !== 'ozel') $in['ayarlar'] = json_encode(ky_etiket_olcekli((int)$in['genislik']));
    }
    if (empty($in['id']) && (int)($in['genislik'] ?? 0) <= 0) $in['genislik'] = $in['yukseklik'] = 437;
    $id = (int)($in['id'] ?? 0);
    $kod = trim($in['kod'] ?? ''); $ad = trim($in['ad'] ?? '');
    if (!$kod || !$ad) jsonCevap(['hata' => 'Kod ve ad zorunlu'], 400);
    $kod = preg_replace('/[^A-Za-z0-9_-]/', '', $kod);
    $ayarlar = $in['ayarlar'] ?? kyDefaults(); if (is_string($ayarlar)) $ayarlar = json_decode($ayarlar, true); if (!is_array($ayarlar)) $ayarlar = kyDefaults();
    $ayarlar = array_replace_recursive(kyDefaults(), $ayarlar);
    $gold = kySaveUpload('arka_plan_gold_file', 'backgrounds', ['png']);
    $silver = kySaveUpload('arka_plan_silver_file', 'backgrounds', ['png']);
    $fontUpload = kySaveUpload('font_file', 'fonts', ['ttf','otf']);
    $layout = kyCleanLayout($in['layout_mode'] ?? $in['layout_modu'] ?? 'inline');
    $showDate = (int)($in['show_date'] ?? $in['tarih_aktif'] ?? 1);
    $isimFont = $fontUpload ?: ($in['isim_font_dosya'] ?? $in['font_dosya'] ?? null);
    $tarihFont = $in['tarih_font_dosya'] ?? null;

    if ($method === 'POST' && !$id) {
        $pdo->prepare("INSERT INTO etiket_sablonlari
            (kod,ad,aciklama,aktif,genislik,yukseklik,arka_plan_gold,arka_plan_silver,font_dosya,font_bold,yazi_rengi_gold,yazi_rengi_silver,ayarlar,sira,layout_mode,show_date,isim_font_dosya,tarih_font_dosya,isim_font_bold,tarih_font_bold,isim_stroke_width,tarih_stroke_width)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$kod,$ad,$in['aciklama']??'',(int)($in['aktif']??1),(int)($in['genislik']??437),(int)($in['yukseklik']??437),$gold?:($in['arka_plan_gold']??null),$silver?:($in['arka_plan_silver']??null),$isimFont,(int)($in['isim_font_bold']??$in['font_bold']??0),$in['yazi_rengi_gold']??'#111111',$in['yazi_rengi_silver']??'#111111',json_encode($ayarlar,JSON_UNESCAPED_UNICODE),(int)($in['sira']??99),$layout,$showDate,$isimFont,$tarihFont,(int)($in['isim_font_bold']??$in['font_bold']??0),(int)($in['tarih_font_bold']??0),(int)($in['isim_stroke_width']??0),(int)($in['tarih_stroke_width']??0)]);
        $yid = (int)$pdo->lastInsertId();
        $bag = ky_etiket_kod($kod) !== null ? ky_etiket_siparis_bagla($pdo, $yid, $kod) : 0; // bekleyen ET-NN siparisleri
        jsonCevap(['basarili'=>true, 'id'=>$yid, 'siparis_baglandi'=>$bag]);
    }
    if (!$id) jsonCevap(['hata' => 'ID eksik'], 400);
    $cur = $pdo->prepare("SELECT * FROM etiket_sablonlari WHERE id=?"); $cur->execute([$id]); $old = $cur->fetch(PDO::FETCH_ASSOC); if (!$old) jsonCevap(['hata'=>'Şablon bulunamadı'],404);
    $pdo->prepare("UPDATE etiket_sablonlari SET kod=?,ad=?,aciklama=?,aktif=?,genislik=?,yukseklik=?,arka_plan_gold=?,arka_plan_silver=?,font_dosya=?,font_bold=?,yazi_rengi_gold=?,yazi_rengi_silver=?,ayarlar=?,sira=?,layout_mode=?,show_date=?,isim_font_dosya=?,tarih_font_dosya=?,isim_font_bold=?,tarih_font_bold=?,isim_stroke_width=?,tarih_stroke_width=? WHERE id=?")
        ->execute([$kod,$ad,$in['aciklama']??'',(int)($in['aktif']??1),(int)($in['genislik']??437),(int)($in['yukseklik']??437),$gold?:($in['arka_plan_gold']??$old['arka_plan_gold']),$silver?:($in['arka_plan_silver']??$old['arka_plan_silver']),$isimFont?:($old['font_dosya']??null),(int)($in['isim_font_bold']??$in['font_bold']??0),$in['yazi_rengi_gold']??'#111111',$in['yazi_rengi_silver']??'#111111',json_encode($ayarlar,JSON_UNESCAPED_UNICODE),(int)($in['sira']??99),$layout,$showDate,$isimFont?:($old['isim_font_dosya']??$old['font_dosya']??null),$tarihFont?:($old['tarih_font_dosya']??null),(int)($in['isim_font_bold']??$in['font_bold']??0),(int)($in['tarih_font_bold']??0),(int)($in['isim_stroke_width']??0),(int)($in['tarih_stroke_width']??0),$id]);
    jsonCevap(['basarili'=>true]);
}

if ($method === 'DELETE') { $id=(int)($_GET['id']??0); if(!$id) jsonCevap(['hata'=>'ID eksik'],400); $pdo->prepare("DELETE FROM etiket_sablonlari WHERE id=?")->execute([$id]); jsonCevap(['basarili'=>true]); }
jsonCevap(['hata'=>'Geçersiz istek'],405);
