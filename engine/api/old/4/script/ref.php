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

$loop = $dbase->queryToWhile_2("SELECT `id`,`ref_number`,`sl_no` FROM `deal` WHERE `id`<>'' ");

foreach (array_filter($loop) as $key => $value) {
    $ref = $value['ref_number'];
    $id = $value['id'];
    $sl_no = $value['sl_no'];

    $test = $dbase->queryto_fetch_api("SELECT COUNT(*)  AS `count` FROM deal WHERE id <= '$id'
    ");
    $cc = $test['count'];

    $dbase->execute("UPDATE `deal` SET `sl_no`='$cc' WHERE `id`='$id' ");

    $date_part = $dbase->dateAnyFormat($full_date, 'Y');
    $ref_number_new = 'IRE-' . $date_part . '-TRN-' . $sl_no;


    // $dbase->execute("UPDATE `deal` SET `ref_number`='$ref_number_new' WHERE `id`='$id' ");

}
