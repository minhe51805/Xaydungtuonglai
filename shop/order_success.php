<?php
session_start();
require_once '../includes/config.php';

$order_id = $_GET['order_id'] ?? '';
$order = null;

if ($order_id) {
    try {
        // Get order details
        $stmt = $pdo->prepare("
            SELECT o.*, GROUP_CONCAT(CONCAT(p.name, ' x', oi.quantity) SEPARATOR ', ') as items
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            LEFT JOIN products p ON oi.product_id = p.id
            WHERE o.order_id = ?
            GROUP BY o.id
        ");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();
        
    } catch (PDOException $e) {
        error_log("Order fetch error: " . $e->getMessage());
    }
}

$page_title = 'Đặt hàng thành công';
include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/shop.css">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <?php if ($order): ?>
                <div class="text-center">
                    <div class="card border-success">
                        <div class="card-body p-5">
                            <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
                            <h2 class="text-success mb-3">Đặt Hàng Thành Công!</h2>
                            <p class="lead mb-4">
                                Cảm ơn <strong><?= htmlspecialchars($order['customer_name']) ?></strong> đã tin tưởng và mua hàng tại CONVOI Shop!
                            </p>
                            
                            <div class="row text-start">
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-receipt me-2"></i>Thông tin đơn hàng</h6>
                                        </div>
                                        <div class="card-body">
                                            <p><strong>Mã đơn hàng:</strong> #<?= htmlspecialchars($order['order_id']) ?></p>
                                            <p><strong>Tổng tiền:</strong> <?= number_format($order['total_amount']) ?>đ</p>
                                            <p><strong>Phương thức thanh toán:</strong> 
                                                <?php
                                                switch($order['payment_method']) {
                                                    case 'cod': echo 'Thanh toán khi nhận hàng'; break;
                                                    case 'momo': echo 'Ví MoMo'; break;
                                                    case 'vnpay': echo 'VNPay'; break;
                                                    case 'bank': echo 'Chuyển khoản ngân hàng'; break;
                                                    default: echo 'Khác';
                                                }
                                                ?>
                                            </p>
                                            <p><strong>Trạng thái:</strong> 
                                                <span class="badge bg-<?= $order['status'] === 'confirmed' ? 'success' : ($order['status'] === 'awaiting_payment' ? 'warning' : 'info') ?>">
                                                    <?php
                                                    switch($order['status']) {
                                                        case 'confirmed': echo 'Đã xác nhận'; break;
                                                        case 'awaiting_payment': echo 'Chờ thanh toán'; break;
                                                        case 'paid': echo 'Đã thanh toán'; break;
                                                        default: echo 'Đang xử lý';
                                                    }
                                                    ?>
                                                </span>
                                            </p>
                                            <p class="mb-0"><strong>Thời gian đặt:</strong> <?= date('d/m/Y H:i:s', strtotime($order['created_at'])) ?></p>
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
                                            <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                                            <p class="mb-0"><strong>Địa chỉ:</strong> <?= htmlspecialchars($order['shipping_address']) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <?php if ($order['items']): ?>
                            <div class="card mb-4">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0 text-start"><i class="fas fa-list me-2"></i>Sản phẩm đã đặt</h6>
                                </div>
                                <div class="card-body text-start">
                                    <p class="mb-0"><?= htmlspecialchars($order['items']) ?></p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if ($order['notes']): ?>
                            <div class="alert alert-light text-start">
                                <strong><i class="fas fa-sticky-note me-2"></i>Ghi chú:</strong>
                                <?= htmlspecialchars($order['notes']) ?>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($order['payment_method'] === 'cod'): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-truck me-2"></i>
                                    <strong>Đơn hàng đã được xác nhận!</strong><br>
                                    Chúng tôi sẽ liên hệ với bạn trong vòng 24 giờ để xác nhận thông tin giao hàng.
                                    Vui lòng chuẩn bị đủ tiền mặt khi nhận hàng.
                                </div>
                            <?php elseif ($order['payment_method'] === 'bank'): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-clock me-2"></i>
                                    <strong>Chờ xác nhận thanh toán</strong><br>
                                    Đơn hàng sẽ được xử lý sau khi chúng tôi nhận được thanh toán chuyển khoản.
                                    Vui lòng kiểm tra email để biết thêm thông tin chi tiết.
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Đơn hàng của bạn đang được xử lý. Chúng tôi sẽ liên hệ với bạn sớm nhất có thể.
                                </div>
                            <?php endif; ?>
                            
                            <div class="d-grid gap-2 d-md-block">
                                <a href="index.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-home me-2"></i>Về Trang Chủ
                                </a>
                                <a href="product_list.php" class="btn btn-outline-primary btn-lg">
                                    <i class="fas fa-shopping-bag me-2"></i>Tiếp Tục Mua Sắm
                                </a>
                                <?php if ($order['payment_method'] === 'bank'): ?>
                                <button class="btn btn-info btn-lg" data-bs-toggle="modal" data-bs-target="#bankInfoModal">
                                    <i class="fas fa-university me-2"></i>Thông Tin Chuyển Khoản
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bank Transfer Modal -->
                <?php if ($order['payment_method'] === 'bank'): ?>
                <div class="modal fade" id="bankInfoModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title">
                                    <i class="fas fa-university me-2"></i>Thông tin chuyển khoản
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-sm-4"><strong>Ngân hàng:</strong></div>
                                            <div class="col-sm-8">Vietcombank</div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-4"><strong>Số tài khoản:</strong></div>
                                            <div class="col-sm-8">1234567890</div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-4"><strong>Chủ tài khoản:</strong></div>
                                            <div class="col-sm-8">CONVOI SHOP</div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-4"><strong>Số tiền:</strong></div>
                                            <div class="col-sm-8 text-danger fw-bold"><?= number_format($order['total_amount']) ?>đ</div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-4"><strong>Nội dung:</strong></div>
                                            <div class="col-sm-8"><code><?= $order['order_id'] ?> <?= $order['phone'] ?></code></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-warning mt-3">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Lưu ý:</strong> Vui lòng chuyển khoản đúng nội dung để đơn hàng được xử lý nhanh chóng.
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Order not found -->
                <div class="text-center">
                    <div class="card border-warning">
                        <div class="card-body p-5">
                            <i class="fas fa-exclamation-triangle fa-5x text-warning mb-4"></i>
                            <h2 class="text-warning mb-3">Không Tìm Thấy Đơn Hàng</h2>
                            <p class="lead mb-4">
                                Đơn hàng bạn tìm kiếm không tồn tại hoặc đã bị xóa.
                            </p>
                            
                            <div class="d-grid gap-2 d-md-block">
                                <a href="index.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-home me-2"></i>Về Trang Chủ
                                </a>
                                <a href="product_list.php" class="btn btn-outline-primary btn-lg">
                                    <i class="fas fa-shopping-bag me-2"></i>Mua Sắm
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const alertHtml = `
        <div class="alert alert-success alert-dismissible fade show position-fixed" 
             style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
            <?= $_SESSION['success_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', alertHtml);
    
    // Auto dismiss after 5 seconds
    setTimeout(() => {
        const alert = document.querySelector('.alert:last-of-type');
        if (alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }
    }, 5000);
});
</script>
<?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
