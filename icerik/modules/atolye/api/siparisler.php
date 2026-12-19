<?php
require_once '../config.php';
require_once __DIR__ . '/../../../app/siparis_kural.php'; // etkinlik tarihi ayristirma (tek kaynak)
require_once __DIR__ . '/../../../app/urun_secim.php';   // elle sipariste ikas urunu: parca, folyo, kategori urunden
girisKontrol();
$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];
$uid = $_SESSION['uid'];
$kadi = $_SESSION['kadi'];
$rol = $_SESSION['rol'];


/* Isim/detay standardi (ky_ad_title_case, ky_cift_isim_standardize, ky_detay_standardize...) artik app/siparis_kural.php'de (ikas aktarimi da kullanir). */

function whatsappKolonlariHazirla($pdo) {
    try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN alici_adi VARCHAR(255) NULL DEFAULT NULL"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN telefon VARCHAR(50) NULL DEFAULT NULL"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN adres TEXT NULL"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN whatsapp_raw TEXT NULL"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN web_siparis_no VARCHAR(100) NULL DEFAULT NULL"); } catch(Exception $e) {}
}
whatsappKolonlariHazirla($pdo);

function kargoAkisKolonuHazirla($pdo) {
    try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN kargo_akis VARCHAR(30) NULL DEFAULT NULL"); } catch(Exception $e) {}
}
kargoAkisKolonuHazirla($pdo);
function etiketSablonKolonuHazirla($pdo) { try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN etiket_sablon_id INT NULL DEFAULT NULL"); } catch(Exception $e) {} }
etiketSablonKolonuHazirla($pdo);



function durumIdTamBul($pdo, $adlar) {
    foreach ($adlar as $ad) {
        $st = $pdo->prepare("SELECT id FROM durumlar WHERE aktif=1 AND LOWER(TRIM(ad)) = LOWER(TRIM(?)) ORDER BY id LIMIT 1");
        $st->execute([$ad]);
        $id = $st->fetchColumn();
        if ($id) return (int)$id;
    }
    return null;
}

function durumIdBul($pdo, $arananlar, $fallback = null) {
    foreach ($arananlar as $aranan) {
        $st = $pdo->prepare("SELECT id FROM durumlar WHERE aktif=1 AND (ad LIKE ? OR ad LIKE ?) ORDER BY sira, id LIMIT 1");
        $st->execute(['%' . $aranan . '%', '%' . str_replace('ı', 'i', $aranan) . '%']);
        $id = $st->fetchColumn();
        if ($id) return (int)$id;
    }
    return $fallback;
}

function durumIdGecerliMi($pdo, $id) {
    if (!$id) return false;
    $st = $pdo->prepare("SELECT id FROM durumlar WHERE aktif=1 AND id=? LIMIT 1");
    $st->execute([(int)$id]);
    return (bool)$st->fetchColumn();
}

function durumHazirMi($ad) {
    $ad = mb_strtolower((string)$ad, 'UTF-8');
    return (
        mb_strpos($ad, 'hazır', 0, 'UTF-8') !== false ||
        mb_strpos($ad, 'hazir', 0, 'UTF-8') !== false
    );
}

function durumAdiTamHazirMi($ad) {
    $ad = mb_strtolower(trim((string)$ad), 'UTF-8');
    return ($ad === 'hazır' || $ad === 'hazir');
}



function gonderilenSiraKolonuHazirla($pdo) {
    try {
        $pdo->exec("ALTER TABLE gonderilenler ADD COLUMN original_siparis_id INT NULL DEFAULT NULL");
    } catch (Exception $ign) {
        // Kolon zaten varsa hata önemsenmez.
    }
}


function sablonAsamalariTamamMi($pdo, $urunTipi, $adimlar, $gelenAsamalar = null) {
    $asamaIdleri = [];

    // En sağlam kaynak: personel ekranından gelen gerçek aşama ID listesi.
    if (is_array($gelenAsamalar) && count($gelenAsamalar) > 0) {
        foreach ($gelenAsamalar as $sid) {
            if (is_array($sid)) {
                $sid = $sid['id'] ?? ($sid['key'] ?? ($sid['label'] ?? null));
            }
            if ($sid !== null && $sid !== '') {
                $asamaIdleri[] = (string)$sid;
            }
        }
    }

    // Eğer ekrandan liste gelmezse veritabanındaki ürün şablonundan bulmayı dene.
    if (count($asamaIdleri) === 0) {
        $st = $pdo->prepare("SELECT asamalar FROM urun_sablonlari WHERE aktif=1 AND urun_tipi=? LIMIT 1");
        $st->execute([$urunTipi]);
        $json = $st->fetchColumn();

        // Sablonsuz siparis (ikas / urunlu elle): parcalar siparisin kendi adimlari. Yumusak sablon eslesmesine
        // dusmesin ("Buket + Cikolata" -> "Buket" sablonu gibi yanlis eslesme olmasin).
        if (!$json && is_array($adimlar) && count($adimlar) > 0) {
            return !in_array(false, array_map(static fn($v) => !empty($v), $adimlar), true);
        }

        // Birebir ürün tipi bulunamazsa yumuşak eşleşme dene.
        if (!$json && $urunTipi) {
            $st = $pdo->prepare("SELECT asamalar FROM urun_sablonlari WHERE aktif=1 AND (urun_tipi LIKE ? OR ? LIKE CONCAT('%', urun_tipi, '%')) ORDER BY sira, id LIMIT 1");
            $st->execute(['%' . $urunTipi . '%', $urunTipi]);
            $json = $st->fetchColumn();
        }

        $asamalar = json_decode($json ?: '[]', true);
        if (is_array($asamalar)) {
            foreach ($asamalar as $asama) {
                if (is_array($asama)) {
                    $sid = $asama['id'] ?? ($asama['key'] ?? ($asama['label'] ?? null));
                } else {
                    $sid = $asama;
                }
                if ($sid !== null && $sid !== '') {
                    $asamaIdleri[] = (string)$sid;
                }
            }
        }
    }

    if (count($asamaIdleri) === 0) {
        return false;
    }

    foreach ($asamaIdleri as $sid) {
        if (empty($adimlar[$sid])) {
            return false;
        }
    }

    return true;
}

/** Urunu siparise uygular; hata siparisi geri almaz, yanitta bildirilir. */
function kyUrunUygulaGuvenli(PDO $pdo, int $sid, string $urunId, ?array $secili, bool $folyo): array {
    try { return ky_urun_siparise_uygula($pdo, $sid, $urunId, $secili, $folyo); }
    catch (Throwable $e) { error_log('urun uygula #' . $sid . ': ' . $e->getMessage()); return ['hata' => 'Ürün siparişe uygulanamadı; parçaları ve folyoları kontrol edin.']; }
}

function sipFetch($pdo, $where, $params = []) {
    $sql = "SELECT s.*, d.ad as durum_ad, d.renk as durum_renk, d.ikon as durum_ikon,
            d.listeden_dus, u.ad_soyad as atanan_ad, ik.ad as kategori_ad,
            iu.ad as ikas_urun_ad,
            (SELECT x.urun_ad FROM ikas_siparis_satir x WHERE x.siparis_id = s.id ORDER BY x.id LIMIT 1) as ikas_kaynak_urun,
            " . KY_PARCA_EKSIK_SQL . " as parca_eksik,
            " . KY_FOLYO_EKSIK_SQL . " as folyo_eksik
            FROM siparisler s
            LEFT JOIN durumlar d ON s.durum_id = d.id
            LEFT JOIN kullanicilar u ON s.atanan_kullanici_id = u.id
            LEFT JOIN ikas_kategori ik ON ik.id = s.kategori_id
            LEFT JOIN ikas_urun iu ON iu.id = s.ikas_urun_id
            WHERE $where
            ORDER BY
              CASE s.oncelik WHEN 'cok_acil' THEN 1 WHEN 'acil' THEN 2 WHEN 'oncelikli' THEN 3 ELSE 4 END,
              s.id ASC";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
        // uretim_sablonlari JSON'dan array'e çevir
        if(isset($r['uretim_sablonlari']) && $r['uretim_sablonlari']){
            $decoded = json_decode($r['uretim_sablonlari'], true);
            $r['uretim_sablonlari'] = is_array($decoded) ? $decoded : [];
        } else {
            $r['uretim_sablonlari'] = [];
        }
        $r['adimlar'] = json_decode($r['adimlar'], true) ?? [];
        $r['adim_kullanici'] = json_decode($r['adim_kullanici'], true) ?? [];
        $r['adim_tarih'] = json_decode($r['adim_tarih'], true) ?? [];
        // Personel (rol != admin): musteri iletisim bilgisi sunucudan hic cikmaz.
        if ($GLOBALS['rol'] !== 'admin') {
            foreach (array_keys($r) as $k) {
                if ($k === 'telefon' || $k === 'adres' || $k === 'whatsapp_raw' || $k === 'web_siparis_no' || strpos($k, 'alici_') === 0) $r[$k] = null;
            }
        }
    }
    return $rows;
}

