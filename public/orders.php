<?php
require_once __DIR__.'/../app/bootstrap.php';require_login();
$s=db()->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");$s->execute([current_user()['id']]);$orders=$s->fetchAll();
$pageTitle='My orders';require BASE_PATH.'/app/views/layout_top.php';
?>
<h1 class="mb-4">My orders</h1><div class="panel table-responsive"><table class="table"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th></tr></thead><tbody>
<?php foreach($orders as $o):?><tr><td><?=e($o['order_number'])?></td><td><?=e($o['created_at'])?></td><td><?=money($o['total'])?></td><td><span class="badge text-bg-<?= $o['payment_status']==='paid'?'success':'secondary' ?>"><?=e($o['payment_status'])?></span></td></tr><?php endforeach;?>
<?php if(!$orders):?><tr><td colspan="4">No orders yet.</td></tr><?php endif;?></tbody></table></div>
<?php require BASE_PATH.'/app/views/layout_bottom.php';?>
