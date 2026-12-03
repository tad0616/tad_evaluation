<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tadtools\VideoJs;
require __DIR__ . '/header.php';
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;
//此頁未載入佈景，取回 jQuery 載入語法直接輸出
$jquery = Utility::get_jquery(false, 'return');

$id = Request::getString('id');
$file = Request::getString('file');
$VideoJs = new VideoJs($id, $file, XOOPS_URL . '/modules/tad_evaluation/images/music.jpg');
$player = $VideoJs->render();
die("{$jquery}{$player}");
