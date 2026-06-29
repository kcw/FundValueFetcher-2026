<?php
/* Jack, Nov.2025 | WEB/CLI version with Chart.js | Updated: Mar.2026 */

/* ------------------------------------------------------------
   0. 配置：產品清單 (在此對應 中文名 與 代碼)
------------------------------------------------------------ */
$productList = [
  'acdd04' => '安聯台科',
  'acps10' => '統一奔騰',
  'acps02' => '統一黑馬',
  'acic01' => '野村優質',
  'ackh19' => '野村高科',
  'ac0001' => '野村鴻運',
  '0050'   => '元大0050'
  //'acic04' => '野村成長'
];

/* ------------------------------------------------------------
   1. 接收參數（同時支援：CLI 與 URL GET）
------------------------------------------------------------ */

if (php_sapi_name() === 'cli') {
    if ($argc != 3) die("Usage: php renderMA1020_chart.php <productID> <threshold>" . PHP_EOL);
    $productID = $argv[1];
    $threshold = trim($argv[2]);
    $period_m  = 3; 
    $mode = "CLI";
} else {
    if (!isset($_GET['pid']) || !isset($_GET['th']))
        die("<h2>Usage: renderMA1020_chart.php?pid=acdd04&mo=3&th=3</h2>");

    $productID    = trim($_GET['pid']);
    $productID_U  = strtoupper($_GET['pid']);
    $period_m     = isset($_GET['mo']) ? trim($_GET['mo']) : 3;
    $threshold    = trim($_GET['th']);
    $mode = "WEB";
}

/* ------------------------------------------------------------
   2. 安全保護與路徑檢查
------------------------------------------------------------ */
if (!preg_match('/^[A-Za-z0-9_-]+$/', $productID)) die("Invalid productID");

$period_m  = abs((int)$period_m);
$threshold = abs((int)$threshold);

$baseDir = realpath("data");
$dataPath = $baseDir . "/" . $productID . ".txt";
$realPath = realpath($dataPath);

if ($realPath === false || strpos($realPath, $baseDir) !== 0) {
    die("Data file not found: " . $productID . ".txt");
}

/* ------------------------------------------------------------
   3. 讀取與處理資料
------------------------------------------------------------ */
$str = file_get_contents($realPath);
if (!$str) die("Error: Data file is empty.");

$pairs = explode(' ', $str);
$date_array = explode(',', $pairs[0]);
$value_array = explode(',', $pairs[1]);
$count = count($value_array);

function formatDate($rawDate) {
    return substr($rawDate, 0, 4) . "/" . substr($rawDate, 4, 2) . "/" . substr($rawDate, 6, 2);
}

// MA 計算
$MA10Ary = []; $MA20Ary = [];
for ($i = 9; $i < $count; $i++) {
    $sum = 0; for ($j = $i - 9; $j <= $i; $j++) $sum += $value_array[$j];
    $MA10Ary[$i] = $sum / 10;
}
for ($i = 19; $i < $count; $i++) {
    $sum = 0; for ($j = $i - 19; $j <= $i; $j++) $sum += $value_array[$j];
    $MA20Ary[$i] = $sum / 20;
}

// 篩選區間
$chartDates = []; $chartPrices = []; $chartMA10 = []; $chartMA20 = []; $chartAlerts = [];
$lastDateRaw = $date_array[$count - 1];
$cutoffDate = date('Ymd', strtotime("$lastDateRaw -{$period_m} months"));

for ($i = 0; $i < $count; $i++) {
    if ($date_array[$i] < $cutoffDate) continue;
    $value = $value_array[$i];
    $chartDates[] = formatDate($date_array[$i]);
    $chartPrices[] = $value;
    $chartMA10[] = isset($MA10Ary[$i]) ? $MA10Ary[$i] : null;
    $chartMA20[] = isset($MA20Ary[$i]) ? $MA20Ary[$i] : null;

    $alertMsg = '';
    if (isset($MA10Ary[$i]) && (1 - ($value / $MA10Ary[$i])) * 100 > $threshold) $alertMsg = '加碼點(MA10)';
    if (isset($MA20Ary[$i]) && (1 - ($value / $MA20Ary[$i])) * 100 > $threshold)
        $alertMsg = ($alertMsg ? $alertMsg . ' & ' : '') . '加碼點(MA20)';
    $chartAlerts[] = $alertMsg;
}

$jsonDates  = json_encode($chartDates);
$jsonPrices = json_encode($chartPrices);
$jsonMA10   = json_encode($chartMA10);
$jsonMA20   = json_encode($chartMA20);
$jsonAlerts = json_encode($chartAlerts, JSON_UNESCAPED_UNICODE);

/* ------------------------------------------------------------
   4. Web 輸出
------------------------------------------------------------ */
if ($mode === "WEB") {
    // 取得顯示名稱，若清單沒定義則顯示大寫 ID
    // $displayName = isset($productList[$productID]) ? $productList[$productID] : $productID_U;
    $displayName = $productID_U;

echo <<<HTML
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<title>Chart - $displayName</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    body { font-family: 'Microsoft JhengHei', Arial, sans-serif; padding: 20px; background-color: #f8f9fa; }
    /* 恢復原本 75% 寬度 */
    .container { width: 75%; max-width: 1200px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h2 { text-align: center; color: #333; margin-bottom: 10px; }
    
    .subtitle { 
        display: flex; 
        justify-content: center; 
        align-items: center; 
        color: #666; 
        font-size: 14px; 
        margin-top: 0; 
        margin-bottom: 20px;
    }
    
    select#pid_select { 
        font-size: 12px;
        margin-left: 10px; 
        padding: 2px 5px;
        border: 1px solid #ccc;
        border-radius: 4px;
        color: #333;
        background: bisque;
    }
</style>
</head>
<body>

<div class="container">
    <h2>FUND ($displayName)</h2>
    
    <div class="subtitle">
        Threshold: $threshold% | 近${period_m}個月數據 | 
        <select id="pid_select" onchange="switchProduct(this.value)">
HTML;

    foreach ($productList as $id => $name) {
        $selected = ($id === $productID) ? 'selected' : '';
        echo "<option value=\"$id\" $selected>$name</option>";
    }

echo <<<HTML
        </select>
    </div>

    <canvas id="myChart"></canvas>
</div>

<script>
function switchProduct(newPid) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('pid', newPid);
    window.location.search = urlParams.toString();
}

const alertData = $jsonAlerts;
new Chart(document.getElementById('myChart'), {
    type: 'line',
    data: {
        labels: $jsonDates,
        datasets: [
            { label: '淨值', data: $jsonPrices, borderColor: '#777777', backgroundColor: 'rgba(32, 201, 151, 0.1)', borderWidth: 2, tension: 0, pointRadius: 3 },
            { label: 'MA10', data: $jsonMA10, borderColor: '#007bff', borderWidth: 1.5, pointRadius: 0, tension: 0.4 },
            { label: 'MA20', data: $jsonMA20, borderColor: '#dc3545', borderWidth: 1.5, pointRadius: 0, tension: 0.4 }
        ]
    },
    options: {
        // 不設定 responsive 以維持原始 Chart.js 預設比例
        plugins: {
            tooltip: {
                callbacks: {
                    footer: function(tooltipItems) {
                        const index = tooltipItems[0].dataIndex;
                        const msg = alertData[index];
                        return msg ? "⚠ " + msg : "";
                    }
                },
                footerColor: '#ffeb3b',
                backgroundColor: 'rgba(0,0,0,0.8)'
            }
        }
    }
});
</script>
</body>
</html>
HTML;
exit;
}
?>
