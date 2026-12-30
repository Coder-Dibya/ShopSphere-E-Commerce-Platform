<?php
require_once __DIR__.'/../app/bootstrap.php';require_login();
$orderId=(int)($_SESSION['pending_order_id']??0);$s=db()->prepare("SELECT * FROM orders WHERE id=? AND user_id=? AND status='pending'");$s->execute([$orderId,current_user()['id']]);$order=$s->fetch();
if(!$order){flash('No pending order found.','warning');redirect('orders.php');}
$keyId=envv('RAZORPAY_KEY_ID');$keySecret=envv('RAZORPAY_KEY_SECRET');
if(!$keyId||!$keySecret){$setupError='Razorpay test credentials are missing. Add them to your .env file.';}
$pageTitle='Payment';require BASE_PATH.'/app/views/layout_top.php';
?>
<div class="row justify-content-center"><div class="col-md-7 panel"><h1>Secure checkout</h1><p>Order <strong><?=e($order['order_number'])?></strong></p><h3><?=money($order['total'])?></h3>
<?php if(isset($setupError)):?><div class="alert alert-warning"><?=e($setupError)?></div><p>Configure Razorpay Test Mode credentials before attempting payment.</p><?php else:?>
<p class="text-muted">You will complete this payment in Razorpay's hosted checkout. This project is configured for test mode.</p>
<button id="pay-btn" class="btn btn-primary btn-lg">Pay with Razorpay (Test)</button><div id="payment-message" class="mt-3" role="status"></div>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
const payButton = document.getElementById('pay-btn');
payButton.addEventListener('click', async () => {
  payButton.disabled = true;
  const message = document.getElementById('payment-message');
  message.textContent = 'Creating secure payment order...';
  try {
    const response = await fetch('<?=e(url('api/create-payment-order.php'))?>', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-CSRF-Token':'<?=e(csrf_token())?>'},
      body: JSON.stringify({order_id: <?= (int)$order['id'] ?>})
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Unable to start payment');
    const options = {
      key: data.key_id,
      amount: data.amount,
      currency: data.currency,
      name: 'ShopSphere',
      description: 'Order <?=e($order['order_number'])?>',
      order_id: data.razorpay_order_id,
      handler: async function (result) {
        message.textContent = 'Verifying payment securely...';
        const verifyResponse = await fetch('<?=e(url('api/verify-payment.php'))?>', {
          method:'POST',
          headers:{'Content-Type':'application/json','X-CSRF-Token':'<?=e(csrf_token())?>'},
          body:JSON.stringify({order_id:<?= (int)$order['id'] ?>, ...result})
        });
        const verified = await verifyResponse.json();
        if (!verifyResponse.ok) throw new Error(verified.error || 'Verification failed');
        window.location.href = '<?=e(url('payment-result.php'))?>?status=success';
      },
      modal: { ondismiss: function(){ message.textContent='Checkout closed. Your order remains pending.'; payButton.disabled=false; } },
      theme: {color:'#2563eb'}
    };
    const checkout = new Razorpay(options);
    checkout.on('payment.failed', function(){ message.textContent='Payment was not completed. You can retry from this page.'; payButton.disabled=false; });
    checkout.open();
  } catch (error) { message.textContent = error.message; payButton.disabled=false; }
});
</script>
<?php endif;?></div></div>
<?php require BASE_PATH.'/app/views/layout_bottom.php';?>
