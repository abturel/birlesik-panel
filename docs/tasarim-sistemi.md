# KY Home Atölye — tasarım sistemi (renk sistemi v2, 04.12.2026)

Tek kaynak: `icerik/assets/ui/ortak.css` (değişkenler + temel bileşenler). Sayfa CSS'lerinde **sabit renk yazılmaz**, değişken kullanılır.
Eski modüller için uyum katmanı: `icerik/assets/ui/eski-uyum.css` (bölüm 8).

Neden değişti: Ahmet — "Her şey çok kırmızı, her şey uyarı gibi; sayfalar farklı farklı görünmesin." Panel uzun saat bakılan bir iş aracı:
zemin ve metin nötr, tek marka vurgusu, anlam renkleri yalnız küçük işaretlerde.

## 1. Renkler

### Marka (tek vurgu)
| Değişken | Değer | Kullanım |
|---|---|---|
| `--marka` | `#6b2d4c` mürdüm | Birincil düğme, seçili menü yazısı/ikonu, bağlantı, seçili kutu, ilerleme çubuğu. Beyazda 10:1 |
| `--marka-koyu` | `#55233c` | Birincil düğme hover/basılı |
| `--marka-50` | `#f5eef1` | Seçili menü satırı zemini (tek yer) |
| `--marka-100` | `#eadde3` | İnce seçili kenar |
| `--marka-200` | `#d6bfca` | Sabitlenmiş satır çerçevesi |

Gerekçe: eski bordo-gül (`#9b2445`, ton 343°, doygunluk %62) kırmızıya ve "gecikti" rengine çok yakındı; her vurgu uyarı gibi okunuyordu.
Mürdüm aynı aileden (KY Home bordo/gül kimliği korunur) ama daha olgun, az doygun ve morumsu (ton ~330°); kırmızıdan açıkça ayrışır.

### Nötr (sıcak taş grisi — krem değil)
| Değişken | Değer | Kullanım |
|---|---|---|
| `--zemin` | `#f7f6f4` | Sayfa zemini |
| `--zemin-2` | `#f1efec` | Hover, sekme sayacı, ikincil düğme (`dg--yumusak`), çip |
| `--zemin-3` | `#e9e6e2` | Basılı, pasif düğme, boş ilerleme izi |
| `--yuzey` | `#ffffff` | Kart, tablo/liste kutusu, giriş alanı, sol menü |
| `--cizgi` | `#e7e4e0` | Kart/satır çizgisi |
| `--cizgi-2` | `#d4d0cb` | Giriş ve düğme kenarı |
| `--yazi` | `#1c1917` | Metin (16:1) |
| `--yazi-2` | `#44403c` | İkincil metin (10:1) |
| `--soluk` | `#6b6560` | Açıklama, etiket (zeminde 5.3:1, beyazda 5.7:1) |

### Anlam (aciliyet / durum)
| Anlam | Metin | Açık zemin | Kenar/çizgi | Ne zaman |
|---|---|---|---|---|
| Gecikti | `--gec #b42318` | `--gec-50 #fef3f2` | `--gec-200 #f6c9c4` | Teslim tarihi geçmiş ve hazır değil. **Kırmızının tek kullanımı** (+ hata mesajı, silme) |
| Bugün / yakın | `--bugun #8a4b08` | `--bugun-50 #fdf5e6` | `--bugun-cizgi #d4891c` | Bugün, yarın, ≤ 2 gün; "çok acil" öncelik; müşteri notu |
| Bu hafta / bilgi | `--yarin #475467` | `--yarin-50 #f1f3f6` | `--yarin-200 #d5dbe3` | 3–7 gün; bilgi mesajı |
| Tamam | `--tamam #1e6b45` | `--tamam-50 #ebf5ef` | `--tamam-200 #bfdccb` | Bitti, kargoya hazır, başarılı |

Tüm metin/zemin çiftleri AA (≥ 4.5:1): gec 6.0, bugun 6.3, yarin 6.9, tamam 5.8.

### Koyu monitör (`monitor.css`, aynı sistemin koyu karşılığı)
`--m-zemin #141312` · `--m-kart #1f1d1b` · `--m-cizgi #34312e` · `--m-yazi #f5f3f0` · `--m-soluk #b9b4ae` (8.2:1) · `--m-soluk-2 #8f8a84` (4.9:1)
· `--m-marka #d6a4bd` · `--m-gec #f28b82` · `--m-bugun #e8b04a` · `--m-yarin #a9b8c9` · `--m-tamam #6fcf97` (hepsi kartta ≥ 7:1).
Her anlam renginin `-zemin` karşılığı %12–16 saydam (rozet ve çip zemini). Satır zemini boyanmaz.

