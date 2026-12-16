<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

session_start();

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_check(): void
{
    $sent = (string)($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $sent)) {
        http_response_code(400);
        exit('The form expired. Go back, refresh the page and try again.');
    }
}

function pence_to_money(int $pence): string
{
    return '£' . number_format($pence / 100, 2);
}

function logged_in_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function current_role(): string
{
    if (logged_in_user_id() === 0) {
        return '';
    }
    $stmt = db()->prepare('SELECT user_role FROM user WHERE user_id = :id');
    $stmt->execute([':id' => logged_in_user_id()]);
    return (string)$stmt->fetchColumn();
}

function render_header(string $title, string $extraHead = ''): void
{
    $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $highContrast = !empty($_SESSION['high_contrast']);
    $basketCount = array_sum($_SESSION['cart'] ?? []);
    $links = [
        'index.php'    => 'Live match',
        'shop.php'     => 'Shop',
        'basket.php'   => 'Basket (' . $basketCount . ')',
    ];
    if (current_role() === 'sponsor') {
        $links['sponsor.php'] = 'Sponsor report';
    }
    ?>
<!DOCTYPE html>
<html lang="en-GB" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | NeSL Pulse</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <?= $extraHead ?>
</head>
<body class="<?= !empty($_SESSION['high_contrast']) ? 'high-contrast' : '' ?>">
<a class="visually-hidden-focusable" href="#main">Skip to main content</a>
<nav class="navbar navbar-expand site-nav" aria-label="Main">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">NeSL <span class="accent">Pulse</span></a>
        <ul class="navbar-nav flex-row flex-wrap me-auto gap-3">
            <?php foreach ($links as $file => $label): ?>
                <li class="nav-item"><a class="nav-link<?= $page === $file ? ' active' : '' ?>" href="<?= e($file) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <div class="d-flex gap-2">
            <?php if (logged_in_user_id() > 0): ?>
                <a class="btn btn-sm btn-secondary" href="login.php?logout=1">Log out</a>
            <?php else: ?>
                <a class="btn btn-sm btn-secondary" href="login.php">Log in</a>
                <a class="btn btn-sm btn-accent" href="register.php">Create account</a>
            <?php endif; ?>
                        <form method="post" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="toggle_contrast" value="1">
                <button class="btn btn-sm btn-secondary<?= $highContrast ? ' active' : '' ?>" aria-pressed="<?= $highContrast ? 'true' : 'false' ?>">High contrast</button>
            </form>
        </div>
    </div>
</nav>
<main id="main" class="container py-4">
    <h1 class="h3 mb-3"><?= e($title) ?></h1>
    <?php foreach ($_SESSION['flash'] ?? [] as [$type, $message]): ?>
        <div class="alert alert-<?= e($type) ?>" role="status"><?= e($message) ?></div>
    <?php endforeach; unset($_SESSION['flash']); ?>
<?php
}

function render_footer(): void
{
    ?>
</main>
<footer class="container py-4 small text-muted">NeSL Pulse prototype for the Google and NeSL brief. Card details are never stored.</footer>
</body>
</html>
<?php
}

function placeholder_box(string $title, string $text): void
{
    ?>
    <div class="placeholder-box mb-3">
        <div class="d-flex justify-content-between align-items-start">
            <h2 class="h6 mb-1"><?= e($title) ?></h2>
            <span class="badge badge-placeholder">Placeholder</span>
        </div>
        <p class="mb-0 text-muted"><?= e($text) ?></p>
    </div>
    <?php
}

// From my Task 1 AI log (problem 1: account registration)
function registerUser(PDO $pdo, string $email, string $password, string $dob, bool $parentConsent): array
{
    $errors = [];
    $email = trim($email);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $errors[] = 'Enter a valid email address, such as sam@example.com.';
    }
    if (mb_strlen($password) < 12) {
        $errors[] = 'Use at least 12 characters.';
    }

    $age = 0;
    $birth = DateTimeImmutable::createFromFormat('!Y-m-d', $dob);
    $now = new DateTimeImmutable('now');
    if ($birth === false || $birth > $now) {
        $errors[] = 'Enter a valid date of birth.';
    } else {
        $age = $birth->diff($now)->y;
        if ($age < 13 && !$parentConsent) {
            $errors[] = 'A parent must agree before you can register.';
        }
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors, 'user_id' => 0];
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "INSERT INTO user (email, password_hash, user_dob, user_role, is_private)
             VALUES (:email, :hash, :dob, 'fan', :private)"
        );
        $stmt->execute([
            ':email'   => $email,
            ':hash'    => password_hash($password, PASSWORD_DEFAULT),
            ':dob'     => $birth->format('Y-m-d'),
            ':private' => $age < 18 ? 1 : 0,
        ]);
        $userId = (int)$pdo->lastInsertId();

        if ($age < 13) {
            $consent = $pdo->prepare(
                "INSERT INTO consent_record (user_id, consent_type, is_given, given_at)
                 VALUES (:id, 'parent', 1, NOW())"
            );
            $consent->execute([':id' => $userId]);
        }
        $pdo->commit();
        return ['ok' => true, 'errors' => [], 'user_id' => $userId];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'errors' => ['This email is already registered.'], 'user_id' => 0];
        }
        error_log($e->getMessage());
        return ['ok' => false, 'errors' => ['Something went wrong. Please try again.'], 'user_id' => 0];
    }
}

