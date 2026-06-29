<?php
$url = "https://histock.tw/index-tw/FIMTX";

// 用 @ 抑制錯誤，避免噴出警告
$html = @file_get_contents($url);

if ($html === false)
  die("無法取得網頁內容");

$dom = new DOMDocument();
libxml_use_internal_errors(true);
$dom->loadHTML($html);
libxml_clear_errors();

$xpath       = new DOMXPath($dom);
$priceNode   = $xpath->query("//span[@id='Price1_lbTPrice']");
$changeNode  = $xpath->query("//span[@id='Price1_lbTChange']");
$percentNode = $xpath->query("//span[@id='Price1_lbTPercent']");

if ($priceNode->length > 0 && $changeNode->length > 0 && $percentNode->length > 0)
{
    $price = trim($priceNode->item(0)->textContent);
    $change = trim($changeNode->item(0)->textContent);
    $percent = trim($percentNode->item(0)->textContent);

    echo "<h2>[MTX] $price | $change | $percent<h2>";
}
else echo "找不到指定的欄位\n";
?>
