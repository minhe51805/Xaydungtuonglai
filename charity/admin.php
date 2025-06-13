<?php
session_start();
require_once '../includes/config.php';

// Simple admin check (in real app, use proper authentication)
$admin_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

if (!$admin_logged_in && !isset($_POST['admin_login'])) {
    // Show login form
    include '../includes/header.php';
    ?>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Admin Login</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" name="admin_login" class="btn btn-primary">Login</button>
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
    if ($password === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } else {
        $login_error = "Invalid password";
    }
}

// Handle donation status updates
if (isset($_POST['update_donation'])) {
    $donation_id = $_POST['donation_id'];
    $new_status = $_POST['new_status'];
    $admin_notes = $_POST['admin_notes'];
    
    try {
        $stmt = $pdo->prepare("
            UPDATE donations 
            SET status = ?, admin_notes = ?, confirmed_by = 'Admin', confirmed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$new_status, $admin_notes, $donation_id]);
        $success_message = "Cập nhật trạng thái quyên góp thành công!";
    } catch (PDOException $e) {
        $error_message = "Lỗi cập nhật: " . $e->getMessage();
    }
}

// Fetch donations
$filter_status = $_GET['status'] ?? 'all';
$filter_method = $_GET['method'] ?? 'all';

$sql = "
    SELECT d.*, e.title as event_title
    FROM donations d
    LEFT JOIN events e ON d.event_id = e.id
    WHERE 1=1
";

$params = [];

if ($filter_status !== 'all') {
    $sql .= " AND d.status = ?";
    $params[] = $filter_status;
}

if ($filter_method !== 'all') {
    $sql .= " AND d.payment_method = ?";
    $params[] = $filter_method;
}

$sql .= " ORDER BY d.donation_date DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $donations = $stmt->fetchAll();
} catch (PDOException $e) {
    $donations = [];
}

// Get statistics
try {
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_donations,
            SUM(CASE WHEN status = 'completed' OR status = 'confirmed' THEN amount ELSE 0 END) as total_amount,
            COUNT(CASE WHEN status = 'awaiting_confirmation' THEN 1 END) as pending_confirmations
        FROM donations
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch();
} catch (PDOException $e) {
    $stats = ['total_donations' => 0, 'total_amount' => 0, 'pending_confirmations' => 0];
}

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/charity.css">

