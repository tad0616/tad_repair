<?php
use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_repair\Tools')) {
    require XOOPS_ROOT_PATH . '/modules/tad_repair/preloads/autoloader.php';
}

//區塊主函式 (待修通報(wait_to_repair))
function wait_to_repair($options)
{
    global $xoopsDB, $xoTheme;
    $xoTheme->addStylesheet('modules/tadtools/css/vertical_menu.css');

    $myts = \MyTextSanitizer::getInstance();

    // 預先載入單位清單避免 N+1 查詢
    $unit_list = [];
    $u_sql     = 'SELECT `unit_sn`, `unit_title` FROM `' . $xoopsDB->prefix('tad_repair_unit') . '`';
    $u_res     = Utility::query($u_sql);
    if ($u_res) {
        while (list($u_sn, $u_title) = $xoopsDB->fetchRow($u_res)) {
            $unit_list[(int) $u_sn] = $u_title;
        }
    }

    $limit  = !empty($options[0]) ? max(1, (int) $options[0]) : 20;
    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_repair') . '` WHERE `fixed_status` != ? ORDER BY `repair_date` DESC LIMIT ?';
    $result = Utility::query($sql, 'si', [_MB_TADREPAIR_REPAIRED, $limit]) or Utility::web_error($sql, __FILE__, __LINE__);

    $block   = [];
    $i       = 0;
    $content = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $repair_sn     = (int) $all['repair_sn'];
        $repair_uid    = (int) $all['repair_uid'];
        $unit_sn       = (int) $all['unit_sn'];
        $repair_date   = empty($all['repair_date']) ? '' : mb_substr((string) $all['repair_date'], 0, 10);
        $repair_status = (string) ($all['repair_status'] ?? '');
        $fixed_status  = (string) ($all['fixed_status'] ?? '');
        $repair_title  = (string) ($all['repair_title'] ?? '');
        $repair_place  = (string) ($all['repair_place'] ?? '');

        $repair_name = '';
        if ($repair_uid) {
            $repair_name = \XoopsUser::getUnameFromId($repair_uid, 1);
            if (empty($repair_name)) {
                $repair_name = \XoopsUser::getUnameFromId($repair_uid, 0);
            }
        }

        $content[$i]['repair_date']   = $myts->htmlSpecialChars($repair_date);
        $content[$i]['repair_status'] = $myts->htmlSpecialChars($repair_status);
        $content[$i]['unit_title']    = $myts->htmlSpecialChars((string) ($unit_list[$unit_sn] ?? ''));
        $content[$i]['fixed_status']  = $myts->htmlSpecialChars($fixed_status);
        $content[$i]['repair_sn']     = $repair_sn;
        $content[$i]['repair_title']  = $myts->htmlSpecialChars($repair_title);
        $content[$i]['repair_name']   = $myts->htmlSpecialChars((string) $repair_name);
        $content[$i]['repair_place']  = $myts->htmlSpecialChars($repair_place);
        $i++;
    }
    $block['content'] = $content;

    return $block;
}
