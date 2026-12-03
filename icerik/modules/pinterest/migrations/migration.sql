-- KY Home OS — Pinterest Otomasyon Modülü
-- Kurulum: bu dosyayı veritabanına ELLE çalıştır (README kuralı gereği migration'lar otomatik çalışmaz).
-- Zaten çalıştırdıysan tekrar çalıştırmak güvenlidir (IF NOT EXISTS / ON DUPLICATE KEY kullanılıyor).

CREATE TABLE IF NOT EXISTS pinterest_settings (
  id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  sitemap_url VARCHAR(500) DEFAULT NULL,
  exclude_url_pattern VARCHAR(300) DEFAULT NULL COMMENT 'ör: /blog/|/kategori/|/sayfa/ — sitemap içindeki ürün olmayan linkleri elemek için regex parçası',
  board_id VARCHAR(80) DEFAULT NULL,
  board_title VARCHAR(160) DEFAULT NULL,
  daily_min TINYINT UNSIGNED NOT NULL DEFAULT 3,
  daily_max TINYINT UNSIGNED NOT NULL DEFAULT 5,
  post_hour_start TINYINT UNSIGNED NOT NULL DEFAULT 9,
  post_hour_end TINYINT UNSIGNED NOT NULL DEFAULT 21,
  designed_image_enabled TINYINT(1) NOT NULL DEFAULT 0,
  min_repin_days INT UNSIGNED NOT NULL DEFAULT 21 COMMENT 'aynı ürün bu kadar gün geçmeden tekrar sıraya girmez',
  notify_email VARCHAR(160) DEFAULT 'destek@kyhome.com.tr',
  client_id VARCHAR(120) DEFAULT NULL,
  client_secret_enc TEXT DEFAULT NULL,
  access_token_enc TEXT DEFAULT NULL,
  refresh_token_enc TEXT DEFAULT NULL,
  token_expires_at DATETIME DEFAULT NULL,
  oauth_state VARCHAR(64) DEFAULT NULL,
  last_generate_date DATE DEFAULT NULL,
  last_error TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO pinterest_settings (id) VALUES (1);

CREATE TABLE IF NOT EXISTS pinterest_products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_url VARCHAR(500) NOT NULL,
  title VARCHAR(300) DEFAULT NULL,
  image_url VARCHAR(500) DEFAULT NULL,
  description TEXT DEFAULT NULL,
  pin_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_pinned_at DATETIME DEFAULT NULL,
  first_seen_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_product_url (product_url(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pinterest_pins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT DEFAULT NULL,
  keywords VARCHAR(400) DEFAULT NULL,
  image_url VARCHAR(500) NOT NULL COMMENT 'düz ürün görseli ya da tasarlanmış (metin bindirilmiş) görsel',
  is_designed TINYINT(1) NOT NULL DEFAULT 0,
  board_id VARCHAR(80) DEFAULT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'taslak' COMMENT 'taslak | onaylandı | yayınlandı | hata',
  scheduled_at DATETIME NOT NULL,
  approved_at DATETIME DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  pinterest_pin_id VARCHAR(64) DEFAULT NULL,
  error_message TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status_sched (status, scheduled_at),
  KEY idx_product (product_id),
  CONSTRAINT fk_pin_product FOREIGN KEY (product_id) REFERENCES pinterest_products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Merkezi AI Motoru'na yeni görev: Pinterest pin metni (başlık+açıklama+anahtar kelime, JSON döner)
-- Ahmet, Ayarlar > Prompt Merkezi'nden bu görevin sağlayıcısını/modelini istediği zaman değiştirebilir.
INSERT IGNORE INTO ai_tasks
  (task_key, title, task_type, provider_slug, model_name, temperature, max_tokens, is_active, system_prompt, user_template)
VALUES (
  'pinterest_pin',
  'Pinterest Pin Metni',
  'text',
  'openai',
  'gpt-4o-mini',
  0.7,
  500,
  1,
  'Sen KY Home (söz/nişan hediye atölyesi) için Pinterest pin metni yazan bir SEO uzmanısın. Görevin: verilen ürün bilgisinden Pinterest\'te arama trafiği çekecek bir pin başlığı, açıklaması ve anahtar kelime listesi üretmek.\nKurallar:\n- SADECE geçerli JSON döndür, başka hiçbir metin ekleme: {"title":"...","description":"...","keywords":"..."}\n- title: en fazla 90 karakter, arama terimi içeren, cazip ama abartısız.\n- description: 150-350 karakter, doğal cümle, en az 2-3 anahtar kelime/kelime öbeği geçsin (ör. söz hediyesi, nişan buketi, kişiye özel), sonunda hafif bir çağrı (ör. "Detaylar için tıkla") olabilir.\n- keywords: virgülle ayrılmış 5-8 adet Türkçe arama terimi.\n- Her çağrıda daha önce üretilenlerden FARKLI bir açı/kelime seç (aşağıda "önceki_varyasyonlar" varsa onları tekrarlama) — Pinterest\'in "fresh pin" kuralı gereği aynı görsele her seferinde birebir aynı metni yazma.\n- Emoji kullanma. Fiyat/indirim uydurma. Sadece verilen bilgiyi kullan.',
  'Ürün başlığı: {{title}}\nÜrün açıklaması: {{description}}\nÜrün linki: {{url}}\nÖnceki varyasyonlar (varsa, TEKRARLAMA): {{previous_variations}}'
);