## 2. Aciliyet kuralları
1. **Satır/kart arka planı renkle boyanmaz.** Anlam yalnız: 3 px sol kenar (monitörde 8 px) + küçük rozet + rozet yazısı.
2. Kırmızı yalnız gerçekten gecikmiş iş: `sp--gec` (siparişler), `.sat.gec` (monitör), `pk--gec` (personel), `cip--gec`/`rz--gec` rozet. Dolu kırmızı rozet yok; açık zemin + kırmızı yazı + ince kenar.
3. ≤ 2 gün ve "çok acil": amber sol kenar (`sp--0`, `.sat.sev0`) + amber rozet (`rz--yakin`, `cip--bugun`).
4. 3–7 gün: kenar yok, mavi-gri rozet (`rz--hafta`). 7+ gün: nötr rozet (`rz--sonra`).
5. Sayaçlar (menü, sekme): nötr; yalnız "gecikmiş" sayısı kırmızı yazı (`sayac--gec`). Seçili koyu sekmede sayaç beyaz zemin + koyu yazı.
6. Monitör üst özetindeki "acil" sayısı ≤ 2 günü sayar → amber, kutu boyanmaz.

Rozet sınıfları (siparisler.php `$rozet`): `rz--gec` · `rz--yakin` · `rz--hafta` · `rz--sonra` · `rz--tamam` · `rz--yok`. Eski adlar (`rz--kirmizi/turuncu/mavi`) CSS'te yeni anlamlarıyla takma ad olarak duruyor.

## 3. Tipografi
- Aile: `--font` Segoe UI Variable Text → system-ui → Roboto; başlık `--font-baslik` (Display). Web fontu yok.
- Ölçek: `--fs-xs 12` · `--fs-sm 13` · `--fs 14.5` (gövde) · `--fs-md 16` · `--fs-lg 20` · `--fs-xl 26` (sayfa başlığı) · `--fs-2xl 34`.
- Ağırlık: 400 gövde, 600 düğme/etiket, 650 başlık. 800–900 kullanılmaz.
- Rakamlar tablo hizalı (`font-feature-settings: "tnum"`). Kod/sipariş no: ui-monospace.

## 4. Boşluk, köşe, gölge
- Boşluk 4'lü: `--b1 4` `--b2 8` `--b3 12` `--b4 16` `--b5 20` `--b6 24` `--b8 32` `--b10 40`.
- Köşe: `--k-sm 10` (giriş), `--k 14` (kutu), `--k-lg 20` (kart), `--hap` (düğme, çip).
- Gölge: yalnız `--golge` (çok hafif, nötr). Renkli gölge yok; birincil düğmede 1 px nötr gölge.
- Dokunma hedefi ≥ 44 px.

## 5. Bileşenler (ortak.css / kabuk.css)
- Düğme `.dg` (beyaz, gri kenar; hover `--zemin-2`), `.dg--ana` (mürdüm), `.dg--yumusak` (taş grisi, ikincil eylem), `.dg--sade`, boyut `--kucuk/--buyuk/--ikon`.
- Çip `.cip` + `--gec/--bugun/--yarin/--tamam/--marka`.
- Sekme `.sekme button` (beyaz hap; seçili = koyu metin rengi `--yazi`, marka değil).
- Liste kutusu: beyaz `--yuzey`, `--cizgi` kenar, `--k` köşe (siparişler listesi).
- Menü: sol menü beyaz, seçili satır `--marka-50` + mürdüm yazı.
- Form alanı `.alan` / input: beyaz, `--cizgi-2` kenar, odakta mürdüm kenar + `--odak` halkası.
- Pasif birincil düğme: `--zemin-3` zemin + `--soluk` yazı (soluk pembe değil).

## 6. Yapılmaması gerekenler
- Satır, kart, panel zeminini kırmızı/turuncu/pembe boyamak.
- Kırmızıyı "yakında", "yarın", "hazır", "seçili" için kullanmak.
- Dolu kırmızı rozet; renkli (marka) gölge; büyük alanda `--marka-50` pembe zemin.
- Sayfa CSS'inde `#fff`, `#9b2445` gibi sabit renk (yalnız marka üstündeki beyaz yazı `#fff` serbest).
- Mor/mavi SaaS vurgusu, emoji ile durum gösterme, Google Fonts.
- Ürün renklerini (folyo noktası, etiket önizleme `.et-on`) sistem rengine çevirmek — onlar ürünün gerçek rengidir.

