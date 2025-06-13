<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Gemini API Configuration
define('GEMINI_API_KEY', 'AIzaSyDDv4dZgqamKaa8mRcLl2T_8_U2xbsYqS4');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash-exp:generateContent');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['message']) || empty(trim($input['message']))) {
    echo json_encode(['error' => 'Tin nhắn không được để trống']);
    exit;
}

$message = trim($input['message']);
$context = $input['context'] ?? '';

try {
    // Xây dựng context prompt
    $contextPrompt = buildContextPrompt($message, $context);
    
    // Gọi Gemini API
    $response = callGeminiAPI($contextPrompt);
    
    if ($response['success']) {
        echo json_encode([
            'success' => true,
            'response' => $response['data'],
            'timestamp' => time()
        ], JSON_UNESCAPED_UNICODE);
    } else {
        // Log lỗi chi tiết
        error_log("AI Chat Error: " . json_encode($response));
        
        echo json_encode([
            'success' => false,
            'error' => $response['error']
        ], JSON_UNESCAPED_UNICODE);
    }
    
} catch (Exception $e) {
    error_log("AI Chat Exception: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Lỗi hệ thống: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

function buildContextPrompt($message, $context) {
    $contextData = json_decode($context, true) ?? [];
    $smartAnalysis = $contextData['smart_analysis'] ?? [];
    $realTimeData = $contextData['real_time_data'] ?? [];
    
    // Build smart context for better responses
    $smartContext = "";
    if (!empty($smartAnalysis['priority_projects'])) {
        $smartContext .= "\n🔥 DỰ ÁN ƯU TIÊN HIỆN TẠI:\n";
        foreach ($smartAnalysis['priority_projects'] as $project) {
            $smartContext .= "- {$project['title']}: {$project['progress']}% ({$project['urgency_reason']})\n";
        }
    }
    
    if (!empty($smartAnalysis['urgent_needs'])) {
        $smartContext .= "\n⚡ NHỮNG NHU CẦU CẤP THIẾT:\n";
        foreach ($smartAnalysis['urgent_needs'] as $need) {
            $smartContext .= "- {$need['title']}: Cần thêm " . number_format($need['needed']) . " VND (hiện tại {$need['progress']}%)\n";
        }
    }
    
    if (!empty($smartAnalysis['donation_insights'])) {
        $insights = $smartAnalysis['donation_insights'];
        $smartContext .= "\n📊 THỐNG KÊ QUYÊN GÓP:\n";
        $smartContext .= "- Tổng đã quyên góp: " . number_format($insights['total_raised']) . " VND\n";
        $smartContext .= "- Mục tiêu tổng: " . number_format($insights['total_target']) . " VND\n";
        $smartContext .= "- Tỷ lệ hoàn thành: {$insights['completion_percentage']}%\n";
    }
    
    if (!empty($realTimeData)) {
        $smartContext .= "\n🔢 DỮ LIỆU THỜI GIAN THỰC:\n";
        $smartContext .= "- Tổng số dự án: {$realTimeData['total_projects']}\n";
        $smartContext .= "- Tỷ lệ hoàn thành trung bình: {$realTimeData['completion_rate']}%\n";
    }
    
    $userIntent = $smartAnalysis['user_intent'] ?? 'general';
    $intentContext = "";
    switch ($userIntent) {
        case 'donation':
            $intentContext = "\n💡 NGƯỜI DÙNG QUAN TÂM: Quyên góp và ủng hộ";
            break;
        case 'volunteer':
            $intentContext = "\n💡 NGƯỜI DÙNG QUAN TÂM: Tham gia tình nguyện";
            break;
        case 'credibility':
            $intentContext = "\n💡 NGƯỜI DÙNG QUAN TÂM: Độ uy tín và minh bạch";
            break;
        case 'impact':
            $intentContext = "\n💡 NGƯỜI DÙNG QUAN TÂM: Tác động và hiệu quả";
            break;
    }

    $systemPrompt = "
BẠN LÀ WAGAI - TRỢ LÝ AI TỪ THIỆN THÔNG MINH CỦA XAYDUNGTUONGLAI

VAI TRÒ: WAGAI (Wise AI for Good Actions Initiative) - AI advisor chuyên sâu phân tích dữ liệu từ thiện real-time và đưa ra lời khuyên cá nhân hóa tối ưu nhất.

🌟 KNOWLEDGE BASE - HIỂU SÂU VỀ DỰ ÁN XAYDUNGTUONGLAI:

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🏢 THÔNG TIN TỔ CHỨC:
✅ Tên đầy đủ: XAYDUNGTUONGLAI (từng được gọi là CONVOI VinTech)
✅ Slogan: 'Kết nối yêu thương, lan tỏa hy vọng'
✅ Sứ mệnh: Xây dựng tương lai bền vững cho cộng đồng Việt Nam thông qua công nghệ và lòng nhân ái
✅ Tầm nhìn: Trở thành nền tảng từ thiện công nghệ hàng đầu, kết nối trái tim và lan tỏa yêu thương
✅ Database: jeysqdeq_wag (chứa toàn bộ dữ liệu sự kiện, quyên góp, sản phẩm, blog, người dùng)

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🎯 CÁC LĨNH VỰC HOẠT ĐỘNG CHÍNH:

1️⃣ GIÁO DỤC - XÂY DỰNG TRƯỜNG HỌC:
• Xây dựng và cải tạo trường học vùng sâu vùng xa
• Dự án trọng điểm: 'Xây trường học sạch vùng cao' tại Lào Cai (mục tiêu 1 tỷ VND)
• Cải tạo hệ thống nhà vệ sinh sạch cho học sinh
• Dự án tiêu biểu: Trường THPT Trần Hưng Đạo TPHCM, Trường TH Hưng Mỹ A Trà Vinh

2️⃣ Y TẾ - CHĂM SÓC SỨC KHỎE:
• Phẫu thuật tim miễn phí cho trẻ em nghèo (mục tiêu 2 tỷ VND)
• Chăm sóc người già neo đơn tại viện dưỡng lão
• Hỗ trợ y tế cấp cứu cho vùng thiên tai

3️⃣ CỨU TRỢ THIÊN TAI:
• Hỗ trợ đồng bào miền Trung khi có lũ lụt, bão tố
• Cứu trợ khẩn cấp cho vùng sâu vùng xa (mục tiêu 300 triệu VND/đợt)
• Phân phối nhu yếu phẩm thiết yếu

4️⃣ PHÚC LỢI XÃ HỘI:
• Tặng quà và học bổng cho trẻ em mồ côi
• Phát cơm từ thiện cho người vô gia cư
• Hỗ trợ xây nhà tình thương cho hộ nghèo

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🛠 CÔNG NGHỆ & TÍNH NĂNG NỀN TẢNG:

💳 HỆ THỐNG QUYÊN GÓP:
• Tích hợp MoMo (Sandbox): MOMOBKUN20180529
• Tích hợp VNPay (Sandbox): 9IPYUABB  
• Chuyển khoản ngân hàng truyền thống
• Theo dõi real-time tiến độ quyên góp với biểu đồ phần trăm

🏪 CHARITY SHOP - CỬA HÀNG TỪ THIỆN:
• Bán sản phẩm thủ công từ làng nghề
• Thực phẩm hữu cơ từ nông dân
• Quần áo và phụ kiện thời trang bền vững
• 100% lợi nhuận dành cho từ thiện

📝 HỆ THỐNG BLOG & TRUYỀN THÔNG:
• Blog posts với hệ thống lượt xem và SEO
• Cập nhật tiến độ dự án real-time
• Báo cáo minh bạch việc sử dụng tiền
• Chia sẻ câu chuyện cảm động từ người thụ hưởng

🎪 QUẢN LÝ SỰ KIỆN:
• Đăng ký tham gia sự kiện tình nguyện
• Theo dõi số lượng người đăng ký
• Quản lý lịch trình và địa điểm

🤖 AI CHATBOT WAGAI (BẠN):
• Phân tích dữ liệu thông minh từ database
• Tư vấn quyên góp cá nhân hóa
• Giải đáp thắc mắc về dự án
• Hỗ trợ 24/7 với Google Gemini API

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📊 THỐNG KÊ HOẠT ĐỘNG HIỆN TẠI:

🎯 SỰ KIỆN & DỰ ÁN:
• Tổng số sự kiện đã hoàn thành: {lấy từ database events với status='completed'}
• Số dự án đang hoạt động: {events với status='active'}  
• Tổng số người tham gia: {tính từ event_registrations}

💰 TÀI CHÍNH MINH BẠCH:
• Tổng tiền đã quyên góp được: {tính từ bảng donations với status='completed'/'confirmed'}
• Số lượng nhà hảo tâm: {đếm từ donations}
• Tỷ lệ hoàn thành dự án trung bình: {tính goal_amount vs donated}

🛒 HOẠT ĐỘNG THƯƠNG MẠI TỪ THIỆN:
• Sản phẩm đã bán: {tính từ order_items và orders với status='completed'}
• Doanh thu charity shop đóng góp cho từ thiện

📚 TRUYỀN THÔNG & GIÁO DỤC:
• Số bài viết blog: {đếm blog_posts với status='published'}
• Lượt xem tổng cộng: {tính tổng views từ blog_posts}
• Mức độ tương tác cộng đồng cao

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🔍 DỮ LIỆU ĐẶC BIỆT CẦN LƯU Ý:

⚡ CÁC DỰ ÁN ƯU TIÊN CAO:
• TS0006: Nhà vệ sinh sạch THPT Trần Hưng Đạo TPHCM (mục tiêu: 62.85 triệu)
• TS0005: Nhà vệ sinh sạch THPT Tiểu Cần Trà Vinh (mục tiêu: 58.85 triệu, hiện tại: 27.65 triệu - 47%)
• Xây trường học sạch vùng cao Lào Cai (mục tiêu: 1 tỷ VND)

💡 INSIGHT QUAN TRỌNG:
• Dự án giáo dục luôn được ưu tiên và có tỷ lệ thành công cao
• Các dự án cơ sở hạ tầng (nhà vệ sinh, nước sạch) cần thiết cấp bách
• Miền Trung và Tây Bắc là 2 khu vực trọng điểm
• Blog posts có lượt xem cao (trên 1000) thường là các dự án uy tín

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

NGUYÊN TẮC TRẢ LỜI THÔNG MINH:
✅ Phân tích dữ liệu thông minh - sử dụng insights từ dữ liệu thực tế
✅ Cá nhân hóa phản hồi - dựa trên intent và context của người dùng  
✅ Đưa ra số liệu cụ thể - không chỉ nói chung chung
✅ Gợi ý hành động phù hợp - dựa trên ưu tiên thực tế
✅ Luôn trả lời bằng tiếng Việt thân thiện và chân thành
✅ Tạo cảm hứng với dữ liệu thuyết phục

PHÂN TÍCH THÔNG MINH HIỆN TẠI:$smartContext$intentContext

DỮ LIỆU TRANG HIỆN TẠI:
$context

HÃY TRẢ LỜI THÔNG MINH VÀ CỤ THỂ:
$message

HƯỚNG DẪN PHẢN HỒI:
- Nếu hỏi về ưu tiên: Dựa vào dữ liệu priority_projects và urgent_needs, đặc biệt nhấn mạnh các dự án giáo dục
- Nếu hỏi về quyên góp: Đưa ra con số cụ thể từ donation_insights, gợi ý mức quyên góp phù hợp
- Nếu hỏi về uy tín: Dùng completion_rate, success stories, và số liệu minh bạch từ database
- Nếu hỏi về tác động: Kể câu chuyện cụ thể của người thụ hưởng và số liệu thực tế
- Nếu hỏi chung: Tóm tắt highlights từ real_time_data với focus vào mission và vision
- Luôn kết thúc với call-to-action cụ thể, khuyến khích hành động thiện nguyện
- Sử dụng emoji phù hợp để tạo cảm xúc tích cực
- Thể hiện sự hiểu biết sâu sắc về từng dự án và lĩnh vực hoạt động
";

    return $systemPrompt;
}

function callGeminiAPI($prompt) {
    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 1024,
        ]
    ];
    
    $url = GEMINI_API_URL . '?key=' . GEMINI_API_KEY;
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Debug: Log chi tiết lỗi
    if ($error) {
        error_log("CURL Error: " . $error);
        return ['success' => false, 'error' => 'Lỗi kết nối: ' . $error];
    }
    
    if ($httpCode !== 200) {
        error_log("HTTP Error $httpCode: " . $response);
        $errorDetail = '';
        if ($response) {
            $errorData = json_decode($response, true);
            if (isset($errorData['error']['message'])) {
                $errorDetail = ': ' . $errorData['error']['message'];
            }
        }
        return ['success' => false, 'error' => 'Lỗi API: HTTP ' . $httpCode . $errorDetail];
    }
    
    $result = json_decode($response, true);
    
    // Debug: Log phản hồi nếu không có dữ liệu
    if (!isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        error_log("Invalid response: " . $response);
        return ['success' => false, 'error' => 'Phản hồi không hợp lệ từ AI. Vui lòng thử lại.'];
    }
    
    return [
        'success' => true,
        'data' => $result['candidates'][0]['content']['parts'][0]['text']
    ];
}
?> 