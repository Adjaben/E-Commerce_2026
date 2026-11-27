<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_login();

function payment_failed($message)
{
    $_SESSION['payment_error'] = $message;
    redirect(base_url('views/payment_failed.php'));
}

function paystack_verify($reference)
{
    $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Cache-Control: no-cache',
        ],
        CURLOPT_TIMEOUT        => 20,
    ]);

    $body = curl_exec($ch);

    if ($body === false) {
        error_log('Paystack cURL error: ' . curl_error($ch));
        return null;
    }

    return json_decode($body, true);
}

$reference = trim($_GET['ref'] ?? '');

if ($reference === '' || !preg_match('/^[A-Za-z0-9_\-\.=]+$/', $reference)) {
    payment_failed('Invalid payment reference.');
}

$customerId = (int) $_SESSION['customer_id'];
$ip         = get_ip();
$cart       = new CartController();

// Already recorded (page reloaded)? Go straight to the invoice.
$existing = $cart->getOrderIdByReference($reference, $customerId);
if ($existing) {
    redirect(base_url('views/payment_success.php?order_id=' . $existing));
}

// 1. Ask Paystack whether this payment really succeeded
$result = paystack_verify($reference);

if (!$result || empty($result['status']) || ($result['data']['status'] ?? '') !== 'success') {
    payment_failed('We could not confirm your payment. Reference: ' . $reference);
}

// 2. The amount paid must match the cart total worked out on the server
$expected = (int) round($cart->getCartTotal($ip) * 100);

if ($expected < 1 || (int) $result['data']['amount'] !== $expected || ($result['data']['currency'] ?? '') !== 'GHS') {
    payment_failed('The amount paid did not match your cart. Please contact support with reference: ' . $reference);
}

// 3. Record the order and empty the cart
$orderId = $cart->processPayment($customerId, $ip, $reference, $expected / 100);

if (!$orderId) {
    payment_failed('Your payment went through but the order could not be saved. Please contact support with reference: ' . $reference);
}

// 4. Confirmation email (best effort; a mail problem never blocks the order)
$details = $cart->getOrderById($orderId, $customerId);

if ($details) {
    $lines = [];
    foreach ($details['items'] as $item) {
        $lines[] = $item['qty'] . ' x ' . $item['product_title'] . ' - GHS ' . number_format($item['qty'] * $item['product_price'], 2);
    }

    $message = "Thank you for your order.\n\n"
             . 'Invoice no: ' . $details['order']['invoice_no'] . "\n\n"
             . implode("\n", $lines) . "\n\n"
             . 'Total: GHS ' . number_format($details['order']['amount'], 2) . "\n";

    @mail($details['order']['customer_email'], 'Your Shoppn order #' . $details['order']['invoice_no'], $message, 'From: no-reply@shoppn.local');
}

redirect(base_url('views/payment_success.php?order_id=' . $orderId));