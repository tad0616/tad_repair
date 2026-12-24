# 工作交接

## 目標
- 於本機 `http://localhost/modules/tad_repair/`（XOOPS 2.7.4 + PHP 8.3.36）完成 `MODULE-CHECK.md` 中 `MC-001`～`MC-011` 的實測驗證，清理測試資料後更新追蹤檔結案狀態。

## 已完成
- **未登入邊界檢查通過**：`excel.php`（`MC-005`）、`repair.php`（`MC-003`）、GET `index.php?op=move_to_unit`（`MC-002`）皆導回 `index.php`；6 個非入口 PHP 檔回傳 `Restricted access`（`MC-009`）。
- **後台更新模組通過**：已於 XOOPS 後台更新 `tad_repair`（`3.0.2-Stable`），樣板重編譯與 `onUpdate.php`（含索引建立 `MC-011`）成功無錯誤。
- **後台與前台部分流程通過**：
  - 後台 `admin/unit.php`、`admin/main.php` 正常載入，GET 刪除與無效 Token POST 皆被擋（`MC-002`），單位列表連結已為 `?unit_menu_sn=`（`MC-009`）。
  - 前台報修新增、修改、列表渲染（`MC-007`）、篩選按鈕、單筆檢視、HTML/引號跳脫（`MC-006`）與站內搜尋 `search.php`（`MC-004`）均實測通過，零 PHP/Smarty 錯誤。
- **本輪實測修補 2 處 Bug**（皆於 `index.php`）：修掉 MySQL 8 Strict Mode `Incorrect DATETIME value: ''` 及 `fixed_status=0` 篩選誤當條件問題。

## 下一步（照優先順序）
1. 依 `MODULE-CHECK.md` 完成剩餘登入後實測（請先登入 XOOPS 管理員帳號；目前 ego-browser TaskSpace `#2` 停在 `http://localhost/user.php` 呈 `handOff` 狀態）：
   - `MC-001`、`MC-002`、`MC-006`：以 `repair_sn=1` 實測單位管理員回覆（`repair.php?op=tad_fixed_form`）、合法 POST 轉移單位（單位 1 → 單位 2）、轉移後對非管理單位的 `update_tad_fixed` / `move_to_unit`（含竄改 `unit_sn=1`）IDOR 拒絕，以及無效 Token POST 擋下。
   - `MC-005`、`MC-010`：登入後 POST `excel.php` 下載 `ym=2026-12`，驗證為有效 `.xlsx`（`PK` 檔頭）、公式注入防護（標題含 `=SUM(1+1)`）且 `uploads/tad_repair/` 無殘留 `.xlsx`。
   - `MC-002` 與環境清理：於 `admin/main.php` 與 `admin/unit.php` 以 SweetAlert2 POST + Token 刪除測試資料（現存測試庫：`repair_sn=1`、`unit_sn=1`「總務處"XSS"」（管理員 `uid=1`）、`unit_sn=2`「資訊組」（管理員 `uid=2`））。
2. 對本輪異動的 `index.php` 重跑 PHP 8.3～8.5 `php -l` 驗證。
3. （選配）確認 `MC-011` 是否需以本機 MySQL 驗證 `SHOW INDEX` / `EXPLAIN`。
4. 全部驗證通過後更新 `MODULE-CHECK.md` 結案狀態，並與使用者確認 `README` 版本號是否升版。

## 動過的檔案
- `index.php`（L85-L88）— 篩選條件排除 `'0'`，修正選「顯示全部處理狀態」按篩選查無資料的問題。
- `index.php`（L175-L183）— 年月查詢移除 `AND repair_date != ''`，改於 PHP 過濾 `0000-00`，修正 MySQL 8 Strict Mode `Incorrect DATETIME value: ''` 錯誤。

## 已做的決策
- 測試 XSS 跳脫時改用 `<b>`、`<i>` 與引號，不用 `<script>` / `onerror=`，避免觸發網站 Protector 防護。
- 登入後操作放慢請求節奏、減少單次腳本連續 `goto` 次數，避免觸發防 F5 登出。

## 試過但行不通的方法
- 送出含 `<script>` 的報修標題 → 觸發 XOOPS Protector 防護並強制登出 Session。
- 單一腳本短時間連續多次 `goto` + `fetch` → 觸發 Session 登出。
- 在預設 sandbox 執行 `ego-browser nodejs` → 無法連上 `ego_cli` bootstrap，須以 `BypassSandbox: true` 執行。

## 長期有效的知識
- `AGENTS.md`
- `MODULE-CHECK.md`
- `../../CLAUDE.md`
