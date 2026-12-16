<?php
// Layout adapted from bootstrap-5-login-page by Muhamad Nauval Azhar (MIT): https://github.com/nauvalazhar/bootstrap-5-login-page
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    redirect('index.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string)($_POST['email'] ?? ''));
    $result = loginUser(db(), $email, (string)($_POST['password'] ?? ''));
    if ($result['ok']) {
        redirect(isset($_GET['next']) && $_GET['next'] === 'basket' ? 'basket.php' : 'index.php');
    }
    $error = $result['error'];
}

render_header('Log in');
?>
<section class="h-100">
    <div class="row justify-content-sm-center h-100">
        <div class="col-xxl-4 col-xl-5 col-lg-5 col-md-7 col-sm-9">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <h1 class="fs-4 card-title fw-bold mb-4">Login</h1>
                    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
                    <form method="POST" autocomplete="off">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="mb-2 text-muted" for="email">E-Mail Address</label>
                            <input id="email" type="email" class="form-control" name="email" value="<?= e($email) ?>" maxlength="254" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label class="mb-2 text-muted" for="password">Password</label>
                            <input id="password" type="password" class="form-control" name="password" required>
                        </div>

                        <div class="d-flex align-items-center">
                            <button type="submit" class="btn btn-accent ms-auto">Login</button>
                        </div>
                    </form>
                </div>
                <div class="card-footer py-3 border-0">
                    <div class="text-center">
                        Don't have an account? <a href="register.php">Create One</a>
                    </div>
                </div>
            </div>
            <p class="text-center small text-muted mt-3">Demo account: fan@example.com with password NeslPulse2026!</p>
        </div>
    </div>
</section>
<?php render_footer(); ?>
