<?php
use Xmf\Request;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\TadUpFiles;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_repair\Tools;
/*-----------引入檔案區--------------*/
require __DIR__ . '/header.php';
$xoopsOption['template_main'] = 'tad_repair_index.tpl';
require_once XOOPS_ROOT_PATH . '/header.php';

/*-----------執行動作判斷區----------*/
$op        = Request::getString('op');
$repair_sn = Request::getInt('repair_sn');
$unit_sn   = Request::getInt('unit_sn');

// 單位人員回覆由 tad_fixed_form()、update_tad_fixed() 以單位管理員身分驗證，不受可通報群組限制
if (!in_array($op, ['tad_fixed_form', 'update_tad_fixed'], true) && Tools::can_repair() === false) {
    if (empty($xoopsModuleConfig['repair_group'])) {
        $error = _MD_TADREPAIR_NEED_SETUP;
    } else {
        $error = _MD_TADREPAIR_NOT_ALLOW_GROUP;
    }
    redirect_header(XOOPS_URL . '/modules/tad_repair/index.php', 10, $error);
}
$TadUpFiles = new TadUpFiles('tad_repair');

switch ($op) {
    //新增資料
    case 'insert_tad_repair':
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            redirect_header('index.php', 3, _MD_TADREPAIR_NO_PERMISSION);
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header('index.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        $repair_sn = insert_tad_repair();
        header("location: index.php?repair_sn=$repair_sn");
        exit;

    //更新資料
    case 'update_tad_repair':
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            redirect_header("index.php?repair_sn=$repair_sn", 3, _MD_TADREPAIR_NO_PERMISSION);
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header("index.php?repair_sn=$repair_sn", 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        update_tad_repair($repair_sn);
        header("location: index.php?repair_sn=$repair_sn");
        exit;

    //回覆維修單
    case 'update_tad_fixed':
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            redirect_header("index.php?repair_sn=$repair_sn", 3, _MD_TADREPAIR_NO_PERMISSION);
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header("index.php?repair_sn=$repair_sn", 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        update_tad_fixed($repair_sn);
        header("location: index.php?repair_sn=$repair_sn");
        exit;

    //輸入表格
    case 'tad_repair_form':
        tad_repair_form($repair_sn);
        break;

    //輸入表格
    case 'tad_fixed_form':
        tad_fixed_form($repair_sn);
        break;

    //預設動作
    default:
        tad_repair_form();
        $op = 'tad_repair_form';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoopsTpl->assign('jquery', Utility::get_jquery(true));
$xoopsTpl->assign('now_op', $op);
require_once XOOPS_ROOT_PATH . '/footer.php';

/*-----------function區--------------*/

//tad_repair編輯表單
function tad_repair_form($repair_sn = 0)
{
    global $xoopsUser, $xoopsTpl, $TadUpFiles, $xoopsModuleConfig;
    if (empty($xoopsUser)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NEED_LOGIN);
    }
    $user_uid  = (int) $xoopsUser->uid();
    $repair_sn = (int) $repair_sn;
    $myts      = \MyTextSanitizer::getInstance();

    //抓取預設值
    if (!empty($repair_sn)) {
        $DBV = get_tad_repair($repair_sn);
        if (empty($DBV) || empty($user_uid) || $user_uid !== (int) $DBV['repair_uid']) {
            redirect_header('index.php', 3, _MD_TADREPAIR_NO_PERMISSION);
        }
    } else {
        $DBV = [];
    }

    //設定欄位預設值
    $repair_sn      = !isset($DBV['repair_sn']) ? $repair_sn : (int) $DBV['repair_sn'];
    $repair_title   = !isset($DBV['repair_title']) ? '' : $myts->htmlSpecialChars((string) $DBV['repair_title']);
    $repair_place   = !isset($DBV['repair_place']) ? '' : $myts->htmlSpecialChars((string) $DBV['repair_place']);
    $repair_content = !isset($DBV['repair_content']) ? '' : $myts->htmlSpecialChars((string) $DBV['repair_content']);
    $repair_status  = !isset($DBV['repair_status']) ? '' : (string) $DBV['repair_status'];
    $unit_sn        = !isset($DBV['unit_sn']) ? 0 : (int) $DBV['unit_sn'];
    $fixed_status   = !isset($DBV['fixed_status']) ? '' : (string) $DBV['fixed_status'];

    if (_MD_TADREPAIR_REPAIRED == $fixed_status) {
        redirect_header('index.php', 3, _MD_TADREPAIR_CANT_MODIFY);
    }

    $op = empty($repair_sn) ? 'insert_tad_repair' : 'update_tad_repair';

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    $unit_menu_options = get_tad_repair_unit_menu_options($unit_sn);
    if (empty($unit_menu_options)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NEED_UNIT);
    }

    $unuse_cols = isset($xoopsModuleConfig['unuse_cols']) ? (array) $xoopsModuleConfig['unuse_cols'] : [];

    $xoopsTpl->assign('PHP_SELF', 'repair.php');
    $xoopsTpl->assign('unit_sn_menu_options', $unit_menu_options);
    $xoopsTpl->assign('repair_title', $repair_title);
    $xoopsTpl->assign('repair_place', $repair_place);
    $xoopsTpl->assign('repair_content', $repair_content);
    $xoopsTpl->assign('repair_status', mc2arr('repair_status', $repair_status));
    $xoopsTpl->assign('repair_sn', $repair_sn);
    $xoopsTpl->assign('op', $op);
    $xoopsTpl->assign('repair_form_title', _MD_TAD_REPAIR_FORM);
    $xoopsTpl->assign('mode', 'repair_form');
    $xoopsTpl->assign('unuse_cols', $unuse_cols);
    $xoopsTpl->assign('use_repair_content', !in_array('repair_content', $unuse_cols, true));
    $xoopsTpl->assign('use_repair_place', !in_array('repair_place', $unuse_cols, true));
    $xoopsTpl->assign('use_repair_status', !in_array('repair_status', $unuse_cols, true));
    $xoopsTpl->assign('xoops_token', $GLOBALS['xoopsSecurity']->getTokenHTML());

    //上傳表單（enctype='multipart/form-data'）
    $TadUpFiles->set_col('repair_sn', $repair_sn);
    $upform = $TadUpFiles->upform(true, 'repair_img');
    $xoopsTpl->assign('upform', $upform);
}

//取得tad_repair_unit分類選單的選項（單層選單）
function get_tad_repair_unit_menu_options($default_unit_sn = 0)
{
    global $xoopsDB;
    $sql    = 'SELECT `unit_sn`, `unit_title` FROM `' . $xoopsDB->prefix('tad_repair_unit') . '` ORDER BY `unit_sn`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $option = '';
    while (list($unit_sn, $unit_title) = $xoopsDB->fetchRow($result)) {
        $unit_sn    = (int) $unit_sn;
        $selected   = ($unit_sn == (int) $default_unit_sn) ? "selected='selected'" : '';
        $unit_title = htmlspecialchars((string) $unit_title, ENT_QUOTES, 'UTF-8');
        $option .= "<option value='{$unit_sn}' {$selected}>{$unit_title}</option>";
    }

    return $option;
}

//新增維修通報
function insert_tad_repair()
{
    global $xoopsDB, $xoopsUser, $xoopsModuleConfig, $TadUpFiles;
    if (empty($xoopsUser)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NEED_LOGIN);
    }
    $uid = (int) $xoopsUser->uid();

    $repair_title   = Request::getString('repair_title', '', 'POST');
    $repair_place   = Request::getString('repair_place', '', 'POST');
    $repair_content = Request::getString('repair_content', '', 'POST');
    $repair_status  = Request::getString('repair_status', '', 'POST');

    $fixed_status_cfg = isset($xoopsModuleConfig['fixed_status']) ? (string) $xoopsModuleConfig['fixed_status'] : '';
    $arr              = explode(';', $fixed_status_cfg);
    if (isset($arr[0]) && false !== mb_strpos($arr[0], '=')) {
        $status       = explode('=', $arr[0], 2);
        $fixed_status = $status[1] ?? '';
    } else {
        $fixed_status = $arr[0] ?? '';
    }

    $today     = date('Y-m-d H:i:s', xoops_getUserTimestamp(time()));
    $today_chk = date('Y-m-d H:i', xoops_getUserTimestamp(time()));

    $sql    = 'SELECT `repair_sn` FROM `' . $xoopsDB->prefix('tad_repair') . '` WHERE `repair_title` =? AND `repair_uid` =? AND `repair_date` LIKE ?';
    $result = Utility::query($sql, 'sis', [$repair_title, $uid, $today_chk . '%']) or Utility::web_error($sql, __FILE__, __LINE__);

    while (list($repair_sn) = $xoopsDB->fetchRow($result)) {
        redirect_header("index.php?repair_sn=$repair_sn", 3, _MD_TADREPAIR_DONT_REPEAT);
    }

    $unit_sn = Request::getInt('unit_sn', 0, 'POST');
    if (empty($unit_sn)) {
        $unit_sn = 1;
    }

    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_repair') . '` (`repair_title`, `repair_place`, `repair_content` , `repair_date` , `repair_status` , `repair_uid` , `unit_sn` , `fixed_date`, `fixed_status` , `fixed_content`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    Utility::query($sql, 'sssssiisss', [$repair_title, $repair_place, $repair_content, $today, $repair_status, $uid, $unit_sn, null, $fixed_status, '']) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $repair_sn = $xoopsDB->getInsertId();

    $TadUpFiles->set_col('repair_sn', $repair_sn);
    $TadUpFiles->upload_file('repair_img', 1280, 550, null, $repair_title, true);

    $unit = unit_admin_arr();
    $msg  = '';

    $repair_name = \XoopsUser::getUnameFromId($uid, 1);
    if (empty($repair_name)) {
        $repair_name = \XoopsUser::getUnameFromId($uid, 0);
    }

    $safe_title   = htmlspecialchars($repair_title, ENT_QUOTES, 'UTF-8');
    $safe_content = nl2br(htmlspecialchars($repair_content, ENT_QUOTES, 'UTF-8'));
    $safe_name    = htmlspecialchars((string) $repair_name, ENT_QUOTES, 'UTF-8');

    $title   = sprintf(_MD_TADREPAIR_MAIL_TITLE, $today, $repair_title);
    $content = sprintf(_MD_TADREPAIR_MAIL_CONTENT, $safe_name, $today, $safe_title, $safe_content .
        "<br> <a href='" . XOOPS_URL . "/modules/tad_repair/index.php?repair_sn={$repair_sn}'>" . XOOPS_URL . "/modules/tad_repair/index.php?repair_sn={$repair_sn}</a>");
    if (!empty($unit[$unit_sn]) && is_array($unit[$unit_sn])) {
        foreach ($unit[$unit_sn] as $admin_uid) {
            $msg .= SendEmail($admin_uid, $title, $content) . '<br>';
        }
    }
    redirect_header("index.php?repair_sn=$repair_sn", 3, $msg);

    return $repair_sn;
}

//更新tad_repair某一筆資料
function update_tad_repair($repair_sn = 0)
{
    global $xoopsDB, $xoopsUser, $TadUpFiles;
    if (empty($xoopsUser)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NEED_LOGIN);
    }
    $uid       = (int) $xoopsUser->uid();
    $repair_sn = (int) $repair_sn;

    // 伺服器端資料級權限與狀態檢查
    $DBV = get_tad_repair($repair_sn);
    if (empty($DBV) || $uid !== (int) $DBV['repair_uid']) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NO_PERMISSION);
    }
    if (_MD_TADREPAIR_REPAIRED == $DBV['fixed_status']) {
        redirect_header("index.php?repair_sn=$repair_sn", 3, _MD_TADREPAIR_CANT_MODIFY);
    }

    $repair_content = Request::getString('repair_content', '', 'POST');
    $repair_place   = Request::getString('repair_place', '', 'POST');
    $repair_title   = Request::getString('repair_title', '', 'POST');
    $repair_status  = Request::getString('repair_status', '', 'POST');
    $unit_sn        = Request::getInt('unit_sn', 0, 'POST');
    if (empty($unit_sn)) {
        $unit_sn = (int) $DBV['unit_sn'];
    }

    $today = date('Y-m-d H:i:s', xoops_getUserTimestamp(time()));

    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_repair') . '` SET
    `repair_title` = ?,
    `repair_place` = ?,
    `repair_content` = ?,
    `repair_date` = ?,
    `repair_status` = ?,
    `unit_sn` = ?
    WHERE `repair_sn` = ?';
    Utility::query($sql, 'sssssii', [$repair_title, $repair_place, $repair_content, $today, $repair_status, $unit_sn, $repair_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $TadUpFiles->set_col('repair_sn', $repair_sn);
    $TadUpFiles->upload_file('repair_img', 1280, 550, null, $repair_title, true);

    $unit = unit_admin_arr();
    $msg  = '';

    $repair_name = \XoopsUser::getUnameFromId($uid, 1);
    if (empty($repair_name)) {
        $repair_name = \XoopsUser::getUnameFromId($uid, 0);
    }

    $safe_title = htmlspecialchars($repair_title, ENT_QUOTES, 'UTF-8');
    $safe_name  = htmlspecialchars((string) $repair_name, ENT_QUOTES, 'UTF-8');

    $title   = sprintf(_MD_TADREPAIR_MAIL_UPDATE_TITLE, $today, $repair_title);
    $content = sprintf(_MD_TADREPAIR_MAIL_UPDATE_CONTENT, $safe_name, $today, $safe_title, "<a href='" . XOOPS_URL . "/modules/tad_repair/index.php?repair_sn={$repair_sn}'>" . XOOPS_URL . "/modules/tad_repair/index.php?repair_sn={$repair_sn}</a>");
    if (!empty($unit[$unit_sn]) && is_array($unit[$unit_sn])) {
        foreach ($unit[$unit_sn] as $admin_uid) {
            $msg .= SendEmail($admin_uid, $title, $content) . '<br>';
        }
    }
    redirect_header("index.php?repair_sn=$repair_sn", 3, $msg);

    return $repair_sn;
}

//tad_repair回覆表單
function tad_fixed_form($repair_sn = 0)
{
    global $xoopsUser, $xoopsTpl, $TadUpFiles;
    if (empty($xoopsUser)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NEED_LOGIN);
    }
    $user_uid  = (int) $xoopsUser->uid();
    $repair_sn = (int) $repair_sn;
    $myts      = \MyTextSanitizer::getInstance();

    //取得各單位的管理員陣列
    $unit_admin_arr = unit_admin_arr();

    //抓取預設值
    if (empty($repair_sn)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NO_DATA);
    }
    $DBV = get_tad_repair($repair_sn);
    if (empty($DBV)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NO_DATA);
    }

    $unit_sn = (int) $DBV['unit_sn'];
    if (!isset($unit_admin_arr[$unit_sn]) || !in_array($user_uid, $unit_admin_arr[$unit_sn], true)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NOT_ADMIN);
    }

    $repair_sn      = (int) $DBV['repair_sn'];
    $repair_title   = $myts->htmlSpecialChars((string) $DBV['repair_title']);
    $repair_content = $myts->displayTarea((string) $DBV['repair_content'], 0, 0, 0, 0, 1);
    $repair_status  = $myts->htmlSpecialChars((string) $DBV['repair_status']);
    $fixed_status   = (string) $DBV['fixed_status'];
    $fixed_content  = $myts->htmlSpecialChars((string) $DBV['fixed_content']);

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    $unit       = Tools::get_tad_repair_unit($unit_sn);
    $unit_title = $myts->htmlSpecialChars((string) ($unit['unit_title'] ?? ''));

    $xoopsTpl->assign('PHP_SELF', 'repair.php');
    $xoopsTpl->assign('repair_title', $repair_title);
    $xoopsTpl->assign('repair_content', $repair_content);
    $xoopsTpl->assign('repair_status', $repair_status);
    $xoopsTpl->assign('unit_title', $unit_title);
    $xoopsTpl->assign('fixed_status', mc2arr('fixed_status', $fixed_status));
    $xoopsTpl->assign('fixed_content', $fixed_content);
    $xoopsTpl->assign('repair_sn', $repair_sn);
    $xoopsTpl->assign('fixed_form_title', _MD_TAD_FIXED_FORM);
    $xoopsTpl->assign('mode', 'fixed_form');
    $xoopsTpl->assign('xoops_token', $GLOBALS['xoopsSecurity']->getTokenHTML());

    //上傳表單（enctype='multipart/form-data'）
    $TadUpFiles->set_col('fixed_sn', $repair_sn);
    $upform = $TadUpFiles->upform(true, 'fixed_img');
    $xoopsTpl->assign('upform', $upform);
}

