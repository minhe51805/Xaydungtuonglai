<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is logged in and is admin
if (!$auth->isLoggedIn()) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

if (!$auth->isAdmin()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$user = $auth->getCurrentUser();

// Get admin statistics
try {
    // Users statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_users,
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active_users,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_users,
            COUNT(CASE WHEN role = 'admin' THEN 1 END) as admin_users
        FROM users
    ");
    $user_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Events statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_events,
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active_events,
            SUM(CASE WHEN status = 'active' THEN current_amount ELSE 0 END) as total_raised
        FROM events
    ");
    $event_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Products statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_products,
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active_products,
            SUM(stock) as total_stock
        FROM products
    ");
    $product_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Orders statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_orders
        FROM orders
    ");
    $order_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $user_stats = $event_stats = $product_stats = $order_stats = [];
}

$page_title = "Quản trị hệ thống - CONVOI VinTech";
include '../includes/header.php';
?>

<div class="admin-dashboard">
    <div class="container-fluid">
        <!-- Admin Header -->
        <div class="admin-header">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="admin-title">
                        <i class="fas fa-cogs me-3"></i>
                        Quản trị hệ thống
                    </h1>
                    <p class="admin-subtitle">Chào mừng, <?= htmlspecialchars($user['full_name']) ?>!</p>
                </div>
                <div class="col-lg-6 text-end">
                    <div class="admin-actions">
                        <a href="<?= BASE_URL ?>" class="vintech-btn-enhanced vintech-btn-outline-enhanced">
                            <i class="fas fa-home"></i> Về trang chủ
                        </a>
                        <a href="../profile.php" class="vintech-btn-enhanced vintech-btn-secondary-enhanced">
                            <i class="fas fa-user"></i> Hồ sơ
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Admin Stats -->
        <div class="row g-4 mb-5">
            <div class="col-xl-3 col-lg-6">
                <div class="admin-stat-card users-card" data-animate="fadeInUp">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?= $user_stats['total_users'] ?? 0 ?></div>
                        <div class="stat-label">Người dùng</div>
                        <div class="stat-details">
                            <span class="active"><?= $user_stats['active_users'] ?? 0 ?> hoạt động</span>
                            <span class="pending"><?= $user_stats['pending_users'] ?? 0 ?> chờ xác thực</span>
                        </div>
                    </div>
                    <a href="users.php" class="stat-link">
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6">
                <div class="admin-stat-card events-card" data-animate="fadeInUp">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?= $event_stats['total_events'] ?? 0 ?></div>
                        <div class="stat-label">Sự kiện thiện nguyện</div>
                        <div class="stat-details">
                            <span class="active"><?= $event_stats['active_events'] ?? 0 ?> đang hoạt động</span>
                            <span class="amount"><?= number_format($event_stats['total_raised'] ?? 0) ?> VNĐ</span>
                        </div>
                    </div>
                    <a href="events.php" class="stat-link">
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6">
                <div class="admin-stat-card products-card" data-animate="fadeInUp">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?= $product_stats['total_products'] ?? 0 ?></div>
                        <div class="stat-label">Sản phẩm</div>
                        <div class="stat-details">
                            <span class="active"><?= $product_stats['active_products'] ?? 0 ?> đang bán</span>
                            <span class="stock"><?= $product_stats['total_stock'] ?? 0 ?> trong kho</span>
                        </div>
                    </div>
                    <a href="products.php" class="stat-link">
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6">
                <div class="admin-stat-card orders-card" data-animate="fadeInUp">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?= $order_stats['total_orders'] ?? 0 ?></div>
                        <div class="stat-label">Đơn hàng</div>
                        <div class="stat-details">
                            <span class="completed"><?= $order_stats['completed_orders'] ?? 0 ?> hoàn thành</span>
                            <span class="revenue"><?= number_format($order_stats['total_revenue'] ?? 0) ?> VNĐ</span>
                        </div>
                    </div>
                    <a href="orders.php" class="stat-link">
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Admin Menu -->
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="admin-menu-card">
                    <div class="card-header">
                        <h4>Quản lý hệ thống</h4>
                        <p>Các chức năng quản trị chính</p>
                    </div>
                    <div class="card-body">
                        <div class="admin-menu-grid">
                            <a href="users.php" class="admin-menu-item">
                                <div class="menu-icon users">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="menu-content">
                                    <h6>Quản lý người dùng</h6>
                                    <p>Xem, chỉnh sửa và quản lý tài khoản người dùng</p>
                                </div>
                                <div class="menu-arrow">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>

                            <a href="events.php" class="admin-menu-item">
                                <div class="menu-icon events">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <div class="menu-content">
                                    <h6>Quản lý sự kiện</h6>
                                    <p>Tạo và quản lý các sự kiện thiện nguyện</p>
                                </div>
                                <div class="menu-arrow">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>

                            <a href="products.php" class="admin-menu-item">
                                <div class="menu-icon products">
                                    <i class="fas fa-box"></i>
                                </div>
                                <div class="menu-content">
                                    <h6>Quản lý sản phẩm</h6>
                                    <p>Thêm, sửa và quản lý sản phẩm trong cửa hàng</p>
                                </div>
                                <div class="menu-arrow">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>

                            <a href="blog.php" class="admin-menu-item">
                                <div class="menu-icon blog">
                                    <i class="fas fa-blog"></i>
                                </div>
                                <div class="menu-content">
                                    <h6>Quản lý blog</h6>
                                    <p>Viết và quản lý các bài viết blog</p>
                                </div>
                                <div class="menu-arrow">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>

                            <a href="orders.php" class="admin-menu-item">
                                <div class="menu-icon orders">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <div class="menu-content">
                                    <h6>Quản lý đơn hàng</h6>
                                    <p>Xem và xử lý các đơn hàng từ khách hàng</p>
                                </div>
                                <div class="menu-arrow">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>

                            <a href="donations.php" class="admin-menu-item">
                                <div class="menu-icon donations">
                                    <i class="fas fa-heart"></i>
                                </div>
                                <div class="menu-content">
                                    <h6>Quản lý quyên góp</h6>
                                    <p>Theo dõi và quản lý các khoản quyên góp</p>
                                </div>
                                <div class="menu-arrow">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="admin-info-card">
                    <div class="card-header">
                        <h4>Thông tin hệ thống</h4>
                    </div>
                    <div class="card-body">
                        <div class="system-info">
                            <div class="info-item">
                                <i class="fas fa-server"></i>
                                <span>Phiên bản: 1.0.0</span>
                            </div>
                            <div class="info-item">
                                <i class="fas fa-database"></i>
                                <span>Database: MySQL</span>
                            </div>
                            <div class="info-item">
                                <i class="fas fa-code"></i>
                                <span>Framework: VinTech</span>
                            </div>
                            <div class="info-item">
                                <i class="fas fa-clock"></i>
                                <span>Uptime: 24/7</span>
                            </div>
                        </div>

                        <div class="quick-actions">
                            <h6>Thao tác nhanh</h6>
                            <button class="vintech-btn-enhanced vintech-btn-outline-enhanced w-100 mb-2">
                                <i class="fas fa-download"></i> Backup dữ liệu
                            </button>
                            <button class="vintech-btn-enhanced vintech-btn-outline-enhanced w-100 mb-2">
                                <i class="fas fa-chart-bar"></i> Xuất báo cáo
                            </button>
                            <button class="vintech-btn-enhanced vintech-btn-outline-enhanced w-100">
                                <i class="fas fa-cog"></i> Cài đặt hệ thống
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.admin-dashboard {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    min-height: 100vh;
    padding: 2rem 0;
}

.admin-header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 1rem;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.admin-title {
    color: var(--vintech-primary);
    font-weight: 700;
    margin: 0;
}

.admin-subtitle {
    color: #6c757d;
    margin: 0;
}

.admin-stat-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.admin-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.15);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
    margin-bottom: 1rem;
}

