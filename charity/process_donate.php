<?php
session_start();
require_once '../includes/config.php';

// Set content type for AJAX requests
header('Content-Type: application/json');

// Enable error logging
error_log("🔄 PROCESS_DONATE: Starting donation processing...");
error_log("🔄 PROCESS_DONATE: POST data: " . print_r($_POST, true));

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("❌ PROCESS_DONATE: Invalid request method");
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit();
}

// Validate required fields
error_log("🔄 PROCESS_DONATE: Starting field validation...");
$required_fields = ['donor_name', 'email', 'payment_method'];
$errors = [];

foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        error_log("❌ PROCESS_DONATE: Missing field: $field");
        $errors[] = "Vui lòng điền đầy đủ thông tin bắt buộc.";
        break;
    }
}
error_log("✅ PROCESS_DONATE: Required fields validation passed");

// Validate email format
if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Email không hợp lệ.";
}

// Validate phone number if provided
if (!empty($_POST['phone']) && !preg_match('/^[0-9]{10,11}$/', $_POST['phone'])) {
    $errors[] = "Số điện thoại không hợp lệ.";
}

// Validate donation amount
$amount = 0;
if (!empty($_POST['amount']) && empty($_POST['custom_amount'])) {
    $amount = intval($_POST['amount']);
} elseif (!empty($_POST['custom_amount'])) {
    $amount = intval($_POST['custom_amount']);
}

if ($amount < 10000) {
    $errors[] = "Số tiền quyên góp tối thiểu là 10,000đ.";
}

// Validate payment method
$allowed_payment_methods = ['momo', 'vnpay', 'bank', 'cash'];
$payment_method = $_POST['payment_method'];
if (!in_array($payment_method, $allowed_payment_methods)) {
    $errors[] = "Phương thức thanh toán không hợp lệ.";
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode('<br>', $errors)]);
    exit();
}

