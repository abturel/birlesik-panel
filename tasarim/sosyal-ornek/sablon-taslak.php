<?php
$d = __DIR__;
$u = ['ad' => 'Şakayık Buketi 3’lü Set', 'alt' => 'Katlı & Cam Sunumluk', 'cip' => ['160 çikolata', '2 anne gülü', 'İsim & tarih baskılı'], 'kullanim' => 'Söz · Nişan · İsteme'];
$css = static fn(string $ac, string $zem, string $yazi) => "@font-face{font-family:O;src:url(Outfit.ttf)}*{box-sizing:border-box;margin:0;padding:0}html,body{width:var(--w);height:var(--h);overflow:hidden}
body{font-family:O,sans-serif;background:$zem;color:$yazi;--ac:$ac;-webkit-font-smoothing:antialiased}
.f{background-size:cover;background-position:center;border-radius:28px}
.cip{display:inline-block;padding:12px 22px;border-radius:99px;font-size:26px;font-weight:500;letter-spacing:.2px}
.logo{height:var(--lh);display:block}";
$sayfa = static function (string $ad, int $w, int $h, string $stil, string $govde) use ($d) {
  file_put_contents("$d/$ad.html", "<!doctype html><html lang=tr><head><meta charset=utf-8><style>:root{--w:{$w}px;--h:{$h}px}$stil</style></head><body>$govde</body></html>");
};
$cip = static fn(array $c, string $cls) => implode('', array_map(static fn($x) => "<span class='cip $cls'>$x</span>", $c));

