<?php
// TriPay akan mengirim JSON; pastikan Anda memverifikasi signature sesuai dokumen TriPay.
$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);


// Contoh medan (cek di dokumentasi TriPay):
$reference = $payload['reference'] ?? '';
$merchant_ref = $payload['merchant_ref'] ?? '';
$amount = (int)($payload['amount'] ?? 0);
$status = strtoupper($payload['status'] ?? ''); // PAID, UNPAID, EXPIRED
$sign = $payload['signature'] ?? '';


// VALIDASI SIGNATURE (jika TriPay mengirimkan; atau verifikasi ulang via detail API)
// Di banyak gateway, signature callback berbeda formula — sesuaikan!
// Untuk amannya, kita re-check status ke API detail:
$ch = curl_init(TRIPAY_BASE.'/transaction/detail?reference='.rawurlencode($reference));
curl_setopt_array($ch, [
CURLOPT_HTTPHEADER => [ 'Authorization: Bearer '.TRIPAY_API_KEY ],
CURLOPT_RETURNTRANSFER => true,
CURLOPT_TIMEOUT => 15
]);
$res = curl_exec($ch);
curl_close($ch);
$detail = json_decode($res, true);


$confirmed = strtoupper($detail['data']['status'] ?? '') === 'PAID';
$note_name = $detail['data']['order_items'][0]['name'] ?? 'Voucher';
$sku = $detail['data']['order_items'][0]['sku'] ?? '1h-5mb';
$paid_amt = (int)($detail['data']['amount'] ?? 0);


if(!$confirmed){
http_response_code(200);
echo 'IGNORED';
exit;
}


// === Buat voucher di MikroTik ===
$username = 'vch'.substr(md5($merchant_ref),0,8);
$password = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'),0,6);


try{
mk_add_user($username, $password, $sku, $merchant_ref);
}catch(Exception $e){
error_log('MK error: '.$e->getMessage());
}


// === Kirim link autologin (disediakan untuk frontend melalui success polling atau WA) ===
$login_url = build_hotspot_login_url($username, $password);


// Simpan log sederhana (opsional)
file_put_contents(__DIR__.'/../paid.log', date('c').'|'.$merchant_ref.'|'.$reference.'|'.$username.'|'.$password.'|'.$login_url.PHP_EOL, FILE_APPEND);


// (Opsional) Kirim ringkasan ke WhatsApp admin (via wa.me link human-triggered)
$wa_text = rawurlencode("Pembayaran BERHASIL%0ARef: $reference%0AOrder: $merchant_ref%0APaket: $sku%0AUser: $username%0APass: $password%0ALogin: $login_url");
$admin_link = 'https://wa.me/'.ADMIN_WA.'?text='.$wa_text;
file_put_contents(__DIR__.'/../wa_admin_link.txt', $admin_link); // admin dapat membuka link ini.


http_response_code(200);
echo 'OK';