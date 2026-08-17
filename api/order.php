<?php
/**
 * DeepSell - Order Processing & WhatsApp Checkout API Endpoint
 * POST /api/order.php
 */

require_once __DIR__ . '/db.php';

// Accept only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Only POST method is allowed', 405);
}

// Get JSON input body or POST parameters
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data || !is_array($data)) {
    $data = $_POST;
}

// Extract customer details
$customerName = isset($data['customer_name']) ? trim(strip_tags((string)$data['customer_name'])) : '';
$customerPhone = isset($data['customer_phone']) ? trim(strip_tags((string)$data['customer_phone'])) : '';
$customerAddress = isset($data['customer_address']) ? trim(strip_tags((string)$data['customer_address'])) : '';
$customerNote = isset($data['customer_note']) ? trim(strip_tags((string)$data['customer_note'])) : '';
$items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];

// Basic validation
if (empty($customerName)) {
    jsonError('Customer name is required', 422);
}
if (empty($customerPhone)) {
    jsonError('Customer phone number is required', 422);
}
if (empty($customerAddress)) {
    jsonError('Delivery address is required', 422);
}
if (empty($items)) {
    jsonError('Shopping cart is empty', 422);
}

try {
    $db = getDBConnection();
    $settings = getStoreSettings();

    $storeName = $settings['store_name'] ?? 'DeepSell';
    $rawWaNumber = $settings['whatsapp_number'] ?? '94771234567';
    // Clean WhatsApp number (digits only for wa.me URL)
    $waNumber = preg_replace('/[^0-9]/', '', $rawWaNumber);
    $currencySymbol = $settings['currency_symbol'] ?? 'Rs. ';

    // Begin database transaction
    $db->beginTransaction();

    $validatedItems = [];
    $orderTotal = 0.00;

    // Check each product against MySQL database (never trust client prices or stock)
    $prodStmt = $db->prepare("SELECT id, name, price, discount_price, stock_quantity, status
                              FROM products
                              WHERE id = :id FOR UPDATE");

    foreach ($items as $item) {
        $productId = isset($item['product_id']) ? (int)$item['product_id'] : 0;
        $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;

        if ($productId <= 0 || $quantity <= 0) {
            $db->rollBack();
            jsonError('Invalid product or quantity in cart items', 422);
        }

        $prodStmt->execute([':id' => $productId]);
        $product = $prodStmt->fetch();

        if (!$product) {
            $db->rollBack();
            jsonError("Product #{$productId} was not found in our catalog", 404);
        }

        if ($product['status'] !== 'active') {
            $db->rollBack();
            jsonError("Product '{$product['name']}' is currently not available for purchase", 400);
        }

        if ((int)$product['stock_quantity'] < $quantity) {
            $db->rollBack();
            jsonError("Insufficient stock for '{$product['name']}'. Only {$product['stock_quantity']} left in stock.", 400);
        }

        // Calculate actual unit price from MySQL
        $discountPrice = $product['discount_price'] !== null ? (float)$product['discount_price'] : 0.0;
        $normalPrice = (float)$product['price'];
        $unitPrice = ($discountPrice > 0 && $discountPrice < $normalPrice) ? $discountPrice : $normalPrice;
        $subtotal = $unitPrice * $quantity;

        $orderTotal += $subtotal;

        $validatedItems[] = [
            'product_id'   => (int)$product['id'],
            'product_name' => $product['name'],
            'quantity'     => $quantity,
            'unit_price'   => $unitPrice,
            'subtotal'     => $subtotal,
            'current_stock'=> (int)$product['stock_quantity']
        ];
    }

    // 1. Insert Order
    $orderSql = "INSERT INTO orders (customer_name, customer_phone, customer_address, customer_note, total_amount, status, created_at)
                 VALUES (:customer_name, :customer_phone, :customer_address, :customer_note, :total_amount, 'Pending', NOW())";
    $orderInsert = $db->prepare($orderSql);
    $orderInsert->execute([
        ':customer_name'    => $customerName,
        ':customer_phone'   => $customerPhone,
        ':customer_address' => $customerAddress,
        ':customer_note'    => $customerNote,
        ':total_amount'     => $orderTotal
    ]);

    $orderId = (int)$db->lastInsertId();

    // 2. Insert Order Items & 3. Decrement Product Stock
    $itemInsert = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal)
                                VALUES (:order_id, :product_id, :product_name, :quantity, :unit_price, :subtotal)");

    $stockUpdate = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - :qty WHERE id = :id");

    foreach ($validatedItems as $item) {
        $itemInsert->execute([
            ':order_id'     => $orderId,
            ':product_id'   => $item['product_id'],
            ':product_name' => $item['product_name'],
            ':quantity'     => $item['quantity'],
            ':unit_price'   => $item['unit_price'],
            ':subtotal'     => $item['subtotal']
        ]);

        $stockUpdate->execute([
            ':qty' => $item['quantity'],
            ':id'  => $item['product_id']
        ]);
    }

    // Commit Transaction
    $db->commit();

    // Generate formatted WhatsApp message text
    $msgLines = [];
    $msgLines[] = "Hello {$storeName},";
    $msgLines[] = "";
    $msgLines[] = "I would like to place an order (Order #{$orderId}).";
    $msgLines[] = "";
    $msgLines[] = "Customer:";
    $msgLines[] = $customerName;
    $msgLines[] = "";
    $msgLines[] = "Phone:";
    $msgLines[] = $customerPhone;
    $msgLines[] = "";
    $msgLines[] = "Address:";
    $msgLines[] = $customerAddress;
    
    if (!empty($customerNote)) {
        $msgLines[] = "";
        $msgLines[] = "Note:";
        $msgLines[] = $customerNote;
    }

    $msgLines[] = "";
    $msgLines[] = "Order:";
    $itemIndex = 1;
    foreach ($validatedItems as $item) {
        $formattedSubtotal = number_format($item['subtotal'], 0);
        $msgLines[] = "{$itemIndex}. {$item['product_name']} x {$item['quantity']} - {$currencySymbol}{$formattedSubtotal}";
        $itemIndex++;
    }

    $formattedTotal = number_format($orderTotal, 0);
    $msgLines[] = "";
    $msgLines[] = "Total:";
    $msgLines[] = "{$currencySymbol}{$formattedTotal}";
    $msgLines[] = "";
    $msgLines[] = "Thank you.";

    $plainMessage = implode("\n", $msgLines);
    $encodedMessage = rawurlencode($plainMessage);
    $whatsappUrl = "https://wa.me/{$waNumber}?text={$encodedMessage}";

    jsonResponse([
        'success'        => true,
        'order_id'       => $orderId,
        'total_amount'   => $orderTotal,
        'currency_symbol'=> $currencySymbol,
        'whatsapp_url'   => $whatsappUrl,
        'message_text'   => $plainMessage,
        'message'        => 'Order placed successfully and recorded in database.'
    ], 201);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonError('Failed to process order: ' . $e->getMessage(), 500);
}
