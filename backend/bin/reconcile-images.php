<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

$root=dirname(__DIR__);
$directory=$root.'/storage/uploads/ocorrencias';
$expected=[];
foreach (database()->query('SELECT caminho FROM fotos') as $row) { $expected[$root.'/'.$row['caminho']]=true; }
$missing=[]; foreach ($expected as $path=>$_) { if (!is_file($path)) { $missing[]=str_replace($root.'/','',$path); } }
$orphan=[]; foreach (glob($directory.'/*.webp') ?: [] as $path) { if (!isset($expected[$path])) { $orphan[]=basename($path); } }
$temporary=array_map('basename',glob($root.'/storage/tmp/vigi-webp-*') ?: []);
if (in_array('--quarantine-orphans',$argv,true) && ($orphan || $temporary)) {
    $quarantine=$root.'/storage/tmp/quarantine';
    if (!is_dir($quarantine)) { mkdir($quarantine,0770,true); }
    foreach ($orphan as $name) { rename($directory.'/'.$name,$quarantine.'/'.bin2hex(random_bytes(4)).'-'.$name); }
    foreach ($temporary as $name) { rename($root.'/storage/tmp/'.$name,$quarantine.'/'.bin2hex(random_bytes(4)).'-'.$name); }
}
echo json_encode(['missing'=>$missing,'orphan'=>$orphan,'temporary'=>$temporary,'quarantined'=>in_array('--quarantine-orphans',$argv,true)],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),"\n";
exit(($missing || $orphan || $temporary) ? 1 : 0);
