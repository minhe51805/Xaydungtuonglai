<?php
session_start();
require_once '../includes/config.php';

// VNPay callback processing
try {
    $vnp_HashSecret = VNPAY_HASH_SECRET;
    
    $inputData = array();
    foreach ($_GET as $key => $value) {
        if (substr($key, 0, 4) == "vnp_") {
            $inputData[$key] = $value;
        }
    }
    
    $vnp_SecureHash = $inputData['vnp_SecureHash'];
    unset($inputData['vnp_SecureHash']);
    ksort($inputData);
    
    $hashData = "";
    $i = 0;
    foreach ($inputData as $key => $value) {
        if ($i == 1) {
            $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
        } else {
            $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
            $i = 1;
        }
    }
    
    $secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);
    
    $vnp_TxnRef = $_GET['vnp_TxnRef'];
    $vnp_Amount = $_GET['vnp_Amount'] / 100; // Convert back from cents
    $vnp_ResponseCode = $_GET['vnp_ResponseCode'];
    $vnp_TransactionNo = $_GET['vnp_TransactionNo'] ?? '';
    $vnp_BankCode = $_GET['vnp_BankCode'] ?? '';
    $vnp_PayDate = $_GET['vnp_PayDate'] ?? '';
    
    // Find donation by VNPay transaction reference
    $stmt = $pdo->prepare("SELECT * FROM donations WHERE vnpay_txn_ref = ?");
    $stmt->execute([$vnp_TxnRef]);
    $donation = $stmt->fetch();
    
    if (!$donation) {
        $_SESSION['error_message'] = "Không tìm thấy thông tin quyên góp.";
        header('Location: donate.php');
        exit();
    }
    
    // Verify signature
    if ($secureHash == $vnp_SecureHash) {
        if ($vnp_ResponseCode == "00") {
            // Payment successful
            $stmt = $pdo->prepare("
                UPDATE donations
                SET status = 'completed',
                    vnpay_transaction_no = ?,
                    vnpay_bank_code = ?,
                    vnpay_pay_date = ?,
                    completed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $vnp_TransactionNo,
                $vnp_BankCode,
                $vnp_PayDate,
                $donation['id']
            ]);

            // Get event information if donation is for an event
            $event = null;
            if ($donation['event_id']) {
                $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
                $stmt->execute([$donation['event_id']]);
                $event = $stmt->fetch();
            }

            // Send thank you email to user
            try {
                error_log("🔄 VNPAY CALLBACK: Starting to send user email...");
                require_once '../includes/mailer.php';
                $emailSent = sendDonationThankYouEmail(
                    $donation['email'],
                    $donation['donor_name'],
                    $donation,
                    $event
                );

                if ($emailSent) {
                    error_log("✅ VNPAY CALLBACK: Thank you email sent successfully to user: " . $donation['email']);
                } else {
                    error_log("❌ VNPAY CALLBACK: Failed to send thank you email to user: " . $donation['email']);
                }
            } catch (Exception $e) {
                error_log("❌ VNPAY CALLBACK: Error sending thank you email to user: " . $e->getMessage());
            }

            // Send notification email to admin
            try {
                error_log("🔄 VNPAY CALLBACK: Starting to send admin email...");
                $adminEmailSent = sendDonationNotificationToAdmin($donation, $event);

                if ($adminEmailSent) {
                    error_log("✅ VNPAY CALLBACK: Admin notification email sent successfully");
                } else {
                    error_log("❌ VNPAY CALLBACK: Failed to send admin notification email");
                }
            } catch (Exception $e) {
                error_log("❌ VNPAY CALLBACK: Error sending admin notification email: " . $e->getMessage());
            }

            $_SESSION['success_message'] = "Cảm ơn bạn đã quyên góp! Giao dịch đã được xử lý thành công.";
            
        } else {
            // Payment failed
            $stmt = $pdo->prepare("UPDATE donations SET status = 'failed' WHERE id = ?");
            $stmt->execute([$donation['id']]);
            
            $_SESSION['error_message'] = "Giao dịch không thành công. Vui lòng thử lại.";
        }
    } else {
        // Invalid signature
        $stmt = $pdo->prepare("UPDATE donations SET status = 'failed' WHERE id = ?");
        $stmt->execute([$donation['id']]);
        
        $_SESSION['error_message'] = "Giao dịch không hợp lệ.";
    }
    
} catch (Exception $e) {
    error_log("VNPay callback error: " . $e->getMessage());
    $_SESSION['error_message'] = "Có lỗi xảy ra trong quá trình xử lý.";
}

// Redirect back to donation page
header('Location: donate.php');
exit();
?>
