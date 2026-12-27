<?php
use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadFiles\TadFilesException;
use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/********************* 自訂函數 *********************/
//附件工具，檔案都從 index.php 下載；TadTools 版本不足時提示升級
function tad_repair_files()
{
    if (!class_exists(TadFiles::class)) {
        $autoloader = XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
        if (is_file($autoloader)) {
            require $autoloader;
        }
    }
    if (!class_exists(TadFiles::class)) {
        xoops_loadLanguage('main', 'tad_repair');
        redirect_header(XOOPS_URL . '/', 5, _MD_TADREPAIR_NEED_TADTOOLS);
    }

    return TadFiles::module('tad_repair', downloadPage: XOOPS_URL . '/modules/tad_repair/index.php');
}

//儲存附件；有檔案不符規定時，其他檔案仍會存入，並回傳要顯示的說明
function tad_repair_save_files($col_name, $repair_sn, $field, $description)
{
    try {
        tad_repair_files()->item($col_name, $repair_sn)->saveForm($field, maxWidth: 1280, thumbWidth: 550, description: $description);
    } catch (TadFilesException $e) {
        return TadFiles::escape($e->getMessage()) . '<br>';
    }

    return '';
}

/**
 * @param string $name
 * @return array
 */
//取得顏色陣列
function get_color($name = '')
{
    global $xoopsConfig;
    $lang = isset($xoopsConfig['language']) ? $xoopsConfig['language'] : 'tchinese_utf8';
    require_once __DIR__ . "/language/{$lang}/modinfo.php";
    $default = ('fixed_status' === $name) ? constant('_MI_TADREPAIR_FIXED_STATUS_VAL') : constant('_MI_TADREPAIR_REPAIR_STATUS_VAL');

    $def_arr       = mk_arr(explode(';', $default));
    $def_color_arr = [];
    foreach ($def_arr as $color => $item) {
        $def_color_arr[$item] = $color;
    }

    $arr       = mc2arr($name, '', false, 'return');
    $color_arr = [];
    foreach ($arr as $color => $item) {
        $color_arr[$item] = (is_numeric($color) || $color == $item) ? ($def_color_arr[$item] ?? '') : $color;
    }

    return $color_arr;
}

function SendEmail($uid = 0, $title = '', $content = '')
{
    global $xoopsDB, $xoopsModuleConfig;
    $uid = (int) $uid;
    if (empty($uid)) {
        return '';
    }
    $msg = '';
    if (!empty($xoopsModuleConfig['can_send_mail'])) {
        $sql    = 'SELECT `email` FROM `' . $xoopsDB->prefix('users') . '` WHERE `uid`=?';
        $result = Utility::query($sql, 'i', [$uid]) or Utility::web_error($sql, __FILE__, __LINE__);

        $row = $xoopsDB->fetchRow($result);
        if (!$row || empty($row[0])) {
            return '';
        }
        $email = $row[0];

        $xoopsMailer                           = getMailer();
        $xoopsMailer->multimailer->ContentType = 'text/html';
        $xoopsMailer->addHeaders('MIME-Version: 1.0');
        $headers   = '';
        $sendMail  = $xoopsMailer->sendMail($email, $title, $content, $headers);
        $getErrors = $xoopsMailer->getErrors(true);

        $msg .= $sendMail ? sprintf(_MD_TADREPAIR_MAIL_OK, $title, $email) : sprintf(_MD_TADREPAIR_MAIL_FAIL, $title, $email) . $getErrors;

        return $msg;
    }

    return '';
}

//取得tad_repair_unit
function get_tad_repair_unit_list()
{
    global $xoopsDB;
    $sql    = 'SELECT `unit_sn`, `unit_title` FROM `' . $xoopsDB->prefix('tad_repair_unit') . '` ORDER BY `unit_sn`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $list = [];
    while (list($unit_sn, $unit_title) = $xoopsDB->fetchRow($result)) {
        $list[(int) $unit_sn] = $unit_title;
    }

    return $list;
}