function bildirimsGonder($pdo, $tip, $mesaj, $sipId = null, $sipNo = '') {
    try {
        $pdo->prepare("INSERT INTO bildirimler (tip,mesaj,siparis_id,siparis_no,olusturan) VALUES (?,?,?,?,?)")
            ->execute([$tip, $mesaj, $sipId, $sipNo, $_SESSION['kadi'] ?? 'sistem']);
    } catch(Exception $e) {}
}

switch ($m) {
    case 'GET':
        $f = $_GET['filtre'] ?? 'aktif';
        $conds = ["1=1"];
        $params = [];

        if ($f === 'aktif') {
            $conds[] = "(d.listeden_dus IS NULL OR d.listeden_dus=0)";
            require_once __DIR__ . '/../../../app/kargo_haric.php'; // Yurtici gonderisi acilan siparis Kargoya verilenler'de
            $kh = kg_liste_haric_sql($pdo); if ($kh !== '') $conds[] = substr($kh, 5);
        } elseif ($f === 'arsiv') {
            $conds[] = "d.listeden_dus=1";
        } elseif (is_numeric($f)) {
            $conds[] = "s.durum_id=?";
            $params[] = $f;
        }

        if (!empty($_GET['oncelik'])) { $conds[] = "s.oncelik=?"; $params[] = $_GET['oncelik']; }
        if (!empty($_GET['urun_tipi'])) { $conds[] = "s.urun_tipi=?"; $params[] = $_GET['urun_tipi']; }
        if (!empty($_GET['atanan'])) { $conds[] = "s.atanan_kullanici_id=?"; $params[] = $_GET['atanan']; }
        if (!empty($_GET['uyari'])) { $conds[] = "s.uyari_notu IS NOT NULL AND s.uyari_notu!=''"; }
        if (!empty($_GET['benimkiler'])) { $conds[] = "s.atanan_kullanici_id=?"; $params[] = $uid; }
        if (!empty($_GET['asama_id']) && !empty($_GET['asama_durum'])) {
            $ak = (string)$_GET['asama_id'];
            if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/', $ak)) jsonCevap(['hata' => 'Geçersiz aşama'], 400);
            $akPath = '$."' . $ak . '"';
            if ($_GET['asama_durum'] === 'tamamlandi') {
                $conds[] = "JSON_EXTRACT(s.adimlar, ?)=true";
                $params[] = $akPath;
            } else {
                $conds[] = "(JSON_EXTRACT(s.adimlar, ?)=false OR JSON_EXTRACT(s.adimlar, ?) IS NULL)";
                $params[] = $akPath; $params[] = $akPath;
            }
        }
        if (!empty($_GET['tarih_bas'])) { $conds[] = "DATE(s.olusturma)>=?"; $params[] = $_GET['tarih_bas']; }
        if (!empty($_GET['tarih_bit'])) { $conds[] = "DATE(s.olusturma)<=?"; $params[] = $_GET['tarih_bit']; }

        jsonCevap(sipFetch($pdo, implode(' AND ', $conds), $params));
        break;

    case 'POST':
        if (!yetkiVar('siparis_ekle') && $rol !== 'admin') jsonCevap(['hata' => 'Yetki yok'], 403);

        $sn = trim($i['siparis_no'] ?? '');
        $ma = ky_ad_title_case($i['musteri_adi'] ?? '');
        $ut = trim($i['urun_tipi'] ?? '');
        $i['detaylar'] = ky_detay_standardize($i['detaylar'] ?? '');
        if (isset($i['alici_adi'])) $i['alici_adi'] = ky_ad_title_case($i['alici_adi']);

        $urunId = trim((string)($i['ikas_urun_id'] ?? ''));
        if ($urunId !== '') {
            $ub = ky_urun_bilgi($pdo, $urunId);
            if (!$ub) jsonCevap(['hata' => 'Seçilen ikas ürünü katalogda yok'], 400);
            $ut = $ub['urun_tipi']; // urun tipi secilmez: urunden
        }
        if (!$sn || !$ma || !$ut) jsonCevap(['hata' => 'Zorunlu alanlar eksik'], 400);

        $adimlar = json_encode($i['adimlar'] ?? [], JSON_UNESCAPED_UNICODE);

        // Yeni sipariş varsayılan durumu: Hazırlanıyor.
        // Kullanıcı durum göndermediyse veya gönderilen durum artık geçerli değilse Hazırlanıyor atanır.
        $hazirlaniyorId = durumIdBul($pdo, ['Hazırlanıyor', 'Hazirlaniyor']);
        $gelenDurumId = isset($i['durum_id']) ? (int)$i['durum_id'] : 0;
        $durumId = durumIdGecerliMi($pdo, $gelenDurumId) ? $gelenDurumId : $hazirlaniyorId;

        if (!$durumId) {
            jsonCevap(['hata' => 'Hazırlanıyor durumu bulunamadı. Durumlar panelinden Hazırlanıyor durumunu ekleyin.'], 400);
        }

        try {
            // uretim_sablonlari JSON olarak kaydet
            $uretimSablonlari = isset($i['uretim_sablonlari']) && is_array($i['uretim_sablonlari'])
                ? json_encode($i['uretim_sablonlari'], JSON_UNESCAPED_UNICODE)
                : null;

            $pdo->prepare("INSERT INTO siparisler
                (siparis_no,musteri_adi,urun_tipi,detaylar,etkinlik_tarihi,notlar,uyari_notu,oncelik,durum_id,atanan_kullanici_id,adimlar,adim_kullanici,adim_tarih,uretim_sablonlari,alici_adi,telefon,adres,whatsapp_raw,web_siparis_no,metal_renk,etiket_sablon_id)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,'{}','{}',?,?,?,?,?,?,?,?)")
                ->execute([
                    $sn,
                    $ma,
                    $ut,
                    $i['detaylar'] ?? '',
                    // acikca gonderilmisse o, yoksa detaylar metnindeki tarih
                    (array_key_exists('etkinlik_tarihi', $i) ? ky_tarih_gecerli($i['etkinlik_tarihi']) : ky_etkinlik_tarihi_detaydan($i['detaylar'] ?? '')),
                    $i['notlar'] ?? '',
                    $i['uyari_notu'] ?? '',
                    $i['oncelik'] ?? 'normal',
                    $durumId,
                    ($i['atanan_kullanici_id'] ?? $i['atanan'] ?? null),
                    $adimlar,
                    $uretimSablonlari,
                    $i['alici_adi'] ?? null,
                    $i['telefon'] ?? null,
                    $i['adres'] ?? null,
                    $i['whatsapp_raw'] ?? null,
                    $i['web_siparis_no'] ?? null,
                    $i['metal_renk'] ?? null,
                    !empty($i['etiket_sablon_id']) ? (int)$i['etiket_sablon_id'] : null
                ]);

            $nid = $pdo->lastInsertId();
            // folyo_listesi (yeni siparis ekrani): siparis bazinda duzenlenmis folyo kalemleri; urunun genel eslemesi degismez.
            // Gonderilmezse eski davranis: urunun folyo eslemesi kopyalanir.
            $folyoListe = isset($i['folyo_listesi']) && is_array($i['folyo_listesi']) ? $i['folyo_listesi'] : null;
            $urunSonuc = $urunId !== '' ? kyUrunUygulaGuvenli($pdo, (int)$nid, $urunId, isset($i['adimlar']) && is_array($i['adimlar']) ? array_keys($i['adimlar']) : null, $folyoListe === null) : null;
            if ($folyoListe !== null) {
                try {
                    $urunTur = [];
                    if ($urunId !== '' && ($ub2 = ky_urun_bilgi($pdo, $urunId))) foreach ($ub2['folyolar'] as $uf) $urunTur[(int)$uf['tur_id']] = true;
                    $n = 0;
                    foreach (array_slice($folyoListe, 0, 30) as $fk) {
                        $tid = (int)($fk['tur_id'] ?? 0); if ($tid <= 0) continue;
                        folyo_kalem_ekle($pdo, (int)$nid, $tid, 'isim_tarih', null, (int)($fk['adet'] ?? 1), isset($urunTur[$tid]) ? 'urun' : 'elle'); $n++;
                    }
                    folyo_siparis_senkron($pdo, (int)$nid);
                    if ($urunSonuc && !isset($urunSonuc['hata'])) $urunSonuc['folyo_eklenen'] = $n;
                } catch (Throwable $e) { error_log('folyo_listesi #' . $nid . ': ' . $e->getMessage()); $urunSonuc = ($urunSonuc ?: []) + ['hata' => 'Folyolar eklenemedi; Folyo & etiket penceresinden kontrol edin.']; }
            }
            logKaydet($pdo, 'siparis_eklendi', $nid, "Yeni sipariş: $sn - $ma");
            bildirimsGonder($pdo, 'yeni', "Yeni sipariş eklendi: $sn — $ma", $nid, $sn);
            jsonCevap(['basarili' => true, 'id' => $nid] + ($urunSonuc ? ['urun' => $urunSonuc] : []));
        } catch (PDOException $e) {
            jsonCevap(['hata' => 'Bu sipariş numarası zaten mevcut'], 409);
        }
        break;

    case 'PUT':
        $id = intval($i['id'] ?? 0);
        if (!$id) jsonCevap(['hata' => 'ID eksik'], 400);

        // Gönderildi / Teslim Alındı arşivle
        if (!empty($i['gonder_onayli'])) {
            $teslimTipi = $i['teslim_tipi'] ?? 'kargo';
            $teslimMesaji = ($teslimTipi === 'magaza_teslim') ? 'mağazadan teslim alındı' : 'kargoya verildi';
            if ($rol !== 'admin') jsonCevap(['hata' => 'Yetki yok'], 403); // yalniz admin

            $s = $pdo->prepare("SELECT * FROM siparisler WHERE id=?");
            $s->execute([$id]);
            $sip = $s->fetch();

            if ($sip) {
                gonderilenSiraKolonuHazirla($pdo);

                $pdo->prepare("INSERT INTO gonderilenler
                    (original_siparis_id,siparis_no,musteri_adi,urun_tipi,detaylar,notlar,uyari_notu,oncelik,adimlar,adim_kullanici,onaylayan)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([
                        $sip['id'],
                        $sip['siparis_no'],
                        $sip['musteri_adi'],
                        $sip['urun_tipi'],
                        $sip['detaylar'],
                        $sip['notlar'] ?? '',
                        $sip['uyari_notu'],
                        $sip['oncelik'],
                        $sip['adimlar'],
                        $sip['adim_kullanici'],
                        $kadi
                    ]);

                $pdo->prepare("DELETE FROM siparisler WHERE id=?")->execute([$id]);
                try {
                    $pdo->prepare("INSERT INTO gunluk_istatistik (tarih, hazirlanan, kargolanan)
                                   VALUES (CURDATE(), 0, 0)
                                   ON DUPLICATE KEY UPDATE kargolanan = kargolanan + 1")->execute();
                } catch(Exception $ign){}
                logKaydet($pdo, 'gonderi_onaylandi', $id, "Arşive: " . $sip['siparis_no']);
                bildirimsGonder($pdo, 'gonderildi', $sip['siparis_no'] . " siparişi " . $teslimMesaji . " → " . $kadi, $id, $sip['siparis_no']);
                jsonCevap(['basarili' => true, 'arsivlendi' => true]);
            }

            jsonCevap(['hata' => 'Bulunamadı'], 404);
        }


        // Kargo kuyruğu akış güncelleme
        if (array_key_exists('kargo_akis', $i)) {
            $izinliAkis = ['hazir','paketleme','onayli','magaza_teslim'];
            $kargoAkis = trim((string)$i['kargo_akis']);
            if (!in_array($kargoAkis, $izinliAkis, true)) {
                jsonCevap(['hata' => 'Geçersiz kargo akış durumu'], 400);
            }

            kargoAkisKolonuHazirla($pdo);

            $cur = $pdo->prepare("SELECT siparis_no FROM siparisler WHERE id=?");
            $cur->execute([$id]);
            $curRow = $cur->fetch(PDO::FETCH_ASSOC);
            if (!$curRow) jsonCevap(['hata' => 'Sipariş bulunamadı'], 404);

            $pdo->prepare("UPDATE siparisler SET kargo_akis=? WHERE id=?")->execute([$kargoAkis, $id]);

            if (function_exists('bildirimsGonder')) {
                bildirimsGonder($pdo, 'durum', "Kargo akışı değişti: " . ($curRow['siparis_no'] ?? '') . " → " . $kargoAkis . " (" . $kadi . ")", $id, $curRow['siparis_no'] ?? '');
            }

            jsonCevap(['basarili' => true, 'kargo_akis' => $kargoAkis]);
        }

        // Düzenleme ekranından aşama listesi güncelleme
        if (isset($i['adimlar_duzenle'])) {
            if ($rol !== 'admin') jsonCevap(['hata' => 'Yetki yok'], 403);

            $cur = $pdo->prepare("SELECT adimlar,adim_kullanici,adim_tarih,siparis_no FROM siparisler WHERE id=?");
            $cur->execute([$id]);
            $curRow = $cur->fetch();
            if (!$curRow) jsonCevap(['hata' => 'Sipariş bulunamadı'], 404);

            $eskiAd = json_decode($curRow['adimlar'], true) ?? [];
            $eskiAk = json_decode($curRow['adim_kullanici'], true) ?? [];
            $eskiAt = json_decode($curRow['adim_tarih'], true) ?? [];

            $yeniAd = [];
            $yeniAk = [];
            $yeniAt = [];

            foreach (($i['adimlar_duzenle'] ?? []) as $stepId => $dummy) {
                $yeniAd[$stepId] = $eskiAd[$stepId] ?? false;
                $yeniAk[$stepId] = $eskiAk[$stepId] ?? null;
                $yeniAt[$stepId] = $eskiAt[$stepId] ?? null;
            }

            $pdo->prepare("UPDATE siparisler SET adimlar=?, adim_kullanici=?, adim_tarih=? WHERE id=?")
                ->execute([
                    json_encode($yeniAd, JSON_UNESCAPED_UNICODE),
                    json_encode($yeniAk, JSON_UNESCAPED_UNICODE),
                    json_encode($yeniAt, JSON_UNESCAPED_UNICODE),
                    $id
                ]);

            bildirimsGonder($pdo, 'asama', "Aşama listesi düzenlendi: " . $curRow['siparis_no'] . " (" . $kadi . ")", $id, $curRow['siparis_no']);
        }

        // Aşama tik aç/kapat
        if (isset($i['adimlar'])) {
            $isAdmin = ($rol === 'admin');

            $cur = $pdo->prepare("SELECT adimlar,adim_kullanici,adim_tarih,siparis_no,urun_tipi,durum_id FROM siparisler WHERE id=?");
            $cur->execute([$id]);
            $curRow = $cur->fetch(PDO::FETCH_ASSOC);
            if (!$curRow) jsonCevap(['hata' => 'Sipariş bulunamadı'], 404);

            $curAd = json_decode($curRow['adimlar'], true) ?? [];
            $curAk = json_decode($curRow['adim_kullanici'], true) ?? [];
            $curAt = json_decode($curRow['adim_tarih'], true) ?? [];

            foreach ($i['adimlar'] as $stepId => $val) {
                $val = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $val = $val === null ? false : $val;

                $eskiVal = $curAd[$stepId] ?? false;
                $eskiSahibi = $curAk[$stepId] ?? null;

                if (!$isAdmin && $eskiVal && $eskiSahibi && $eskiSahibi !== $kadi) {
                    jsonCevap(['hata' => "'$stepId' aşamasını $eskiSahibi işaretledi. Sadece $eskiSahibi veya admin değiştirebilir."], 403);
                }

                $curAd[$stepId] = $val;

                if ($val) {
                    $curAk[$stepId] = $kadi;
                    $curAt[$stepId] = date('Y-m-d H:i:s');
                } else {
                    $curAk[$stepId] = null;
                    $curAt[$stepId] = null;
                }
            }

            $hazirId = durumIdTamBul($pdo, ['Hazır', 'Hazir']);
            $hazirlaniyorId = durumIdTamBul($pdo, ['Hazırlanıyor', 'Hazirlaniyor']);

            if (!$hazirId || !$hazirlaniyorId) {
                jsonCevap(['hata' => 'Hazır veya Hazırlanıyor durumu bulunamadı. Durumlar panelini kontrol edin.'], 400);
            }

            // Gerçek ürün şablonundaki tüm aşamalar tamamlandı mı?
            $tumTamam = sablonAsamalariTamamMi($pdo, $curRow['urun_tipi'] ?? '', $curAd, $i['tum_asamalar'] ?? null);
            $durum_id_yeni = $tumTamam ? $hazirId : $hazirlaniyorId;

            $eskiDurum = $pdo->prepare("SELECT ad FROM durumlar WHERE id=?");
            $eskiDurum->execute([$curRow['durum_id']]);
            $eRow = $eskiDurum->fetch(PDO::FETCH_ASSOC);

            $yeniDurum = $pdo->prepare("SELECT ad FROM durumlar WHERE id=?");
            $yeniDurum->execute([$durum_id_yeni]);
            $dRow = $yeniDurum->fetch(PDO::FETCH_ASSOC);

            $eskiHazir = durumAdiTamHazirMi($eRow['ad'] ?? '');
            $yeniHazir = durumAdiTamHazirMi($dRow['ad'] ?? '');

            $pdo->prepare("UPDATE siparisler SET adimlar=?,adim_kullanici=?,adim_tarih=?,durum_id=?,kargo_akis=? WHERE id=?")
                ->execute([
                    json_encode($curAd, JSON_UNESCAPED_UNICODE),
                    json_encode($curAk, JSON_UNESCAPED_UNICODE),
                    json_encode($curAt, JSON_UNESCAPED_UNICODE),
                    $durum_id_yeni,
                    $tumTamam ? 'hazir' : null,
                    $id
                ]);

            // Bugün Hazır canlı sayaç:
            // Tüm aşamalar bitince Hazır'a geçer ve +1 olur.
            // Tik kaldırılınca Hazırlanıyor'a döner ve -1 olur.
            try {
                $pdo->prepare("INSERT INTO gunluk_istatistik (tarih, hazirlanan, kargolanan)
                               VALUES (CURDATE(), 0, 0)
                               ON DUPLICATE KEY UPDATE tarih=tarih")->execute();

                if (!$eskiHazir && $yeniHazir) {
                    $pdo->prepare("UPDATE gunluk_istatistik
                                   SET hazirlanan = hazirlanan + 1
                                   WHERE tarih = CURDATE()")->execute();
                } elseif ($eskiHazir && !$yeniHazir) {
                    $pdo->prepare("UPDATE gunluk_istatistik
                                   SET hazirlanan = GREATEST(hazirlanan - 1, 0)
                                   WHERE tarih = CURDATE()")->execute();
                }
            } catch(Exception $ign) {}

            $adimAdi = array_key_first($i['adimlar']);
            $tamamlandi = current($i['adimlar']);
            bildirimsGonder(
                $pdo,
                'asama',
                ($tamamlandi ? '✓ ' : '↩ ') . $adimAdi . " — " . $curRow['siparis_no'] . " (" . $kadi . ")",
                $id,
                $curRow['siparis_no']
            );

            if ($eskiHazir !== $yeniHazir) {
                bildirimsGonder(
                    $pdo,
                    'durum',
                    "Otomatik durum: " . $curRow['siparis_no'] . " → " . ($dRow['ad'] ?? '') . " (" . $kadi . ")",
                    $id,
                    $curRow['siparis_no']
                );
            }

            jsonCevap(['basarili' => true, 'durum_id' => $durum_id_yeni, 'durum_ad' => ($dRow['ad'] ?? ''), 'tum_tamam' => $tumTamam]);
        }

        // Diğer alanlar + geçmiş (genel güncelleme: yalnız admin)
        if ($rol !== 'admin') jsonCevap(['hata' => 'Yetki yok'], 403);
        $eskiRow = $pdo->prepare("SELECT * FROM siparisler WHERE id=?");
        $eskiRow->execute([$id]);
        $eski = $eskiRow->fetch();

        if (array_key_exists('musteri_adi', $i)) $i['musteri_adi'] = ky_ad_title_case($i['musteri_adi']);
        if (array_key_exists('alici_adi', $i)) $i['alici_adi'] = ky_ad_title_case($i['alici_adi']);
        if (array_key_exists('detaylar', $i)) $i['detaylar'] = ky_detay_standardize($i['detaylar']);
        // etkinlik tarihi: acik gonderilmisse o (bos = temizle); yoksa detaylar degisiyorsa ve metinde tarih varsa ondan
        if (array_key_exists('etkinlik_tarihi', $i)) $i['etkinlik_tarihi'] = ky_tarih_gecerli($i['etkinlik_tarihi']);
        elseif (array_key_exists('detaylar', $i) && ($t = ky_etkinlik_tarihi_detaydan($i['detaylar'])) !== null) $i['etkinlik_tarihi'] = $t;

        $yeniUrun = trim((string)($i['ikas_urun_id'] ?? ''));
        if ($yeniUrun !== '' || ($eski && !empty($eski['ikas_urun_id']))) unset($i['urun_tipi']); // urunlu sipariste urun tipi urunden gelir
        if ($yeniUrun !== '' && !ky_urun_bilgi($pdo, $yeniUrun)) jsonCevap(['hata' => 'Seçilen ikas ürünü katalogda yok'], 400);

        $g = [];
        $p = [];
        $izlenecek = ['musteri_adi','urun_tipi','detaylar','notlar','uyari_notu','oncelik','durum_id','atanan_kullanici_id','alici_adi','telefon','adres','whatsapp_raw','web_siparis_no','metal_renk','etiket_sablon_id','kargo_akis','etkinlik_tarihi'];

        // uretim_sablonlari ayrıca handle et (JSON array)
        if(isset($i['uretim_sablonlari'])){
            $uretimJson = is_array($i['uretim_sablonlari'])
                ? json_encode($i['uretim_sablonlari'], JSON_UNESCAPED_UNICODE)
                : null;
            $g[] = 'uretim_sablonlari=?';
            $p[] = $uretimJson;
        }

        foreach ($izlenecek as $f) {
            if (array_key_exists($f, $i)) {
                $g[] = "$f=?";
                // Boş string gönderilmişse NULL kaydet (örn: metal_renk temizlendi)
                $p[] = ($i[$f] === '' || $i[$f] === null) ? null : $i[$f];

                if ($eski && (string)($eski[$f]??'') !== (string)($i[$f]??'')) {
                    $pdo->prepare("INSERT INTO siparis_gecmis(siparis_id,kullanici_id,kullanici_adi,degisen_alan,eski_deger,yeni_deger) VALUES(?,?,?,?,?,?)")
                        ->execute([$id,$uid,$kadi,$f,$eski[$f],$i[$f]]);
                }
            }
        }

        if (empty($g)) jsonCevap(['hata' => 'Alan yok'], 400);

        $p[] = $id;
        $pdo->prepare("UPDATE siparisler SET " . implode(',', $g) . " WHERE id=?")->execute($p);
        // Folyo isinde kullanilan alan degistiyse kuyruktaki (kesilmemis) folyo isleri guncellensin: isim, tarih, renk, etiket;
        // isimde N kurali (Nova -> Italiano) da isim duzeltilince yeniden secilir.
        foreach (['musteri_adi', 'etkinlik_tarihi', 'metal_renk', 'etiket_kodu', 'etiket_sayfa'] as $ff)
            if ($eski && array_key_exists($ff, $i) && (string)($eski[$ff] ?? '') !== (string)($i[$ff] ?? '')) { folyo_siparis_senkron($pdo, $id); break; }

        $urunSonuc = null;
        if ($yeniUrun !== '' && $eski && (string)($eski['ikas_urun_id'] ?? '') !== $yeniUrun) {
            $fv = $pdo->prepare('SELECT COUNT(*) FROM siparis_folyo WHERE siparis_id = ?'); $fv->execute([$id]);
            // folyo: siparisin hic kalemi yoksa yeni urunun kalemleri gelir; varsa dokunulmaz (elle eklenip cikarilir)
            $urunSonuc = kyUrunUygulaGuvenli($pdo, $id, $yeniUrun, isset($i['adimlar_duzenle']) && is_array($i['adimlar_duzenle']) ? array_keys($i['adimlar_duzenle']) : null, !(int)$fv->fetchColumn());
            $ua = $pdo->prepare('SELECT ad FROM ikas_urun WHERE id = ?');
            $ua->execute([(string)($eski['ikas_urun_id'] ?? '')]); $eskiAd = (string)$ua->fetchColumn();
            $ua->execute([$yeniUrun]); $yeniAd = (string)$ua->fetchColumn();
            $pdo->prepare("INSERT INTO siparis_gecmis(siparis_id,kullanici_id,kullanici_adi,degisen_alan,eski_deger,yeni_deger) VALUES(?,?,?,?,?,?)")
                ->execute([$id, $uid, $kadi, 'ikas_urun', $eskiAd !== '' ? $eskiAd : (string)($eski['urun_tipi'] ?? ''), $yeniAd]);
        }

        if (isset($i['notlar']) && $eski && $eski['notlar'] !== $i['notlar']) {
            bildirimsGonder($pdo, 'not', "Not güncellendi: " . ($eski['siparis_no'] ?? '') . " (" . $kadi . ")", $id, $eski['siparis_no'] ?? '');
        }

        if (isset($i['durum_id']) && $eski && $eski['durum_id'] != $i['durum_id']) {
            $eskiDurum = $pdo->prepare("SELECT ad FROM durumlar WHERE id=?");
            $eskiDurum->execute([$eski['durum_id']]);
            $eRow = $eskiDurum->fetch(PDO::FETCH_ASSOC);

            $yeniDurum = $pdo->prepare("SELECT ad FROM durumlar WHERE id=?");
            $yeniDurum->execute([$i['durum_id']]);
            $dRow = $yeniDurum->fetch(PDO::FETCH_ASSOC);

            bildirimsGonder($pdo, 'durum', "Durum değişti: " . ($eski['siparis_no'] ?? '') . " → " . ($dRow['ad'] ?? '') . " (" . $kadi . ")", $id, $eski['siparis_no'] ?? '');

            // BUGÜN HAZIR CANLI SAYAÇ MANTIĞI
            // Hazırlanıyor/Beklemede -> Hazır: +1
            // Hazır -> Hazırlanıyor/Beklemede: -1
            // Hazır -> Gönderildi/arşiv: değişmez
            $eskiHazir = durumAdiTamHazirMi($eRow['ad'] ?? '');
            $yeniHazir = durumAdiTamHazirMi($dRow['ad'] ?? '');

            try {
                $pdo->prepare("INSERT INTO gunluk_istatistik (tarih, hazirlanan, kargolanan)
                               VALUES (CURDATE(), 0, 0)
                               ON DUPLICATE KEY UPDATE tarih=tarih")->execute();

                if (!$eskiHazir && $yeniHazir) {
                    $pdo->prepare("UPDATE gunluk_istatistik
                                   SET hazirlanan = hazirlanan + 1
                                   WHERE tarih = CURDATE()")->execute();
                } elseif ($eskiHazir && !$yeniHazir) {
                    $pdo->prepare("UPDATE gunluk_istatistik
                                   SET hazirlanan = GREATEST(hazirlanan - 1, 0)
                                   WHERE tarih = CURDATE()")->execute();
                }
            } catch(Exception $ign) {}
        }

        jsonCevap(['basarili' => true] + ($urunSonuc ? ['urun' => $urunSonuc] : []));
        break;

    case 'DELETE':
        if ($rol !== 'admin') jsonCevap(['hata' => 'Yetki yok'], 403);

        $id = intval($_GET['id'] ?? 0);
        $pdo->prepare("DELETE FROM siparisler WHERE id=?")->execute([$id]);
        logKaydet($pdo, 'siparis_silindi', $id, 'Sipariş silindi');
        jsonCevap(['basarili' => true]);
        break;

    default:
        jsonCevap(['hata' => 'Geçersiz'], 405);
}