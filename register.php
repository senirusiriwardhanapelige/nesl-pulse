<?php
// Validation pattern adapted from SignUpForm by MorbeusDesign (MIT): https://github.com/MorbeusDesign/SignUpForm
// Layout adapted from bootstrap-5-login-page register.html by Muhamad Nauval Azhar (MIT): https://github.com/nauvalazhar/bootstrap-5-login-page
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

define('REQUIRED_FIELD_ERROR', 'This field is required');

$errors = [];
$email = '';
$password = '';
$password_confirm = '';
$dob = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = post_data('email');
    $password = (string)($_POST['password'] ?? '');
    $password_confirm = (string)($_POST['password_confirm'] ?? '');
    $dob = post_data('dob');

    if (!$email) {
        $errors['email'] = REQUIRED_FIELD_ERROR;
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address, such as sam@example.com.';
    }
    if (!$password) {
        $errors['password'] = REQUIRED_FIELD_ERROR;
    } else if (mb_strlen($password) < 12) {
        $errors['password'] = 'Use at least 12 characters.';
    }
    if (!$password_confirm) {
        $errors['password_confirm'] = REQUIRED_FIELD_ERROR;
    }
    if ($password && $password_confirm && strcmp($password, $password_confirm) !== 0) {
        $errors['password_confirm'] = 'Please repeat the password correctly';
    }
    if (!$dob) {
        $errors['dob'] = REQUIRED_FIELD_ERROR;
    }

    if (!$errors) {
        $result = registerUser(db(), $email, $password, $dob, isset($_POST['parent_consent']));
        if ($result['ok']) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $result['user_id'];
            flash('success', 'Account created. Welcome to NeSL Pulse.');
            redirect('index.php');
        }
        $errors['form'] = implode(' ', $result['errors']);
    }
}

function post_data(string $field): string
{
    if (!isset($_POST[$field])) {
        return '';
    }
    return trim((string)$_POST[$field]);
}

function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

render_header('Create account');
?>
<section class="h-100">
    <div class="row justify-content-sm-center h-100">
        <div class="col-xxl-4 col-xl-5 col-lg-6 col-md-8 col-sm-10">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <h1 class="fs-4 card-title fw-bold mb-4">Register</h1>
                    <?php if (isset($errors['form'])): ?><div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
                    <form method="POST" novalidate autocomplete="off">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="mb-2 text-muted" for="email">E-Mail Address</label>
                            <input id="email" type="email" class="form-control<?= invalid($errors, 'email') ?>" name="email" value="<?= e($email) ?>" maxlength="254" required autofocus>
                            <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="mb-2 text-muted" for="password">Password</label>
                            <input id="password" type="password" class="form-control<?= invalid($errors, 'password') ?>" name="password" required>
                            <small class="form-text text-muted">At least 12 characters</small>
                            <div class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="mb-2 text-muted" for="password_confirm">Repeat your Password</label>
                            <input id="password_confirm" type="password" class="form-control<?= invalid($errors, 'password_confirm') ?>" name="password_confirm" required>
                            <div class="invalid-feedback"><?= e($errors['password_confirm'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="mb-2 text-muted" for="dob">Date of birth</label>
                            <input id="dob" type="date" class="form-control<?= invalid($errors, 'dob') ?>" name="dob" value="<?= e($dob) ?>" max="<?= date('Y-m-d') ?>" required>
                            <small class="form-text text-muted">Accounts for under 18s are private by default.</small>
                            <div class="invalid-feedback"><?= e($errors['dob'] ?? '') ?></div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="parent_consent" name="parent_consent">
                            <label class="form-check-label" for="parent_consent">I am a parent or guardian and I agree to this account (needed for under 13s)</label>
                        </div>
                        <div class="align-items-center d-flex">
                            <button type="submit" class="btn btn-accent ms-auto">Register</button>
                        </div>
                    </form>
                </div>
                <div class="card-footer py-3 border-0">
                    <div class="text-center">
                        Already have an account? <a href="login.php">Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php render_footer(); ?>
