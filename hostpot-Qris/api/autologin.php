<?php
require_once __DIR__.'/../lib/config.php';
require_once __DIR__.'/../lib/utils.php';


if($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['error'=>'Method not allowed'],405);
$reference = $_GET['reference'] ?? '';
if(!$reference) json_out(['error'=>'reference kosong'],422);


$lines = @file(__DIR__.'/../paid.log');
$login = null;
if($lines){
foreach(array_reverse($lines) as $ln){
$parts = explode('|',$ln);
if(count($parts)>=6){
// time|merchant_ref|reference|user|pass|login_url
if(trim($parts[2]) === $reference){
$login = trim($parts[5]);
break;
}
}
}
}
if(!$login) json_out(['found'=>false]);
json_out(['found'=>true,'login_url'=>$login]);