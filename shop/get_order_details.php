<?php
session_start();
require_once '../includes/config.php';

// Simple admin check
$admin_logged_in = isset($_SESSION['shop_admin_logged_in']) && $_SESSION['shop_admin_logged_in'] === true;

if (!$admin_logged_in) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied</div>';
    exit();
}

$order_id = $_GET['id'] ?? '';

if (!$order_id) {
    echo '<div class="alert alert-danger">Invalid order ID</div>';
    exit();
}

try {
    // Get order details with items
    $stmt = $pdo->prepare("
        SELECT o.*, 
               GROUP_CONCAT(
                   CONCAT(p.name, ' (', oi.quantity, ' x ', FORMAT(oi.price, 0), ' đ)') 
                   SEPARATOR '<br>'
               ) as items_detail,
               SUM(oi.quantity) as total_items
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE o.id = ?
        GROUP BY o.id
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        echo '<div class="alert alert-danger">Order not found</div>';
        exit();
    }
    
    // Get individual order items for detailed view
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.image, p.sku
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
    
    // Format status for display
    $status_classes = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'paid' => 'success',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'failed' => 'danger',
        'awaiting_payment' => 'warning'
    ];
    
    $status_labels = [
        'pending' => 'Chờ xử lý',
        'confirmed' => 'Đã xác nhận',
        'paid' => 'Đã thanh toán',
        'shipped' => 'Đã giao hàng',
        'delivered' => 'Đã nhận hàng',
        'cancelled' => 'Đã hủy',
        'failed' => 'Thất bại',
        'awaiting_payment' => 'Chờ thanh toán'
    ];
    
    $payment_labels = [
        'cod' => 'Thanh toán khi nhận hàng',
        'momo' => 'MoMo',
        'vnpay' => 'VNPay',
        'bank' => 'Chuyển khoản ngân hàng'
    ];
    
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit();
}
?>

<div class="row">
    <div class="col-md-6">
        <h6 class="text-primary mb-3"><i class="fas fa-info-circle me-2"></i>Order Information</h6>
        <table class="table table-borderless table-sm">
            <tr>
                <td class="fw-bold" style="width: 40%;">Order ID:</td>
                <td><?= htmlspecialchars($order['order_id']) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">Status:</td>
                <td>
                    <span class="badge bg-<?= $status_classes[$order['status']] ?>">
                        <?= $status_labels[$order['status']] ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">Payment Method:</td>
                <td><?= $payment_labels[$order['payment_method']] ?></td>
            </tr>
            <tr>
                <td class="fw-bold">Total Amount:</td>
                <td class="fw-bold text-success"><?= number_format($order['total_amount'], 0, ',', '.') ?> đ</td>
            </tr>
            <tr>
                <td class="fw-bold">Order Date:</td>
                <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
            </tr>
            <?php if ($order['payment_date']): ?>
            <tr>
                <td class="fw-bold">Payment Date:</td>
                <td><?= date('d/m/Y H:i', strtotime($order['payment_date'])) ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($order['shipped_date']): ?>
            <tr>
                <td class="fw-bold">Shipped Date:</td>
                <td><?= date('d/m/Y H:i', strtotime($order['shipped_date'])) ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-primary mb-3"><i class="fas fa-user me-2"></i>Customer Information</h6>
        <table class="table table-borderless table-sm">
            <tr>
                <td class="fw-bold" style="width: 30%;">Name:</td>
                <td><?= htmlspecialchars($order['customer_name']) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">Email:</td>
                <td><?= htmlspecialchars($order['email']) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">Phone:</td>
                <td><?= htmlspecialchars($order['phone']) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">Address:</td>
                <td><?= htmlspecialchars($order['shipping_address']) ?></td>
            </tr>
            <?php if ($order['notes']): ?>
            <tr>
                <td class="fw-bold">Notes:</td>
                <td><?= htmlspecialchars($order['notes']) ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<hr class="my-4">

