<?php
function mt_rest($path, $method='GET', $body=null){
  $url = rtrim(MT_BASE_URL,'/').'/rest/'.ltrim($path,'/');
  $ch  = curl_init($url);
  $opts = [
    CURLOPT_USERPWD => MT_USER.':'.MT_PASS,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_CUSTOMREQUEST => $method
  ];
  if($body!==null){
    $opts[CURLOPT_HTTPHEADER] = ['Content-Type: application/json'];
    $opts[CURLOPT_POSTFIELDS] = json_encode($body);
  }
  curl_setopt_array($ch, $opts);
  $res  = curl_exec($ch);
  $err  = curl_error($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if($err || $code>=400){
    throw new Exception('REST error('.$code.'): '.($err?:$res));
  }
  return json_decode($res, true);
}

// List semua user profile hotspot
function mk_list_profiles(){
  return mt_rest('ip/hotspot/user/profile','GET');
}

// Ambil [harga, label] dari nama profile: "apa_saja_12345" -> price=12345, label="apa saja"
function parse_price_and_label_from_profile_name($profileName){
  // Ambil angka setelah underscore terakhir
  if(!preg_match('/_(\d+)$/', $profileName, $m)){
    throw new Exception('Nama profile tidak mengandung harga dengan format _ANGKA: '.$profileName);
  }
  $price = (int)$m[1];
  // Label: buang suffix _ANGKA, ganti -/_ jadi spasi, kapitalisasi ringan
  $labelRaw = preg_replace('/_(\d+)$/','', $profileName);
  $label    = ucwords(str_replace(['-','_'],' ', $labelRaw));
  return [$price, $label];
}

// Dipakai server-side saat create transaksi
function find_profile_price_and_label($profileName){
  // (opsional) validasi profile memang ada
  $rows = mk_list_profiles();
  $exists = false;
  foreach($rows as $r){ if(($r['name']??'') === $profileName){ $exists = true; break; } }
  if(!$exists) throw new Exception('Profile tidak ditemukan di router: '.$profileName);
  return parse_price_and_label_from_profile_name($profileName);
}

// Buat user hotspot (voucher) – tetap sama
function mk_add_user($name, $password, $profile, $comment=''){
  return mt_rest('ip/hotspot/user','POST', [
    'name'=>$name,'password'=>$password,'profile'=>$profile,'comment'=>$comment
  ]);
}

function build_hotspot_login_url($username, $password){
  return rtrim(HOTSPOT_HOST,'/').HOTSPOT_LOGIN_PATH.'?username='.rawurlencode($username).'&password='.rawurlencode($password);
}