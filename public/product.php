<?php
require_once __DIR__ . '/../app/bootstrap.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = db()->prepare("SELECT * FROM products WHERE id=? AND is_active=1"); $stmt->execute([$id]); $p = $stmt->fetch();
if (!$p) { http_response_code(404); exit('Product not found'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 verify_csrf(); $qty = max(1, min(20, (int)($_POST['quantity'] ?? 1)));
 if ($qty > (int)$p['stock']) { flash('Requested quantity is not available.', 'warning'); redirect('product.php?id='.$id); }
 $_SESSION['cart'][$id] = min((int)$p['stock'], (int)($_SESSION['cart'][$id] ?? 0) + $qty);
 flash('Product added to cart.'); redirect('cart.php');
}
$pageTitle=$p['name']; require BASE_PATH.'/app/views/layout_top.php';
?>
<div class="row g-4 align-items-start">
 <div class="col-md-6"><img class="img-fluid rounded-4 shadow-sm w-100" src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>"></div>
 <div class="col-md-6 panel"><div class="text-muted small">ShopSphere collection</div><h1><?= e($p['name']) ?></h1><p><?= e($p['description']) ?></p><div class="price mb-2"><?= money($p['price']) ?></div><p class="text-muted">Available stock: <?= (int)$p['stock'] ?></p>
 <form method="post"><?= csrf_field() ?><label class="form-label">Quantity</label><input class="form-control mb-3" type="number" name="quantity" min="1" max="<?= max(1,(int)$p['stock']) ?>" value="1"><button class="btn btn-primary btn-lg" <?= (int)$p['stock']===0?'disabled':'' ?>>Add to cart</button></form></div>
</div>
<?php require BASE_PATH.'/app/views/layout_bottom.php'; ?>
