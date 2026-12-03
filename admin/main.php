<?php
use Xmf\Request;
use XoopsModules\Tadtools\CkEditor;
use XoopsModules\Tadtools\FancyBox;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tadtools\Wcag;
/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'tad_evaluation_admin.tpl';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';

/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$evaluation_sn = Request::getInt('evaluation_sn');
$file_sn = Request::getInt('file_sn');
$cate_sn = Request::getInt('cate_sn');

//會異動資料的動作只接受 POST，且必須通過 XOOPS Token 驗證
if (in_array($op, ['insert_tad_evaluation', 'update_tad_evaluation', 'delete_tad_evaluation', 'tad_evaluation_import'], true)) {
    if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check()) {
        redirect_header('main.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
    }
}

switch ($op) {

    //新增資料
    case 'insert_tad_evaluation':
        $evaluation_sn = insert_tad_evaluation();
        header("location: main.php?evaluation_sn=$evaluation_sn");
        exit;

    //更新資料
    case 'update_tad_evaluation':
        update_tad_evaluation($evaluation_sn);
        header("location: main.php?evaluation_sn=$evaluation_sn");
        exit;

    //更新資料
    case 'tad_evaluation_form':
        tad_evaluation_form();
        break;

    //刪除資料
    case 'delete_tad_evaluation':
        delete_tad_evaluation($evaluation_sn);
        header('location: main.php');
        exit;

    //匯入檔案
    case 'tad_evaluation_import':
        tad_evaluation_import($evaluation_sn);
        header("location: main.php?evaluation_sn=$evaluation_sn");
        exit;

    //預設動作
    default:
        if (empty($evaluation_sn)) {
            list_all_tad_evaluation();
            $op = 'list_all_tad_evaluation';
        } else {
            tad_evaluation_form($evaluation_sn);
            show_one_tad_evaluation($evaluation_sn);
            $op = 'tad_evaluation_form';
        }
        break;

}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
$xoopsTpl->assign('tad_evaluation_adm', $tad_evaluation_adm);
require_once __DIR__ . '/footer.php';

/*-----------功能函數區--------------*/

//tad_evaluation編輯表單
function tad_evaluation_form($evaluation_sn = '')
{
    global $xoopsDB, $xoopsTpl, $xoopsUser;

    //抓取預設值
    if (!empty($evaluation_sn)) {
        $DBV = get_tad_evaluation($evaluation_sn);
    } else {
        $DBV = [];
    }

    //預設值設定

    //設定「evaluation_sn」欄位預設值
    $evaluation_sn = !isset($DBV['evaluation_sn']) ? $evaluation_sn : $DBV['evaluation_sn'];
    $xoopsTpl->assign('evaluation_sn', $evaluation_sn);

    //設定「evaluation_title」欄位預設值
    $evaluation_title = !isset($DBV['evaluation_title']) ? null : $DBV['evaluation_title'];
    $xoopsTpl->assign('evaluation_title', $evaluation_title);

    //設定「evaluation_description」欄位預設值
    $evaluation_description = !isset($DBV['evaluation_description']) ? '' : $DBV['evaluation_description'];
    $xoopsTpl->assign('evaluation_description', $evaluation_description);

    //設定「evaluation_enable」欄位預設值
    $evaluation_enable = !isset($DBV['evaluation_enable']) ? '1' : $DBV['evaluation_enable'];
    $xoopsTpl->assign('evaluation_enable', $evaluation_enable);

    //設定「evaluation_uid」欄位預設值
    $user_uid = ($xoopsUser) ? $xoopsUser->uid() : '';
    $evaluation_uid = !isset($DBV['evaluation_uid']) ? $user_uid : $DBV['evaluation_uid'];
    $xoopsTpl->assign('evaluation_uid', $evaluation_uid);

    //設定「evaluation_date」欄位預設值
    $evaluation_date = !isset($DBV['evaluation_date']) ? date('Y-m-d H:i:s') : $DBV['evaluation_date'];
    $xoopsTpl->assign('evaluation_date', $evaluation_date);

    $op = (empty($evaluation_sn)) ? 'insert_tad_evaluation' : 'update_tad_evaluation';
    //$op="replace_tad_evaluation";

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    //評鑑說明
    $ck = new CkEditor('tad_evaluation', 'evaluation_description', $evaluation_description);
    $ck->setHeight(100);
    $editor = $ck->render();

    $xoopsTpl->assign('evaluation_description_editor', $editor);
    $xoopsTpl->assign('action', 'main.php');
    $xoopsTpl->assign('token_html', $GLOBALS['xoopsSecurity']->getTokenHTML());
    $xoopsTpl->assign('now_op', 'tad_evaluation_form');
    $xoopsTpl->assign('next_op', $op);
}

