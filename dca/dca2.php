<?php
/* [Jack, 2024 Jan] - dca.php (Dollar Cost Averaging)
   php dca.php <productID> <Recurring Invest Dates> <amount> <startDate> <endDate> <buyBackDate>
   php dca.php acic01 15,20 3000 20230101 20231230 20240101
*/

// dca2 version -  Support multiple recurring investment date

if ($_SERVER["REQUEST_METHOD"] !== "POST") die("NO POST Data!");

  $productID    = trim( $_POST["productID"]    );
  $periodDate   = trim( $_POST["periodDate"]   );
  $periodInvest = trim( $_POST["periodInvest"] );
  
  // 最小異動：處理輸入格式，確保無論有無橫線都能比對
  $startDate    = str_replace('-', '', trim( $_POST["startDate"] ));
  $endDate      = str_replace('-', '', trim( $_POST["endDate"] ));
  $buyBackDate  = str_replace('-', '', trim( $_POST["buyBackDate"] ));

if ( $buyBackDate < $endDate ) { $response = array('productID' => '買回日錯誤'); echo json_encode($response); die(); }
if ( $startDate > $endDate )   { $response = array('productID' => '起終日異常'); echo json_encode($response); die(); }

function enumerateDates($startDate, $endDate, $periodDate)
{ 
  $dates = [];
  $x = explode(',', $periodDate);

  foreach($x as $pDate)
  {
    $currentDate = new DateTime($startDate);
    $endDateObj  = new DateTime($endDate);

    while ($currentDate <= $endDateObj)
    {
      $month = $currentDate->format('m');
      $year  = $currentDate->format('Y');
      $day   = $pDate;

      $lastDayOfMonth = $currentDate->format('t');
      if ($day > $lastDayOfMonth)
        $day = $lastDayOfMonth;

      $date = DateTime::createFromFormat('Y-m-d', "$year-$month-$day");

      if ($date >= $currentDate && $date <= $endDateObj)
        $dates[] = $date->format('Ymd');

      $currentDate->modify('first day of next month');
    }
  }
  sort($dates); // 確保日期排序正確
  return $dates;
}

function getValueByDate($productID, $periodDateAry)
{
  $priceAry = array();

  $str   = file_get_contents( "data/" . $productID . ".txt" );
  $pairs = explode(' ', $str);
  $date_array  = explode(',' , $pairs[0] ); 
  $value_array = explode(',' , $pairs[1] ); 

  foreach ( $periodDateAry as $targetDay )
  {
    $targetDay = str_replace('-', '', $targetDay);
    $found_key = null;

    // 尋找不大於 targetDay 的最後一筆資料索引
    foreach ($date_array as $index => $dateVal) {
      if ($dateVal <= $targetDay) {
        $found_key = $index;
      } else {
        break; // 已超過目標日期，停止搜尋
      }
    }

    if ($found_key !== null) {
      $priceAry[] = $value_array[$found_key];
    } else {
      // 萬一目標日期比資料庫第一筆還早，取第一筆
      $priceAry[] = $value_array[0];
    }
  }
  return $priceAry;
}

function sumPeriodUnit($investValue, $priceAry)
{
  $rtn_units = 0;
  foreach($priceAry as $cost)
    $rtn_units = $rtn_units + ( $investValue/$cost );

  return $rtn_units;
}

$periodDateAry  = enumerateDates($startDate, $endDate, $periodDate);
$periodPriceAry = getValueByDate($productID, $periodDateAry);
$totalUnits     = sumPeriodUnit($periodInvest, $periodPriceAry);

// Buy back 邏輯
$buyBackPriceAry = getValueByDate($productID, array($buyBackDate));

$base   = $periodInvest * count($periodDateAry);
$profit = ($buyBackPriceAry[0] * $totalUnits) - $base;
$ratio  = ($buyBackPriceAry[0] * $totalUnits) / $base;

$response = array
(
  'totalUnits'      => round($totalUnits, 1),
  'buyBackPriceAry' => $buyBackPriceAry,
  'productID'       => $productID,
  'ratio'           => round(($ratio - 1) * 100, 1),
  'profit'          => round($profit, 1),
  'base'            => $base,
  'income'          => round(($buyBackPriceAry[0] * $totalUnits), 1),
  'debug1'          => $periodDateAry,
  'debug2'          => $periodPriceAry
);
echo json_encode($response);
?>
