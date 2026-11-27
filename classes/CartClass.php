<?php

require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database
{
    public function isInCart($product_id, $ip)
    {
        $stmt = $this->conn->prepare('SELECT p_id FROM cart WHERE p_id = ? AND ip_add = ?');
        $stmt->bind_param('is', $product_id, $ip);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        return $exists;
    }

    public function addToCart($product_id, $qty, $ip, $customer_id = null)
    {
        $stmt = $this->conn->prepare('INSERT INTO cart (p_id, ip_add, c_id, qty) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isii', $product_id, $ip, $customer_id, $qty);

        if (!$stmt->execute()) {
            error_log('addToCart failed: ' . $stmt->error);
            $stmt->close();
            return false;
        }

        $stmt->close();
        return true;
    }

    public function getCartItems($ip)
    {
        $stmt = $this->conn->prepare(
            'SELECT cart.*, products.product_title, products.product_price, products.product_image
             FROM cart
             JOIN products ON cart.p_id = products.product_id
             WHERE cart.ip_add = ?'
        );
        $stmt->bind_param('s', $ip);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows ?: [];
    }

    public function getCartCount($ip)
    {
        $stmt = $this->conn->prepare('SELECT COUNT(*) FROM cart WHERE ip_add = ?');
        $stmt->bind_param('s', $ip);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        return (int) $count;
    }

    public function getCartTotal($ip)
    {
        $total = 0.0;

        foreach ($this->getCartItems($ip) as $item) {
            $total += $item['qty'] * $item['product_price'];
        }

        return $total;
    }

    // ---------- Task 12 ----------

    public function removeFromCart($product_id, $ip)
    {
        $stmt = $this->conn->prepare('DELETE FROM cart WHERE p_id = ? AND ip_add = ?');
        $stmt->bind_param('is', $product_id, $ip);
        $success = $stmt->execute();

        if (!$success) {
            error_log('removeFromCart failed: ' . $stmt->error);
        }

        $stmt->close();
        return $success;
    }

    public function updateQty($product_id, $new_qty, $ip)
    {
        if ($new_qty < 1) {
            return false;
        }

        $stmt = $this->conn->prepare('UPDATE cart SET qty = ? WHERE p_id = ? AND ip_add = ?');
        $stmt->bind_param('iis', $new_qty, $product_id, $ip);
        $success = $stmt->execute();

        if (!$success) {
            error_log('updateQty failed: ' . $stmt->error);
        }

        $stmt->close();
        return $success;
    }

        
    public function processPayment($customer_id, $ip, $reference, $amount)
    {
        $this->conn->begin_transaction();

        try {
            $invoiceNo = mt_rand(100000, 999999);
            $status    = 'paid';

            $stmt = $this->conn->prepare(
                'INSERT INTO orders (customer_id, invoice_no, order_date, order_status, amount, payment_ref)
                 VALUES (?, ?, CURDATE(), ?, ?, ?)'
            );
            $stmt->bind_param('iisds', $customer_id, $invoiceNo, $status, $amount, $reference);

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $orderId = $stmt->insert_id;
            $stmt->close();

            // Copy the cart rows into orderdetails
            $stmt = $this->conn->prepare(
                'INSERT INTO orderdetails (order_id, product_id, qty)
                 SELECT ?, p_id, qty FROM cart WHERE ip_add = ?'
            );
            $stmt->bind_param('is', $orderId, $ip);

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            if ($stmt->affected_rows < 1) {
                throw new Exception('Cart was empty');
            }

            $stmt->close();

            // Empty the cart
            $stmt = $this->conn->prepare('DELETE FROM cart WHERE ip_add = ?');
            $stmt->bind_param('s', $ip);

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $stmt->close();

            $this->conn->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('processPayment failed: ' . $e->getMessage());
            return false;
        }
    }

    // An order with its line items. Pass $customer_id to make sure customers
    // can only open their own invoices.
    public function getOrderById($order_id, $customer_id = null)
    {
        $sql = 'SELECT o.*, c.customer_name, c.customer_email
                FROM orders o
                JOIN customer c ON o.customer_id = c.customer_id
                WHERE o.order_id = ?';

        if ($customer_id !== null) {
            $sql .= ' AND o.customer_id = ?';
        }

        $stmt = $this->conn->prepare($sql);

        if ($customer_id !== null) {
            $stmt->bind_param('ii', $order_id, $customer_id);
        } else {
            $stmt->bind_param('i', $order_id);
        }

        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) {
            return false;
        }

        $stmt = $this->conn->prepare(
            'SELECT od.product_id, od.qty, p.product_title, p.product_price, p.product_image
             FROM orderdetails od
             JOIN products p ON od.product_id = p.product_id
             WHERE od.order_id = ?'
        );
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return ['order' => $order, 'items' => $items];
    }

    // Used to avoid recording the same payment twice
    public function getOrderIdByReference($reference, $customer_id)
    {
        $stmt = $this->conn->prepare('SELECT order_id FROM orders WHERE payment_ref = ? AND customer_id = ?');
        $stmt->bind_param('si', $reference, $customer_id);
        $stmt->execute();
        $stmt->bind_result($orderId);
        $found = $stmt->fetch();
        $stmt->close();

        return $found ? (int) $orderId : false;
    }
}