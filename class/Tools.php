<?php

namespace XoopsModules\Tad_repair;

use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/*
Tools Class Definition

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
 * Class Tools
 */
class Tools
{
    //詞語替換
    public static function text_replace($text)
    {
        global $xoopsModuleConfig;
        if (!isset($xoopsModuleConfig['text_replace'])) {
            $modhandler   = xoops_gethandler('module');
            $RepairModule = $modhandler->getByDirname('tad_repair');
            if (!\is_object($RepairModule)) {
                return $text;
            }
            $config_handler     = xoops_gethandler('config');
            $RepairModuleConfig = $config_handler->getConfigsByCat(0, $RepairModule->getVar('mid'));
        } else {
            $RepairModuleConfig = $xoopsModuleConfig;
        }

        if (!empty($RepairModuleConfig['text_replace'])) {
            $items = explode(';', (string) $RepairModuleConfig['text_replace']);
            foreach ($items as $item) {
                $item = trim($item);
                if ('' === $item || false === strpos($item, '=')) {
                    continue;
                }
                list($old_text, $new_text) = explode('=', $item, 2);
                if ('' !== $old_text && false !== strpos((string) $text, $old_text)) {
                    return str_replace($old_text, $new_text, (string) $text);
                }
            }
        }

        return $text;
    }

    //以流水號取得某筆tad_repair_unit資料
    public static function get_tad_repair_unit($unit_sn = 0)
    {
        global $xoopsDB;
        $unit_sn = (int) $unit_sn;
        if (empty($unit_sn)) {
            return [];
        }

        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_repair_unit') . '` WHERE `unit_sn` =?';
        $result = Utility::query($sql, 'i', [$unit_sn]) or Utility::web_error($sql, __FILE__, __LINE__);
        $data   = $xoopsDB->fetchArray($result);

        return \is_array($data) ? $data : [];
    }

    //取得session
    public static function get_session()
    {
        global $xoopsUser;

        //判斷是否對該模組有管理權限
        $_SESSION['tad_repair_adm'] = isset($xoopsUser) && \is_object($xoopsUser) ? $xoopsUser->isAdmin() : false;

        self::can_repair();

        $_SESSION['now_user'] = (isset($xoopsUser) && \is_object($xoopsUser)) ? $xoopsUser->toArray() : [];
    }

    public static function can_repair()
    {
        global $xoopsUser, $xoopsModuleConfig;
        if (!isset($xoopsUser) || !\is_object($xoopsUser)) {
            $_SESSION['can_repair'] = false;

            return false;
        }

        $repair_group = isset($xoopsModuleConfig['repair_group']) ? (array) $xoopsModuleConfig['repair_group'] : [];
        if (empty($repair_group)) {
            $_SESSION['can_repair'] = false;

            return false;
        }

        $user_groups                 = $xoopsUser->getGroups();
        $_SESSION['xoopsUserGroups'] = $user_groups;
        $can_repair                  = !empty(array_intersect($user_groups, $repair_group));
        $_SESSION['can_repair']      = $can_repair;

        return $can_repair;
    }
}
