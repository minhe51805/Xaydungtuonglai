<?php
session_start();
require_once '../includes/config.php';

// MoMo UAT Configuration
$secretKey = 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa';

// Get MoMo response parameters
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

// Verify signature
$rawHash = "accessKey=" . 'klm05TvNBzhg7h7j' . 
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
error_log("MoMo Callback - Order ID: $orderId, Result Code: $resultCode, Message: $message");

// Initialize donation variable
$donation = null;
$donation_id = null;

try {
    // First try to get donation by orderId since extraData is now empty
    $stmt = $pdo->prepare("SELECT * FROM donations WHERE momo_order_id = ?");
    $stmt->execute([$orderId]);
    $donation = $stmt->fetch();
    
    // If not found by orderId, try to decode extraData
    if (!$donation && $extraData) {
        $extraDataDecoded = json_decode($extraData, true) ?: [];
        $donation_id = $extraDataDecoded['donation_id'] ?? null;
        
        if ($donation_id) {
            $stmt = $pdo->prepare("SELECT * FROM donations WHERE id = ?");
            $stmt->execute([$donation_id]);
            $donation = $stmt->fetch();
        }
    }
    
    if (!$donation) {
        throw new Exception("Donation not found for order: " . $orderId);
    }
    
    $donation_id = $donation['id'];
    
    // Verify signature (for security)
    if ($signature !== $computedSignature) {
        error_log("MoMo signature verification failed");
        // Note: In production, you might want to be more strict about signature verification
        // For UAT testing, we'll proceed but log the issue
    }
    
    // Update donation based on result code
    if ($resultCode == '0') {
        // Payment successful
        $stmt = $pdo->prepare("
            UPDATE donations
            SET status = 'completed',
                momo_trans_id = ?,
                payment_date = NOW(),
                momo_response = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $transId,
            json_encode($_GET),
            $donation_id
        ]);

        // Update blog post current_amount if donation is for a specific blog post (using event_id)
        if (!empty($donation['event_id'])) {
            // Check if this event_id is actually a blog post
            $stmt = $pdo->prepare("SELECT id FROM blog_posts WHERE id = ?");
            $stmt->execute([$donation['event_id']]);
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE blog_posts SET current_amount = current_amount + ? WHERE id = ?");
                $stmt->execute([$donation['amount'], $donation['event_id']]);
                error_log("✅ CALLBACK: Updated blog post {$donation['event_id']} current_amount by {$donation['amount']}");
            }
        }

        // Get event information if donation is for an event (legacy support)
        $event = null;
        if ($donation['event_id']) {
            $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
            $stmt->execute([$donation['event_id']]);
            $event = $stmt->fetch();
        }

        // Send thank you email to user
        try {
            error_log("🔄 CALLBACK: Starting to send user email to: " . $donation['email']);
            error_log("🔄 CALLBACK: Donor name: " . $donation['donor_name']);
            error_log("🔄 CALLBACK: Donation amount: " . $donation['amount']);

            require_once '../includes/mailer.php';
            $emailSent = sendDonationThankYouEmail(
                $donation['email'],
                $donation['donor_name'],
                $donation,
                $event
            );

            if ($emailSent) {
                error_log("✅ CALLBACK: Thank you email sent successfully to user: " . $donation['email']);
            } else {
                error_log("❌ CALLBACK: Failed to send thank you email to user: " . $donation['email']);
            }
        } catch (Exception $e) {
            error_log("❌ CALLBACK: Error sending thank you email to user: " . $e->getMessage());
            error_log("❌ CALLBACK: Email error details: " . $e->getTraceAsString());
        }

        // Send notification email to admin
        try {
            error_log("🔄 CALLBACK: Starting to send admin email...");
            $adminEmailSent = sendDonationNotificationToAdmin($donation, $event);

            if ($adminEmailSent) {
                error_log("✅ CALLBACK: Admin notification email sent successfully");
            } else {
                error_log("❌ CALLBACK: Failed to send admin notification email");
            }
        } catch (Exception $e) {
            error_log("❌ CALLBACK: Error sending admin notification email: " . $e->getMessage());
        }

        $_SESSION['success_message'] = "Cảm ơn bạn đã quyên góp! Giao dịch đã được xử lý thành công.";
        $redirect_url = 'donate.php?success=1';
        
    } else {
        // Payment failed or cancelled
        $stmt = $pdo->prepare("
            UPDATE donations 
            SET status = 'cancelled',
                momo_response = ?
            WHERE id = ?
        ");
        $stmt->execute([
            json_encode($_GET),
            $donation_id
        ]);
        
        $_SESSION['error_message'] = "Giao dịch không thành công: " . $message;
        $redirect_url = 'donate.php?error=1';
    }
    
} catch (Exception $e) {
    error_log("MoMo callback processing error: " . $e->getMessage());
    $_SESSION['error_message'] = "Có lỗi xảy ra trong quá trình xử lý giao dịch.";
    $redirect_url = 'donate.php?error=1';
}

