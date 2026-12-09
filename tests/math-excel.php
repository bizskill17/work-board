<?php
require_once __DIR__.'/../includes/math-excel.php';
$sheets = [
    ['name'=>'Debtor / Client', 'rows'=>[['Particular','Contact Number','Amount'],['=1+1','0012345678',-12.50],['राम & Sons','+919876543210',20.25],['Total','',7.75]]],
    ['name'=>'Debtor : Client', 'rows'=>[['Particular','Amount'],['Total',0.0]]],
    ['name'=>str_repeat('Long name ',6), 'rows'=>[['Particular','Date','Amount'],['Invoice','09/12/2026',95400.0]]],
];
$xlsx=bb_math_excel_workbook($sheets);
if(substr($xlsx,0,4)!=="PK\x03\x04") throw new Exception('Invalid ZIP signature');
if(strpos($xlsx,'<f>')!==false) throw new Exception('Text became a formula');
if(!empty($argv[1])) file_put_contents($argv[1],$xlsx);
echo "Math Excel workbook generated successfully\n";
