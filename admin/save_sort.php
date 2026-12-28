<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;
require dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;

// 只接受 POST，並驗證 Token（不清除，讓同一頁可連續排序）
if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check(false)) {
    die(_MA_TADEVALUA_EVALUATION_SAVE_SORT_FAIL);
}

// 分類與檔案編號僅在同一評鑑內唯一，更新時必須限定評鑑
$evaluation_sn = Request::getInt('evaluation_sn');
if (empty($evaluation_sn)) {
    die(_MA_TADEVALUA_EVALUATION_SAVE_SORT_FAIL);
}

$cate_sn_Array = Request::getArray('cate_sn-', [], 'POST');
$sort = 1;
foreach ($cate_sn_Array as $cate_sn) {
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_evaluation_cate') . '` SET `cate_sort`=? WHERE `cate_sn`=? AND `evaluation_sn`=?';
    Utility::query($sql, 'iii', [$sort, (int) $cate_sn, $evaluation_sn]) or die(_MA_TADEVALUA_EVALUATION_SAVE_SORT_FAIL);

    $sort++;
}

$file_sn_Array = Request::getArray('file_sn-', [], 'POST');
$sort = 1;
foreach ($file_sn_Array as $file_sn) {
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_evaluation_files') . '` SET `file_sort`=? WHERE `file_sn`=? AND `evaluation_sn`=?';
    Utility::query($sql, 'iii', [$sort, (int) $file_sn, $evaluation_sn]) or die(_MA_TADEVALUA_EVALUATION_SAVE_SORT_FAIL);

    $sort++;
}

echo _MA_TADEVALUA_EVALUATION_SAVE_SORT_OK . ' (' . date('Y-m-d H:i:s') . ')';
