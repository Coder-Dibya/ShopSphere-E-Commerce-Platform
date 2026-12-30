<?php
require_once __DIR__.'/../app/bootstrap.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf(); $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
 if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) $error='Enter a name, valid email and password of at least 8 characters.';
 else {
  try { $s=db()->prepare("INSERT INTO users(name,email,password_hash) VALUES(?,?,?)"); $s->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]); flash('Account created. Please log in.'); redirect('login.php'); }
  catch(PDOException $e) { $error='That email may already be registered.'; }
 }
}
$pageTitle='Create account'; require BASE_PATH.'/app/views/layout_top.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5 panel"><h2>Create account</h2><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<form method="post"><?=csrf_field()?><label class="form-label">Full name</label><input class="form-control mb-3" name="name" maxlength="120" required><label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" required><label class="form-label">Password (minimum 8 characters)</label><input class="form-control mb-3" type="password" name="password" minlength="8" required><button class="btn btn-primary w-100">Register</button></form></div></div>
<?php require BASE_PATH.'/app/views/layout_bottom.php'; ?>
