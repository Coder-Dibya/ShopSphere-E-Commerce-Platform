<?php
require_once __DIR__ . '/../app/bootstrap.php';
$q = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_active=1";
$params = [];
if ($q !== '') { $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)"; $params = ["%$q%", "%$q%"]; }
$sql .= " ORDER BY p.created_at DESC";
$stmt = db()->prepare($sql); $stmt->execute($params); $products = $stmt->fetchAll();
$pageTitle = 'Discover products'; require BASE_PATH . '/app/views/layout_top.php';
?>
<section class="hero mb-4">
 <span class="badge bg-light text-primary mb-3">Thoughtfully built commerce</span>
 <h1 class="display-5 fw-bold">Find your everyday essentials.</h1>
 <p class="lead mb-0">A secure, simple shopping experience powered by PHP and MySQL.</p>
</section>
<form class="row g-2 mb-4" method="get"><div class="col"><input class="form-control form-control-lg" name="q" value="<?= e($q) ?>" placeholder="Search products..."></div><div class="col-auto"><button class="btn btn-primary btn-lg">Search</button></div></form>
<div class="row g-4">
<?php foreach ($products as $p): ?>
 <div class="col-sm-6 col-lg-4"><div class="card product-card">
  <img src="<?= e($p['image_url'] ?: 'https://placehold.co/600x400?text=ShopSphere') ?>" class="card-img-top" alt="<?= e($p['name']) ?>">
  <div class="card-body d-flex flex-column"><div class="text-muted small"><?= e($p['category_name'] ?? 'General') ?></div><h5 class="card-title mt-1"><?= e($p['name']) ?></h5><p class="card-text text-muted"><?= e(substr($p['description'],0,105)) ?></p><div class="mt-auto d-flex justify-content-between align-items-center"><span class="price"><?= money($p['price']) ?></span><a class="btn btn-outline-primary" href="<?= e(url('product.php?id=' . $p['id'])) ?>">View</a></div></div>
 </div></div>
<?php endforeach; ?>
<?php if (!$products): ?><p class="text-muted">No products found.</p><?php endif; ?>
</div>
<?php require BASE_PATH . '/app/views/layout_bottom.php'; ?>
