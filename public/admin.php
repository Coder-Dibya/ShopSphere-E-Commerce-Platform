<?php
require_once __DIR__.'/../app/bootstrap.php';require_admin();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=$_POST['action']??'';
 if($action==='add_product'){
  $name=trim($_POST['name']??'');$desc=trim($_POST['description']??'');$price=(float)($_POST['price']??0);$stock=(int)($_POST['stock']??0);$image=trim($_POST['image_url']??'');$cat=(int)($_POST['category_id']??0);
  if($name===''||$desc===''||$price<=0||$stock<0)$error='Enter valid product details.';
  else{$slug=strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/','-',$name),'-')).'-'.bin2hex(random_bytes(3));$s=db()->prepare("INSERT INTO products(category_id,name,slug,description,price,stock,image_url) VALUES(?,?,?,?,?,?,?)");$s->execute([$cat?:null,$name,$slug,$desc,$price,$stock,$image]);flash('Product added.');redirect('admin.php');}
 }
 if($action==='toggle_product'){$id=(int)($_POST['product_id']??0);db()->prepare("UPDATE products SET is_active=1-is_active WHERE id=?")->execute([$id]);flash('Product visibility updated.');redirect('admin.php');}
}
$products=db()->query("SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC")->fetchAll();
$orders=db()->query("SELECT o.*,u.name customer FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 20")->fetchAll();
$cats=db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$pageTitle='Admin dashboard';require BASE_PATH.'/app/views/layout_top.php';
?>
<h1 class="mb-4">Admin dashboard</h1>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="panel mb-4"><h3>Add product</h3><form method="post" class="row g-3"><?=csrf_field()?><input type="hidden" name="action" value="add_product"><div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" required></div><div class="col-md-3"><label class="form-label">Price (INR)</label><input class="form-control" type="number" step=".01" min=".01" name="price" required></div><div class="col-md-3"><label class="form-label">Stock</label><input class="form-control" type="number" min="0" name="stock" required></div><div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category_id"><option value="">None</option><?php foreach($cats as $c):?><option value="<?=(int)$c['id']?>"><?=e($c['name'])?></option><?php endforeach;?></select></div><div class="col-md-8"><label class="form-label">Image URL</label><input class="form-control" name="image_url" type="url"></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" required></textarea></div><div class="col-12"><button class="btn btn-primary">Add product</button></div></form></div>
<div class="panel mb-4"><h3>Products</h3><div class="table-responsive"><table class="table"><tr><th>Name</th><th>Price</th><th>Stock</th><th>Visible</th><th></th></tr><?php foreach($products as $p):?><tr><td><?=e($p['name'])?></td><td><?=money($p['price'])?></td><td><?=(int)$p['stock']?></td><td><?=$p['is_active']?'Yes':'No'?></td><td><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="toggle_product"><input type="hidden" name="product_id" value="<?=(int)$p['id']?>"><button class="btn btn-sm btn-outline-secondary">Toggle</button></form></td></tr><?php endforeach;?></table></div></div>
<div class="panel"><h3>Recent orders</h3><div class="table-responsive"><table class="table"><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th></tr><?php foreach($orders as $o):?><tr><td><?=e($o['order_number'])?></td><td><?=e($o['customer'])?></td><td><?=money($o['total'])?></td><td><?=e($o['payment_status'])?></td></tr><?php endforeach;?></table></div></div>
<?php require BASE_PATH.'/app/views/layout_bottom.php';?>
