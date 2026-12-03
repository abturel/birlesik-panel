<?php
// Eski /siparisler/... adreslerini yeni yere (icerik/modules/atolye/...) 301 ile yonlendirir.
// Gizli bilgi icermez; yonlendirme kendi dizinine gore hesaplanir.
$p = ltrim((string)($_GET['p'] ?? ''), '/');
unset($_GET['p']);
if (preg_match('#(^|/)\.\.(/|$)#', $p) || strpos($p, "\0") !== false || preg_match('#^[a-z][a-z0-9+.-]*:#i', $p) || strpos($p, '\\') !== false) {
    http_response_code(400); exit;
}
$kok = rtrim(str_replace('\\', '/', dirname(dirname((string)$_SERVER['SCRIPT_NAME']))), '/');
$qs = http_build_query($_GET);
header('Location: ' . $kok . '/icerik/modules/atolye/' . $p . ($qs !== '' ? '?' . $qs : ''), true, 301);
exit;
