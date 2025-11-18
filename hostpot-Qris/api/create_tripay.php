<?php
require_once __DIR__.'/../lib/config.php';
require_once __DIR__.'/../lib/mikrotik.php';
require_once __DIR__.'/../lib/utils.php';

if($_SERVER['REQUEST_METHOD']!=='POST') json_out(['error'=>'Method not allowed'],405);
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$fullname = trim($input['fullname'] ?? '');
$phone    = preg_replace('/\\D+/', '', $input['phone'] ?? '');
$profile  = $input['profile'] ?? '';

if(!$fullname || !$phone || !$profile){ json_out(['error'=>'Data tidak lengkap'],422); }

// Ambil harga & label resmi dari MikroTik
try{ list($amount,$label) = find_profile_price_and_label($profile);}catch(Exception $e){ json_out(['error'=>$e->getMessage()],422); }

// Buat merchant_ref (unik)
$merchant_ref = 'INV-'.date('YmdHis').'-'.substr(bin2hex(random_bytes(4)),0,8);

// Signature (contoh — sesuaikan rumus TriPay jika berbeda)
$payload = [
  'method'        => 'QRIS',
  'merchant_ref'  => $merchant_ref,
  'amount'        => $amount,
  'customer_name' => $fullname,
  'customer_phone'=> $phone,
  'order_items'   => [[ 'sku'=>$profile, 'name'=>$label, 'price'=>$amount, 'quantity'=>1 ]],
  'callback_url'  => CALLBACK_URL,
  'signature'     => hash_hmac('sha256', TRIPAY_MERCHANT_CODE.$merchant_ref.$amount, TRIPAY_PRIVATE_KEY)
];

$ch = curl_init(TRIPAY_BASE.'/transaction/create');
curl_setopt_array($ch,[
  CURLOPT_HTTPHEADER => ['Content-Type: application/json','Authorization: Bearer '.TRIPAY_API_KEY],
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => json_encode($payload),
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 20
]);
$res = curl_exec($ch); curl_close($ch);
$data = json_decode($res,true);

if(!($data['success']??false)) json_out(['error'=>'Tripay create failed','raw'=>$data],500);

$trx = $data['data'] ?? [];
json_out([
  'ok'=>true,
  'merchant_ref'=>$merchant_ref,
  'reference'=>$trx['reference']??null,
  'qr_url'=>$trx['qr_url']??null,
  'qr_image'=>$trx['qr_image']??null,
  'pay_url'=>$trx['pay_url']??null,
  'expired'=>$trx['expired_time']??null
]);
