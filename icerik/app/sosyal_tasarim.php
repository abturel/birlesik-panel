<?php
declare(strict_types=1);
/**
 * Sosyal medya TASARIM sablonlari (Ahmet 15.12.2026'da begendi): HTML/CSS -> Chromium ile resim -> ffmpeg ile video.
 * Marka: Outfit fontu, notr zemin, tek vurgu rengi (Ayarlar), KY Home logosu. Urun fotografi DEGISMEZ:
 * yalniz cerceveye yerlesir (ana fotograf 3:4 kirpilmadan; farkli oranli fotograf "contain" ile beyaz zeminde).
 * Yazi fotografin USTUNE binmez (rozet yalniz kose bosluguna).
 * Chromium yoksa (CHROMIUM_YOLU) sosyal.php'deki basit cerceve (sm_cerceve) kullanilir.
 */

function sm_chromium(): string {
  if (defined('CHROMIUM_YOLU') && CHROMIUM_YOLU && is_executable((string)CHROMIUM_YOLU)) return (string)CHROMIUM_YOLU;
  foreach (['/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'] as $p) if (is_executable($p)) return $p;
  return '';
}
function sm_renkler(): array {
  $g = static fn(string $k, string $d) => preg_match('/^#[0-9a-f]{6}$/i', (string)sm_ayar($k, $d)) ? (string)sm_ayar($k, $d) : $d;
  return ['bento' => $g('renk_bento', '#000058'), 'editoryal' => $g('renk_editoryal', '#8E3B4E'), 'story' => $g('renk_story', '#111111')];
}
function sm_kullanim(): string { return (string)sm_ayar('kullanim', 'Söz · Nişan · İsteme'); }

/** Urun adindan kisa ad + alt satir ("Şakayık Buketi 3'lü Set | Katlı & Cam Sunumluk"). */
function sm_ad_parcala(string $ad): array {
  $p = array_map('trim', preg_split('/\s*\|\s*/u', $ad, 2));
  return [$p[0] ?? $ad, $p[1] ?? ''];
}
/** Aciklamadan guvenli ozellikler (yalniz yazili olan): cikolata adedi, anne gulu, isim/tarih baskisi. AI yoksa varsayilan. */
function sm_ozellik_bul(string $acik): array {
  $a = sm_kucuk($acik); $o = [];
  if (preg_match('/toplam\s+(\d{2,3})\s+çikolata/u', $a, $m) || preg_match('/(\d{2,3})\s+(?:adet\s+)?çikolata/u', $a, $m)) $o[] = $m[1] . ' çikolata';
  if (preg_match('/(\d)\s+(?:adet\s+)?anne gülü/u', $a, $m)) $o[] = $m[1] . ' anne gülü';
  if (str_contains($a, 'isim') && str_contains($a, 'tarih')) $o[] = 'İsim & tarih baskılı';
  elseif (str_contains($a, 'kişiye özel') || str_contains($a, 'isim')) $o[] = 'Kişiye özel';
  return array_slice($o, 0, 3);
}
/** Paket icin tasarim yazilari (ek): ozellikler, her fotografa baslik/alt yazi + videoda kullan. Eksikse varsayilanla doldurur. */
function sm_tasarim_yazilari(array $u, array $ek, int $fotoSay): array {
  [$kisa] = sm_ad_parcala((string)($u['ad'] ?? ''));
  $ek['ozellikler'] ??= sm_ozellik_bul((string)($u['aciklama'] ?? ''));
  $f = (array)($ek['fotolar'] ?? []);
  for ($i = 0; $i < $fotoSay; $i++) $f[$i] = ($f[$i] ?? []) + ['b' => $i === 0 ? $kisa : '', 'a' => $i === 0 ? sm_kullanim() . ' için' : '', 'kullan' => true];
  $ek['fotolar'] = array_slice($f, 0, $fotoSay);
  return $ek;
}

/* ---------- sablonlar ---------- */

