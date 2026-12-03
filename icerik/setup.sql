CREATE TABLE IF NOT EXISTS app_state (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module VARCHAR(80) NOT NULL,
  item_key VARCHAR(120) NOT NULL,
  data_json LONGTEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_module_key (module, item_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_files (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module VARCHAR(80) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  public_url VARCHAR(500) DEFAULT NULL,
  mime_type VARCHAR(120) DEFAULT NULL,
  size_bytes BIGINT UNSIGNED DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_modules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  title VARCHAR(160) NOT NULL,
  description VARCHAR(500) DEFAULT NULL,
  group_name VARCHAR(120) NOT NULL DEFAULT 'Yeni Modüller',
  icon VARCHAR(20) DEFAULT '🧩',
  entry_path VARCHAR(500) NOT NULL,
  version VARCHAR(40) DEFAULT '1.0.0',
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 999,
  is_core TINYINT(1) NOT NULL DEFAULT 0,
  manifest_json LONGTEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS ai_providers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  title VARCHAR(160) NOT NULL,
  provider_type VARCHAR(60) NOT NULL DEFAULT 'openai_compatible',
  base_url VARCHAR(500) DEFAULT NULL,
  endpoint_path VARCHAR(300) DEFAULT NULL,
  api_key_enc LONGTEXT DEFAULT NULL,
  auth_header VARCHAR(120) DEFAULT 'Authorization',
  auth_prefix VARCHAR(40) DEFAULT 'Bearer',
  request_template LONGTEXT DEFAULT NULL,
  response_path VARCHAR(200) DEFAULT NULL,
  settings_json LONGTEXT DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_tasks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_key VARCHAR(100) NOT NULL UNIQUE,
  title VARCHAR(160) NOT NULL,
  task_type VARCHAR(60) NOT NULL DEFAULT 'text',
  provider_slug VARCHAR(80) DEFAULT NULL,
  model_name VARCHAR(160) DEFAULT NULL,
  fallback_provider_slug VARCHAR(80) DEFAULT NULL,
  fallback_model_name VARCHAR(160) DEFAULT NULL,
  system_prompt LONGTEXT DEFAULT NULL,
  user_template LONGTEXT DEFAULT NULL,
  temperature DECIMAL(3,2) DEFAULT 0.40,
  max_tokens INT DEFAULT 1200,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_key VARCHAR(100) DEFAULT NULL,
  provider_slug VARCHAR(80) DEFAULT NULL,
  model_name VARCHAR(160) DEFAULT NULL,
  module VARCHAR(80) DEFAULT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'ok',
  error_message TEXT DEFAULT NULL,
  input_chars INT DEFAULT 0,
  output_chars INT DEFAULT 0,
  response_ms INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO ai_providers (slug,title,provider_type,base_url,endpoint_path,auth_header,auth_prefix,response_path,is_active) VALUES
('openai','OpenAI','openai','https://api.openai.com','/v1/responses','Authorization','Bearer','output_text',1),
('anthropic','Claude / Anthropic','anthropic','https://api.anthropic.com','/v1/messages','x-api-key','','content.0.text',1),
('kie','Kie.ai','custom_http','https://api.kie.ai','','Authorization','Bearer','',1),
('custom','Özel API','custom_http','','','Authorization','Bearer','',0);

INSERT IGNORE INTO ai_tasks (task_key,title,task_type,provider_slug,model_name,fallback_provider_slug,fallback_model_name,system_prompt,user_template,max_tokens) VALUES
('product_description','Ürün Açıklaması','text','anthropic','claude-sonnet-4-6','openai','gpt-5-mini','Sen KY Home için Türkçe, sade, satış odaklı ve doğru ürün açıklaması yazan editörsün. Emoji kullanma, olmayan bilgiyi uydurma.','Başlık: {{title}}\nŞablon: {{template}}\nSabit bilgiler: {{fixed}}',1400),
('seo_text','SEO Başlık / Meta','text','openai','gpt-5-mini','anthropic','claude-haiku-4-5','Kısa ve aranabilir SEO metinleri üret.','Ürün: {{title}}',700),
('blog_post','Blog Yazısı','text','anthropic','claude-sonnet-4-6','openai','gpt-5','KY Home blogu için Türkçe, faydalı ve sade blog yazısı üret.','Konu: {{topic}}\nAnahtar kelimeler: {{keywords}}',2400),
('meta_ad','Meta Reklam Metni','text','anthropic','claude-sonnet-4-6','openai','gpt-5-mini','Meta reklamları için kısa, kancalı, net ve satış odaklı metin üret.','Ürün/Kampanya: {{brief}}',1000),
('image_generation','Görsel Üretimi','image','openai','gpt-image-1','kie','','Ürün/reklam görseli üretim görevi.','Prompt: {{prompt}}',1200);

CREATE TABLE IF NOT EXISTS backup_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_name VARCHAR(255) NOT NULL,
  file_size BIGINT UNSIGNED DEFAULT 0,
  options_json LONGTEXT DEFAULT NULL,
  created_by VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_memory (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(80) NOT NULL DEFAULT 'global',
  title VARCHAR(180) NOT NULL,
  content LONGTEXT NOT NULL,
  tags VARCHAR(500) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 100,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_scope_title (scope,title),
  KEY idx_scope_active (scope,is_active,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_prompt_versions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_key VARCHAR(100) NOT NULL,
  snapshot_json LONGTEXT NOT NULL,
  created_by VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_task_key (task_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO ai_memory (scope,title,content,tags,is_active,sort_order) VALUES
('global','KY Home marka dili','Sade, güven veren, satış odaklı ama abartısız Türkçe kullan. Emoji kullanma. Olmayan bilgi, teslim süresi veya garanti iddiası uydurma.','marka,dil,genel',1,10),
('global','Yapay çiçek standardı','Çiçek içeren ürünlerde çiçeklerin yapay, solmayan ve uzun süre saklanabilir olduğu bilgisi doğru şekilde verilebilir. Taze/canlı çiçek izlenimi verme.','çiçek,yapay',1,20),
('ikas','Çikolata adet standardı','Cam kutu ve katlı sunumlukta standart 80 adet çikolata bulunur. İsteme tepsisinde standart 36 adet çikolata bulunur. Başlıkta farklı adet varsa başlıktaki adet korunur.','çikolata,ikas',1,30),
('ikas','KY Home onay süreci','Ürün kargoya verilmeden önce hazırlanan ürün görseli WhatsApp üzerinden müşteriyle paylaşılır ve onay sonrası gönderim yapılır.','whatsapp,onay',1,40),
('trendyol','Trendyol açıklama dili','Trendyol açıklamalarında süslü kelimeler yerine içerik, adet, malzeme, kullanım amacı ve kişiselleştirme bilgileri net yazılır.','trendyol,açıklama',1,50),
('meta','Meta reklam dili','Meta reklam metinlerinde fiyat, kampanya ve stok bilgisi açık verilecekse kısa ve net yazılır. Hook güçlü olmalı, müşteri merakı uyandırmalı.','meta,reklam,hook',1,60);

CREATE TABLE IF NOT EXISTS knowledge_documents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  scope VARCHAR(80) NOT NULL DEFAULT 'global',
  tags VARCHAR(500) DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  file_path VARCHAR(500) DEFAULT NULL,
  original_name VARCHAR(255) DEFAULT NULL,
  file_type VARCHAR(30) DEFAULT NULL,
  content LONGTEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_scope_active (scope,is_active,updated_at),
  FULLTEXT KEY ft_knowledge_content (title,tags,content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS knowledge_chunks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  document_id BIGINT UNSIGNED NOT NULL,
  chunk_order INT NOT NULL DEFAULT 1,
  content LONGTEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_doc_order (document_id,chunk_order),
  FULLTEXT KEY ft_chunk_content (content),
  CONSTRAINT fk_knowledge_chunks_doc FOREIGN KEY (document_id) REFERENCES knowledge_documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO knowledge_documents (id,title,scope,tags,notes,file_type,content,is_active) VALUES
(1,'KY Home Ürün Kuralları','global','ürün,marka,standart','Başlangıç bilgi dosyası','md','# KY Home Ürün Kuralları\n\n- Çiçek içeren ürünlerde çiçekler yapaydır.\n- Cam kutu ve katlı sunumlukta standart 80 adet çikolata bulunur.\n- İsteme tepsisinde standart 36 adet çikolata bulunur.\n- Ürün açıklamalarında olmayan bilgi uydurulmaz.\n- Marka adı KY Home olarak yazılır.\n- Stok varsayılan 999 olabilir.\n',1);

INSERT IGNORE INTO knowledge_chunks (document_id,chunk_order,content) VALUES
(1,1,'# KY Home Ürün Kuralları\n\n- Çiçek içeren ürünlerde çiçekler yapaydır.\n- Cam kutu ve katlı sunumlukta standart 80 adet çikolata bulunur.\n- İsteme tepsisinde standart 36 adet çikolata bulunur.\n- Ürün açıklamalarında olmayan bilgi uydurulmaz.\n- Marka adı KY Home olarak yazılır.\n- Stok varsayılan 999 olabilir.');
