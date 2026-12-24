<?php
use Xmf\Request;
use XoopsModules\Tadtools\BootstrapTable;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
$GLOBALS['xoopsOption']['template_main'] = 'tad_repair_admin.tpl';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';

/*-----------執行動作判斷區----------*/
$op        = Request::getString('op');
$repair_sn = Request::getInt('repair_sn');
$unit_sn   = Request::getInt('unit_sn');

switch ($op) {
    //刪除資料
    case 'delete_tad_repair':
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            redirect_header('main.php', 3, _MD_TADREPAIR_NO_PERMISSION);
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header('main.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        delete_tad_repair($repair_sn);
        header('location: main.php');
        exit;

    default:
        list_adm_tad_repair();
        BootstrapTable::render();
        $op = 'list_adm_tad_repair';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
require_once __DIR__ . '/footer.php';

/*-----------function區--------------*/

//列出所有tad_repair資料
function list_adm_tad_repair()
{
    global $xoopsDB, $xoopsTpl;

    $myts        = \MyTextSanitizer::getInstance();
    $SweetAlert2 = new SweetAlert2();
    $SweetAlert2->setVar('method', 'post');
    $SweetAlert2->render('delete_tad_repair_func', 'main.php', [
        'op'                  => 'delete_tad_repair',
        'XOOPS_TOKEN_REQUEST' => $GLOBALS['xoopsSecurity']->createToken(),
        'repair_sn',
    ]);

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_repair') . '` ORDER BY `repair_date` DESC';

    //預先取得單位清單避免 N+1 查詢
    $unit_list = get_tad_repair_unit_list();

    //Utility::getPageBar($原sql語法, 每頁顯示幾筆資料, 最多顯示幾個頁數選項);
    $PageBar = Utility::getPageBar($sql, 20, 10);
    $bar     = $PageBar['bar'];
    $sql     = $PageBar['sql'];

    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_content = [];
    $i           = 0;
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $repair_sn     = (int) $all['repair_sn'];
        $repair_uid    = (int) $all['repair_uid'];
        $fixed_uid     = (int) $all['fixed_uid'];
        $unit_sn       = (int) $all['unit_sn'];
        $repair_date   = (string) ($all['repair_date'] ?? '');
        $fixed_date    = (empty($all['fixed_date']) || '0000-00-00 00:00:00' === $all['fixed_date']) ? '' : (string) $all['fixed_date'];
        $repair_title  = (string) ($all['repair_title'] ?? '');
        $repair_status = (string) ($all['repair_status'] ?? '');
        $fixed_status  = (string) ($all['fixed_status'] ?? '');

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

        $all_content[$i]['repair_sn']     = $repair_sn;
        $all_content[$i]['repair_date']   = $myts->htmlSpecialChars($repair_date);
        $all_content[$i]['prefix']        = '';
        $all_content[$i]['repair_title']  = $myts->htmlSpecialChars($repair_title);
        $all_content[$i]['repair_name']   = $myts->htmlSpecialChars((string) $repair_name);
        $all_content[$i]['unit_title']    = $myts->htmlSpecialChars((string) ($unit_list[$unit_sn] ?? ''));
        $all_content[$i]['repair_status'] = $myts->htmlSpecialChars($repair_status);
        $all_content[$i]['fixed_name']    = $myts->htmlSpecialChars((string) $fixed_name);
        $all_content[$i]['fixed_date']    = $myts->htmlSpecialChars($fixed_date);
        $all_content[$i]['fixed_status']  = $myts->htmlSpecialChars($fixed_status);
        $i++;
    }

    $xoopsTpl->assign('bar', $bar);
    $xoopsTpl->assign('all_content', $all_content);
}

//刪除tad_repair某筆資料
function delete_tad_repair($repair_sn = 0)
{
    global $xoopsDB;
    $repair_sn = (int) $repair_sn;
    if (empty($repair_sn)) {
        return;
    }
    $attachments = tad_repair_files();
    $sql         = 'DELETE FROM `' . $xoopsDB->prefix('tad_repair') . '` WHERE `repair_sn` =?';
    Utility::query($sql, 'i', [$repair_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    //報修與回覆的附件一併刪除
    $attachments->item('repair_sn', $repair_sn)->deleteAll(force: true);
    $attachments->item('fixed_sn', $repair_sn)->deleteAll(force: true);
}
