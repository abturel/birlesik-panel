<?php
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/db.php';
if (!is_logged_in()) {http_response_code(ky_logged_in()?403:401);exit('Önce yönetim panelinden giriş yapın.');}
function uo_json($data,$status=200){http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function uo_ready(){try{db()->query('SELECT 1 FROM ky_uo_templates LIMIT 0');db()->query('SELECT 1 FROM ky_uo_settings LIMIT 0');return true;}catch(Throwable $e){return false;}}
function uo_admin(){return !empty($_SESSION['ky_uo_admin']);}
function uo_setting($key){$q=db()->prepare('SELECT value FROM ky_uo_settings WHERE `key`=?');$q->execute([$key]);return $q->fetchColumn();}
function uo_csrf(){return csrf_token();}
