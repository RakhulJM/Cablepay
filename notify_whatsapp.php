<?php
function sendWhatsappWithUltraMsg($to_number, $message) {
    $instance_id = 'instance150634'; // e.g. instance9971
    $token = 'pcgs9yhhd9vnndkm'; // e.g. abcd1234xyz

    $url = "https://api.ultramsg.com/$instance_id/messages/chat";
    $data = [
        'token' => $token,
        'to'    => $to_number, // Format: 91XXXXXXXXXX (no plus)
        'body'  => $message
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}
?>