//新增資料到tad_evaluation中
function insert_tad_evaluation()
{
    global $xoopsDB, $xoopsUser;

    //取得使用者編號
    $uid = ($xoopsUser) ? $xoopsUser->uid() : 0;

    $evaluation_title = get_post_evaluation_title();
    //評鑑名稱即資料夾名稱，不允許重複，避免共用同一資料夾
    if (evaluation_title_exists($evaluation_title)) {
        redirect_header('main.php?op=tad_evaluation_form', 3, _MA_TADEVALUA_EVALUATION_TITLE_EXISTS);
    }
    $evaluation_description = Wcag::amend(Request::getText('evaluation_description', '', 'POST'));
    $evaluation_enable = '0' === Request::getString('evaluation_enable', '1', 'POST') ? '0' : '1';

    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_evaluation') . '`
    (`evaluation_title`, `evaluation_description`, `evaluation_enable`, `evaluation_uid`, `evaluation_date`)
    VALUES (?, ?, ?, ?, ?)';
    Utility::query($sql, 'sssis', [
        $evaluation_title,
        $evaluation_description,
        $evaluation_enable,
        $uid,
        date('Y-m-d H:i:s', xoops_getUserTimestamp(time())),
    ]) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $evaluation_sn = $xoopsDB->getInsertId();

    //上層 uploads/tad_evaluation 已確認存在，直接建立評鑑資料夾
    $dir = get_evaluation_dir($evaluation_title, false);
    //比照 Utility::mk_dir() 讓 FTP 帳號也能寫入
    if ($dir && !file_exists($dir) && mkdir($dir, 0777)) {
        chmod($dir, 0777);
    }

    return $evaluation_sn;
}

//更新tad_evaluation某一筆資料
function update_tad_evaluation($evaluation_sn = '')
{
    global $xoopsDB, $xoopsUser;
    $evaluation = get_tad_evaluation($evaluation_sn);

    if (empty($evaluation)) {
        redirect_header('main.php', 3, _MD_TADEVALUA_EVALUATION_EMPTY);
    }

    //取得使用者編號
    $uid = ($xoopsUser) ? $xoopsUser->uid() : 0;

    $evaluation_title = get_post_evaluation_title();
    //只在名稱有變更時檢查重複，避免升級前已存在的同名評鑑無法修改其他欄位
    if ($evaluation['evaluation_title'] !== $evaluation_title && evaluation_title_exists($evaluation_title, $evaluation_sn)) {
        redirect_header("main.php?evaluation_sn={$evaluation_sn}", 3, _MA_TADEVALUA_EVALUATION_TITLE_EXISTS);
    }
    $evaluation_description = Wcag::amend(Request::getText('evaluation_description', '', 'POST'));
    $evaluation_enable = '0' === Request::getString('evaluation_enable', '1', 'POST') ? '0' : '1';

    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_evaluation') . '` SET
    `evaluation_title` = ?,
    `evaluation_description` = ?,
    `evaluation_enable` = ?,
    `evaluation_uid` = ?,
    `evaluation_date` = ?
    WHERE `evaluation_sn` = ?';
    Utility::query($sql, 'sssisi', [
        $evaluation_title,
        $evaluation_description,
        $evaluation_enable,
        $uid,
        date('Y-m-d H:i:s', xoops_getUserTimestamp(time())),
        $evaluation_sn,
    ]) or Utility::web_error($sql, __FILE__, __LINE__);

    $old_dir = get_evaluation_dir($evaluation['evaluation_title'], true);
    $new_dir = get_evaluation_dir($evaluation_title, false);

    if ($old_dir) {
        //標題變更時改名資料夾，但不覆蓋已存在的資料夾
        if ($new_dir && $evaluation['evaluation_title'] !== $evaluation_title) {
            if (!file_exists($new_dir)) {
                rename($old_dir, $new_dir);
            } elseif (realpath($new_dir) !== $old_dir) {
                //目標是另一個既有資料夾（不是只差大小寫的同一資料夾），不改名並提示管理者
                redirect_header("main.php?evaluation_sn={$evaluation_sn}", 5, _MA_TADEVALUA_EVALUATION_DIR_EXISTS);
            }
        }
    } elseif ($new_dir && !file_exists($new_dir) && mkdir($new_dir, 0777)) {
        chmod($new_dir, 0777);
    }

    return $evaluation_sn;
}