//取得各單位的管理員陣列
function unit_admin_arr()
{
    global $xoopsDB;
    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_repair_unit') . '`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $unit_admin_arr = [];
    while (false !== ($data = $xoopsDB->fetchArray($result))) {
        $unit_sn        = (int) $data['unit_sn'];
        $unit_admin_uid = explode(',', (string) $data['unit_admin']);
        foreach ($unit_admin_uid as $uid) {
            $uid = (int) trim($uid);
            if ($uid > 0) {
                $unit_admin_arr[$unit_sn][] = $uid;
            }
        }
    }

    return $unit_admin_arr;
}

//以流水號取得某筆tad_repair資料
function get_tad_repair($repair_sn = 0)
{
    global $xoopsDB;
    $repair_sn = (int) $repair_sn;
    if (empty($repair_sn)) {
        return [];
    }

    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_repair') . '` WHERE `repair_sn` = ?';
    $result = Utility::query($sql, 'i', [$repair_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $data = $xoopsDB->fetchArray($result);

    return is_array($data) ? $data : [];
}

//把模組設定項目轉為選項
function mc2arr($name = '', $def = '', $v_as_k = true, $type = 'option', $other = '', $nl = true)
{
    global $xoopsModuleConfig;
    $cfg_val = $xoopsModuleConfig[$name] ?? '';
    if (is_array($cfg_val)) {
        $arr = $cfg_val;
    } else {
        $arr = explode(';', (string) $cfg_val);
    }

    $new_arr = mk_arr($arr, $v_as_k);

    if ('checkbox' === $type) {
        $opt = arr2chk($name, $new_arr, $def, $v_as_k, $other);
    } elseif ('radio' === $type) {
        $opt = arr2radio($name, $new_arr, $def, $v_as_k, $other);
    } elseif ('return' === $type) {
        return $new_arr;
    } else {
        $opt = arr2opt($new_arr, $def, $v_as_k, $other);
    }

    return $opt;
}

function mk_arr($arr = [], $v_as_k = false)
{
    $new_arr = [];
    if (is_array($arr)) {
        foreach ($arr as $item) {
            if (empty($item)) {
                continue;
            }

            if (false !== strpos((string) $item, '=')) {
                list($k, $v) = explode('=', (string) $item, 2);
                if ($v_as_k) {
                    $k = $v;
                } elseif ('' == $v) {
                    $v = $k;
                }

                $new_arr[$k] = $v;
            } else {
                $new_arr[$item] = $item;
            }
        }
    }

    return $new_arr;
}

//把陣列轉為選項
function arr2opt($arr, $def = '', $v_as_k = false, $other = '')
{
    if (is_array($def)) {
        $def_arr = $def;
    } else {
        $def_arr = [$def];
    }
    $main = '';
    foreach ($arr as $k => $v) {
        if ($v_as_k) {
            $k = $v;
        }

        $selected = (in_array($k, $def_arr)) ? 'selected' : '';
        $ek       = htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8');
        $ev       = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $main .= "<option value='{$ek}' {$selected} {$other}>{$ev}</option>";
    }

    return $main;
}

//把陣列轉為選項
function arr2chk($name, $arr, $def = '', $v_as_k = false, $other = '')
{
    if (is_array($def)) {
        $def_arr = $def;
    } else {
        $def_arr = [$def];
    }
    $main  = '';
    $i     = 1;
    $ename = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
    foreach ($arr as $k => $v) {
        if ($v_as_k) {
            $k = $v;
        }

        $checked = (in_array($k, $def_arr)) ? 'checked' : '';
        $ek      = htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8');
        $ev      = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $main .= "<span style='white-space:nowrap;'><input type='checkbox' name='{$ename}[]' value='{$ek}' id='{$ename}_{$i}' {$checked} {$other}>
        <label for='{$ename}_{$i}'>{$ev}</label></span> ";
        $i++;
    }

    return $main;
}

//把陣列轉為單選項
function arr2radio($name, $arr, $def = '', $v_as_k = false, $other = '')
{
    $main  = '';
    $i     = 1;
    $ename = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
    foreach ($arr as $k => $v) {
        if ($v_as_k) {
            $k = $v;
        }

        $checked = ($def == $k) ? 'checked' : '';
        $ek      = htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8');
        $ev      = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $main .= "<span style='white-space:nowrap;'><input type='radio' name='{$ename}' value='{$ek}' id='{$ename}_{$i}' {$checked} {$other}>
      <label for='{$ename}_{$i}'>{$ev}</label></span> ";
        $i++;
    }

    return $main;
}

/********************* 預設函數 *********************/
