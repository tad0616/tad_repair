<?php
defined('XOOPS_ROOT_PATH') || exit('Restricted access');

//維修通報搜尋程式
function tad_repair_search($queryarray, $andor, $limit, $offset, $userid)
{
    global $xoopsDB;

    $arr = [];
    if (is_array($queryarray)) {
        foreach ($queryarray as $k => $v) {
            $arr[$k] = $xoopsDB->escape((string) $v);
        }
        $queryarray = $arr;
    } else {
        $queryarray = [];
    }

    // 限制 $andor 白名單
    $andor = ('OR' === strtoupper(trim((string) $andor))) ? 'OR' : 'AND';

    $sql    = 'SELECT `repair_sn`,`repair_title`,`repair_date`, `repair_uid` FROM `' . $xoopsDB->prefix('tad_repair') . '` WHERE 1';
    $userid = (int) $userid;
    if ($userid > 0) {
        $sql .= ' AND `repair_uid` = ' . $userid . ' ';
    }
    if ($count = count($queryarray)) {
        $sql .= " AND ((`repair_title` LIKE '%{$queryarray[0]}%' OR `repair_content` LIKE '%{$queryarray[0]}%' OR `fixed_content` LIKE '%{$queryarray[0]}%')";
        for ($i = 1; $i < $count; $i++) {
            $sql .= " {$andor} ";
            $sql .= "(`repair_title` LIKE '%{$queryarray[$i]}%' OR `repair_content` LIKE '%{$queryarray[$i]}%' OR `fixed_content` LIKE '%{$queryarray[$i]}%')";
        }
        $sql .= ') ';
    }
    $sql .= ' ORDER BY `repair_date` DESC';
    $result = $xoopsDB->query($sql, (int) $limit, (int) $offset);
    $ret    = [];
    if (!$result) {
        return $ret;
    }
    $i = 0;
    while (false !== ($myrow = $xoopsDB->fetchArray($result))) {
        $ret[$i]['image'] = 'images/report.png';
        $ret[$i]['link']  = 'index.php?repair_sn=' . (int) $myrow['repair_sn'];
        $ret[$i]['title'] = $myrow['repair_title'];
        $ret[$i]['time']  = !empty($myrow['repair_date']) ? strtotime((string) $myrow['repair_date']) : 0;
        $ret[$i]['uid']   = (int) $myrow['repair_uid'];
        $i++;
    }

    return $ret;
}
