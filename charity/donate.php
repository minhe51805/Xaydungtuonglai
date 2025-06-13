<?php
session_start();
require_once '../includes/config.php';
include '../includes/header.php';

// Get blog posts for donation options
try {
    // First, let's check what tables exist
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    error_log("🔍 DONATE PAGE: Available tables: " . implode(', ', $tables));

    // Try to get blog posts
    $stmt = $pdo->prepare("SELECT * FROM blog_posts LIMIT 5");
    $stmt->execute();
    $donation_events = $stmt->fetchAll();

    // Debug: Log the results
    error_log("🔍 DONATE PAGE: Found " . count($donation_events) . " blog posts");
    if (count($donation_events) > 0) {
        error_log("🔍 DONATE PAGE: First post columns: " . implode(', ', array_keys($donation_events[0])));
        error_log("🔍 DONATE PAGE: First post title: " . $donation_events[0]['title']);
    }
} catch (PDOException $e) {
    error_log("❌ DONATE PAGE: Database error: " . $e->getMessage());
    $donation_events = [];
}
?>

<!-- Modern CSS -->
<link rel="stylesheet" href="../assets/css/donate-modern.css">
<link rel="stylesheet" href="../assets/css/vintech-toast.css">

<div class="modern-donate-page">
    <!-- Modern Hero Section -->
    <section class="donate-hero">
        <div class="container">
            <div class="donate-hero-content" data-animate="fadeInUp">
                <!-- Hero Badge -->
                <div class="hero-badge">
                    <i class="fas fa-heart"></i>
                    <span>XAYDUNGTUONGLAI VinTech</span>
                </div>

                <!-- Hero Title -->
                <h1 class="donate-hero-title">
                    Quyên Góp
                    <span class="gradient-text">Thiện Nguyện</span>
                </h1>

                <!-- Hero Description -->
                <p class="donate-hero-description">
                    Mỗi đóng góp của bạn đều có ý nghĩa quan trọng trong việc giúp đỡ cộng đồng.
                    Hãy cùng chúng tôi lan tỏa yêu thương và mang lại hy vọng cho những hoàn cảnh khó khăn.
                </p>

                <!-- Hero Stats -->
                <div class="hero-stats">
                    <div class="stat-item">
                        <div class="stat-number">2.5K+</div>
                        <div class="stat-label">Người ủng hộ</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">15B+</div>
                        <div class="stat-label">Đã quyên góp</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">50+</div>
                        <div class="stat-label">Dự án</div>
                    </div>
                </div>

                <!-- Hero Actions -->
                <div class="hero-actions">
                    <button class="hero-action-btn primary" onclick="scrollToDonateForm()">
                        <i class="fas fa-heart"></i>
                        <span>Quyên góp ngay</span>
                    </button>
                    <a href="#events-section" class="hero-action-btn secondary">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Xem sự kiện</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Modern Donation Form -->
    <section class="donate-content" id="donate-form">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="donation-card" data-animate="fadeInUp">
                        <div class="donation-card-header">
                            <div class="header-icon">
                                <i class="fas fa-heart"></i>
                            </div>
                            <h3 class="donation-title">Quyên Góp Thiện Nguyện</h3>
                            <p class="donation-subtitle">Mỗi đóng góp đều có ý nghĩa</p>
                        </div>

                        <div class="donation-card-body">
                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?= $_SESSION['error_message'] ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['error_message']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            <?= $_SESSION['success_message'] ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['success_message']); ?>
                    <?php endif; ?>

                            <form action="process_donate.php" method="POST" id="donationForm" class="modern-donation-form">
                                <!-- Personal Information -->
                                <div class="form-section">
                                    <h4 class="section-title">
                                        <i class="fas fa-user"></i>
                                        Thông tin cá nhân
                                    </h4>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <div class="modern-form-group">
                                                <label for="donor_name" class="modern-label">Họ và tên *</label>
                                                <div class="modern-input-wrapper">
                                                    <i class="fas fa-user input-icon"></i>
                                                    <input type="text" class="modern-input" id="donor_name" name="donor_name"
                                                           placeholder="Nhập họ và tên" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <div class="modern-form-group">
                                                <label for="email" class="modern-label">Email *</label>
                                                <div class="modern-input-wrapper">
                                                    <i class="fas fa-envelope input-icon"></i>
                                                    <input type="email" class="modern-input" id="email" name="email"
                                                           placeholder="example@gmail.com" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <div class="modern-form-group">
                                                <label for="phone" class="modern-label">Số điện thoại</label>
                                                <div class="modern-input-wrapper">
                                                    <i class="fas fa-phone input-icon"></i>
                                                    <input type="tel" class="modern-input" id="phone" name="phone"
                                                           placeholder="0901234567" pattern="^0[35789][0-9]{8}$">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <div class="modern-form-group">
                                                <label for="event_id" class="modern-label">Chọn dự án</label>
                                                <div class="modern-select-wrapper">
                                                    <i class="fas fa-newspaper input-icon"></i>
                                                    <select class="modern-select" id="event_id" name="event_id">
                                                        <option value="">Quyên góp chung</option>
                                                        <?php
                                                        echo "<!-- DEBUG: Found " . count($donation_events) . " posts -->";
                                                        echo "<!-- DEBUG: PDO connected to database: " . $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) . " -->";

                                                        // Show available tables
                                                        try {
                                                            $stmt = $pdo->query("SHOW TABLES");
                                                            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                                            echo "<!-- DEBUG: Tables: " . implode(', ', $tables) . " -->";
                                                        } catch (Exception $e) {
                                                            echo "<!-- DEBUG: Error getting tables: " . $e->getMessage() . " -->";
                                                        }

                                                        foreach ($donation_events as $post):
                                                            echo "<!-- DEBUG: Post ID: " . $post['id'] . ", Title: " . $post['title'] . " -->";
                                                        ?>
                                                            <option value="<?= $post['id'] ?>">
                                                                <?= htmlspecialchars($post['title']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Amount Selection -->
                                <div class="form-section">
                                    <h4 class="section-title">
                                        <i class="fas fa-money-bill-wave"></i>
                                        Số tiền quyên góp *
                                    </h4>
                                    
                                    <div class="amount-selection">
                                        <div class="amount-grid">
                                            <input type="radio" class="amount-radio" name="amount" value="50000" id="amount1">
                                            <label class="amount-card" for="amount1">
                                                <div class="amount-icon">
                                                    <i class="fas fa-heart"></i>
                                                </div>
                                                <div class="amount-value">50K</div>
                                                <div class="amount-text">VNĐ</div>
                                            </label>

                                            <input type="radio" class="amount-radio" name="amount" value="100000" id="amount2">
                                            <label class="amount-card" for="amount2">
                                                <div class="amount-icon">
                                                    <i class="fas fa-heart"></i>
                                                </div>
                                                <div class="amount-value">100K</div>
                                                <div class="amount-text">VNĐ</div>
                                            </label>

                                            <input type="radio" class="amount-radio" name="amount" value="200000" id="amount3">
                                            <label class="amount-card" for="amount3">
                                                <div class="amount-icon">
                                                    <i class="fas fa-heart"></i>
                                                </div>
                                                <div class="amount-value">200K</div>
                                                <div class="amount-text">VNĐ</div>
                                            </label>

                                            <input type="radio" class="amount-radio" name="amount" value="500000" id="amount4">
                                            <label class="amount-card popular" for="amount4">
                                                <div class="popular-badge">Phổ biến</div>
                                                <div class="amount-icon">
                                                    <i class="fas fa-heart"></i>
                                                </div>
                                                <div class="amount-value">500K</div>
                                                <div class="amount-text">VNĐ</div>
                                            </label>

                                            <input type="radio" class="amount-radio" name="amount" value="1000000" id="amount5">
                                            <label class="amount-card" for="amount5">
                                                <div class="amount-icon">
                                                    <i class="fas fa-heart"></i>
                                                </div>
                                                <div class="amount-value">1M</div>
                                                <div class="amount-text">VNĐ</div>
                                            </label>

                                            <input type="radio" class="amount-radio" name="amount" value="2000000" id="amount6">
                                            <label class="amount-card" for="amount6">
                                                <div class="amount-icon">
                                                    <i class="fas fa-heart"></i>
                                                </div>
                                                <div class="amount-value">2M</div>
                                                <div class="amount-text">VNĐ</div>
                                            </label>
                                        </div>

                                        <div class="custom-amount-section">
                                            <div class="divider">
                                                <span>hoặc</span>
                                            </div>

                                            <div class="modern-form-group">
                                                <label class="modern-label">Số tiền khác</label>
                                                <div class="modern-input-wrapper">
                                                    <i class="fas fa-money-bill-wave input-icon"></i>
                                                    <input type="number" class="modern-input" id="custom_amount" name="custom_amount"
                                                           placeholder="Nhập số tiền (tối thiểu 10,000đ)" min="10000" step="1000">
                                                    <span class="input-suffix">VNĐ</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Payment Method Selection -->
                                <div class="form-section">
                                    <h4 class="section-title">
                                        <i class="fas fa-credit-card"></i>
                                        Phương thức thanh toán *
                                    </h4>
                                    
                                    <div class="payment-grid">
                                        <input type="radio" class="payment-radio" name="payment_method" value="momo" id="payment_momo" checked>
                                        <label class="payment-card" for="payment_momo">
                                            <div class="payment-icon">
                                                <i class="fas fa-mobile-alt"></i>
                                            </div>
                                            <div class="payment-info">
                                                <div class="payment-name">Ví MoMo</div>
                                                <div class="payment-desc">Thanh toán nhanh chóng</div>
                                            </div>
                                            <div class="payment-check">
                                                <i class="fas fa-check"></i>
                                            </div>
                                        </label>

                                        <input type="radio" class="payment-radio" name="payment_method" value="vnpay" id="payment_vnpay">
                                        <label class="payment-card" for="payment_vnpay">
                                            <div class="payment-icon">
                                                <i class="fas fa-credit-card"></i>
                                            </div>
                                            <div class="payment-info">
                                                <div class="payment-name">VNPay</div>
                                                <div class="payment-desc">Thẻ ngân hàng</div>
                                            </div>
                                            <div class="payment-check">
                                                <i class="fas fa-check"></i>
                                            </div>
                                        </label>

                                        <input type="radio" class="payment-radio" name="payment_method" value="bank" id="payment_bank">
                                        <label class="payment-card" for="payment_bank">
                                            <div class="payment-icon">
                                                <i class="fas fa-university"></i>
                                            </div>
                                            <div class="payment-info">
                                                <div class="payment-name">Chuyển khoản</div>
                                                <div class="payment-desc">Ngân hàng trực tiếp</div>
                                            </div>
                                            <div class="payment-check">
                                                <i class="fas fa-check"></i>
                                            </div>
                                        </label>

                                        <input type="radio" class="payment-radio" name="payment_method" value="cash" id="payment_cash">
                                        <label class="payment-card" for="payment_cash">
                                            <div class="payment-icon">
                                                <i class="fas fa-money-bill"></i>
                                            </div>
                                            <div class="payment-info">
                                                <div class="payment-name">Tiền mặt</div>
                                                <div class="payment-desc">Quyên góp trực tiếp</div>
                                            </div>
                                            <div class="payment-check">
                                                <i class="fas fa-check"></i>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                        <!-- Bank Transfer Info (Hidden by default) -->
                        <div id="bank-info" class="mb-4" style="display: none;">
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>Thông tin chuyển khoản</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Ngân hàng:</strong> Vietcombank<br>
                                        <strong>Số tài khoản:</strong> 0123456789<br>
                                        <strong>Chủ tài khoản:</strong> CONVOI CHARITY
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Nội dung:</strong> DONATE [Họ tên]<br>
                                        <small class="text-muted">Vui lòng chuyển khoản và gửi ảnh chụp màn hình qua email: donate@convoi.org</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Cash Donation Info (Hidden by default) -->
                        <div id="cash-info" class="mb-4" style="display: none;">
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-map-marker-alt me-2"></i>Địa điểm nhận quyên góp</h6>
                                <p class="mb-2"><strong>Văn phòng CONVOI:</strong> 123 Đường ABC, Quận 1, TP.HCM</p>
                                <p class="mb-0"><strong>Thời gian:</strong> Thứ 2 - Thứ 6: 8:00 - 17:00</p>
                                <small class="text-muted">Liên hệ: (028) 1234 5678</small>
                            </div>
                        </div>

                                <!-- Message and Options -->
                                <div class="form-section">
                                    <h4 class="section-title">
                                        <i class="fas fa-comment"></i>
                                        Lời nhắn và tùy chọn
                                    </h4>
                                    
                                    <div class="modern-form-group">
                                        <label for="message" class="modern-label">Lời nhắn (tùy chọn)</label>
                                        <div class="modern-textarea-wrapper">
                                            <i class="fas fa-comment input-icon"></i>
                                            <textarea class="modern-textarea" id="message" name="message" rows="4"
                                                      placeholder="Chia sẻ lời động viên hoặc mong muốn của bạn..."></textarea>
                                        </div>
                                    </div>

                                    <div class="modern-checkbox-group">
                                        <input type="checkbox" class="modern-checkbox" id="anonymous" name="anonymous" value="1">
                                        <label class="modern-checkbox-label" for="anonymous">
                                            <span class="checkbox-mark">
                                                <i class="fas fa-check"></i>
                                            </span>
                                            <span class="checkbox-text">
                                                <strong>Quyên góp ẩn danh</strong>
                                                <small>Tên của bạn sẽ không được hiển thị công khai</small>
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Submit Section -->
                                <div class="form-section submit-section">
                                    <button type="submit" class="modern-submit-btn btn-donate">
                                        <div class="btn-content">
                                            <i class="fas fa-heart btn-icon"></i>
                                            <span class="btn-text">Quyên Góp Ngay</span>
                                            <div class="btn-spinner">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </div>
                                        </div>
                                        <div class="btn-overlay"></div>
                                    </button>
                                    
                                    <div class="security-notice">
                                        <i class="fas fa-shield-alt"></i>
                                        <span>Giao dịch được bảo mật với công nghệ SSL 256-bit</span>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- Recent Donations Section -->
    <section class="donations-history">
        <div class="container">
            <div class="section-header" data-animate="fadeInUp">
                <div class="section-badge">
                    <i class="fas fa-heart"></i>
                    <span>Lịch sử quyên góp</span>
                </div>
                <p class="section-description">
                    Cảm ơn những đóng góp ý nghĩa đã giúp chúng tôi lan tỏa yêu thương
                </p>
            </div>

            <div class="donations-container" data-animate="fadeInUp">
                <?php
                try {
                    $stmt = $pdo->prepare("
                        SELECT d.*, e.title as event_title
                        FROM donations d
                        LEFT JOIN events e ON d.event_id = e.id
                        WHERE d.status IN ('completed', 'confirmed')
                        ORDER BY d.donation_date DESC
                        LIMIT 15
                    ");
                    $stmt->execute();
                    $recent_donations = $stmt->fetchAll();

                    // Debug: Log the query results
                    error_log("🔍 DONATIONS HISTORY: Found " . count($recent_donations) . " donations");
                    if (count($recent_donations) > 0) {
                        error_log("🔍 DONATIONS HISTORY: First donation: " . json_encode($recent_donations[0]));
                    }
                } catch (PDOException $e) {
                    error_log("❌ DONATIONS HISTORY: Database error: " . $e->getMessage());
                    $recent_donations = [];
                }
                ?>

                <?php if (!empty($recent_donations)): ?>
                    <div class="donations-grid">
                        <?php foreach ($recent_donations as $index => $donation): ?>
                        <div class="donation-card" data-animate="fadeInUp" style="animation-delay: <?= $index * 0.1 ?>s">
                            <div class="donation-header">
                                <div class="donor-avatar">
                                    <?php if ($donation['is_anonymous']): ?>
                                        <i class="fas fa-user-secret"></i>
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>

                                <div class="donor-info">
                                    <div class="donor-name">
                                        <?php if ($donation['is_anonymous']): ?>
                                            <span class="anonymous">Ẩn danh</span>
                                        <?php else: ?>
                                            <?= htmlspecialchars($donation['donor_name']) ?>
                                        <?php endif; ?>
                                    </div>

                                    <div class="donation-time">
                                        <i class="fas fa-clock"></i>
                                        <?= date('d/m/Y H:i', strtotime($donation['donation_date'])) ?>
                                    </div>
                                </div>

                                <div class="donation-amount">
                                    <span class="amount-value"><?= number_format($donation['amount']) ?>đ</span>
                                </div>
                            </div>

                            <div class="donation-body">
                                <div class="donation-project">
                                    <?php if ($donation['event_title']): ?>
                                        <span class="project-badge event">
                                            <i class="fas fa-calendar-alt"></i>
                                            <?= htmlspecialchars($donation['event_title']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="project-badge general">
                                            <i class="fas fa-heart"></i>
                                            Quyên góp chung
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($donation['message']): ?>
                                <div class="donation-message">
                                    <i class="fas fa-quote-left"></i>
                                    <p><?= htmlspecialchars(substr($donation['message'], 0, 120)) ?><?= strlen($donation['message']) > 120 ? '...' : '' ?></p>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="donation-footer">
                                <div class="appreciation">
                                    <i class="fas fa-heart text-danger"></i>
                                    <span>Cảm ơn sự đóng góp ý nghĩa</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-donations">
                        <div class="empty-illustration">
                            <div class="empty-icon">
                                <i class="fas fa-heart"></i>
                            </div>
                            <div class="empty-hearts">
                                <i class="fas fa-heart"></i>
                                <i class="fas fa-heart"></i>
                                <i class="fas fa-heart"></i>
                            </div>
                        </div>
                        <h4 class="empty-title">Chưa có quyên góp nào</h4>
                        <p class="empty-description">Hãy là người đầu tiên góp phần vào các hoạt động thiện nguyện và lan tỏa yêu thương!</p>
                        <button class="empty-action-btn" onclick="scrollToDonateForm()">
                            <i class="fas fa-heart"></i>
                            <span>Quyên góp ngay</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<script>
// Modern Donate Page JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize animations
    initScrollAnimations();
    
    // Initialize form interactions
    initFormInteractions();
    
    // Initialize event handlers
    initEventHandlers();
});

// Scroll Functions
function scrollToDonateForm() {
    document.getElementById('donate-form').scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

function scrollToEvents() {
    document.getElementById('events-section').scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

function initScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    document.querySelectorAll('[data-animate]').forEach(el => {
        observer.observe(el);
    });
}

function initFormInteractions() {
    // Handle preset amount selection
    const amountRadios = document.querySelectorAll('input[name="amount"]');
    const customAmountInput = document.getElementById('custom_amount');
    
    amountRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.checked) {
                customAmountInput.value = '';
                updateAmountDisplay();
            }
        });
    });
    
    customAmountInput.addEventListener('input', function() {
        if (this.value) {
            amountRadios.forEach(radio => radio.checked = false);
        }
        updateAmountDisplay();
    });
    
    // Handle payment method selection
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    const bankInfo = document.getElementById('bank-info');
    const cashInfo = document.getElementById('cash-info');
    
    paymentMethods.forEach(method => {
        method.addEventListener('change', function() {
            // Hide all info sections
            if (bankInfo) bankInfo.style.display = 'none';
            if (cashInfo) cashInfo.style.display = 'none';
            
            // Show relevant info
            if (this.value === 'bank' && bankInfo) {
                bankInfo.style.display = 'block';
            } else if (this.value === 'cash' && cashInfo) {
                cashInfo.style.display = 'block';
            }
            
            updateSubmitButton();
        });
    });
}

