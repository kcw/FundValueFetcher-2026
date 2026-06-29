<?php
function get_fund_portfolio_data() {
    // --- 設定請求參數 ---
    $url = 'https://tw.allianzgi.com/zh-tw/products-solutions/taiwan-onshore/allianz-global-investors-taiwan-technology-fund/portfolioanalysis';

    // 原始 Cookie 字串
    $cookies_str = 'taiwan#lang=zh-TW; shell#lang=en; ASP.NET_SessionId=q2mm14q2mqjocftlz4ja0uac; FormsAuthKey=1; AllianzGIRoleCookie=d100975e-188a-4957-8c53-7113125192c7; OptanonAlertBoxClosed=2025-11-24T01:43:50.830Z; SC_ANALYTICS_GLOBAL_COOKIE=41a8cccb051b4e8fb4caeb06121612f4|False; BIGipServer~WEB~Allianzgi_Prod_Pool_CD=!4sm9/7sakjlQkI74WPkCCcYowC9YYzFZbxRdERt0afxjcb1LpHnXFouoN4GFWu9zTgFZ2pY3R3ukC3E=; BIGipServerEU_EXT_WEB_prod_allianzgi_com_443_pool=!Jgbqe5/b8Wrc711Ved/3B2Rb+MP3qwp0sOte6a19+J+QrJmUr7nSYnLlIz7Myzb3OzPs70fDyJQvQHI=; TS01109f94=01078afba576cdaeef2ff01235db6206d0a33efd524489916c11a6293017152ce92ea98ca8b7278a1a8a9cf5a35e68a98ef60616526e057fd527867214972232669d6f8a1fd0366f89b5afdc773cb59552bbbcd08bbc8aa4e4188b593517f7af0c00887b6e36ed8f44b5a1cfd4e8db5b4bf981a95d65be0ea9dfcf560b002ea97fa73c5f3c45b24e29e74d8fada8c988d0f2e6eab94027f2ad3b0fbd1a147b971c9e71f3b38a94e4a5d4ad792ac08c916e3e2f7cad864191cf3d1616465e51ff2a7013d1d4; OptanonConsent=isIABGlobal=false&datestamp=Mon+Nov+24+2025+09%3A54%3A20+GMT%2B0800+(%E5%8F%B0%E5%8C%97%E6%A8%99%E6%BA%96%E6%99%82%E9%96%93)&version=6.31.0&hosts=&landingPath=NotLandingPage&groups=1%3A1%2C2%3A1%2C4%3A1%2C3%3A1&geolocation=%3B&AwaitingReconsent=false';

    // 設定 Headers 陣列 (注意：PHP cURL 設定標頭是用 "Key: Value" 格式的字串陣列)
    $headers = [
        'accept: */*',
        'accept-language: zh-TW,zh;q=0.9,en-US;q=0.8,en;q=0.7',
        'cache-control: no-cache',
        'pragma: no-cache',
        'referer: https://tw.allianzgi.com/zh-tw/products-solutions/taiwan-onshore/allianz-global-investors-taiwan-technology-fund?nav=portfolioanalysis',
        'sec-fetch-dest: empty',
        'sec-fetch-mode: cors',
        'sec-fetch-site: same-origin',
        'x-requested-with: XMLHttpRequest'
    ];

    // Initialize cURL session
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    
    // 注入 Cookies 與 Headers
    curl_setopt($ch, CURLOPT_COOKIE, $cookies_str);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36');

    // 關閉 SSL 驗證，避免本地因憑證過舊而連線失敗
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // --- 執行請求並解析資料 ---
    if ($http_code == 200) {
        libxml_use_internal_errors(true);

        $dom = new DOMDocument();
        // 加上 XML UTF-8 宣告防止中文變亂碼
        $dom->loadHTML('<?xml encoding="UTF-8">' . $response);
        $xpath = new DOMXPath($dom);

        // 尋找目標表格容器 (根據 data-table-filter-container="AP_BD_MIT")
        $container_query = $xpath->query("//div[@data-table-filter-container='AP_BD_MIT']");
        
        if ($container_query->length === 0) {
            echo "⚠️ 找不到目標表格容器 (AP_BD_MIT)，可能網站結構已改變、或是您的 Cookies 已過期被擋。\n";
            return;
        }
        $table_container = $container_query->item(0);

        // 尋找目標表格 (<table>)
        $table_query = $xpath->query(".//table", $table_container);
        if ($table_query->length === 0) {
            echo "⚠️ 找到容器但找不到目標表格 (<table>)。\n";
            return;
        }
        $table = $table_query->item(0);

        // 提取資料日期 (找尋含有 data-switch-content 屬性的 div)
        $date_query = $xpath->query(".//div[@data-switch-content]", $table_container);
        $data_date = ($date_query->length > 0) ? $date_query->item(0)->getAttribute('data-switch-content') : '資料日期 N/A';

        // 提取表頭 (Headers)
        $headers_list = [];
        $header_cells = $xpath->query(".//thead//th", $table);
        foreach ($header_cells as $cell) {
            $text_node = $xpath->query(".//span[contains(@class, 'c-table__text')]", $cell);
            if ($text_node->length > 0) {
                $headers_list[] = trim($text_node->item(0)->textContent);
            }
        }

        // 提取表格內容 (Rows)
        $data_rows = [];
        // 尋找所有具有 js-fund-table-items class 的 tr 資料列
        $rows = $xpath->query(".//tbody//tr[contains(@class, 'js-fund-table-items')]", $table);

        foreach ($rows as $row) {
            // 尋找所有具有 c-table--key-value class 的 th 或 td 標籤
            $cells = $xpath->query(".//*[(self::th or self::td) and contains(@class, 'c-table--key-value')]", $row);
            
            if ($cells->length === count($headers_list)) {
                $row_data = [];
                foreach ($cells as $cell) {
                    $text_node = $xpath->query(".//span[contains(@class, 'c-table__text')]", $cell);
                    if ($text_node->length > 0) {
                        $row_data[] = trim($text_node->item(0)->textContent);
                    }
                }
                $data_rows[] = $row_data;
            }
        }

        libxml_clear_errors();

        // --- 精簡輸出結果 ---
        echo "--- " . $data_date . " ---\n";
        
        if (!empty($data_rows)) {
            // 先印出表頭
            echo "[" . implode(', ', $headers_list) . "]\n";
            
            // 再依序印出每一行資料 (格式如：[股票名稱, 持股比率])
            foreach ($data_rows as $row) {
                echo "[" . implode(', ', $row) . "]\n";
            }
        } else {
            echo "NO DATA\n";
        }

    } else {
        echo "❌ HTTP 錯誤發生，狀態碼: " . $http_code . "\n";
        echo "請檢查您的 Cookies 或 Headers 是否在瀏覽器中已經更新過期。\n";
    }
}

// 執行主要函數
echo "<pre>安聯台灣科技\n";
get_fund_portfolio_data();
echo "</pre>";
?>