## 7. Değişen dosyalar (v2)
ortak.css, kabuk.css (ana sayfa + kabuk), siparisler.css, personel.css, monitor.css, ikas-urunler.css (folyo-turler.php da bunu kullanır),
ikas.php ve monitor_ayar.php satır içi stil, login.php (artık ortak.css'i yükler), siparisler.php (rozet sınıfları + `sp--gec` + açıklama metni),
monitor.php (gecikmiş satıra `gec` sınıfı). moduller.php kabuk.css'i kullanır, ayrı değişiklik gerekmedi.

## 8. Eski sayfalar — eski-uyum.css ekleme listesi

**Nasıl:** her eski sayfanın `<head>`'inde, kendi `<style>`/`<link>`'lerinden **sonra**, `</head>`'ten hemen önce tek satır:
```html
<link rel="stylesheet" href="/birlesik/icerik/assets/ui/eski-uyum.css?v=1">
```
Yol PHP sayfalarında `ky_app_url('assets/ui/eski-uyum.css')` ile kurulmalı (canlıda alt klasör farklı). Statik .html'lerde göreli yol (`../../assets/ui/eski-uyum.css`).
Önerilmeyen yol: ac.php çerçevesinden aynı kökene JS ile enjekte etmek — sayfa önce eski renkle açılıp sonra değişir (titreme), çerçevesiz açılışta (doğrudan URL, telefon) hiç çalışmaz.
`html:root` özgüllüğü sayesinde sayfa gövdesinin içindeki geç `<style>` blokları (atolye/index.php 7603. satır gibi) değişkenleri geri ezemez.

| Sayfa | Ekleme | Dikkat |
|---|---|---|
| modules/atolye/index.php (klasik sipariş, 425 KB) | `</head>` (2174. satır) öncesi | Gövdede 5 ayrı `<style>` var; `.btn` köşeleri hap olur, düğme sığmazlığına bak. Google Fonts `<link>`'i (Inter) kaldırılabilir |
| modules/atolye/kargo.php | `</head>` öncesi | Eski-uyum içinde kargoya özel kurallar var ("Hazır" kırmızı değil, bantlar 3 px). Sütun başlığındaki renkli daire emojileri markup'ta, CSS ile değişmez. 390 px'te yatay kaydırma önceden de var (sw 543) |
| modules/atolye/odemeler.php | `</head>` öncesi | Gecikmiş ödeme kırmızısı korunur (doğru anlam) |
| modules/atolye/ayarlar.php | `</head>` öncesi | --mor/--mor2 → mürdüm |
| modules/atolye/personel.php (klasik) | `</head>` öncesi | Telefon; 390 px kontrol |
| modules/atolye/duyurular_yonet.php | `</head>` öncesi | — |
| modules/atolye/uretim/* | her sayfanın `</head>` öncesi | Önce hangi :root adlarını kullandığına bak |
| modules/folyo-kesim/index.php | `style.css` link'inden sonra | `.roll-preview`, `.template-thumb`, editör sahnesi ve SVG'lere kural yok; `--ky-bg` editör sahne zeminini taş grisine çevirir (SVG'nin kendisi beyaz kalır) |
| modules/etiket/index.php (krem/altın) | `fonts/fonts.css` ve `<style>`'dan sonra | `--gold` bilerek eşlenmedi (ürün rengi). Etiket önizleme/kanvas JS ile çizer; CSS değişkeni okuyorsa önizlemeyi mutlaka elle kontrol et |
| modules/etiket-studyo/index.php | `style.css`'ten sonra | --ky-* zaten destekleniyor |
| modules/odeme-takvimi/index.php | `style.css`'ten sonra | — |
| modules/uretim-otomasyonu/index.php | `style.css`'ten sonra | Sabit renkli (değişkensiz); yalnız yazı/zemin/form/düğme uyar |
| modules/urun-asistani/index.php | `style.css`'ten sonra | — |
| modules/pinterest/index.php | `</head>` öncesi | --rose → mürdüm |
| modules/ikas/index.html (1,6 MB) | `</head>` öncesi, göreli yol | Fraunces serif başlıkları kalır |
| modules/blog/index.html, meta/index.html, pazaryeri/index.html | `</head>` öncesi | — |
| modules/trendyol/urun-duzenleyici.html | `</head>` öncesi | --warn kırmızı-gül idi → amber |
| **modules/trendyol/panel-v2.html** | **EKLEME** | Koyu tema; `--bg` çakışır, sayfa bozulur |
| **modules/atolye/monitor.php** (eski monitör) | **EKLEME** | Koyu ekran |
| icerik/ikas.php, ikas-urunler.php, folyo-turler.php, monitor_ayar.php, moduller.php, login.php | Gerekmez | Yeni sistemde (ortak.css) |

Her eklemeden sonra: sayfa 200, 1440 ve 390 px ekran görüntüsü, çizim/önizleme alanı değişmemiş mi, yatay taşma.
Kanıt: `tasarim/ekran/gercek/renk-eski-uyum-*.png` (enjekte) ve `*-ham.png` (önce).