function initEventHandlers() {
    // Handle donate event buttons
    const donateEventBtns = document.querySelectorAll('.donate-event-btn');
    donateEventBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const eventId = this.dataset.eventId;
            const eventTitle = this.dataset.eventTitle;
            
            document.getElementById('event_id').value = eventId;
            
            // Scroll to donation form
            scrollToDonateForm();
            
            // Highlight the form briefly
            const formCard = document.querySelector('.modern-donation-card');
            if (formCard) {
                formCard.style.borderColor = '#6fbb6b';
                formCard.style.boxShadow = '0 0 30px rgba(111, 187, 107, 0.3)';
                setTimeout(() => {
                    formCard.style.borderColor = '';
                    formCard.style.boxShadow = '';
                }, 3000);
            }
            
            showToast(`✨ Đã chọn sự kiện: ${eventTitle}`, 'success');
        });
    });
    
    // Form validation and submission
    const donationForm = document.getElementById('donationForm');
    if (donationForm) {
        donationForm.addEventListener('submit', function(e) {
            const selectedAmount = document.querySelector('input[name="amount"]:checked');
            const customAmount = document.getElementById('custom_amount').value;
            const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
            
            // Validate amount
            if (!selectedAmount && !customAmount) {
                e.preventDefault();
                showToast('⚠️ Vui lòng chọn hoặc nhập số tiền quyên góp.', 'warning');
                return;
            }
            
            if (customAmount && customAmount < 10000) {
                e.preventDefault();
                showToast('⚠️ Số tiền quyên góp tối thiểu là 10,000đ.', 'warning');
                return;
            }
            
            // Validate payment method
            if (!selectedPayment) {
                e.preventDefault();
                showToast('⚠️ Vui lòng chọn phương thức thanh toán.', 'warning');
                return;
            }
            
            // Show loading state
            const submitBtn = document.querySelector('.btn-donate');
            if (submitBtn) {
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
            }
            
            // For bank transfer and cash payments, prevent default and show instructions
            if (selectedPayment.value === 'bank' || selectedPayment.value === 'cash') {
                e.preventDefault();
                handleOfflinePayment(selectedPayment.value);

                // Reset button
                setTimeout(() => {
                    if (submitBtn) {
                        submitBtn.classList.remove('loading');
                        submitBtn.disabled = false;
                    }
                }, 1000);
            }
            // For VNPay, always handle with AJAX to get redirect URL
            else if (selectedPayment.value === 'vnpay') {
                e.preventDefault();
                handleOnlinePayment(selectedPayment.value);
            }
            // For MoMo, always submit form normally (no AJAX to avoid CORS)
            // This will redirect to MoMo payment page or QR demo page
        });
    }
}