//檢查是否已有相同名稱的評鑑（$exclude_sn 為修改時排除自己）
function evaluation_title_exists($evaluation_title, $exclude_sn = 0)
{
    global $xoopsDB;

    $sql = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_evaluation') . '` WHERE `evaluation_title` = ? AND `evaluation_sn` != ?';
    $result = Utility::query($sql, 'si', [(string) $evaluation_title, (int) $exclude_sn]) or Utility::web_error($sql, __FILE__, __LINE__);
    list($count) = $xoopsDB->fetchRow($result);

    return !empty($count);
}

//取得表單送出的評鑑標題（移除路徑字元），空白時退回上一頁
function get_post_evaluation_title()
{
    $evaluation_title = trim(str_replace(['/', '\\', '..', "\0"], '', Request::getString('evaluation_title', '', 'POST')));
    if ('' === $evaluation_title) {
        redirect_header('main.php', 3, _MA_TADEVALUA_EVALUATION_TITLE_REQUIRED);
    }

    return $evaluation_title;
}

//列出所有tad_evaluation資料
function list_all_tad_evaluation()
{
    global $xoopsDB, $xoopsTpl;

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_evaluation') . '` ORDER BY evaluation_date DESC';

    //Utility::getPageBar($原sql語法, 每頁顯示幾筆資料, 最多顯示幾個頁數選項);
    $PageBar = Utility::getPageBar($sql, 20, 10);
    $bar = $PageBar['bar'];
    $sql = $PageBar['sql'];
    $total = $PageBar['total'];

    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_content = [];
    $i = 0;
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        //以下會產生這些變數： $evaluation_sn , $evaluation_title , $evaluation_description , $evaluation_enable , $evaluation_uid , $evaluation_date
        foreach ($all as $k => $v) {
            $$k = $v;
        }

        $uid_name = \XoopsUser::getUnameFromId($evaluation_uid, 1);
        if (empty($uid_name)) {
            $uid_name = \XoopsUser::getUnameFromId($evaluation_uid, 0);
        }

        $all_content[$i]['evaluation_sn'] = $evaluation_sn;
        $all_content[$i]['evaluation_title'] = $evaluation_title;
        $all_content[$i]['evaluation_description'] = $evaluation_description;
        $all_content[$i]['evaluation_enable'] = $evaluation_enable;
        $all_content[$i]['evaluation_uid'] = $uid_name;
        $all_content[$i]['evaluation_date'] = $evaluation_date;
        $all_content[$i]['evaluation_path'] = XOOPS_ROOT_PATH . "/uploads/tad_evaluation/{$evaluation_title}/";

        $all_content[$i]['evaluation_cates'] = get_evaluation_count($evaluation_sn, 'tad_evaluation_cate');
        $all_content[$i]['evaluation_files'] = get_evaluation_count($evaluation_sn, 'tad_evaluation_files');
        $i++;
    }

    //刪除確認的JS

    $xoopsTpl->assign('bar', $bar);
    $xoopsTpl->assign('action', 'main.php');
    $xoopsTpl->assign('all_content', $all_content);
    $xoopsTpl->assign('now_op', 'list_all_tad_evaluation');

    //刪除改以 POST 送出，Token 放在 POST 欄位中
    $token = $GLOBALS['xoopsSecurity']->createToken();
    $SweetAlert2 = new SweetAlert2();
    $SweetAlert2->setVar('method', 'post');
    $SweetAlert2->render('delete_tad_evaluation_func', "main.php?op=delete_tad_evaluation&XOOPS_TOKEN_REQUEST={$token}&evaluation_sn=", 'evaluation_sn');
}

