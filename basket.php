<?php
// Cart page adapted from shoppingcart by Natnael Bizuneh (MIT): https://github.com/nattyxo/shoppingcart
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

$pdo = db();
$errors = [];
$delivery = ['delivery_name' => '', 'address_line' => '', 'city' => '', 'postcode' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['remove']) && is_numeric($_POST['remove']) && isset($_SESSION['cart'][(int)$_POST['remove']])) {
        unset($_SESSION['cart'][(int)$_POST['remove']]);
        redirect('basket.php');
    }

    if (isset($_POST['update']) && isset($_SESSION['cart'])) {
        foreach ($_POST as $k => $v) {
            if (strpos($k, 'quantity') !== false && is_numeric($v)) {
                $id = str_replace('quantity-', '', $k);
                $quantity = (int)$v;
                if (is_numeric($id) && isset($_SESSION['cart'][(int)$id]) && $quantity > 0) {
                    $_SESSION['cart'][(int)$id] = min($quantity, MAX_QUANTITY);
                }
            }
        }
        flash('success', 'Basket updated.');
        redirect('basket.php');
    }

    if (isset($_POST['placeorder']) && !empty($_SESSION['cart'])) {
        if (logged_in_user_id() === 0) {
            flash('warning', 'Log in to place your order.');
            redirect('login.php?next=basket');
        }
        foreach ($delivery as $field => $_) {
            $delivery[$field] = (string)($_POST[$field] ?? '');
        }
        $errors = validate_delivery($delivery);
        $result = calculateBasket($pdo, cart_items($_SESSION['cart']));
        if (!$errors && $result['lines']) {
            $orderId = create_order($pdo, logged_in_user_id(), $result, $delivery);
            $_SESSION['cart'] = [];
            flash('success', 'Your order #' . $orderId . ' has been placed. Thank you!');
            redirect('basket.php');
        }
    }
}

$products_in_cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$result = calculateBasket($pdo, cart_items($products_in_cart));
$_SESSION['cart'] = array_column($result['lines'], 'item_quantity', 'product_id');

render_header('Basket');
?>
<?php foreach (array_unique($result['messages']) as $message): ?>
    <div class="alert alert-warning"><?= e($message) ?></div>
<?php endforeach; ?>

<h1 class="h4 mb-3">Shopping Cart</h1>
<form method="post">
    <?= csrf_field() ?>
    <table class="table align-middle">
        <thead>
            <tr>
                <th scope="col">Product</th>
                <th scope="col">Price</th>
                <th scope="col" style="width:7rem">Quantity</th>
                <th scope="col">Total</th>
                <th scope="col"><span class="visually-hidden">Remove</span></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($result['lines'])): ?>
            <tr>
                <td colspan="5" class="text-center">You have no products added in your Shopping Cart. <a href="shop.php">Go to the shop</a>.</td>
            </tr>
            <?php else: ?>
            <?php foreach ($result['lines'] as $line): ?>
            <tr>
                <td><?= e($line['product_name']) ?></td>
                <td><?= pence_to_money($line['unit_pence']) ?></td>
                <td>
                    <label class="visually-hidden" for="quantity-<?= $line['product_id'] ?>">Quantity for <?= e($line['product_name']) ?></label>
                    <input class="form-control form-control-sm" type="number" id="quantity-<?= $line['product_id'] ?>" name="quantity-<?= $line['product_id'] ?>"
                        value="<?= $line['item_quantity'] ?>" min="1" max="<?= MAX_QUANTITY ?>" required>
                </td>
                <td><?= pence_to_money($line['unit_pence'] * $line['item_quantity']) ?></td>
                <td><button class="btn btn-sm btn-secondary" name="remove" value="<?= $line['product_id'] ?>" formnovalidate>Remove</button></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <?php if ($result['lines']): ?>
    <div class="d-flex justify-content-between align-items-center">
        <button class="btn btn-secondary" name="update" value="1">Update</button>
        <div class="text-end">
            <div class="small text-muted">VAT included: <?= pence_to_money($result['vat_pence']) ?></div>
            <div class="h5 mb-0">Subtotal: <?= pence_to_money($result['total_pence']) ?></div>
        </div>
    </div>
    <?php endif; ?>
</form>

<?php if ($result['lines']): ?>
<div class="row mt-4"><div class="col-lg-6">
    <div class="card"><div class="card-body">
        <h2 class="h5">Delivery address</h2>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <?php
            $fields = ['delivery_name' => 'Full name', 'address_line' => 'Street and house number', 'city' => 'Town or city', 'postcode' => 'Postcode'];
            foreach ($fields as $name => $label): ?>
                <div class="mb-3">
                    <label class="form-label" for="<?= $name ?>"><?= $label ?></label>
                    <input class="form-control<?= isset($errors[$name]) ? ' is-invalid' : '' ?>" id="<?= $name ?>" name="<?= $name ?>" value="<?= e($delivery[$name]) ?>" maxlength="100" required>
                    <div class="invalid-feedback"><?= e($errors[$name] ?? '') ?></div>
                </div>
            <?php endforeach; ?>
            <button class="btn btn-accent w-100" name="placeorder" value="1">Place Order</button>
            <div class="form-text mt-2">You would pay on the payment provider's page. We never see or store card details.</div>
        </form>
    </div></div>
</div></div>
<?php endif; ?>
<?php render_footer(); ?>