// Update submit button text based on payment method
function updateSubmitButton() {
    const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
    const btnText = document.querySelector('.btn-text');
    
    if (selectedPayment && btnText) {
        switch (selectedPayment.value) {
            case 'momo':
                btnText.textContent = 'Thanh toán MoMo';
                break;
            case 'vnpay':
                btnText.textContent = 'Thanh toán VNPay';
                break;
            case 'bank':
                btnText.textContent = 'Xác nhận chuyển khoản';
                break;
            case 'cash':
                btnText.textContent = 'Xác nhận quyên góp';
                break;
            default:
                btnText.textContent = 'Quyên Góp Ngay';
        }
    }
}

// Update amount display in submit button
function updateAmountDisplay() {
    const selectedAmount = document.querySelector('input[name="amount"]:checked');
    const customAmount = document.getElementById('custom_amount').value;
    let amount = 0;
    
    if (selectedAmount) {
        amount = parseInt(selectedAmount.value);
    } else if (customAmount) {
        amount = parseInt(customAmount);
    }
    
    if (amount > 0) {
        const formattedAmount = new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
        const btnText = document.querySelector('.btn-text');
        if (btnText) {
            const originalText = btnText.textContent.split(' - ')[0];
            btnText.textContent = originalText + ' - ' + formattedAmount;
        }
    }
}

