<?php
// Test simple MoMo QR request without database
header('Content-Type: application/json');

function testMoMoQRSimple() {
    $endpoint = "https://test-payment.momo.vn/v2/gateway/api/create";
    
    $partnerCode = 'MOMOBKUN20180529';
    $accessKey = 'klm05TvNBzhg7h7j';
    $secretKey = 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa';
    
    $orderId = 'TEST_' . time();
    $amount = 50000;
    $orderInfo = "Test QR Payment";
    $redirectUrl = "http://" . $_SERVER['HTTP_HOST'] . "/MyFristWebsite/charity/momo_callback.php";
    $ipnUrl = $redirectUrl;
    $extraData = "";
    
    $requestId = time() . "";
    $requestType = "captureWallet"; // QR Code payment
    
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
        'partnerName' => "Test QR",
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
    curl_close($curl);
    
    if ($err) {
        return ['success' => false, 'message' => "cURL Error: " . $err];
    }
    
    $result = json_decode($response, true);
    
    return [
        'success' => true,
        'raw_response' => $response,
        'parsed_response' => $result,
        'request_data' => $data,
        'request_type' => $requestType
    ];
}

echo json_encode(testMoMoQRSimple(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
