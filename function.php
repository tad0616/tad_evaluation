<?php
use XoopsModules\Tadtools\TreeTable;
use XoopsModules\Tadtools\Utility;
xoops_loadLanguage('main', 'tadtools');

/********************* 自訂函數 ********************
 * @param      $str
 * @param bool $OS2Web
 * @return bool|false|string
 */

//取得檔案系統使用的編碼（偏好設定 os_charset 為 Auto 時自動判斷）
function get_os_charset()
{
    global $xoopsModuleConfig;

    $os_charset = isset($xoopsModuleConfig['os_charset']) ? (string) $xoopsModuleConfig['os_charset'] : '';
    if ('Auto' !== $os_charset && '' !== $os_charset) {
        return $os_charset;
    }

    //Linux 一律 UTF-8；Windows 自 PHP 7.1 起檔案系統函式改用 UTF-8，舊版 PHP 才是 Big5
    if (PATH_SEPARATOR === ':' || PHP_VERSION_ID >= 70100) {
        return 'UTF-8';
    }

    return 'Big5';
}

//檔名編碼轉換（$OS2Web 為 true：作業系統→網頁；false：網頁→作業系統）
function change_charset($str, $OS2Web = true)
{
    // 避免 null 傳入 iconv() 造成棄用警告
    $str = (string) $str;
    if ('' === $str) {
        return $str;
    }

    $os_charset = get_os_charset();

    if (_CHARSET != $os_charset) {
        $converted = $OS2Web ? @iconv($os_charset, _CHARSET, $str) : @iconv(_CHARSET, $os_charset, $str);
        //轉碼失敗時保留原字串，避免名稱變成空白
        if (false !== $converted) {
            $str = $converted;
        }
    }

    if ($OS2Web and 'Big5' === $os_charset and _CHARSET === 'UTF-8') {
        $str = stripslashes($str);
    }

    return $str;
}

//取得評鑑資料夾的實體路徑（作業系統編碼）
//標題無效或路徑不在 uploads/tad_evaluation 底下時回傳 false；$must_exist 為 false 時供建立或改名用，不要求目錄已存在
function get_evaluation_dir($evaluation_title = '', $must_exist = true)
{
    $base_dir = realpath(XOOPS_ROOT_PATH . '/uploads/tad_evaluation');
    if (false === $base_dir) {
        return false;
    }

    $dirname = trim(str_replace(['/', '\\', "\0"], '', (string) $evaluation_title));
    if ('' === $dirname || '.' === $dirname || '..' === $dirname) {
        return false;
    }

    $fs_dirname = change_charset($dirname, false);
    if (false === $fs_dirname || '' === $fs_dirname) {
        return false;
    }

    $path = $base_dir . DIRECTORY_SEPARATOR . $fs_dirname;
    if (!$must_exist) {
        return $path;
    }

    $real_path = realpath($path);
    if (false === $real_path || !is_dir($real_path) || 0 !== strpos($real_path, $base_dir . DIRECTORY_SEPARATOR)) {
        return false;
    }

    return $real_path;
}

//將評鑑標題、分類路徑、檔名組成網址路徑（逐段編碼）
function evaluation_url_path(...$parts)
{
    $segments = [];
    foreach ($parts as $part) {
        foreach (explode('/', (string) $part) as $segment) {
            if ('' !== $segment) {
                $segments[] = rawurlencode($segment);
            }
        }
    }

    return implode('/', $segments);
}

