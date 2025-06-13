<?php
session_start();
require_once '../includes/config.php';

// Check if cart exists and not empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Giỏ hàng trống']);
    exit();
}

// Validate POST data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Validate required fields
    $required_fields = ['customer_name', 'phone', 'email', 'shipping_address', 'city', 'district', 'payment_method'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            throw new Exception("Vui lòng điền đầy đủ thông tin: " . $field);
        }
    }
    
    // Sanitize input
    $customer_name = trim($_POST['customer_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $shipping_address = trim($_POST['shipping_address']);
    $city = trim($_POST['city']);
    $district = trim($_POST['district']);
    $ward = trim($_POST['ward'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $payment_method = $_POST['payment_method'];
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Email không hợp lệ");
    }
    
    // Validate phone
    if (!preg_match('/^[0-9]{10,11}$/', preg_replace('/\s/', '', $phone))) {
        throw new Exception("Số điện thoại không hợp lệ");
    }
    
    // Calculate order details
    $cart_products = [];
    $total_amount = 0;
    $product_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $stmt = $pdo->prepare("
        SELECT id, name, price, stock_quantity
        FROM products 
        WHERE id IN ($placeholders) AND status = 'active'
    ");
    $stmt->execute($product_ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Verify stock and calculate total
    foreach ($products as $product) {
        $quantity = $_SESSION['cart'][$product['id']];
        
        if ($product['stock_quantity'] < $quantity) {
            throw new Exception("Sản phẩm '{$product['name']}' không đủ số lượng trong kho");
        }
        
        $subtotal = $product['price'] * $quantity;
        $cart_products[] = [
            'product' => $product,
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
        
        $total_amount += $subtotal;
    }
    
    if (empty($cart_products)) {
        throw new Exception("Không có sản phẩm hợp lệ trong giỏ hàng");
    }
    
    // Generate order ID
    $order_id = 'ORD' . date('YmdHis') . rand(100, 999);
    
    // Set order status based on payment method
    $order_status = 'pending';
    switch ($payment_method) {
        case 'cod':
            $order_status = 'confirmed';
            break;
        case 'bank':
            $order_status = 'awaiting_payment';
            break;
        case 'momo':
        case 'vnpay':
            $order_status = 'pending';
            break;
    }
    
    // Create full shipping address
    $full_address = $shipping_address;
    if ($ward) $full_address .= ', ' . $ward;
    $full_address .= ', ' . $district . ', ' . $city;
    
    // Insert order
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_id, customer_name, email, phone, shipping_address, 
            total_amount, payment_method, status, notes, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $order_id,
        $customer_name,
        $email,
        $phone,
        $full_address,
        $total_amount,
        $payment_method,
        $order_status,
        $notes
    ]);
    
    $order_db_id = $pdo->lastInsertId();
    
    // Insert order items and update stock
    foreach ($cart_products as $item) {
        // Insert order item
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, price, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $order_db_id,
            $item['product']['id'],
            $item['quantity'],
            $item['product']['price'],
            $item['subtotal']
        ]);
        
        // Update product stock for confirmed orders (COD)
        if ($order_status === 'confirmed') {
            $stmt = $pdo->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity - ? 
                WHERE id = ? AND stock_quantity >= ?
            ");
            $stmt->execute([
                $item['quantity'],
                $item['product']['id'],
                $item['quantity']
            ]);
        }
    }
    
    // Handle different payment methods
    switch ($payment_method) {
        case 'cod':
            // COD - Order confirmed, clear cart
            $_SESSION['cart'] = [];
            $pdo->commit();
            
            $_SESSION['success_message'] = "Đơn hàng đã được đặt thành công! Chúng tôi sẽ liên hệ bạn sớm nhất.";
            header('Location: order_success.php?order_id=' . $order_id);
            exit();
            break;
            
        case 'bank':
            // Bank transfer - Return instructions
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'payment_method' => 'bank',
                'order_id' => $order_id,
                'amount' => number_format($total_amount),
                'phone' => $phone,
                'message' => 'Đơn hàng đã được tạo thành công!'
            ]);
            exit();
            break;
            
        case 'vnpay':
            // VNPay payment processing
            $vnpay_response = processVNPayPayment($order_db_id, $order_id, $total_amount);
            if ($vnpay_response['success']) {
                // Update order with VNPay transaction info
                $stmt = $pdo->prepare("UPDATE orders SET vnpay_txn_ref = ? WHERE id = ?");
                $stmt->execute([$vnpay_response['txn_ref'], $order_db_id]);
                
                $pdo->commit();
                
                // Redirect to VNPay
                header('Location: ' . $vnpay_response['payment_url']);
                exit();
            } else {
                throw new Exception($vnpay_response['message']);
            }
            break;
            
        case 'momo':
        default:
            // MoMo payment processing
            $momo_response = processMoMoPayment($order_db_id, $order_id, $total_amount);
            if ($momo_response['success']) {
                // Update order with MoMo request ID
                $stmt = $pdo->prepare("UPDATE orders SET momo_request_id = ? WHERE id = ?");
                $stmt->execute([$momo_response['request_id'], $order_db_id]);
                
                $pdo->commit();
                
                // Redirect to MoMo
                header('Location: ' . $momo_response['payment_url']);
                exit();
            } else {
                throw new Exception($momo_response['message']);
            }
            break;
    }

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Order processing error: " . $e->getMessage());
    
    // Update order status to failed if it was created
    if (isset($order_db_id)) {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'failed' WHERE id = ?");
            $stmt->execute([$order_db_id]);
        } catch (PDOException $db_e) {
            error_log("Failed to update order status: " . $db_e->getMessage());
        }
    }
    
    if ($_POST['payment_method'] === 'bank') {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    } else {
        $_SESSION['error_message'] = $e->getMessage();
        header('Location: checkout.php');
    }
    exit();
}