// Handle offline payment methods
function handleOfflinePayment(method) {
    const formData = new FormData(document.getElementById('donationForm'));

    fetch('process_donate.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (method === 'bank') {
                showPaymentInstructions('bank', data);
            } else if (method === 'cash') {
                showPaymentInstructions('cash', data);
            }
        } else {
            showToast(`❌ ${data.message || 'Có lỗi xảy ra'}`, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('❌ Có lỗi xảy ra trong quá trình xử lý', 'error');
    });
}

// Handle online payment methods (MoMo, VNPay) with demo mode support
function handleOnlinePayment(method) {
    const formData = new FormData(document.getElementById('donationForm'));

    fetch('process_donate.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        console.log('🔍 AJAX Response received:', data); // Debug line
        if (data.success) {
            if (data.payment_method === 'momo_demo') {
                // Demo mode - show success message and redirect
                showToast('✅ ' + data.message, 'success');
                setTimeout(() => {
                    if (data.redirect) {
                        console.log('MoMo demo redirecting to:', data.redirect); // Debug line
                        window.location.replace(data.redirect);
                    }
                }, 2000);
            } else if (data.redirect) {
                // Real payment - redirect to payment gateway
                console.log('Response data:', data); // Debug line
                console.log('Redirecting to:', data.redirect); // Debug line
                // Try different redirect method
                window.location.replace(data.redirect);
            } else {
                showToast('✅ ' + data.message, 'success');
            }
        } else {
            showToast(`❌ ${data.message || 'Có lỗi xảy ra'}`, 'error');
        }

        // Reset button
        const submitBtn = document.querySelector('.btn-donate');
        if (submitBtn) {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('❌ Có lỗi xảy ra trong quá trình xử lý', 'error');

        // Reset button
        const submitBtn = document.querySelector('.btn-donate');
        if (submitBtn) {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }
    });
}

