<?php
/* 2024 Nov. Jack - fund performance ratio fetch backend */
if ($_SERVER['REQUEST_METHOD'] == 'POST')
{
    $start_date = $_POST['start_date'];
    $end_date   = $_POST['end_date'];
    $step       = isset($_POST['step']) ? (int)$_POST['step'] : 1;

    $_a = "AC0050";   // 台灣50淨值
    $_b = "ACDD04";   // 安聯台科
    $_c = "ACPS10";   // 統一奔騰
    $_d = "ACPS02";   // 統一黑馬    
    $_e = "ACIC01";   // 野村優質
    $_f = "AC0001";   // 野村鴻運
    $_g = "ACKH19";   // 野村高科

    $url = "https://www.moneydj.com/funddj/bcd/BCDROIList5Applet.djbcd?"
         . "a=$_a&b=$_b&c=$_c&d=$_d&e=$_e&f=$_f&g=$_g&h=0"
         . "&i=$start_date&j=$end_date";

    $response = file_get_contents($url);

    if ($response === FALSE) {
        echo json_encode(['error' => 'Error fetching data.']);
        exit;
    }

    $parts   = explode(' ', $response);
    $dateAry = explode(',', $parts[0]);
    $ratioA  = explode(',', $parts[1]);
    $ratioB  = explode(',', $parts[2]);
    $ratioC  = explode(',', $parts[3]);
    $ratioD  = explode(',', $parts[4]);
    $ratioE  = explode(',', $parts[5]);
    $ratioF  = explode(',', $parts[6]);
    $ratioG  = explode(',', $parts[7]);

    $dateAry = array_map(function($date) {
        return DateTime::createFromFormat('Ymd', (string)$date)->format('Y-m-d');
    }, $dateAry);

    $len = count($dateAry);
    $_dateAry = [];
    $_ratioA = [];
    $_ratioB = [];
    $_ratioC = [];
    $_ratioD = [];
    $_ratioE = [];
    $_ratioF = [];
    $_ratioG = [];

    for ($i = 0; $i < $len; $i += $step) {
        $_dateAry[] = $dateAry[$i];
        $_ratioA[]  = $ratioA[$i];
        $_ratioB[]  = $ratioB[$i];
        $_ratioC[]  = $ratioC[$i];
        $_ratioD[]  = $ratioD[$i];
        $_ratioE[]  = $ratioE[$i];
        $_ratioF[]  = $ratioF[$i];
        $_ratioG[]  = $ratioG[$i];
    }

    echo json_encode([
        'dates'  => $_dateAry,
        'ratioA' => $_ratioA,
        'ratioB' => $_ratioB,
        'ratioC' => $_ratioC,
        'ratioD' => $_ratioD,
        'ratioE' => $_ratioE,
        'ratioF' => $_ratioF,
        'ratioG' => $_ratioG
    ]);
}
?>

