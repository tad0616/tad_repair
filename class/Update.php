<?php

namespace XoopsModules\Tad_repair;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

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

    //新增檔案欄位
    public static function chk_fc_tag()
    {
        global $xoopsDB;
        $sql = 'SELECT count(`tag`) FROM ' . $xoopsDB->prefix('tad_repair_files_center');
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return true;
        }

        return false;
    }

    public static function go_fc_tag()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE ' . $xoopsDB->prefix('tad_repair_files_center') . "
        ADD `upload_date` DATETIME NOT NULL COMMENT '上傳時間',
        ADD `uid` MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0 COMMENT '上傳者',
        ADD `tag` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '註記'
        ";
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());
    }

    //刪除錯誤的重複欄位及樣板檔
    public static function chk_tad_repair_block()
    {
        global $xoopsDB;
        //die(var_export($xoopsConfig));
        require XOOPS_ROOT_PATH . '/modules/tad_repair/xoops_version.php';

        //先找出該有的區塊以及對應樣板
        foreach ($modversion['blocks'] as $i => $block) {
            $show_func = $block['show_func'];
            $tpl_file_arr[$show_func] = $block['template'];
            $tpl_desc_arr[$show_func] = $block['description'];
        }

        //找出目前所有的樣板檔
        $sql = "SELECT `bid`,`name`, `visible`, `show_func`, `template` FROM `" . $xoopsDB->prefix('newblocks') . "`  WHERE `dirname` = 'tad_repair' ORDER BY `func_num`";
        $result = $xoopsDB->query($sql);
        while (list($bid, $name, $visible, $show_func, $template) = $xoopsDB->fetchRow($result)) {
            //假如現有的區塊和樣板對不上就刪掉
            if ($template != $tpl_file_arr[$show_func]) {
                $sql = 'delete from ' . $xoopsDB->prefix('newblocks') . " where bid='{$bid}'";
                $xoopsDB->queryF($sql);

                //連同樣板以及樣板實體檔案也要刪掉
                $sql = 'delete from ' . $xoopsDB->prefix('tplfile') . ' as a
                left join ' . $xoopsDB->prefix('tplsource') . "  as b on a.tpl_id=b.tpl_id
                where a.tpl_refid='$bid' and a.tpl_module='tad_repair' and a.tpl_type='block'";
                $xoopsDB->queryF($sql);
            } else {
                $sql = 'update ' . $xoopsDB->prefix('tplfile') . "
                set tpl_file='{$template}' , tpl_desc='{$tpl_desc_arr[$show_func]}'
                where tpl_refid='{$bid}'";
                $xoopsDB->queryF($sql);
            }
        }
    }

    //修正uid欄位
    public static function chk_uid()
    {
        global $xoopsDB;
        $sql = "SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS
        WHERE table_name = '" . $xoopsDB->prefix('tad_repair') . "' AND COLUMN_NAME = 'repair_uid'";
        $result = $xoopsDB->query($sql);
        list($type) = $xoopsDB->fetchRow($result);
        if ('smallint' === $type) {
            return true;
        }

        return false;
    }

    //執行更新
    public static function go_update_uid()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE `' . $xoopsDB->prefix('tad_repair') . '` CHANGE `repair_uid` `repair_uid` MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0';
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL, 3, $xoopsDB->error());

        return true;
    }

    //檢查某欄位是否存在
    public static function chk_chk1()
    {
        global $xoopsDB;
        $sql = 'select count(`repair_place`) from ' . $xoopsDB->prefix('tad_repair');
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return true;
        }

        return false;
    }

    //執行更新
    public static function go_update1()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE ' . $xoopsDB->prefix('tad_repair') . " ADD `repair_place` varchar(255) NOT NULL default '' COMMENT '報修地點' AFTER `repair_title`";
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL, 3, $xoopsDB->error());

        return true;
    }

    //新增檔案表格
    public static function chk_chk2()
    {
        global $xoopsDB;
        $sql = 'SELECT count(*) FROM ' . $xoopsDB->prefix('tad_repair_files_center');
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return true;
        }

        return false;
    }

    public static function go_update2()
    {
        global $xoopsDB;
        $sql = 'CREATE TABLE `' . $xoopsDB->prefix('tad_repair_files_center') . "` (
        `files_sn` smallint(5) unsigned NOT NULL AUTO_INCREMENT COMMENT '檔案流水號',
        `col_name` varchar(255) NOT NULL default '' COMMENT '欄位名稱',
        `col_sn` smallint(5) unsigned NOT NULL default 0 COMMENT '欄位編號',
        `sort` smallint(5) unsigned NOT NULL default 0 COMMENT '排序',
        `kind` enum('img','file') NOT NULL default 'img' COMMENT '檔案種類',
        `file_name` varchar(255) NOT NULL default '' COMMENT '檔案名稱',
        `file_type` varchar(255) NOT NULL default '' COMMENT '檔案類型',
        `file_size` int(10) unsigned NOT NULL default 0 COMMENT '檔案大小',
        `description` text NOT NULL COMMENT '檔案說明',
        `counter` mediumint(8) unsigned NOT NULL default 0 COMMENT '下載人次',
        `original_filename` varchar(255) NOT NULL default '' COMMENT '檔案名稱',
        `hash_filename` varchar(255) NOT NULL default '' COMMENT '加密檔案名稱',
        `sub_dir` varchar(255) NOT NULL default '' COMMENT '檔案子路徑',
        PRIMARY KEY (`files_sn`)
        ) ENGINE=MyISAM;";
        $xoopsDB->queryF($sql);
    }

    //執行更新
    public static function update_blank_status()
    {
        global $xoopsDB, $xoopsModuleConfig;
        $fixed_status_cfg = (string) ($xoopsModuleConfig['fixed_status'] ?? '');
        if ('' === $fixed_status_cfg) {
            return true;
        }
        $arr = explode(';', $fixed_status_cfg);
        if (false !== mb_strpos($arr[0], '=')) {
            $status       = explode('=', $arr[0], 2);
            $fixed_status = $status[1];
        } else {
            $fixed_status = $arr[0];
        }

        $fixed_status_esc = $xoopsDB->escape($fixed_status);
        $sql              = 'UPDATE `' . $xoopsDB->prefix('tad_repair') . "` SET `fixed_status` = '{$fixed_status_esc}' WHERE `fixed_status` = ''";
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL, 3, $xoopsDB->error());

        return true;
    }

    //檢查 tad_repair 是否有 idx_repair_date 索引
    public static function chk_idx_repair_date()
    {
        global $xoopsDB;
        $sql    = 'SHOW INDEX FROM `' . $xoopsDB->prefix('tad_repair') . "` WHERE Key_name = 'idx_repair_date'";
        $result = $xoopsDB->query($sql);
        if ($result && $xoopsDB->getRowsNum($result) > 0) {
            return false;
        }

        return true;
    }

    //新增 tad_repair.repair_date 索引
    public static function go_idx_repair_date()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE `' . $xoopsDB->prefix('tad_repair') . '` ADD INDEX `idx_repair_date` (`repair_date`)';
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());

        return true;
    }

    //檢查 tad_repair_files_center 是否有 idx_col 索引
    public static function chk_idx_files_col()
    {
        global $xoopsDB;
        $sql    = 'SHOW INDEX FROM `' . $xoopsDB->prefix('tad_repair_files_center') . "` WHERE Key_name = 'idx_col'";
        $result = $xoopsDB->query($sql);
        if ($result && $xoopsDB->getRowsNum($result) > 0) {
            return false;
        }

        return true;
    }

    //新增 tad_repair_files_center(col_name, col_sn) 複合索引
    public static function go_idx_files_col()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE `' . $xoopsDB->prefix('tad_repair_files_center') . '` ADD INDEX `idx_col` (`col_name`(191), `col_sn`)';
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());

        return true;
    }

    //檢查舊版資料表的日期欄位是否仍為 NOT NULL（回傳需修正的欄位）
    public static function chk_date_null()
    {
        global $xoopsDB;
        $cols = [
            'tad_repair'              => ['repair_date', 'fixed_date'],
            'tad_repair_files_center' => ['upload_date'],
        ];
        $need = [];
        foreach ($cols as $table => $fields) {
            foreach ($fields as $field) {
                $sql    = 'SHOW COLUMNS FROM `' . $xoopsDB->prefix($table) . '` LIKE ' . $xoopsDB->quoteString($field);
                $result = $xoopsDB->query($sql);
                if (!$result) {
                    continue;
                }
                $row = $xoopsDB->fetchArray($result);
                if (!empty($row) && 'NO' === $row['Null']) {
                    $need[$table][] = $field;
                }
            }
        }

        return $need;
    }

    //將日期欄位改為允許 NULL（與 sql/mysql.sql 一致）
    public static function go_date_null(array $need)
    {
        global $xoopsDB;
        $comments = [
            'repair_date' => '報修日期',
            'fixed_date'  => '回覆日期',
            'upload_date' => '上傳時間',
        ];
        foreach ($need as $table => $fields) {
            foreach ($fields as $field) {
                $comment = $xoopsDB->quoteString($comments[$field] ?? '');
                $sql     = 'ALTER TABLE `' . $xoopsDB->prefix($table) . "` MODIFY `{$field}` datetime NULL COMMENT {$comment}";
                $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());
            }
        }

        return true;
    }
}
