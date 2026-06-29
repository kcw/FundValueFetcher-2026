<?php
/* Jack , 2025 Sep. for calculating MA10 and MA20 */

if ($argc != 3)
  die("Usage: php countMA1020 <productID> <threshold>" . PHP_EOL);

$productID = $argv[1];
$threshold = trim($argv[2]); // if value/MAx < (100-threshold)% then alert

$MA10Ary = array();
$MA20Ary = array();

$str = file_get_contents("data/" . $productID . ".txt");
$pairs = explode(' ', $str);
$date_array = explode(',', $pairs[0]);
$value_array = explode(',', $pairs[1]);
$count = count($value_array);


// 將日期從 20250825 轉為 2025/08/25
function formatDate($rawDate) {
  return substr($rawDate, 0, 4) . "/" . substr($rawDate, 4, 2) . "/" . substr($rawDate, 6, 2);
}

// 計算 MA10
for ($i = 9; $i < $count; $i++) {
    $sum = 0;
    for ($j = $i - 9; $j <= $i; $j++) {
        $sum += $value_array[$j];
    }
    $MA10Ary[$i] = $sum / 10;
}

// 計算 MA20
for ($i = 19; $i < $count; $i++) {
    $sum = 0;
    for ($j = $i - 19; $j <= $i; $j++) {
        $sum += $value_array[$j];
    }
    $MA20Ary[$i] = $sum / 20;
}

// 顯示表頭
echo "date,value,MA10,MA20,alert" . PHP_EOL;

// 顯示每一筆資料
for ($i = 0; $i < $count; $i++) {
    $date = formatDate($date_array[$i]);  // 20250901 to 2025/09/01 format
    $value = $value_array[$i];
    $ma10 = isset($MA10Ary[$i]) ? number_format($MA10Ary[$i], 2) : '';
    $ma20 = isset($MA20Ary[$i]) ? number_format($MA20Ary[$i], 2) : '';
    $alert = '';

    // 判斷是否為加碼點
    if (isset($MA10Ary[$i]) && (1 - ($value / $MA10Ary[$i])) * 100 > $threshold)
        $alert = '加碼點(MA10)';
    if (isset($MA20Ary[$i]) && (1 - ($value / $MA20Ary[$i])) * 100 > $threshold)
        $alert = ($alert ? $alert . '+' : '') . '加碼點(MA20)';

    echo "$date,$value,$ma10,$ma20,$alert" . PHP_EOL;
}

?>
