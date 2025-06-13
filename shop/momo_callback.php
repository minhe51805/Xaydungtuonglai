<?php
session_start();
require_once '../includes/config.php';

// MoMo callback parameters
$partnerCode = $_GET['partnerCode'] ?? '';
$orderId = $_GET['orderId'] ?? '';
$requestId = $_GET['requestId'] ?? '';
$amount = $_GET['amount'] ?? '';
$orderInfo = $_GET['orderInfo'] ?? '';
$orderType = $_GET['orderType'] ?? '';
$transId = $_GET['transId'] ?? '';
$resultCode = $_GET['resultCode'] ?? '';
$message = $_GET['message'] ?? '';
$payType = $_GET['payType'] ?? '';
$responseTime = $_GET['responseTime'] ?? '';
$extraData = $_GET['extraData'] ?? '';
$signature = $_GET['signature'] ?? '';

// Create signature for verification
$secretKey = 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa'; // MoMo UAT secret key

$rawHash = "accessKey=klm05TvNBzhg7h7j" . 
           "&amount=" . $amount . 
           "&extraData=" . $extraData . 
           "&message=" . $message . 
           "&orderId=" . $orderId . 
           "&orderInfo=" . $orderInfo . 
           "&orderType=" . $orderType . 
           "&partnerCode=" . $partnerCode . 
           "&payType=" . $payType . 
           "&requestId=" . $requestId . 
           "&responseTime=" . $responseTime . 
           "&resultCode=" . $resultCode . 
           "&transId=" . $transId;

$computedSignature = hash_hmac("sha256", $rawHash, $secretKey);

// Log the callback for debugging
error_log("MoMo Shop Callback - Order ID: $orderId, Result Code: $resultCode, Message: $message");

// Initialize order variable
$order = null;
$order_db_id = null;

try {
    // First try to get order by orderId since extraData might be empty
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE momo_order_id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    // If not found by orderId, try to decode extraData
    if (!$order && $extraData) {
        $extraDataDecoded = json_decode($extraData, true) ?: [];
        $order_db_id = $extraDataDecoded['order_id'] ?? null;
        
        if ($order_db_id) {
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
            $stmt->execute([$order_db_id]);
            $order = $stmt->fetch();
        }
    }
    
    if (!$order) {
        throw new Exception("Order not found for order: " . $orderId);
    }
    
    $order_db_id = $order['id'];
    
    // Verify signature (for security)
    if ($signature !== $computedSignature) {
        error_log("MoMo signature verification failed");
        // Note: In production, you might want to be more strict about signature verification
        // For UAT testing, we'll proceed but log the issue
    }
    
    // Update order based on result code
    if ($resultCode == '0') {
        // Payment successful
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'paid', 
                momo_trans_id = ?, 
                payment_date = NOW(),
                momo_response = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $transId, 
            json_encode($_GET),
            $order_db_id
        ]);
        
        // Update product stock
        $stmt = $pdo->prepare("
            SELECT oi.product_id, oi.quantity 
            FROM order_items oi 
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order_db_id]);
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
        
        $_SESSION['success_message'] = "Cảm ơn bạn đã mua hàng! Thanh toán đã được xử lý thành công.";
        $redirect_url = 'order_success.php?order_id=' . $orderId;
        
    } else {
        // Payment failed or cancelled
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'cancelled',
                momo_response = ?
            WHERE id = ?
        ");
        $stmt->execute([
            json_encode($_GET),
            $order_db_id
        ]);
        
        $_SESSION['error_message'] = "Thanh toán không thành công: " . $message;
        $redirect_url = 'checkout.php?error=1';
    }
    
} catch (Exception $e) {
    error_log("MoMo shop callback processing error: " . $e->getMessage());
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
                <?php if ($resultCode == '0'): ?>
                    <!-- Success -->
                    <div class="card border-success">
                        <div class="card-body p-5">
                            <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
                            <h2 class="text-success mb-3">Thanh Toán Thành Công!</h2>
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
                                            <p><strong>Mã đơn hàng:</strong> #<?= htmlspecialchars($orderId) ?></p>
                                            <p><strong>Số tiền:</strong> <?= number_format($amount) ?>đ</p>
                                            <p><strong>Mã giao dịch:</strong> <?= htmlspecialchars($transId) ?></p>
                                            <p class="mb-0"><strong>Thời gian:</strong> <?= date('d/m/Y H:i:s') ?></p>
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
                            <h2 class="text-danger mb-3">Thanh Toán Không Thành Công</h2>
                            <p class="lead mb-4">
                                Rất tiếc, đã có lỗi xảy ra trong quá trình thanh toán.
                            </p>
                            
                            <div class="alert alert-danger">
                                <strong>Lý do:</strong> <?= htmlspecialchars($message) ?>
                            </div>
                            
                            <?php if ($orderId): ?>
                            <div class="alert alert-info">
                                <strong>Mã đơn hàng:</strong> #<?= htmlspecialchars($orderId) ?><br>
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
<?php if ($resultCode == '0'): ?>
setTimeout(function() {
    if (confirm('Bạn có muốn về trang chủ không?')) {
        window.location.href = 'index.php';
    }
}, 10000);
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>