//刪除tad_evaluation某筆資料資料
function delete_tad_evaluation($evaluation_sn = '')
{
    global $xoopsDB;
    if (empty(get_tad_evaluation($evaluation_sn))) {
        redirect_header('main.php', 3, _MD_TADEVALUA_EVALUATION_EMPTY);
    }
    delete_tad_evaluation_cate($evaluation_sn, true);
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_evaluation') . '` WHERE `evaluation_sn` = ?';
    Utility::query($sql, 'i', [$evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

}

//以流水號秀出某筆tad_evaluation資料內容
function show_one_tad_evaluation($evaluation_sn = '')
{
    global $xoopsDB, $xoopsTpl;

    if (empty($evaluation_sn)) {
        return;
    }
    $evaluation_sn = (int) $evaluation_sn;

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_evaluation') . '` WHERE `evaluation_sn` = ?';
    $result = Utility::query($sql, 'i', [$evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $all = $xoopsDB->fetchArray($result);
    if (empty($all)) {
        redirect_header('main.php', 3, _MD_TADEVALUA_EVALUATION_EMPTY);
    }

    //以下會產生這些變數： $evaluation_sn , $evaluation_title , $evaluation_description , $evaluation_enable , $evaluation_uid , $evaluation_date
    foreach ($all as $k => $v) {
        $$k = $v;
    }

    $uid_name = \XoopsUser::getUnameFromId($evaluation_uid, 1);
    if (empty($uid_name)) {
        $uid_name = \XoopsUser::getUnameFromId($evaluation_uid, 0);
    }

    $_SESSION['dir_count2'] = $_SESSION['file_count2'] = 0;
    $db_files = db_files(true, false, 'edit', $evaluation_sn);

    $xoopsTpl->assign('dir_count2', $_SESSION['dir_count2']);
    $xoopsTpl->assign('file_count2', $_SESSION['file_count2']);
    //die(var_dump($db_files));
    $xoopsTpl->assign('db_files', $db_files);
    $xoopsTpl->assign('evaluation_sn', $evaluation_sn);
    $xoopsTpl->assign('evaluation_title', $evaluation_title);
    $xoopsTpl->assign('evaluation_description', $evaluation_description);
    $xoopsTpl->assign('evaluation_enable', $evaluation_enable);
    $xoopsTpl->assign('uid_name', $uid_name);
    $xoopsTpl->assign('evaluation_date', $evaluation_date);

    $xoopsTpl->assign('now_op', 'show_one_tad_evaluation');
    $xoopsTpl->assign('title', $evaluation_title);
    $xoopsTpl->assign('evaluation_path', XOOPS_ROOT_PATH . "/uploads/tad_evaluation/{$evaluation_title}/");

    $dir = get_evaluation_dir($evaluation_title, true);
    $all_files = $dir ? directory_list($dir) : [];

    $_SESSION['dir_count'] = $_SESSION['file_count'] = $_SESSION['pass_count'] = 0;
    $all = array_to_dir($all_files);

    $xoopsTpl->assign('all_files', $all);
    $xoopsTpl->assign('dir_count', $_SESSION['dir_count']);
    $xoopsTpl->assign('file_count', $_SESSION['file_count']);
    $xoopsTpl->assign('pass_count', $_SESSION['pass_count']);

    $FancyBox = new FancyBox(".evaluation_fancy_{$evaluation_sn}");
    $FancyBox->render();
}

//把陣列轉為目錄
function array_to_dir($all_files, $of_cate_sn = 0, $level = 0)
{
    global $xoopsModuleConfig;
    //忽略不匯入的檔案
    $ignored = explode(';', $xoopsModuleConfig['ignored']);

    $os = (PATH_SEPARATOR === ':') ? 'linux' : 'win';
    $all = '';
    $left = $level * 20;
    if (empty($level)) {
        $_SESSION['cate_sn'] = 1;
        $_SESSION['file_sn'] = 0;
        $_SESSION['i'] = 0;
    } else {
        $_SESSION['cate_sn']++;
    }
    $level++;

    foreach ($all_files as $dir_name => $files) {
        $_SESSION['i']++;
        $i = $_SESSION['i'];
        if (is_array($files)) {
            $dir_name = change_charset($dir_name, true);
            $is_ignored = in_array($dir_name, $ignored);
            $dir_name = htmlspecialchars((string) $dir_name, ENT_QUOTES, 'UTF-8');
            $dir_name = $is_ignored ? "<del>{$dir_name}</del>" : $dir_name;

            $_SESSION['dir_count']++;

            $all .= "
              <div style='margin-left:{$left}px'>
              <label class='checkbox inline'>
                <i class=\"icon-folder-open\"></i>
                {$dir_name}
              </label>
              </div>";
            $all .= array_to_dir($files, $_SESSION['cate_sn'], $level);
        } else {
            $files = change_charset($files, true);

            if (!empty($level)) {
                $_SESSION['file_sn']++;
            }

            $is_ignored = (in_array($files, $ignored) || '~$' === mb_substr($files, 0, 2));
            $files = htmlspecialchars((string) $files, ENT_QUOTES, 'UTF-8');
            if ($is_ignored) {
                $files = "<del>{$files}</del>";
                $_SESSION['pass_count']++;
            } else {
                $_SESSION['file_count']++;
            }

            $all .= "
              <div style='margin-left:{$left}px;color:blue'>
              <label class='checkbox inline'>
              <i class=\"icon-file\"></i>
              {$files}
              </label>
              </div>";
        }
    }

    return $all;
}

//匯入檔案
function tad_evaluation_import($evaluation_sn = '')
{
    $evaluation = get_tad_evaluation($evaluation_sn);
    //先確認評鑑與資料夾有效，再清除舊的匯入資料
    $dir = empty($evaluation) ? false : get_evaluation_dir($evaluation['evaluation_title'], true);
    if (!$dir) {
        redirect_header('main.php', 3, _MD_TADEVALUA_EVALUATION_EMPTY);
    }

    delete_tad_evaluation_cate($evaluation_sn, false);

    $all_files = directory_list($dir);

    dir_to_db($evaluation_sn, $all_files, 0, 0, $dir);
}

//把陣列直接存入資料庫（$dir_path 為目前層的實體路徑）
function dir_to_db($evaluation_sn, $all_files, $of_cate_sn = 0, $level = 0, $dir_path = '')
{
    global $xoopsModuleConfig;

    $myts = \MyTextSanitizer::getInstance();
    //忽略不匯入的檔案
    $ignored = explode(';', $xoopsModuleConfig['ignored']);

    $os = (PATH_SEPARATOR === ':') ? 'linux' : 'win';
    $all = '';
    $left = $level * 20;
    if (empty($level)) {
        $_SESSION['cate_sn'] = 1;
        $_SESSION['file_sn'] = 0;
    } else {
        $_SESSION['cate_sn']++;
    }
    $level++;

    foreach ($all_files as $dir_name => $files) {
        if (is_array($files)) {
            $sub_dir_path = $dir_path . '/' . $dir_name;
            $dir_name = change_charset($dir_name, true);
            if (!in_array($dir_name, $ignored)) {
                //參數化寫入，不需再 addslashes
                save_tad_evaluation_cate($evaluation_sn, $dir_name, $_SESSION['cate_sn'], $of_cate_sn);

                dir_to_db($evaluation_sn, $files, $_SESSION['cate_sn'], $level, $sub_dir_path);
            }
        } else {
            $file_src = $dir_path . '/' . $files;
            $files = change_charset($files, true);

            if (!empty($level)) {
                $_SESSION['file_sn']++;
            }

            if (!in_array($files, $ignored) and '~$' !== mb_substr($files, 0, 2)) {
                save_tad_evaluation_files($evaluation_sn, $files, $_SESSION['file_sn'], $of_cate_sn, $file_src);
            }
        }
    }
}

//匯入檔案
function save_tad_evaluation_cate($evaluation_sn, $cate_title, $cate_sn, $of_cate_sn)
{
    global $xoopsDB;
    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_evaluation_cate') . '`
    (`cate_sn`, `of_cate_sn`, `cate_title`, `cate_desc`, `cate_sort`, `cate_enable`, `evaluation_sn`)
    VALUES (?, ?, ?, ?, ?, ?, ?)';
    Utility::query($sql, 'iissisi', [$cate_sn, $of_cate_sn, $cate_title, '', $cate_sn, '1', $evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

}

//新增資料到tad_evaluation_files中
function save_tad_evaluation_files($evaluation_sn, $file_name, $file_sn, $cate_sn, $file_src = '')
{
    global $xoopsDB;

    //$file_src 為含分類子目錄的實體路徑
    $is_file = '' !== $file_src && is_file($file_src);
    $type = $is_file ? (string) mime_content_type($file_src) : '';
    $size = $is_file ? (int) filesize($file_src) : 0;

    //顯示名稱為去掉副檔名的檔名；沒有副檔名（或以點開頭）時保留完整檔名
    $dot = mb_strrpos($file_name, '.');
    $file_desc = (false !== $dot && $dot > 0) ? mb_substr($file_name, 0, $dot) : $file_name;

    //file_enable 為 enum('1','0')，寫入 '1' 避免嚴格模式下空字串寫入失敗
    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_evaluation_files') . '`
    (`file_sn`, `cate_sn`, `evaluation_sn`, `file_name`, `file_size`, `file_type`, `file_desc`, `file_enable`, `file_sort`)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
    Utility::query($sql, 'iiisisssi', [$file_sn, $cate_sn, $evaluation_sn, $file_name, $size, $type, $file_desc, '1', $file_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

}

//刪除某評鑑的所有分類
function delete_tad_evaluation_cate($evaluation_sn = '', $del_file = false)
{
    global $xoopsDB, $xoopsModuleConfig;

    $evaluation = get_tad_evaluation($evaluation_sn);
    if (empty($evaluation)) {
        return;
    }

    if ($del_file) {
        //只刪除位於 uploads/tad_evaluation 內、且沒有其他評鑑同名共用的資料夾
        $dirname = get_evaluation_dir($evaluation['evaluation_title'], true);
        $sql = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_evaluation') . '` WHERE `evaluation_title` = ? AND `evaluation_sn` != ?';
        $result = Utility::query($sql, 'si', [$evaluation['evaluation_title'], $evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);
        list($same_title_count) = $xoopsDB->fetchRow($result);
        if ($dirname && empty($same_title_count)) {
            Utility::delete_directory($dirname);
        }
    }

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_evaluation_cate') . '` WHERE `evaluation_sn` = ?';
    Utility::query($sql, 'i', [$evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_evaluation_files') . '` WHERE `evaluation_sn` = ?';
    Utility::query($sql, 'i', [$evaluation_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

}

//列出目錄檔案
function directory_list($directory_base_path = '')
{
    $directory_base_path = rtrim(str_replace('\\', '/', $directory_base_path), '/') . '/';
    $result_list = [];

    if ($handle = opendir($directory_base_path)) {
        while (false !== ($entry = readdir($handle))) {
            if ($entry != "." && $entry != "..") {
                //保留作業系統編碼的原始名稱，顯示或寫入資料庫時再由 change_charset() 轉碼
                $full_path = $directory_base_path . $entry;

                if (is_dir($full_path)) {
                    $result_list[$entry] = directory_list($full_path);
                } else {
                    //不是資料夾就當成檔案（含無副檔名或副檔名較長的檔案）
                    $result_list[] = $entry;
                }
            }
        }
        closedir($handle);
    }

    return $result_list;
}

if (!function_exists('mime_content_type')) {
    function mime_content_type($filename)
    {
        $mime_types = [
            'txt' => 'text/plain',
            'htm' => 'text/html',
            'html' => 'text/html',
            'php' => 'text/html',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'xml' => 'application/xml',
            'swf' => 'application/x-shockwave-flash',
            'flv' => 'video/x-flv',

            // images
            'png' => 'image/png',
            'jpe' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'jpg' => 'image/jpeg',
            'gif' => 'image/gif',
            'bmp' => 'image/bmp',
            'ico' => 'image/vnd.microsoft.icon',
            'tiff' => 'image/tiff',
            'tif' => 'image/tiff',
            'svg' => 'image/svg+xml',
            'svgz' => 'image/svg+xml',

            // archives
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
            'exe' => 'application/x-msdownload',
            'msi' => 'application/x-msdownload',
            'cab' => 'application/vnd.ms-cab-compressed',

            // audio/video
            'mp3' => 'audio/mpeg',
            'qt' => 'video/quicktime',
            'mov' => 'video/quicktime',

            // adobe
            'pdf' => 'application/pdf',
            'psd' => 'image/vnd.adobe.photoshop',
            'ai' => 'application/postscript',
            'eps' => 'application/postscript',
            'ps' => 'application/postscript',

            // ms office
            'doc' => 'application/msword',
            'rtf' => 'application/rtf',
            'xls' => 'application/vnd.ms-excel',
            'ppt' => 'application/vnd.ms-powerpoint',

            // open office
            'odt' => 'application/vnd.oasis.opendocument.text',
            'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        ];

        $ext = mb_strtolower(array_pop(explode('.', $filename)));
        if (array_key_exists($ext, $mime_types)) {
            return $mime_types[$ext];
        } elseif (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME);
            $mimetype = finfo_file($finfo, $filename);
            finfo_close($finfo);

            return $mimetype;
        }

        return 'application/octet-stream';
    }
}
