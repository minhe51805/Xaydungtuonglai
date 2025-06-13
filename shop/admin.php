<?php
session_start();
require_once '../includes/config.php';

// Simple admin check (in real app, use proper authentication)
$admin_logged_in = isset($_SESSION['shop_admin_logged_in']) && $_SESSION['shop_admin_logged_in'] === true;

if (!$admin_logged_in && !isset($_POST['admin_login'])) {
    // Show login form
    include '../includes/header.php';
    ?>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-store me-2"></i>Shop Admin Login</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($login_error)): ?>
                            <div class="alert alert-danger"><?= $login_error ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" name="admin_login" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    include '../includes/footer.php';
    exit();
}

// Handle login
if (isset($_POST['admin_login'])) {
    $password = $_POST['password'];
    // Simple password check (in real app, use proper hashing)
    if ($password === 'shopAdmin123') {
        $_SESSION['shop_admin_logged_in'] = true;
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } else {
        $login_error = "Invalid password";
    }
}

// Handle order status updates
if (isset($_POST['update_order'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['new_status'];
    $admin_notes = $_POST['admin_notes'];
    
    try {
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = ?, admin_notes = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$new_status, $admin_notes, $order_id]);
        
        // If status changed to 'shipped', update stock for bank/cod orders
        if ($new_status === 'shipped') {
            $stmt = $pdo->prepare("
                SELECT oi.product_id, oi.quantity, o.payment_method 
                FROM order_items oi 
                JOIN orders o ON oi.order_id = o.id 
                WHERE o.id = ?
            ");
            $stmt->execute([$order_id]);
            $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($order_items as $item) {
                if (in_array($item['payment_method'], ['bank', 'cod'])) {
                    $stmt = $pdo->prepare("
                        UPDATE products 
                        SET stock_quantity = stock_quantity - ?, stock = stock - ?
                        WHERE id = ? AND stock_quantity >= ?
                    ");
                    $stmt->execute([
                        $item['quantity'],
                        $item['quantity'],
                        $item['product_id'],
                        $item['quantity']
                    ]);
                }
            }
        }
        
        $success_message = "Order status updated successfully!";
        
    } catch (PDOException $e) {
        $error_message = "Error updating order: " . $e->getMessage();
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    unset($_SESSION['shop_admin_logged_in']);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$payment_filter = $_GET['payment'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where_conditions = ["1=1"];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = "o.status = ?";
    $params[] = $status_filter;
}

if ($payment_filter !== 'all') {
    $where_conditions[] = "o.payment_method = ?";
    $params[] = $payment_filter;
}

if ($date_from) {
    $where_conditions[] = "DATE(o.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "DATE(o.created_at) <= ?";
    $params[] = $date_to;
}

if ($search) {
    $where_conditions[] = "(o.order_id LIKE ? OR o.customer_name LIKE ? OR o.email LIKE ? OR o.phone LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = implode(" AND ", $where_conditions);

try {
    // Get orders with item count and total
    $stmt = $pdo->prepare("
        SELECT o.*, 
               COUNT(oi.id) as item_count,
               GROUP_CONCAT(CONCAT(p.name, ' (x', oi.quantity, ')') SEPARATOR ', ') as items
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE $where_clause
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    // Get statistics
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_orders,
            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
            SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped_orders,
            SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
            SUM(CASE WHEN status IN ('paid', 'shipped', 'delivered') THEN total_amount ELSE 0 END) as total_revenue
        FROM orders
        WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch();

} catch (PDOException $e) {
    $orders = [];
    $stats = [];
    $error_message = "Database error: " . $e->getMessage();
}

$page_title = 'Shop Admin - Order Management';
include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/charity.css">
<link rel="stylesheet" href="../assets/css/shop.css">

<div class="container-fluid mt-4">
    <!-- Admin Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-store me-2"></i>Shop Admin Panel</h2>
                    <p class="text-muted mb-0">Manage orders and track sales</p>
                </div>
                <div>
                    <a href="index.php" class="btn btn-outline-primary me-2">
                        <i class="fas fa-storefront me-1"></i>View Shop
                    </a>
                    <a href="?logout=1" class="btn btn-outline-danger">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <?php if ($stats): ?>
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?= $stats['total_orders'] ?></h4>
                            <p class="mb-0">Total Orders (30d)</p>
                        </div>
                        <i class="fas fa-shopping-cart fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?= $stats['pending_orders'] + $stats['confirmed_orders'] ?></h4>
                            <p class="mb-0">Pending Orders</p>
                        </div>
                        <i class="fas fa-clock fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?= $stats['delivered_orders'] ?></h4>
                            <p class="mb-0">Completed</p>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?= number_format($stats['total_revenue']) ?>đ</h4>
                            <p class="mb-0">Revenue (30d)</p>
                        </div>
                        <i class="fas fa-chart-line fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Messages -->
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?= $error_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Orders</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                        <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid</option>
                        <option value="shipped" <?= $status_filter === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                        <option value="delivered" <?= $status_filter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                        <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        <option value="awaiting_payment" <?= $status_filter === 'awaiting_payment' ? 'selected' : '' ?>>Awaiting Payment</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Payment Method</label>
                    <select name="payment" class="form-select">
                        <option value="all" <?= $payment_filter === 'all' ? 'selected' : '' ?>>All Methods</option>
                        <option value="cod" <?= $payment_filter === 'cod' ? 'selected' : '' ?>>Cash on Delivery</option>
                        <option value="momo" <?= $payment_filter === 'momo' ? 'selected' : '' ?>>MoMo</option>
                        <option value="vnpay" <?= $payment_filter === 'vnpay' ? 'selected' : '' ?>>VNPay</option>
                        <option value="bank" <?= $payment_filter === 'bank' ? 'selected' : '' ?>>Bank Transfer</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" name="date_from" class="form-control" value="<?= $date_from ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" name="date_to" class="form-control" value="<?= $date_to ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Order ID, Name, Email, Phone" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary d-block w-100">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Orders (<?= count($orders) ?> found)</h5>
        </div>
        <div class="card-body">
            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5>No orders found</h5>
                    <p class="text-muted">No orders match your current filters.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <strong>#<?= htmlspecialchars($order['order_id']) ?></strong>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                                            <small class="text-muted">
                                                <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($order['email']) ?><br>
                                                <i class="fas fa-phone me-1"></i><?= htmlspecialchars($order['phone']) ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?= $order['item_count'] ?> item(s)<br>
                                            <?= htmlspecialchars(substr($order['items'], 0, 50)) ?><?= strlen($order['items']) > 50 ? '...' : '' ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?= number_format($order['total_amount']) ?>đ</strong>
                                    </td>
                                    <td>
                                        <?php
                                        $payment_badges = [
                                            'cod' => '<span class="badge bg-warning text-dark">COD</span>',
                                            'momo' => '<span class="badge bg-danger">MoMo</span>',
                                            'vnpay' => '<span class="badge bg-primary">VNPay</span>',
                                            'bank' => '<span class="badge bg-info">Bank</span>'
                                        ];
                                        echo $payment_badges[$order['payment_method']] ?? '<span class="badge bg-secondary">' . $order['payment_method'] . '</span>';
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        $status_badges = [
                                            'pending' => '<span class="badge bg-warning text-dark">Pending</span>',
                                            'confirmed' => '<span class="badge bg-info">Confirmed</span>',
                                            'paid' => '<span class="badge bg-success">Paid</span>',
                                            'shipped' => '<span class="badge bg-primary">Shipped</span>',
                                            'delivered' => '<span class="badge bg-success">Delivered</span>',
                                            'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
                                            'awaiting_payment' => '<span class="badge bg-warning">Awaiting Payment</span>',
                                            'failed' => '<span class="badge bg-danger">Failed</span>'
                                        ];
                                        echo $status_badges[$order['status']] ?? '<span class="badge bg-secondary">' . $order['status'] . '</span>';
                                        ?>
                                    </td>
                                    <td>
                                        <small>
                                            <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewOrder(<?= $order['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if (in_array($order['status'], ['pending', 'confirmed', 'awaiting_payment', 'paid'])): ?>
                                                <button class="btn btn-sm btn-outline-success" onclick="updateOrderStatus(<?= $order['id'] ?>, '<?= $order['status'] ?>')">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Order Details Modal -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="orderDetails">
                <!-- Order details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Update Order Status Modal -->
<div class="modal fade" id="updateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Order Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="update_order_id" name="order_id">
                    <div class="mb-3">
                        <label for="new_status" class="form-label">New Status</label>
                        <select class="form-select" id="new_status" name="new_status" required>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="paid">Paid</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="awaiting_payment">Awaiting Payment</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="admin_notes" class="form-label">Admin Notes</label>
                        <textarea class="form-control" id="admin_notes" name="admin_notes" rows="3" placeholder="Optional notes about this status change..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_order" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewOrder(orderId) {
    fetch(`get_order_details.php?id=${orderId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('orderDetails').innerHTML = html;
            const modal = new bootstrap.Modal(document.getElementById('orderModal'));
            modal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load order details');
        });
}

function updateOrderStatus(orderId, currentStatus) {
    document.getElementById('update_order_id').value = orderId;
    document.getElementById('new_status').value = currentStatus;
    
    const modal = new bootstrap.Modal(document.getElementById('updateModal'));
    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>
