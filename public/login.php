<?php
require_once __DIR__.'/../app/bootstrap.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf(); $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
 $s=db()->prepare("SELECT id,name,email,password_hash,role FROM users WHERE email=? LIMIT 1"); $s->execute([$email]); $u=$s->fetch();
 if ($u && password_verify($password,$u['password_hash'])) {
  session_regenerate_id(true); $_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']]; redirect('');
 } else $error='Invalid email or password.';
}
$pageTitle='Login'; require BASE_PATH.'/app/views/layout_top.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5 panel"><h2>Welcome back</h2><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<form method="post"><?=csrf_field()?><label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" required><label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required><button class="btn btn-primary w-100">Login</button></form></div></div>
<?php require BASE_PATH.'/app/views/layout_bottom.php'; ?>