function sm_h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
function sm_url(string $yol): string { return 'file://' . str_replace(['%2F', '+'], ['/', '%20'], urlencode($yol)); }
/** Fotograf 3:4'e yakinsa kapla (cover), degilse tamamini goster (contain, beyaz zemin) — urun kesilmesin. */
function sm_foto_stil(string $yol): string {
  $b = @getimagesize($yol); $o = $b ? $b[0] / max(1, $b[1]) : 0.75;
  $kapla = abs($o - 0.75) < 0.04;
  return "background-image:url('" . sm_url($yol) . "');" . ($kapla ? 'background-size:cover;background-position:center' : 'background-size:contain;background-repeat:no-repeat;background-position:center;background-color:#fff');
}
function sm_css(int $w, int $h, string $ac, string $zem, string $yazi): string {
  $font = sm_url(__DIR__ . '/fontlar/Outfit.ttf');
  return "@font-face{font-family:O;src:url('$font')}*{box-sizing:border-box;margin:0;padding:0}html,body{width:{$w}px;height:{$h}px;overflow:hidden}
body{font-family:O,sans-serif;background:$zem;color:$yazi;--ac:$ac;-webkit-font-smoothing:antialiased;position:relative}
.f{border-radius:28px}.cip{display:inline-block;padding:12px 22px;border-radius:99px;font-size:26px;font-weight:500;margin:0 8px 8px 0}
.logo{display:block}";
}
function sm_logo(string $renk = 'siyah'): string { return sm_url(__DIR__ . '/sosyal-varlik/logo-' . $renk . '.png'); }
function sm_sayfa(string $css, string $govde): string { return "<!doctype html><html lang=tr><head><meta charset=utf-8><style>$css</style></head><body>$govde</body></html>"; }
function sm_cipler(array $c, string $cls): string { return implode('', array_map(static fn($x) => "<span class='cip $cls'>" . sm_h((string)$x) . '</span>', $c)); }

