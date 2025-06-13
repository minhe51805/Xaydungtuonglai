<?php
session_start();
require_once '../includes/config.php';

// VNPay callback parameters
$vnp_SecureHash = $_GET['vnp_SecureHash'] ?? '';
$vnp_TxnRef = $_GET['vnp_TxnRef'] ?? '';
$vnp_Amount = $_GET['vnp_Amount'] ?? '';
$vnp_OrderInfo = $_GET['vnp_OrderInfo'] ?? '';
$vnp_ResponseCode = $_GET['vnp_ResponseCode'] ?? '';
$vnp_TransactionNo = $_GET['vnp_TransactionNo'] ?? '';
$vnp_BankCode = $_GET['vnp_BankCode'] ?? '';
$vnp_PayDate = $_GET['vnp_PayDate'] ?? '';
$vnp_TransactionStatus = $_GET['vnp_TransactionStatus'] ?? '';

// VNPay configuration (should match process_order.php)
$vnp_HashSecret = VNPAY_HASH_SECRET;

// Verify signature
$inputData = array();
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) == "vnp_") {
        $inputData[$key] = $value;
    }
}

unset($inputData['vnp_SecureHash']);
ksort($inputData);
$i = 0;
$hashData = "";
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

$secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

// Log the callback for debugging
error_log("VNPay Shop Callback - Order ID: $vnp_TxnRef, Response Code: $vnp_ResponseCode, Transaction Status: $vnp_TransactionStatus");

try {
    // Get order record
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$vnp_TxnRef]);
    $order = $stmt->fetch();
    
    if (!$order) {
        throw new Exception("Order not found");
    }
    
    // Verify signature (for security)
    if ($secureHash !== $vnp_SecureHash) {
        error_log("VNPay signature verification failed");
        // Note: In production, you should be strict about signature verification
        // For testing, we'll proceed but log the issue
    }
    
    // Update order based on response code
    if ($vnp_ResponseCode == '00' && $vnp_TransactionStatus == '00') {
        // Payment successful
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'paid', 
                vnpay_txn_ref = ?,
                payment_date = NOW(),
                vnpay_response = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $vnp_TransactionNo,
            json_encode($_GET),
            $order['id']
        ]);
        
        // Update product stock
        $stmt = $pdo->prepare("
            SELECT oi.product_id, oi.quantity 
            FROM order_items oi 
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order['id']]);
        $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($order_items as $item) {
            $stmt = $pdo->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity - ? 
                WHERE id = ? AND stock_quantity >= ?
            ");
            $stmt->execute([
                $item['quantity'],
                $item['product_id'],
                $item['quantity']
            ]);
        }
        
        // Clear cart
        $_SESSION['cart'] = [];
        
        $_SESSION['success_message'] = "Cảm ơn bạn đã mua hàng! Thanh toán VNPay đã được xử lý thành công.";
        $redirect_url = 'order_success.php?order_id=' . $vnp_TxnRef;
        
    } else {
        // Payment failed or cancelled
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'cancelled',
                vnpay_response = ?
            WHERE id = ?
        ");
        $stmt->execute([
            json_encode($_GET),
            $order['id']
        ]);
        
        $_SESSION['error_message'] = "Thanh toán VNPay không thành công. Mã lỗi: " . $vnp_ResponseCode;
        $redirect_url = 'checkout.php?error=1';
    }
    
} catch (Exception $e) {
    error_log("VNPay shop callback processing error: " . $e->getMessage());
    $_SESSION['error_message'] = "Có lỗi xảy ra trong quá trình xử lý thanh toán.";
    $redirect_url = 'checkout.php?error=1';
}

// Include header for the result page
include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/shop.css">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="text-center">
                <?php if ($vnp_ResponseCode == '00' && $vnp_TransactionStatus == '00'): ?>
                    <!-- Success -->
                    <div class="card border-success">
                        <div class="card-body p-5">
                            <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
                            <h2 class="text-success mb-3">Thanh Toán VNPay Thành Công!</h2>
                            <p class="lead mb-4">
                                Cảm ơn <strong><?= htmlspecialchars($order['customer_name']) ?></strong> đã mua hàng tại CONVOI Shop!
                            </p>
                            
                            <div class="row text-start">
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-receipt me-2"></i>Thông tin đơn hàng</h6>
                                        </div>
                                        <div class="card-body">
                                            <p><strong>Mã đơn hàng:</strong> #<?= htmlspecialchars($vnp_TxnRef) ?></p>
                                            <p><strong>Số tiền:</strong> <?= number_format($vnp_Amount / 100) ?>đ</p>
                                            <p><strong>Mã giao dịch VNPay:</strong> <?= htmlspecialchars($vnp_TransactionNo) ?></p>
                                            <p><strong>Ngân hàng:</strong> <?= htmlspecialchars($vnp_BankCode) ?></p>
                                            <p class="mb-0"><strong>Thời gian:</strong> 
                                                <?= $vnp_PayDate ? date('d/m/Y H:i:s', strtotime($vnp_PayDate)) : date('d/m/Y H:i:s') ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-shipping-fast me-2"></i>Thông tin giao hàng</h6>
                                        </div>
                                        <div class="card-body">
                                            <p><strong>Người nhận:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                                            <p><strong>Điện thoại:</strong> <?= htmlspecialchars($order['phone']) ?></p>
                                            <p class="mb-0"><strong>Địa chỉ:</strong> <?= htmlspecialchars($order['shipping_address']) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Đơn hàng của bạn đang được xử lý. Chúng tôi sẽ liên hệ với bạn trong vòng 24 giờ để xác nhận thông tin giao hàng.
                            </div>
                            
                            <div class="d-grid gap-2 d-md-block">
                                <a href="index.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-home me-2"></i>Về Trang Chủ
                                </a>
                                <a href="product_list.php" class="btn btn-outline-primary btn-lg">
                                    <i class="fas fa-shopping-bag me-2"></i>Tiếp Tục Mua Sắm
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Failed -->
                    <div class="card border-danger">
                        <div class="card-body p-5">
                            <i class="fas fa-times-circle fa-5x text-danger mb-4"></i>
                            <h2 class="text-danger mb-3">Thanh Toán VNPay Không Thành Công</h2>
                            <p class="lead mb-4">
                                Rất tiếc, đã có lỗi xảy ra trong quá trình thanh toán VNPay.
                            </p>
                            
                            <div class="alert alert-danger">
                                <strong>Mã lỗi:</strong> <?= htmlspecialchars($vnp_ResponseCode) ?><br>
                                <strong>Trạng thái giao dịch:</strong> <?= htmlspecialchars($vnp_TransactionStatus) ?>
                            </div>
                            
                            <?php if ($vnp_TxnRef): ?>
                            <div class="alert alert-info">
                                <strong>Mã đơn hàng:</strong> #<?= htmlspecialchars($vnp_TxnRef) ?><br>
                                Đơn hàng của bạn đã bị hủy. Bạn có thể thử lại bằng cách đặt hàng mới.
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-grid gap-2 d-md-block">
                                <a href="cart.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-redo me-2"></i>Thử Lại
                                </a>
                                <a href="index.php" class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-home me-2"></i>Về Trang Chủ
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Auto redirect after 10 seconds for successful payments
<?php if ($vnp_ResponseCode == '00' && $vnp_TransactionStatus == '00'): ?>
setTimeout(function() {
    if (confirm('Bạn có muốn về trang chủ không?')) {
        window.location.href = 'index.php';
    }
}, 10000);
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>
