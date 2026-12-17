<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // Add to cart logic adapted from shoppingcart by Natnael Bizuneh (MIT): https://github.com/nattyxo/shoppingcart
    if (isset($_POST['product_id'], $_POST['quantity']) && is_numeric($_POST['product_id']) && is_numeric($_POST['quantity'])) {
        $product_id = (int)$_POST['product_id'];
        $quantity = (int)$_POST['quantity'];
        $stmt = $pdo->prepare('SELECT * FROM product WHERE product_id = ?');
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            flash('danger', 'That item is not available.');
        } elseif ((int)$product['stock_count'] < 1) {
            flash('warning', 'That item is out of stock.');
        } elseif ($quantity > 0) {
            if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                if (array_key_exists($product_id, $_SESSION['cart'])) {
                    $_SESSION['cart'][$product_id] = min(MAX_QUANTITY, $_SESSION['cart'][$product_id] + $quantity);
                } else {
                    $_SESSION['cart'][$product_id] = min(MAX_QUANTITY, $quantity);
                }
            } else {
                $_SESSION['cart'] = [$product_id => min(MAX_QUANTITY, $quantity)];
            }
            flash('success', $product['product_name'] . ' was added to your basket.');
        }
    }
    redirect('shop.php');
}

$search = trim((string)($_GET['q'] ?? ''));
$stmt = $pdo->prepare('SELECT * FROM product WHERE product_name LIKE :q ORDER BY product_category, product_name');
$stmt->execute([':q' => '%' . $search . '%']);
$products = $stmt->fetchAll();

render_header('Shop');
?>
<form method="get" class="row g-2 mb-4" role="search">
    <div class="col-sm-8 col-md-6">
        <label class="visually-hidden" for="q">Search the shop</label>
        <input class="form-control" id="q" name="q" value="<?= e($search) ?>" placeholder="Search products" maxlength="80">
    </div>
    <div class="col-auto"><button class="btn btn-secondary">Search</button></div>
</form>

<div class="row g-3 mb-4">
    <?php if (!$products): ?><p class="text-muted">No products found.</p><?php endif; ?>
    <?php foreach ($products as $p): ?>
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100">
                <?php if (is_file(__DIR__ . '/assets/img/product-' . (int)$p['product_id'] . '.svg')): ?>
                    <img src="assets/img/product-<?= (int)$p['product_id'] ?>.svg" class="card-img-top product-img" alt="<?= e($p['product_name']) ?>">
                <?php endif; ?>
                <div class="card-body d-flex flex-column">
                <div class="small text-muted"><?= e($p['product_category']) ?></div>
                <h2 class="h6"><?= e($p['product_name']) ?></h2>
                <div class="mb-3"><?= pence_to_money((int)round((float)$p['product_price'] * 100)) ?> <span class="small text-muted">inc. VAT</span></div>
                <form method="post" class="mt-auto">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <?php if ((int)$p['stock_count'] < 1): ?>
                        <button class="btn btn-secondary w-100" disabled>Out of stock</button>
                    <?php else: ?>
                        <button class="btn btn-accent w-100">Add to basket</button>
                    <?php endif; ?>
                </form>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<?php render_footer(); ?>
