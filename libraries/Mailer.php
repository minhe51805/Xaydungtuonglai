<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    private $config;
    
    public function __construct() {
        $this->config = require __DIR__ . '/../config/mail.php';
    }
    
    /**
     * Gửi email sử dụng PHPMailer hoặc native mail function
     * 
     * @param string $to Email người nhận
     * @param string $subject Tiêu đề email
     * @param string $body Nội dung email (HTML)
     * @param array $attachments Danh sách file đính kèm (không hỗ trợ trong phiên bản này)
     * @return bool
     */
    public function send($to, $subject, $body, $attachments = []) {
        try {
            // Kiểm tra tham số
            if (empty($to) || empty($subject) || empty($body)) {
                error_log("Missing required email parameters");
                return false;
            }

            // Validate email người nhận
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                error_log("Invalid recipient email: " . $to);
                return false;
            }
            
            // Ghi log ý định gửi mail
            error_log("Attempting to send email to: " . $to . " with subject: " . $subject);
            
            // Thử sử dụng PHPMailer nếu có sẵn
            if ($this->isPhpMailerAvailable()) {
                return $this->sendWithPhpMailer($to, $subject, $body, $attachments);
            } else {
                // Fallback về native mail function
                return $this->sendWithNativeMail($to, $subject, $body);
            }
            
        } catch (\Exception $e) {
            error_log("Mail Send Error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return false;
        }
    }
    
    /**
     * Kiểm tra xem PHPMailer có sẵn không
     */
    private function isPhpMailerAvailable() {
        return file_exists(__DIR__ . '/PHPMailer/src/PHPMailer.php');
    }
    
    /**
     * Gửi email bằng PHPMailer
     */
    private function sendWithPhpMailer($to, $subject, $body, $attachments = []) {
        // Nạp thư viện PHPMailer
        require_once __DIR__ . '/PHPMailer/src/Exception.php';
        require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . '/PHPMailer/src/SMTP.php';
        
        $mail = new PHPMailer(true);
        
        try {
            // Cấu hình server
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->SMTPSecure = $this->config['encryption'];
            $mail->Port = $this->config['port'];
            $mail->CharSet = 'UTF-8';
            
            // Người gửi và người nhận
            $mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $mail->addAddress($to);
            
            // Nội dung
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            
            // Thêm các file đính kèm (nếu có)
            if (!empty($attachments)) {
                foreach ($attachments as $attachment) {
                    if (file_exists($attachment)) {
                        $mail->addAttachment($attachment);
                    }
                }
            }
            
            // Gửi email
            $result = $mail->send();
            error_log("PHPMailer result: " . ($result ? "Success" : "Failed"));
            return $result;
            
        } catch (\Exception $e) {
            error_log("PHPMailer Error: " . $mail->ErrorInfo);
            error_log("Exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Gửi email bằng hàm mail() gốc
     */
    private function sendWithNativeMail($to, $subject, $body) {
        try {
            // Headers
            $headers = array();
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = 'Content-type: text/html; charset=UTF-8';
            $headers[] = 'From: ' . $this->config['from_email'];
            $headers[] = 'Reply-To: ' . $this->config['from_email'];
            $headers[] = 'X-Mailer: PHP/' . phpversion();
            
            // Gửi email
            $result = mail($to, $subject, $body, implode("\r\n", $headers));
            
            // Ghi log kết quả
            if ($result) {
                error_log("Native mail() function: Email sent successfully to: " . $to);
            } else {
                error_log("Native mail() function: Failed to send email to: " . $to);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            error_log("Native mail() Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Tạo template email thông báo liên hệ mới
     * 
     * @param array $data Thông tin liên hệ
     * @return string
     */
    public function getNewContactTemplate($data) {
        // Kiểm tra dữ liệu đầu vào
        if (!is_array($data)) {
            error_log("Invalid contact data format");
            return '';
        }

        ob_start();
        ?>
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <h2 style="color: #333;">Thông báo liên hệ mới</h2>
            <p>Có một liên hệ mới từ website:</p>
            
            <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <tr>
                    <td style="padding: 8px; border: 1px solid #ddd;"><strong>Họ tên:</strong></td>
                    <td style="padding: 8px; border: 1px solid #ddd;"><?php echo htmlspecialchars($data['name'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px; border: 1px solid #ddd;"><strong>Email:</strong></td>
                    <td style="padding: 8px; border: 1px solid #ddd;"><?php echo htmlspecialchars($data['email'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px; border: 1px solid #ddd;"><strong>Số điện thoại:</strong></td>
                    <td style="padding: 8px; border: 1px solid #ddd;"><?php echo htmlspecialchars($data['phone'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px; border: 1px solid #ddd;"><strong>Chủ đề:</strong></td>
                    <td style="padding: 8px; border: 1px solid #ddd;"><?php echo htmlspecialchars($data['subject'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px; border: 1px solid #ddd;"><strong>Nội dung:</strong></td>
                    <td style="padding: 8px; border: 1px solid #ddd;"><?php echo nl2br(htmlspecialchars($data['message'] ?? '')); ?></td>
                </tr>
            </table>
            
            <p>
                <a href="<?php echo isset($_SERVER['HTTP_HOST']) ? 'http://' . $_SERVER['HTTP_HOST'] . '/admin/contacts.php' : '#'; ?>" 
                   style="display: inline-block; padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px;">
                    Xem chi tiết
                </a>
            </p>
        </div>
        <?php
        return ob_get_clean();
    }

    public function getStatusUpdateTemplate($contact, $status) {
        $statusText = '';
        switch($status) {
            case 'new':
                $statusText = 'Chưa xử lý';
                break;
            case 'in_progress':
                $statusText = 'Đang xử lý';
                break;
            case 'completed':
                $statusText = 'Đã hoàn thành';
                break;
            case 'spam':
                $statusText = 'Spam';
                break;
        }

        return '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <h2 style="color: #333;">Cập nhật trạng thái yêu cầu liên hệ</h2>
            <p>Xin chào ' . htmlspecialchars($contact['name']) . ',</p>
            <p>Yêu cầu liên hệ của bạn đã được cập nhật trạng thái.</p>
            
            <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0;">
                <p><strong>Thông tin chi tiết:</strong></p>
                <ul style="list-style: none; padding-left: 0;">
                    <li><strong>Chủ đề:</strong> ' . htmlspecialchars($contact['subject']) . '</li>
                    <li><strong>Trạng thái mới:</strong> ' . $statusText . '</li>
                    <li><strong>Thời gian cập nhật:</strong> ' . date('d/m/Y H:i') . '</li>
                </ul>
            </div>
            
            <p>Nếu bạn có bất kỳ câu hỏi nào, vui lòng liên hệ với chúng tôi.</p>
            <p>Trân trọng,<br>EMC Team</p>
        </div>';
    }
}
?> 