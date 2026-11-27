<?php
require_once __DIR__ . '/../core/core.php';

$message = $_SESSION['payment_error'] ?? 'Your payment could not be completed.';
unset($_SESSION['payment_error']);

require __DIR__ . '/layout/header.php';
?>

<div class="page page-payment-failed">
    <h1>Payment failed</h1>
    <p class="error"><?= htmlspecialchars($message) ?></p>

    <div class="cart-actions">
        <a class="btn" href="<?= base_url('views/payment.php') ?>">Try Again</a>
        <a class="btn btn-outline" href="<?= base_url('views/cart.php') ?>">Back to Cart</a>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>