function loginUser(PDO $pdo, string $email, string $password): array
{
    $stmt = $pdo->prepare('SELECT user_id, password_hash, failed_login_count, locked_until FROM user WHERE email = :e');
    $stmt->execute([':e' => trim($email)]);
    $user = $stmt->fetch();
    if ($user === false) {
        return ['ok' => false, 'error' => 'Email or password is not correct.'];
    }
    $userId = (int)$user['user_id'];
    $now = date('Y-m-d H:i:s');

    if ($user['locked_until'] !== null && $user['locked_until'] > $now) {
        return ['ok' => false, 'error' => 'Too many attempts. Try again later.'];
    }

    if (!password_verify($password, (string)$user['password_hash'])) {
        $count = (int)$user['failed_login_count'] + 1;
        $lockedUntil = null;
        if ($count >= MAX_FAILED_LOGINS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60);
        }
        $pdo->prepare('UPDATE user SET failed_login_count = :c, locked_until = :l WHERE user_id = :id')
            ->execute([':c' => $count, ':l' => $lockedUntil, ':id' => $userId]);
        return ['ok' => false, 'error' => $lockedUntil ? 'Too many attempts. Try again later.' : 'Email or password is not correct.'];
    }

    $pdo->prepare('UPDATE user SET failed_login_count = 0, locked_until = NULL WHERE user_id = :id')->execute([':id' => $userId]);
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    return ['ok' => true, 'error' => ''];
}

function match_score(PDO $pdo, int $matchId): array
{
    $stmt = $pdo->prepare(
        "SELECT SUM(CASE WHEN e.team_id = f.home_team_id THEN 1 ELSE 0 END) AS home_rounds,
                SUM(CASE WHEN e.team_id = f.away_team_id THEN 1 ELSE 0 END) AS away_rounds
         FROM fixture f
         LEFT JOIN match_event e ON e.match_id = f.match_id AND e.event_type = 'round_won'
         WHERE f.match_id = :m"
    );
    $stmt->execute([':m' => $matchId]);
    $row = $stmt->fetch();
    return [(int)($row['home_rounds'] ?? 0), (int)($row['away_rounds'] ?? 0)];
}

// From my Task 1 AI log (problem 4: basket total)
function calculateBasket(PDO $pdo, array $basket): array
{
    $lines = [];
    $messages = [];
    $totalPence = 0;

    $stmt = $pdo->prepare(
        'SELECT product_name, product_price, stock_count FROM product WHERE product_id = :id'
    );

    foreach ($basket as $item) {
        $stmt->execute([':id' => (int)$item['product_id']]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($product === false) {
            $messages[] = 'An item is no longer available and was removed.';
            continue;
        }

        $qty = max(1, min((int)$item['item_quantity'], MAX_QUANTITY));
        $stock = (int)$product['stock_count'];
        if ($qty > $stock) {
            $qty = $stock;
            $messages[] = "Only $stock left in stock for " . $product['product_name'] . '.';
            if ($qty === 0) {
                continue;
            }
        }

        $unitPence = (int)round((float)$product['product_price'] * 100);
        $totalPence += $unitPence * $qty;
        $lines[] = [
            'product_id'    => (int)$item['product_id'],
            'product_name'  => $product['product_name'],
            'item_quantity' => $qty,
            'unit_pence'    => $unitPence,
        ];
    }

    $vatPence = intdiv($totalPence * VAT_RATE_PERCENT, 100 + VAT_RATE_PERCENT);

    return [
        'lines'       => $lines,
        'total_pence' => $totalPence,
        'vat_pence'   => $vatPence,
        'messages'    => $messages,
    ];
}

function cart_items(array $cart): array
{
    $items = [];
    foreach ($cart as $productId => $quantity) {
        $items[] = ['product_id' => (int)$productId, 'item_quantity' => (int)$quantity];
    }
    return $items;
}

function validate_delivery(array $input): array
{
    $errors = [];
    if (trim((string)($input['delivery_name'] ?? '')) === '') {
        $errors['delivery_name'] = 'Enter your full name.';
    }
    if (trim((string)($input['address_line'] ?? '')) === '') {
        $errors['address_line'] = 'Enter your street and house number.';
    }
    if (!preg_match('/^[\p{L} ]+$/u', trim((string)($input['city'] ?? '')))) {
        $errors['city'] = 'Enter your town or city.';
    }
    if (!preg_match('/^[A-Z]{1,2}\d[A-Z\d]? ?\d[A-Z]{2}$/i', trim((string)($input['postcode'] ?? '')))) {
        $errors['postcode'] = 'Enter a valid UK postcode, such as SW1A 1AA.';
    }
    return $errors;
}

function create_order(PDO $pdo, int $userId, array $basketResult, array $delivery): int
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO `order` (user_id, order_status, order_total, delivery_name, address_line, city, postcode)
             VALUES (:u, 'basket', :t, :n, :a, :c, :p)"
        );
        $stmt->execute([
            ':u' => $userId,
            ':t' => number_format($basketResult['total_pence'] / 100, 2, '.', ''),
            ':n' => trim($delivery['delivery_name']),
            ':a' => trim($delivery['address_line']),
            ':c' => trim($delivery['city']),
            ':p' => strtoupper(trim($delivery['postcode'])),
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $item = $pdo->prepare('INSERT INTO order_item (order_id, product_id, item_quantity, unit_price) VALUES (:o, :p, :q, :u)');
        foreach ($basketResult['lines'] as $line) {
            $item->execute([
                ':o' => $orderId,
                ':p' => $line['product_id'],
                ':q' => $line['item_quantity'],
                ':u' => number_format($line['unit_pence'] / 100, 2, '.', ''),
            ]);
        }
        $pdo->commit();
        return $orderId;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('create_order failed: ' . $e->getMessage());
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_contrast'])) {
    csrf_check();
    $_SESSION['high_contrast'] = empty($_SESSION['high_contrast']);
    redirect(basename($_SERVER['SCRIPT_NAME']) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
}