// Show modern payment instructions modal
function showPaymentInstructions(method, data) {
    const modal = document.createElement('div');
    modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        opacity: 0;
        transition: opacity 0.3s ease;
    `;
    
    modal.innerHTML = `
        <div style="
            background: #1e293b;
            border-radius: 20px;
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            border: 1px solid rgba(111, 187, 107, 0.3);
            transform: scale(0.8);
            transition: transform 0.3s ease;
        ">
            <div style="text-align: center; margin-bottom: 2rem;">
                <div style="
                    width: 80px;
                    height: 80px;
                    background: linear-gradient(135deg, #6fbb6b, #28a745);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0 auto 1rem;
                    font-size: 2rem;
                    color: white;
                ">
                    <i class="fas fa-check"></i>
                </div>
                <h3 style="color: white; margin-bottom: 0.5rem;">Đăng ký quyên góp thành công!</h3>
                <p style="color: #94a3b8;">Vui lòng làm theo hướng dẫn bên dưới</p>
            </div>
            
            ${method === 'bank' ? getBankInstructions(data) : getCashInstructions(data)}
            
            <div style="text-align: center; margin-top: 2rem;">
                <button onclick="this.closest('[style*=\"position: fixed\"]').click()" style="
                    background: linear-gradient(135deg, #6fbb6b, #28a745);
                    color: white;
                    border: none;
                    padding: 1rem 2rem;
                    border-radius: 25px;
                    cursor: pointer;
                    font-weight: 600;
                    font-size: 1rem;
                ">
                    Đã hiểu
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    setTimeout(() => {
        modal.style.opacity = '1';
        modal.querySelector('div').style.transform = 'scale(1)';
    }, 10);
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.style.opacity = '0';
            modal.querySelector('div').style.transform = 'scale(0.8)';
            setTimeout(() => {
                document.body.removeChild(modal);
            }, 300);
        }
    });
}

