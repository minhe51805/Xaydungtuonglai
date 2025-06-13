<?php
session_start();
require_once '../includes/config.php';

// Get donation statistics
try {
    // Total donations by method
    $stmt = $pdo->prepare("
        SELECT 
            payment_method,
            COUNT(*) as count,
            SUM(amount) as total_amount
        FROM donations 
        WHERE status IN ('completed', 'confirmed')
        GROUP BY payment_method
        ORDER BY total_amount DESC
    ");
    $stmt->execute();
    $donations_by_method = $stmt->fetchAll();

    // Recent donations
    $stmt = $pdo->prepare("
        SELECT d.*, e.title as event_title
        FROM donations d
        LEFT JOIN events e ON d.event_id = e.id
        WHERE d.status IN ('completed', 'confirmed')
        ORDER BY d.donation_date DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recent_donations = $stmt->fetchAll();

    // Top events by donations
    $stmt = $pdo->prepare("
        SELECT 
            e.title,
            e.goal_amount,
            COUNT(d.id) as donation_count,
            SUM(d.amount) as raised_amount
        FROM events e
        LEFT JOIN donations d ON e.id = d.event_id AND d.status IN ('completed', 'confirmed')
        WHERE e.status = 'active' AND e.goal_amount > 0
        GROUP BY e.id, e.title, e.goal_amount
        ORDER BY raised_amount DESC
        LIMIT 5
    ");
    $stmt->execute();
    $top_events = $stmt->fetchAll();

    // Monthly donations trend
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(donation_date, '%Y-%m') as month,
            COUNT(*) as count,
            SUM(amount) as total
        FROM donations 
        WHERE status IN ('completed', 'confirmed')
        AND donation_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(donation_date, '%Y-%m')
        ORDER BY month
    ");
    $stmt->execute();
    $monthly_trend = $stmt->fetchAll();

    // Overall statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_donations,
            SUM(amount) as total_amount,
            AVG(amount) as avg_amount,
            COUNT(DISTINCT donor_name) as unique_donors
        FROM donations 
        WHERE status IN ('completed', 'confirmed')
    ");
    $stmt->execute();
    $overall_stats = $stmt->fetch();

} catch (PDOException $e) {
    $donations_by_method = [];
    $recent_donations = [];
    $top_events = [];
    $monthly_trend = [];
    $overall_stats = [
        'total_donations' => 0,
        'total_amount' => 0,
        'avg_amount' => 0,
        'unique_donors' => 0
    ];
}

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/charity.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="container mt-4">
    <!-- Header -->
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h1 class="display-4 fw-bold text-primary mb-3">Thống Kê Quyên Góp</h1>
            <p class="lead text-muted">Báo cáo tổng hợp về các hoạt động quyên góp thiện nguyện</p>
        </div>
    </div>

    <!-- Overall Statistics -->
    <div class="row mb-5">
        <div class="col-md-3 mb-3">
            <div class="card bg-gradient-primary text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-heart fa-3x mb-3"></i>
                    <h2 class="fw-bold"><?= number_format($overall_stats['total_donations']) ?></h2>
                    <p class="mb-0">Lượt quyên góp</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-gradient-success text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-money-bill-wave fa-3x mb-3"></i>
                    <h2 class="fw-bold"><?= number_format($overall_stats['total_amount']) ?>đ</h2>
                    <p class="mb-0">Tổng số tiền</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-gradient-info text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h2 class="fw-bold"><?= number_format($overall_stats['unique_donors']) ?></h2>
                    <p class="mb-0">Nhà hảo tâm</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-calculator fa-3x mb-3"></i>
                    <h2 class="fw-bold"><?= number_format($overall_stats['avg_amount']) ?>đ</h2>
                    <p class="mb-0">Trung bình/lượt</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row mb-5">
        <!-- Donations by Payment Method -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Quyên góp theo phương thức</h5>
                </div>
                <div class="card-body">
                    <canvas id="paymentMethodChart" width="400" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Monthly Trend -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Xu hướng 6 tháng gần đây</h5>
                </div>
                <div class="card-body">
                    <canvas id="monthlyTrendChart" width="400" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Events by Donations -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Top sự kiện được quyên góp nhiều nhất</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($top_events)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Chưa có dữ liệu sự kiện</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($top_events as $index => $event): 
                                $progress = $event['goal_amount'] > 0 ? 
                                    min(($event['raised_amount'] / $event['goal_amount']) * 100, 100) : 0;
                            ?>
                            <div class="col-lg-6 mb-3">
                                <div class="border rounded p-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="badge bg-primary me-2">#<?= $index + 1 ?></span>
                                        <h6 class="mb-0"><?= htmlspecialchars($event['title']) ?></h6>
                                    </div>
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">Đã quyên góp:</small>
                                            <div class="fw-bold text-success"><?= number_format($event['raised_amount']) ?>đ</div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Mục tiêu:</small>
                                            <div class="fw-bold"><?= number_format($event['goal_amount']) ?>đ</div>
                                        </div>
                                    </div>
                                    <div class="progress mt-2" style="height: 8px;">
                                        <div class="progress-bar bg-success" role="progressbar" 
                                             style="width: <?= $progress ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?= number_format($progress, 1) ?>% hoàn thành</small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Donations -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Quyên góp gần đây</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_donations)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Chưa có quyên góp nào</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Người quyên góp</th>
                                        <th>Sự kiện</th>
                                        <th>Số tiền</th>
                                        <th>Phương thức</th>
                                        <th>Thời gian</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_donations as $donation): ?>
                                    <tr>
                                        <td>
                                            <?php if ($donation['is_anonymous']): ?>
                                                <em class="text-muted">Ẩn danh</em>
                                            <?php else: ?>
                                                <?= htmlspecialchars($donation['donor_name']) ?>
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
                                        <td class="text-muted">
                                            <?= date('d/m/Y H:i', strtotime($donation['donation_date'])) ?>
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

    <!-- Action Buttons -->
    <div class="row">
        <div class="col-12 text-center">
            <a href="donate.php" class="btn btn-primary btn-lg me-3">
                <i class="fas fa-heart me-2"></i>Quyên góp ngay
            </a>
            <a href="index.php" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-arrow-left me-2"></i>Quay lại trang chính
            </a>
        </div>
    </div>
</div>

<script>
// Payment Method Chart
const paymentMethodData = <?= json_encode($donations_by_method) ?>;
const paymentMethodCtx = document.getElementById('paymentMethodChart').getContext('2d');

const methodLabels = paymentMethodData.map(item => {
    const names = {
        'momo': 'MoMo',
        'vnpay': 'VNPay',
        'bank': 'Chuyển khoản',
        'cash': 'Tiền mặt'
    };
    return names[item.payment_method] || item.payment_method;
});

const methodAmounts = paymentMethodData.map(item => item.total_amount);

new Chart(paymentMethodCtx, {
    type: 'doughnut',
    data: {
        labels: methodLabels,
        datasets: [{
            data: methodAmounts,
            backgroundColor: [
                '#e91e63',
                '#ff9800',
                '#2196f3',
                '#6c757d'
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const value = new Intl.NumberFormat('vi-VN').format(context.parsed);
                        return context.label + ': ' + value + 'đ';
                    }
                }
            }
        }
    }
});

// Monthly Trend Chart
const monthlyData = <?= json_encode($monthly_trend) ?>;
const monthlyCtx = document.getElementById('monthlyTrendChart').getContext('2d');

const monthLabels = monthlyData.map(item => {
    const date = new Date(item.month + '-01');
    return date.toLocaleDateString('vi-VN', { month: 'short', year: 'numeric' });
});

const monthlyAmounts = monthlyData.map(item => item.total);

new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: monthLabels,
        datasets: [{
            label: 'Số tiền quyên góp',
            data: monthlyAmounts,
            borderColor: '#198754',
            backgroundColor: 'rgba(25, 135, 84, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return new Intl.NumberFormat('vi-VN').format(value) + 'đ';
                    }
                }
            }
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const value = new Intl.NumberFormat('vi-VN').format(context.parsed.y);
                        return 'Số tiền: ' + value + 'đ';
                    }
                }
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
