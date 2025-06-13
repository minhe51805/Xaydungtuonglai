<?php
// includes/config.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'jeysqdeq_wag');
define('DB_USER', 'jeysqdeq_wag');
define('DB_PASS', 'wagteam123');
define('BASE_URL', 'https://hutechwagk22.azdigi.shop/');

// VNPay Official Sandbox Configuration
define('VNPAY_TMN_CODE', '9IPYUABB');
define('VNPAY_HASH_SECRET', 'QWH5EU4KUK4M8J7W3BA0PWCD2L5S7J8U');
define('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');

// MoMo Sandbox Configuration (already configured)
define('MOMO_PARTNER_CODE', 'MOMOBKUN20180529');
define('MOMO_ACCESS_KEY', 'klm05TvNBzhg7h7j');
define('MOMO_SECRET_KEY', 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa');
define('MOMO_ENDPOINT', 'https://test-payment.momo.vn/v2/gateway/api/create');

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'nguyennguyen1azx@gmail.com');
define('SMTP_PASSWORD', 'iaap pxiv wxly kyna'); // App Password từ Gmail (không có khoảng trắng)
define('SMTP_FROM_EMAIL', 'nguyennguyen1azx@gmail.com');
define('SMTP_FROM_NAME', 'CONVOI VinTech');

// Authentication Settings
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes
define('PASSWORD_MIN_LENGTH', 6);

// Kết nối PDO
try {
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
} catch (PDOException $e) {
    die("Kết nối cơ sở dữ liệu thất bại: " . $e->getMessage());
}

// Hàm tiện ích
if (!function_exists('formatCurrency')) {
    function formatCurrency($amount) {
        if ($amount === null || $amount === '') {
            return '0 VND';
        }
        return number_format($amount, 0, ',', '.') . ' VND';
    }
}

if (!function_exists('formatDate')) {
    function formatDate($date) {
        if ($date === null || $date === '' || $date === '0000-00-00') {
            return 'Chưa xác định';
        }
        $timestamp = strtotime($date);
        if ($timestamp === false) {
            return 'Ngày không hợp lệ';
        }
        return date('d/m/Y', $timestamp);
    }
}

if (!function_exists('formatDateTime')) {
    function formatDateTime($datetime) {
        if ($datetime === null || $datetime === '' || $datetime === '0000-00-00 00:00:00') {
            return 'Chưa xác định';
        }
        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return 'Ngày không hợp lệ';
        }
        return date('d/m/Y H:i', $timestamp);
    }
}
?>