// Get bank transfer instructions
function getBankInstructions(data) {
    return `
        <div style="
            background: rgba(111, 187, 107, 0.1);
            border: 1px solid rgba(111, 187, 107, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        ">
            <h6 style="color: #6fbb6b; margin-bottom: 1rem;">
                <i class="fas fa-university" style="margin-right: 0.5rem;"></i>
                Thông tin chuyển khoản
            </h6>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; color: white;">
                <div>
                    <p><strong>Ngân hàng:</strong> Vietcombank</p>
                    <p><strong>Số tài khoản:</strong> 0123456789</p>
                    <p><strong>Chủ tài khoản:</strong> CONVOI CHARITY</p>
                </div>
                <div>
                    <p><strong>Số tiền:</strong> ${new Intl.NumberFormat('vi-VN').format(data.amount)}đ</p>
                    <p><strong>Nội dung CK:</strong> DONATE ${data.donation_id}</p>
                    <p><strong>Mã quyên góp:</strong> #${data.donation_id}</p>
                </div>
            </div>
        </div>
        <div style="
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            color: #ffc107;
        ">
            <h6 style="margin-bottom: 1rem;">
                <i class="fas fa-exclamation-triangle" style="margin-right: 0.5rem;"></i>
                Lưu ý quan trọng
            </h6>
            <ul style="margin: 0; padding-left: 1.5rem;">
                <li>Vui lòng chuyển khoản đúng số tiền và nội dung</li>
                <li>Sau khi chuyển khoản, gửi ảnh chụp màn hình về email: <strong>donate@convoi.org</strong></li>
                <li>Chúng tôi sẽ xác nhận trong vòng 24h</li>
            </ul>
        </div>
    `;
}

