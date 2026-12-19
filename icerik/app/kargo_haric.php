<?php
/** Yurtici gonderisi acilmis siparisleri listelerden dusurme (app/kargo.php'nin hafif parcasi; ana_veri ve eski siparis API'si kullanir). */
function kg_tablo_var(PDO $pdo): bool {
  static $var = null;
  if ($var === null) { try { $var = (bool)$pdo->query("SHOW TABLES LIKE 'kargo_gonderi'")->fetchColumn(); } catch (Throwable $e) { $var = false; } }
  return $var;
}
/** Listelerden dusurme kosulu (siparisler s): aktif Yurtici gonderisi olanlar. Tablo yoksa (migration uygulanmadan) bos. */
function kg_liste_haric_sql(PDO $pdo, string $takma = 's'): string {
  return kg_tablo_var($pdo) ? " AND NOT EXISTS (SELECT 1 FROM kargo_gonderi kg WHERE kg.siparis_id = $takma.id AND kg.durum = 'aktif')" : '';
}
