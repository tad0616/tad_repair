# tad_repair 開發指引

## 模組概述

- 用途：XOOPS 維修通報系統模組，提供使用者填報維修單、依負責單位與處理狀況篩選查詢、單位管理人員回覆與轉移單位、待修通報區塊、站內搜尋及月報表 Excel 匯出。
- 重要入口與目錄：
  - 前台入口：`index.php`（報修一覽、單筆檢視、附件下載、轉移單位）、`repair.php`（填寫／修改報修單、單位人員回覆）、`excel.php`（月報表匯出，使用 `tadtools` 內含之 PHPExcel）。
  - 後台入口：`admin/main.php`（報修管理與刪除）、`admin/unit.php`（維修單位與各單位管理人員設定）、`admin/menu.php`、`admin/about.php`。
  - 共用與擴充：`class/Tools.php`（`XoopsModules\Tad_repair\Tools`，詞語替換、單位查詢、Session 與通報群組權限判斷）、`class/Update.php`、`function.php`、`interface.php`、`blocks/wait_to_repair.php`、`include/`（`onInstall.php`、`onUpdate.php`、`onUninstall.php`、`tad_repair_search.php`）、`preloads/autoloader.php`。
  - 樣板與資料：`templates/`（主樣板 `tad_repair_index.tpl`、`tad_repair_admin.tpl` 依 `$now_op` 載入 `op_*.tpl`，區塊樣板 `templates/blocks/wait_to_repair.tpl`）、`sql/mysql.sql`（資料表 `tad_repair`、`tad_repair_unit`、`tad_repair_files_center`）、`language/tchinese_utf8/`、`language/english/`、`README`。

## 上層 XOOPS 開發指引

- 網站層共用規範：`../../CLAUDE.md`（相對於本檔）。已在 context 中就不重讀；否則在修改程式／樣板／資料表或安排測試前先讀。
- 讀不到時明確回報；與本檔規則衝突時先指出，不自行取捨。

## 開工前讀什麼

| 任務主題 | 先讀文件 |
|---|---|
| 前台列表、篩選、單筆與轉移單位 | `index.php`、`templates/op_list_tad_repair.tpl`、`templates/op_show_one_tad_repair.tpl` |
| 報修填寫／修改與單位人員回覆 | `repair.php`、`templates/op_tad_repair_form.tpl`、`templates/op_tad_fixed_form.tpl` |
| 後台報修管理與單位／管理員設定 | `admin/main.php`、`admin/unit.php`、`templates/op_list_adm_tad_repair.tpl`、`templates/op_list_tad_repair_unit.tpl`、`templates/op_tad_repair_unit_form.tpl` |
| 月報表 Excel 匯出 | `excel.php` |
| 共用函式、詞語替換與權限判斷 | `class/Tools.php`、`function.php`、`interface.php` |
| 偏好設定、資料表與升級程序 | `xoops_version.php`、`sql/mysql.sql`、`include/onUpdate.php` |

## 編碼慣例

- 主樣板分派：`tad_repair_index.tpl` 與 `tad_repair_admin.tpl` 透過 `$now_op` 動態載入 `templates/op_<now_op>.tpl`，新增動作須對應建立樣板並指派 `now_op`。
- 詞語替換：`language/tchinese_utf8/main.php` 透過 `Tools::text_replace()` 套用偏好設定 `text_replace`；`language/english/main.php` 未引入 `Tools`，直接定義字串。
- 狀態與顏色：偏好設定 `repair_status`、`fixed_status` 以 `顏色碼=名稱;` 格式設定，由 `function.php` 的 `mc2arr()` 與 `get_color()` 解析；程式邏輯依 `_MD_TADREPAIR_REPAIRED` / `_MB_TADREPAIR_REPAIRED` 比對已修復狀態。
- 檔案上傳：使用 `function.php` 的 `tad_repair_files()`（tadtools `TadFiles`，需要 TadTools 4.1.3 以上，用法見 `../tadtools/docs/TadFiles.md`）寫入 `tad_repair_files_center`，報修附件使用 `col_name='repair_sn'`、回覆附件使用 `col_name='fixed_sn'`。
- 資料查詢：沿用 `XoopsModules\Tadtools\Utility::query()` 參數化查詢與 `Utility::getPageBar()` 分頁。

## 邊界

- 填報權限由偏好設定 `repair_group` 搭配 `Tools::can_repair()` 驗證；回覆與轉移單位權限依 `tad_repair_unit.unit_admin`（逗號分隔 `uid`）由 `unit_admin_arr()` 驗證，修改流程時不可繞過。
- 偏好設定 `show_cols` 與 `unuse_cols` 同時影響前台列表、單筆檢視、報修表單與 `excel.php` 匯出欄位，異動欄位顯示時須同步檢查這幾處。
- 異動樣板或 `xoops_version.php` 偏好設定後，須至 XOOPS 後台更新 `tad_repair` 模組（或清除樣板快取）才會生效。

## 驗證

- PHP 語法檢查：依 `../../CLAUDE.md` 使用本機 PHP 8.3 與 8.5 對異動檔案執行 `php -l`，預期皆無語法錯誤。
- 本機功能驗證（`http://localhost/modules/tad_repair/`）：
  - 前台篩選：於 `index.php` 選擇通知單位與處理狀況並點擊篩選按鈕，確認列表正確過濾且無未預期自動跳轉。
  - 填報與回覆：以允許群組帳號於 `repair.php` 新增／修改報修單，再以單位管理人員帳號回覆，並確認單筆頁的轉移單位與附件下載正常。
  - 後台與報表：檢查 `admin/unit.php`、`admin/main.php` 操作，並登入後於 `index.php` 下載月報表確認 `excel.php` 正常產檔。

## 瀏覽網站

需要瀏覽或操作網頁時使用 ego-browser skill。需要登入時記下 TaskSpace ID，呼叫 `handOff()` 後停下（不呼叫 `finish()`），等我回覆「已登入」或「登入完成」再接回同一個 TaskSpace。

## 修補追蹤與交接

若模組根目錄有 `MODULE-CHECK.md`，接手稽核或修補前先讀問題清單與最近一筆紀錄（最新在最上方），再依問題編號核對原始碼及驗證結果。「已修正但未驗證」不等於結案。追蹤檔不是開發指引，也不構成修改授權。