/** 1) Bento gonderi 4:5 (1080x1350): ana foto 3:4 + ikinci foto + vurgu karti + bilgi bandi. */
function sm_sablon_bento(array $v): string {
  [$ad, $alt] = sm_ad_parcala($v['ad']);
  $css = sm_css(1080, 1350, $v['renk'], '#F3F1EC', '#14142B') . "
.g{position:absolute;inset:36px;display:grid;grid-template-columns:600px 1fr;grid-template-rows:800px 1fr;gap:16px}
.sag{display:grid;grid-template-rows:522px 1fr;gap:16px}
.kart{background:var(--ac);color:#fff;border-radius:28px;padding:30px;display:flex;flex-direction:column;justify-content:space-between}
.kart b{font-size:42px;font-weight:600;line-height:1.05}.kart small{font-size:24px;opacity:.85;font-weight:300}
.alt{grid-column:1/3;background:#fff;border-radius:28px;padding:34px 40px;display:flex;flex-direction:column;justify-content:space-between}
h1{font-size:" . (mb_strlen($ad) > 30 ? 50 : 62) . "px;font-weight:600;line-height:1.04;letter-spacing:-1px}h2{font-size:30px;font-weight:300;margin-top:8px;color:#55556a}
.c1{background:#F3F1EC;color:#14142B}.ayak{display:flex;justify-content:space-between;align-items:center}
.ayak span{font-size:28px;font-weight:500;color:var(--ac)}.logo{height:92px}";
  $f2 = $v['foto'][1] ?? $v['foto'][0];
  return sm_sayfa($css, "<div class=g><div class=f style=\"" . sm_foto_stil($v['foto'][0]) . "\"></div>
<div class=sag><div class=f style=\"" . sm_foto_stil($f2) . "\"></div><div class=kart><small>" . sm_h($v['kullanim']) . "</small><b>Kişiye<br>özel</b></div></div>
<div class=alt><div><h1>" . sm_h($ad) . "</h1>" . ($alt !== '' ? '<h2>' . sm_h($alt) . '</h2>' : '') . "</div><div>" . sm_cipler($v['cipler'], 'c1') . "</div>
<div class=ayak><img class=logo src=\"" . sm_logo() . "\"><span>" . sm_h($v['site']) . "</span></div></div></div>");
}
/** 2) Editoryal gonderi 4:5: renkli zemin, hafif egik polaroid cerceve, kose rozeti. */
function sm_sablon_editoryal(array $v): string {
  [$ad] = sm_ad_parcala($v['ad']);
  $css = sm_css(1080, 1350, $v['renk'], $v['renk'], '#fff') . "
.ust{position:absolute;left:60px;right:60px;top:26px;display:flex;justify-content:space-between;align-items:center}
.ust span{font-size:26px;letter-spacing:4px;font-weight:500;text-transform:uppercase;opacity:.92}.logo{height:76px}
.foto{position:absolute;left:120px;top:122px;width:840px;height:1120px;background:#fff;padding:14px;border-radius:6px;transform:rotate(-1.2deg);box-shadow:0 30px 60px rgba(0,0,0,.25)}
.foto div{width:100%;height:100%;border-radius:2px}
.rozet{position:absolute;right:56px;top:120px;width:180px;height:180px;border-radius:50%;background:#fff;color:var(--ac);display:grid;place-items:center;text-align:center;font-size:30px;font-weight:600;line-height:1.05;transform:rotate(8deg);box-shadow:0 10px 30px rgba(0,0,0,.18)}
.alt{position:absolute;left:60px;right:60px;bottom:26px;display:flex;justify-content:space-between;align-items:baseline;gap:20px}
.alt b{font-size:" . (mb_strlen($ad) > 28 ? 38 : 46) . "px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.alt span{font-size:26px;opacity:.85;flex:none}";
  return sm_sayfa($css, "<div class=ust><img class=logo src=\"" . sm_logo('beyaz') . "\"><span>" . sm_h($v['kullanim']) . "</span></div>
<div class=foto><div style=\"" . sm_foto_stil($v['foto'][0]) . "\"></div></div><div class=rozet>Kişiye<br>özel</div>
<div class=alt><b>" . sm_h($ad) . "</b><span>" . sm_h($v['site']) . "</span></div>");
}
/** 3) Story (9:16) ve Pinterest (2:3): logo ustte, foto 3:4, baslik + alt yazi + ozellikler, altta site. */
function sm_sablon_story(array $v, int $W = 1080, int $H = 1920): string {
  $pw = $W - 120; $ph = (int)min($pw * 4 / 3, $H - ($H > 1700 ? 640 : 580)); $pw = (int)($ph * 3 / 4);
  $css = sm_css($W, $H, $v['renk'], '#F5F4F1', '#111') . "
.logo{height:" . ($H > 1700 ? 120 : 96) . "px;margin:" . ($H > 1700 ? 56 : 36) . "px auto 0}
.foto{position:absolute;left:" . (int)(($W - $pw) / 2) . "px;top:" . ($H > 1700 ? 220 : 170) . "px;width:{$pw}px;height:{$ph}px}
.yazi{position:absolute;left:70px;right:70px;top:" . (($H > 1700 ? 220 : 170) + $ph + 36) . "px}
h1{font-size:" . (mb_strlen((string)$v['baslik']) > 26 ? 56 : 68) . "px;font-weight:600;line-height:1.04;letter-spacing:-1px}h2{font-size:34px;font-weight:300;color:#666;margin-top:10px}
.cipler{margin-top:22px}.c1{background:#fff;border:1.5px solid #ddd}
.cta{position:absolute;left:70px;right:70px;bottom:" . ($H > 1700 ? 60 : 40) . "px;display:flex;justify-content:space-between;align-items:center}
.cta b{background:var(--ac);color:#fff;font-size:30px;font-weight:500;padding:18px 34px;border-radius:99px}.cta span{font-size:28px;color:#666}";
  return sm_sayfa($css, "<img class=logo src=\"" . sm_logo() . "\"><div class='f foto' style=\"" . sm_foto_stil($v['foto'][0]) . "\"></div>
<div class=yazi>" . ($v['baslik'] !== '' ? '<h1>' . sm_h($v['baslik']) . '</h1>' : '') . ($v['alt'] !== '' ? '<h2>' . sm_h($v['alt']) . '</h2>' : '')
    . ($v['cipler'] ? '<div class=cipler>' . sm_cipler($v['cipler'], 'c1') . '</div>' : '') . "</div>
<div class=cta><b>" . sm_h($v['site']) . "</b><span>Kişiye özel hazırlanır</span></div>");
}
/** Kare 1:1 (1080): ana foto 3:4 solda, sagda bilgi. */
function sm_sablon_kare(array $v): string {
  [$ad, $alt] = sm_ad_parcala($v['ad']);
  $css = sm_css(1080, 1080, $v['renk'], '#F3F1EC', '#14142B') . "
.foto{position:absolute;left:36px;top:36px;width:756px;height:1008px}
.sag{position:absolute;left:812px;right:36px;top:36px;bottom:36px;display:flex;flex-direction:column;justify-content:space-between}
.logo{height:110px;align-self:flex-start}h1{font-size:" . (mb_strlen($ad) > 22 ? 32 : 38) . "px;font-weight:600;line-height:1.08}h2{font-size:22px;font-weight:300;color:#55556a;margin-top:8px}
.cip{font-size:19px;padding:9px 14px}.c1{background:#fff;color:#14142B}.site{font-size:22px;font-weight:500;color:var(--ac)}";
  return sm_sayfa($css, "<div class='f foto' style=\"" . sm_foto_stil($v['foto'][0]) . "\"></div><div class=sag><img class=logo src=\"" . sm_logo() . "\">
<div><h1>" . sm_h($ad) . "</h1>" . ($alt !== '' ? '<h2>' . sm_h($alt) . '</h2>' : '') . "</div><div>" . sm_cipler($v['cipler'], 'c1') . "</div><div class=site>" . sm_h($v['site']) . "</div></div>");
}
/** Video kapanis karti (koyu). Fiyat YOK (sonradan degisir). */
function sm_sablon_kapanis(array $v): string {
  $css = sm_css(1080, 1920, '#111', '#111', '#fff') . ".k{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:40px;text-align:center}
.logo{height:300px}.k p{font-size:40px;font-weight:300;letter-spacing:6px;text-transform:uppercase;opacity:.85}.k b{font-size:56px;font-weight:600}.k span{font-size:30px;opacity:.7}";
  return sm_sayfa($css, "<div class=k><img class=logo src=\"" . sm_logo('beyaz') . "\"><p>" . sm_h($v['kullanim']) . "</p><b>" . sm_h($v['site']) . "</b><span>Atölyemizde kişiye özel hazırlanır</span></div>");
}

/** HTML -> JPG (Chromium komut satiri, ekran goruntusu). */
function sm_render(string $html, int $w, int $h, string $hedef): void {
  $ch = sm_chromium(); if ($ch === '') throw new RuntimeException('tasarım aracı (Chromium) yok');
  $dir = dirname($hedef) . '/html'; if (!is_dir($dir)) @mkdir($dir, 0770, true);
  $ev = sm_dizin('.chrome'); $f = $dir . '/' . pathinfo($hedef, PATHINFO_FILENAME) . '.html'; $png = $dir . '/' . pathinfo($hedef, PATHINFO_FILENAME) . '.png';
  file_put_contents($f, $html); @unlink($png);
  $cmd = [$ch, '--headless=new', '--no-sandbox', '--disable-gpu', '--hide-scrollbars', '--allow-file-access-from-files', '--no-first-run', '--disable-extensions',
    '--user-data-dir=' . $ev . '/profil', '--window-size=' . $w . ',' . $h, '--virtual-time-budget=4000', '--screenshot=' . $png, sm_url($f)];
  $env = ['HOME' => $ev, 'XDG_CONFIG_HOME' => $ev, 'XDG_CACHE_HOME' => $ev, 'PATH' => '/usr/bin:/bin'];
  $p = proc_open($cmd, [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', $ev . '/son-hata.log', 'w']], $pipes, null, $env);
  if (!is_resource($p)) throw new RuntimeException('tasarım aracı çalışmadı');
  $t0 = time();
  while (($s = proc_get_status($p))['running']) { if (time() - $t0 > 60) { proc_terminate($p, 9); break; } usleep(100000); }
  proc_close($p);
  $im = is_file($png) ? @imagecreatefrompng($png) : false;
  if (!$im) throw new RuntimeException('tasarım resme çevrilemedi');
  imagejpeg($im, $hedef, 90); @unlink($png);
}

/**
 * Paketin tum tasarimlarini ve videosunu uretir (fotograflar indirilmis olmali). Chromium yoksa basit cerceve.
 * medya: gonderi[] (bento, editoryal), kare[], pin[], story[] (her kullanilan foto), video
 */
function sm_tasarim_uret(PDO $pdo, int $id): array {
  @set_time_limit(300);
  $p = sm_paket($pdo, $id); $u = $p['urun']; $dir = sm_dizin((string)$id);
  $kaynak = array_map(static fn($f) => $dir . '/kaynak/' . $f, (array)($p['medya']['kaynak'] ?? []));
  if (!$kaynak) throw new RuntimeException('fotoğraf yok');
  $ek = sm_tasarim_yazilari($u, $p['ek'], count($kaynak));
  $R = sm_renkler(); $site = preg_replace('#^https?://#', '', sm_magaza_url());
  $temel = ['ad' => (string)$u['ad'], 'kullanim' => sm_kullanim(), 'site' => $site, 'cipler' => (array)$ek['ozellikler']];
  $kul = []; foreach ($kaynak as $i => $k) if (!empty($ek['fotolar'][$i]['kullan'])) $kul[$i] = $k;
  if (!$kul) $kul = [0 => $kaynak[0]];
  $ana = reset($kul); $ikinci = array_values($kul)[1] ?? $ana;
  foreach (glob($dir . '/{gonderi,kare,pin,story,v}-*.jpg', GLOB_BRACE) ?: [] as $eski) @unlink($eski); // uretilmis dosyalar (kaynak fotograflar kalir)
  $m = ['kaynak' => $p['medya']['kaynak'], 'gonderi' => [], 'kare' => [], 'pin' => [], 'story' => []];
  $tasarim = sm_chromium() !== '';
  if ($tasarim) {
    sm_render(sm_sablon_bento(array_merge($temel, ['renk' => $R['bento'], 'foto' => [$ana, $ikinci]])), 1080, 1350, $dir . '/gonderi-01.jpg'); $m['gonderi'][] = 'gonderi-01.jpg';
    sm_render(sm_sablon_editoryal(array_merge($temel, ['renk' => $R['editoryal'], 'foto' => [$ana]])), 1080, 1350, $dir . '/gonderi-02.jpg'); $m['gonderi'][] = 'gonderi-02.jpg';
    sm_render(sm_sablon_kare(array_merge($temel, ['renk' => $R['bento'], 'foto' => [$ana]])), 1080, 1080, $dir . '/kare-01.jpg'); $m['kare'][] = 'kare-01.jpg';
    [$kisa, $alt] = sm_ad_parcala((string)$u['ad']);
    sm_render(sm_sablon_story(array_merge($temel, ['renk' => $R['story'], 'foto' => [$ana], 'baslik' => $kisa, 'alt' => $alt]), 1000, 1500), 1000, 1500, $dir . '/pin-01.jpg'); $m['pin'][] = 'pin-01.jpg';
    $n = 0;
    foreach ($kul as $i => $k) {
      $y = $ek['fotolar'][$i]; $n++;
      $f = sprintf('story-%02d.jpg', $n);
      sm_render(sm_sablon_story(array_merge($temel, ['renk' => $R['story'], 'foto' => [$k], 'baslik' => (string)$y['b'], 'alt' => (string)$y['a'], 'cipler' => $n === 1 ? $temel['cipler'] : []])), 1080, 1920, $dir . '/' . $f);
      $m['story'][] = $f;
    }
    sm_render(sm_sablon_kapanis($temel), 1080, 1920, $dir . '/v-son.jpg');
  } else { // B plani: basit cerceve
    sm_cerceve($ana, 1080, 1350, $dir . '/gonderi-01.jpg'); $m['gonderi'][] = 'gonderi-01.jpg';
    sm_cerceve($ana, 1080, 1080, $dir . '/kare-01.jpg'); $m['kare'][] = 'kare-01.jpg';
    sm_cerceve($ana, 1000, 1500, $dir . '/pin-01.jpg'); $m['pin'][] = 'pin-01.jpg';
    $n = 0;
    foreach ($kul as $i => $k) { $n++; $y = $ek['fotolar'][$i]; $f = sprintf('story-%02d.jpg', $n);
      sm_cerceve($k, 1080, 1920, $dir . '/' . $f, static function (\GdImage $c, int $W, int $H) use ($y) { sm_bant($c, $W, $H, trim($y['b'] . ' ' . $y['a'])); }); $m['story'][] = $f; }
    sm_kapanis($ana, $dir . '/v-son.jpg', $u);
  }
  $kp = imagescale(sm_resim_ac($dir . '/' . $m['gonderi'][0]), 288, 360, IMG_BILINEAR_FIXED); if ($kp) imagejpeg($kp, $dir . '/kapak.jpg', 82);
  $m['video'] = sm_video_slayt($dir, array_map(static fn($f) => $dir . '/' . $f, $m['story']), $dir . '/v-son.jpg');
  $m['tasarim'] = $tasarim; $m['uretim'] = date('Y-m-d H:i');
  $pdo->prepare('UPDATE sosyal_paket SET medya = ?, ek = ? WHERE id = ?')->execute([json_encode($m, JSON_UNESCAPED_UNICODE), json_encode($ek, JSON_UNESCAPED_UNICODE), $id]);
  return $m;
}

/** Story slaytlarindan video: her slayt 3.2 sn hafif yakinlasma/uzaklasma, kaydirarak gecis, sonda kapanis karti. */
function sm_video_slayt(string $dir, array $slayt, string $son): ?string {
  $ff = sm_ffmpeg(); if ($ff === '' || !$slayt) return null;
  $girdi = array_merge(array_slice($slayt, 0, 6), [$son]);
  $D = 3.2; $X = 0.6; $n = count($girdi); $toplam = round($n * $D - ($n - 1) * $X, 2); $kadr = (int)($D * 30);
  $arg = [];
  foreach ($girdi as $g) array_push($arg, '-loop', '1', '-framerate', '30', '-t', (string)$D, '-i', $g);
  $muzik = glob(sm_dizin('muzik') . '/*.mp3') ?: [];
  if ($muzik) array_push($arg, '-i', $muzik[array_rand($muzik)]); else array_push($arg, '-f', 'lavfi', '-t', (string)$toplam, '-i', 'anullsrc=r=44100:cl=stereo');
  $fz = [];
  foreach ($girdi as $i => $_) {
    if ($i === $n - 1) { $fz[] = "[$i:v]scale=1080:1920,setsar=1,format=yuv420p[v$i]"; continue; }
    $z = $i % 2 ? "1.04-0.04*on/$kadr" : "1+0.04*on/$kadr";
    $fz[] = "[$i:v]scale=2160:3840,zoompan=z='$z':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d=1:s=1080x1920:fps=30,setsar=1,format=yuv420p[v$i]";
  }
  $s = 'v0';
  for ($i = 1; $i < $n; $i++) { $fz[] = "[$s][v$i]xfade=transition=" . ($i === $n - 1 ? 'fade' : 'slideleft') . ":duration=$X:offset=" . round($i * ($D - $X), 2) . "[x$i]"; $s = "x$i"; }
  $fz[] = "[$n:a]atrim=0:$toplam,afade=t=out:st=" . max(0, $toplam - 1.5) . ":d=1.5[a]";
  $gecici = $dir . '/video.tmp.mp4';
  $cmd = array_merge([$ff, '-hide_banner', '-loglevel', 'error', '-y'], $arg, ['-filter_complex', implode(';', $fz), '-map', "[$s]", '-map', '[a]',
    '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20', '-pix_fmt', 'yuv420p', '-r', '30', '-c:a', 'aac', '-b:a', '128k', '-shortest', '-movflags', '+faststart', '-t', (string)$toplam, $gecici]);
  $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
  if (!is_resource($p)) throw new RuntimeException('video aracı çalışmadı');
  stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
  if (proc_close($p) !== 0 || !is_file($gecici) || filesize($gecici) < 10000) { error_log('sosyal video: ' . mb_substr($err, 0, 400)); throw new RuntimeException('video üretilemedi'); }
  rename($gecici, $dir . '/video.mp4');
  return 'video.mp4';
}

/** Ahmet'in duzelttigi tasarim yazilarini kaydeder (ozellikler, foto basina baslik/alt/kullan) ve tasarimlari yeniden uretir. */
function sm_tasarim_kaydet(PDO $pdo, int $id, array $d): array {
  $p = sm_paket($pdo, $id); $ek = $p['ek']; $n = count((array)($p['medya']['kaynak'] ?? []));
  $kirp = static fn($s, $l) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$s)), 0, $l);
  $ek['ozellikler'] = array_slice(array_values(array_filter(array_map(static fn($x) => $kirp($x, 28), (array)($d['ozellikler'] ?? [])))), 0, 4);
  $f = [];
  foreach (array_slice((array)($d['fotolar'] ?? []), 0, $n) as $x) $f[] = ['b' => $kirp($x['b'] ?? '', 40), 'a' => $kirp($x['a'] ?? '', 60), 'kullan' => !empty($x['kullan'])];
  $ek['fotolar'] = $f;
  $pdo->prepare('UPDATE sosyal_paket SET ek = ? WHERE id = ?')->execute([json_encode($ek, JSON_UNESCAPED_UNICODE), $id]);
  sm_tasarim_uret($pdo, $id);
  sm_kontrol_hepsi($pdo, $id);
  return sm_paket($pdo, $id);
}
/** Tasarim yazilarinin denetimi: sayilar urun bilgisinde gecmeli, renk kurali ayni. */
function sm_tasarim_kontrol(array $u, array $ek): array {
  $o = []; $bilgi = sm_kucuk(($u['ad'] ?? '') . ' ' . ($u['aciklama'] ?? '') . ' ' . ($ek['renkler'] ?? ''));
  $yazilar = array_merge((array)($ek['ozellikler'] ?? []), ...array_map(static fn($f) => [(string)($f['b'] ?? ''), (string)($f['a'] ?? '')], (array)($ek['fotolar'] ?? [])));
  foreach ($yazilar as $y) {
    $k = sm_kucuk((string)$y); if ($k === '') continue;
    if (preg_match_all('/\d+/u', $k, $m)) foreach ($m[0] as $sayi) if (!preg_match('/(?<!\d)' . $sayi . '(?!\d)/', $bilgi)) $o[] = "\"$y\": $sayi ürün bilgisinde geçmiyor";
    foreach (SM_RENKLER as $r) { $re = '/(?<![\p{L}])' . preg_quote($r, '/') . (mb_strlen($r) <= 4 ? '(?![\p{L}])' : '') . '/u'; if (preg_match($re, $k) && !preg_match('/(?<![\p{L}])' . preg_quote($r, '/') . '/u', $bilgi)) $o[] = "\"$y\": \"$r\" ürün bilgisinde yok"; }
  }
  return array_values(array_unique($o));
}
