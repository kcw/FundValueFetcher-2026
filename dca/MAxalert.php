<?php
/* Jack , 2025 Sep. 動態計算 MA_x */

if ($argc != 4)
  die("Usage: php countMAx.php <productID> <MA={5,10,20}> <threshold>" . PHP_EOL);

$productID = $argv[1];
$ma_window = intval($argv[2]); // MA週期(5, 10, 20)
$threshold = floatval($argv[3]); // 若 value / MA < (100 - threshold)%，顯示加碼點

$MAAry = array();

// 讀取檔案
$str = file_get_contents("data/" . $productID . ".txt");
$pairs = explode(' ', $str);
$date_array  = explode(',', $pairs[0]);
$value_array = explode(',', $pairs[1]);
$count = count($value_array);

// 將日期從 20250825 轉為 2025/08/25
function formatDate($rawDate) {
  return substr($rawDate, 0, 4) . "/" . substr($rawDate, 4, 2) . "/" . substr($rawDate, 6, 2);
}

// 計算 MAx
for ($i = $ma_window - 1; $i < $count; $i++) {
  $sum = 0;
  for ($j = $i - ($ma_window - 1); $j <= $i; $j++) {
    $sum += $value_array[$j];
  }
  $avg = $sum / $ma_window;
  $MAAry[] = $avg;
}

// 顯示表頭
echo "date,value,MA$ma_window,alert" . PHP_EOL;

// 顯示每一天的值與 MA_x
for ($i = 0; $i < count($MAAry); $i++) {
  $current_index = $i + ($ma_window - 1); // 修正 MA 陣列與原始資料對齊
  $date  = formatDate( $date_array[$current_index] );
  $value = $value_array[$current_index];
  $ma    = $MAAry[$i];
  $alert = "";

  if ((1 - ($value / $ma)) * 100 > $threshold)
    $alert = "加碼點";

  echo $date . "," . $value . "," . round($ma, 2) . ($alert ? "," . $alert : "");
  if ($i < count($MAAry) - 1) echo PHP_EOL; // 根據最後筆資料決定換行
}
?>

