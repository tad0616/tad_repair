<?php
use Xmf\Request;
use XoopsModules\Tadtools\BootstrapTable;
use XoopsModules\Tadtools\FooTable;
use XoopsModules\Tadtools\TadUpFiles;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_repair\Tools;

/*-----------引入檔案區--------------*/
require __DIR__ . '/header.php';
$xoopsOption['template_main'] = 'tad_repair_index.tpl';
require_once XOOPS_ROOT_PATH . '/header.php';

/*-----------執行動作判斷區----------*/
$op           = Request::getString('op');
$repair_sn    = Request::getInt('repair_sn');
$unit_sn      = Request::getInt('unit_sn');
$unit_menu_sn = Request::getInt('unit_menu_sn');
$fixed_status = Request::getString('fixed_status');
$new_unit_sn  = Request::getInt('new_unit_sn');
$files_sn     = Request::getInt('files_sn');

switch ($op) {
    //下載檔案
    case 'tufdl':
        $TadUpFiles = new TadUpFiles('tad_repair');
        $TadUpFiles->add_file_counter($files_sn, false, true);
        exit;

    case 'move_to_unit':
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            redirect_header("index.php?repair_sn=$repair_sn", 3, _MD_TADREPAIR_NO_PERMISSION);
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header("index.php?repair_sn=$repair_sn", 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        move_to_unit($repair_sn, $new_unit_sn);
        header("location: index.php?repair_sn=$repair_sn");
        exit;

    //預設動作
    default:
        if (empty($repair_sn)) {
            list_tad_repair($unit_menu_sn, $fixed_status);
            BootstrapTable::render();
            $xoopsTpl->assign('xoops_pagetitle', _MD_TADREPAIR_HOME);
            $op = 'list_tad_repair';
        } else {
            show_one_tad_repair($repair_sn);
            $op = 'show_one_tad_repair';
        }
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoopsTpl->assign('jquery', Utility::get_jquery(true));
$xoopsTpl->assign('now_op', $op);
$xoTheme->addStylesheet(XOOPS_URL . '/modules/tad_repair/css/module.css');
require_once XOOPS_ROOT_PATH . '/footer.php';

/*-----------function區--------------*/

//列出所有tad_repair資料
function list_tad_repair($def_unit_menu_sn = '', $def_fixed_status = '', $show_function = 0, $mode = '')
{
    global $xoopsDB, $xoopsUser, $xoopsTpl, $xoopsModuleConfig;

    $FooTable = new FooTable();
    $FooTable->render();

    $myts = \MyTextSanitizer::getInstance();

    $fixed_status_list = mc2arr('fixed_status', $def_fixed_status, true, 'return');
    array_unshift($fixed_status_list, _MD_TADREPAIR_REPAIR_FIXED_FILTER);

    $unit_menu    = get_tad_repair_unit_list();
    $unit_titles  = $unit_menu;
    $unit_menu[0] = _MD_TADREPAIR_REPAIR_UNIT_FILTER;

    //顯示條件
    $and_fixed        = '';
    $and_unit         = '';
    $def_unit_menu_sn = (int) $def_unit_menu_sn;
    if ('' !== (string) $def_fixed_status && '0' !== (string) $def_fixed_status) {
        $def_fixed_status_sql = $xoopsDB->escape((string) $def_fixed_status);
        $and_fixed            = "  and `fixed_status` = '{$def_fixed_status_sql}'  ";
    }

    if ($def_unit_menu_sn > 0) {
        $and_unit = "  and  `unit_sn` = {$def_unit_menu_sn}   ";
    }

    $uid = ($xoopsUser) ? (int) $xoopsUser->uid() : 0;
    $sql = 'select * from `' . $xoopsDB->prefix('tad_repair') . "`   where 1   $and_fixed    $and_unit    order by `repair_date` desc";

    //取得各單位的管理員陣列
    $unit_admin_arr = unit_admin_arr();
    //Utility::getPageBar($原sql語法, 每頁顯示幾筆資料, 最多顯示幾個頁數選項);
    $PageBar = Utility::getPageBar($sql, 20, 10);
    $bar     = $PageBar['bar'];
    $sql     = $PageBar['sql'];
    $total   = $PageBar['total'];

    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_content = [];
    $i           = 0;

    $repair_color = get_color('repair_status');
    $status_color = get_color('fixed_status');

    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        //以下會產生這些變數： $repair_sn , $repair_title , $repair_content , $repair_date , $repair_status , $repair_uid , $unit_sn , $fixed_uid , $fixed_date , $fixed_status , $fixed_content
        foreach ($all as $k => $v) {
            $$k = $v;
        }

        $repair_name = '';
        if ($repair_uid) {
            $repair_name = \XoopsUser::getUnameFromId($repair_uid, 1);
            if (empty($repair_name)) {
                $repair_name = \XoopsUser::getUnameFromId($repair_uid, 0);
            }
        }

        $fixed_name = '';
        if ($fixed_uid) {
            $fixed_name = \XoopsUser::getUnameFromId($fixed_uid, 1);
            if (empty($fixed_name)) {
                $fixed_name = \XoopsUser::getUnameFromId($fixed_uid, 0);
            }
        }

        $repair_date_str = empty($repair_date) ? '' : mb_substr((string) $repair_date, 0, 10);
        $fixed_date_str  = (empty($fixed_date) || '0000-00-00 00:00:00' === $fixed_date) ? '' : mb_substr((string) $fixed_date, 0, 10);

        $repair_sn        = (int) $repair_sn;
        $unit_sn          = (int) $unit_sn;
        $r_color          = $myts->htmlSpecialChars((string) ($repair_color[$repair_status] ?? ''));
        $s_color          = $myts->htmlSpecialChars((string) ($status_color[$fixed_status] ?? ''));
        $repair_status_h  = $myts->htmlSpecialChars((string) $repair_status);
        $fixed_status_h   = $myts->htmlSpecialChars((string) $fixed_status);

        $fixed_status_html = (isset($unit_admin_arr[$unit_sn]) && in_array($uid, $unit_admin_arr[$unit_sn], true))
            ? "<a href='repair.php?op=tad_fixed_form&repair_sn={$repair_sn}' style='color: {$s_color};'>{$fixed_status_h}</a>"
            : "<span style='color: {$s_color};'>{$fixed_status_h}</span>";

        $unit_title   = $myts->htmlSpecialChars((string) ($unit_titles[$unit_sn] ?? ''));
        $repair_title = empty($repair_title) ? '---' : $myts->htmlSpecialChars((string) $repair_title);
        $repair_place = $myts->htmlSpecialChars((string) $repair_place);
        $repair_name  = $myts->htmlSpecialChars((string) $repair_name);
        $fixed_name   = $myts->htmlSpecialChars((string) $fixed_name);
        $fixed_date_h = $myts->htmlSpecialChars($fixed_date_str);

        $all_content[$i]['repair_sn']     = $repair_sn;
        $all_content[$i]['repair_date']   = $myts->htmlSpecialChars($repair_date_str);
        $all_content[$i]['repair_title']  = "<a href='index.php?repair_sn={$repair_sn}'>{$repair_title}</a>";
        $all_content[$i]['repair_place']  = $repair_place;
        $all_content[$i]['repair_name']   = $repair_name;
        $all_content[$i]['unit_title']    = $unit_title;
        $all_content[$i]['repair_status'] = "<span style='color:{$r_color}'>{$repair_status_h}</span>";
        $all_content[$i]['fixed_name']    = $fixed_name;
        $all_content[$i]['fixed_date']    = $fixed_date_h;
        $all_content[$i]['fixed_status']  = $fixed_status_html;
        $i++;
    }

    if ('return' === $mode) {
        return $all_content;
    }

    $add_button = ($show_function) ? "<a href='index.php?op=tad_repair_form' class='link_button_r'>" . _TAD_ADD . '</a>' : '';

    $sql    = 'SELECT DISTINCT LEFT(`repair_date`, 7) AS `ym` FROM `' . $xoopsDB->prefix('tad_repair') . '` WHERE `repair_date` IS NOT NULL ORDER BY `ym` DESC';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_repair_ym = [];
    while (list($ym) = $xoopsDB->fetchRow($result)) {
        if (!empty($ym) && '0000-00' !== $ym) {
            $all_repair_ym[] = ['ym' => $myts->htmlSpecialChars((string) $ym)];
        }
    }

    $show_cols  = isset($xoopsModuleConfig['show_cols']) ? (array) $xoopsModuleConfig['show_cols'] : [];
    $unuse_cols = isset($xoopsModuleConfig['unuse_cols']) ? (array) $xoopsModuleConfig['unuse_cols'] : [];
    $col_show   = [
        'repair_date'   => in_array('repair_date', $show_cols, true),
        'repair_place'  => in_array('repair_place', $show_cols, true) && !in_array('repair_place', $unuse_cols, true),
        'repair_uid'    => in_array('repair_uid', $show_cols, true),
        'unit_sn'       => in_array('unit_sn', $show_cols, true),
        'repair_status' => in_array('repair_status', $show_cols, true) && !in_array('repair_status', $unuse_cols, true),
        'fixed_uid'     => in_array('fixed_uid', $show_cols, true),
        'fixed_date'    => in_array('fixed_date', $show_cols, true),
        'fixed_status'  => in_array('fixed_status', $show_cols, true),
    ];

    $xoopsTpl->assign('repair_ym', $all_repair_ym);
    $xoopsTpl->assign('content', $all_content);
    $xoopsTpl->assign('add_button', $add_button);
    $xoopsTpl->assign('bar', $bar);
    $xoopsTpl->assign('mode', 'list');
    $xoopsTpl->assign('FooTableJS', '');

    $xoopsTpl->assign('fixed_status_list', $fixed_status_list);
    $xoopsTpl->assign('unit_menu', $unit_menu);
    $xoopsTpl->assign('def_fixed_status', $def_fixed_status);
    $xoopsTpl->assign('def_unit_menu_sn', $def_unit_menu_sn);
    $xoopsTpl->assign('now_op', 'list_tad_repair');
    $xoopsTpl->assign('show_cols', $show_cols);
    $xoopsTpl->assign('unuse_cols', $unuse_cols);
    $xoopsTpl->assign('col_show', $col_show);

    //return $main;
}

//以流水號秀出某筆tad_repair資料內容
function show_one_tad_repair($repair_sn = '')
{
    global $xoopsDB, $xoopsUser, $xoopsTpl, $xoopsModuleConfig;

    $repair_sn = (int) $repair_sn;
    if (empty($repair_sn)) {
        return;
    }

    $myts = \MyTextSanitizer::getInstance();
    //取得使用者編號
    $uid = ($xoopsUser) ? (int) $xoopsUser->uid() : 0;

    //取得各單位的管理員陣列
    $unit_admin_arr = unit_admin_arr();

    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_repair') . '` WHERE `repair_sn` =?';
    $result = Utility::query($sql, 'i', [$repair_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $all = $xoopsDB->fetchArray($result);
    if (empty($all)) {
        redirect_header('index.php', 3, _MD_TADREPAIR_NO_DATA);
    }

    //以下會產生這些變數： $repair_sn , $repair_title , $repair_content , $repair_date , $repair_status , $repair_uid , $unit_sn , $fixed_uid , $fixed_date , $fixed_status , $fixed_content
    foreach ($all as $k => $v) {
        $$k = $v;
    }

    $repair_sn  = (int) $repair_sn;
    $unit_sn    = (int) $unit_sn;
    $repair_uid = (int) $repair_uid;

    $modify_link = ($uid > 0 && $uid === $repair_uid && _MD_TADREPAIR_REPAIRED != $fixed_status) ? "<a href='repair.php?op=tad_repair_form&repair_sn={$repair_sn}' class='btn btn-warning pull-right float-right pull-end'>" . _TAD_EDIT . '</a>' : '';

    $fixed_link = ($uid > 0 && isset($unit_admin_arr[$unit_sn]) && in_array($uid, $unit_admin_arr[$unit_sn], true)) ? "<a href='repair.php?op=tad_fixed_form&repair_sn={$repair_sn}' class='btn btn-info pull-right float-right pull-end'>" . _MD_TAD_FIXED_FORM . '</a>' : '';

    $repair_name = '';
    if ($repair_uid) {
        $repair_name = \XoopsUser::getUnameFromId($repair_uid, 1);
        if (empty($repair_name)) {
            $repair_name = \XoopsUser::getUnameFromId($repair_uid, 0);
        }
    }

    $fixed_name = '';
    if ($fixed_uid) {
        $fixed_name = \XoopsUser::getUnameFromId($fixed_uid, 1);
        if (empty($fixed_name)) {
            $fixed_name = \XoopsUser::getUnameFromId($fixed_uid, 0);
        }
    }

    $repair_title   = $myts->htmlSpecialChars((string) $repair_title);
    $repair_place   = $myts->htmlSpecialChars((string) $repair_place);
    $repair_date    = $myts->htmlSpecialChars((string) $repair_date);
    $repair_name    = $myts->htmlSpecialChars((string) $repair_name);
    $repair_status  = $myts->htmlSpecialChars((string) $repair_status);
    $repair_content = $myts->displayTarea((string) $repair_content, 0, 0, 0, 0, 1);

    $fixed_date    = (empty($fixed_date) || '0000-00-00 00:00:00' === $fixed_date) ? '' : $myts->htmlSpecialChars((string) $fixed_date);
    $fixed_name    = $myts->htmlSpecialChars((string) $fixed_name);
    $fixed_status  = $myts->htmlSpecialChars((string) $fixed_status);
    $fixed_content = $myts->displayTarea((string) $fixed_content, 0, 0, 0, 0, 1);

    $unit       = Tools::get_tad_repair_unit($unit_sn);
    $unit_title = $myts->htmlSpecialChars((string) ($unit['unit_title'] ?? ''));

    $unit_menu_raw = get_tad_repair_unit_list();
    $unit_menu     = [];
    foreach ($unit_menu_raw as $sn => $title) {
        $unit_menu[$sn] = $myts->htmlSpecialChars((string) $title);
    }

    $unuse_cols = isset($xoopsModuleConfig['unuse_cols']) ? (array) $xoopsModuleConfig['unuse_cols'] : [];

    $xoopsTpl->assign('repair_title', $repair_title);
    $xoopsTpl->assign('repair_place', $repair_place);
    $xoopsTpl->assign('repair_date', $repair_date);
    $xoopsTpl->assign('repair_status', $repair_status);
    $xoopsTpl->assign('repair_name', $repair_name);
    $xoopsTpl->assign('repair_content', $repair_content);
    $xoopsTpl->assign('repair_sn', $repair_sn);
    $xoopsTpl->assign('modify_link', $modify_link);
    $xoopsTpl->assign('fixed_link', $fixed_link);
    $xoopsTpl->assign('unit_sn', $unit_sn);
    $xoopsTpl->assign('fixed_uid', $fixed_uid);

    $xoopsTpl->assign('xoops_pagetitle', "[{$repair_sn}]" . _MD_TADREPAIR_FIXED_NOTICE);
    $xoopsTpl->assign('unit_title', $unit_title);
    $xoopsTpl->assign('fixed_status', $fixed_status);
    $xoopsTpl->assign('fixed_content', $fixed_content);
    $xoopsTpl->assign('fixed_date', $fixed_date);
    $xoopsTpl->assign('fixed_name', $fixed_name);
    $xoopsTpl->assign('now_op', 'show_one');
    $xoopsTpl->assign('unuse_cols', $unuse_cols);
    $xoopsTpl->assign('use_repair_place', !in_array('repair_place', $unuse_cols, true));
    $xoopsTpl->assign('use_repair_status', !in_array('repair_status', $unuse_cols, true));
    $xoopsTpl->assign('unit_menu', $unit_menu);
    $xoopsTpl->assign('xoops_token', $GLOBALS['xoopsSecurity']->getTokenHTML());

    //return $main;

    $TadUpFiles = new TadUpFiles('tad_repair');
    $TadUpFiles->set_col('repair_sn', $repair_sn);
    $show_files = $TadUpFiles->show_files();
    $xoopsTpl->assign('show_files', $show_files);
    //上傳表單name, 是否縮圖, 顯示模式 (filename、small), 顯示描述, 顯示下載次數, 數量限制, 自訂路徑, 加密, 自動播放時間(0 or 3000)
    //show_files($upname="",$thumb=true,$show_mode="",$show_description=false,$show_dl=false,$limit=NULL,$path=NULL,$hash=false,$playSpeed=5000)

    $TadUpFiles->set_col('fixed_sn', $repair_sn);
    $show_fixed = $TadUpFiles->show_files();
    $xoopsTpl->assign('show_fixed', $show_fixed);
}

function move_to_unit($repair_sn, $new_unit_sn)
{
    global $xoopsDB, $xoopsUser;

    $repair_sn   = (int) $repair_sn;
    $new_unit_sn = (int) $new_unit_sn;
    if (empty($repair_sn) || empty($new_unit_sn) || empty($xoopsUser)) {
        return;
    }

    $repair = get_tad_repair($repair_sn);
    if (empty($repair) || !empty($repair['fixed_uid'])) {
        return;
    }

    $real_unit_sn = (int) $repair['unit_sn'];
    // 確認目標單位存在
    $target_unit = Tools::get_tad_repair_unit($new_unit_sn);
    if (empty($target_unit)) {
        return;
    }

    // 取得使用者編號與各單位管理員陣列，依資料庫實際 unit_sn 驗權
    $uid            = (int) $xoopsUser->uid();
    $unit_admin_arr = unit_admin_arr();

    if (isset($unit_admin_arr[$real_unit_sn]) && in_array($uid, $unit_admin_arr[$real_unit_sn], true)) {
        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_repair') . '` SET `unit_sn` = ? WHERE `repair_sn` = ?';
        Utility::query($sql, 'ii', [$new_unit_sn, $repair_sn]) or Utility::web_error($sql, __FILE__, __LINE__);
    }
}
