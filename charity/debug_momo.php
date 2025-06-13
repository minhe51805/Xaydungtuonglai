<?php
require_once '../includes/config.php';

// Test MoMo QR Payment
function testMoMoQRPayment() {
    $endpoint = "https://test-payment.momo.vn/v2/gateway/api/create";
    
    $partnerCode = 'MOMOBKUN20180529';
    $accessKey = 'klm05TvNBzhg7h7j';
    $secretKey = 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa';
    
    $orderId = 'TEST_QR_' . time();
    $amount = 50000;
    $orderInfo = "Test QR Code Payment";
    $redirectUrl = "http://" . $_SERVER['HTTP_HOST'] . "/MyFristWebsite/charity/momo_callback.php";
    $ipnUrl = $redirectUrl;
    $extraData = json_encode(['test' => true]);
    
    $requestId = time() . "";
    $requestType = "captureWallet"; // QR Code payment method
    
    echo "<h2>MoMo QR Test Configuration:</h2>";
    echo "<strong>Request Type:</strong> " . $requestType . " (QR Code)<br>";
    echo "<strong>Order ID:</strong> " . $orderId . "<br>";
    echo "<strong>Amount:</strong> " . number_format($amount) . " VND<br><br>";
    
    // Create signature
    $rawHash = "accessKey=" . $accessKey . 
               "&amount=" . $amount . 
               "&extraData=" . $extraData . 
               "&ipnUrl=" . $ipnUrl . 
               "&orderId=" . $orderId . 
               "&orderInfo=" . $orderInfo . 
               "&partnerCode=" . $partnerCode . 
               "&redirectUrl=" . $redirectUrl . 
               "&requestId=" . $requestId . 
               "&requestType=" . $requestType;
    
    $signature = hash_hmac("sha256", $rawHash, $secretKey);
    
    $data = [
        'partnerCode' => $partnerCode,
        'partnerName' => "CONVOI Charity Test",
        'storeId' => "MomoTestStore",
        'requestId' => $requestId,
        'amount' => $amount,
        'orderId' => $orderId,
        'orderInfo' => $orderInfo,
        'redirectUrl' => $redirectUrl,
        'ipnUrl' => $ipnUrl,
        'lang' => 'vi',
        'extraData' => $extraData,
        'requestType' => $requestType,
        'signature' => $signature
    ];
    
    echo "<h3>Request Data:</h3>";
    echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $endpoint,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($data))
        ]
    ]);
    
    $response = curl_exec($curl);
    $err = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    echo "<h3>cURL Info:</h3>";
    echo "<strong>HTTP Code:</strong> " . $httpCode . "<br>";
    if ($err) {
        echo "<strong>cURL Error:</strong> " . $err . "<br>";
    }
    
    echo "<h3>MoMo Response:</h3>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    
    $result = json_decode($response, true);
    if ($result) {
        echo "<h3>Parsed Response:</h3>";
        echo "<pre>" . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
        
        if (isset($result['resultCode'])) {
            echo "<h3>Result Analysis:</h3>";
            echo "<strong>Result Code:</strong> " . $result['resultCode'] . "<br>";
            echo "<strong>Message:</strong> " . ($result['message'] ?? 'N/A') . "<br>";
            
            if ($result['resultCode'] == 0) {
                echo "<span style='color: green;'>✅ Success! QR Payment URL generated.</span><br>";
                if (isset($result['payUrl'])) {
                    echo "<a href='" . $result['payUrl'] . "' target='_blank'>Test Payment URL</a>";
                }
            } else {
                echo "<span style='color: red;'>❌ Error: " . ($result['message'] ?? 'Unknown error') . "</span>";
            }
        }
    }
}

// Test database connection
echo "<h1>MoMo QR Payment Debug</h1>";

try {
    $pdo->query("SELECT 1");
    echo "<span style='color: green;'>✅ Database connection OK</span><br><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</span><br><br>";
}

// Test donations table
try {
    $stmt = $pdo->query("DESCRIBE donations");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<h3>Donations Table Columns:</h3>";
    echo "<pre>" . implode("\n", $columns) . "</pre>";
} catch (Exception $e) {
    echo "<span style='color: red;'>❌ Donations table error: " . $e->getMessage() . "</span><br><br>";
}

// Test MoMo payment
testMoMoQRPayment();
?>
