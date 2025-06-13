<?php
require_once 'includes/config.php';

// Get project ID from URL
$project_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$project_id) {
    header('Location: index.php');
    exit;
}

try {
    // Get project details
    $stmt = $pdo->prepare("
        SELECT e.*, 
               COALESCE(SUM(d.amount), 0) as raised_amount,
               COUNT(d.id) as donor_count
        FROM events e
        LEFT JOIN donations d ON e.id = d.event_id AND d.status IN ('completed', 'confirmed')
        WHERE e.id = ? AND e.status = 'active'
        GROUP BY e.id
    ");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$project) {
        header('Location: index.php');
        exit;
    }
    
    // Calculate progress percentage
    $progress_percentage = $project['goal_amount'] > 0 ? 
        min(($project['raised_amount'] / $project['goal_amount']) * 100, 100) : 0;
    
    // Get recent donations for this project
    $stmt = $pdo->prepare("
        SELECT donor_name, amount, message, donation_date, is_anonymous
        FROM donations 
        WHERE event_id = ? AND status IN ('completed', 'confirmed')
        ORDER BY donation_date DESC 
        LIMIT 10
    ");
    $stmt->execute([$project_id]);
    $recent_donations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}

$page_title = $project['title'] . " - CONVOI VinTech";
include 'includes/header.php';
?>

<style>
.project-hero {
    background: linear-gradient(135deg, #2d5a27 0%, #5a9a52 100%);
    padding: 100px 0 60px;
    color: white;
}

.project-progress {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    margin-top: -30px;
    position: relative;
    z-index: 2;
}

.progress-bar-custom {
    height: 20px;
    border-radius: 10px;
    background: #e9ecef;
    overflow: hidden;
    margin: 20px 0;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #2d5a27, #5a9a52);
    border-radius: 10px;
    transition: width 0.8s ease;
}

.project-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.stat-item {
    text-align: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: #2d5a27;
    display: block;
}

.stat-label {
    color: #666;
    font-size: 0.9rem;
    margin-top: 5px;
}

.donation-list {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.donation-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
}

.donation-item:last-child {
    border-bottom: none;
}

.donor-info h6 {
    margin: 0;
    color: #2d5a27;
}

.donor-message {
    font-size: 0.9rem;
    color: #666;
    margin: 5px 0 0 0;
}

.donation-amount {
    font-weight: bold;
    color: #2d5a27;
    font-size: 1.1rem;
}

.donation-date {
    font-size: 0.8rem;
    color: #999;
}

.btn-donate {
    background: linear-gradient(135deg, #2d5a27, #5a9a52);
    border: none;
    color: white;
    padding: 15px 30px;
    border-radius: 25px;
    font-weight: bold;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
}

.btn-donate:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(45, 90, 39, 0.3);
    color: white;
}

.project-location {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin: 20px 0;
}

.location-icon {
    color: #2d5a27;
    margin-right: 10px;
}
</style>

<section class="project-hero">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h1 class="display-4 mb-3"><?= htmlspecialchars($project['title']) ?></h1>
                <p class="lead"><?= htmlspecialchars($project['description']) ?></p>
                
                <div class="project-location">
                    <i class="fas fa-map-marker-alt location-icon"></i>
                    <strong>Địa điểm thực hiện:</strong> <?= htmlspecialchars($project['location']) ?>
                </div>
                
                <div class="project-location">
                    <i class="fas fa-calendar location-icon"></i>
                    <strong>Thời gian:</strong> 
                    <?= date('d/m/Y', strtotime($project['event_date'])) ?>
                    <?php if ($project['end_date']): ?>
                        - <?= date('d/m/Y', strtotime($project['end_date'])) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="project-progress">
                    <h3 class="mb-4">Tiến độ dự án</h3>
                    
                    <div class="progress-bar-custom">
                        <div class="progress-fill" style="width: <?= number_format($progress_percentage, 1) ?>%"></div>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-3">
                        <span>Đã đạt được: <strong><?= number_format($progress_percentage, 1) ?>%</strong></span>
                        <span>Mục tiêu: <strong><?= number_format($project['goal_amount']) ?>₫</strong></span>
                    </div>
                    
                    <div class="project-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?= number_format($project['raised_amount']) ?>₫</span>
                            <div class="stat-label">Đã quyên góp</div>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?= number_format($project['goal_amount'] - $project['raised_amount']) ?>₫</span>
                            <div class="stat-label">Còn thiếu</div>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?= $project['donor_count'] ?></span>
                            <div class="stat-label">Người ủng hộ</div>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">
                                <?php
                                $days_left = max(0, (strtotime($project['end_date']) - time()) / (60*60*24));
                                echo (int)$days_left;
                                ?>
                            </span>
                            <div class="stat-label">Ngày còn lại</div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="charity/donate.php?event_id=<?= $project['id'] ?>" class="btn-donate">
                            <i class="fas fa-heart me-2"></i>Quyên góp ngay
                        </a>
                    </div>
                </div>
                
                <div class="donation-list mt-4">
                    <h4 class="mb-4">Những người ủng hộ gần đây</h4>
                    
                    <?php if (empty($recent_donations)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Chưa có ai ủng hộ dự án này</p>
                            <p class="text-muted">Hãy là người đầu tiên!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_donations as $donation): ?>
                            <div class="donation-item">
                                <div class="donor-info">
                                    <h6>
                                        <?= $donation['is_anonymous'] ? 'Người ủng hộ ẩn danh' : htmlspecialchars($donation['donor_name']) ?>
                                    </h6>
                                    <?php if (!empty($donation['message'])): ?>
                                        <p class="donor-message">"<?= htmlspecialchars($donation['message']) ?>"</p>
                                    <?php endif; ?>
                                    <div class="donation-date">
                                        <?= date('d/m/Y H:i', strtotime($donation['donation_date'])) ?>
                                    </div>
                                </div>
                                <div class="donation-amount">
                                    <?= number_format($donation['amount']) ?>₫
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="sticky-top" style="top: 100px;">
                    <div class="card">
                        <div class="card-body text-center">
                            <h5 class="card-title">Chia sẻ dự án</h5>
                            <p class="card-text">Giúp chúng tôi lan tỏa thông tin về dự án này</p>
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary" onclick="shareOnFacebook()">
                                    <i class="fab fa-facebook-f me-2"></i>Facebook
                                </button>
                                <button class="btn btn-info" onclick="shareOnTwitter()">
                                    <i class="fab fa-twitter me-2"></i>Twitter
                                </button>
                                <button class="btn btn-success" onclick="copyLink()">
                                    <i class="fas fa-link me-2"></i>Sao chép link
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function shareOnFacebook() {
    const url = encodeURIComponent(window.location.href);
    const title = encodeURIComponent('<?= addslashes($project['title']) ?>');
    window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${title}`, '_blank', 'width=600,height=400');
}

function shareOnTwitter() {
    const url = encodeURIComponent(window.location.href);
    const title = encodeURIComponent('<?= addslashes($project['title']) ?>');
    window.open(`https://twitter.com/intent/tweet?url=${url}&text=${title}`, '_blank', 'width=600,height=400');
}

function copyLink() {
    navigator.clipboard.writeText(window.location.href).then(() => {
        alert('Đã sao chép link vào clipboard!');
    });
}

// Animate progress bar on load
document.addEventListener('DOMContentLoaded', function() {
    const progressFill = document.querySelector('.progress-fill');
    const targetWidth = progressFill.style.width;
    progressFill.style.width = '0%';
    
    setTimeout(() => {
        progressFill.style.width = targetWidth;
    }, 500);
});
</script>

<?php include 'includes/footer.php'; ?>