// Get cash donation instructions
function getCashInstructions(data) {
    return `
        <div style="
            background: rgba(111, 187, 107, 0.1);
            border: 1px solid rgba(111, 187, 107, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            color: white;
        ">
            <h6 style="color: #6fbb6b; margin-bottom: 1rem;">
                <i class="fas fa-map-marker-alt" style="margin-right: 0.5rem;"></i>
                Thông tin quyên góp trực tiếp
            </h6>
            <p><strong>Địa chỉ:</strong> 123 Đường ABC, Quận 1, TP.HCM</p>
            <p><strong>Thời gian:</strong> Thứ 2 - Thứ 6: 8:00 - 17:00</p>
            <p><strong>Liên hệ:</strong> (028) 1234 5678</p>
            <p><strong>Mã quyên góp:</strong> #${data.donation_id}</p>
        </div>
        <div style="
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            color: #ffc107;
        ">
            <h6 style="margin-bottom: 1rem;">
                <i class="fas fa-exclamation-triangle" style="margin-right: 0.5rem;"></i>
                Lưu ý
            </h6>
            <ul style="margin: 0; padding-left: 1.5rem;">
                <li>Vui lòng mang theo mã quyên góp khi đến</li>
                <li>Số tiền quyên góp: ${new Intl.NumberFormat('vi-VN').format(data.amount)}đ</li>
                <li>Chúng tôi sẽ cấp biên lai xác nhận</li>
            </ul>
        </div>
    `;
}

