<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_login();

$paymentCart = new CartController();
$items = $paymentCart->getCartItems(get_ip());
$total = $paymentCart->getCartTotal(get_ip());

if (empty($items)) {
    $_SESSION['cart_flash'] = ['type' => 'error', 'text' => 'Your cart is empty.'];
    redirect(base_url('views/cart.php'));
}

$amountPesewas = (int) round($total * 100);

require __DIR__ . '/layout/header.php';
?>

<div class="page page-payment">
    <h1>Payment</h1>

    <table class="cart-table">
        <thead>
            <tr><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Total</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td>
                    <div class="cart-product">
                        <?php if (!empty($item['product_image'])): ?>
                            <img src="<?= base_url('images/products/' . rawurlencode($item['product_image'])) ?>"
                                 alt="<?= htmlspecialchars($item['product_title']) ?>">
                        <?php endif; ?>
                        <span><?= htmlspecialchars($item['product_title']) ?></span>
                    </div>
                </td>
                <td><?= (int) $item['qty'] ?></td>
                <td>GH₵ <?= number_format($item['product_price'], 2) ?></td>
                <td>GH₵ <?= number_format($item['qty'] * $item['product_price'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
            <tr class="subtotal-row">
                <td colspan="3">Total</td>
                <td>GH₵ <?= number_format($total, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="cart-actions">
        <button class="btn" type="button" onclick="payWithPaystack()">Pay with Paystack</button>
        <a class="btn btn-outline" href="<?= base_url('views/cart.php') ?>">Back to Cart</a>
    </div>
</div>

<script src="https://js.paystack.co/v2/inline.js"></script>
<script>
function payWithPaystack() {
    const popup = new PaystackPop();
    popup.newTransaction({
        key: <?= json_encode(PAYSTACK_PUBLIC_KEY) ?>,
        email: <?= json_encode($_SESSION['customer_email']) ?>,
        amount: <?= $amountPesewas ?>,
        currency: 'GHS',
        onSuccess: function (transaction) {
            window.location = <?= json_encode(base_url('actions/process_payment_action.php')) ?>
                + '?ref=' + encodeURIComponent(transaction.reference);
        },
        onCancel: function () {
            alert('Payment cancelled.');
        }
    });
}
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>