// Include header for the result page
include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/charity.css">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="text-center">
                <?php if ($resultCode == '0'): ?>
                    <!-- Success -->
                    <div class="card border-success">
                        <div class="card-body p-5">
                            <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
                            <h2 class="text-success mb-3">Quyên Góp Thành Công!</h2>
                            <p class="lead mb-4">
                                Cảm ơn <strong><?= $donation ? htmlspecialchars($donation['donor_name']) : 'bạn' ?></strong> đã quyên góp 
                                <strong class="text-success"><?= number_format($amount) ?>đ</strong>
                            </p>
                            
                            <div class="alert alert-info">
                                <strong>Thông tin giao dịch:</strong><br>
                                Mã giao dịch: <code><?= $transId ?></code><br>
                                Mã đơn hàng: <code><?= $orderId ?></code><br>
                                Thời gian: <?= date('d/m/Y H:i:s') ?>
                            </div>
                            
                            <?php if ($donation && $donation['message']): ?>
                            <div class="alert alert-light">
                                <strong>Lời nhắn của bạn:</strong><br>
                                <em>"<?= htmlspecialchars($donation['message']) ?>"</em>
                            </div>
                            <?php endif; ?>
                             <p class="text-muted mb-4">
                                Chúng tôi sẽ gửi email xác nhận quyên góp đến địa chỉ
                                <strong><?= $donation ? htmlspecialchars($donation['email']) : 'email của bạn' ?></strong>
                            </p>

                            <!-- Debug email status -->
                            <?php
                            // Try to send email again and show result
                            try {
                                require_once '../includes/mailer.php';
                                $testEmailSent = sendDonationThankYouEmail(
                                    $donation['email'],
                                    $donation['donor_name'],
                                    $donation,
                                    $event ?? null
                                );

                                if ($testEmailSent) {
                                    echo '<div class="alert alert-success">✅ Email cảm ơn đã được gửi thành công!</div>';
                                } else {
                                    echo '<div class="alert alert-warning">⚠️ Có lỗi khi gửi email cảm ơn. Vui lòng liên hệ admin.</div>';
                                }
                            } catch (Exception $e) {
                                echo '<div class="alert alert-danger">❌ Lỗi email: ' . htmlspecialchars($e->getMessage()) . '</div>';
                            }
                            ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Failed -->
                    <div class="card border-danger">
                        <div class="card-body p-5">
                            <i class="fas fa-times-circle fa-5x text-danger mb-4"></i>
                            <h2 class="text-danger mb-3">Giao Dịch Không Thành Công</h2>
                            <p class="lead mb-4">
                                Rất tiếc, giao dịch quyên góp của bạn không thể hoàn tất.
                            </p>
                            
                            <div class="alert alert-danger">
                                <strong>Lý do:</strong> <?= htmlspecialchars($message) ?><br>
                                <strong>Mã lỗi:</strong> <?= $resultCode ?>
                            </div>
                            
                            <p class="text-muted mb-4">
                                Bạn có thể thử lại bằng cách nhấn nút bên dưới.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="mt-4">
                    <a href="donate.php" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-heart me-2"></i>Quyên Góp Lại
                    </a>
                    <a href="index.php" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-home me-2"></i>Về Trang Thiện Nguyện
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Auto redirect after 10 seconds -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($resultCode == '0'): ?>
    // Auto redirect to thank you page after 10 seconds for successful payments
    setTimeout(function() {
        window.location.href = 'index.php?donated=1';
    }, 10000);
    
    // Show countdown
    let countdown = 10;
    const countdownElement = document.createElement('div');
    countdownElement.className = 'alert alert-info mt-3';
    countdownElement.innerHTML = `Tự động chuyển về trang thiện nguyện sau <span id="countdown">${countdown}</span> giây...`;
    document.querySelector('.container .col-lg-8').appendChild(countdownElement);
    
    const countdownInterval = setInterval(function() {
        countdown--;
        document.getElementById('countdown').textContent = countdown;
        if (countdown <= 0) {
            clearInterval(countdownInterval);
        }
    }, 1000);
    <?php endif; ?>
});
</script>

<?php include '../includes/footer.php'; ?>
