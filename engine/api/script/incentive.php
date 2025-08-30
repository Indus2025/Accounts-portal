<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
// header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
echo "<pre>";
$full_date = date("Y-m-d H:i");

$loop = $dbase->queryToWhile_2("SELECT * FROM `user` WHERE `status`<>'DEA' AND `type`='AG' ");

foreach (array_filter($loop) as $key => $value) {
    $agent = $value['userID'];
    echo $value['first_name'];
    echo "-------";
    $active = $dbase->getActivePackage2($value, '2024');
    echo $incentive = isset($active['incentive']) ? $active['incentive'] : '0';
     $package = isset($active['id']) ? $active['id'] : '';
    "%";

    if ($incentive > 0) {
        $currentMonth = date('n');
        $currentQuarter = ceil($currentMonth / 3);

        $check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id` FROM `quarter_incentive` WHERE `agent`='$agent' AND `quarter`='$currentQuarter' AND `year`='2024' ");
        if ($check['count'] == 1) {
            $id = $check['id'];
            // $dbase->execute("UPDATE `quarter_incentive` SET `package`='$package',`percentage`='$incentive',`last_updated`='$full_date' WHERE `id`='$id' ");
        } elseif ($check['count'] == 0) {
            // $dbase->execute("INSERT INTO `quarter_incentive`(`year`, `quarter`, `agent`, `percentage`, `package`,`last_updated`) VALUES ('2024','$currentQuarter','$agent','$incentive','$package','$full_date')");
        }
    }
    echo "<br>";
}
