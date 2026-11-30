<?php
/**
 * INTEGRATED SYSTEM TEST
 * This uses the exact logic that worked in your previous test.
 */

// 1. SETTINGS
$api_token = '2589|RsHJUJxjWDaexs06NuS2I9uuH6Xov8evwEAoDsa4d9b273f1'; 
$url = "https://dashboard.philsms.com/api/v3/sms/send";

// 2. SIMULATED DATA (Like what comes from your database)
$driver_phone = '09272078082'; 
$driver_name  = 'Ian Jude';
$plate_no     = 'FAB 3299';
$bay_slot     = '1';

// 3. THE EXACT NUMBER FORMATTING THAT WORKED
if (substr($driver_phone, 0, 1) === '0') {
    $formatted_number = '+63' . substr($driver_phone, 1);
} else {
    $formatted_number = $driver_phone;
}

// 4. CONSTRUCT THE MESSAGE
$message = "PILADRIVE: Hello $driver_name ($plate_no)! It's your turn. Please proceed to Loading Bay $bay_slot now.";

// 5. PREPARE PAYLOAD
$data = [
    'recipient' => $formatted_number,
    'sender_id' => 'PhilSMS', 
    'type'      => 'plain',
    'message'   => $message 
];

// 6. EXECUTE
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer " . $api_token,
    "Content-Type: application/json",
    "Accept: application/json"
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// DISPLAY RESULTS
echo "<h2>Integrated System Test</h2>";
echo "<b>Sent To:</b> $formatted_number<br>";
echo "<b>Message:</b> $message<br><br>";

echo "<b>Server Response:</b>";
echo "<pre style='background:#f4f4f4; padding:15px; border:1px solid #ccc;'>" . htmlspecialchars($response) . "</pre>";

$res = json_decode($response, true);
if (isset($res['status']) && $res['status'] === 'success') {
    echo "<h3 style='color:green;'>SUCCESS! Use this logic in your main app.</h3>";
} else {
    echo "<h3 style='color:red;'>FAILED. Compare this exactly to your hardcoded test.</h3>";
}
?>