//以流水號取得某筆tad_evaluation資料
function get_tad_evaluation($evaluation_sn = '')
{
    global $xoopsDB;
    if (empty($evaluation_sn)) {
        return;
    }

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_evaluation') . '` WHERE `evaluation_sn` = ?';
    $result = Utility::query($sql, 'i', [$evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);
    $data = $xoopsDB->fetchArray($result);

    return $data;
}

//以流水號取得某筆tad_evaluation_files資料
function get_tad_evaluation_files($evaluation_sn = '', $cate_sn = '', $file_sn = '')
{
    global $xoopsDB;
    if (empty($file_sn)) {
        return;
    }

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_evaluation_files') . '` WHERE `evaluation_sn` =? AND `cate_sn` =? AND `file_sn` =?';
    $result = Utility::query($sql, 'iii', [$evaluation_sn, $cate_sn, $file_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $data = $xoopsDB->fetchArray($result);

    return $data;
}

//以流水號實際目錄資料
function get_tad_evaluation_cate_path($evaluation_sn = '', $cate_sn = '')
{
    global $xoopsDB;
    if (empty($cate_sn)) {
        return;
    }

    $sql = 'SELECT `cate_title`, `of_cate_sn` FROM `' . $xoopsDB->prefix('tad_evaluation_cate') . '` WHERE `evaluation_sn` =? AND `cate_sn` =?';
    $result = Utility::query($sql, 'ii', [$evaluation_sn, $cate_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    list($cate_title, $of_cate_sn) = $xoopsDB->fetchRow($result);
    if (!empty($of_cate_sn)) {
        $cate_title = get_tad_evaluation_cate_path($evaluation_sn, $of_cate_sn) . "/{$cate_title}";
    }

    return $cate_title;
}

//讀出資料庫中的檔案結構
function db_files($admin_tool, $icon, $mode, $evaluation_sn, $of_cate_sn = 0, $level = 0)
{
    global $xoopsDB, $xoopsTpl;

    if (empty($evaluation_sn)) {
        return;
    }

    Utility::get_jquery(true);

    $myts = \MyTextSanitizer::getInstance();
    $old_level = $level;

    $start = 0;
    $treeID = $evaluation_sn;

    //檢查有無目錄，沒目錄的話，不要套用treetable
    $sql = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_evaluation_cate') . '` WHERE `evaluation_sn` =?';
    $result = Utility::query($sql, 'i', [$evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    list($cate_count) = $xoopsDB->fetchRow($result);
    $xoopsTpl->assign('cate_count', $cate_count);

    if ($old_level == $start and 'edit' === $mode) {
        //後台編輯模式
        if ($cate_count) {
            //排序時限定本評鑑，並帶入 XOOPS Token
            $sort_url = 'save_sort.php?evaluation_sn=' . (int) $evaluation_sn . '&XOOPS_TOKEN_REQUEST=' . $GLOBALS['xoopsSecurity']->createToken();
            //不啟用拖曳搬移資料夾（post_url 留空），資料夾結構以實體目錄為準，只提供排序
            $TreeTable = new TreeTable(false, 'cate_sn', 'of_cate_sn', "#treetbl{$treeID}", '', '.folder', '#save_msg', true, '.sort', $sort_url, '#save_msg');
            $TreeTable->render();
        }
        $data = "
        <div id='save_msg' style='float:right;'></div>
        <table id='treetbl{$treeID}'>
        <tbody class='sort'>";
    } elseif ($old_level == $start and 'show' === $mode) {
        //前台編輯模式
        if ($cate_count) {
            $TreeTable = new TreeTable(true, 'cate_sn', 'of_cate_sn', "#treetbl{$treeID}", null, null, null, false);
            $TreeTable->render();
        }

        $data = "
        <table id='treetbl{$treeID}'>
        <tbody class='sort'>";
    } else {
        $data = '';
    }

    $pull = $admin_tool ? "<img src='" . XOOPS_URL . "/modules/tadtools/treeTable/images/updown_s.png' style='cursor: s-resize;margin:0px 4px;' alt='" . _MA_TADEVALUA_EVALUATION_PULL_TO_SORT . "' title='" . _MA_TADEVALUA_EVALUATION_PULL_TO_SORT . "'>" : '';
    $cate_icon = $icon ? '<i class="icon-folder-open"></i>' : '';

    $level++;

    //根目錄的檔案只在最外層輸出一次，避免遞迴時重複
    if ($old_level == $start) {
        $data .= get_cate_files($evaluation_sn, 0);
    }

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_evaluation_cate') . '` WHERE `evaluation_sn` =? AND `of_cate_sn`=? ORDER BY `cate_sort`';
    $result = Utility::query($sql, 'ii', [$evaluation_sn, $of_cate_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        foreach ($all as $k => $v) {
            $$k = $v;
        }

        $class = (empty($of_cate_sn)) ? '' : "class='child-of-cate_sn-_{$of_cate_sn}'";

        $title = htmlspecialchars((string) $cate_title, ENT_QUOTES, 'UTF-8');

        $parent = empty($of_cate_sn) ? '' : "data-tt-parent-id='$of_cate_sn'";

        $_SESSION['dir_count2']++;
        $data .= "
        <tr data-tt-id='{$cate_sn}' $parent id='cate_sn-_{$cate_sn}' $class style='letter-spacing: 0em;'>
            <td style='padding:5px 0px;' class='level{$level}'>
                {$pull}{$cate_icon}{$title}
            </td>
        </tr>";

        $data .= get_cate_files($evaluation_sn, $cate_sn);

        $data .= db_files($admin_tool, $icon, $mode, $evaluation_sn, $cate_sn, $level);
    }

    if ($old_level == $start) {
        $data .= '
    </tbody>
    </table>';
    }

    return $data;
}

//抓取目錄下的檔案
function get_cate_files($evaluation_sn = '', $cate_sn = '')
{
    global $xoopsDB;

    $myts = \MyTextSanitizer::getInstance();

    $evaluation = get_tad_evaluation($evaluation_sn);

    $img_ext = ['png', 'jpg', 'jpeg', 'gif'];
    $iframe_ext = ['svg', 'swf'];
    $video_ext = ['3gp', 'mp3', 'mp4', 'flv'];

    $doc_ext = ['docx', 'docm', 'dotm', 'dotx'];
    $ppt_ext = ['pptx', 'ppsx', 'ppt', 'pps', 'pptm', 'potm', 'ppam', 'potx', 'ppsm'];
    $xls_ext = ['xls', 'xlsx', 'xlsb', 'xlsm'];
    $office_ext = array_merge($doc_ext, $ppt_ext, $xls_ext);

    $cate_path = get_tad_evaluation_cate_path($evaluation_sn, $cate_sn);

    $data = '';
    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_evaluation_files') . '` WHERE `evaluation_sn` =? AND `cate_sn`=? ORDER BY `file_sort`';
    $result = Utility::query($sql, 'ii', [$evaluation_sn, $cate_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        foreach ($all as $k => $v) {
            $$k = $v;
        }

        $filepart = explode('.', $file_name);
        foreach ($filepart as $ff) {
            $ext = mb_strtolower($ff);
        }

        //網址逐段編碼，避免檔名中的特殊字元破壞連結
        $url = XOOPS_URL . '/uploads/tad_evaluation/' . evaluation_url_path($evaluation['evaluation_title'], $cate_path, $file_name);
        $ext_hash = '#.' . rawurlencode($ext);

        if (in_array($ext, $img_ext)) {
            $other = "rel=\"gallery{$cate_sn}\" target='_blank'";
            $href = $url . $ext_hash;
        } elseif (in_array($ext, $video_ext)) {
            $other = 'data-fancybox-type="iframe"';
            $href = "player.php?id=evaluation_player_{$evaluation_sn}&file=" . rawurlencode($url) . '&ext=' . rawurlencode(".{$ext}");
        } elseif (in_array($ext, $iframe_ext)) {
            $other = 'data-fancybox-type="iframe"';
            $href = $url . $ext_hash;
        } else {
            $other = "target='_blank'";
            $href = $url . $ext_hash;
        }
        $href = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
        $class = (empty($cate_sn)) ? '' : "class='child-of-cate_sn-_{$cate_sn}'";
        //根目錄檔案沒有上層節點，不可指定 data-tt-parent-id，否則 treetable 初始化失敗
        $parent = (empty($cate_sn)) ? '' : "data-tt-parent-id='{$cate_sn}'";

        $file_desc = htmlspecialchars((string) $file_desc, ENT_QUOTES, 'UTF-8');
        $_SESSION['file_count2']++;
        $data .= "
        <tr data-tt-id='file_{$file_sn}' {$parent} id='file_sn-_{$file_sn}' $class style='letter-spacing: 0em;'>
          <td style='font-size: 92%;padding:5px 0px;'>
            <a class=\"evaluation_fancy_{$evaluation_sn} iconize\" $other href=\"{$href}\" style='font-weight:normal;'>{$file_desc}</a>
          </td>
        </tr>";
    }

    return $data;
}

//以流水號秀出某筆tad_evaluation資料數
function get_evaluation_count($evaluation_sn, $tbl)
{
    global $xoopsDB;

    if (empty($evaluation_sn)) {
        return;
    }
    $evaluation_sn = (int) $evaluation_sn;

    $sql = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix($tbl) . '` WHERE `evaluation_sn` = ?';
    $result = Utility::query($sql, 'i', [$evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    list($count) = $xoopsDB->fetchRow($result);

    return $count;
}