// MoMo Payment Processing Function
function processMoMoPayment($order_db_id, $order_id, $amount) {
    $endpoint = "https://test-payment.momo.vn/v2/gateway/api/create";
    
    $partnerCode = 'MOMOBKUN20180529'; // MoMo UAT partner code
    $accessKey = 'klm05TvNBzhg7h7j'; // MoMo UAT access key
    $secretKey = 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa'; // MoMo UAT secret key
    
    $orderInfo = "Thanh toán đơn hàng #" . $order_id;
    $redirectUrl = "http://" . $_SERVER['HTTP_HOST'] . "/MyFristWebsite/shop/momo_callback.php";
    $ipnUrl = $redirectUrl;
    $extraData = json_encode(['order_id' => $order_db_id]);
    
    $requestId = time() . "";
    $requestType = "captureWallet"; // Changed from payWithATM to captureWallet for QR payment
    
    // Create signature
    $rawHash = "accessKey=" . $accessKey . 
               "&amount=" . $amount . 
               "&extraData=" . $extraData . 
               "&ipnUrl=" . $ipnUrl . 
               "&orderId=" . $order_id . 
               "&orderInfo=" . $orderInfo . 
               "&partnerCode=" . $partnerCode . 
               "&redirectUrl=" . $redirectUrl . 
               "&requestId=" . $requestId . 
               "&requestType=" . $requestType;
    
    $signature = hash_hmac("sha256", $rawHash, $secretKey);
    
    $data = [
        'partnerCode' => $partnerCode,
        'partnerName' => "CONVOI Shop",
        'storeId' => "MomoTestStore",
        'requestId' => $requestId,
        'amount' => $amount,
        'orderId' => $order_id,
        'orderInfo' => $orderInfo,
        'redirectUrl' => $redirectUrl,
        'ipnUrl' => $ipnUrl,
        'lang' => 'vi',
        'extraData' => $extraData,
        'requestType' => $requestType,
        'signature' => $signature
    ];
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $endpoint,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($data))
        ]
    ]);
    
    $response = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);
    
    if ($err) {
        return ['success' => false, 'message' => "cURL Error: " . $err];
    }
    
    $result = json_decode($response, true);
    
    if ($result && $result['resultCode'] == 0) {
        return [
            'success' => true,
            'payment_url' => $result['payUrl'],
            'request_id' => $requestId
        ];
    } else {
        return ['success' => false, 'message' => "MoMo API Error: " . ($result['message'] ?? 'Unknown error')];
    }
}

// VNPay Payment Processing Function
function processVNPayPayment($order_db_id, $order_id, $amount) {
    // VNPay configuration (Sandbox)
    $vnp_TmnCode = VNPAY_TMN_CODE;
    $vnp_HashSecret = VNPAY_HASH_SECRET;
    $vnp_Url = VNPAY_URL;
    $vnp_Returnurl = "http://" . $_SERVER['HTTP_HOST'] . "/MyFristWebsite/shop/vnpay_callback.php";
    
    $orderInfo = "Thanh toán đơn hàng #" . $order_id;
    $vnp_TxnRef = $order_id;
    $vnp_OrderInfo = $orderInfo;
    $vnp_OrderType = 'billpayment';
    $vnp_Amount = $amount * 100; // VNPay requires amount in cents
    $vnp_Locale = 'vn';
    $vnp_BankCode = '';
    $vnp_IpAddr = $_SERVER['REMOTE_ADDR'];
    
    $inputData = array(
        "vnp_Version" => "2.1.0",
        "vnp_TmnCode" => $vnp_TmnCode,
        "vnp_Amount" => $vnp_Amount,
        "vnp_Command" => "pay",
        "vnp_CreateDate" => date('YmdHis'),
        "vnp_CurrCode" => "VND",
        "vnp_IpAddr" => $vnp_IpAddr,
        "vnp_Locale" => $vnp_Locale,
        "vnp_OrderInfo" => $vnp_OrderInfo,
        "vnp_OrderType" => $vnp_OrderType,
        "vnp_ReturnUrl" => $vnp_Returnurl,
        "vnp_TxnRef" => $vnp_TxnRef,
        "vnp_ExpireDate" => date('YmdHis', strtotime('+15 minutes'))
    );
    
    if (isset($vnp_BankCode) && $vnp_BankCode != "") {
        $inputData['vnp_BankCode'] = $vnp_BankCode;
    }
    
    ksort($inputData);
    $query = "";
    $i = 0;
    $hashdata = "";
    foreach ($inputData as $key => $value) {
        if ($i == 1) {
            $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
        } else {
            $hashdata .= urlencode($key) . "=" . urlencode($value);
            $i = 1;
        }
        $query .= urlencode($key) . "=" . urlencode($value) . '&';
    }
    
    $vnp_Url = $vnp_Url . "?" . $query;
    if (isset($vnp_HashSecret)) {
        $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
        $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
    }
    
    return [
        'success' => true,
        'payment_url' => $vnp_Url,
        'txn_ref' => $vnp_TxnRef
    ];
}
?>
