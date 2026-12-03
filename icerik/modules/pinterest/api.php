<?php
require __DIR__ . '/../../app/auth.php';
require __DIR__ . '/lib.php';

$action = $_GET['action'] ?? '';

// oauth_callback hariç tüm işlemler login gerektirir (Pinterest bizim callback'imize login session'ı olmadan döner)
if ($action !== 'oauth_callback') {
  require_login();
  header('Content-Type: application/json; charset=utf-8');
}
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');

try {
  switch ($action) {

    case 'settings_get': {
      $s = pnt_settings();
      unset($s['client_secret_enc'], $s['access_token_enc'], $s['refresh_token_enc'], $s['oauth_state']);
      $s['is_connected'] = false;
      $full = pnt_settings();
      if (!empty($full['access_token_enc'])) $s['is_connected'] = true;
      echo json_encode(['ok' => true, 'settings' => $s], JSON_UNESCAPED_UNICODE); break;
    }

    case 'settings_save': {
      $data = [
        'sitemap_url' => trim($_POST['sitemap_url'] ?? ''),
        'exclude_url_pattern' => trim($_POST['exclude_url_pattern'] ?? ''),
        'daily_min' => max(1, (int)($_POST['daily_min'] ?? 3)),
        'daily_max' => max(1, (int)($_POST['daily_max'] ?? 5)),
        'post_hour_start' => max(0, min(23, (int)($_POST['post_hour_start'] ?? 9))),
        'post_hour_end' => max(1, min(24, (int)($_POST['post_hour_end'] ?? 21))),
        'designed_image_enabled' => !empty($_POST['designed_image_enabled']) ? 1 : 0,
        'min_repin_days' => max(1, (int)($_POST['min_repin_days'] ?? 21)),
        'notify_email' => trim($_POST['notify_email'] ?? '') ?: 'destek@kyhome.com.tr',
        'client_id' => trim($_POST['client_id'] ?? ''),
      ];
      if (!empty($_POST['client_secret'])) $data['client_secret'] = $_POST['client_secret'];
      if (!empty($_POST['board_id'])) { $data['board_id'] = $_POST['board_id']; $data['board_title'] = $_POST['board_title'] ?? ''; }
      pnt_save_settings($data);
      echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE); break;
    }

    case 'oauth_url':
      echo json_encode(['ok' => true, 'url' => pnt_authorize_url()], JSON_UNESCAPED_UNICODE); break;

    case 'oauth_callback': {
      // Pinterest tarayıcıyı buraya yönlendirir. Login kontrolü yapmıyoruz (Pinterest'in kendi redirect'i), ama
      // state doğrulaması zaten pnt_oauth_exchange_code() içinde CSRF benzeri koruma sağlıyor.
      $code = $_GET['code'] ?? ''; $state = $_GET['state'] ?? '';
      $panelUrl = '/index.php';
      if (!$code) { header('Location: '.$panelUrl.'?pinterest=error&msg='.urlencode('Pinterest kod göndermedi.')); exit; }
      try {
        pnt_oauth_exchange_code($code, $state);
        header('Location: '.$panelUrl.'?pinterest=connected'); exit;
      } catch (Throwable $e) {
        header('Location: '.$panelUrl.'?pinterest=error&msg='.urlencode($e->getMessage())); exit;
      }
    }

    case 'boards':
      echo json_encode(['ok' => true, 'boards' => pnt_list_boards()], JSON_UNESCAPED_UNICODE); break;

    case 'drafts': {
      $status = $_GET['status'] ?? ''; // boş ise taslak+onaylandı+hata hepsi, filtre verilirse ona göre
      $pdo = db();
      $sql = "SELECT p.*, pr.product_url, pr.image_url AS product_image_url FROM pinterest_pins p JOIN pinterest_products pr ON pr.id=p.product_id";
      $params = [];
      if ($status) { $sql .= ' WHERE p.status=?'; $params[] = $status; }
      $sql .= ' ORDER BY p.scheduled_at ASC LIMIT 200';
      $st = $pdo->prepare($sql); $st->execute($params);
      echo json_encode(['ok' => true, 'pins' => $st->fetchAll()], JSON_UNESCAPED_UNICODE); break;
    }

    case 'approve_all': {
      $date = $_POST['date'] ?? date('Y-m-d');
      $st = db()->prepare("UPDATE pinterest_pins SET status='onaylandı', approved_at=NOW() WHERE status='taslak' AND DATE(scheduled_at)=?");
      $st->execute([$date]);
      echo json_encode(['ok' => true, 'count' => $st->rowCount()], JSON_UNESCAPED_UNICODE); break;
    }

    case 'approve_one': {
      $id = (int)($_POST['id'] ?? 0); if (!$id) throw new Exception('ID yok.');
      db()->prepare("UPDATE pinterest_pins SET status='onaylandı', approved_at=NOW() WHERE id=? AND status='taslak'")->execute([$id]);
      echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE); break;
    }

    case 'reject_one': {
      $id = (int)($_POST['id'] ?? 0); if (!$id) throw new Exception('ID yok.');
      db()->prepare("DELETE FROM pinterest_pins WHERE id=? AND status IN ('taslak','hata')")->execute([$id]);
      echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE); break;
    }

    case 'generate_now': {
      $force = !empty($_POST['force']);
      $log = pnt_run_generate($force);
      echo json_encode(['ok' => true, 'log' => $log], JSON_UNESCAPED_UNICODE); break;
    }

    case 'publish_now': {
      $log = pnt_run_publish();
      echo json_encode(['ok' => true, 'log' => $log], JSON_UNESCAPED_UNICODE); break;
    }

    default:
      throw new Exception('Bilinmeyen işlem.');
  }
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
