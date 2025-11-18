<?php
require_once __DIR__.'/../lib/config.php';
require_once __DIR__.'/../lib/utils.php';


if($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['error'=>'Method not allowed'],405);
$ref = $_GET['reference'] ?? '';
if(!$ref) json_out(['error'=>'reference kosong'],422);


$ch = curl_init(TRIPAY_BASE.'/transaction/detail?reference='.rawurlencode($ref));
curl_setopt_array($ch, [
CURLOPT_HTTPHEADER => [ 'Authorization: Bearer '.TRIPAY_API_KEY ],
CURLOPT_RETURNTRANSFER => true,
CURLOPT_TIMEOUT => 15
]);
$res = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);


if($err) json_out(['error'=>$err],500);
$data = json_decode($res, true);


$status = $data['data']['status'] ?? 'UNPAID';
json_out(['status'=>$status, 'raw'=>$data['data'] ?? null]);