.users-card .stat-icon { background: linear-gradient(135deg, #3498db, #2980b9); }
.events-card .stat-icon { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.products-card .stat-icon { background: linear-gradient(135deg, #f39c12, #e67e22); }
.orders-card .stat-icon { background: linear-gradient(135deg, #9b59b6, #8e44ad); }

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--vintech-primary);
    margin-bottom: 0.5rem;
}

.stat-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 0.5rem;
}

.stat-details {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.stat-details span {
    font-size: 0.8rem;
    color: #6c757d;
}

.stat-link {
    position: absolute;
    top: 1rem;
    right: 1rem;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    background: rgba(111, 187, 107, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--vintech-primary);
    text-decoration: none;
    transition: all 0.3s ease;
}

.stat-link:hover {
    background: var(--vintech-primary);
    color: white;
    transform: scale(1.1);
}

.admin-menu-card, .admin-info-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 1rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.card-header {
    padding: 1.5rem 1.5rem 0;
    border-bottom: 1px solid #eee;
    margin-bottom: 1.5rem;
}

.card-header h4 {
    color: var(--vintech-primary);
    margin: 0 0 0.5rem;
}

.card-header p {
    color: #6c757d;
    margin: 0;
}

.card-body {
    padding: 0 1.5rem 1.5rem;
}

.admin-menu-grid {
    display: grid;
    gap: 1rem;
}

.admin-menu-item {
    display: flex;
    align-items: center;
    padding: 1.5rem;
    background: rgba(248, 249, 250, 0.8);
    border-radius: 0.75rem;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.admin-menu-item:hover {
    background: rgba(255, 255, 255, 1);
    border-color: var(--vintech-primary);
    transform: translateX(5px);
    color: inherit;
}

.menu-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    margin-right: 1rem;
}

.menu-icon.users { background: linear-gradient(135deg, #3498db, #2980b9); }
.menu-icon.events { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.menu-icon.products { background: linear-gradient(135deg, #f39c12, #e67e22); }
.menu-icon.blog { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
.menu-icon.orders { background: linear-gradient(135deg, #1abc9c, #16a085); }
.menu-icon.donations { background: linear-gradient(135deg, #e91e63, #c2185b); }

.menu-content {
    flex: 1;
}

.menu-content h6 {
    margin: 0 0 0.5rem;
    color: var(--vintech-primary);
    font-weight: 600;
}

.menu-content p {
    margin: 0;
    color: #6c757d;
    font-size: 0.9rem;
}

.menu-arrow {
    color: var(--vintech-primary);
    transition: transform 0.3s ease;
}

.admin-menu-item:hover .menu-arrow {
    transform: translateX(5px);
}

.system-info {
    margin-bottom: 2rem;
}

.info-item {
    display: flex;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid #eee;
}

.info-item:last-child {
    border-bottom: none;
}

.info-item i {
    margin-right: 0.75rem;
    color: var(--vintech-primary);
    width: 20px;
}

.quick-actions h6 {
    color: var(--vintech-primary);
    margin-bottom: 1rem;
}

@media (max-width: 768px) {
    .admin-dashboard {
        padding: 1rem 0;
    }
    
    .admin-header {
        text-align: center;
    }
    
    .admin-actions {
        margin-top: 1rem;
    }
    
    .admin-menu-item {
        flex-direction: column;
        text-align: center;
    }
    
    .menu-icon {
        margin-right: 0;
        margin-bottom: 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
