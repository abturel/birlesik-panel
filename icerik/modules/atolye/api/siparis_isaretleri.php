<?php
require_once '../config.php';
require_once __DIR__ . '/../../../app/folyo.php';
girisKontrol();

$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];
$kadi = $_SESSION['kadi'] ?? 'sistem';

function isaretTablosuHazirla($pdo){
    $pdo->exec("CREATE TABLE IF NOT EXISTS siparis_isaretleri (
        id INT NOT NULL AUTO_INCREMENT,
        siparis_id INT NOT NULL,
        anahtar VARCHAR(120) NOT NULL,
        deger TEXT NULL,
        olusturan VARCHAR(100) NULL,
        olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        guncelleme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_sip_anahtar (siparis_id, anahtar),
        KEY idx_siparis_id (siparis_id),
        KEY idx_anahtar (anahtar)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
}
function temizAnahtar($a){
    $a = trim((string)$a);
    if($a === '') return '';
    return preg_replace('/[^a-zA-Z0-9_:\-\.]/', '', $a);
}
function boolDeger($v){
    if(is_bool($v)) return $v ? '1' : '0';
    $s = strtolower(trim((string)$v));
    return in_array($s, ['1','true','evet','yes','on'], true) ? '1' : '0';
}
function bildirimYaz($pdo, $tip, $mesaj, $sipId){
    try{
        $st = $pdo->prepare("SELECT siparis_no FROM siparisler WHERE id=? LIMIT 1");
        $st->execute([(int)$sipId]);
        $sipNo = $st->fetchColumn() ?: '';
        $pdo->prepare("INSERT INTO bildirimler (tip,mesaj,siparis_id,siparis_no,olusturan) VALUES (?,?,?,?,?)")
            ->execute([$tip, $mesaj, (int)$sipId, $sipNo, $_SESSION['kadi'] ?? 'sistem']);
    }catch(Exception $e){}
}

try { isaretTablosuHazirla($pdo); } catch(Exception $e) { jsonCevap(['hata'=>'İşaret tablosu hazırlanamadı: '.$e->getMessage()], 500); }

if($m === 'GET'){
    $idsRaw = $_GET['ids'] ?? '';
    $ids = array_values(array_filter(array_map('intval', preg_split('/[,\s]+/', $idsRaw))));
    $params = [];
    $where = '1=1';
    if(count($ids)){
        $in = implode(',', array_fill(0, count($ids), '?'));
        $where = "siparis_id IN ($in)";
        $params = $ids;
    }
    $st = $pdo->prepare("SELECT siparis_id, anahtar, deger FROM siparis_isaretleri WHERE $where");
    $st->execute($params);
    $out = ['folyo'=>[], 'gecikme'=>[], 'kesim'=>[], 'ham'=>[]];
    while($r = $st->fetch(PDO::FETCH_ASSOC)){
        $sid = (string)$r['siparis_id'];
        $key = (string)$r['anahtar'];
        $val = (string)$r['deger'];
        $out['ham'][$sid][$key] = $val;
        if($key === 'folyo_basildi'){
            if($val === '1') $out['folyo'][$sid] = 1;
        } elseif($key === 'gecikme_gun'){
            $n = (int)$val;
            if($n > 0) $out['gecikme'][$sid] = $n;
        } elseif(strpos($key, 'kesim:') === 0){
            if($val === '1') $out['kesim'][$sid][substr($key, 6)] = 1;
        }
    }
    jsonCevap($out);
}

if($m === 'POST'){
    $items = [];
    if(isset($i['items']) && is_array($i['items'])) $items = $i['items'];
    else $items = [$i];

    $kayit = 0;
    foreach($items as $it){
        $sipId = (int)($it['siparis_id'] ?? $it['siparisId'] ?? 0);
        $anahtar = temizAnahtar($it['anahtar'] ?? $it['key'] ?? '');
        if($sipId <= 0 || $anahtar === '') continue;

        $deger = $it['deger'] ?? $it['value'] ?? '1';
        if($anahtar === 'folyo_basildi' || strpos($anahtar, 'kesim:') === 0){
            $deger = boolDeger($deger);
        } elseif($anahtar === 'gecikme_gun'){
            $deger = max(1, (int)$deger);
        } else {
            $deger = (string)$deger;
        }

        if(($anahtar === 'folyo_basildi' || strpos($anahtar, 'kesim:') === 0) && $deger === '0'){
            $st = $pdo->prepare("DELETE FROM siparis_isaretleri WHERE siparis_id=? AND anahtar=?");
            $st->execute([$sipId, $anahtar]);
        } else {
            $st = $pdo->prepare("INSERT INTO siparis_isaretleri (siparis_id, anahtar, deger, olusturan)
                VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE deger=VALUES(deger), olusturan=VALUES(olusturan), guncelleme=CURRENT_TIMESTAMP");
            $st->execute([$sipId, $anahtar, (string)$deger, $kadi]);
        }
        $kayit++;

        if($anahtar === 'folyo_basildi'){ // folyo kaydi birlesik: kesim kuyrugundaki isler de kesildi / geri
            try { folyo_elle_isaret($pdo, $sipId, $deger === '1'); } catch(Throwable $e) { error_log('folyo_elle_isaret: '.$e->getMessage()); }
        }
        if($anahtar === 'folyo_basildi') bildirimYaz($pdo, 'uretim', 'Folyo durumu güncellendi'.($deger==='1'?' ✓':' ↩'), $sipId);
        elseif(strpos($anahtar, 'kesim:') === 0) bildirimYaz($pdo, 'uretim', 'Kesim tiki güncellendi: '.substr($anahtar,6).($deger==='1'?' ✓':' ↩'), $sipId);
        elseif($anahtar === 'gecikme_gun') bildirimYaz($pdo, 'uyari', 'Gecikme günü '.$deger.' gün yapıldı', $sipId);
    }
    jsonCevap(['basarili'=>true, 'kayit'=>$kayit]);
}

if($m === 'DELETE'){
    $sipId = (int)($_GET['siparis_id'] ?? 0);
    $anahtar = temizAnahtar($_GET['anahtar'] ?? '');
    if($sipId <= 0) jsonCevap(['hata'=>'siparis_id gerekli'],400);
    if($anahtar){
        $st=$pdo->prepare("DELETE FROM siparis_isaretleri WHERE siparis_id=? AND anahtar=?");
        $st->execute([$sipId,$anahtar]);
    }else{
        $st=$pdo->prepare("DELETE FROM siparis_isaretleri WHERE siparis_id=?");
        $st->execute([$sipId]);
    }
    jsonCevap(['basarili'=>true]);
}

jsonCevap(['hata'=>'Desteklenmeyen metod'],405);
