<?php
use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

function xoops_module_install_tad_repair(&$module)
{
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_repair');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_repair/file');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_repair/image');
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_repair/image/.thumbs');

    return true;
}
