<?php
require_once __DIR__.'/../app/bootstrap.php';require_login();
$pageTitle='Payment result';require BASE_PATH.'/app/views/layout_top.php';
$success=($_GET['status']??'')==='success';
?>
<div class="panel text-center py-5"><h1><?= $success?'Payment verified':'Payment status' ?></h1><p><?= $success?'Your payment signature was verified and the order was marked paid.':'Check your order history for the latest payment status.' ?></p><a class="btn btn-primary" href="<?=e(url('orders.php'))?>">View my orders</a></div>
<?php require BASE_PATH.'/app/views/layout_bottom.php';?>
