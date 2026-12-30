<?php
require_once __DIR__.'/../app/bootstrap.php'; require_login();
$cart=$_SESSION['cart']??[]; if(!$cart){flash('Your cart is empty.','warning');redirect('cart.php');}
$ids=array_keys($cart);$marks=implode(',',array_fill(0,count($ids),'?'));$s=db()->prepare("SELECT * FROM products WHERE id IN ($marks) AND is_active=1");$s->execute($ids);$items=$s->fetchAll();$total=0;
foreach($items as $p){$qty=(int)$cart[$p['id']];if($qty<1||$qty>(int)$p['stock']){flash('One or more cart quantities need updating.','warning');redirect('cart.php');}$total+=(float)$p['price']*$qty;}
if(!$items){flash('Your cart is empty.','warning');redirect('cart.php');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 try{
  $pdo=db();$pdo->beginTransaction();
  $orderNo='SS'.date('ymd').strtoupper(bin2hex(random_bytes(4)));
  $s=$pdo->prepare("INSERT INTO orders(user_id,order_number,subtotal,total) VALUES(?,?,?,?)");$s->execute([current_user()['id'],$orderNo,$total,$total]);$orderId=(int)$pdo->lastInsertId();
  $ins=$pdo->prepare("INSERT INTO order_items(order_id,product_id,product_name,unit_price,quantity) VALUES(?,?,?,?,?)");
  foreach($items as $p){$qty=(int)$cart[$p['id']];$ins->execute([$orderId,$p['id'],$p['name'],$p['price'],$qty]);}
  $pdo->commit();$_SESSION['pending_order_id']=$orderId;redirect('payment.php');
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();http_response_code(500);exit('Could not create order. Check application logs/database configuration.');}
}
$pageTitle='Checkout';require BASE_PATH.'/app/views/layout_top.php';
?>
<div class="row justify-content-center"><div class="col-lg-7 panel"><h1>Checkout</h1><p>Review your order before proceeding to the secure test payment page.</p><?php foreach($items as $p):?><div class="d-flex justify-content-between border-bottom py-2"><span><?=e($p['name'])?> × <?=(int)$cart[$p['id']]?></span><strong><?=money((float)$p['price']*(int)$cart[$p['id']])?></strong></div><?php endforeach;?><h4 class="text-end mt-3">Total: <?=money($total)?></h4><form method="post" class="mt-4"><?=csrf_field()?><button class="btn btn-primary btn-lg w-100">Create order and continue to payment</button></form></div></div>
<?php require BASE_PATH.'/app/views/layout_bottom.php';?>
