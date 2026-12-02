<?php
use Xmf\Request;
use XoopsModules\Tadtools\BootstrapTable;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\Tmt;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_repair\Tools;
/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'tad_repair_admin.tpl';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';

/*-----------執行動作判斷區----------*/
$op        = Request::getString('op');
$repair_sn = Request::getInt('repair_sn');
$unit_sn   = Request::getInt('unit_sn');

switch ($op) {
    //新增資料
    case 'insert_tad_repair_unit':
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            redirect_header('unit.php', 3, _MD_TADREPAIR_NO_PERMISSION);
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header('unit.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        $unit_sn = insert_tad_repair_unit();
        header('location: unit.php');
        exit;

    //更新資料
    case 'update_tad_repair_unit':
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            redirect_header('unit.php', 3, _MD_TADREPAIR_NO_PERMISSION);
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header('unit.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        update_tad_repair_unit($unit_sn);
        header('location: unit.php');
        exit;

    //刪除資料
    case 'delete_tad_repair_unit':
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            redirect_header('unit.php', 3, _MD_TADREPAIR_NO_PERMISSION);
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header('unit.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        delete_tad_repair_unit($unit_sn);
        header('location: unit.php');
        exit;

    //輸入表格
    case 'tad_repair_unit_form':
        tad_repair_unit_form($unit_sn);
        break;

    //預設動作
    default:
        list_tad_repair_unit();
        BootstrapTable::render();
        $op = 'list_tad_repair_unit';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
require_once __DIR__ . '/footer.php';

/*-----------function區--------------*/
//tad_repair_unit編輯表單
function tad_repair_unit_form($unit_sn = 0)
{
    global $xoopsDB, $xoopsTpl;

    $myts    = \MyTextSanitizer::getInstance();
    $unit_sn = (int) $unit_sn;

    //抓取預設值
    if (!empty($unit_sn)) {
        $DBV = Tools::get_tad_repair_unit($unit_sn);
    } else {
        $DBV = [];
    }

    //設定欄位預設值
    $unit_sn    = !isset($DBV['unit_sn']) ? $unit_sn : (int) $DBV['unit_sn'];
    $unit_title = !isset($DBV['unit_title']) ? '' : $myts->htmlSpecialChars((string) $DBV['unit_title']);
    $unit_admin = !isset($DBV['unit_admin']) ? [1] : array_filter(array_map('intval', explode(',', (string) $DBV['unit_admin'])));

    $op = empty($unit_sn) ? 'insert_tad_repair_unit' : 'update_tad_repair_unit';

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    $to_arr = $from_arr = $hidden_arr = [];
    $sql    = 'SELECT `uid`, `uname`, `name`, `email` FROM `' . $xoopsDB->prefix('users') . '` ORDER BY `name`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    while (list($uid, $uname, $name, $email) = $xoopsDB->fetchRow($result)) {
        $uid   = (int) $uid;
        $name  = empty($name) ? $uname : $name;
        $label = $myts->htmlSpecialChars("[{$uid}] {$name} ({$uname} : {$email})");
        if (in_array($uid, $unit_admin, true)) {
            $to_arr[$uid] = $label;
        } else {
            $from_arr[$uid] = $label;
        }
    }
    $new_to_arr = [];
    foreach ($unit_admin as $uid) {
        if (isset($to_arr[$uid])) {
            $new_to_arr[$uid] = $to_arr[$uid];
        }
    }
    $hidden_arr['unit_sn']             = $unit_sn;
    $hidden_arr['op']                  = $op;
    $hidden_arr['XOOPS_TOKEN_REQUEST'] = $GLOBALS['xoopsSecurity']->createToken();
    $tmt_box                           = Tmt::render('unit_admin', $from_arr, $new_to_arr, $hidden_arr, false, true);
    $xoopsTpl->assign('tmt_box', $tmt_box);

    $xoopsTpl->assign('unit_sn', $unit_sn);
    $xoopsTpl->assign('unit_title', $unit_title);
    $xoopsTpl->assign('unit_admin', implode(',', $unit_admin));
    $xoopsTpl->assign('next_op', $op);
    $xoopsTpl->assign('op', 'tad_repair_unit_form');
}

//新增資料到tad_repair_unit中
function insert_tad_repair_unit()
{
    global $xoopsDB;

    $unit_title = Request::getString('unit_title', '', 'POST');
    $raw_admin  = Request::getString('unit_admin', '', 'POST');
    $admin_ids  = array_filter(array_map('intval', explode(',', $raw_admin)));
    $unit_admin = empty($admin_ids) ? '1' : implode(',', $admin_ids);

    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_repair_unit') . '` (`unit_title`, `unit_admin`) VALUES (?, ?)';
    Utility::query($sql, 'ss', [$unit_title, $unit_admin]) or Utility::web_error($sql, __FILE__, __LINE__);

    return $xoopsDB->getInsertId();
}

//更新tad_repair_unit某一筆資料
function update_tad_repair_unit($unit_sn = 0)
{
    global $xoopsDB;

    $unit_sn    = (int) $unit_sn;
    $unit_title = Request::getString('unit_title', '', 'POST');
    $raw_admin  = Request::getString('unit_admin', '', 'POST');
    $admin_ids  = array_filter(array_map('intval', explode(',', $raw_admin)));
    $unit_admin = empty($admin_ids) ? '1' : implode(',', $admin_ids);

    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_repair_unit') . '` SET `unit_title` = ?, `unit_admin` = ? WHERE `unit_sn` = ?';
    Utility::query($sql, 'ssi', [$unit_title, $unit_admin, $unit_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    return $unit_sn;
}

//列出所有tad_repair_unit資料
function list_tad_repair_unit()
{
    global $xoopsDB, $xoopsTpl;

    $myts        = \MyTextSanitizer::getInstance();
    $SweetAlert2 = new SweetAlert2();
    $SweetAlert2->setVar('method', 'post');
    $SweetAlert2->render('delete_tad_repair_unit_func', 'unit.php', [
        'op'                  => 'delete_tad_repair_unit',
        'XOOPS_TOKEN_REQUEST' => $GLOBALS['xoopsSecurity']->createToken(),
        'unit_sn',
    ]);

    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_repair_unit') . '`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_content = [];
    $i           = 0;
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $unit_sn    = (int) $all['unit_sn'];
        $unit_title = (string) ($all['unit_title'] ?? '');
        $unit_admin = (string) ($all['unit_admin'] ?? '');

        $unit_admin_arr  = array_filter(array_map('intval', explode(',', $unit_admin)));
        $unit_admin_name = [];
        foreach ($unit_admin_arr as $uid) {
            $uid_name = \XoopsUser::getUnameFromId($uid, 1);
            if (empty($uid_name)) {
                $uid_name = \XoopsUser::getUnameFromId($uid, 0);
            }
            if (!empty($uid_name)) {
                $unit_admin_name[] = $myts->htmlSpecialChars((string) $uid_name);
            }
        }
        $unit_admin_list = implode(_AND, $unit_admin_name);

        $all_content[$i]['unit_sn']         = $unit_sn;
        $all_content[$i]['unit_title']      = $myts->htmlSpecialChars($unit_title);
        $all_content[$i]['unit_admin_list'] = $unit_admin_list;
        $i++;
    }

    $xoopsTpl->assign('all_content', $all_content);
}

//刪除tad_repair_unit某筆資料
function delete_tad_repair_unit($unit_sn = 0)
{
    global $xoopsDB;
    $unit_sn = (int) $unit_sn;
    if (empty($unit_sn)) {
        return;
    }
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_repair_unit') . '` WHERE `unit_sn` = ?';
    Utility::query($sql, 'i', [$unit_sn]) or Utility::web_error($sql, __FILE__, __LINE__);
}
