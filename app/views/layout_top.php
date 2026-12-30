<?php $pageTitle = $pageTitle ?? 'ShopSphere'; $flashMessage = take_flash(); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | ShopSphere</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
 <div class="container">
  <a class="navbar-brand fw-bold" href="<?= e(url()) ?>">ShopSphere</a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nav">
   <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
    <a class="nav-link" href="<?= e(url()) ?>">Shop</a>
    <a class="nav-link" href="<?= e(url('cart.php')) ?>">Cart (<?= cart_count() ?>)</a>
    <?php if (current_user()): ?>
      <span class="navbar-text text-light small">Hi, <?= e(current_user()['name']) ?></span>
      <?php if ((current_user()['role'] ?? '') === 'admin'): ?><a class="nav-link" href="<?= e(url('admin.php')) ?>">Admin</a><?php endif; ?>
      <a class="nav-link" href="<?= e(url('orders.php')) ?>">Orders</a>
      <form method="post" action="<?= e(url('logout.php')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-light">Logout</button></form>
    <?php else: ?>
      <a class="nav-link" href="<?= e(url('login.php')) ?>">Login</a>
      <a class="btn btn-sm btn-primary" href="<?= e(url('register.php')) ?>">Create account</a>
    <?php endif; ?>
   </div>
  </div>
 </div>
</nav>
<main class="container py-4">
<?php if ($flashMessage): ?><div class="alert alert-<?= e($flashMessage[1]) ?>"><?= e($flashMessage[0]) ?></div><?php endif; ?>
