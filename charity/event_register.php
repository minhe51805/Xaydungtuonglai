<?php
require_once '../includes/helpers.php';
require_once '../includes/mailer.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

// Lấy ID sự kiện
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$event_id) {
    header('Location: index.php');
    exit();
}

// Lấy thông tin sự kiện
try {
    $stmt = $pdo->prepare("
        SELECT e.*, 
               COUNT(er.id) as registration_count,
               COALESCE(SUM(d.amount), 0) as current_amount,
               COALESCE(e.goal_amount, 0) as target_amount,
               COUNT(DISTINCT d.id) as supporters_count,
               CASE 
                   WHEN e.goal_amount > 0 THEN ROUND((COALESCE(SUM(d.amount), 0) / e.goal_amount) * 100, 1)
                   ELSE 0 
               END as progress_percentage
        FROM events e
        LEFT JOIN event_registrations er ON e.id = er.event_id
        LEFT JOIN donations d ON e.id = d.event_id AND d.status IN ('completed', 'confirmed')
        WHERE e.id = ? AND e.status = 'active'
        GROUP BY e.id
    ");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch();

    if (!$event) {
        header('Location: index.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: index.php');
    exit();
}

// Lấy thông tin user
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $user = null;
}

// Kiểm tra đã đăng ký chưa
$already_registered = false;
try {
    // Check if user_id column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM event_registrations LIKE 'user_id'");
    $has_user_id = $stmt->fetch() ? true : false;

    if ($has_user_id) {
        $stmt = $pdo->prepare("SELECT id FROM event_registrations WHERE event_id = ? AND user_id = ?");
        $stmt->execute([$event_id, $_SESSION['user_id']]);
    } else {
        // Fallback: check by email
        $stmt = $pdo->prepare("SELECT id FROM event_registrations WHERE event_id = ? AND email = ?");
        $stmt->execute([$event_id, $user['email']]);
    }
    $already_registered = $stmt->fetch() ? true : false;
} catch (PDOException $e) {
    // Ignore error
}

// Xử lý form đăng ký
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already_registered) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $emergency_contact = trim($_POST['emergency_contact'] ?? '');
    $emergency_phone = trim($_POST['emergency_phone'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $quantity = (int)($_POST['quantity'] ?? 1);

    // Validation
    if (empty($full_name) || empty($email) || empty($phone)) {
        $error_message = 'Vui lòng điền đầy đủ thông tin bắt buộc.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Email không hợp lệ.';
    } elseif ($quantity < 1 || $quantity > 10) {
        $error_message = 'Số lượng người tham gia phải từ 1 đến 10.';
    } else {
        try {
            // Validate required data
            if (empty($event_id) || empty($_SESSION['user_id'])) {
                throw new Exception("Missing required data: event_id or user_id");
            }

            // Check if columns exist, if not use old structure
            $stmt = $pdo->query("SHOW COLUMNS FROM event_registrations LIKE 'full_name'");
            $has_new_structure = $stmt->fetch() ? true : false;

            if ($has_new_structure) {
                // Use new structure with all fields
                $stmt = $pdo->prepare("
                    INSERT INTO event_registrations
                    (event_id, user_id, full_name, email, phone, address, emergency_contact, emergency_phone, notes, quantity, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'registered')
                ");

                $result = $stmt->execute([
                    $event_id,
                    $_SESSION['user_id'],
                    $full_name,
                    $email,
                    $phone,
                    $address,
                    $emergency_contact,
                    $emergency_phone,
                    $notes,
                    $quantity
                ]);

                if (!$result) {
                    throw new Exception("Failed to insert registration with new structure");
                }
            } else {
                // Fallback to old structure
                $stmt = $pdo->prepare("
                    INSERT INTO event_registrations
                    (event_id, name, email, phone, quantity, message, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')
                ");

                $result = $stmt->execute([
                    $event_id, $full_name, $email, $phone, $quantity, $notes
                ]);

                if (!$result) {
                    throw new Exception("Failed to insert registration with old structure");
                }
            }

            // Gửi email thông báo đăng ký thành công cho user
            $user_email_sent = false;
            $admin_email_sent = false;

            try {
                $user_email_sent = sendEventRegistrationEmail($email, $full_name, $event, $quantity, $notes);
            } catch (Exception $e) {
                error_log("User email error: " . $e->getMessage());
            }

            try {
                $admin_email_sent = sendEventRegistrationAdminNotification($email, $full_name, $event, $quantity, $notes, $phone, $address);
            } catch (Exception $e) {
                error_log("Admin email error: " . $e->getMessage());
            }

            if ($user_email_sent) {
                $success_message = 'Đăng ký tham gia sự kiện thành công! Chúng tôi đã gửi email xác nhận đến địa chỉ của bạn.';
            } else {
                $success_message = 'Đăng ký tham gia sự kiện thành công! Chúng tôi sẽ liên hệ với bạn sớm nhất.';
            }

            // Log email status for debugging
            if (!$user_email_sent) {
                error_log("Failed to send user registration email to: " . $email);
            }
            if (!$admin_email_sent) {
                error_log("Failed to send admin notification email for registration: " . $email);
            }

            $already_registered = true;

        } catch (PDOException $e) {
            error_log("Event registration error: " . $e->getMessage());
            error_log("Event ID: " . $event_id . ", User ID: " . $_SESSION['user_id']);
            $error_message = 'Có lỗi xảy ra khi đăng ký. Vui lòng thử lại. (Error: ' . $e->getMessage() . ')';
        } catch (Exception $e) {
            error_log("General error in event registration: " . $e->getMessage());
            $error_message = 'Có lỗi xảy ra khi đăng ký. Vui lòng thử lại.';
        }
    }
}

$page_title = "Đăng ký sự kiện: " . htmlspecialchars($event['title']);
$extra_css = ['charity-modern.css'];
include '../includes/header.php';
?>

<!-- Event Registration Page -->
<div class="event-register-page">
    <div class="container">
        <!-- Breadcrumb -->
        <nav class="breadcrumb-nav" data-animate="fadeInUp">
            <a href="index.php">Trang chủ</a>
            <span>/</span>
            <a href="index.php">Sự kiện thiện nguyện</a>
            <span>/</span>
            <span>Đăng ký tham gia</span>
        </nav>

        <div class="register-content">
            <!-- Event Info Section -->
            <div class="event-info-section" data-animate="fadeInUp">
                <div class="event-header">
                    <div class="event-image">
                        <img src="<?= $event['image'] ?? 'https://images.unsplash.com/photo-1559027615-cd4628902d4a?w=800&h=400&fit=crop&crop=center' ?>" 
                             alt="<?= htmlspecialchars($event['title']) ?>">
                        <div class="event-status">
                            <span class="status-badge active">Đang mở đăng ký</span>
                        </div>
                    </div>
                    
                    <div class="event-details">
                        <h1 class="event-title"><?= htmlspecialchars($event['title']) ?></h1>
                        <p class="event-description"><?= htmlspecialchars($event['description']) ?></p>
                        
                        <div class="event-meta-grid">
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <div>
                                    <strong>Thời gian</strong>
                                    <span><?= date('d/m/Y H:i', strtotime($event['event_date'])) ?></span>
                                </div>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <div>
                                    <strong>Địa điểm</strong>
                                    <span><?= htmlspecialchars($event['location'] ?? 'Sẽ thông báo sau') ?></span>
                                </div>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-users"></i>
                                <div>
                                    <strong>Đã đăng ký</strong>
                                    <span><?= number_format($event['registration_count']) ?> người</span>
                                </div>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-heart"></i>
                                <div>
                                    <strong>Ủng hộ</strong>
                                    <span><?= number_format($event['supporters_count']) ?> người</span>
                                </div>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <?php if ($event['target_amount'] > 0): ?>
                        <div class="funding-progress">
                            <div class="progress-header">
                                <span>Tiến độ quyên góp</span>
                                <span class="progress-percent"><?= number_format($event['progress_percentage'], 1) ?>%</span>
                            </div>
                            <div class="progress-bar-new">
                                <div class="progress-fill-new" style="width: <?= $event['progress_percentage'] ?>%"></div>
                            </div>
                            <div class="progress-amounts">
                                <span class="current-amount"><?= number_format($event['current_amount']) ?> đ</span>
                                <span class="target-amount">/ <?= number_format($event['target_amount']) ?> đ</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Registration Form Section -->
            <div class="registration-section" data-animate="fadeInUp">
                <?php if ($already_registered): ?>
                    <div class="registration-success">
                        <div class="success-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3>Đăng ký thành công!</h3>
                        <p><?= $success_message ?: 'Bạn đã đăng ký tham gia sự kiện này rồi.' ?></p>
                        <div class="success-actions">
                            <a href="index.php" class="btn-primary-event">Về trang chủ</a>
                            <a href="donate.php?event_id=<?= $event_id ?>" class="btn-secondary-event">Ủng hộ thêm</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="registration-form-container">
                        <h2 class="form-title">Đăng ký tham gia sự kiện</h2>
                        <p class="form-subtitle">Vui lòng điền đầy đủ thông tin để đăng ký tham gia sự kiện</p>

                        <?php if ($error_message): ?>
                            <div class="alert alert-error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?= htmlspecialchars($error_message) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="registration-form">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="full_name">Họ và tên <span class="required">*</span></label>
                                    <input type="text" id="full_name" name="full_name" 
                                           value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="email">Email <span class="required">*</span></label>
                                    <input type="email" id="email" name="email" 
                                           value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="phone">Số điện thoại <span class="required">*</span></label>
                                    <input type="tel" id="phone" name="phone" 
                                           value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="quantity">Số người tham gia</label>
                                    <select id="quantity" name="quantity">
                                        <?php for ($i = 1; $i <= 10; $i++): ?>
                                            <option value="<?= $i ?>" <?= $i === 1 ? 'selected' : '' ?>><?= $i ?> người</option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address">Địa chỉ</label>
                                <input type="text" id="address" name="address" 
                                       value="<?= htmlspecialchars($user['address'] ?? '') ?>">
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="emergency_contact">Người liên hệ khẩn cấp</label>
                                    <input type="text" id="emergency_contact" name="emergency_contact">
                                </div>

                                <div class="form-group">
                                    <label for="emergency_phone">SĐT liên hệ khẩn cấp</label>
                                    <input type="tel" id="emergency_phone" name="emergency_phone">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="notes">Ghi chú</label>
                                <textarea id="notes" name="notes" rows="4" 
                                          placeholder="Chia sẻ thêm về động lực tham gia hoặc yêu cầu đặc biệt..."></textarea>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn-submit" id="submitBtn">
                                    <i class="fas fa-paper-plane"></i>
                                    <span class="btn-text">Đăng ký tham gia</span>
                                </button>
                                <a href="index.php" class="btn-cancel">Hủy bỏ</a>
                            </div>

                            <div class="form-info">
                                <p><i class="fas fa-info-circle"></i> Sau khi đăng ký, bạn sẽ nhận được email xác nhận chi tiết.</p>
                                <p><i class="fas fa-shield-alt"></i> Thông tin của bạn được bảo mật tuyệt đối.</p>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animation on scroll
    const animationObserver = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate');
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('[data-animate]').forEach(el => {
        animationObserver.observe(el);
    });

    // Form submission with loading state
    const form = document.querySelector('.registration-form');
    const submitBtn = document.querySelector('#submitBtn');
    const btnText = submitBtn?.querySelector('.btn-text');

    if (form && submitBtn) {
        form.addEventListener('submit', function(e) {
            // Validate form before submission
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#dc3545';
                } else {
                    field.style.borderColor = '';
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Vui lòng điền đầy đủ thông tin bắt buộc!');
                return;
            }

            // Show loading state
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.7';
            submitBtn.style.cursor = 'not-allowed';

            if (btnText) {
                btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang gửi email...';
            }

            // Add progress animation
            const progressBar = document.createElement('div');
            progressBar.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 0%;
                height: 3px;
                background: linear-gradient(90deg, #2d5a27, #6fbb6b);
                z-index: 9999;
                transition: width 0.3s ease;
            `;
            document.body.appendChild(progressBar);

            // Animate progress bar
            let progress = 0;
            const progressInterval = setInterval(() => {
                progress += Math.random() * 15;
                if (progress > 90) progress = 90;
                progressBar.style.width = progress + '%';
            }, 200);

            // Cleanup on timeout
            setTimeout(() => {
                clearInterval(progressInterval);
                progressBar.style.width = '100%';
                setTimeout(() => {
                    if (progressBar.parentNode) {
                        progressBar.parentNode.removeChild(progressBar);
                    }
                }, 500);

                if (submitBtn.disabled) {
                    submitBtn.disabled = false;
                    submitBtn.style.opacity = '';
                    submitBtn.style.cursor = '';
                    if (btnText) {
                        btnText.innerHTML = '<i class="fas fa-paper-plane"></i> Đăng ký tham gia';
                    }
                }
            }, 15000); // 15 seconds timeout
        });

        // Real-time validation
        const emailField = form.querySelector('input[type="email"]');
        const phoneField = form.querySelector('input[type="tel"]');

        if (emailField) {
            emailField.addEventListener('blur', function() {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (this.value && !emailRegex.test(this.value)) {
                    this.style.borderColor = '#dc3545';
                    this.title = 'Email không hợp lệ';
                } else {
                    this.style.borderColor = '#28a745';
                    this.title = '';
                }
            });
        }

        if (phoneField) {
            phoneField.addEventListener('blur', function() {
                const phoneRegex = /^[0-9+\-\s()]{10,15}$/;
                if (this.value && !phoneRegex.test(this.value)) {
                    this.style.borderColor = '#dc3545';
                    this.title = 'Số điện thoại không hợp lệ';
                } else {
                    this.style.borderColor = '#28a745';
                    this.title = '';
                }
            });
        }
    }
});
</script>

<style>
.form-info {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #2d5a27;
}

.form-info p {
    margin: 8px 0;
    font-size: 14px;
    color: #666;
}

.form-info i {
    color: #2d5a27;
    margin-right: 8px;
}

.btn-submit {
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}

.btn-submit:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(45, 90, 39, 0.3);
}

.btn-submit:disabled {
    cursor: not-allowed !important;
    opacity: 0.7 !important;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #2d5a27;
    box-shadow: 0 0 0 0.2rem rgba(45, 90, 39, 0.25);
    outline: none;
}

.form-group input.valid {
    border-color: #28a745;
}

.form-group input.invalid {
    border-color: #dc3545;
}

/* Success animation */
.registration-success {
    animation: successBounce 0.6s ease-out;
}

@keyframes successBounce {
    0% { transform: scale(0.3); opacity: 0; }
    50% { transform: scale(1.05); }
    70% { transform: scale(0.9); }
    100% { transform: scale(1); opacity: 1; }
}

.success-icon {
    animation: successPulse 2s ease-in-out infinite;
}

@keyframes successPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

/* Loading animation for form */
.form-loading {
    position: relative;
}

.form-loading::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10;
}
</style>

<?php include '../includes/footer.php'; ?>
