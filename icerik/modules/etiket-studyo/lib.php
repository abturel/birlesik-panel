<?php
require_once __DIR__.'/../../app/auth.php';require_once __DIR__.'/../../app/db.php';require_once __DIR__.'/domain.php';
function es_login(): void {if(!is_logged_in()){http_response_code(ky_logged_in()?403:401);exit('Ana panelden giriş yapın.');}}
function es_out(array $data,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function es_dir(): string {return dirname(__DIR__,2).'/storage/etiket-studyo';}
function es_ready(): bool {try{foreach(['ky_label_assets','ky_label_templates','ky_label_projects'] as $table)db()->query("SELECT 1 FROM $table LIMIT 0");db()->query('SELECT client_key FROM ky_label_projects LIMIT 0');return true;}catch(Throwable $e){return false;}}
function es_assets(): array {return db()->query('SELECT file,kind FROM ky_label_assets')->fetchAll(PDO::FETCH_KEY_PAIR);}
function es_version($value): int {$v=filter_var($value,FILTER_VALIDATE_INT);if(!$v||$v<1)throw new InvalidArgumentException('Kayıt sürümü geçersiz.');return $v;}

function es_upgrade(): void {if(!db()->query("SHOW COLUMNS FROM ky_label_projects LIKE 'client_key'")->fetch())db()->exec('ALTER TABLE ky_label_projects ADD COLUMN client_key VARCHAR(80) NULL UNIQUE');}