try {
    error_log("🔄 PROCESS_DONATE: Starting database operations...");

    // Validate blog post if specified (using event_id column for blog posts)
    $blog_post_id = !empty($_POST['event_id']) ? $_POST['event_id'] : null;
    $blog_post = null;
    if ($blog_post_id) {
        error_log("🔄 PROCESS_DONATE: Validating blog post ID: $blog_post_id");
        $stmt = $pdo->prepare("SELECT id, title FROM blog_posts WHERE id = ?");
        $stmt->execute([$blog_post_id]);
        $blog_post = $stmt->fetch();

        if (!$blog_post) {
            error_log("❌ PROCESS_DONATE: Blog post not found: $blog_post_id");
            echo json_encode(['success' => false, 'message' => 'Dự án không tồn tại hoặc đã kết thúc.']);
            exit();
        }
        error_log("✅ PROCESS_DONATE: Blog post validated: " . $blog_post['title']);
    }

    // Generate unique order ID
    $orderId = 'DONATE_' . time() . '_' . rand(1000, 9999);
    
    // Determine initial status based on payment method
    $initial_status = 'pending';
    if ($payment_method === 'bank' || $payment_method === 'cash') {
        $initial_status = 'awaiting_confirmation';
    }
    
    // Insert donation record with appropriate order ID column
    error_log("🔄 PROCESS_DONATE: Inserting donation record for payment method: $payment_method");
    error_log("🔄 PROCESS_DONATE: Order ID: $orderId, Amount: $amount");

    if ($payment_method === 'vnpay') {
        error_log("🔄 PROCESS_DONATE: Using VNPay column (vnpay_txn_ref)");
        $stmt = $pdo->prepare("
            INSERT INTO donations (
                event_id, donor_name, email, phone, amount, message,
                is_anonymous, status, payment_method, vnpay_txn_ref, donation_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
    } else {
        error_log("🔄 PROCESS_DONATE: Using MoMo column (momo_order_id)");
        $stmt = $pdo->prepare("
            INSERT INTO donations (
                event_id, donor_name, email, phone, amount, message,
                is_anonymous, status, payment_method, momo_order_id, donation_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
    }

    $stmt->execute([
        $blog_post_id, // Using event_id column for blog posts
        $_POST['donor_name'],
        $_POST['email'],
        $_POST['phone'] ?? null,
        $amount,
        $_POST['message'] ?? null,
        isset($_POST['anonymous']) ? 1 : 0,
        $initial_status,
        $payment_method,
        $orderId
    ]);

    $donation_id = $pdo->lastInsertId();
    error_log("✅ PROCESS_DONATE: Donation record created with ID: $donation_id");

    // Handle different payment methods
    error_log("🔄 PROCESS_DONATE: Processing payment method: $payment_method");

    switch ($payment_method) {
        case 'bank':
        case 'cash':
            error_log("✅ PROCESS_DONATE: Offline payment method - returning success");
            // For offline payments, return success with instructions
            // Note: Email will be sent when admin confirms the donation
            echo json_encode([
                'success' => true,
                'payment_method' => $payment_method,
                'donation_id' => $donation_id,
                'amount' => $amount,
                'message' => 'Đăng ký quyên góp thành công! Chúng tôi sẽ gửi email xác nhận sau khi xác minh thanh toán.'
            ]);
            break;
            
        case 'vnpay':
            error_log("🔄 PROCESS_DONATE: Processing VNPay payment...");
            // VNPay payment processing
            $vnpay_response = processVNPayPayment($donation_id, $orderId, $amount, $blog_post);
            if ($vnpay_response['success']) {
                error_log("✅ PROCESS_DONATE: VNPay URL generated, returning JSON...");
                error_log("🔄 PROCESS_DONATE: VNPay URL: " . $vnpay_response['payment_url']);
                // Return JSON response for AJAX handling
                echo json_encode([
                    'success' => true,
                    'payment_method' => 'vnpay',
                    'donation_id' => $donation_id,
                    'amount' => $amount,
                    'redirect' => $vnpay_response['payment_url'],
                    'message' => 'Đang chuyển đến VNPay...'
                ]);
                exit();
            } else {
                error_log("❌ PROCESS_DONATE: VNPay processing failed: " . $vnpay_response['message']);
                throw new Exception($vnpay_response['message']);
            }
            break;
            
        case 'momo':
        default:
            // MoMo payment processing
            $momo_response = processMoMoPayment($donation_id, $orderId, $amount, $blog_post);
            if ($momo_response['success']) {
                // Update donation with MoMo request ID
                $stmt = $pdo->prepare("UPDATE donations SET momo_request_id = ? WHERE id = ?");
                $stmt->execute([$momo_response['request_id'], $donation_id]);

                // Check if this is demo mode (fallback from API failure)
                if (isset($momo_response['demo_mode']) && $momo_response['demo_mode']) {
                    // Demo mode fallback - return JSON response for AJAX handling
                    echo json_encode([
                        'success' => true,
                        'payment_method' => 'momo_demo',
                        'donation_id' => $donation_id,
                        'amount' => $amount,
                        'message' => 'MoMo API tạm thời không khả dụng. Đang chuyển đến demo mode...',
                        'redirect' => $momo_response['payment_url']
                    ]);
                    exit();
                } else {
                    // Real MoMo - redirect to payment page
                    header('Location: ' . $momo_response['payment_url']);
                    exit();
                }
            } else {
                throw new Exception($momo_response['message']);
            }
            break;
    }

} catch (Exception $e) {
    error_log("Donation processing error: " . $e->getMessage());
    error_log("Donation processing error trace: " . $e->getTraceAsString());
    
    // Update donation status to failed if it was created
    if (isset($donation_id)) {
        try {
            $stmt = $pdo->prepare("UPDATE donations SET status = 'failed' WHERE id = ?");
            $stmt->execute([$donation_id]);
        } catch (PDOException $db_e) {
            error_log("Failed to update donation status: " . $db_e->getMessage());
        }
    }
    
    // For debugging, return the actual error message
    echo json_encode([
        'success' => false, 
        'message' => 'Lỗi: ' . $e->getMessage(),
        'debug' => true
    ]);
    exit();
}

// MoMo Payment Processing Function - QR Code Payment
function processMoMoPayment($donation_id, $orderId, $amount, $event) {
    // Try real MoMo API first with updated configuration
    $endpoint = "https://test-payment.momo.vn/v2/gateway/api/create";

    // Updated MoMo UAT credentials - try different set
    $partnerCode = 'MOMO';
    $accessKey = 'F8BBA842ECF85';
    $secretKey = 'K951B6PE1waDMi640xX08PD3vg6EkVlz';

    $orderInfo = "Quyên góp thiện nguyện";
    if ($event) {
        $orderInfo .= " - " . $event['title'];
    }

    $redirectUrl = "http://" . $_SERVER['HTTP_HOST'] . "/charity/momo_callback.php";
    $ipnUrl = $redirectUrl;
    $extraData = "";

    $requestId = time() . "";
    $requestType = "captureWallet"; // QR Code payment method
    
    // Create signature
    $rawHash = "accessKey=" . $accessKey . 
               "&amount=" . $amount . 
               "&extraData=" . $extraData . 
               "&ipnUrl=" . $ipnUrl . 
               "&orderId=" . $orderId . 
               "&orderInfo=" . $orderInfo . 
               "&partnerCode=" . $partnerCode . 
               "&redirectUrl=" . $redirectUrl . 
               "&requestId=" . $requestId . 
               "&requestType=" . $requestType;
    
    $signature = hash_hmac("sha256", $rawHash, $secretKey);
    
    $data = [
        'partnerCode' => $partnerCode,
        'partnerName' => "CONVOI Charity",
        'storeId' => "MomoTestStore",
        'requestId' => $requestId,
        'amount' => $amount,
        'orderId' => $orderId,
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

    // Log for debugging
    error_log("MoMo API Response: " . $response);
    error_log("MoMo API Parsed Result: " . print_r($result, true));

    if ($result && $result['resultCode'] == 0) {
        return [
            'success' => true,
            'payment_url' => $result['payUrl'],
            'request_id' => $requestId
        ];
    } else {
        // Log detailed error for admin debugging
        if ($result) {
            error_log("MoMo API Error - Code: " . ($result['resultCode'] ?? 'N/A') . ", Message: " . ($result['message'] ?? 'Unknown'));
        } else {
            error_log("MoMo API Error - Invalid response format. Response: " . $response);
        }

        // For localhost, fallback to demo mode if API fails
        if ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false) {
            error_log("MoMo API failed on localhost, falling back to demo mode");
            return [
                'success' => true,
                'payment_url' => "http://" . $_SERVER['HTTP_HOST'] . "/charity/momo_callback.php?orderId=" . $orderId . "&resultCode=0&amount=" . $amount . "&transId=DEMO_" . time(),
                'request_id' => time(),
                'demo_mode' => true
            ];
        }

        // For production, show user-friendly error
        $userMessage = "Hiện tại hệ thống MoMo đang bảo trì. Vui lòng thử lại sau hoặc chọn phương thức thanh toán khác (VNPay, Chuyển khoản).";
        return ['success' => false, 'message' => $userMessage];
    }
}

// VNPay Payment Processing Function
function processVNPayPayment($donation_id, $orderId, $amount, $event) {
    // VNPay configuration (Sandbox)
    $vnp_TmnCode = VNPAY_TMN_CODE;
    $vnp_HashSecret = VNPAY_HASH_SECRET;
    $vnp_Url = VNPAY_URL;
    // Use HTTPS for production hosting, HTTP for localhost
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    if ($_SERVER['HTTP_HOST'] !== 'localhost' && strpos($_SERVER['HTTP_HOST'], '127.0.0.1') === false) {
        $protocol = 'https'; // Force HTTPS for production
    }
    $vnp_Returnurl = $protocol . "://" . $_SERVER['HTTP_HOST'] . "/charity/vnpay_callback.php";
    
    $orderInfo = "Quyên góp thiện nguyện";
    if ($event) {
        $orderInfo .= " - " . $event['title'];
    }
    
    $vnp_TxnRef = $orderId;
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
    );
    
    if (!empty($vnp_BankCode)) {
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
    if (!empty($vnp_HashSecret)) {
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
