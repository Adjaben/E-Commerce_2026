<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_login();

$orderId = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$orderId) {
    redirect(base_url('index.php'));
}

$receiptController = new CartController();
$details = $receiptController->getOrderById($orderId, (int) $_SESSION['customer_id']);

if (!$details) {
    redirect(base_url('index.php'));
}

$order = $details['order'];
$items = $details['items'];

require __DIR__ . '/layout/header.php';
?>

<div class="receipt-wrap">
    <p class="success no-print">Payment successful. Thank you for your order!</p>

    <div class="receipt">
        <div class="receipt-header">
            <span class="receipt-logo">Shoppn</span>
            <div class="receipt-title">
                <span>Receipt</span>
                <strong>#<?= (int) $order['invoice_no'] ?></strong>
            </div>
        </div>

        <div class="receipt-body">
            <div class="receipt-status">PAID</div>

            <div class="receipt-meta">
                <div>
                    <span>Date</span>
                    <?= htmlspecialchars(date('j F Y', strtotime($order['order_date']))) ?>
                </div>
                <div>
                    <span>Order no</span>
                    <?= (int) $order['order_id'] ?>
                </div>
                <div>
                    <span>Billed to</span>
                    <?= htmlspecialchars($order['customer_name']) ?><br>
                    <?= htmlspecialchars($order['customer_email']) ?>
                </div>
                <div class="ref">
                    <span>Payment ref</span>
                    <?= htmlspecialchars($order['payment_ref']) ?>
                </div>
            </div>

            <table class="receipt-table">
                <thead>
                    <tr><th>Item</th><th>Qty</th><th>Unit price</th><th>Total</th></tr>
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
                </tbody>
            </table>

            <div class="receipt-total">
                <span>Total paid</span>
                <strong>GH₵ <?= number_format($order['amount'], 2) ?></strong>
            </div>
        </div>

        <div class="receipt-footer">
            <strong>Thank you for shopping with Shoppn</strong>
            Paid securely with Paystack
        </div>
    </div>

    <div class="cart-actions no-print">
        <button class="btn" type="button" onclick="window.print()">Print / Save as PDF</button>
        <a class="btn btn-outline" href="<?= base_url('index.php') ?>">Continue Shopping</a>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>