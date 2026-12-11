<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('dashboard.php');

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old['full_name'] = post('full_name');
    $old['email']     = strtolower(post('email'));
    $old['phone']     = post('phone');
    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');

    if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 100) $errors['full_name'] = 'Name must be 2-100 characters.';
    if (!valid_email($old['email'])) $errors['email'] = 'Enter a valid email address.';
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $old['phone'])) $errors['phone'] = 'Enter a valid phone number.';
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) $errors['password'] = 'Password must be at least 8 characters and include a letter and a number.';
    if ($pass !== $pass2) $errors['password_confirm'] = 'Passwords do not match.';

    if (!$errors) {
        $chk = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $chk->execute([$old['email']]);
        if ($chk->fetchColumn()) {
            $errors['email'] = 'An account with this email already exists.';
        } else {
            // Role is always "user" on self-registration.
            $ins = db()->prepare("INSERT INTO users (full_name, email, password_hash, phone, role) VALUES (?,?,?,?, 'user')");
            $ins->execute([$old['full_name'], $old['email'], password_hash($pass, PASSWORD_DEFAULT), $old['phone'] ?: null]);
            $u = ['id' => db()->lastInsertId(), 'full_name' => $old['full_name'], 'email' => $old['email'], 'role' => 'user'];
            login_user($u);
            flash('success', 'Account created. Welcome to ' . SITE_NAME . '!');
            redirect('dashboard.php');
        }
    }
}
$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
function fb(array $errors, string $k): string { return isset($errors[$k]) ? '<div class="invalid-feedback">' . e($errors[$k]) . '</div>' : ''; }
?>
<div class="auth-wrap"><div class="container"><div class="card auth-card"><div class="row g-0">
  <div class="col-lg-5 auth-side">
    <h2 class="mb-3">Join the community</h2>
    <p class="text-white-50">Create a free account to donate, enter giveaways and track your impact.</p>
  </div>
  <div class="col-lg-7 p-4 p-md-5">
    <h3 class="mb-4">Create account</h3>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="full_name">Full name</label>
        <input class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required minlength="2" maxlength="100"><?= fb($errors, 'full_name') ?></div>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($old['email']) ?>" required><?= fb($errors, 'email') ?></div>
      <div class="mb-3"><label class="form-label" for="phone">Phone <span class="text-muted">(optional)</span></label>
        <input class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="30" data-pattern="^[0-9+\-\s()]{6,30}$" data-pattern-msg="Enter a valid phone number."><?= fb($errors, 'phone') ?></div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="password">Password</label>
          <input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" required minlength="8" data-pattern="^(?=.*[A-Za-z])(?=.*\d).+$" data-pattern-msg="Include at least one letter and one number." autocomplete="new-password"><?= fb($errors, 'password') ?></div>
        <div class="col-md-6"><label class="form-label" for="password_confirm">Confirm password</label>
          <input class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>" type="password" id="password_confirm" name="password_confirm" required data-match="#password" autocomplete="new-password"><?= fb($errors, 'password_confirm') ?></div>
      </div>
      <button class="btn btn-brand btn-lg w-100 mt-4">Create account</button>
    </form>
    <p class="text-center mt-4 mb-0 text-muted">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
  </div>
</div></div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
