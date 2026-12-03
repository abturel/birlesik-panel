<?php
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/db.php';
require_once __DIR__.'/domain.php';
function pay_out($v,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($v,JSON_UNESCAPED_UNICODE);exit;}
function pay_login(): void {if(!is_logged_in()){if(basename($_SERVER['SCRIPT_NAME'])==='index.php'){header('Location: ../../login.php');exit;}pay_out(['ok'=>false,'error'=>'Oturum sona erdi. Ana panelden giriş yapın.'],401);}}
function pay_ready(): bool {try{db()->query('SELECT id FROM ky_payment_plans LIMIT 0');db()->query('SELECT id FROM ky_payment_items LIMIT 0');return true;}catch(Throwable $e){return false;}}
function pay_extend(string $through): void {
 $own=!db()->inTransaction();if($own)db()->beginTransaction();try{
 $plans=db()->query('SELECT p.*,COALESCE((SELECT MAX(i.installment_no) FROM ky_payment_items i WHERE i.plan_id=p.id),0) AS generated_count FROM ky_payment_plans p WHERE p.active=1 FOR UPDATE')->fetchAll();$insert=db()->prepare('INSERT IGNORE INTO ky_payment_items(plan_id,installment_no,due_date,amount_kurus) VALUES(?,?,?,?)');
 foreach($plans as $p){$max=$p['installment_count']?(int)$p['installment_count']:min(1212,((int)substr($through,0,4)-(int)substr($p['start_date'],0,4))*12+(int)substr($through,5,2)-(int)substr($p['start_date'],5,2)+1);for($i=(int)$p['generated_count'];$i<$max;$i++){$date=pay_due($p['start_date'],$i);if($date>'2100-12-31')break;$insert->execute([$p['id'],$i+1,$date,$p['amount_kurus']]);}}
 if($own)db()->commit();}catch(Throwable $e){if($own&&db()->inTransaction())db()->rollBack();throw $e;}
}
