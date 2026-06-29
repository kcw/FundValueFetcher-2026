<?php
// Define the URL
$url = 'https://www.ezmoney.com.tw/funds/assets/36';

// 建立一個臨時的 Cookie 存放檔案（cURL 需要這個檔案來記憶 Cookie）
$cookie_file = tempnam(sys_get_temp_dir(), 'cookie_');

// Initialize cURL session
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

// 1. 允許 cURL 自動跟隨重新導向
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); 

// 2. 【最關鍵】開啟 Cookie 機制：COOKIEJAR 負責寫入，COOKIEFILE 負責讀取並帶入下一個導向
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie_file);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie_file);

// 3. 模擬真實瀏覽器標頭，避免被防火牆直接封鎖
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'); 

// 額外保險：有些網站會驗證 SSL 憑證，如果本地環境沒有配置好可能會報錯，先跳過驗證
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 程式結束前刪除臨時的 Cookie 檔案，保持系統乾淨
if (file_exists($cookie_file)) {
    @unlink($cookie_file);
}

// Check if the request was successful
if ($http_code == 200) {
    // 停用標準 libxml 錯誤（避免 HTML5 標籤造成 warning）
    libxml_use_internal_errors(true);

    // Parse the HTML content
    $dom = new DOMDocument();
    // 使用 UTF-8 編碼載入 HTML，避免中文亂碼
    $dom->loadHTML('<?xml encoding="UTF-8">' . $response);
    
    $xpath = new DOMXPath($dom);

    // Fetch the table using its ID
    $table = $xpath->query("//table[@id='chartTable4']");

    $table_content = [];

    if ($table->length > 0) {
        // Extract the rows from the table
        $rows = $xpath->query(".//tr", $table->item(0));

        foreach ($rows as $row) {
            // Get columns in each row
            $cols = $xpath->query(".//td", $row);
            $cols_text = [];

            foreach ($cols as $col) {
                // Extract text and trim whitespaces
                $cols_text[] = trim($col->textContent);
            }

            // Avoid adding empty rows
            if (!empty($cols_text)) {
                $table_content[] = $cols_text;
            }
        }
    }

    // 清除 libxml 的錯誤快取
    libxml_clear_errors();

    // Print the extracted table content
    echo "<pre>統一奔騰\n========\n";
    foreach ($table_content as $content) {
       // print_r($content);
        echo "[" . implode(', ', $content) . "]\n";
    }
   echo "</pre>"; 

} else {
    echo "Failed to retrieve data: " . $http_code . "\n";
}
?>
