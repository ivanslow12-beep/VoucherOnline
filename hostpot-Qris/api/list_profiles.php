<?php
require_once __DIR__.'/../lib/config.php';
require_once __DIR__.'/../lib/mikrotik.php';
header('Content-Type: application/json');

try{
  $rows = mk_list_profiles();
  $out  = [];
  foreach($rows as $r){
    $name = $r['name'] ?? '';
    if(!$name) continue;

    try{
      list($price,$label) = parse_price_and_label_from_profile_name($name);
    }catch(Exception $e){
      // Skip profile yang tidak pakai format _ANGKA
      continue;
    }

    $out[] = [
      'name'   => $name,
      'label'  => $label,                         // contoh: "1jam" -> "1jam" (atau "Paket 1 Jam" kalau mau kustom)
      'price'  => $price,
      'timeout'=> $r['session-timeout'] ?? null,  // info tambahan
      'rate'   => $r['rate-limit'] ?? null
    ];
  }
  echo json_encode(['ok'=>true,'profiles'=>$out]);
}catch(Exception $e){
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
