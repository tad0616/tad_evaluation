<?php

use XoopsModules\Tad_evaluation\Update;

if (!class_exists('XoopsModules\Tad_evaluation\Update')) {
    include dirname(__DIR__) . '/preloads/autoloader.php';
}
function xoops_module_update_tad_evaluation(&$module, $old_version)
{
    global $xoopsDB;

    Update::chk_tad_evaluation_block();

    //補上分類與檔案查詢用的索引（已存在則略過）
    Update::go_add_index();

    return true;
}
