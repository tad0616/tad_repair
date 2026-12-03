<?php
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_repair\Update;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_repair\Update')) {
    include dirname(__DIR__) . '/preloads/autoloader.php';
}

function xoops_module_update_tad_repair(&$module, $old_version)
{
    global $xoopsDB;

    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_repair');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_repair/file');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_repair/image');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_repair/image/.thumbs');

    if (Update::chk_uid()) {
        Update::go_update_uid();
    }

    if (Update::chk_chk1()) {
        Update::go_update1();
    }

    if (Update::chk_chk2()) {
        Update::go_update2();
    }
    Update::update_blank_status();
    Update::chk_tad_repair_block();

    //新增檔案欄位
    if (Update::chk_fc_tag()) {
        Update::go_fc_tag();
    }

    //舊版日期欄位為 NOT NULL，新增報修時寫入 NULL 會失敗，改為允許 NULL
    $need_date_null = Update::chk_date_null();
    if (!empty($need_date_null)) {
        Update::go_date_null($need_date_null);
    }

    //補齊查詢索引
    if (Update::chk_idx_repair_date()) {
        Update::go_idx_repair_date();
    }
    if (Update::chk_idx_files_col()) {
        Update::go_idx_files_col();
    }

    return true;
}
