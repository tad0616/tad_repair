<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
require_once __DIR__ . '/header.php';

// 僅限已登入使用者下載月報表
if (empty($xoopsUser)) {
    redirect_header('index.php', 3, _MD_TADREPAIR_NEED_LOGIN);
}

$ym = Request::getString('ym');
if (!isValidFormat($ym)) {
    redirect_header('index.php', 3, _MD_TADREPAIR_ERROR_FORMAT);
}
$ym = mb_substr($ym, 0, 7);

require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel.php'; //引入 PHPExcel 物件庫
require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php'; //引入
$objPHPExcel = new PHPExcel(); //實體化Excel
//----------內容-----------//

$objPHPExcel->setActiveSheetIndex(0); //設定預設顯示的工作表
$objActSheet = $objPHPExcel->getActiveSheet(); //指定預設工作表為 $objActSheet
$objActSheet->setTitle($ym . _MD_TADREPAIR_REPORT); //設定標題
$objPHPExcel->createSheet(); //建立新的工作表

$unuse_cols = isset($xoopsModuleConfig['unuse_cols']) ? (array) $xoopsModuleConfig['unuse_cols'] : [];
$col_width  = [8, 20, 45, 25, 15, 15, 15, 15, 20, 15, 40, 60];
$z          = 0;
$alpha      = 'A';
foreach ($col_width as $n => $w) {
    if (3 == $n && in_array('repair_place', $unuse_cols, true)) {
        continue;
    } elseif (6 == $n && in_array('repair_status', $unuse_cols, true)) {
        continue;
    }
    $alpha = num2alpha($z);
    $objActSheet->getColumnDimension($alpha)->setWidth($w);
    $z++;
}

$last_alpha = $alpha;
$objActSheet->getStyle("A1:{$last_alpha}1")->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setARGB('FFC9E3F3');

$col_title = [_MD_TADREPAIR_REPAIR_SN, _MD_TADREPAIR_REPAIR_DATE, _MD_TADREPAIR_REPAIR_TITLE, _MD_TADREPAIR_PLACE, _MD_TADREPAIR_REPAIR_UID, _MD_TADREPAIR_UNIT, _MD_TADREPAIR_REPAIR_STATUS2, _MD_TADREPAIR_FIXED_UID, _MD_TADREPAIR_FIXED_DATE, _MD_TADREPAIR_FIXED_STATUS2, _MD_TADREPAIR_FIXED_CONTENT, _MD_TADREPAIR_REPAIR_CONTENT];
$z         = 0;

foreach ($col_title as $n => $title) {
    if (3 == $n && in_array('repair_place', $unuse_cols, true)) {
        continue;
    } elseif (6 == $n && in_array('repair_status', $unuse_cols, true)) {
        continue;
    }
    $alpha = num2alpha($z);
    $objActSheet->setCellValue("{$alpha}1", $title);
    $z++;
}

// 預先載入單位清單避免 N+1 查詢
$unit_list = get_tad_repair_unit_list();

// 改用日期範圍查詢以利使用 repair_date 索引
$start_date = "{$ym}-01 00:00:00";
$end_date   = date('Y-m-01 00:00:00', strtotime($start_date . ' +1 month'));

$sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_repair') . '` WHERE `repair_date` >= ? AND `repair_date` < ? ORDER BY `repair_date`, `repair_sn`';
$result = Utility::query($sql, 'ss', [$start_date, $end_date]) or Utility::web_error($sql, __FILE__, __LINE__);

$i  = 2;
$ok = false;
while (false !== ($all = $xoopsDB->fetchArray($result))) {
    $repair_sn      = (int) $all['repair_sn'];
    $repair_uid     = (int) $all['repair_uid'];
    $fixed_uid      = (int) $all['fixed_uid'];
    $unit_sn        = (int) $all['unit_sn'];
    $repair_title   = (string) $all['repair_title'];
    $repair_place   = (string) $all['repair_place'];
    $repair_status  = (string) $all['repair_status'];
    $fixed_status   = (string) $all['fixed_status'];
    $fixed_content  = (string) $all['fixed_content'];
    $repair_content = (string) $all['repair_content'];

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

    $repair_date = empty($all['repair_date']) ? '' : mb_substr((string) $all['repair_date'], 0, 10);
    $fixed_date  = (empty($all['fixed_date']) || '0000-00-00 00:00:00' === $all['fixed_date']) ? '' : mb_substr((string) $all['fixed_date'], 0, 10);
    $unit_title  = (string) ($unit_list[$unit_sn] ?? '');

    $col_value = [$repair_sn, $repair_date, $repair_title, $repair_place, $repair_name, $unit_title, $repair_status, $fixed_name, $fixed_date, $fixed_status, $fixed_content, $repair_content];
    $z         = 0;

    foreach ($col_value as $n => $val) {
        if (3 == $n && in_array('repair_place', $unuse_cols, true)) {
            continue;
        } elseif (6 == $n && in_array('repair_status', $unuse_cols, true)) {
            continue;
        }
        $alpha = num2alpha($z);
        $objActSheet->setCellValue("{$alpha}{$i}", sanitizeExcelCell($val));
        $z++;
    }
    $ok = true;
    $i++;
}

if ($ok) {
    $n = $i - 1;
    $objActSheet->mergeCells("A{$i}:{$last_alpha}{$i}")->setCellValue("A{$i}", '=CONCATENATE("' . _MD_TADREPAIR_REPORT_TOTAL . " \" , COUNTA(A2:A{$n}) , \" " . _MD_TADREPAIR_REPORT_TOTAL2 . '")');

    $title    = $ym . _MD_TADREPAIR_REPORT;
    $filename = "{$title}.xlsx";

    if (ob_get_length()) {
        ob_end_clean();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . "\"; filename*=UTF-8''" . rawurlencode($filename));
    header('Cache-Control: max-age=0');
    header('Pragma: public');

    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    $objWriter->setPreCalculateFormulas(false);
    $objWriter->save('php://output');
    exit;
} else {
    redirect_header('index.php', 3, _MD_TADREPAIR_NO_DATA);
}

function isValidFormat($input)
{
    return (bool) preg_match('/^\d{4}-\d{2}$/', (string) $input);
}

function sanitizeExcelCell($val)
{
    if (!is_string($val) || '' === $val) {
        return $val;
    }
    $first = substr($val, 0, 1);
    if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $val;
    }

    return $val;
}

function num2alpha($n)
{
    for ($r = ''; $n >= 0; $n = (int) ($n / 26) - 1) {
        $r = chr($n % 26 + 0x41) . $r;
    }

    return $r;
}