// Enhanced Toast Function
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `vintech-toast vintech-toast-${type}`;
    toast.innerHTML = `
        <div class="toast-icon ${type}">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
        </div>
        <div class="toast-content">
            <p class="toast-message">${message}</p>
        </div>
        <button class="toast-close">
            <i class="fas fa-times"></i>
        </button>
    `;

    let container = document.querySelector('.vintech-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'vintech-toast-container';
        document.body.appendChild(container);
    }

    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }, 5000);

    toast.querySelector('.toast-close').addEventListener('click', () => {
        toast.classList.add('removing');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    });
}

// Function to get URL parameters
function getUrlParameter(name) {
    name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
    var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
    var results = regex.exec(location.search);
    return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
}

// Function to auto-select event and amount from URL parameters
function autoSelectFromUrl() {
    console.log('🔍 autoSelectFromUrl called');
    console.log('🔍 Current URL:', window.location.href);
    console.log('🔍 URL search params:', window.location.search);

    const eventId = getUrlParameter('event_id');
    const amount = getUrlParameter('amount');

    console.log('🔍 Extracted eventId:', eventId);
    console.log('🔍 Extracted amount:', amount);

    // Auto-select event if provided
    if (eventId) {
        const eventSelect = document.getElementById('event_id');
        console.log('🔍 Event select element:', eventSelect);
        console.log('🔍 All select elements:', document.querySelectorAll('select'));
        console.log('🔍 All elements with id containing event:', document.querySelectorAll('[id*="event"]'));

        if (eventSelect) {
            console.log('🔍 Current options in select:', eventSelect.options.length);
            for (let i = 0; i < eventSelect.options.length; i++) {
                console.log(`Option ${i}: value="${eventSelect.options[i].value}", text="${eventSelect.options[i].text}"`);
            }
            console.log('🔍 Setting event select value to:', eventId);
            eventSelect.value = eventId;
            console.log('🔍 Event select value after setting:', eventSelect.value);
            // Trigger change event to update any dependent elements
            eventSelect.dispatchEvent(new Event('change'));
            console.log('✅ Event selected successfully');
        } else {
            console.log('❌ Event select element not found');
        }
    }

    // Auto-select amount if provided
    if (amount) {
        console.log('🔍 Processing amount:', amount);
        // First try to select from preset amounts
        const amountRadios = document.querySelectorAll('input[name="amount"]');
        console.log('🔍 Found amount radios:', amountRadios.length);
        let amountSelected = false;

        amountRadios.forEach((radio, index) => {
            console.log(`🔍 Radio ${index}: value="${radio.value}", amount="${amount}", equal=${radio.value == amount}`);
            // Use == instead of === to allow type coercion
            if (radio.value == amount) {
                radio.checked = true;
                amountSelected = true;
                // Trigger change event
                radio.dispatchEvent(new Event('change'));
                console.log('✅ Amount radio selected:', radio.value);

                // Also trigger visual update
                const label = document.querySelector(`label[for="${radio.id}"]`);
                if (label) {
                    // Remove selected class from all amount cards
                    document.querySelectorAll('.amount-card').forEach(card => {
                        card.classList.remove('selected');
                    });
                    // Add selected class to current card
                    label.classList.add('selected');
                    console.log('✅ Label visual updated');
                } else {
                    console.log('❌ Label not found for radio:', radio.id);
                }

                // Also trigger the amount display update
                updateAmountDisplay();
                updateSubmitButton();
            }
        });

        // If amount not found in presets, use custom amount
        if (!amountSelected) {
            console.log('🔍 Amount not found in presets, using custom amount');
            const customAmountInput = document.getElementById('custom_amount');
            console.log('🔍 Custom amount input:', customAmountInput);
            if (customAmountInput) {
                customAmountInput.value = amount;
                // Clear any selected preset amounts
                amountRadios.forEach(radio => {
                    radio.checked = false;
                });
                // Trigger input event
                customAmountInput.dispatchEvent(new Event('input'));
                console.log('✅ Custom amount set:', amount);
            } else {
                console.log('❌ Custom amount input not found');
            }
        }
    }

    // Show success message if parameters were provided
    if (eventId || amount) {
        console.log('✅ Showing success message and scrolling');
        showToast('Thông tin đã được tự động điền từ dự án bạn chọn!', 'success');

        // Scroll to form
        setTimeout(() => {
            scrollToDonateForm();
        }, 500);
    } else {
        console.log('ℹ️ No URL parameters found');
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM Content Loaded');
    updateSubmitButton();

    // Wait a bit more for all elements to be ready
    setTimeout(() => {
        console.log('🔄 Running autoSelectFromUrl');
        autoSelectFromUrl();
    }, 500);
});
</script>

<?php include '../includes/footer.php'; ?>
