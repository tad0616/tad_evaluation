# Tad Evaluation（評鑑檔案管理）開發指引

## 模組概述

- 用途：管理者將評鑑資料夾放在 `uploads/tad_evaluation/<評鑑標題>/`，後台匯入目錄結構到資料庫，前台依分類樹狀列出並線上檢視、播放或下載檔案。
- 資料表：`tad_evaluation`（評鑑）、`tad_evaluation_cate`（資料夾分類，`of_cate_sn` 為上層）、`tad_evaluation_files`（檔案）。
- 重要入口與目錄：
  - `index.php`：前台評鑑列表、單一評鑑檔案樹、`show_file` 顯示檔案
  - `player.php`：影音播放頁
  - `function.php`：前後台共用函式（`change_charset`、`get_tad_evaluation*`、`db_files` 產生檔案樹）
  - `admin/main.php`：評鑑 CRUD、目錄匯入（`tad_evaluation_import` → `dir_to_db`）
  - `admin/zip.php`：打包評鑑目錄下載；`admin/save_drag.php`、`admin/save_sort.php`：排序 AJAX
  - `blocks/tad_evaluation_list.php`：評鑑列表區塊
  - `include/search.php`：全站搜尋；`include/onInstall.php`、`onUpdate.php`、`onUninstall.php`
  - `class/pclzip.lib.php`：內含的第三方 ZIP 函式庫

## 上層 XOOPS 開發指引

- 網站層共用規範：`../../CLAUDE.md`（相對於本檔）。已在 context 中就不重讀；否則在修改程式／樣板／資料表或安排測試前先讀。
- 讀不到時明確回報；與本檔規則衝突時先指出，不自行取捨。

## 開工前讀什麼

| 任務主題 | 先讀文件 |
|---|---|
| 目錄匯入、檔案樹 | `admin/main.php`（`directory_list`、`dir_to_db`）、`function.php`（`db_files`、`get_cate_files`） |
| 檔名／資料夾編碼 | `function.php` 的 `change_charset` 與偏好設定 `os_charset` |
| 打包下載 | `admin/zip.php` |
| 資料表異動 | `sql/mysql.sql`、`include/onUpdate.php`、`xoops_version.php` |

## 編碼慣例

- 檔案系統路徑由「評鑑標題」組成：寫入檔案系統前用 `change_charset($str, false)` 轉成作業系統編碼，讀回顯示用 `change_charset($str, true)`；兩者不可混用（Windows 主機可能是 Big5）。
- 組合 `uploads/tad_evaluation/` 下的路徑時，比照 `admin/zip.php`：移除 `/`、`\`、`\0`，再以 `realpath()` 確認位於基底目錄內，防止路徑遍歷。
- SQL 沿用 `Utility::query($sql, $types, $params)` 參數化寫法，不改回字串拼接。
- `xoops_version.php` 的版本號依 `$_SESSION['xoops_version']` 分支（`3.0.0-Stable` / `3.0`），升版時兩處一起改並與 `README` 一致。
- 偏好設定 `css_setup` 的 `.level1`～`.level5` 對應檔案樹層級樣式，調整樹狀輸出時保持 class 名稱。

## 邊界

- `uploads/tad_evaluation/` 為使用者實際評鑑資料，不得刪除或改名其中檔案；測試請自建測試評鑑資料夾。
- `class/pclzip.lib.php` 為第三方函式庫，不修改其內容。

## 驗證

- 後台 `http://localhost/modules/tad_evaluation/admin/main.php`：新增評鑑（標題與 `uploads/tad_evaluation/` 下的資料夾同名）→ 匯入 → 列表顯示正確的資料夾與檔案數。
- 前台 `http://localhost/modules/tad_evaluation/index.php`：點進評鑑，檔案樹可展開，點檔案可正確檢視、播放或下載；中文檔名不亂碼。
- 後台打包下載能取得 ZIP，內容與資料夾一致。

## 瀏覽網站

需要瀏覽或操作網頁時使用 ego-browser skill。需要登入時記下 TaskSpace ID，呼叫 `handOff()` 後停下（不呼叫 `finish()`），等我回覆「已登入」或「登入完成」再接回同一個 TaskSpace。

## 修補追蹤與交接

若模組根目錄有 `MODULE-CHECK.md`，接手稽核或修補前先讀問題清單與最近一筆紀錄（最新在最上方），再依問題編號核對原始碼及驗證結果。「已修正但未驗證」不等於結案。追蹤檔不是開發指引，也不構成修改授權。