<div class="container mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="display-5 fw-bold text-primary">Quản Lý Quyên Góp</h1>
                <div>
                    <a href="../charity/index.php" class="btn btn-outline-primary me-2">Về trang chính</a>
                    <a href="?logout=1" class="btn btn-danger">Đăng xuất</a>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i><?= $error_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-heart fa-2x me-3"></i>
                        <div>
                            <h5 class="card-title mb-0">Tổng quyên góp</h5>
                            <h3 class="mb-0"><?= number_format($stats['total_donations']) ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-money-bill-wave fa-2x me-3"></i>
                        <div>
                            <h5 class="card-title mb-0">Tổng số tiền</h5>
                            <h3 class="mb-0"><?= number_format($stats['total_amount']) ?>đ</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-clock fa-2x me-3"></i>
                        <div>
                            <h5 class="card-title mb-0">Chờ xác nhận</h5>
                            <h3 class="mb-0"><?= number_format($stats['pending_confirmations']) ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="status" class="form-label">Trạng thái</label>
                            <select class="form-select" id="status" name="status">
                                <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>Tất cả</option>
                                <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Đang xử lý</option>
                                <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
                                <option value="awaiting_confirmation" <?= $filter_status === 'awaiting_confirmation' ? 'selected' : '' ?>>Chờ xác nhận</option>
                                <option value="confirmed" <?= $filter_status === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                <option value="failed" <?= $filter_status === 'failed' ? 'selected' : '' ?>>Thất bại</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="method" class="form-label">Phương thức</label>
                            <select class="form-select" id="method" name="method">
                                <option value="all" <?= $filter_method === 'all' ? 'selected' : '' ?>>Tất cả</option>
                                <option value="momo" <?= $filter_method === 'momo' ? 'selected' : '' ?>>MoMo</option>
                                <option value="vnpay" <?= $filter_method === 'vnpay' ? 'selected' : '' ?>>VNPay</option>
                                <option value="bank" <?= $filter_method === 'bank' ? 'selected' : '' ?>>Chuyển khoản</option>
                                <option value="cash" <?= $filter_method === 'cash' ? 'selected' : '' ?>>Tiền mặt</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary">Lọc</button>
                                <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-outline-secondary">Reset</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Donations Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Danh sách quyên góp</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($donations)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Không có quyên góp nào phù hợp với bộ lọc.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Người quyên góp</th>
                                        <th>Sự kiện</th>
                                        <th>Số tiền</th>
                                        <th>Phương thức</th>
                                        <th>Trạng thái</th>
                                        <th>Ngày</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($donations as $donation): ?>
                                    <tr>
                                        <td><?= $donation['id'] ?></td>
                                        <td>
                                            <?php if ($donation['is_anonymous']): ?>
                                                <em class="text-muted">Ẩn danh</em>
                                            <?php else: ?>
                                                <strong><?= htmlspecialchars($donation['donor_name']) ?></strong><br>
                                                <small class="text-muted"><?= htmlspecialchars($donation['email']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($donation['event_title']): ?>
                                                <span class="badge bg-primary"><?= htmlspecialchars($donation['event_title']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">Quyên góp chung</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-success fw-bold">
                                            <?= number_format($donation['amount']) ?>đ
                                        </td>
                                        <td>
                                            <?php
                                            $method_badges = [
                                                'momo' => 'bg-danger',
                                                'vnpay' => 'bg-warning',
                                                'bank' => 'bg-info',
                                                'cash' => 'bg-secondary'
                                            ];
                                            $method_names = [
                                                'momo' => 'MoMo',
                                                'vnpay' => 'VNPay',
                                                'bank' => 'Chuyển khoản',
                                                'cash' => 'Tiền mặt'
                                            ];
                                            ?>
                                            <span class="badge <?= $method_badges[$donation['payment_method']] ?>">
                                                <?= $method_names[$donation['payment_method']] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $status_badges = [
                                                'pending' => 'bg-warning',
                                                'completed' => 'bg-success',
                                                'awaiting_confirmation' => 'bg-info',
                                                'confirmed' => 'bg-success',
                                                'failed' => 'bg-danger'
                                            ];
                                            $status_names = [
                                                'pending' => 'Đang xử lý',
                                                'completed' => 'Hoàn thành',
                                                'awaiting_confirmation' => 'Chờ xác nhận',
                                                'confirmed' => 'Đã xác nhận',
                                                'failed' => 'Thất bại'
                                            ];
                                            ?>
                                            <span class="badge <?= $status_badges[$donation['status']] ?>">
                                                <?= $status_names[$donation['status']] ?>
                                            </span>
                                        </td>
                                        <td class="text-muted">
                                            <?= date('d/m/Y H:i', strtotime($donation['donation_date'])) ?>
                                        </td>
                                        <td>
                                            <?php if ($donation['status'] === 'awaiting_confirmation'): ?>
                                                <button class="btn btn-sm btn-success" onclick="updateDonation(<?= $donation['id'] ?>, 'confirmed')">
                                                    <i class="fas fa-check"></i> Xác nhận
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="updateDonation(<?= $donation['id'] ?>, 'failed')">
                                                    <i class="fas fa-times"></i> Từ chối
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-secondary" onclick="viewDetails(<?= $donation['id'] ?>)">
                                                    <i class="fas fa-eye"></i> Chi tiết
                                                </button>
                                            <?php endif; ?>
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
    </div>
</div>

<!-- Update Donation Modal -->
<div class="modal fade" id="updateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cập nhật trạng thái quyên góp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="donation_id" id="modal_donation_id">
                    <input type="hidden" name="new_status" id="modal_new_status">
                    
                    <div class="mb-3">
                        <label for="admin_notes" class="form-label">Ghi chú admin</label>
                        <textarea class="form-control" name="admin_notes" id="admin_notes" rows="3" 
                                  placeholder="Nhập ghi chú về việc xác nhận/từ chối..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="update_donation" class="btn btn-primary">Cập nhật</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateDonation(donationId, newStatus) {
    document.getElementById('modal_donation_id').value = donationId;
    document.getElementById('modal_new_status').value = newStatus;
    
    const modal = new bootstrap.Modal(document.getElementById('updateModal'));
    modal.show();
}

function viewDetails(donationId) {
    // For now, just scroll to top - in real app, show details modal
    window.scrollTo(0, 0);
    alert('Chi tiết quyên góp #' + donationId);
}

// Handle logout
<?php if (isset($_GET['logout'])): ?>
    <?php
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
    ?>
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>
