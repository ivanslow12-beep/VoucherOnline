<?php
function uuidv4(){
$data = random_bytes(16);
$data[6] = chr(ord($data[6]) & 0x0f | 0x40);
$data[8] = chr(ord($data[8]) & 0x3f | 0x80);
return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}


function json_out($arr, $code = 200){
http_response_code($code);
header('Content-Type: application/json');
echo json_encode($arr);
exit;
}


function is_internal_auth(){
$hdr = $_SERVER['HTTP_X_INTERNAL_TOKEN'] ?? '';
return hash_equals(INTERNAL_TOKEN, $hdr);
}