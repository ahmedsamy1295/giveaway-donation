<?php
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
if (is_logged_in()) { $old['name'] = current_user()['name']; $old['email'] = current_user()['email']; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($old as $k => $_) $old[$k] = post($k);
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) $errors['name'] = 'Please enter your name (2-100 characters).';
    if (!valid_email($old['email'])) $errors['email'] = 'Please enter a valid email address.';
    if (mb_strlen($old['subject']) < 3 || mb_strlen($old['subject']) > 150) $errors['subject'] = 'Subject must be 3-150 characters.';
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 3000) $errors['message'] = 'Message must be 10-3000 characters.';

    if (!$errors) {
        $st = db()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)');
        $st->execute([$old['name'], $old['email'], $old['subject'], $old['message']]);
        flash('success', 'Thank you! Your message has been sent. We will get back to you soon.');
        redirect('contact.php');
    }
}

$pageTitle = 'Contact';
$activeNav = 'contact';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Contact Us</h1><p>Questions, ideas or partnership requests? We'd love to hear from you.</p></div></section>
<section class="section pt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card dash-card p-4 p-md-5">
          <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label" for="name">Your name</label>
                <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e($old['name']) ?>" required minlength="2" maxlength="100">
                <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?></div>
              <div class="col-md-6"><label class="form-label" for="email">Email</label>
                <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?></div>
              <div class="col-12"><label class="form-label" for="subject">Subject</label>
                <input class="form-control <?= isset($errors['subject']) ? 'is-invalid' : '' ?>" id="subject" name="subject" value="<?= e($old['subject']) ?>" required minlength="3" maxlength="150">
                <?php if (isset($errors['subject'])): ?><div class="invalid-feedback"><?= e($errors['subject']) ?></div><?php endif; ?></div>
              <div class="col-12"><label class="form-label" for="message">Message</label>
                <textarea class="form-control <?= isset($errors['message']) ? 'is-invalid' : '' ?>" id="message" name="message" rows="5" required minlength="10" maxlength="3000"><?= e($old['message']) ?></textarea>
                <?php if (isset($errors['message'])): ?><div class="invalid-feedback"><?= e($errors['message']) ?></div><?php endif; ?></div>
              <div class="col-12"><button class="btn btn-brand btn-lg px-5"><i class="bi bi-send"></i> Send message</button></div>
            </div>
          </form>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card dash-card p-4 mb-3">
          <h5 class="display-font mb-3">Get in touch</h5>
          <p class="mb-2"><i class="bi bi-envelope text-success me-2"></i>hello@givehope.test</p>
          <p class="mb-2"><i class="bi bi-telephone text-success me-2"></i>+20 100 000 0000</p>
          <p class="mb-3"><i class="bi bi-geo-alt text-success me-2"></i>Cairo, Egypt</p>
          <div class="socials">
            <a href="https://facebook.com" target="_blank" rel="noopener" class="text-dark" style="background:var(--brand-soft)"><i class="bi bi-facebook"></i></a>
            <a href="https://x.com" target="_blank" rel="noopener" class="text-dark" style="background:var(--brand-soft)"><i class="bi bi-twitter-x"></i></a>
            <a href="https://instagram.com" target="_blank" rel="noopener" class="text-dark" style="background:var(--brand-soft)"><i class="bi bi-instagram"></i></a>
          </div>
        </div>
        <div class="card dash-card p-4"><h6>Support hours</h6><p class="text-muted mb-0">Sunday – Thursday, 9:00 AM – 5:00 PM (Cairo time)</p></div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
