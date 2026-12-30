<?php
require_once __DIR__.'/../app/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
$secret=envv('RAZORPAY_WEBHOOK_SECRET');$signature=$_SERVER['HTTP_X_RAZORPAY_SIGNATURE']??'';$raw=file_get_contents('php://input');
if(!$secret||!$signature){http_response_code(400);exit('Webhook is not configured');}
$expected=hash_hmac('sha256',$raw,$secret);
if(!hash_equals($expected,$signature)){http_response_code(400);exit('Invalid webhook signature');}
$event=json_decode($raw,true);$eventName=$event['event']??'';
if($eventName==='payment.captured'){
 $payment=$event['payload']['payment']['entity']??[];$paymentId=$payment['id']??'';$providerOrderId=$payment['order_id']??'';
 if($paymentId&&$providerOrderId){
  $s=db()->prepare("SELECT order_id FROM payments WHERE provider_order_id=?");$s->execute([$providerOrderId]);$row=$s->fetch();
  if($row){$pdo=db();$pdo->beginTransaction();try{$pdo->prepare("UPDATE payments SET provider_payment_id=?,status='paid' WHERE provider_order_id=?")->execute([$paymentId,$providerOrderId]);$pdo->prepare("UPDATE orders SET status='paid',payment_status='paid' WHERE id=?")->execute([$row['order_id']]);$pdo->commit();}catch(Throwable $e){$pdo->rollBack();http_response_code(500);exit('Webhook processing failed');}}
 }
}
http_response_code(200);echo 'ok';
