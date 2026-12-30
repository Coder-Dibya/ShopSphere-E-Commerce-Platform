<?php
require_once __DIR__.'/../app/bootstrap.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf(); $id=(int)($_POST['product_id']??0); $action=$_POST['action']??'';
 if ($action==='remove') unset($_SESSION['cart'][$id]);
 if ($action==='update' && isset($_SESSION['cart'][$id])) $_SESSION['cart'][$id]=max(1,min(50,(int)($_POST['quantity']??1)));
 redirect('cart.php');
}
$cart=$_SESSION['cart']??[]; $items=[]; $total=0;
if($cart){$ids=array_keys($cart);$marks=implode(',',array_fill(0,count($ids),'?'));$s=db()->prepare("SELECT * FROM products WHERE id IN ($marks) AND is_active=1");$s->execute($ids);$items=$s->fetchAll();}
$pageTitle='Your cart';require BASE_PATH.'/app/views/layout_top.php';
?>
<h1 class="mb-4">Shopping cart</h1>
<?php if(!$items):?><div class="panel"><p>Your cart is empty.</p><a class="btn btn-primary" href="<?=e(url())?>">Continue shopping</a></div><?php else:?>
<div class="panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr></thead><tbody>
<?php foreach($items as $p):$qty=min((int)$cart[$p['id']],(int)$p['stock']);$line=(float)$p['price']*$qty;$total+=$line;?>
<tr><td><?=e($p['name'])?></td><td><?=money($p['price'])?></td><td><form method="post" class="d-flex gap-2"><?=csrf_field()?><input type="hidden" name="product_id" value="<?=(int)$p['id']?>"><input class="form-control" style="max-width:90px" type="number" min="1" max="<?=max(1,(int)$p['stock'])?>" name="quantity" value="<?=$qty?>"><button name="action" value="update" class="btn btn-sm btn-outline-secondary">Update</button></form></td><td><?=money($line)?></td><td><form method="post"><?=csrf_field()?><input type="hidden" name="product_id" value="<?=(int)$p['id']?>"><button name="action" value="remove" class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
<?php endforeach;?></tbody></table></div><div class="text-end"><h4>Total: <?=money($total)?></h4><a class="btn btn-primary btn-lg" href="<?=e(url('checkout.php'))?>">Proceed to checkout</a></div></div>
<?php endif;?>
<?php require BASE_PATH.'/app/views/layout_bottom.php';?>
