<?php
require_once __DIR__.'/../../app/bootstrap.php';require_login();
if($_SERVER['REQUEST_METHOD']!=='POST')json_response(['error'=>'Method not allowed'],405);
verify_csrf();
$input=json_decode(file_get_contents('php://input'),true)??[];
$orderId=(int)($input['order_id']??0);$paymentId=(string)($input['razorpay_payment_id']??'');$providerOrderId=(string)($input['razorpay_order_id']??'');$signature=(string)($input['razorpay_signature']??'');
if(!$orderId||!$paymentId||!$providerOrderId||!$signature)json_response(['error'=>'Missing payment verification fields'],422);
$s=db()->prepare("SELECT o.*,p.provider_order_id FROM orders o JOIN payments p ON p.order_id=o.id WHERE o.id=? AND o.user_id=?");$s->execute([$orderId,current_user()['id']]);$order=$s->fetch();
if(!$order||!hash_equals((string)$order['provider_order_id'],$providerOrderId))json_response(['error'=>'Order mismatch'],400);
$expected=hash_hmac('sha256',$providerOrderId.'|'.$paymentId,envv('RAZORPAY_KEY_SECRET'));
if(!hash_equals($expected,$signature))json_response(['error'=>'Invalid payment signature'],400);
$pdo=db();$pdo->beginTransaction();
try{
 $s=$pdo->prepare("UPDATE payments SET provider_payment_id=?,status='paid' WHERE order_id=? AND provider_order_id=?");$s->execute([$paymentId,$orderId,$providerOrderId]);
 $s=$pdo->prepare("UPDATE orders SET status='paid',payment_status='paid' WHERE id=? AND user_id=?");$s->execute([$orderId,current_user()['id']]);
 $pdo->commit();unset($_SESSION['cart'],$_SESSION['pending_order_id']);json_response(['success'=>true]);
}catch(Throwable $e){$pdo->rollBack();json_response(['error'=>'Could not save payment status'],500);}
