<?php

namespace XoopsModules\Tad_evaluation;

/*
Update Class Definition

You may not change or alter any portion of this comment or credits of
supporting developers from this source code or any supporting source code
which is considered copyrighted (c) material of the original comment or credit
authors.

This program is distributed in the hope that it will be useful, but
WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

/**
 * @license      http://www.fsf.org/copyleft/gpl.html GNU public license
 * @copyright    https://xoops.org 2001-2017 &copy; XOOPS Project
 * @author       Mamba <mambax7@gmail.com>
 */

/**
 * Class Update
 */
class Update
{
    //檢查資料表是否已有某索引
    public static function chk_index($table, $index_name)
    {
        global $xoopsDB;
        $sql = 'SHOW INDEX FROM `' . $xoopsDB->prefix($table) . '` WHERE `Key_name` = ' . $xoopsDB->quoteString($index_name);
        $result = $xoopsDB->queryF($sql);
        if (!$result) {
            return true;
        }

        return 0 === (int) $xoopsDB->getRowsNum($result);
    }

    //補上查詢評鑑分類與檔案用的索引
    public static function go_add_index()
    {
        global $xoopsDB;

        if (self::chk_index('tad_evaluation_cate', 'evaluation_of_cate')) {
            $sql = 'ALTER TABLE `' . $xoopsDB->prefix('tad_evaluation_cate') . '` ADD INDEX `evaluation_of_cate` (`evaluation_sn`, `of_cate_sn`, `cate_sort`)';
            $xoopsDB->queryF($sql);
        }

        if (self::chk_index('tad_evaluation_files', 'evaluation_cate_file')) {
            $sql = 'ALTER TABLE `' . $xoopsDB->prefix('tad_evaluation_files') . '` ADD INDEX `evaluation_cate_file` (`evaluation_sn`, `cate_sn`, `file_sort`)';
            $xoopsDB->queryF($sql);
        }

        return true;
    }

    //刪除錯誤的重複區塊及樣板檔
    public static function chk_tad_evaluation_block()
    {
        global $xoopsDB;
        include XOOPS_ROOT_PATH . '/modules/tad_evaluation/xoops_version.php';

        //先找出該有的區塊以及對應樣板
        $tpl_file_arr = $tpl_desc_arr = [];
        foreach ($modversion['blocks'] as $block) {
            $show_func = $block['show_func'];
            $tpl_file_arr[$show_func] = $block['template'];
            $tpl_desc_arr[$show_func] = isset($block['description']) ? $block['description'] : '';
        }

        //找出目前所有的區塊
        $sql = 'SELECT `bid`, `show_func`, `template` FROM `' . $xoopsDB->prefix('newblocks') . "`
        WHERE `dirname` = 'tad_evaluation' ORDER BY `func_num`";
        $result = $xoopsDB->queryF($sql);
        if (!$result) {
            return;
        }

        while (list($bid, $show_func, $template) = $xoopsDB->fetchRow($result)) {
            $bid = (int) $bid;
            //只處理模組定義中存在的區塊函數，其他區塊（例如自訂區塊）不動
            if (!isset($tpl_file_arr[$show_func])) {
                continue;
            }

            if ($template != $tpl_file_arr[$show_func]) {
                //區塊和樣板對不上就刪掉，連同樣板記錄及樣板內容
                $sql = 'DELETE FROM `' . $xoopsDB->prefix('newblocks') . "` WHERE `bid` = {$bid}";
                $xoopsDB->queryF($sql);

                $sql = 'DELETE a, b FROM `' . $xoopsDB->prefix('tplfile') . '` AS a
                LEFT JOIN `' . $xoopsDB->prefix('tplsource') . "` AS b ON a.`tpl_id` = b.`tpl_id`
                WHERE a.`tpl_refid` = {$bid} AND a.`tpl_module` = 'tad_evaluation' AND a.`tpl_type` = 'block'";
                $xoopsDB->queryF($sql);
            } else {
                $sql = 'UPDATE `' . $xoopsDB->prefix('tplfile') . '`
                SET `tpl_file` = ' . $xoopsDB->quoteString($template) . ', `tpl_desc` = ' . $xoopsDB->quoteString($tpl_desc_arr[$show_func]) . "
                WHERE `tpl_refid` = {$bid} AND `tpl_module` = 'tad_evaluation' AND `tpl_type` = 'block'";
                $xoopsDB->queryF($sql);
            }
        }
    }
}
