<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect(is_admin() ? 'admin/index.php' : 'dashboard.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(post('email'));
    $pass  = (string)($_POST['password'] ?? '');

    if (!valid_email($email) || $pass === '') {
        $error = 'Please enter your email and password.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        // Generic message: never reveal whether the email exists.
        if (!$u || !password_verify($pass, $u['password_hash'])) {
            $error = 'Invalid email or password.';
        } elseif (!$u['is_active']) {
            $error = 'This account has been deactivated. Please contact support.';
        } else {
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            }
            login_user($u);
            flash('success', 'Welcome back, ' . $u['full_name'] . '!');
            $dest = $_SESSION['intended'] ?? '';
            unset($_SESSION['intended']);
            // Only allow internal, non-admin-escalating redirects
            if ($dest && !preg_match('#^(https?:)?//#', $dest) && !str_contains($dest, '..')) redirect($dest);
            redirect($u['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
        }
    }
}
$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap"><div class="container"><div class="card auth-card"><div class="row g-0">
  <div class="col-lg-5 auth-side">
    <h2 class="mb-3">Welcome back</h2>
    <p class="text-white-50">Log in to donate, join giveaways and see your activity.</p>
  </div>
  <div class="col-lg-7 p-4 p-md-5">
    <h3 class="mb-4">Log in</h3>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></div>
      <div class="mb-3"><label class="form-label" for="password">Password</label>
        <div class="input-group"><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password" style="border-radius:12px 0 0 12px">
          <button type="button" class="btn btn-light border" data-toggle-password="#password" style="border-radius:0 12px 12px 0" aria-label="Show password"><i class="bi bi-eye"></i></button></div></div>
      <button class="btn btn-brand btn-lg w-100 mt-2">Log in</button>
    </form>
    <p class="text-center mt-4 mb-0 text-muted">No account? <a href="<?= url('register.php') ?>">Register</a></p>
  </div>
</div></div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