<h6 class="text-primary mb-3"><i class="fas fa-shopping-cart me-2"></i>Order Items</h6>
<div class="table-responsive">
    <table class="table table-hover">
        <thead class="table-light">
            <tr>
                <th style="width: 60px;"></th>
                <th>Product</th>
                <th style="width: 100px;">SKU</th>
                <th style="width: 80px;" class="text-center">Qty</th>
                <th style="width: 120px;" class="text-end">Unit Price</th>
                <th style="width: 120px;" class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order_items as $item): ?>
            <tr>
                <td>
                    <?php if ($item['image']): ?>
                        <img src="../assets/images/products/<?= htmlspecialchars($item['image']) ?>" 
                             alt="<?= htmlspecialchars($item['product_name']) ?>"
                             class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                             style="width: 50px; height: 50px;">
                            <i class="fas fa-image text-muted"></i>
                        </div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="fw-bold"><?= htmlspecialchars($item['product_name']) ?></div>
                </td>
                <td><small class="text-muted"><?= htmlspecialchars($item['sku'] ?? 'N/A') ?></small></td>
                <td class="text-center">
                    <span class="badge bg-secondary"><?= $item['quantity'] ?></span>
                </td>
                <td class="text-end"><?= number_format($item['price'], 0, ',', '.') ?> đ</td>
                <td class="text-end fw-bold"><?= number_format($item['subtotal'], 0, ',', '.') ?> đ</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot class="table-light">
            <tr>
                <td colspan="4" class="fw-bold text-end">Total:</td>
                <td class="text-end fw-bold"><?= $order['total_items'] ?> items</td>
                <td class="text-end fw-bold text-success h5 mb-0">
                    <?= number_format($order['total_amount'], 0, ',', '.') ?> đ
                </td>
            </tr>
        </tfoot>
    </table>
</div>

<?php if ($order['momo_trans_id'] || $order['vnpay_response']): ?>
<hr class="my-4">
<h6 class="text-primary mb-3"><i class="fas fa-credit-card me-2"></i>Payment Details</h6>
<div class="row">
    <?php if ($order['momo_trans_id']): ?>
    <div class="col-md-6">
        <div class="card border-primary">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0"><i class="fas fa-mobile-alt me-2"></i>MoMo Payment</h6>
            </div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-0">
                    <tr>
                        <td class="fw-bold" style="width: 40%;">Request ID:</td>
                        <td><?= htmlspecialchars($order['momo_request_id'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Transaction ID:</td>
                        <td><?= htmlspecialchars($order['momo_trans_id']) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($order['vnpay_response']): ?>
    <div class="col-md-6">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-university me-2"></i>VNPay Payment</h6>
            </div>
            <div class="card-body">
                <?php $vnpay_data = json_decode($order['vnpay_response'], true); ?>
                <table class="table table-borderless table-sm mb-0">
                    <tr>
                        <td class="fw-bold" style="width: 40%;">Txn Ref:</td>
                        <td><?= htmlspecialchars($order['vnpay_txn_ref'] ?? 'N/A') ?></td>
                    </tr>
                    <?php if (isset($vnpay_data['vnp_TransactionNo'])): ?>
                    <tr>
                        <td class="fw-bold">Transaction No:</td>
                        <td><?= htmlspecialchars($vnpay_data['vnp_TransactionNo']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (isset($vnpay_data['vnp_BankCode'])): ?>
                    <tr>
                        <td class="fw-bold">Bank:</td>
                        <td><?= htmlspecialchars($vnpay_data['vnp_BankCode']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php 
// Check if order has admin notes
$has_admin_notes = false;
try {
    $stmt = $pdo->prepare("DESCRIBE orders admin_notes");
    $stmt->execute();
    $has_admin_notes = true;
} catch (PDOException $e) {
    // Column doesn't exist yet
}

if ($has_admin_notes && $order['admin_notes']): 
?>
<hr class="my-4">
<h6 class="text-primary mb-3"><i class="fas fa-sticky-note me-2"></i>Admin Notes</h6>
<div class="alert alert-info">
    <?= nl2br(htmlspecialchars($order['admin_notes'])) ?>
</div>
<?php endif; ?>
