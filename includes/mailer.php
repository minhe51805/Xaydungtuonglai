<?php
/**
 * VinTech Mailer Class
 * Tích hợp PHPMailer cho hệ thống authentication
 */

// Include PHPMailer files in correct order
require_once __DIR__ . '/../libraries/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../libraries/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../libraries/PHPMailer/src/SMTP.php';

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class VinTechMailer {
    private $config;
    private $mail;

    public function __construct() {
        // Use config from includes/config.php constants
        $this->config = [
            'host' => SMTP_HOST,
            'port' => SMTP_PORT,
            'username' => SMTP_USERNAME,
            'password' => SMTP_PASSWORD,
            'encryption' => 'tls',
            'from_email' => SMTP_FROM_EMAIL,
            'from_name' => SMTP_FROM_NAME,
            'charset' => 'UTF-8',
            'timeout' => 30,
            'debug' => 0,
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ];
        $this->initializeMailer();
    }

    private function initializeMailer() {
        $this->mail = new PHPMailer(true);

        try {
            // Server settings
            $this->mail->isSMTP();
            $this->mail->Host = $this->config['host'];
            $this->mail->SMTPAuth = true;
            $this->mail->Username = $this->config['username'];
            $this->mail->Password = $this->config['password'];
            $this->mail->SMTPSecure = $this->config['encryption'];
            $this->mail->Port = $this->config['port'];
            $this->mail->CharSet = $this->config['charset'];

            // Debug settings
            if ($this->config['debug'] > 0) {
                $this->mail->SMTPDebug = $this->config['debug'];
                $this->mail->Debugoutput = 'error_log';
            }

            // SSL settings
            $this->mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => $this->config['verify_peer'],
                    'verify_peer_name' => $this->config['verify_peer_name'],
                    'allow_self_signed' => $this->config['allow_self_signed']
                )
            );

        } catch (\Exception $e) {
            error_log("PHPMailer initialization error: " . $e->getMessage());
        }
    }

    /**
     * Send email
     */
    public function send($to, $subject, $body, $altBody = '') {
        try {
            // Reset recipients
            $this->mail->clearAddresses();
            $this->mail->clearAttachments();

            // Recipients
            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($to);

            // Content
            $this->mail->isHTML(true);
            $this->mail->Subject = $subject;
            $this->mail->Body = $body;
            $this->mail->AltBody = $altBody ?: strip_tags($body);

            $result = $this->mail->send();

            if ($result) {
                error_log("Email sent successfully to: " . $to);
            } else {
                error_log("Failed to send email to: " . $to);
            }

            return $result;

        } catch (\Exception $e) {
            error_log("Email sending error: " . $e->getMessage());
            if (isset($this->mail->ErrorInfo)) {
                error_log("SMTP ErrorInfo: " . $this->mail->ErrorInfo);
            }
            return false;
        }
    }

    /**
     * Send verification email
     */
    public function sendVerificationEmail($email, $name, $token) {
        $verifyUrl = BASE_URL . "/auth/verify.php?token=" . $token;
        $subject = "Xác thực tài khoản XAYDUNGTUONGLAI VinTech";

        $body = $this->getVerificationEmailTemplate($name, $verifyUrl);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send password reset email
     */
    public function sendPasswordResetEmail($email, $name, $token) {
        $resetUrl = BASE_URL . "/auth/reset-password.php?token=" . $token;
        $subject = "Đặt lại mật khẩu XAYDUNGTUONGLAI VinTech";

        $body = $this->getPasswordResetEmailTemplate($name, $resetUrl);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send welcome email after verification
     */
    public function sendWelcomeEmail($email, $name) {
        $subject = "Chào mừng bạn đến với XAYDUNGTUONGLAI VinTech!";

        $body = $this->getWelcomeEmailTemplate($name);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send login notification email
     */
    public function sendLoginNotification($email, $name, $ipAddress, $userAgent) {
        $subject = "Thông báo đăng nhập mới - XAYDUNGTUONGLAI VinTech";

        $body = $this->getLoginNotificationTemplate($name, $ipAddress, $userAgent);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send thank you email after registration
     */
    public function sendThankYouEmail($email, $name) {
        $subject = "Cảm ơn bạn đã đăng ký - XAYDUNGTUONGLAI VinTech";

        $body = $this->getThankYouEmailTemplate($name);

        return $this->send($email, $subject, $body);
    }

    /**
     * Get verification email template
     */
    private function getVerificationEmailTemplate($name, $verifyUrl) {
        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Xác thực tài khoản</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #2d5a27 0%, #6fbb6b 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">XAYDUNGTUONGLAI VinTech</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Nền tảng thiện nguyện công nghệ</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #2d5a27; margin-top: 0;">Chào mừng ' . htmlspecialchars($name) . '!</h2>

                <p>Cảm ơn bạn đã đăng ký tài khoản tại <strong>XAYDUNGTUONGLAI VinTech</strong> - nền tảng kết nối cộng đồng thông qua các hoạt động thiện nguyện và thương mại có ý nghĩa.</p>

                <p>Để hoàn tất quá trình đăng ký và kích hoạt tài khoản của bạn, vui lòng click vào nút bên dưới:</p>

                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . $verifyUrl . '" style="background: linear-gradient(135deg, #2d5a27, #6fbb6b); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(45, 90, 39, 0.3);">
                        ✓ Xác thực tài khoản
                    </a>
                </div>

                <p style="font-size: 14px; color: #666;">Hoặc copy và paste link sau vào trình duyệt:</p>
                <p style="background: #e9e9e9; padding: 10px; border-radius: 5px; word-break: break-all; font-size: 14px;">' . $verifyUrl . '</p>

                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p style="margin: 0; font-size: 14px;"><strong>⚠️ Lưu ý quan trọng:</strong></p>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Link xác thực này sẽ hết hạn sau <strong>24 giờ</strong></li>
                        <li>Nếu bạn không thực hiện đăng ký này, vui lòng bỏ qua email</li>
                        <li>Không chia sẻ link này với người khác</li>
                    </ul>
                </div>

                <h3 style="color: #2d5a27;">Sau khi xác thực, bạn có thể:</h3>
                <ul style="color: #555;">
                    <li>🤝 Tham gia các hoạt động thiện nguyện ý nghĩa</li>
                    <li>🛒 Mua sắm các sản phẩm công nghệ có ý nghĩa</li>
                    <li>💝 Quyên góp cho các dự án cộng đồng</li>
                    <li>👥 Kết nối với cộng đồng VinTech</li>
                    <li>📊 Theo dõi hoạt động và tác động của bạn</li>
                </ul>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center;">
                    Cần hỗ trợ? Liên hệ với chúng tôi tại
                    <a href="mailto:' . SMTP_FROM_EMAIL . '" style="color: #2d5a27;">' . SMTP_FROM_EMAIL . '</a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Trân trọng,<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI VinTech</strong>
                </p>
            </div>
        </body>
        </html>';
    }

    /**
     * Get password reset email template
     */
    private function getPasswordResetEmailTemplate($name, $resetUrl) {
        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Đặt lại mật khẩu</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🔐 Đặt lại mật khẩu</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">XAYDUNGTUONGLAI VinTech</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #dc3545; margin-top: 0;">Chào ' . htmlspecialchars($name) . '!</h2>

                <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản XAYDUNGTUONGLAI VinTech của bạn.</p>

                <p>Để đặt lại mật khẩu, vui lòng click vào nút bên dưới:</p>

                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . $resetUrl . '" style="background: linear-gradient(135deg, #dc3545, #c82333); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);">
                        🔑 Đặt lại mật khẩu
                    </a>
                </div>

                <p style="font-size: 14px; color: #666;">Hoặc copy và paste link sau vào trình duyệt:</p>
                <p style="background: #e9e9e9; padding: 10px; border-radius: 5px; word-break: break-all; font-size: 14px;">' . $resetUrl . '</p>

                <div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p style="margin: 0; font-size: 14px;"><strong>🛡️ Bảo mật:</strong></p>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Link này sẽ hết hạn sau <strong>1 giờ</strong></li>
                        <li>Chỉ sử dụng được <strong>1 lần</strong></li>
                        <li>Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này</li>
                        <li>Không chia sẻ link này với bất kỳ ai</li>
                    </ul>
                </div>

                <div style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p style="margin: 0; font-size: 14px;"><strong>💡 Mẹo bảo mật:</strong></p>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Sử dụng mật khẩu mạnh với ít nhất 8 ký tự</li>
                        <li>Kết hợp chữ hoa, chữ thường, số và ký tự đặc biệt</li>
                        <li>Không sử dụng thông tin cá nhân dễ đoán</li>
                        <li>Không sử dụng lại mật khẩu cũ</li>
                    </ul>
                </div>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center;">
                    Cần hỗ trợ? Liên hệ với chúng tôi tại
                    <a href="mailto:' . SMTP_FROM_EMAIL . '" style="color: #dc3545;">' . SMTP_FROM_EMAIL . '</a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Trân trọng,<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI VinTech</strong>
                </p>
            </div>
        </body>
        </html>';
    }

    /**
     * Get welcome email template
     */
    private function getWelcomeEmailTemplate($name) {
        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Chào mừng đến với XAYDUNGTUONGLAI VinTech</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🎉 Chào mừng!</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">XAYDUNGTUONGLAI VinTech</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #28a745; margin-top: 0;">Xin chào ' . htmlspecialchars($name) . '!</h2>

                <p>🎊 <strong>Chúc mừng!</strong> Tài khoản của bạn đã được kích hoạt thành công. Bạn chính thức trở thành thành viên của cộng đồng <strong>XAYDUNGTUONGLAI VinTech</strong>!</p>

                <h3 style="color: #28a745;">🚀 Bắt đầu hành trình của bạn:</h3>

                <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h4 style="color: #2d5a27; margin-top: 0;">🤝 Tham gia thiện nguyện</h4>
                    <p>Khám phá và tham gia các hoạt động thiện nguyện ý nghĩa, kết nối với cộng đồng để tạo ra tác động tích cực.</p>
                    <a href="' . BASE_URL . '/charity/" style="color: #28a745; text-decoration: none; font-weight: bold;">→ Xem các sự kiện thiện nguyện</a>
                </div>

                <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h4 style="color: #2d5a27; margin-top: 0;">🛒 Mua sắm có ý nghĩa</h4>
                    <p>Khám phá các sản phẩm công nghệ và thân thiện môi trường. Một phần lợi nhuận sẽ được dành cho các hoạt động thiện nguyện.</p>
                    <a href="' . BASE_URL . '/shop/" style="color: #28a745; text-decoration: none; font-weight: bold;">→ Khám phá cửa hàng</a>
                </div>

                <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h4 style="color: #2d5a27; margin-top: 0;">💝 Quyên góp trực tiếp</h4>
                    <p>Ủng hộ trực tiếp các dự án thiện nguyện với hệ thống thanh toán an toàn và minh bạch.</p>
                    <a href="' . BASE_URL . '/charity/donate.php" style="color: #28a745; text-decoration: none; font-weight: bold;">→ Quyên góp ngay</a>
                </div>

                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p style="margin: 0; font-size: 14px;"><strong>💡 Mẹo sử dụng:</strong></p>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Cập nhật thông tin cá nhân trong phần <a href="' . BASE_URL . '/profile.php" style="color: #28a745;">Hồ sơ</a></li>
                        <li>Theo dõi hoạt động của bạn trong <a href="' . BASE_URL . '/dashboard.php" style="color: #28a745;">Dashboard</a></li>
                        <li>Thêm các sự kiện và sản phẩm yêu thích vào <a href="' . BASE_URL . '/wishlist.php" style="color: #28a745;">Danh sách yêu thích</a></li>
                        <li>Chia sẻ các hoạt động với bạn bè để lan tỏa tinh thần thiện nguyện</li>
                    </ul>
                </div>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="text-align: center;">
                    <a href="' . BASE_URL . '" style="background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                        🏠 Khám phá XAYDUNGTUONGLAI VinTech
                    </a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center;">
                    Cần hỗ trợ? Liên hệ với chúng tôi tại
                    <a href="mailto:' . SMTP_FROM_EMAIL . '" style="color: #28a745;">' . SMTP_FROM_EMAIL . '</a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Cảm ơn bạn đã tham gia cộng đồng!<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI VinTech</strong>
                </p>
            </div>
        </body>
        </html>';
    }

    /**
     * Get login notification email template
     */
    private function getLoginNotificationTemplate($name, $ipAddress, $userAgent) {
        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Thông báo đăng nhập</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🔔 Thông báo đăng nhập</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">XAYDUNGTUONGLAI VinTech</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #17a2b8; margin-top: 0;">Xin chào ' . htmlspecialchars($name) . '!</h2>

                <p>Chúng tôi ghi nhận một lần đăng nhập mới vào tài khoản XAYDUNGTUONGLAI VinTech của bạn.</p>

                <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h4 style="color: #2d5a27; margin-top: 0;">📋 Chi tiết đăng nhập:</h4>
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 10px;"><strong>⏰ Thời gian:</strong> ' . date('d/m/Y H:i:s') . '</li>
                        <li style="margin-bottom: 10px;"><strong>🌐 Địa chỉ IP:</strong> ' . htmlspecialchars($ipAddress) . '</li>
                        <li style="margin-bottom: 10px;"><strong>💻 Thiết bị:</strong> ' . htmlspecialchars($userAgent) . '</li>
                    </ul>
                </div>

                <div style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p style="margin: 0; font-size: 14px;"><strong>🛡️ Nếu đây không phải là bạn:</strong></p>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Hãy đổi mật khẩu ngay lập tức</li>
                        <li>Kiểm tra các hoạt động gần đây trong tài khoản</li>
                        <li>Liên hệ với chúng tôi để được hỗ trợ</li>
                    </ul>
                </div>

                <p style="text-align: center;">
                    <a href="' . BASE_URL . '/profile.php" style="background: linear-gradient(135deg, #17a2b8, #138496); color: white; padding: 12px 25px; text-decoration: none; border-radius: 20px; font-weight: bold; display: inline-block; margin-right: 10px;">
                        👤 Quản lý tài khoản
                    </a>
                    <a href="' . BASE_URL . '/auth/reset-password.php" style="background: #dc3545; color: white; padding: 12px 25px; text-decoration: none; border-radius: 20px; font-weight: bold; display: inline-block;">
                        🔑 Đổi mật khẩu
                    </a>
                </p>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center;">
                    Cần hỗ trợ? Liên hệ với chúng tôi tại
                    <a href="mailto:' . SMTP_FROM_EMAIL . '" style="color: #17a2b8;">' . SMTP_FROM_EMAIL . '</a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Trân trọng,<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI VinTech</strong>
                </p>
            </div>
        </body>
        </html>';
    }

    /**
     * Get thank you email template
     */
    private function getThankYouEmailTemplate($name) {
        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Cảm ơn bạn đã đăng ký</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #2d5a27 0%, #6fbb6b 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🎉 Chào mừng!</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">XAYDUNGTUONGLAI VinTech</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #2d5a27; margin-top: 0;">Xin chào ' . htmlspecialchars($name) . '!</h2>

                <p>🎊 <strong>Cảm ơn bạn đã đăng ký tài khoản tại XAYDUNGTUONGLAI VinTech!</strong></p>

                <p>Tài khoản của bạn đã được kích hoạt thành công và bạn có thể bắt đầu sử dụng ngay.</p>

                <h3 style="color: #2d5a27;">🚀 Bạn có thể làm gì với XAYDUNGTUONGLAI VinTech:</h3>

                <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h4 style="color: #2d5a27; margin-top: 0;">🤝 Tham gia thiện nguyện</h4>
                    <p>Khám phá và tham gia các hoạt động thiện nguyện ý nghĩa, kết nối với cộng đồng để tạo ra tác động tích cực.</p>
                </div>

                <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h4 style="color: #2d5a27; margin-top: 0;">🛒 Mua sắm có ý nghĩa</h4>
                    <p>Khám phá các sản phẩm công nghệ và thân thiện môi trường. Một phần lợi nhuận sẽ được dành cho các hoạt động thiện nguyện.</p>
                </div>

                <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h4 style="color: #2d5a27; margin-top: 0;">💝 Quyên góp trực tiếp</h4>
                    <p>Ủng hộ trực tiếp các dự án thiện nguyện với hệ thống thanh toán an toàn và minh bạch.</p>
                </div>

                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p style="margin: 0; font-size: 14px;"><strong>💡 Bắt đầu ngay:</strong></p>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Đăng nhập vào tài khoản của bạn</li>
                        <li>Cập nhật thông tin cá nhân</li>
                        <li>Khám phá các hoạt động thiện nguyện</li>
                        <li>Tham gia cộng đồng XAYDUNGTUONGLAI VinTech</li>
                    </ul>
                </div>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="text-align: center;">
                    <a href="' . BASE_URL . '/auth/login.php" style="background: linear-gradient(135deg, #2d5a27, #6fbb6b); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(45, 90, 39, 0.3); margin-right: 10px;">
                        🔐 Đăng nhập ngay
                    </a>
                    <a href="' . BASE_URL . '" style="background: #6c757d; color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);">
                        🏠 Khám phá trang chủ
                    </a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center;">
                    Cần hỗ trợ? Liên hệ với chúng tôi tại
                    <a href="mailto:' . SMTP_FROM_EMAIL . '" style="color: #2d5a27;">' . SMTP_FROM_EMAIL . '</a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Cảm ơn bạn đã tham gia cộng đồng!<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI VinTech</strong>
                </p>
            </div>
        </body>
        </html>';
    }

    /**
     * Send event registration confirmation email
     */
    public function sendEventRegistrationEmail($email, $name, $event, $quantity, $notes) {
        $subject = "Xác nhận đăng ký sự kiện: " . $event['title'];

        $body = $this->getEventRegistrationEmailTemplate($name, $event, $quantity, $notes);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send admin notification for new event registration
     */
    public function sendEventRegistrationAdminNotification($userEmail, $userName, $event, $quantity, $notes, $phone, $address) {
        $adminEmail = SMTP_FROM_EMAIL; // Send to admin email
        $subject = "🔔 Đăng ký mới cho sự kiện: " . $event['title'];

        $body = $this->getEventRegistrationAdminTemplate($userEmail, $userName, $event, $quantity, $notes, $phone, $address);

        return $this->send($adminEmail, $subject, $body);
    }

    /**
     * Send event reminder email to participants
     */
    public function sendEventReminderEmail($email, $name, $event, $quantity) {
        $subject = "🔔 Nhắc nhở: Sự kiện " . $event['title'] . " sắp diễn ra";

        $body = $this->getEventReminderTemplate($name, $event, $quantity);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send thank you email after event
     */
    public function sendEventThankYouEmail($email, $name, $event) {
        $subject = "💝 Cảm ơn bạn đã tham gia: " . $event['title'];

        $body = $this->getEventThankYouTemplate($name, $event);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send event update notification
     */
    public function sendEventUpdateEmail($email, $name, $event, $updateMessage) {
        $subject = "📢 Thông báo cập nhật sự kiện: " . $event['title'];

        $body = $this->getEventUpdateTemplate($name, $event, $updateMessage);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send donation thank you email
     */
    public function sendDonationThankYouEmail($email, $name, $donation, $event = null) {
        $subject = "💝 Cảm ơn bạn đã quyên góp - XAYDUNGTUONGLAI VinTech";

        $body = $this->getDonationThankYouTemplate($name, $donation, $event);

        return $this->send($email, $subject, $body);
    }

    /**
     * Get event registration email template
     */
    private function getEventRegistrationEmailTemplate($name, $event, $quantity, $notes) {
        $eventDate = date('d/m/Y H:i', strtotime($event['event_date']));
        $registrationDate = date('d/m/Y H:i');

        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Xác nhận đăng ký sự kiện</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #2d5a27 0%, #6fbb6b 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🎉 Đăng ký thành công!</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">XAYDUNGTUONGLAI Charity</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #2d5a27; margin-top: 0;">Xin chào ' . htmlspecialchars($name) . '!</h2>

                <p>🎊 <strong>Cảm ơn bạn đã đăng ký tham gia sự kiện thiện nguyện!</strong></p>

                <p>Chúng tôi đã nhận được đăng ký của bạn và rất vui mừng được chào đón bạn tham gia vào hoạt động ý nghĩa này.</p>

                <div style="background: white; padding: 25px; border-radius: 10px; margin: 25px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid #2d5a27;">
                    <h3 style="color: #2d5a27; margin-top: 0;">📋 Thông tin sự kiện</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #2d5a27; width: 30%;">Tên sự kiện:</td>
                            <td style="padding: 8px 0;">' . htmlspecialchars($event['title']) . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #2d5a27;">Thời gian:</td>
                            <td style="padding: 8px 0;">' . $eventDate . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #2d5a27;">Địa điểm:</td>
                            <td style="padding: 8px 0;">' . htmlspecialchars($event['location'] ?? 'Sẽ thông báo sau') . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #2d5a27;">Số người tham gia:</td>
                            <td style="padding: 8px 0;">' . $quantity . ' người</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #2d5a27;">Thời gian đăng ký:</td>
                            <td style="padding: 8px 0;">' . $registrationDate . '</td>
                        </tr>
                    </table>
                </div>

                <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h4 style="color: #2d5a27; margin-top: 0;">📝 Mô tả sự kiện</h4>
                    <p style="margin: 0;">' . htmlspecialchars($event['description']) . '</p>
                </div>';

        if (!empty($notes)) {
            $body .= '
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <h4 style="color: #856404; margin-top: 0;">💬 Ghi chú của bạn</h4>
                    <p style="margin: 0; font-style: italic;">"' . htmlspecialchars($notes) . '"</p>
                </div>';
        }

        $body .= '
                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 20px; border-radius: 5px; margin: 25px 0;">
                    <h4 style="color: #155724; margin-top: 0;">📞 Thông tin liên hệ</h4>
                    <p style="margin: 10px 0 0 0; font-size: 14px;">
                        <strong>Hotline:</strong> 1900-xxxx<br>
                        <strong>Email:</strong> <a href="mailto:' . SMTP_FROM_EMAIL . '" style="color: #2d5a27;">' . SMTP_FROM_EMAIL . '</a><br>
                        <strong>Website:</strong> <a href="' . BASE_URL . '" style="color: #2d5a27;">' . BASE_URL . '</a>
                    </p>
                </div>

                <div style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p style="margin: 0; font-size: 14px;"><strong>📌 Lưu ý quan trọng:</strong></p>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Vui lòng có mặt đúng giờ để tham gia sự kiện</li>
                        <li>Mang theo giấy tờ tùy thân để xác nhận danh tính</li>
                        <li>Chúng tôi sẽ liên hệ với bạn trước sự kiện 1-2 ngày</li>
                        <li>Nếu có thay đổi, chúng tôi sẽ thông báo qua email này</li>
                        <li>Liên hệ với chúng tôi nếu bạn không thể tham gia</li>
                        <li>Mang theo tinh thần tích cực và sẵn sàng giúp đỡ cộng đồng</li>
                    </ul>
                </div>

                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p style="margin: 0; font-size: 14px;"><strong>🎁 Quà tặng đặc biệt:</strong></p>
                    <p style="margin: 10px 0 0 0; font-size: 14px;">
                        Tất cả tình nguyện viên tham gia sẽ nhận được:
                    </p>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Áo thun kỷ niệm XAYDUNGTUONGLAI</li>
                        <li>Giấy chứng nhận tham gia hoạt động thiện nguyện</li>
                        <li>Bữa ăn nhẹ và nước uống miễn phí</li>
                        <li>Những kỷ niệm đẹp và ý nghĩa</li>
                    </ul>
                </div>

                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . BASE_URL . '/charity/event_detail.php?id=' . $event['id'] . '" style="background: linear-gradient(135deg, #2d5a27, #6fbb6b); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(45, 90, 39, 0.3); margin-right: 10px;">
                        📋 Xem chi tiết sự kiện
                    </a>
                    <a href="' . BASE_URL . '/charity/donate.php?event_id=' . $event['id'] . '" style="background: #f39c12; color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);">
                        💝 Ủng hộ thêm
                    </a>
                </p>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center;">
                    Cần hỗ trợ? Liên hệ với chúng tôi tại
                    <a href="mailto:' . SMTP_FROM_EMAIL . '" style="color: #2d5a27;">' . SMTP_FROM_EMAIL . '</a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Cảm ơn bạn đã đồng hành cùng chúng tôi!<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI</strong>
                </p>
            </div>
        </body>
        </html>';

        return $body;
    }

    /**
     * Get admin notification email template for event registration
     */
    private function getEventRegistrationAdminTemplate($userEmail, $userName, $event, $quantity, $notes, $phone, $address) {
        $eventDate = date('d/m/Y H:i', strtotime($event['event_date']));
        $registrationDate = date('d/m/Y H:i');

        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Đăng ký sự kiện mới</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🔔 Đăng ký sự kiện mới!</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Thông báo cho Admin</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #dc3545; margin-top: 0;">Có người đăng ký tham gia sự kiện!</h2>

                <p>📋 <strong>Thông tin người đăng ký:</strong></p>

                <div style="background: white; padding: 25px; border-radius: 10px; margin: 25px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid #dc3545;">
                    <h3 style="color: #dc3545; margin-top: 0;">👤 Thông tin cá nhân</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #dc3545; width: 30%;">Họ tên:</td>
                            <td style="padding: 8px 0;">' . htmlspecialchars($userName) . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #dc3545;">Email:</td>
                            <td style="padding: 8px 0;"><a href="mailto:' . htmlspecialchars($userEmail) . '" style="color: #007bff;">' . htmlspecialchars($userEmail) . '</a></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #dc3545;">Điện thoại:</td>
                            <td style="padding: 8px 0;"><a href="tel:' . htmlspecialchars($phone) . '" style="color: #007bff;">' . htmlspecialchars($phone) . '</a></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #dc3545;">Địa chỉ:</td>
                            <td style="padding: 8px 0;">' . htmlspecialchars($address ?: 'Chưa cung cấp') . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #dc3545;">Số người tham gia:</td>
                            <td style="padding: 8px 0;"><strong>' . $quantity . ' người</strong></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #dc3545;">Thời gian đăng ký:</td>
                            <td style="padding: 8px 0;">' . $registrationDate . '</td>
                        </tr>
                    </table>
                </div>

                <div style="background: white; padding: 25px; border-radius: 10px; margin: 25px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid #28a745;">
                    <h3 style="color: #28a745; margin-top: 0;">📅 Thông tin sự kiện</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #28a745; width: 30%;">Tên sự kiện:</td>
                            <td style="padding: 8px 0;"><strong>' . htmlspecialchars($event['title']) . '</strong></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #28a745;">Thời gian:</td>
                            <td style="padding: 8px 0;">' . $eventDate . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #28a745;">Địa điểm:</td>
                            <td style="padding: 8px 0;">' . htmlspecialchars($event['location'] ?? 'Sẽ thông báo sau') . '</td>
                        </tr>
                    </table>
                </div>';

        if (!empty($notes)) {
            $body .= '
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <h4 style="color: #856404; margin-top: 0;">💬 Ghi chú từ người đăng ký</h4>
                    <p style="margin: 0; font-style: italic; background: white; padding: 10px; border-radius: 5px;">"' . htmlspecialchars($notes) . '"</p>
                </div>';
        }

        $body .= '
                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 20px; border-radius: 5px; margin: 25px 0;">
                    <h4 style="color: #155724; margin-top: 0;">⚡ Hành động cần thực hiện</h4>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Xác nhận thông tin đăng ký</li>
                        <li>Liên hệ với người đăng ký nếu cần thiết</li>
                        <li>Cập nhật danh sách tham gia sự kiện</li>
                        <li>Chuẩn bị tài liệu và vật dụng cần thiết</li>
                    </ul>
                </div>

                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . BASE_URL . '/charity/admin.php" style="background: linear-gradient(135deg, #dc3545, #fd7e14); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); margin-right: 10px;">
                        🛠️ Quản lý sự kiện
                    </a>
                    <a href="' . BASE_URL . '/charity/event_detail.php?id=' . $event['id'] . '" style="background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                        📋 Xem chi tiết
                    </a>
                </p>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Email tự động từ hệ thống XAYDUNGTUONGLAI<br>
                    <strong>Thời gian:</strong> ' . $registrationDate . '
                </p>
            </div>
        </body>
        </html>';

        return $body;
    }

    /**
     * Get event reminder email template
     */
    private function getEventReminderTemplate($name, $event, $quantity) {
        $eventDate = date('d/m/Y H:i', strtotime($event['event_date']));
        $timeUntilEvent = $this->getTimeUntilEvent($event['event_date']);

        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Nhắc nhở sự kiện</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🔔 Sự kiện sắp diễn ra!</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Nhắc nhở quan trọng</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #ff6b35; margin-top: 0;">Xin chào ' . htmlspecialchars($name) . '!</h2>

                <p>⏰ <strong>Sự kiện bạn đã đăng ký sắp diễn ra!</strong></p>
                <p>' . $timeUntilEvent . '</p>

                <div style="background: white; padding: 25px; border-radius: 10px; margin: 25px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid #ff6b35;">
                    <h3 style="color: #ff6b35; margin-top: 0;">📅 Thông tin sự kiện</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #ff6b35; width: 30%;">Tên sự kiện:</td>
                            <td style="padding: 8px 0;"><strong>' . htmlspecialchars($event['title']) . '</strong></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #ff6b35;">Thời gian:</td>
                            <td style="padding: 8px 0;">' . $eventDate . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #ff6b35;">Địa điểm:</td>
                            <td style="padding: 8px 0;">' . htmlspecialchars($event['location'] ?? 'Sẽ thông báo sau') . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #ff6b35;">Số người tham gia:</td>
                            <td style="padding: 8px 0;">' . $quantity . ' người</td>
                        </tr>
                    </table>
                </div>

                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <h4 style="color: #856404; margin-top: 0;">📋 Chuẩn bị cho sự kiện</h4>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Mang theo giấy tờ tùy thân</li>
                        <li>Đến đúng giờ để không bỏ lỡ</li>
                        <li>Mang theo tinh thần tích cực</li>
                        <li>Liên hệ với chúng tôi nếu có thay đổi</li>
                    </ul>
                </div>

                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . BASE_URL . '/charity/event_detail.php?id=' . $event['id'] . '" style="background: linear-gradient(135deg, #ff6b35, #f7931e); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(255, 107, 53, 0.3);">
                        📋 Xem chi tiết sự kiện
                    </a>
                </p>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Hẹn gặp bạn tại sự kiện!<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI</strong>
                </p>
            </div>
        </body>
        </html>';
    }

    /**
     * Get event thank you email template
     */
    private function getEventThankYouTemplate($name, $event) {
        $eventDate = date('d/m/Y', strtotime($event['event_date']));

        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Cảm ơn bạn đã tham gia</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">💝 Cảm ơn bạn!</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Sự kiện đã thành công tốt đẹp</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #28a745; margin-top: 0;">Xin chào ' . htmlspecialchars($name) . '!</h2>

                <p>🎉 <strong>Cảm ơn bạn đã tham gia sự kiện "' . htmlspecialchars($event['title']) . '"!</strong></p>

                <p>Nhờ có sự tham gia tích cực của bạn, sự kiện đã diễn ra thành công và mang lại nhiều ý nghĩa tích cực cho cộng đồng.</p>

                <div style="background: white; padding: 25px; border-radius: 10px; margin: 25px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid #28a745;">
                    <h3 style="color: #28a745; margin-top: 0;">🎯 Những gì chúng ta đã đạt được</h3>
                    <ul style="margin: 10px 0 0 0; font-size: 14px;">
                        <li>Lan tỏa tinh thần thiện nguyện trong cộng đồng</li>
                        <li>Tạo ra những thay đổi tích cực</li>
                        <li>Kết nối những trái tim nhân ái</li>
                        <li>Xây dựng một tương lai tốt đẹp hơn</li>
                    </ul>
                </div>

                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 20px; border-radius: 5px; margin: 25px 0;">
                    <h4 style="color: #155724; margin-top: 0;">📸 Chia sẻ kỷ niệm</h4>
                    <p style="margin: 10px 0 0 0; font-size: 14px;">
                        Hãy chia sẻ những hình ảnh và cảm nhận của bạn về sự kiện trên mạng xã hội với hashtag
                        <strong>#XayDungTuongLai #ThienNguyen</strong>
                    </p>
                </div>

                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . BASE_URL . '/charity/" style="background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3); margin-right: 10px;">
                        🎯 Sự kiện tiếp theo
                    </a>
                    <a href="' . BASE_URL . '/charity/donate.php" style="background: #f39c12; color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);">
                        💝 Ủng hộ thêm
                    </a>
                </p>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Một lần nữa, cảm ơn bạn rất nhiều!<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI</strong>
                </p>
            </div>
        </body>
        </html>';
    }

    /**
     * Get event update email template
     */
    private function getEventUpdateTemplate($name, $event, $updateMessage) {
        $eventDate = date('d/m/Y H:i', strtotime($event['event_date']));

        return '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Cập nhật sự kiện</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">📢 Thông báo cập nhật</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Sự kiện có thay đổi</p>
            </div>

            <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
                <h2 style="color: #007bff; margin-top: 0;">Xin chào ' . htmlspecialchars($name) . '!</h2>

                <p>📢 <strong>Có thông báo cập nhật về sự kiện "' . htmlspecialchars($event['title']) . '"</strong></p>

                <div style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 20px; border-radius: 5px; margin: 25px 0;">
                    <h4 style="color: #0c5460; margin-top: 0;">📝 Nội dung cập nhật</h4>
                    <p style="margin: 10px 0 0 0; font-size: 14px; background: white; padding: 15px; border-radius: 5px;">
                        ' . nl2br(htmlspecialchars($updateMessage)) . '
                    </p>
                </div>

                <div style="background: white; padding: 25px; border-radius: 10px; margin: 25px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid #007bff;">
                    <h3 style="color: #007bff; margin-top: 0;">📅 Thông tin sự kiện hiện tại</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #007bff; width: 30%;">Tên sự kiện:</td>
                            <td style="padding: 8px 0;">' . htmlspecialchars($event['title']) . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #007bff;">Thời gian:</td>
                            <td style="padding: 8px 0;">' . $eventDate . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #007bff;">Địa điểm:</td>
                            <td style="padding: 8px 0;">' . htmlspecialchars($event['location'] ?? 'Sẽ thông báo sau') . '</td>
                        </tr>
                    </table>
                </div>

                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . BASE_URL . '/charity/event_detail.php?id=' . $event['id'] . '" style="background: linear-gradient(135deg, #007bff, #0056b3); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block; box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);">
                        📋 Xem chi tiết đầy đủ
                    </a>
                </p>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Cảm ơn bạn đã theo dõi!<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI</strong>
                </p>
            </div>
        </body>
        </html>';
    }

    /**
     * Get donation thank you email template
     */
    private function getDonationThankYouTemplate($name, $donation, $event = null) {
        $amount = number_format($donation['amount']);
        $donationDate = date('d/m/Y H:i', strtotime($donation['donation_date']));
        $eventTitle = $event ? $event['title'] : 'Quyên góp thiện nguyện';
        $paymentMethod = '';

        switch($donation['payment_method']) {
            case 'momo':
                $paymentMethod = 'MoMo';
                break;
            case 'vnpay':
                $paymentMethod = 'VNPay';
                break;
            case 'bank':
                $paymentMethod = 'Chuyển khoản ngân hàng';
                break;
            case 'cash':
                $paymentMethod = 'Tiền mặt';
                break;
            default:
                $paymentMethod = 'Khác';
        }

        $body = '
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Cảm ơn bạn đã quyên góp</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">💝 Cảm ơn bạn!</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">XAYDUNGTUONGLAI VinTech</p>
            </div>

            <div style="background: white; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <h2 style="color: #e74c3c; margin-top: 0;">Xin chào ' . htmlspecialchars($name) . '!</h2>

                <p style="font-size: 16px; margin-bottom: 20px;">
                    Chúng tôi xin gửi lời cảm ơn chân thành nhất đến bạn vì đã quyên góp ủng hộ cho <strong>' . htmlspecialchars($eventTitle) . '</strong>.
                </p>

                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #e74c3c;">
                    <h3 style="color: #e74c3c; margin-top: 0;">📋 Thông tin quyên góp</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; width: 40%;">Số tiền:</td>
                            <td style="padding: 8px 0; color: #e74c3c; font-weight: bold; font-size: 18px;">' . $amount . ' VNĐ</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold;">Phương thức:</td>
                            <td style="padding: 8px 0;">' . $paymentMethod . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold;">Thời gian:</td>
                            <td style="padding: 8px 0;">' . $donationDate . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold;">Mã giao dịch:</td>
                            <td style="padding: 8px 0;"><code style="background: #e9ecef; padding: 2px 6px; border-radius: 4px;">' . htmlspecialchars($donation['momo_order_id']) . '</code></td>
                        </tr>
                    </table>
                </div>';

        if (!empty($donation['message'])) {
            $body .= '
                <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107;">
                    <h4 style="color: #856404; margin-top: 0;">💬 Lời nhắn của bạn:</h4>
                    <p style="color: #856404; margin-bottom: 0; font-style: italic;">"' . htmlspecialchars($donation['message']) . '"</p>
                </div>';
        }

        $body .= '
                <div style="background: #d4edda; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #28a745;">
                    <h3 style="color: #155724; margin-top: 0;">🌟 Tác động của bạn</h3>
                    <p style="color: #155724; margin-bottom: 10px;">
                        Với khoản quyên góp này, bạn đã góp phần:
                    </p>
                    <ul style="color: #155724; margin-bottom: 0;">
                        <li>Mang lại hy vọng cho những người cần giúp đỡ</li>
                        <li>Xây dựng một cộng đồng tốt đẹp hơn</li>
                        <li>Lan tỏa tinh thần thiện nguyện</li>
                    </ul>
                </div>

                <p style="font-size: 16px; margin: 20px 0;">
                    Chúng tôi sẽ sử dụng khoản quyên góp của bạn một cách minh bạch và hiệu quả nhất.
                    Bạn có thể theo dõi tiến độ sử dụng quyên góp trên website của chúng tôi.
                </p>

                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . BASE_URL . '/charity/"
                       style="display: inline-block; background: #e74c3c; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; font-weight: bold;">
                        🏠 Xem thêm hoạt động thiện nguyện
                    </a>
                </div>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <p style="font-size: 14px; color: #666; text-align: center;">
                    Cần hỗ trợ? Liên hệ với chúng tôi tại
                    <a href="mailto:' . SMTP_FROM_EMAIL . '" style="color: #e74c3c;">' . SMTP_FROM_EMAIL . '</a>
                </p>

                <p style="font-size: 14px; color: #666; text-align: center; margin-bottom: 0;">
                    Một lần nữa, xin chân thành cảm ơn bạn!<br>
                    <strong>Đội ngũ XAYDUNGTUONGLAI VinTech</strong>
                </p>
            </div>
        </body>
        </html>';

        return $body;
    }

    /**
     * Helper function to calculate time until event
     */
    private function getTimeUntilEvent($eventDate) {
        $now = new DateTime();
        $event = new DateTime($eventDate);
        $diff = $now->diff($event);

        if ($diff->invert) {
            return "Sự kiện đã diễn ra";
        }

        if ($diff->days > 0) {
            return "Còn " . $diff->days . " ngày " . $diff->h . " giờ nữa";
        } elseif ($diff->h > 0) {
            return "Còn " . $diff->h . " giờ " . $diff->i . " phút nữa";
        } else {
            return "Còn " . $diff->i . " phút nữa";
        }
    }
}

// Global helper functions
function sendVerificationEmail($email, $name, $token) {
    $mailer = new VinTechMailer();
    return $mailer->sendVerificationEmail($email, $name, $token);
}

function sendPasswordResetEmail($email, $name, $token) {
    $mailer = new VinTechMailer();
    return $mailer->sendPasswordResetEmail($email, $name, $token);
}

function sendWelcomeEmail($email, $name) {
    $mailer = new VinTechMailer();
    return $mailer->sendWelcomeEmail($email, $name);
}

function sendLoginNotification($email, $name, $ipAddress, $userAgent) {
    $mailer = new VinTechMailer();
    return $mailer->sendLoginNotification($email, $name, $ipAddress, $userAgent);
}

function sendThankYouEmail($email, $name) {
    $mailer = new VinTechMailer();
    return $mailer->sendThankYouEmail($email, $name);
}

function sendEventRegistrationEmail($email, $name, $event, $quantity, $notes) {
    $mailer = new VinTechMailer();
    return $mailer->sendEventRegistrationEmail($email, $name, $event, $quantity, $notes);
}

function sendEventRegistrationAdminNotification($userEmail, $userName, $event, $quantity, $notes, $phone, $address) {
    $mailer = new VinTechMailer();
    return $mailer->sendEventRegistrationAdminNotification($userEmail, $userName, $event, $quantity, $notes, $phone, $address);
}

function sendEventReminderEmail($email, $name, $event, $quantity) {
    $mailer = new VinTechMailer();
    return $mailer->sendEventReminderEmail($email, $name, $event, $quantity);
}

function sendEventThankYouEmail($email, $name, $event) {
    $mailer = new VinTechMailer();
    return $mailer->sendEventThankYouEmail($email, $name, $event);
}

function sendEventUpdateEmail($email, $name, $event, $updateMessage) {
    $mailer = new VinTechMailer();
    return $mailer->sendEventUpdateEmail($email, $name, $event, $updateMessage);
}

/**
 * Send donation thank you email
 */
function sendDonationThankYouEmail($email, $name, $donation, $event = null) {
    $mailer = new VinTechMailer();
    return $mailer->sendDonationThankYouEmail($email, $name, $donation, $event);
}

/**
 * Send donation notification to admin
 */
function sendDonationNotificationToAdmin($donation, $event = null) {
    $adminEmail = 'admin@hutechwagk22.azdigi.shop'; // Change this to actual admin email
    $adminName = 'XAYDUNGTUONGLAI Admin';

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->CharSet = 'UTF-8';

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($adminEmail, $adminName);

        // Email subject
        $mail->Subject = '🎉 Thông báo quyên góp mới - XAYDUNGTUONGLAI VinTech';

        // Format amount
        $formattedAmount = number_format($donation['amount']);

        // Get payment method display name
        $paymentMethodDisplay = '';
        switch($donation['payment_method']) {
            case 'momo':
                $paymentMethodDisplay = '📱 MoMo';
                break;
            case 'vnpay':
                $paymentMethodDisplay = '💳 VNPay';
                break;
            case 'bank':
                $paymentMethodDisplay = '🏦 Chuyển khoản ngân hàng';
                break;
            case 'cash':
                $paymentMethodDisplay = '💵 Tiền mặt';
                break;
            default:
                $paymentMethodDisplay = ucfirst($donation['payment_method']);
        }

        // Event info
        $eventInfo = '';
        if ($event) {
            $eventInfo = "
            <tr>
                <td style='padding: 8px 0; border-bottom: 1px solid #eee;'>
                    <strong>Sự kiện:</strong>
                </td>
                <td style='padding: 8px 0; border-bottom: 1px solid #eee; text-align: right;'>
                    {$event['title']}
                </td>
            </tr>";
        }

        // Transaction ID
        $transactionId = $donation['momo_trans_id'] ?? $donation['vnpay_trans_id'] ?? 'N/A';

        // Email body
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Thông báo quyên góp mới</title>
        </head>
        <body style='margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;'>
            <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff;'>
                <!-- Header -->
                <div style='background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 30px; text-align: center;'>
                    <h1 style='margin: 0; font-size: 28px; font-weight: bold;'>🎉 Quyên Góp Mới</h1>
                    <p style='margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;'>XAYDUNGTUONGLAI VinTech - Hệ thống thiện nguyện</p>
                </div>

                <!-- Content -->
                <div style='padding: 30px;'>
                    <div style='background: #e8f5e8; border-left: 4px solid #28a745; padding: 20px; margin-bottom: 25px; border-radius: 0 8px 8px 0;'>
                        <h2 style='margin: 0 0 10px 0; color: #28a745; font-size: 20px;'>
                            ✅ Quyên góp thành công
                        </h2>
                        <p style='margin: 0; color: #155724; font-size: 16px;'>
                            Có một khoản quyên góp mới vừa được thực hiện thành công trên hệ thống.
                        </p>
                    </div>

                    <!-- Donation Details -->
                    <div style='background: #f8f9fa; border-radius: 8px; padding: 25px; margin-bottom: 25px;'>
                        <h3 style='margin: 0 0 20px 0; color: #333; font-size: 18px;'>
                            📋 Chi tiết quyên góp
                        </h3>
                        <table style='width: 100%; border-collapse: collapse;'>
                            <tr>
                                <td style='padding: 8px 0; border-bottom: 1px solid #eee;'>
                                    <strong>Số tiền:</strong>
                                </td>
                                <td style='padding: 8px 0; border-bottom: 1px solid #eee; text-align: right; color: #28a745; font-size: 18px; font-weight: bold;'>
                                    {$formattedAmount} VNĐ
                                </td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; border-bottom: 1px solid #eee;'>
                                    <strong>Phương thức:</strong>
                                </td>
                                <td style='padding: 8px 0; border-bottom: 1px solid #eee; text-align: right;'>
                                    {$paymentMethodDisplay}
                                </td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; border-bottom: 1px solid #eee;'>
                                    <strong>Mã giao dịch:</strong>
                                </td>
                                <td style='padding: 8px 0; border-bottom: 1px solid #eee; text-align: right; font-family: monospace;'>
                                    {$transactionId}
                                </td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; border-bottom: 1px solid #eee;'>
                                    <strong>Thời gian:</strong>
                                </td>
                                <td style='padding: 8px 0; border-bottom: 1px solid #eee; text-align: right;'>
                                    " . date('d/m/Y H:i:s', strtotime($donation['created_at'])) . "
                                </td>
                            </tr>
                            {$eventInfo}
                        </table>
                    </div>

                    <!-- Donor Information -->
                    <div style='background: #e3f2fd; border-radius: 8px; padding: 25px; margin-bottom: 25px;'>
                        <h3 style='margin: 0 0 20px 0; color: #333; font-size: 18px;'>
                            👤 Thông tin người quyên góp
                        </h3>
                        <table style='width: 100%; border-collapse: collapse;'>
                            <tr>
                                <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>
                                    <strong>Họ tên:</strong>
                                </td>
                                <td style='padding: 8px 0; border-bottom: 1px solid #ddd; text-align: right;'>
                                    {$donation['donor_name']}
                                </td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>
                                    <strong>Email:</strong>
                                </td>
                                <td style='padding: 8px 0; border-bottom: 1px solid #ddd; text-align: right;'>
                                    <a href='mailto:{$donation['email']}' style='color: #007bff; text-decoration: none;'>{$donation['email']}</a>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>
                                    <strong>Số điện thoại:</strong>
                                </td>
                                <td style='padding: 8px 0; border-bottom: 1px solid #ddd; text-align: right;'>
                                    <a href='tel:{$donation['phone']}' style='color: #007bff; text-decoration: none;'>{$donation['phone']}</a>
                                </td>
                            </tr>
                        </table>
                    </div>";

        // Add message if exists
        if (!empty($donation['message'])) {
            $mail->Body .= "
                    <!-- Message -->
                    <div style='background: #fff3cd; border-radius: 8px; padding: 25px; margin-bottom: 25px; border-left: 4px solid #ffc107;'>
                        <h3 style='margin: 0 0 15px 0; color: #333; font-size: 18px;'>
                            💬 Lời nhắn từ người quyên góp
                        </h3>
                        <p style='margin: 0; font-style: italic; color: #856404; font-size: 16px; line-height: 1.5;'>
                            \"{$donation['message']}\"
                        </p>
                    </div>";
        }

        $mail->Body .= "
                    <!-- Action Buttons -->
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . BASE_URL . "/charity/admin.php' style='display: inline-block; background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; margin: 0 10px;'>
                            🏠 Quản lý Admin
                        </a>
                        <a href='" . BASE_URL . "/charity/statistics.php' style='display: inline-block; background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; margin: 0 10px;'>
                            📊 Xem thống kê
                        </a>
                    </div>
                </div>

                <!-- Footer -->
                <div style='background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #eee;'>
                    <p style='margin: 0; color: #666; font-size: 14px;'>
                        Email tự động từ hệ thống XAYDUNGTUONGLAI VinTech<br>
                        <a href='" . BASE_URL . "' style='color: #dc3545; text-decoration: none;'>XAYDUNGTUONGLAI.org</a>
                    </p>
                </div>
            </div>
        </body>
        </html>";

        $mail->isHTML(true);

        return $mail->send();

    } catch (\Exception $e) {
        error_log("Admin notification email error: " . $e->getMessage());
        return false;
    }
}