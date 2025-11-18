<?php
function sign_tripay($merchant_ref, $amount){
// Signature TriPay umumnya HMAC SHA256: hash_hmac('sha256', merchant_code+merchant_ref+amount, private_key)
$payload = TRIPAY_MERCHANT_CODE . $merchant_ref . $amount;
return hash_hmac('sha256', $payload, TRIPAY_PRIVATE_KEY);
}