/* 1) BENTO 4:5 — lacivert */
$s = $css('#000058', '#F3F1EC', '#14142B') . "
.g{position:absolute;inset:36px;display:grid;grid-template-columns:600px 1fr;grid-template-rows:800px 1fr;gap:16px}
.ana{grid-row:1}.sag{display:grid;grid-template-rows:522px 1fr;gap:16px}
.kart{background:var(--ac);color:#fff;border-radius:28px;padding:30px;display:flex;flex-direction:column;justify-content:space-between}
.kart b{font-size:40px;font-weight:600;line-height:1.05}.kart small{font-size:24px;opacity:.8;font-weight:300}
.alt{grid-column:1/3;background:#fff;border-radius:28px;padding:36px 40px;display:flex;flex-direction:column;justify-content:space-between}
h1{font-size:64px;font-weight:600;line-height:1.02;letter-spacing:-1px}h2{font-size:32px;font-weight:300;margin-top:8px;color:#55556a}
.c1{background:#F3F1EC;color:#14142B}.ayak{display:flex;justify-content:space-between;align-items:center}
.ayak span{font-size:28px;font-weight:500;color:var(--ac)}.logo{--lh:96px}";
$sayfa('t1-bento', 1080, 1350, $s, "<div class=g><div class='f ana' style='background-image:url(r1.jpg)'></div>
<div class=sag><div class=f style='background-image:url(r2.jpg)'></div><div class=kart><small>{$u['kullanim']}</small><b>Kişiye<br>özel</b></div></div>
<div class=alt><div><h1>{$u['ad']}</h1><h2>{$u['alt']}</h2></div><div>{$cip($u['cip'],'c1')}</div><div class=ayak><img class=logo src=logo-siyah.png><span>kyhome.com.tr</span></div></div></div>");

/* 2) EDITORYAL 4:5 — gul kurusu zemin */
$s = $css('#8E3B4E', '#8E3B4E', '#fff') . "
.ust{position:absolute;left:60px;right:60px;top:26px;display:flex;justify-content:space-between;align-items:center}
.ust span{font-size:26px;letter-spacing:4px;font-weight:500;text-transform:uppercase;opacity:.9}.logo{--lh:76px}
.foto{position:absolute;left:120px;top:122px;width:840px;height:1120px;background:#fff;padding:14px;border-radius:6px;transform:rotate(-1.2deg);box-shadow:0 30px 60px rgba(0,0,0,.25)}
.foto div{width:100%;height:100%;background-size:cover;background-position:center;border-radius:2px}
.rozet{position:absolute;right:70px;top:150px;width:190px;height:190px;border-radius:50%;background:#fff;color:var(--ac);display:grid;place-items:center;text-align:center;font-size:30px;font-weight:600;line-height:1.05;transform:rotate(8deg)}
.alt{position:absolute;left:60px;right:60px;bottom:26px;display:flex;justify-content:space-between;align-items:baseline}
.alt b{font-size:46px;font-weight:600}.alt span{font-size:26px;opacity:.85}";
$sayfa('t2-editoryal', 1080, 1350, $s, "<div class=ust><img class=logo src=logo-beyaz.png><span>{$u['kullanim']}</span></div>
<div class=foto><div style='background-image:url(r1.jpg)'></div></div><div class=rozet>Kişiye<br>özel</div>
<div class=alt><b>{$u['ad']}</b><span>kyhome.com.tr</span></div>");

/* 3) STORY 9:16 — siyah minimal */
$story = static function (string $foto, string $baslik, string $altb, array $cipler, string $cta, string $ac) use ($css, $cip) {
  $s = $css($ac, '#F5F4F1', '#111') . "
  .logo{--lh:120px;margin:56px auto 0}.foto{position:absolute;left:60px;top:220px;width:960px;height:1280px}
  .yazi{position:absolute;left:70px;right:70px;top:1545px}
  h1{font-size:68px;font-weight:600;line-height:1.02;letter-spacing:-1px}h2{font-size:34px;font-weight:300;color:#666;margin-top:10px}
  .cipler{margin-top:26px;display:flex;gap:10px;flex-wrap:wrap}.c1{background:#fff;border:1.5px solid #ddd}
  .cta{position:absolute;left:70px;right:70px;bottom:60px;display:flex;justify-content:space-between;align-items:center}
  .cta b{background:var(--ac);color:#fff;font-size:30px;font-weight:500;padding:18px 34px;border-radius:99px}.cta span{font-size:28px;color:#666}";
  return [$s, "<img class=logo src=logo-siyah.png><div class='f foto' style='background-image:url($foto)'></div>
  <div class=yazi><h1>$baslik</h1>" . ($altb ? "<h2>$altb</h2>" : '') . ($cipler ? "<div class=cipler>{$cip($cipler,'c1')}</div>" : '') . "</div>
  <div class=cta><b>$cta</b><span>Kişiye özel hazırlanır</span></div>"];
};
[$s, $g] = $story('r1.jpg', $u['ad'], $u['alt'], $u['cip'], 'kyhome.com.tr', '#111111'); $sayfa('t3-story', 1080, 1920, $s, $g);
// video slaytlari (story tarzi)
[$s, $g] = $story('r1.jpg', $u['ad'], $u['kullanim'] . ' için', [], 'kyhome.com.tr', '#111111'); $sayfa('v1', 1080, 1920, $s, $g);
[$s, $g] = $story('r3.jpg', 'İsimleriniz ve tarihiniz', 'buket kurdelesine basılır', [], 'kyhome.com.tr', '#111111'); $sayfa('v2', 1080, 1920, $s, $g);
[$s, $g] = $story('r2.jpg', 'Cam kutuda 80 çikolata', 'katlı sunumlukla toplam 160 çikolata', [], 'kyhome.com.tr', '#111111'); $sayfa('v3', 1080, 1920, $s, $g);
[$s, $g] = $story('r4.jpg', '27 etiket tasarımı', 'çikolata etiketinizi siz seçin', [], 'kyhome.com.tr', '#111111'); $sayfa('v3b', 1080, 1920, str_replace('.f{background-size:cover', '.f{background-color:#fff;background-repeat:no-repeat;background-size:contain', $s), $g);
$s = $css('#111', '#111', '#fff') . ".k{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:40px;text-align:center}
.logo{--lh:300px}.k p{font-size:40px;font-weight:300;letter-spacing:6px;text-transform:uppercase;opacity:.8}.k b{font-size:56px;font-weight:600}.k span{font-size:30px;opacity:.7}";
$sayfa('v4', 1080, 1920, $s, "<div class=k><img class=logo src=logo-beyaz.png><p>{$u['kullanim']}</p><b>kyhome.com.tr</b><span>Atölyemizde kişiye özel hazırlanır</span></div>");
echo "ok\n";
