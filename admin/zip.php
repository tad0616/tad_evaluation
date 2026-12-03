<?php

include dirname(__DIR__) . '/preloads/autoloader.php';
require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
xoops_loadLanguage('main', $xoopsModule->getVar('dirname'));
require_once dirname(__DIR__) . '/function.php';

$evaluation_sn = isset($_GET['evaluation_sn']) ? (int) $_GET['evaluation_sn'] : 0;
$evaluation    = get_tad_evaluation($evaluation_sn);
if (empty($evaluation) || empty($evaluation['evaluation_title'])) {
    $msg = defined('_MD_TADEVALUA_EVALUATION_EMPTY') ? _MD_TADEVALUA_EVALUATION_EMPTY : 'Evaluation not found.';
    redirect_header('main.php', 3, $msg);
    exit;
}

$baseDir = realpath(XOOPS_ROOT_PATH . '/uploads/tad_evaluation');
if (false === $baseDir) {
    die('Error: upload base directory does not exist.');
}

// 取得實際來源目錄，並嚴格驗證路徑位於 uploads/tad_evaluation 內，防止路徑遍歷
$rawDirname  = str_replace(['/', '\\', "\0"], '', $evaluation['evaluation_title']);
$fsDirname   = change_charset($rawDirname, false);
$realFromDir = realpath($baseDir . DIRECTORY_SEPARATOR . $fsDirname);

if (false === $realFromDir || !is_dir($realFromDir) || 0 !== strpos($realFromDir, $baseDir . DIRECTORY_SEPARATOR)) {
    die('Error: evaluation directory not found.');
}

// 以評量流水號命名暫存壓縮檔，避免直接使用使用者輸入的標題作為檔案路徑
$zipPath = $baseDir . DIRECTORY_SEPARATOR . "evaluation_{$evaluation_sn}.zip";
if (file_exists($zipPath)) {
    @unlink($zipPath);
}

$zipRootName = basename($realFromDir);

// 改用 PHP 原生 ZipArchive 產生壓縮檔，避免透過 shell_exec 呼叫外部指令
if (class_exists('ZipArchive')) {
    $zip = new \ZipArchive();
    if (true !== $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE)) {
        die('Error: cannot create zip archive.');
    }

    $iterator = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($realFromDir, \FilesystemIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::SELF_FIRST
    );

    $hasEntries = false;
    foreach ($iterator as $fileInfo) {
        $filePath     = $fileInfo->getPathname();
        $relativePath = substr($filePath, strlen($realFromDir) + 1);
        $entryName    = $zipRootName . '/' . str_replace('\\', '/', $relativePath);

        if ($fileInfo->isDir()) {
            $zip->addEmptyDir($entryName);
            $hasEntries = true;
        } elseif ($fileInfo->isFile()) {
            $zip->addFile($filePath, $entryName);
            $hasEntries = true;
        }
    }

    if (!$hasEntries) {
        $zip->addEmptyDir($zipRootName);
    }

    $zip->close();
} else {
    require XOOPS_ROOT_PATH . '/modules/tad_evaluation/class/pclzip.lib.php';
    $zipfile = new PclZip($zipPath);
    $v_list  = $zipfile->create($realFromDir, PCLZIP_OPT_REMOVE_PATH, $baseDir);

    if (0 == $v_list) {
        die('Error : ' . $zipfile->errorInfo(true));
    }
}

if (!file_exists($zipPath)) {
    die('Error: zip archive could not be generated.');
}

// 下載時透過 Content-Disposition 標頭將檔名顯示為安全的評量標題
$downloadTitle = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', '_', trim($evaluation['evaluation_title']));
if ('' === $downloadTitle || '.' === $downloadTitle || '..' === $downloadTitle) {
    $downloadTitle = "evaluation_{$evaluation_sn}";
}
$asciiFallback = "evaluation_{$evaluation_sn}.zip";
$utf8Filename  = rawurlencode($downloadTitle . '.zip');

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/zip');
header("Content-Disposition: attachment; filename=\"{$asciiFallback}\"; filename*=UTF-8''{$utf8Filename}");
header('Content-Length: ' . filesize($zipPath));
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($zipPath);
@unlink($zipPath);
exit;
