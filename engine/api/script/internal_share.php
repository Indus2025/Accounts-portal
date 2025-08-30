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

$loop = $dbase->queryToWhile_2("SELECT * FROM `deal_internal_share` WHERE `id`<>'' ");

foreach (array_filter($loop) as $key => $value) {
    $dealID = $value['id'];

       $internalID = $value['id'];
         $percentage_A_I = $value['percentage_A_I'];
    echo "<br>";        

            // $dbase->execute("UPDATE `deal_internal_share` SET `agent_commission`='$percentage_A_I' WHERE `id`='$internalID' ");

}
