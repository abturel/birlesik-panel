<?php
require_once __DIR__.'/../../app/auth.php';require_once __DIR__.'/../../app/db.php';require_once __DIR__.'/domain.php';
function ua_login(): void {if(!is_logged_in()){if(basename($_SERVER['SCRIPT_NAME'])==='index.php'){header('Location: ../../login.php');exit;}ua_out(['ok'=>false,'error'=>'Ana panelden yeniden giriş yapın.'],401);}}
function ua_out($v,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function ua_ready(): bool {try{db()->query('SELECT id FROM ky_product_ai_settings LIMIT 0');db()->query('SELECT id FROM ky_product_ai_items LIMIT 0');return true;}catch(Throwable $e){return false;}}
function ua_settings(): array {$raw=db()->query('SELECT data FROM ky_product_ai_settings WHERE id=1')->fetchColumn();return array_merge(ua_defaults(),json_decode($raw?:'{}',true)?:[]);}
function ua_dir(): string {return dirname(__DIR__,2).'/storage/urun-asistani';}
function ua_image(string $name): string {if(!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/',$name))throw new InvalidArgumentException('Görsel bulunamadı.');return ua_dir().'/'.$name;}
function ua_urls(array $images,array $s): array {return array_map(function($im)use($s){return $s['base_url'].'/media.php?file='.$im['file'];},$images);}
function ua_item(int $id,bool $lock=false): array {$st=db()->prepare('SELECT * FROM ky_product_ai_items WHERE id=? AND status<>?'.($lock?' FOR UPDATE':''));$st->execute([$id,'deleted']);$row=$st->fetch();if(!$row)throw new InvalidArgumentException('Ürün bulunamadı.');return $row;}
function ua_decode(array $row): array {foreach(['data','images','warnings'] as $k)$row[$k]=json_decode($row[$k],true)?:[];return $row;}
