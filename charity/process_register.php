<?php
session_start();
require_once '../includes/config.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: event_list.php');
    exit();
}

// Validate required fields
$required_fields = ['event_id', 'full_name', 'email', 'phone'];
$errors = [];

foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = "Vui lòng điền đầy đủ thông tin bắt buộc.";
        break;
    }
}

// Validate email format
if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Email không hợp lệ.";
}

// Validate phone number
if (!empty($_POST['phone']) && !preg_match('/^[0-9]{10,11}$/', $_POST['phone'])) {
    $errors[] = "Số điện thoại không hợp lệ.";
}

if (!empty($errors)) {
    $_SESSION['error_message'] = implode('<br>', $errors);
    header('Location: event_detail.php?id=' . $_POST['event_id']);
    exit();
}

try {
    // Check if event exists and is accepting registrations
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND status = 'active' AND registration_end >= NOW()");
    $stmt->execute([$_POST['event_id']]);
    $event = $stmt->fetch();

    if (!$event) {
        $_SESSION['error_message'] = "Sự kiện không tồn tại hoặc đã hết hạn đăng ký.";
        header('Location: event_list.php');
        exit();
    }

    // Check current registration count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM event_registrations WHERE event_id = ?");
    $stmt->execute([$_POST['event_id']]);
    $current_count = $stmt->fetch()['count'];

    if ($current_count >= $event['max_participants']) {
        $_SESSION['error_message'] = "Sự kiện đã đủ số lượng người tham gia.";
        header('Location: event_detail.php?id=' . $_POST['event_id']);
        exit();
    }

    // Check if user already registered for this event
    $stmt = $pdo->prepare("SELECT id FROM event_registrations WHERE event_id = ? AND email = ?");
    $stmt->execute([$_POST['event_id'], $_POST['email']]);
    if ($stmt->fetch()) {
        $_SESSION['error_message'] = "Bạn đã đăng ký tham gia sự kiện này rồi.";
        header('Location: event_detail.php?id=' . $_POST['event_id']);
        exit();
    }

    // Insert registration
    $stmt = $pdo->prepare("
        INSERT INTO event_registrations (event_id, full_name, email, phone, message, registration_date) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $_POST['event_id'],
        $_POST['full_name'],
        $_POST['email'],
        $_POST['phone'],
        $_POST['message'] ?? null
    ]);

    $_SESSION['success_message'] = "Đăng ký tham gia sự kiện thành công! Chúng tôi sẽ liên hệ với bạn sớm.";
    header('Location: event_detail.php?id=' . $_POST['event_id']);

} catch (PDOException $e) {
    error_log("Registration error: " . $e->getMessage());
    $_SESSION['error_message'] = "Có lỗi xảy ra. Vui lòng thử lại sau.";
    header('Location: event_detail.php?id=' . $_POST['event_id']);
}
?>