//更新處理狀態
function update_tad_fixed($repair_sn = 0)
{
    global $xoopsDB, $xoopsUser, $TadUpFiles;
    if (empty($xoopsUser)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NEED_LOGIN);
    }
    $uid       = (int) $xoopsUser->uid();
    $repair_sn = (int) $repair_sn;

    // 伺服器端資料級權限驗證：須為該報修單所屬單位管理員
    $DBV = get_tad_repair($repair_sn);
    if (empty($DBV)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NO_DATA);
    }
    $unit_sn        = (int) $DBV['unit_sn'];
    $unit_admin_arr = unit_admin_arr();
    if (!isset($unit_admin_arr[$unit_sn]) || !in_array($uid, $unit_admin_arr[$unit_sn], true)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NOT_ADMIN);
    }

    $fixed_content = Request::getString('fixed_content', '', 'POST');
    $fixed_status  = Request::getString('fixed_status', '', 'POST');

    $today = date('Y-m-d H:i:s', xoops_getUserTimestamp(time()));

    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_repair') . '` SET
    `fixed_uid` = ?,
    `fixed_date` = ?,
    `fixed_status` = ?,
    `fixed_content` = ?
    WHERE `repair_sn` = ?';
    Utility::query($sql, 'isssi', [$uid, $today, $fixed_status, $fixed_content, $repair_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $fixed_name = \XoopsUser::getUnameFromId($uid, 1);
    if (empty($fixed_name)) {
        $fixed_name = \XoopsUser::getUnameFromId($uid, 0);
    }

    $TadUpFiles->set_col('fixed_sn', $repair_sn);
    $TadUpFiles->upload_file('fixed_img', 1280, 550, null, $fixed_content, true);

    $safe_title = htmlspecialchars((string) $DBV['repair_title'], ENT_QUOTES, 'UTF-8');
    $safe_name  = htmlspecialchars((string) $fixed_name, ENT_QUOTES, 'UTF-8');

    $title   = sprintf(_MD_TADREPAIR_MAIL_FIXED_TITLE, $today, $DBV['repair_title']);
    $content = sprintf(_MD_TADREPAIR_MAIL_FIXED_CONTENT, $safe_name, $today, $safe_title, "<a href='" . XOOPS_URL . "/modules/tad_repair/index.php?repair_sn={$repair_sn}'>" . XOOPS_URL . "/modules/tad_repair/index.php?repair_sn={$repair_sn}</a>");

    $msg = SendEmail($DBV['repair_uid'], $title, $content);

    redirect_header("index.php?repair_sn=$repair_sn", 3, $msg);

    return $repair_sn;
}
