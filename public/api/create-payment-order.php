<?php
require_once __DIR__.'/../../app/bootstrap.php';require_login();
if($_SERVER['REQUEST_METHOD']!=='POST')json_response(['error'=>'Method not allowed'],405);
verify_csrf();
$input=json_decode(file_get_contents('php://input'),true)??[];$orderId=(int)($input['order_id']??0);
$s=db()->prepare("SELECT * FROM orders WHERE id=? AND user_id=? AND status='pending'");$s->execute([$orderId,current_user()['id']]);$order=$s->fetch();
if(!$order)json_response(['error'=>'Order not found'],404);
$key=envv('RAZORPAY_KEY_ID');$secret=envv('RAZORPAY_KEY_SECRET');
if(!$key||!$secret)json_response(['error'=>'Razorpay test keys are not configured'],503);
$payload=['amount'=>(int)round((float)$order['total']*100),'currency'=>envv('CURRENCY','INR'),'receipt'=>$order['order_number']];
$ch=curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_USERPWD=>$key.':'.$secret,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_TIMEOUT=>25]);
$body=curl_exec($ch);$http=curl_getinfo($ch,CURLINFO_HTTP_CODE);$curlError=curl_error($ch);curl_close($ch);
$data=json_decode((string)$body,true);
if($body===false||$http<200||$http>=300||empty($data['id']))json_response(['error'=>'Payment provider order creation failed'.($curlError?': '.$curlError:'')],502);
$ins=db()->prepare("INSERT INTO payments(order_id,provider_order_id,amount,currency,status) VALUES(?,?,?,?, 'created') ON DUPLICATE KEY UPDATE provider_order_id=VALUES(provider_order_id),amount=VALUES(amount),status='created'");
$ins->execute([$orderId,$data['id'],$order['total'],envv('CURRENCY','INR')]);
json_response(['razorpay_order_id'=>$data['id'],'amount'=>$payload['amount'],'currency'=>$payload['currency'],'key_id'=>$key]);
